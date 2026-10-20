<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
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

    public bool $cleaningReviewDialogOpen = false;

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
                    FileUpload::make('file')->label('File hasil Excel / CSV')->disk('local')->directory('survey-result-imports')->live()->afterStateUpdated(function (): void {
                        $this->hasPreview = false;
                        $this->preview = [];
                        $this->data['cleaning_actions'] = [];
                        $this->data['cleaning_replacements'] = [];
                        $this->previewDialogOpen = false;
                        $this->cleaningReviewDialogOpen = false;
                    })->acceptedFileTypes([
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

                            return [$form->id => ($program ? $program.' · ' : '').$form->name];
                        })->all();
                    })->searchable()->native(false)->required(fn (Get $get): bool => $get('mode') === 'existing')->visible(fn (Get $get): bool => $get('mode') === 'existing'),
                    TextInput::make('name')->label('Nama form baru')->placeholder('Contoh: Kuesioner Pengawas Ujian')->required(fn (Get $get): bool => $get('mode') === 'new')->visible(fn (Get $get): bool => $get('mode') === 'new'),
                    Textarea::make('description')->label('Deskripsi form baru')->rows(3)->autosize()->visible(fn (Get $get): bool => $get('mode') === 'new'),
                ])->columns(1),

        ]);
    }

    public function mappingOptions(): array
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
                $options['question:'.$question->id] = Str::limit($question->label, 140);
            }
        }

        return $options;
    }

    public function previewImport(): void
    {
        try {
            $state = array_merge($this->data ?? [], $this->form->getState());
            if (! ($state['file'] ?? null)) {
                throw new \RuntimeException('Pilih file hasil terlebih dahulu.');
            }
            $inspected = SurveyResultImportService::inspect($state['file'], 'local');
            // Keep only a small sample in Livewire state; never serialize every source row to the browser.
            $this->preview = $inspected;
            unset($this->preview['rows']);
            $this->hasPreview = true;
            $this->previewDialogOpen = true;
            $this->previewDialogMinimized = false;
            $this->previewDialogMaximized = false;
            $this->cleaningReviewDialogOpen = false;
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
            $this->data = array_merge($state, ['mapping' => $mapping, 'new_questions' => $newQuestions]);
            $this->preview['cleaning_profiles'] = $this->buildCleaningProfiles($inspected, $this->data);
            unset($this->preview['value_profiles']);
            $this->data['cleaning_actions'] = $this->defaultCleaningActions($this->preview['cleaning_profiles']);
            $this->data['cleaning_replacements'] = [];
            $this->form->fill($this->data);
            Notification::make()->title('Preview hasil siap')->body(number_format((int) $this->preview['total_rows'], 0, ',', '.').' baris terdeteksi. Periksa pemetaan sebelum import.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal membaca file')->body($e->getMessage())->danger()->send();
        }
    }

    public function importResults(): void
    {
        try {
            if ($this->importBatchId) {
                $activeBatch = SurveyImportBatch::find($this->importBatchId);
                if ($activeBatch && in_array($activeBatch->status, ['queued', 'processing'], true)) {
                    throw new \RuntimeException('Import masih berjalan. Tunggu sampai status batch selesai sebelum memulai import baru.');
                }
                if ($activeBatch && in_array($activeBatch->status, ['completed', 'completed_with_errors'], true) && (int) $activeBatch->success_rows > 0) {
                    throw new \RuntimeException('Import ini sudah selesai dan memiliki data berhasil. Untuk mencegah data ganda, jangan jalankan file yang sama kembali.');
                }
            }

            $state = array_merge($this->data ?? [], $this->form->getState());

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

                $mapping = $state['mapping'] ?? [];
                if ($mapping === []) {
                    $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version);
                    $mapping = array_map(fn (array $item): array => $item + ['source_label' => $item['source']], $mapping);
                }
                $newQuestions = $state['new_questions'] ?? [];
                if ($newQuestions === []) {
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
                }

                $this->data = array_merge($state, ['mapping' => $mapping, 'new_questions' => $newQuestions]);
                $this->preview['cleaning_profiles'] = $this->buildCleaningProfiles($inspected, $this->data);
                unset($this->preview['value_profiles']);
                $this->data['cleaning_actions'] = $this->defaultCleaningActions($this->preview['cleaning_profiles']);
                $this->data['cleaning_replacements'] = [];
                $this->form->fill($this->data);
                $state = array_merge($this->data ?? [], $this->form->getState());
            }

            $filePath = self::pathFromState($state['file'] ?? null);
            if ($filePath === '') {
                throw new \RuntimeException('File hasil tidak ditemukan. Unggah file lalu klik Preview hasil sebelum import.');
            }
            $verifiedInspection = SurveyResultImportService::inspect($filePath, 'local');
            $oldCleaningProfiles = $this->preview['cleaning_profiles'] ?? [];
            $oldCleaningReplacements = $state['cleaning_replacements'] ?? [];
            $cleaningProfiles = $this->buildCleaningProfiles($verifiedInspection, $state);
            $cleaningActions = $this->reconcileCleaningActions(
                $oldCleaningProfiles,
                $state['cleaning_actions'] ?? [],
                $cleaningProfiles,
            );
            $cleaningReplacements = $this->reconcileCleaningReplacements(
                $oldCleaningProfiles,
                $oldCleaningReplacements,
                $cleaningProfiles,
            );
            $this->preview['cleaning_profiles'] = $cleaningProfiles;
            unset($this->preview['value_profiles']);
            $this->data['cleaning_actions'] = $cleaningActions;
            $this->data['cleaning_replacements'] = $cleaningReplacements;
            $state['cleaning_actions'] = $cleaningActions;
            $state['cleaning_replacements'] = $cleaningReplacements;

            if ($this->hasUnreviewedCleaningValues($cleaningProfiles, $cleaningActions, $cleaningReplacements)) {
                $this->previewTab = 'cleaning';
                $this->previewDialogOpen = true;
                $this->cleaningReviewDialogOpen = true;
                $this->form->fill($this->data);
                Notification::make()
                    ->title('Pembersihan data perlu ditinjau ulang')
                    ->body('Pilihan jawaban atau data sumber berubah. Periksa kembali nilai yang ditandai sebelum import.')
                    ->warning()
                    ->send();

                return;
            }
            $cleaningRules = $this->compileCleaningRules($cleaningProfiles, $cleaningActions, $cleaningReplacements);

            $form = null;
            if (($state['mode'] ?? 'existing') === 'new') {
                $questions = [];
                foreach (($state['new_questions'] ?? $this->preview['questions'] ?? []) as $q) {
                    $label = trim((string) ($q['label'] ?? ''));
                    if ($label === '' || SurveyResultImportService::isNonQuestionHeader($label)) {
                        continue;
                    }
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
                        'options' => array_values(array_filter(array_map('trim', $options), fn (string $option): bool => $option !== '')),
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
                'cleaning_rules' => $cleaningRules,
            ], auth()->id());

            $this->importBatchId = $batch->id;
            $this->importProgress = $this->progressFromBatch($batch);
            $this->importFinished = false;
            $this->previewTab = 'progress';
            $this->previewDialogOpen = true;
            $this->previewDialogMinimized = false;
            $this->previewDialogMaximized = false;
            Notification::make()->title('Import dimulai')->body('Pantau progres import langsung di dialog ini.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Import hasil gagal')->body($e->getMessage())->danger()->send();
        }
    }

    public function minimizePreviewDialog(): void
    {
        $this->previewDialogMinimized = ! $this->previewDialogMinimized;
        if ($this->previewDialogMinimized) {
            $this->previewDialogMaximized = false;
        }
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
        $this->cleaningReviewDialogOpen = false;
    }

    public function openPreviewDialog(): void
    {
        if (! $this->hasPreview) {
            return;
        }
        $this->previewDialogOpen = true;
        $this->previewDialogMinimized = false;
    }

    public function setPreviewTab(string $tab): void
    {
        $allowedTabs = ['analysis', 'cleaning', 'configuration', 'preview', 'progress'];
        $tab = in_array($tab, $allowedTabs, true) ? $tab : 'analysis';

        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $hasLegacyProfile = array_filter(
            $profiles,
            static fn (array $profile): bool => ! isset($profile['type'], $profile['config']),
        ) !== [];
        $profilesNeedRefresh = $tab === 'cleaning'
            || $tab === 'preview'
            || ($tab === 'configuration' && ($profiles === [] || $hasLegacyProfile));

        if ($profilesNeedRefresh) {
            try {
                $this->refreshCleaningProfiles();
            } catch (Throwable $exception) {
                Notification::make()
                    ->title('Gagal memeriksa data')
                    ->body($exception->getMessage())
                    ->danger()
                    ->send();

                return;
            }
        }

        if (in_array($tab, ['configuration', 'preview'], true) && $this->hasCleaningIssues()) {
            Notification::make()
                ->title('Data perlu diperbaiki')
                ->body('Masih ada nilai yang belum cocok dengan tipe jawaban tujuan. Periksa daftar nilai, pilih tindakan, atau masukkan koreksi yang valid sebelum melanjutkan.')
                ->warning()
                ->send();

            $this->previewTab = 'cleaning';
            $this->cleaningReviewDialogOpen = true;
            $this->dispatch('import-preview-tab-changed');

            return;
        }

        $this->previewTab = $tab;
        $this->cleaningReviewDialogOpen = false;
        $this->dispatch('import-preview-tab-changed');
    }

    public function closeCleaningReviewDialog(): void
    {
        $this->cleaningReviewDialogOpen = false;
    }

    public function hasCleaningIssues(): bool
    {
        return $this->cleaningIssueCount() > 0;
    }

    public function cleaningIssueCount(): int
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $actions = $this->data['cleaning_actions'] ?? [];
        $replacements = $this->data['cleaning_replacements'] ?? [];
        $issueCount = 0;

        foreach ($profiles as $profileIndex => $profile) {
            $issueCount += (int) ($profile['omitted_distinct_count'] ?? 0);
            foreach ($profile['values'] as $valueIndex => $value) {
                $action = (string) ($actions[$profileIndex][$valueIndex] ?? 'review');
                $cleanedValue = $this->cleaningValueForAction(
                    $profile,
                    $value,
                    $action,
                    (string) ($replacements[$profileIndex][$valueIndex] ?? ''),
                );
                if ($action === 'review' || ($action !== 'skip' && ($cleanedValue === null || ! SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'] ?? 'radio',
                    $cleanedValue,
                    $profile['options'] ?? [],
                    $profile['config'] ?? [],
                )))) {
                    $issueCount++;
                }
            }
        }

        return $issueCount;
    }

    public function isCleaningValueResolved(int $profileIndex, int $valueIndex): bool
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        $value = $profile['values'][$valueIndex] ?? null;
        if (! $profile || ! $value) {
            return false;
        }

        $action = (string) ($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'review');
        $cleanedValue = $this->cleaningValueForAction(
            $profile,
            $value,
            $action,
            (string) ($this->data['cleaning_replacements'][$profileIndex][$valueIndex] ?? ''),
        );

        return $action !== 'review'
            && ($action === 'skip' || ($cleanedValue !== null && SurveyResultImportService::isValidImportedAnswer(
                $profile['type'] ?? 'radio',
                $cleanedValue,
                $profile['options'] ?? [],
                $profile['config'] ?? [],
            )));
    }

    public function cleaningValueStatusLabel(int $profileIndex, int $valueIndex): string
    {
        if (! $this->isCleaningValueResolved($profileIndex, $valueIndex)) {
            return 'Perlu ditinjau';
        }

        return match ($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'keep') {
            'skip' => 'Dikosongkan',
            'keep' => 'Sesuai',
            default => 'Diperbaiki',
        };
    }

    public function cleaningTypeLabel(string $type): string
    {
        return match ($type) {
            'radio' => 'Pilihan ganda',
            'select' => 'Drop-down',
            'checkbox' => 'Kotak centang',
            'multiple_grid' => 'Kisi pilihan ganda',
            'checkbox_grid' => 'Kisi kotak centang',
            'number' => 'Angka',
            'linear_scale' => 'Skala linear',
            'rating' => 'Rating',
            'date' => 'Tanggal',
            'time' => 'Waktu',
            default => 'Jawaban',
        };
    }

    public function cleaningProfiles(): array
    {
        return $this->preview['cleaning_profiles'] ?? [];
    }

    private function refreshCleaningProfiles(): void
    {
        $state = $this->data ?? [];
        $filePath = self::pathFromState($state['file'] ?? null);
        if ($filePath === '') {
            return;
        }

        $inspected = SurveyResultImportService::inspect($filePath, 'local');
        $oldProfiles = $this->preview['cleaning_profiles'] ?? [];
        $newProfiles = $this->buildCleaningProfiles($inspected, $state);
        $this->data['cleaning_actions'] = $this->reconcileCleaningActions(
            $oldProfiles,
            $state['cleaning_actions'] ?? [],
            $newProfiles,
        );
        $this->data['cleaning_replacements'] = $this->reconcileCleaningReplacements(
            $oldProfiles,
            $state['cleaning_replacements'] ?? [],
            $newProfiles,
        );
        $this->preview['cleaning_profiles'] = $newProfiles;
    }

    private function buildCleaningProfiles(array $inspected, array $state): array
    {
        $cleanableTypes = ['radio', 'select', 'checkbox', 'multiple_grid', 'checkbox_grid', 'number', 'linear_scale', 'rating', 'date', 'time'];
        $questionsBySource = [];
        if (($state['mode'] ?? 'existing') === 'existing') {
            foreach ($inspected['questions'] ?? [] as $index => $question) {
                $source = (string) ($inspected['headers'][$index] ?? '');
                if ($source !== '' && in_array($question['type'] ?? '', $cleanableTypes, true)) {
                    $questionsBySource[$source] = [
                        'type' => $question['type'],
                        'options' => $question['options'] ?? [],
                        'config' => $question['config'] ?? [],
                    ];
                }
            }
        }

        if (($state['mode'] ?? 'existing') === 'new') {
            foreach ($state['new_questions'] ?? [] as $question) {
                $source = (string) ($question['source'] ?? '');
                $type = (string) ($question['type'] ?? '');
                if ($source === '' || ! in_array($type, $cleanableTypes, true)) {
                    continue;
                }

                $optionsText = trim((string) ($question['options_text'] ?? ''));
                $options = $optionsText === ''
                    ? ($question['options'] ?? [])
                    : (preg_split('/[\r\n|]+/', $optionsText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
                $config = is_array($question['config'] ?? null) ? $question['config'] : [];
                foreach (['grid_columns', 'grid_rows'] as $gridKey) {
                    $textKey = $gridKey.'_text';
                    if (trim((string) ($config[$textKey] ?? '')) !== '') {
                        $config[$gridKey] = array_map(
                            static fn (string $label): array => ['label' => trim($label)],
                            preg_split('/[\r\n|]+/', (string) $config[$textKey], -1, PREG_SPLIT_NO_EMPTY) ?: [],
                        );
                    }
                }
                $questionsBySource[$source] = [
                    'type' => $type,
                    'options' => array_values(array_filter(array_map('trim', $options), fn (string $option): bool => $option !== '')),
                    'config' => $config,
                ];
            }
        } elseif (! empty($state['target_form_id'])) {
            $form = SurveyForm::find((int) $state['target_form_id']);
            $version = $form?->versions()->orderByDesc('version')->first();
            $questions = $version?->sections()->with('questions.options')->get()->flatMap->questions->keyBy('id') ?? collect();

            foreach ($state['mapping'] ?? [] as $map) {
                $source = (string) ($map['source'] ?? '');
                $target = (string) ($map['target'] ?? '');
                if ($source === '') {
                    continue;
                }
                if (! Str::startsWith($target, 'question:')) {
                    unset($questionsBySource[$source]);

                    continue;
                }

                $question = $questions->get((int) Str::after($target, 'question:'));
                if (! $question) {
                    unset($questionsBySource[$source]);

                    continue;
                }

                if (! in_array($question->type, $cleanableTypes, true)) {
                    unset($questionsBySource[$source]);

                    continue;
                }

                $options = in_array($question->type, ['multiple_grid', 'checkbox_grid'], true)
                    ? collect($question->config['grid_columns'] ?? [])->pluck('label')->all()
                    : $question->options->pluck('label')->all();
                $questionsBySource[$source] = [
                    'type' => $question->type,
                    'options' => $options,
                    'config' => $question->config ?? [],
                ];
            }
        }

        $profiles = [];
        foreach ($inspected['value_profiles'] ?? [] as $valueProfile) {
            $source = (string) ($valueProfile['source'] ?? '');
            $question = $questionsBySource[$source] ?? null;
            if (! $question) {
                continue;
            }
            $profile = [
                'source' => $source,
                'type' => $question['type'],
                'options' => $question['options'],
                'config' => $question['config'],
                'values' => array_values(array_filter($valueProfile['values'] ?? [], fn (array $value): bool => trim((string) ($value['value'] ?? '')) !== '')),
                'omitted_distinct_count' => (int) ($valueProfile['omitted_distinct_count'] ?? 0),
                'omitted_answer_count' => (int) ($valueProfile['omitted_answer_count'] ?? 0),
            ];
            foreach ($profile['values'] as &$value) {
                $value['is_valid'] = SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'],
                    (string) $value['value'],
                    $profile['options'],
                    $profile['config'],
                );
            }
            unset($value);
            usort($profile['values'], static fn (array $left, array $right): int => (int) $left['is_valid'] <=> (int) $right['is_valid']);
            $profiles[] = $profile;
        }

        return $profiles;
    }

    private function defaultCleaningActions(array $profiles): array
    {
        $actions = [];
        foreach ($profiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $optionIndex = in_array($profile['type'], ['radio', 'select', 'checkbox', 'multiple_grid', 'checkbox_grid'], true)
                    ? SurveyResultImportService::suggestedChoiceIndex((string) $value['value'], $profile['options'])
                    : null;
                $actions[$profileIndex][$valueIndex] = ! $value['is_valid']
                    ? 'review'
                    : ($optionIndex === null ? 'keep' : 'map:'.$optionIndex);
            }
        }

        return $actions;
    }

    private function reconcileCleaningActions(array $oldProfiles, array $oldActions, array $newProfiles): array
    {
        $defaultActions = $this->defaultCleaningActions($newProfiles);
        $oldProfilesBySource = [];
        foreach ($oldProfiles as $profileIndex => $profile) {
            $oldValues = [];
            foreach ($profile['values'] as $valueIndex => $value) {
                $oldValues[(string) $value['value']] = [
                    'action' => (string) ($oldActions[$profileIndex][$valueIndex] ?? 'review'),
                    'options' => $profile['options'],
                ];
            }
            $oldProfilesBySource[$profile['source']] = $oldValues;
        }

        $actions = [];
        foreach ($newProfiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $sourceValue = (string) $value['value'];
                $oldValue = $oldProfilesBySource[$profile['source']][$sourceValue] ?? null;
                if (! $oldValue) {
                    $actions[$profileIndex][$valueIndex] = $defaultActions[$profileIndex][$valueIndex] ?? 'review';

                    continue;
                }

                $oldAction = $oldValue['action'];
                if (in_array($oldAction, ['keep', 'skip', 'review', 'replace'], true)) {
                    $actions[$profileIndex][$valueIndex] = $oldAction;

                    continue;
                }

                if (preg_match('/^map:(\d+)$/', $oldAction, $matches) !== 1
                    || ! array_key_exists((int) $matches[1], $oldValue['options'])) {
                    $actions[$profileIndex][$valueIndex] = 'review';

                    continue;
                }

                $oldOption = (string) $oldValue['options'][(int) $matches[1]];
                $newOptionIndex = SurveyResultImportService::suggestedChoiceIndex($oldOption, $profile['options']);
                $actions[$profileIndex][$valueIndex] = $newOptionIndex === null ? 'review' : 'map:'.$newOptionIndex;
            }
        }

        return $actions;
    }

    private function reconcileCleaningReplacements(array $oldProfiles, array $oldReplacements, array $newProfiles): array
    {
        $oldValues = [];
        foreach ($oldProfiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $oldValues[$profile['source']][(string) $value['value']] = (string) ($oldReplacements[$profileIndex][$valueIndex] ?? '');
            }
        }

        $replacements = [];
        foreach ($newProfiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $replacements[$profileIndex][$valueIndex] = $oldValues[$profile['source']][(string) $value['value']] ?? '';
            }
        }

        return $replacements;
    }

    private function cleaningValueForAction(array $profile, array $value, string $action, string $replacement): ?string
    {
        $sourceValue = (string) ($value['value'] ?? '');
        if ($action === 'skip') {
            return null;
        }
        if ($action === 'keep') {
            return SurveyResultImportService::normalizeImportedAnswer($profile['type'] ?? 'radio', $sourceValue, $profile['options'] ?? []);
        }
        if ($action === 'replace') {
            return SurveyResultImportService::normalizeImportedAnswer($profile['type'] ?? 'radio', $replacement, $profile['options'] ?? []);
        }
        if (preg_match('/^map:(\d+)$/', $action, $matches) === 1
            && array_key_exists((int) $matches[1], $profile['options'] ?? [])) {
            return (string) $profile['options'][(int) $matches[1]];
        }

        return null;
    }

    private function hasUnreviewedCleaningValues(array $profiles, array $actions, array $replacements = []): bool
    {
        $issueCount = 0;
        foreach ($profiles as $profileIndex => $profile) {
            $issueCount += (int) ($profile['omitted_distinct_count'] ?? 0);
            foreach ($profile['values'] as $valueIndex => $value) {
                $action = (string) ($actions[$profileIndex][$valueIndex] ?? 'review');
                $cleanedValue = $this->cleaningValueForAction(
                    $profile,
                    $value,
                    $action,
                    (string) ($replacements[$profileIndex][$valueIndex] ?? ''),
                );
                if ($action === 'review' || ($action !== 'skip' && ($cleanedValue === null || ! SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'] ?? 'radio',
                    $cleanedValue,
                    $profile['options'] ?? [],
                    $profile['config'] ?? [],
                )))) {
                    $issueCount++;
                }
            }
        }

        return $issueCount > 0;
    }

    private function compileCleaningRules(array $profiles, array $actions, array $replacements = []): array
    {
        $rules = [];
        foreach ($profiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $sourceValue = (string) ($value['value'] ?? '');
                $action = (string) ($actions[$profileIndex][$valueIndex] ?? 'review');
                if ($action === 'review') {
                    throw new \RuntimeException('Masih ada nilai yang perlu ditinjau pada kolom "'.$profile['source'].'".');
                }
                if ($action === 'replace' && trim((string) ($replacements[$profileIndex][$valueIndex] ?? '')) === '') {
                    throw new \RuntimeException('Masukkan nilai pengganti untuk "'.$sourceValue.'" pada kolom "'.$profile['source'].'".');
                }

                $cleanedValue = $this->cleaningValueForAction(
                    $profile,
                    $value,
                    $action,
                    (string) ($replacements[$profileIndex][$valueIndex] ?? ''),
                );
                if ($action !== 'skip' && ($cleanedValue === null || ! SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'] ?? 'radio',
                    $cleanedValue,
                    $profile['options'] ?? [],
                    $profile['config'] ?? [],
                ))) {
                    throw new \RuntimeException('Nilai untuk kolom "'.$profile['source'].'" belum sesuai dengan tipe jawaban "'.($profile['type'] ?? 'pilihan').'".');
                }

                $rules[$profile['source']][$sourceValue] = $cleanedValue ?? '';
            }
            if (($profile['omitted_distinct_count'] ?? 0) > 0) {
                throw new \RuntimeException('Kolom "'.$profile['source'].'" memiliki nilai unik yang belum ditampilkan. Unggah file dengan kelompok data lebih kecil agar seluruh nilai dapat ditinjau sebelum import.');
            }
        }

        return $rules;
    }

    public function refreshImportProgress(): void
    {
        if (! $this->importBatchId || $this->importFinished) {
            return;
        }

        $batch = SurveyImportBatch::find($this->importBatchId);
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
                'completed' => number_format($batch->success_rows, 0, ',', '.').' hasil berhasil masuk.',
                'completed_with_errors' => number_format($batch->success_rows, 0, ',', '.').' berhasil, '.number_format($batch->failed_rows, 0, ',', '.').' gagal. Periksa Batch Import untuk detail.',
                default => $batch->error_summary ?: 'Import gagal diproses.',
            };
            Notification::make()
                ->title($batch->status === 'failed' ? 'Import gagal' : 'Import selesai')
                ->body($message)
                ->color($batch->status === 'failed' ? 'danger' : ($batch->failed_rows > 0 ? 'warning' : 'success'))
                ->send();
        }
    }

    private function progressFromBatch(SurveyImportBatch $batch): array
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
            if (is_array($file)) {
                $file = $file['path'] ?? $file['name'] ?? null;
            }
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
            Action::make('preview')->label('Preview hasil')->icon('heroicon-o-eye')->color('gray')->action(function (): void {
                $this->previewImport();
            }),
            Action::make('import')->label('Import hasil')->icon('heroicon-o-arrow-up-tray')->color('success')->requiresConfirmation()->modalHeading('Import hasil lama?')->modalDescription('Setiap baris akan menjadi satu hasil pengisian. Pastikan form dan pemetaan kolom sudah benar.')->visible(fn (): bool => $this->hasPreview)->action('importResults'),
            Action::make('back')->label('Kembali')->url(SurveySubmissionResource::getUrl('index'))->color('gray'),
        ];
    }
}
