<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\AssessmentSession;
use App\Models\AssessmentType;
use App\Models\SurveyForm;
use App\Services\SurveyFormImportService;
use App\Services\SurveyResultImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Throwable;

class ImportSurveyResults extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = SurveySubmissionResource::class;
    protected string $view = 'filament.resources.survey-submissions.pages.import-survey-results';
    protected static ?string $title = 'Import Hasil Kuesioner';

    public ?array $data = [];
    public array $preview = [];
    public bool $hasPreview = false;
    public ?int $importBatchId = null;
    public array $importProgress = [];
    public bool $importFinished = false;

    public function mount(): void
    {
        $this->form->fill([
            'mode' => 'existing',
            'audience' => 'pengawas',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Sumber hasil')
                ->description('Unggah hasil lama dari Google Forms atau Excel. Satu baris akan menjadi satu pengisian / submission.')
                ->schema([
                    FileUpload::make('file')->label('File hasil Excel / CSV')->disk('local')->directory('survey-result-imports')->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                    ])->maxSize(20480)->required()->helperText('Maksimal 20 MB.'),
                    Select::make('assessment_session_id')->label('Program / sesi uji')->options(fn (): array => AssessmentSession::query()->orderByDesc('id')->pluck('name', 'id')->all())->searchable()->native(false)->helperText('Pilih program tempat hasil ini berasal.'),
                    Select::make('audience')->label('Responden')->live()->options(['peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'penguji' => 'Asesor / Penguji', 'panitia' => 'Panitia'])->native(false)->required(),
                ])->columns(1),

            Section::make('2. Form tujuan')
                ->description('Gunakan form yang sudah dibuat. Jika form belum ada, sistem dapat membuatkannya otomatis dari kolom Excel.')
                ->schema([
                    Select::make('mode')->label('Sumber form')->options([
                        'existing' => 'Gunakan form yang sudah ada',
                        'new' => 'Buat form otomatis dari file ini',
                    ])->native(false)->live()->required(),
                    Select::make('target_form_id')->label('Form tujuan')->options(function (Get $get): array {
                        return SurveyForm::query()->with('assessmentSession')->where('audience', $get('audience') ?: 'pengawas')->orderBy('name')->get()->mapWithKeys(function (SurveyForm $form): array {
                            $program = $form->assessmentSession?->name;
                            return [$form->id => ($program ? $program . ' · ' : '') . $form->name];
                        })->all();
                    })->searchable()->native(false)->required(fn (Get $get): bool => $get('mode') === 'existing')->visible(fn (Get $get): bool => $get('mode') === 'existing'),
                    TextInput::make('name')->label('Nama form baru')->placeholder('Contoh: Kuesioner Pengawas Ujian')->required(fn (Get $get): bool => $get('mode') === 'new')->visible(fn (Get $get): bool => $get('mode') === 'new'),
                    Select::make('assessment_type_id')->label('Jenis uji kompetensi')->options(fn (): array => AssessmentType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())->searchable()->native(false)->visible(fn (Get $get): bool => $get('mode') === 'new'),
                    Textarea::make('description')->label('Deskripsi form baru')->rows(3)->autosize()->visible(fn (Get $get): bool => $get('mode') === 'new'),
                ])->columns(1),

            Section::make('3. Pemetaan kolom')
                ->description('Kolom Timestamp, Nama, dan Email dikenali otomatis. Kolom lain dicocokkan dengan pertanyaan berdasarkan judulnya. Anda tetap dapat mengubah pemetaan sebelum import.')
                ->schema([
                    Repeater::make('mapping')->label('Kolom Excel → tujuan')->schema([
                        Hidden::make('source'),
                        TextInput::make('source_label')->label('Kolom sumber')->disabled()->dehydrated(false),
                        Select::make('target')->label('Simpan sebagai')->options(fn (): array => $this->mappingOptions())->native(false)->searchable()->required(),
                    ])->columns(1)->reorderable(false)->addable(false)->deletable(false)->visible(fn (): bool => $this->hasPreview)->itemLabel(fn (array $state): string => (string) ($state['source'] ?? 'Kolom')),
                ])->visible(fn (): bool => $this->hasPreview),

            Section::make('4. Preview data')
                ->description(fn (): string => $this->preview ? 'Menampilkan beberapa baris pertama dari ' . number_format((int) ($this->preview['total_rows'] ?? 0), 0, ',', '.') . ' baris yang akan diproses.' : '')
                ->schema([])->visible(fn (): bool => $this->hasPreview),
        ]);
    }

    private function mappingOptions(): array
    {
        $options = [
            'ignore' => 'Abaikan kolom ini',
            'timestamp' => 'Waktu pengisian',
            'respondent_name' => 'Nama responden',
            'respondent_email' => 'Email responden',
        ];
        $formId = $this->data['target_form_id'] ?? null;
        if ($formId) {
            $form = SurveyForm::with('versions.sections.questions')->find($formId);
            $version = $form?->versions->sortByDesc('version')->first();
            foreach ($version?->sections?->flatMap->questions?->where('is_active', true) ?? [] as $question) {
                $options['question:' . $question->id] = Str::limit($question->label, 140);
            }
        }
        return $options;
    }

    public function previewImport(): void
    {
        try {
            $state = $this->form->getState();
            if (! ($state['file'] ?? null)) throw new \RuntimeException('Pilih file hasil terlebih dahulu.');
            $this->preview = SurveyResultImportService::inspect($state['file'], 'local');
            $this->hasPreview = true;

            $version = null;
            if (($state['mode'] ?? 'existing') === 'existing' && ! empty($state['target_form_id'])) {
                $form = SurveyForm::find((int) $state['target_form_id']);
                $version = $form?->versions()->orderByDesc('version')->first();
            }
            $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version);
            $mapping = array_map(fn (array $m): array => $m + ['source_label' => $m['source']], $mapping);
            $this->form->fill(array_merge($state, ['mapping' => $mapping]));
            Notification::make()->title('Preview hasil siap')->body(number_format((int) $this->preview['total_rows'], 0, ',', '.') . ' baris terdeteksi. Periksa pemetaan sebelum import.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membaca file')->body($e->getMessage())->danger()->send();
        }
    }

    public function importResults(): void
    {
        try {
            $state = $this->form->getState();
            if (! $this->hasPreview) throw new \RuntimeException('Buat preview terlebih dahulu.');
            $form = null;
            if (($state['mode'] ?? 'existing') === 'new') {
                $questions = [];
                foreach ($this->preview['questions'] ?? [] as $q) {
                    $label = trim((string) ($q['label'] ?? ''));
                    $normalized = Str::lower($label);
                    if ($label === '' || str_contains($normalized, 'timestamp') || str_contains($normalized, 'stempel waktu') || str_contains($normalized, 'email')) continue;
                    $questions[] = $q;
                }
                $form = SurveyResultImportService::createFormFromResultImport([
                    'name' => $state['name'] ?? 'Form hasil import',
                    'assessment_type_id' => $state['assessment_type_id'] ?? null,
                    'assessment_session_id' => $state['assessment_session_id'] ?? null,
                    'description' => $state['description'] ?? null,
                    'audience' => $state['audience'] ?? 'pengawas',
                    'questions' => $questions,
                    'filename' => self::fileNameFromState($state['file'] ?? null),
                ], auth()->id());

                $version = $form->versions()->orderByDesc('version')->first();
                $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version);
            } else {
                $form = SurveyForm::findOrFail((int) ($state['target_form_id'] ?? 0));
                $mapping = $state['mapping'] ?? SurveyResultImportService::buildMapping($this->preview['headers'], $form->versions()->orderByDesc('version')->first());
            }

            $batch = SurveyResultImportService::queueImport([
                'path' => self::pathFromState($state['file'] ?? null),
                'disk' => 'local',
                'filename' => self::fileNameFromState($state['file'] ?? null),
                'form' => $form,
                'mapping' => $mapping,
                'assessment_session_id' => $state['assessment_session_id'] ?? $form->assessment_session_id,
                'audience' => $state['audience'] ?? $form->audience,
                'total_rows' => (int) ($this->preview['total_rows'] ?? 0),
            ], auth()->id());

            $this->importBatchId = $batch->id;
            $this->importProgress = $this->progressFromBatch($batch);
            $this->importFinished = false;
            Notification::make()->title('Import dimulai')->body('Data sedang diproses di background. Anda dapat memantau progres di bawah.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Import hasil gagal')->body($e->getMessage())->danger()->send();
        }
    }

    public function refreshImportProgress(): void
    {
        if (! $this->importBatchId || $this->importFinished) {
            return;
        }

        $batch = \App\Models\SurveyImportBatch::find($this->importBatchId);
        if (! $batch) {
            return;
        }

        $this->importProgress = $this->progressFromBatch($batch);
        if (in_array($batch->status, ['completed', 'completed_with_errors', 'failed'], true)) {
            $this->importFinished = true;
            $message = match ($batch->status) {
                'completed' => number_format($batch->success_rows, 0, ',', '.') . ' hasil berhasil masuk.',
                'completed_with_errors' => number_format($batch->success_rows, 0, ',', '.') . ' berhasil, ' . number_format($batch->failed_rows, 0, ',', '.') . ' gagal. Periksa Batch Import untuk detail.',
                default => $batch->error_summary ?: 'Import gagal diproses.',
            };
            Notification::make()
                ->title($batch->status === 'failed' ? 'Import gagal' : 'Import selesai')
                ->body($message)
                ->color($batch->status === 'failed' ? 'danger' : ($batch->failed_rows > 0 ? 'warning' : 'success'))
                ->send();
        }
    }

    private function progressFromBatch(\App\Models\SurveyImportBatch $batch): array
    {
        $total = max(1, (int) $batch->total_rows);
        $processed = min($total, (int) $batch->processed_rows);
        return [
            'status' => $batch->status,
            'total' => (int) $batch->total_rows,
            'processed' => $processed,
            'success' => (int) $batch->success_rows,
            'failed' => (int) $batch->failed_rows,
            'percent' => (int) round(($processed / $total) * 100),
        ];
    }

    private static function pathFromState(mixed $file): string
    {
        if (is_array($file)) {
            $file = $file[0] ?? null;
            if (is_array($file)) $file = $file['path'] ?? $file['name'] ?? null;
        }
        return (string) $file;
    }

    private static function fileNameFromState(mixed $file): string
    {
        return basename(self::pathFromState($file) ?: 'hasil.xlsx');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Preview hasil')->icon('heroicon-o-eye')->color('gray')->action('previewImport'),
            Action::make('import')->label('Import hasil')->icon('heroicon-o-arrow-up-tray')->color('success')->requiresConfirmation()->modalHeading('Import hasil lama?')->modalDescription('Setiap baris akan menjadi satu hasil pengisian. Pastikan form dan pemetaan kolom sudah benar.')->visible(fn (): bool => $this->hasPreview)->action('importResults'),
            Action::make('back')->label('Kembali')->url(SurveySubmissionResource::getUrl('index'))->color('gray'),
        ];
    }
}
