<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\AssessmentSession;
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
    public bool $previewDialogOpen = false;
    public bool $previewDialogMinimized = false;
    public bool $previewDialogMaximized = false;
    public string $previewTab = 'analysis';
    public ?int $importBatchId = null;
    public array $importProgress = [];
    public array $importFailedRows = [];
    public bool $importFinished = false;

    public function mount(): void
    {
        $sessionId = request()->integer('assessment_session_id') ?: null;
        $audience = (string) request()->query('audience', 'pengawas');
        if (! in_array($audience, ['peserta', 'pelaksana', 'pengawas'], true)) {
            $audience = 'pengawas';
        }
        $this->form->fill([
            'mode' => 'existing',
            'audience' => $audience,
            'assessment_session_id' => $sessionId,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Sumber hasil')
                ->description('Unggah hasil lama dari Google Forms atau Excel. Satu baris akan menjadi satu pengisian / submission.')
                ->schema([
                    FileUpload::make('file')->label('File hasil Excel / CSV')->disk('local')->directory('survey-result-imports')->live()->afterStateUpdated(function (): void { $this->hasPreview = false; $this->preview = []; $this->previewDialogOpen = false; })->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                    ])->maxSize(20480)->required()->helperText('Maksimal 20 MB.'),
                    Select::make('assessment_session_id')->label('Program Ujian')->options(fn (): array => AssessmentSession::query()->orderByDesc('id')->pluck('name', 'id')->all())->searchable()->native(false)->helperText('Pilih Program Ujian tempat hasil ini berasal.'),
                    Select::make('audience')->label('Template responden')->live()->options(['peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'pelaksana' => 'Pelaksana'])->native(false)->required(),
                ])->columns(1),

            Section::make('2. Form tujuan')
                ->description('Gunakan form yang sudah dibuat. Jika form belum ada, sistem dapat membuatkannya otomatis dari kolom Excel.')
                ->schema([
                    Select::make('mode')->label('Sumber form')->options([
                        'existing' => 'Gunakan form yang sudah ada',
                        'new' => 'Buat form otomatis dari file ini',
                    ])->native(false)->live()->required(),
                    Select::make('target_form_id')->label('Form tujuan')->options(function (Get $get): array {
                        return SurveyForm::query()->with('assessmentSession')->where('audience', $get('audience') ?: 'pengawas')->when($get('assessment_session_id'), fn ($query, $sessionId) => $query->where('assessment_session_id', $sessionId))->orderBy('name')->get()->mapWithKeys(function (SurveyForm $form): array {
                            $program = $form->assessmentSession?->name;
                            return [$form->id => ($program ? $program . ' · ' : '') . $form->name];
                        })->all();
                    })->searchable()->native(false)->required(fn (Get $get): bool => $get('mode') === 'existing')->visible(fn (Get $get): bool => $get('mode') === 'existing'),
                    TextInput::make('name')->label('Nama form baru')->placeholder('Contoh: Kuesioner Pengawas Ujian')->required(fn (Get $get): bool => $get('mode') === 'new')->visible(fn (Get $get): bool => $get('mode') === 'new'),
                    Textarea::make('description')->label('Deskripsi form baru')->rows(3)->autosize()->visible(fn (Get $get): bool => $get('mode') === 'new'),
                ])->columns(1),

            Section::make('3. Pemetaan kolom')
                ->description('Kolom Timestamp, Nama, dan Email dikenali otomatis. Kolom lain dicocokkan dengan pertanyaan berdasarkan judulnya. Anda tetap dapat mengubah pemetaan sebelum import.')
                ->schema([
                    Repeater::make('mapping')->label('Kolom Excel → tujuan')->schema([
                        Hidden::make('source'),
                        TextInput::make('source_label')->label('Kolom sumber')->disabled()->dehydrated(false),
                        Select::make('target')->label('Simpan sebagai')->options(fn (): array => $this->mappingOptions())->native(false)->searchable()->required(),
                    ])->columns(1)->reorderable(false)->addable(false)->deletable(false)->visible(fn (Get $get): bool => $this->hasPreview && $get('mode') === 'existing')->itemLabel(fn (array $state): string => (string) ($state['source'] ?? 'Kolom')),
                ])->visible(fn (Get $get): bool => $this->hasPreview && $get('mode') === 'existing'),

            Section::make('4. Jenis jawaban untuk form otomatis')
                ->description('Atur jenis input untuk setiap kolom pertanyaan sebelum form dibuat. Metadata seperti timestamp, nama, dan email tidak dijadikan pertanyaan.')
                ->schema([
                    Repeater::make('new_questions')->label('Kolom pertanyaan dan tipe input')->schema([
                        Hidden::make('source'),
                        TextInput::make('label')->label('Judul pertanyaan')->required()->maxLength(5000)->columnSpanFull(),
                        Select::make('type')->label('Jenis jawaban')->options([
                            'text' => 'Jawaban singkat', 'textarea' => 'Paragraf', 'radio' => 'Pilihan ganda',
                            'checkbox' => 'Kotak centang', 'select' => 'Drop-down', 'file' => 'Upload file',
                            'linear_scale' => 'Skala linear', 'rating' => 'Rating',
                            'multiple_grid' => 'Kisi pilihan ganda', 'checkbox_grid' => 'Petak kotak centang',
                            'date' => 'Tanggal', 'time' => 'Waktu', 'number' => 'Angka',
                        ])->native(false)->live()->required()->default('text'),
                        Textarea::make('options_text')->label('Pilihan jawaban')->placeholder("Sangat Baik\nBaik\nCukup\nKurang")->rows(3)->helperText('Untuk pilihan ganda, kotak centang, atau drop-down. Satu pilihan per baris atau pisahkan dengan tanda |.')->visible(fn (Get $get): bool => in_array($get('type'), ['radio', 'checkbox', 'select'], true))->columnSpanFull(),
                        Select::make('config.scale_min')->label('Skala minimum')->options([0 => '0', 1 => '1'])->default(1)->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                        Select::make('config.scale_max')->label('Skala maksimum')->options([3 => '3', 4 => '4', 5 => '5', 7 => '7', 10 => '10'])->default(5)->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                        TextInput::make('config.min_label')->label('Label minimum')->placeholder('Sangat tidak puas')->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                        TextInput::make('config.max_label')->label('Label maksimum')->placeholder('Sangat puas')->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                        Select::make('config.rating_max')->label('Jumlah bintang / poin')->options([3 => '3', 4 => '4', 5 => '5', 10 => '10'])->default(5)->visible(fn (Get $get): bool => $get('type') === 'rating'),
                        Textarea::make('config.grid_rows_text')->label('Baris / aspek kisi')->placeholder("Pendaftaran ujian\nPelaksanaan ujian\nSarana dan prasarana")->rows(3)->helperText('Satu aspek per baris.')->visible(fn (Get $get): bool => in_array($get('type'), ['multiple_grid', 'checkbox_grid'], true))->columnSpanFull(),
                        Textarea::make('config.grid_columns_text')->label('Kolom / pilihan kisi')->placeholder("Sangat Baik\nBaik\nCukup\nKurang")->rows(3)->helperText('Satu pilihan per baris.')->visible(fn (Get $get): bool => in_array($get('type'), ['multiple_grid', 'checkbox_grid'], true))->columnSpanFull(),
                    ])->columns(2)->reorderable(false)->addable(false)->deletable(false)->itemLabel(fn (array $state): string => (string) ($state['label'] ?? $state['source'] ?? 'Kolom'))->visible(fn (Get $get): bool => $this->hasPreview && $get('mode') === 'new'),
                ])->visible(fn (Get $get): bool => $this->hasPreview && $get('mode') === 'new'),
        ]);
    }

    private function mappingOptions(): array
    {
        $options = [
            'ignore' => 'Abaikan kolom ini',
            'timestamp' => 'Waktu pengisian',
            'respondent_name' => 'Nama responden',
            'respondent_email' => 'Email responden',
            'metadata:pelaksana' => 'Metadata · Pelaksana Uji Kompetensi',
            'metadata:assessment_date' => 'Metadata · Tanggal pelaksanaan',
            'metadata:location' => 'Metadata · Lokasi pelaksanaan',
            'metadata:facilitator' => 'Metadata · Pengajar / fasilitator',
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
            $inspected = SurveyResultImportService::inspect($state['file'], 'local');
            // Keep only a small sample in Livewire state; never serialize every source row to the browser.
            $this->preview = $inspected;
            unset($this->preview['rows']);
            $this->hasPreview = true;
            $this->previewDialogOpen = true;
            $this->previewDialogMinimized = false;
            $this->previewDialogMaximized = false;
            $this->previewTab = 'analysis';

            $version = null;
            if (($state['mode'] ?? 'existing') === 'existing' && ! empty($state['target_form_id'])) {
                $form = SurveyForm::find((int) $state['target_form_id']);
                $version = $form?->versions()->orderByDesc('version')->first();
            }
            $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version);
            $mapping = array_map(fn (array $m): array => $m + ['source_label' => $m['source']], $mapping);
            $newQuestions = [];
            foreach ($this->preview['questions'] ?? [] as $question) {
                $label = trim((string) ($question['label'] ?? ''));
                if ($label === '' || SurveyResultImportService::isNonQuestionHeader($label)) continue;
                $newQuestions[] = [
                    'source' => $label,
                    'label' => $label,
                    'type' => $question['type'] ?? 'text',
                    'options_text' => implode("\n", $question['options'] ?? []),
                    'config' => array_merge($question['config'] ?? [], ['grid_rows_text' => '', 'grid_columns_text' => '']),
                ];
            }
            $this->form->fill(array_merge($state, ['mapping' => $mapping, 'new_questions' => $newQuestions]));
            Notification::make()->title('Preview hasil siap')->body(number_format((int) $this->preview['total_rows'], 0, ',', '.') . ' baris terdeteksi. Periksa pemetaan sebelum import.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membaca file')->body($e->getMessage())->danger()->send();
        }
    }

    public function importResults(): void
    {
        try {
            $state = $this->form->getState();

            // Livewire may rehydrate the page after closing/minimizing the preview
            // dialog and lose the boolean flag even though the uploaded file remains.
            // Restore the small preview metadata server-side instead of blocking import.
            if (! $this->hasPreview || empty($this->preview['headers'])) {
                $filePath = self::pathFromState($state['file'] ?? null);
                if ($filePath === '') {
                    throw new \RuntimeException('File hasil tidak ditemukan. Unggah file lalu klik Preview hasil sebelum import.');
                }

                $inspected = SurveyResultImportService::inspect($filePath, 'local');
                $this->preview = $inspected;
                unset($this->preview['rows']);
                $this->hasPreview = true;

                $version = null;
                if (($state['mode'] ?? 'existing') === 'existing' && ! empty($state['target_form_id'])) {
                    $target = SurveyForm::find((int) $state['target_form_id']);
                    $version = $target?->versions()->orderByDesc('version')->first();
                }

                $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version);
                $mapping = array_map(fn (array $item): array => $item + ['source_label' => $item['source']], $mapping);
                $newQuestions = [];
                foreach ($this->preview['questions'] ?? [] as $question) {
                    $label = trim((string) ($question['label'] ?? ''));
                    if ($label === '' || SurveyResultImportService::isNonQuestionHeader($label)) {
                        continue;
                    }
                    $newQuestions[] = [
                        'source' => $label,
                        'label' => $label,
                        'type' => $question['type'] ?? 'text',
                        'options_text' => implode("\n", $question['options'] ?? []),
                        'config' => array_merge($question['config'] ?? [], ['grid_rows_text' => '', 'grid_columns_text' => '']),
                    ];
                }

                $this->form->fill(array_merge($state, ['mapping' => $mapping, 'new_questions' => $newQuestions]));
                $state = $this->form->getState();
            }

            $form = null;
            if (($state['mode'] ?? 'existing') === 'new') {
                $questions = [];
                foreach (($state['new_questions'] ?? $this->preview['questions'] ?? []) as $q) {
                    $label = trim((string) ($q['label'] ?? ''));
                    if ($label === '' || SurveyResultImportService::isNonQuestionHeader($label)) continue;
                    $optionsText = trim((string) ($q['options_text'] ?? ''));
                    $options = $optionsText === '' ? ($q['options'] ?? []) : preg_split('/[\r\n|]+/', $optionsText, -1, PREG_SPLIT_NO_EMPTY);
                    $config = is_array($q['config'] ?? null) ? $q['config'] : [];
                    if (in_array(($q['type'] ?? ''), ['multiple_grid', 'checkbox_grid'], true)) {
                        $rowsText = trim((string) ($config['grid_rows_text'] ?? ''));
                        $columnsText = trim((string) ($config['grid_columns_text'] ?? ''));
                        $config['grid_rows'] = array_map(fn ($label) => ['label' => trim($label)], preg_split('/[\r\n|]+/', $rowsText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
                        $config['grid_columns'] = array_map(fn ($label) => ['label' => trim($label)], preg_split('/[\r\n|]+/', $columnsText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
                        unset($config['grid_rows_text'], $config['grid_columns_text']);
                    }
                    $questions[] = [
                        'label' => $label,
                        'type' => (string) ($q['type'] ?? 'text'),
                        'options' => array_values(array_filter(array_map('trim', $options))),
                        'config' => $config,
                        'include' => true,
                    ];
                }
                $form = SurveyResultImportService::createFormFromResultImport([
                    'name' => $state['name'] ?? 'Form hasil import',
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

    public function minimizePreviewDialog(): void
    {
        $this->previewDialogMinimized = ! $this->previewDialogMinimized;
        if ($this->previewDialogMinimized) $this->previewDialogMaximized = false;
    }

    public function maximizePreviewDialog(): void
    {
        $this->previewDialogMaximized = ! $this->previewDialogMaximized;
        $this->previewDialogMinimized = false;
    }

    public function closePreviewDialog(): void
    {
        $this->previewDialogOpen = false;
        $this->previewDialogMinimized = false;
        $this->previewDialogMaximized = false;
    }

    public function openPreviewDialog(): void
    {
        if (! $this->hasPreview) return;
        $this->previewDialogOpen = true;
        $this->previewDialogMinimized = false;
    }

    public function setPreviewTab(string $tab): void
    {
        $this->previewTab = in_array($tab, ['analysis', 'sheet'], true) ? $tab : 'analysis';
        $this->dispatch('import-preview-tab-changed');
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
        $this->dispatch(
            'import-progress-updated',
            success: (int) $batch->success_rows,
            failed: (int) $batch->failed_rows,
            total: (int) $batch->total_rows,
            processed: (int) $batch->processed_rows,
        );
        $this->importFailedRows = $batch->rows()
            ->where('status', 'failed')
            ->orderBy('row_number')
            ->limit(12)
            ->get(['row_number', 'error_message', 'source_data'])
            ->map(fn ($row): array => [
                'row_number' => $row->row_number,
                'error_message' => $row->error_message,
                'source_data' => $row->source_data,
            ])->all();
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

    public function uploadedFileName(): string
    {
        return self::fileNameFromState($this->data['file'] ?? null);
    }

    private static function fileNameFromState(mixed $file): string
    {
        return basename(self::pathFromState($file) ?: 'hasil.xlsx');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Preview hasil')->icon('heroicon-o-eye')->color('gray')->action(function (): void { $this->previewImport(); }),
            Action::make('import')->label('Import hasil')->icon('heroicon-o-arrow-up-tray')->color('success')->requiresConfirmation()->modalHeading('Import hasil lama?')->modalDescription('Setiap baris akan menjadi satu hasil pengisian. Pastikan form dan pemetaan kolom sudah benar.')->visible(fn (): bool => $this->hasPreview)->action('importResults'),
            Action::make('back')->label('Kembali')->url(SurveySubmissionResource::getUrl('index'))->color('gray'),
        ];
    }
}
