<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentType;
use App\Services\SurveyFormImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Throwable;

class ImportSurveyForm extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = SurveyFormResource::class;
    protected string $view = 'filament.resources.survey-forms.pages.import-survey-form';
    protected static ?string $title = 'Import form dari Excel';

    public ?array $data = [];
    public array $preview = [];
    public bool $hasPreview = false;

    public function mount(): void
    {
        $this->form->fill(['audience' => 'pengawas']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Pilih file')->description('Gunakan .xlsx atau .csv. Baris pertama dianggap sebagai judul kolom; baris berikutnya hanya dipakai untuk mengenali tipe jawaban.')->schema([
                FileUpload::make('file')->label('File Excel / CSV')->disk('local')->directory('survey-imports')->acceptedFileTypes([
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                ])->maxSize(20480)->required()->helperText('Maksimal 20 MB.'),
            ])->columns(1),
            Section::make('2. Informasi form')->schema([
                TextInput::make('name')->label('Nama form')->placeholder('Contoh: Kuesioner Pengawas Ujian')->required()->maxLength(255),
                Select::make('assessment_type_id')->label('Jenis uji kompetensi')->options(fn (): array => AssessmentType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())->searchable()->native(false),
                Select::make('audience')->label('Diisi oleh')->options(['peserta' => 'Peserta', 'pengawas' => 'Pengawas', 'penguji' => 'Asesor / Penguji', 'panitia' => 'Panitia'])->native(false)->required(),
                Textarea::make('description')->label('Deskripsi')->rows(3)->autosize()->maxLength(5000),
                TextInput::make('section_title')->label('Nama bagian')->default('Pertanyaan hasil import')->maxLength(255)->required(),
            ])->columns(1),
            Section::make('3. Penyesuaian pertanyaan')->description('Koreksi tipe jawaban, judul, pilihan, atau matikan kolom yang tidak ingin dijadikan pertanyaan.')->schema([
                Repeater::make('questions')->label('Pertanyaan')->schema([
                    Toggle::make('include')->label('Import kolom ini')->default(true),
                    TextInput::make('label')->label('Pertanyaan')->required()->maxLength(5000),
                    Select::make('type')->label('Tipe jawaban')->options([
                        'text' => 'Jawaban singkat', 'textarea' => 'Paragraf', 'radio' => 'Pilihan ganda',
                        'checkbox' => 'Kotak centang', 'select' => 'Drop-down', 'date' => 'Tanggal', 'time' => 'Waktu', 'number' => 'Angka',
                    ])->native(false)->required(),
                    Toggle::make('is_required')->label('Wajib diisi')->default(false),
                    TextInput::make('options_text')->label('Pilihan jawaban')->placeholder('Ya | Tidak | Belum tahu')->helperText('Pisahkan pilihan dengan tanda |.')->visible(fn (Get $get): bool => in_array($get('type'), ['radio', 'checkbox', 'select'], true)),
                    Hidden::make('config'),
                ])->columns(1)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? Str::limit((string) $state['label'], 100) : 'Pertanyaan baru')->columnSpanFull(),
            ])->visible(fn (): bool => $this->hasPreview),
        ]);
    }

    public function previewImport(): void
    {
        try {
            $state = $this->form->getState();
            if (! ($state['file'] ?? null)) throw new \RuntimeException('Pilih file terlebih dahulu.');
            $this->preview = SurveyFormImportService::inspect($state['file'], 'local');
            $this->hasPreview = true;
            $questions = collect($this->preview['questions'])->map(fn (array $question): array => [
                'label' => $question['label'],
                'include' => ! in_array(Str::lower(trim($question['label'])), ['timestamp', 'stempel waktu', 'waktu'], true),
                'type' => $question['type'],
                'is_required' => $question['is_required'],
                'options_text' => collect(is_array($question['options'] ?? null) ? $question['options'] : [])->map(fn ($option): string => is_array($option) ? (string) ($option['label'] ?? '') : (string) $option)->filter()->implode(' | '),
                'config' => $question['config'] ?? [],
            ])->all();
            $this->form->fill(array_merge($state, ['questions' => $questions]));
            Notification::make()->title('Preview berhasil dibuat')->body('Periksa kolom dan pertanyaan sebelum import.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membaca file')->body($e->getMessage())->danger()->send();
        }
    }

    private static function fileNameFromState(mixed $file): string
    {
        if (is_array($file)) {
            $file = $file[0] ?? null;
            if (is_array($file)) {
                $file = $file['name'] ?? $file['path'] ?? null;
            }
        }
        return basename((string) ($file ?: 'file.xlsx'));
    }

    public function importForm(): void
    {
        try {
            $state = $this->form->getState();
            $questions = array_values(array_filter(array_map(static function (array $question): ?array {
                if (! ($question['include'] ?? true)) return null;
                return [
                    'label' => $question['label'] ?? '',
                    'type' => $question['type'] ?? 'text',
                    'is_required' => (bool) ($question['is_required'] ?? false),
                    'config' => $question['config'] ?? [],
                    'options' => collect(preg_split('/\s*\|\s*/', (string) ($question['options_text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->map(fn ($v) => ['label' => trim($v)])->values()->all(),
                ];
            }, $state['questions'] ?? []), static fn ($question): bool => is_array($question)));

            $form = SurveyFormImportService::createFormFromImport([
                'name' => $state['name'] ?? 'Form hasil import',
                'assessment_type_id' => $state['assessment_type_id'] ?? null,
                'description' => $state['description'] ?? null,
                'audience' => $state['audience'] ?? 'pengawas',
                'section_title' => $state['section_title'] ?? 'Pertanyaan hasil import',
                'questions' => $questions,
                'filename' => self::fileNameFromState($state['file'] ?? null),
            ], auth()->id());

            Notification::make()->title('Form berhasil diimport')->body('Pertanyaan sudah dibuat dan siap diperiksa.')->success()->send();
            $this->redirect(SurveyFormResource::getUrl('edit', ['record' => $form]));
        } catch (Throwable $e) {
            Notification::make()->title('Import gagal')->body($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('back')->label('Kembali')->url(SurveyFormResource::getUrl('index'))->color('gray')];
    }
}
