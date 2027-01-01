<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Services\NonLevelOneTemplateWriter;
use App\Services\SurveyFormImportService;
use App\Services\SurveyResultImportService;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\NonLevelOneForms;
use App\Support\OtherChoiceAnswer;
use App\Support\RespondentType;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ImportSurveyForm extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.import-survey-form';

    protected static ?string $title = 'Import Template Kuesioner dari Excel';

    /**
     * @var array<string, string>
     */
    private const QUESTION_TYPES = [
        'text' => 'Jawaban singkat', 'textarea' => 'Paragraf', 'radio' => 'Pilihan ganda',
        'checkbox' => 'Kotak centang', 'select' => 'Drop-down', 'linear_scale' => 'Skala linier',
        'rating' => 'Rating', 'multiple_grid' => 'Kisi pilihan ganda', 'checkbox_grid' => 'Kisi kotak centang',
        'date' => 'Tanggal', 'time' => 'Waktu', 'number' => 'Angka',
    ];

    public ?array $data = [];

    public array $preview = [];

    public bool $hasPreview = false;

    public static function canAccess(array $parameters = []): bool
    {
        return SurveyFormResource::canCreate();
    }

    public function mount(): void
    {
        $this->form->fill(['section_title' => 'Pertanyaan hasil import', 'tuk_types' => array_keys(TukType::options())]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Pilih file template')->description('Gunakan .xlsx atau .csv. Baris pertama sheet pertama berisi judul kolom (seperti ekspor respons Google Form). Bila file .xlsx memiliki sheet "'.SurveyFormImportService::STRUCTURE_SHEET.'", jenis pertanyaan, pilihan, opsi "Lainnya", skala, placeholder, dan bagian dibaca dari sheet tersebut.')->schema([
                FileUpload::make('file')->label('File Excel / CSV')->disk('local')->directory('survey-imports')->acceptedFileTypes([
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                ])->storeFileNamesIn('file_name')->maxSize(20480)->required()->helperText('Maksimal 20 MB. Setelah memilih file, klik "Preview data".'),
            ])->columns(1),
            Section::make('2. Informasi template')->description('Terisi otomatis dari file setelah preview; ubah bila perlu.')->schema([
                TextInput::make('name')->label('Nama template kuesioner')->placeholder('Contoh: Kuesioner Peserta Level-1')->required(fn (): bool => $this->hasPreview)->maxLength(255),
                Select::make('audience')->label('Diisi oleh')->options(RespondentType::FORM_LABELS)->native(false)->required(fn (): bool => $this->hasPreview),
                Select::make('questionnaire_level_id')->label('Level ujian')->options(fn (): array => self::levelOptions())->native(false)->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('survey_cluster_scheme_id', null))
                    ->visible(fn (Get $get): bool => blank($get('assessment_session_id')))->required(fn (): bool => $this->hasPreview),
                CheckboxList::make('tuk_types')->label('Jenis TUK')->options(TukType::options())->columns(3)
                    ->visible(fn (Get $get): bool => blank($get('assessment_session_id')))->required(fn (): bool => $this->hasPreview)
                    ->helperText('Biarkan semua tercentang kalau pertanyaannya sama. Level dan jenis TUK tiap kegiatan sudah terisi dari PPSDM, jadi template dipasangkan otomatis.'),
                Textarea::make('description')->label('Petunjuk untuk pengisi')->rows(3)->autosize()->maxLength(5000),
            ])->columns(1),
            Section::make('Pengaturan lanjutan')->description('Biasanya tidak perlu diubah.')->schema([
                Select::make('assessment_session_id')->live()->label('Khusus satu kegiatan (opsional)')->options(fn (): array => AssessmentSession::query()->orderByDesc('starts_at')->orderByDesc('id')->pluck('name', 'id')->all())->searchable()->native(false)->helperText('Kosongkan supaya template berlaku untuk semua kegiatan dengan level dan jenis TUK di atas.'),
                Select::make('survey_cluster_scheme_id')
                    ->label('Kluster pertanyaan')
                    ->placeholder('Otomatis sesuai jenis responden')
                    ->options(fn (Get $get): array => SurveyClusterScheme::query()->active()
                        ->when(filled($get('audience')), fn ($query) => $query->forAudience((string) $get('audience')))
                        ->when($get('questionnaire_level_id'), fn ($query, $levelId) => $query->where(fn ($levels) => $levels->whereNull('questionnaire_level_id')->orWhere('questionnaire_level_id', $levelId)))
                        ->orderBy('name')->pluck('name', 'id')->all())
                    ->native(false)
                    ->helperText('Kolom "Kluster" pada sheet Struktur Form diisi nama atau kode kluster di kelompok ini. Pertanyaan tanpa isian kluster diberi saran otomatis.'),
                TextInput::make('section_title')->label('Nama bagian bawaan')->helperText('Dipakai untuk pertanyaan yang tidak memiliki nama bagian.')->maxLength(255)->required(fn (): bool => $this->hasPreview),
            ])->columns(1)->collapsed(),
            Section::make('3. Penyesuaian pertanyaan')->description('Koreksi tipe jawaban, judul, pilihan, atau matikan kolom yang tidak ingin dijadikan pertanyaan.')->schema([
                Repeater::make('questions')->label('Pertanyaan')->schema([
                    Toggle::make('include')->label('Import kolom ini')->default(true)->helperText('Kolom identitas (nama, NIK/NIP, instansi, tanggal, lokasi, pengawas) sudah tersedia sebagai isian bawaan sistem, jadi tidak dicentang secara default.'),
                    TextInput::make('section')->label('Bagian')->placeholder('Kosongkan untuk dikelompokkan otomatis')->maxLength(255),
                    Hidden::make('section_description'),
                    TextInput::make('label')->label('Pertanyaan')->required()->maxLength(5000),
                    Select::make('type')->label('Tipe jawaban')->options(self::QUESTION_TYPES)->native(false)->live()->required(),
                    Toggle::make('is_required')->label('Wajib diisi')->default(false),
                    Textarea::make('help_text')->label('Deskripsi / keterangan')->rows(1)->autosize()->maxLength(5000),
                    TextInput::make('placeholder')->label('Placeholder (contoh teks di kolom jawaban)')->maxLength(255)->visible(fn (Get $get): bool => in_array($get('type'), ['text', 'textarea', 'number'], true)),
                    TextInput::make('options_text')->label('Pilihan jawaban')->placeholder('Ya | Tidak | Belum tahu')->helperText('Pisahkan pilihan dengan tanda |.')->visible(fn (Get $get): bool => in_array($get('type'), OtherChoiceAnswer::CHOICE_TYPES, true)),
                    Toggle::make('allow_other')->label('Tambahkan opsi "Lainnya" dengan isian singkat')->live()->default(false)->visible(fn (Get $get): bool => in_array($get('type'), OtherChoiceAnswer::CHOICE_TYPES, true)),
                    TextInput::make('other_placeholder')->label('Placeholder isian "Lainnya"')->placeholder(OtherChoiceAnswer::DEFAULT_PLACEHOLDER)->maxLength(255)->visible(fn (Get $get): bool => in_array($get('type'), OtherChoiceAnswer::CHOICE_TYPES, true) && (bool) $get('allow_other')),
                    Grid::make(4)->schema([
                        TextInput::make('scale_min')->label('Nilai minimum')->numeric()->minValue(0)->maxValue(1)->default(1),
                        TextInput::make('scale_max')->label('Nilai maksimum')->numeric()->minValue(2)->maxValue(10)->default(5),
                        TextInput::make('min_label')->label('Label minimum')->maxLength(100),
                        TextInput::make('max_label')->label('Label maksimum')->maxLength(100),
                    ])->visible(fn (Get $get): bool => $get('type') === 'linear_scale'),
                    TextInput::make('grid_rows_text')->label('Baris kisi')->helperText('Pisahkan baris dengan tanda |.')->visible(fn (Get $get): bool => in_array($get('type'), ['multiple_grid', 'checkbox_grid'], true)),
                    TextInput::make('grid_columns_text')->label('Kolom / pilihan kisi')->helperText('Pisahkan pilihan dengan tanda |.')->visible(fn (Get $get): bool => in_array($get('type'), ['multiple_grid', 'checkbox_grid'], true)),
                    Grid::make(3)->schema([
                        TextInput::make('cluster')->label('Kluster laporan')->placeholder('Kosong = saran otomatis · "-" = tanpa kluster')->maxLength(255),
                        TextInput::make('cluster_item')->label('Kode butir')->placeholder('Contoh: A5')->maxLength(40),
                        Select::make('cluster_expected')->label('Jawaban diharapkan (Ya/Tidak)')->options(SurveyCluster::EXPECTED_LABELS)->placeholder('Ya (bawaan)')->native(false),
                    ]),
                    Hidden::make('cluster_scoring'),
                    Hidden::make('cluster_order'),
                ])->columns(1)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? Str::limit((string) $state['label'], 100) : 'Pertanyaan baru')->columnSpanFull(),
            ])->visible(fn (): bool => $this->hasPreview),
        ]);
    }

    public function previewImport(): void
    {
        try {
            $state = $this->form->getState();
            if (! ($state['file'] ?? null)) {
                throw new \RuntimeException('Pilih file terlebih dahulu.');
            }
            $this->preview = SurveyFormImportService::inspect($state['file'], 'local');
            $this->hasPreview = true;
            $questions = collect($this->preview['questions'])->map(fn (array $question): array => self::questionToFormState($question))->all();
            $originalName = self::originalFileName($state);
            $isNonLevelOne = SurveyResultImportService::isNonLevelOneHeaders($this->preview['headers'] ?? []) || preg_match('/non[\s_-]*level/i', $originalName) === 1;
            $this->form->fill(array_merge($state, [
                'name' => filled($state['name'] ?? null) ? $state['name'] : self::suggestedFormName($originalName),
                'audience' => filled($state['audience'] ?? null)
                    ? $state['audience']
                    : (SurveyResultImportService::detectAudienceFromHeaders($this->preview['headers'] ?? [], $originalName) ?? 'peserta'),
                'questionnaire_level_id' => $state['questionnaire_level_id'] ?? QuestionnaireLevel::query()->where('code', $isNonLevelOne ? NonLevelOneClusterCatalog::LEVEL_CODE : LevelOneClusterCatalog::LEVEL_CODE)->value('id'),
                'questions' => $questions,
            ]));
            Notification::make()
                ->title('Preview berhasil dibuat')
                ->body(($this->preview['uses_structure_sheet'] ?? false)
                    ? 'Jenis pertanyaan, pilihan, skala, opsi "Lainnya", dan placeholder dibaca dari sheet "'.SurveyFormImportService::STRUCTURE_SHEET.'". Periksa sebelum import.'
                    : 'Jenis pertanyaan ditebak dari judul kolom dan isinya. Periksa kolom dan pertanyaan sebelum import.')
                ->success()
                ->send();
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membaca file')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    private static function questionToFormState(array $question): array
    {
        $config = is_array($question['config'] ?? null) ? $question['config'] : [];
        $joinLabels = static fn (mixed $items): string => collect(is_array($items) ? $items : [])
            ->map(fn ($item): string => is_array($item) ? (string) ($item['label'] ?? '') : (string) $item)
            ->filter()
            ->implode(' | ');

        return [
            'include' => (bool) ($question['include'] ?? true),
            'section' => $question['section'] ?? null,
            'section_description' => $question['section_description'] ?? null,
            'label' => $question['label'],
            'type' => $question['type'],
            'is_required' => (bool) ($question['is_required'] ?? false),
            'help_text' => $question['help_text'] ?? null,
            'placeholder' => $config['placeholder'] ?? null,
            'options_text' => $joinLabels($question['options'] ?? []),
            'allow_other' => OtherChoiceAnswer::isEnabled((string) $question['type'], $config),
            'other_placeholder' => $config['other_placeholder'] ?? null,
            'scale_min' => $config['scale_min'] ?? 1,
            'scale_max' => $config['scale_max'] ?? 5,
            'min_label' => $config['min_label'] ?? null,
            'max_label' => $config['max_label'] ?? null,
            'grid_rows_text' => $joinLabels($config['grid_rows'] ?? []),
            'grid_columns_text' => $joinLabels($config['grid_columns'] ?? []),
            'cluster' => $question['cluster'] ?? null,
            'cluster_item' => $config[SurveyCluster::CONFIG_ITEM] ?? null,
            'cluster_expected' => $config[SurveyCluster::CONFIG_EXPECTED] ?? null,
            'cluster_scoring' => $config[SurveyCluster::CONFIG_SCORING] ?? null,
            'cluster_order' => $config[SurveyCluster::CONFIG_ORDER] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function formStateToQuestion(array $state): array
    {
        $type = (string) ($state['type'] ?? 'text');
        $splitLabels = static fn (mixed $text): array => collect(preg_split('/\s*\|\s*/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $label): array => ['label' => trim($label)])
            ->values()
            ->all();

        $config = match (true) {
            in_array($type, ['text', 'textarea', 'number'], true) => ['placeholder' => (string) ($state['placeholder'] ?? '')],
            in_array($type, OtherChoiceAnswer::CHOICE_TYPES, true) && (bool) ($state['allow_other'] ?? false) => [
                'allow_other' => true,
                'other_placeholder' => (string) ($state['other_placeholder'] ?? ''),
            ],
            $type === 'linear_scale' => [
                'scale_min' => (int) ($state['scale_min'] ?? 1),
                'scale_max' => max((int) ($state['scale_max'] ?? 5), (int) ($state['scale_min'] ?? 1) + 1),
                'min_label' => (string) ($state['min_label'] ?? ''),
                'max_label' => (string) ($state['max_label'] ?? ''),
            ],
            in_array($type, ['multiple_grid', 'checkbox_grid'], true) => [
                'grid_rows' => $splitLabels($state['grid_rows_text'] ?? ''),
                'grid_columns' => $splitLabels($state['grid_columns_text'] ?? ''),
            ],
            default => [],
        };

        $config += array_filter([
            SurveyCluster::CONFIG_ITEM => trim((string) ($state['cluster_item'] ?? '')),
            SurveyCluster::CONFIG_EXPECTED => (string) ($state['cluster_expected'] ?? ''),
            SurveyCluster::CONFIG_SCORING => (string) ($state['cluster_scoring'] ?? ''),
            SurveyCluster::CONFIG_ORDER => (string) ($state['cluster_order'] ?? ''),
        ], fn (string $value): bool => $value !== '');

        return [
            'cluster' => filled($state['cluster'] ?? null) ? trim((string) $state['cluster']) : null,
            'label' => $state['label'] ?? '',
            'type' => $type,
            'is_required' => (bool) ($state['is_required'] ?? false),
            'help_text' => $state['help_text'] ?? null,
            'section' => $state['section'] ?? null,
            'section_description' => $state['section_description'] ?? null,
            'config' => $config,
            'options' => in_array($type, OtherChoiceAnswer::CHOICE_TYPES, true) ? $splitLabels($state['options_text'] ?? '') : [],
        ];
    }

    /**
     * Nama asli file yang diunggah (FileUpload menyimpannya di "file_name").
     *
     * @param  array<string, mixed>  $state
     */
    private static function originalFileName(array $state): string
    {
        $names = $state['file_name'] ?? null;
        $name = is_array($names) ? (string) (array_values($names)[0] ?? '') : (string) $names;
        if ($name === '') {
            $file = $state['file'] ?? null;
            $name = (string) (is_array($file) ? (array_values($file)[0] ?? '') : $file);
        }

        return basename($name !== '' ? $name : 'file.xlsx');
    }

    /**
     * @return array<int, string>
     */
    private static function levelOptions(): array
    {
        return QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (QuestionnaireLevel $level): array => [$level->id => $level->shortName()])->all();
    }

    private static function suggestedFormName(string $fileName): string
    {
        $name = trim((string) preg_replace('/^(import|template)\s+/i', '', pathinfo($fileName, PATHINFO_FILENAME)));

        return $name !== '' ? $name : 'Form hasil import';
    }

    public function importForm(): void
    {
        try {
            $state = $this->form->getState();
            $questions = array_values(array_filter(array_map(
                static fn (array $question): ?array => ($question['include'] ?? true) ? self::formStateToQuestion($question) : null,
                $state['questions'] ?? [],
            ), static fn ($question): bool => is_array($question)));
            if ($questions === []) {
                throw new \RuntimeException('Tidak ada kolom yang dipilih untuk dijadikan pertanyaan.');
            }

            $form = SurveyFormImportService::createFormFromImport([
                'name' => $state['name'] ?? 'Form hasil import',
                'description' => $state['description'] ?? null,
                'audience' => $state['audience'] ?? 'pengawas',
                'section_title' => $state['section_title'] ?? 'Pertanyaan hasil import',
                'questions' => $questions,
                'filename' => self::originalFileName($state),
                'assessment_session_id' => filled($state['assessment_session_id'] ?? null) ? (int) $state['assessment_session_id'] : null,
                'survey_cluster_scheme_id' => filled($state['survey_cluster_scheme_id'] ?? null) ? (int) $state['survey_cluster_scheme_id'] : null,
                'questionnaire_level_id' => filled($state['questionnaire_level_id'] ?? null) ? (int) $state['questionnaire_level_id'] : null,
                'tuk_types' => $state['tuk_types'] ?? null,
            ], auth()->id());

            Notification::make()->title('Template kuesioner berhasil diimport')->body('Pertanyaan sudah dibuat sebagai draf. Periksa lalu publikasikan template.')->success()->send();
            $this->redirect(SurveyFormResource::getUrl('edit', ['record' => $form]));
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Notification::make()->title('Import gagal')->body($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadNonLevelOneTemplate')
                ->label('Unduh template Non Level 1')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Unduh template impor kuesioner Non Level 1')
                ->modalDescription('Template berisi pertanyaan sesuai Google Form Non Level 1 beserta sheet "'.SurveyFormImportService::STRUCTURE_SHEET.'" (jenis, pilihan, bagian, dan kluster). Unggah kembali file ini di halaman ini untuk membuat template kuesioner.')
                ->modalSubmitActionLabel('Unduh')
                ->schema([
                    Select::make('audience')
                        ->label('Kuesioner untuk')
                        ->options(collect(NonLevelOneForms::definitions())->mapWithKeys(fn (array $definition, string $audience): array => [$audience => RespondentType::FORM_LABELS[$audience]])->all())
                        ->native(false)
                        ->required(),
                ])
                ->action(fn (array $data): BinaryFileResponse => $this->downloadNonLevelOneTemplate((string) $data['audience'])),
            Action::make('back')->label('Kembali')->url(SurveyFormResource::getUrl('index'))->color('gray'),
        ];
    }

    private function downloadNonLevelOneTemplate(string $audience): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'nl1').'.xlsx';
        (new NonLevelOneTemplateWriter)->write($audience, $path);

        return response()->download($path, NonLevelOneTemplateWriter::fileName($audience))->deleteFileAfterSend();
    }
}
