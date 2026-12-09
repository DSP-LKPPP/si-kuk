<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyImportBatch;
use App\Services\SurveyFormImportService;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    public string $cleaningFilterTab = 'review';

    public bool $rawDataModalOpen = false;

    public array $rawRowsData = [];

    public int $rawDataPage = 1;

    public ?int $rawInspectionProfileIndex = null;

    public ?int $rawInspectionValueIndex = null;

    public string $rawInspectionColumn = '';

    public ?string $rawInspectionValue = null;

    public bool $rowDetailModalOpen = false;

    public array $selectedRowDetail = [];

    public ?int $importBatchId = null;

    public array $importProgress = [];

    public array $importFailedRows = [];

    public bool $importFinished = false;

    public bool $googleFormStandardModalOpen = false;

    public string $standardSpecTab = 'peserta_online';

    public string $cleaningViewMode = 'spreadsheet';

    public int $sheetPage = 1;

    public int $sheetPerPage = 15;

    public string $sheetColumnScope = 'priority';

    public string $sheetRowScope = 'all';

    public string $sheetSearch = '';

    public bool $spreadsheetSyncAllIdentical = true;

    public int $selectedMetadataTab = 0;

    public string $metadataValueFilter = 'modified';

    public array $autoCorrectionSummary = [
        'modified_values' => 0,
        'modified_rows' => 0,
        'unified_clusters' => 0,
        'question_fixes' => 0,
    ];

    public string $bulkUnifyColumn = '';

    public string $bulkUnifyKeyword = '';

    public string $bulkUnifyTarget = '';

    public function mount(): void
    {
        $sessionId = request()->integer('assessment_session_id') ?: null;
        $audience = (string) request()->query('audience', 'peserta');
        if (! in_array($audience, ['peserta', 'pelaksana', 'pengawas'], true)) {
            $audience = 'peserta';
        }
        $defaultTypeId = QuestionnaireType::query()->where('is_active', true)->orderBy('id')->value('id');
        $defaultLevelId = QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->value('id');

        $this->form->fill([
            'mode' => 'existing',
            'session_mode' => $sessionId ? 'existing' : 'split_by_execution',
            'audience' => $audience,
            'assessment_session_id' => $sessionId,
            'delivery_mode' => 'online',
            'questionnaire_type_id' => $defaultTypeId,
            'questionnaire_level_id' => $defaultLevelId,
        ]);

        // Pulihkan otomatis progres import yang sedang berjalan (atau baru selesai) saat pengguna kembali dari menu lain
        $dismissedBatchId = (int) session('dismissed_import_batch_id', 0);
        $recentBatch = SurveyImportBatch::query()
            ->when(auth()->id(), fn ($q, $uid) => $q->where('uploaded_by', $uid))
            ->where(function ($q): void {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere('finished_at', '>=', now()->subMinutes(5));
            })
            ->latest('id')
            ->first();

        if ($recentBatch && ($recentBatch->id !== $dismissedBatchId || in_array($recentBatch->status, ['queued', 'processing'], true))) {
            $this->importBatchId = $recentBatch->id;
            $this->importProgress = $this->progressFromBatch($recentBatch);
            $this->importFinished = in_array($recentBatch->status, ['completed', 'completed_with_errors', 'failed'], true);
            $this->previewTab = 'progress';
            $this->previewDialogOpen = true;
            $this->previewDialogMinimized = true;
            if ($this->importFinished && $recentBatch->failed_rows > 0) {
                $this->importFailedRows = $recentBatch->rows()
                    ->where('status', 'failed')
                    ->orderBy('row_number')
                    ->limit(12)
                    ->get(['row_number', 'error_message', 'source_data'])
                    ->map(fn ($row): array => [
                        'row_number' => $row->row_number,
                        'error_message' => $row->error_message,
                        'source_data' => $row->source_data,
                    ])->all();
            }
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Sumber hasil & Data Pelaksana Ujian')
                ->description('Unggah file hasil kuesioner. Sistem otomatis mengelompokkan dan menghubungkan file Peserta, Pengawas, dan Penyelenggara berdasarkan kombinasi Pelaksana Uji Kompetensi + Tanggal Pelaksanaan + Nama Pengawas + Lokasi.')
                ->schema([
                    FileUpload::make('file')
                        ->label('File Peserta (Wajib)')
                        ->disk('local')
                        ->directory(fn (Get $get): string => 'riwayat-import-excel/'.now()->format('Y-m').'/'.now()->format('Y-m-d').'/peserta')
                        ->storeFileNamesIn('original_client_filename')
                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file, Get $get): string {
                            $originalName = $file->getClientOriginalName();
                            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'xlsx');
                            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                            $slug = Str::limit(Str::slug($baseName) ?: 'kuesioner-peserta', 70, '');

                            return now()->format('Ymd_His').'_peserta_'.$slug.'.'.$ext;
                        })
                        ->live()
                        ->afterStateUpdated(function (): void {
                            $this->hasPreview = false;
                            $this->preview = [];
                            $this->data['cleaning_actions'] = [];
                            $this->data['cleaning_replacements'] = [];
                            $this->data['cleaning_keep_original'] = [];
                            $this->data['metadata_replacements'] = [];
                            $this->data['cell_overrides'] = [];
                            $this->sheetPage = 1;
                            $this->previewDialogOpen = false;
                            $this->cleaningReviewDialogOpen = false;
                        })
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                        ])
                        ->maxSize(20480)
                        ->required()
                        ->helperText('Maksimal 20 MB. File Peserta wajib diunggah untuk semua mode.'),

                    FileUpload::make('file_pengawas')
                        ->label('File Pengawas (Onsite)')
                        ->disk('local')
                        ->directory(fn (Get $get): string => 'riwayat-import-excel/'.now()->format('Y-m').'/'.now()->format('Y-m-d').'/pengawas')
                        ->storeFileNamesIn('original_client_filename_pengawas')
                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file, Get $get): string {
                            $originalName = $file->getClientOriginalName();
                            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'xlsx');
                            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                            $slug = Str::limit(Str::slug($baseName) ?: 'kuesioner-pengawas', 70, '');

                            return now()->format('Ymd_His').'_pengawas_'.$slug.'.'.$ext;
                        })
                        ->live()
                        ->afterStateUpdated(function (): void {
                            $this->hasPreview = false;
                            $this->preview = [];
                            $this->data['cleaning_actions'] = [];
                            $this->data['cleaning_replacements'] = [];
                            $this->data['cleaning_keep_original'] = [];
                            $this->data['metadata_replacements'] = [];
                            $this->data['cell_overrides'] = [];
                            $this->sheetPage = 1;
                            $this->previewDialogOpen = false;
                            $this->cleaningReviewDialogOpen = false;
                        })
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                        ])
                        ->maxSize(20480)
                        ->visible(fn (Get $get): bool => ($get('delivery_mode') ?? 'online') === 'ujian_daerah')
                        ->required(fn (Get $get): bool => ($get('delivery_mode') ?? 'online') === 'ujian_daerah')
                        ->helperText('Wajib untuk mode Ujian Daerah. Maksimal 20 MB. File akan digabungkan otomatis berdasarkan Pelaksana + Tanggal Pelaksanaan.'),

                    FileUpload::make('file_penyelenggara')
                        ->label('File Penyelenggara (Onsite)')
                        ->disk('local')
                        ->directory(fn (Get $get): string => 'riwayat-import-excel/'.now()->format('Y-m').'/'.now()->format('Y-m-d').'/penyelenggara')
                        ->storeFileNamesIn('original_client_filename_penyelenggara')
                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file, Get $get): string {
                            $originalName = $file->getClientOriginalName();
                            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'xlsx');
                            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                            $slug = Str::limit(Str::slug($baseName) ?: 'kuesioner-penyelenggara', 70, '');

                            return now()->format('Ymd_His').'_penyelenggara_'.$slug.'.'.$ext;
                        })
                        ->live()
                        ->afterStateUpdated(function (): void {
                            $this->hasPreview = false;
                            $this->preview = [];
                            $this->data['cleaning_actions'] = [];
                            $this->data['cleaning_replacements'] = [];
                            $this->data['cleaning_keep_original'] = [];
                            $this->data['metadata_replacements'] = [];
                            $this->data['cell_overrides'] = [];
                            $this->sheetPage = 1;
                            $this->previewDialogOpen = false;
                            $this->cleaningReviewDialogOpen = false;
                        })
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv',
                        ])
                        ->maxSize(20480)
                        ->visible(fn (Get $get): bool => ($get('delivery_mode') ?? 'online') === 'ujian_daerah')
                        ->required(fn (Get $get): bool => ($get('delivery_mode') ?? 'online') === 'ujian_daerah')
                        ->helperText('Wajib untuk mode Ujian Daerah. Maksimal 20 MB. File akan digabungkan otomatis berdasarkan Pelaksana + Tanggal Pelaksanaan.'),
                    Select::make('audience')->label('Template responden')->live()->options(['peserta' => 'Peserta', 'pengawas' => 'Pengawas (Khusus Onsite/Daerah)', 'pelaksana' => 'Penyelenggara / Pelaksana (Khusus Onsite/Daerah)'])->native(false)->required(),
                    Select::make('session_mode')
                        ->label('Penempatan Sesi Ujian')
                        ->options([
                            'split_by_execution' => 'Otomatis per Ujian (Pelaksana + Tanggal Pelaksanaan + Pengawas & Lokasi)',
                            'existing' => 'Masukkan ke satu Sesi Ujian yang sudah ada',
                            'create' => 'Buat satu Sesi Ujian baru secara manual',
                        ])
                        ->default('split_by_execution')
                        ->live()
                        ->native(false)
                        ->required()
                        ->helperText('Otomatis menyatukan 3 file Excel (Peserta, Pengawas, Penyelenggara) yang memiliki Pelaksana, Tanggal Pelaksanaan, dan Nama Pengawas yang sama.'),
                    Select::make('assessment_session_id')
                        ->label('Data Pelaksana Ujian Tujuan')
                        ->options(fn (): array => AssessmentSession::query()->orderByDesc('id')->pluck('name', 'id')->all())
                        ->searchable()
                        ->native(false)
                        ->visible(fn (Get $get): bool => ($get('session_mode') ?: 'existing') === 'existing')
                        ->required(fn (Get $get): bool => ($get('session_mode') ?: 'existing') === 'existing')
                        ->helperText('Rentang tanggal dan ringkasan metadata pada Data Pelaksana ini akan otomatis diperbarui sesuai data yang diimport.'),
                    TextInput::make('new_session_name')
                        ->label('Nama Pelaksana / Pelaksanaan Baru')
                        ->placeholder('Contoh: Balai Diklat Aparatur KKP / Ujian Khusus satu Instansi')
                        ->visible(fn (Get $get): bool => $get('session_mode') === 'create')
                        ->required(fn (Get $get): bool => $get('session_mode') === 'create'),
                    Select::make('delivery_mode')
                        ->label('Mode Pelaksanaan')
                        ->options([
                            'online' => 'Online · Daring (Hanya Peserta)',
                            'ujian_daerah' => 'Ujian Daerah · Onsite (Peserta, Pengawas & Penyelenggara)',
                        ])
                        ->default('online')
                        ->native(false)
                        ->live()
                        ->visible(fn (Get $get): bool => in_array($get('session_mode'), ['create', 'split_by_execution', 'split_by_exam_event'], true))
                        ->required(fn (Get $get): bool => in_array($get('session_mode'), ['create', 'split_by_execution', 'split_by_exam_event'], true)),
                    Select::make('questionnaire_type_id')
                        ->label('Jenis Kuesioner')
                        ->options(fn (): array => QuestionnaireType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->native(false)
                        ->visible(fn (Get $get): bool => in_array($get('session_mode'), ['create', 'split_by_execution', 'split_by_exam_event'], true)),
                    Select::make('questionnaire_level_id')
                        ->label('Level Kuesioner')
                        ->options(fn (): array => QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->native(false)
                        ->visible(fn (Get $get): bool => in_array($get('session_mode'), ['create', 'split_by_execution', 'split_by_exam_event'], true)),
                ])->columns(1),

            Section::make('2. Form tujuan')
                ->description('Satu Template Form dapat digunakan bersama oleh banyak Program Ujian agar pertanyaan dan laporan tetap konsisten.')
                ->schema([
                    Select::make('mode')->label('Sumber form')->options([
                        'existing' => 'Gunakan form yang sudah ada',
                        'new' => 'Buat form otomatis dari file ini',
                    ])->native(false)->live()->required(),
                    Select::make('target_form_id')->label('Form tujuan')->options(function (Get $get): array {
                        $selectedSessionId = $get('assessment_session_id');

                        return SurveyForm::query()
                            ->with('assessmentSession')
                            ->where('audience', $get('audience') ?: 'peserta')
                            ->orderByRaw('CASE WHEN assessment_session_id = ? THEN 0 WHEN assessment_session_id IS NULL THEN 1 ELSE 2 END', [(int) $selectedSessionId])
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(function (SurveyForm $form): array {
                                $program = $form->assessmentSession?->name;

                                return [$form->id => ($program ? $program.' · ' : 'Template Umum · ').$form->name];
                            })->all();
                    })->searchable()->native(false)->required(fn (Get $get): bool => $get('mode') === 'existing')->visible(fn (Get $get): bool => $get('mode') === 'existing'),
                    TextInput::make('name')->label('Nama form baru')->placeholder('Contoh: Instrumen Evaluasi Peserta Ujian Online PBJP Level-1')->required(fn (Get $get): bool => $get('mode') === 'new')->visible(fn (Get $get): bool => $get('mode') === 'new'),
                    Textarea::make('description')->label('Deskripsi form baru')->rows(3)->autosize()->visible(fn (Get $get): bool => $get('mode') === 'new'),
                ])->columns(1),

        ]);
    }

    public function mappingOptions(): array
    {
        $options = array_merge([
            'ignore' => 'Abaikan kolom ini',
            'timestamp' => 'Waktu pengisian (Timestamp)',
            'respondent_name' => 'Nama responden',
            'respondent_email' => 'Email responden',
        ], SurveyResultImportService::metadataTargetLabels());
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
            $deliveryMode = $state['delivery_mode'] ?? 'online';
            
            // Validate required files based on delivery mode
            if (! ($state['file'] ?? null)) {
                throw new \RuntimeException('File Peserta wajib diunggah.');
            }
            if ($deliveryMode === 'ujian_daerah') {
                if (! ($state['file_pengawas'] ?? null)) {
                    throw new \RuntimeException('File Pengawas wajib diunggah untuk mode Ujian Daerah.');
                }
                if (! ($state['file_penyelenggara'] ?? null)) {
                    throw new \RuntimeException('File Penyelenggara wajib diunggah untuk mode Ujian Daerah.');
                }
            }

            // Inspect the main file (Peserta)
            $inspected = SurveyResultImportService::inspect($state['file'], 'local');
            // Keep only a small sample in Livewire state; never serialize every source row to the browser.
            $this->preview = $inspected;
            unset($this->preview['rows']);
            $this->preview['path'] = self::pathFromState($state['file']);
            $this->preview['path_pengawas'] = $deliveryMode === 'ujian_daerah' ? self::pathFromState($state['file_pengawas']) : null;
            $this->preview['path_penyelenggara'] = $deliveryMode === 'ujian_daerah' ? self::pathFromState($state['file_penyelenggara']) : null;
            $this->hasPreview = true;
            $this->previewDialogOpen = true;
            $this->previewDialogMinimized = false;
            $this->previewDialogMaximized = false;
            $this->cleaningReviewDialogOpen = false;
            $this->previewTab = 'analysis';

            $detectedAudience = SurveyResultImportService::detectAudienceFromHeaders(
                $this->preview['headers'],
                ($state['name'] ?? '').' '.self::fileNameFromState($state['file'] ?? null)
            ) ?? ($inspected['analysis']['audience_hint'] ?? null);

            $userSelectedAudience = (string) ($state['audience'] ?? 'peserta');
            if (in_array($detectedAudience, ['pengawas', 'pelaksana'], true)) {
                $state['audience'] = $detectedAudience;
                $state['delivery_mode'] = 'ujian_daerah';
            } elseif ($detectedAudience === 'peserta' && $userSelectedAudience === 'peserta') {
                $state['audience'] = 'peserta';
            }

            $detectedDeliveryMode = $inspected['analysis']['delivery_mode_hint'] ?? null;
            if (in_array($state['audience'] ?? 'peserta', ['pengawas', 'pelaksana'], true)) {
                $state['delivery_mode'] = 'ujian_daerah';
            } elseif (in_array($detectedDeliveryMode, ['online', 'ujian_daerah'], true)) {
                $state['delivery_mode'] = $detectedDeliveryMode;
            }
            $suggestedProgramName = trim((string) ($inspected['analysis']['suggested_program_name'] ?? ''));
            if (empty($state['new_session_name']) && $suggestedProgramName !== '') {
                $state['new_session_name'] = $suggestedProgramName;
            }
            if (empty($state['name'])) {
                $audienceLabel = match ($state['audience'] ?? 'peserta') {
                    'pengawas' => 'Pengawas',
                    'pelaksana' => 'Penyelenggara',
                    default => 'Peserta',
                };
                $modeSuffix = ($state['delivery_mode'] ?? 'online') === 'online' ? ' Ujian Online' : ' Ujian Daerah';
                $state['name'] = "Instrumen Evaluasi {$audienceLabel}{$modeSuffix}";
            }

            $version = null;
            if (($state['mode'] ?? 'existing') === 'existing' && ! empty($state['target_form_id'])) {
                $form = SurveyForm::find((int) $state['target_form_id']);
                $version = $form?->versions()->orderByDesc('version')->first();
            }
            $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version, (string) ($state['audience'] ?? 'peserta'));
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
            $this->data['cleaning_keep_original'] = [];
            $this->data['metadata_replacements'] = [];
            $this->data['cell_overrides'] = [];
            $this->sheetPage = 1;
            $this->selectedMetadataTab = 0;
            // Generate otomatis seluruh standarisasi (Tanggal 22Jan, Singkatan IAPI/LKPP/TNI AU, Gelar & Nama, Kelompok Pelaksana)
            // sehingga pengguna cukup meninjau data yang telah dimodifikasi.
            $this->autoGenerateAllSmartCorrections(true, true);
            $this->cleaningFilterTab = $this->cleaningIssueCount() > 0 ? 'review' : 'all';
            $this->form->fill($this->data);
            $autoModCount = (int) ($this->autoCorrectionSummary['modified_values'] ?? 0) + (int) ($this->autoCorrectionSummary['question_fixes'] ?? 0);
            $extraMsg = $autoModCount > 0 ? " {$autoModCount} variasi nilai telah di-auto-correct otomatis untuk Anda tinjau." : '';
            Notification::make()->title('Preview & Auto-Correct Siap')->body(number_format((int) $this->preview['total_rows'], 0, ',', '.').' baris terdeteksi.'.$extraMsg)->success()->send();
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
            $deliveryMode = $state['delivery_mode'] ?? 'online';

            // Livewire may rehydrate the page after closing/minimizing the preview
            // dialog and lose the boolean flag even though the uploaded file remains.
            // Restore the small preview metadata server-side instead of blocking import.
            if (! $this->hasPreview || empty($this->preview['headers'])) {
                $filePath = self::pathFromState($state['file'] ?? null);
                if ($filePath === '') {
                    throw new \RuntimeException('File Peserta tidak ditemukan. Unggah file lalu klik Preview hasil sebelum import.');
                }

                $inspected = SurveyResultImportService::inspect($filePath, 'local');
                $this->preview = $inspected;
                unset($this->preview['rows']);
                $this->preview['path'] = $filePath;
                $this->preview['path_pengawas'] = $deliveryMode === 'ujian_daerah' ? self::pathFromState($state['file_pengawas'] ?? null) : null;
                $this->preview['path_penyelenggara'] = $deliveryMode === 'ujian_daerah' ? self::pathFromState($state['file_penyelenggara'] ?? null) : null;
                $this->hasPreview = true;

                $version = null;
                if (($state['mode'] ?? 'existing') === 'existing' && ! empty($state['target_form_id'])) {
                    $target = SurveyForm::find((int) $state['target_form_id']);
                    $version = $target?->versions()->orderByDesc('version')->first();
                }

                $mapping = $state['mapping'] ?? [];
                if ($mapping === []) {
                    $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version, (string) ($state['audience'] ?? 'peserta'));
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
                throw new \RuntimeException('File Peserta tidak ditemukan. Unggah file lalu klik Preview hasil sebelum import.');
            }
            
            // Prepare files array for service
            $files = [
                'peserta' => $filePath,
            ];
            if ($deliveryMode === 'ujian_daerah') {
                $files['pengawas'] = self::pathFromState($state['file_pengawas'] ?? null);
                $files['penyelenggara'] = self::pathFromState($state['file_penyelenggara'] ?? null);
                
                if ($files['pengawas'] === '' || $files['penyelenggara'] === '') {
                    throw new \RuntimeException('File Pengawas atau Penyelenggara tidak ditemukan.');
                }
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

            $detectedImportAudience = SurveyResultImportService::detectAudienceFromHeaders(
                $this->preview['headers'],
                ($state['name'] ?? '').' '.self::fileNameFromState($state['file'] ?? null)
            );
            if (in_array($detectedImportAudience, ['pengawas', 'pelaksana'], true) && ($state['audience'] ?? 'peserta') === 'peserta') {
                $state['audience'] = $detectedImportAudience;
                $state['delivery_mode'] = 'ujian_daerah';
            }

            $sessionMode = (string) ($state['session_mode'] ?? 'existing');
            $resolvedSessionId = $state['assessment_session_id'] ?? null;

            if ($sessionMode === 'create') {
                $dateRange = $verifiedInspection['analysis']['date_range'] ?? [];
                $createdSession = SurveyResultImportService::createAssessmentSessionForImport([
                    'name' => $state['new_session_name'] ?? ($verifiedInspection['analysis']['suggested_program_name'] ?? 'Program Uji Kompetensi'),
                    'delivery_mode' => $state['delivery_mode'] ?? ($verifiedInspection['analysis']['delivery_mode_hint'] ?? 'online'),
                    'questionnaire_type_id' => $state['questionnaire_type_id'] ?? null,
                    'questionnaire_level_id' => $state['questionnaire_level_id'] ?? null,
                    'starts_at' => null,
                    'ends_at' => null,
                    'assessment_date' => $dateRange['min'] ?? null,
                    'assessment_date_end' => $dateRange['max'] ?? null,
                ], auth()->id());
                $resolvedSessionId = $createdSession->id;
                $this->data['assessment_session_id'] = $resolvedSessionId;
            } elseif (in_array($sessionMode, ['split_by_execution', 'split_by_exam_event'], true)) {
                $resolvedSessionId = null;
            }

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
                    'assessment_session_id' => $resolvedSessionId,
                    'description' => $state['description'] ?? null,
                    'audience' => $state['audience'] ?? 'peserta',
                    'questions' => $questions,
                    'filename' => self::fileNameFromState($state['file'] ?? null, $state['original_client_filename'] ?? null),
                ], auth()->id());

                $version = $form->versions()->orderByDesc('version')->first();
                $mapping = SurveyResultImportService::buildMapping($this->preview['headers'], $version, (string) ($state['audience'] ?? 'peserta'));
            } else {
                $form = SurveyForm::findOrFail((int) ($state['target_form_id'] ?? 0));
                $mapping = $state['mapping'] ?? SurveyResultImportService::buildMapping($this->preview['headers'], $form->versions()->orderByDesc('version')->first(), (string) ($state['audience'] ?? $form->audience ?? 'peserta'));
            }

            $batch = SurveyResultImportService::queueImport([
                'files' => $files,
                'disk' => 'local',
                'filename' => self::fileNameFromState($state['file'] ?? null, $state['original_client_filename'] ?? null),
                'form' => $form,
                'mapping' => $mapping,
                'assessment_session_id' => $resolvedSessionId ?? (in_array($sessionMode, ['split_by_execution', 'split_by_exam_event'], true) ? null : $form->assessment_session_id),
                'session_mode' => $sessionMode,
                'session_prefix' => $state['session_prefix'] ?? null,
                'delivery_mode' => $deliveryMode,
                'questionnaire_type_id' => $state['questionnaire_type_id'] ?? null,
                'questionnaire_level_id' => $state['questionnaire_level_id'] ?? null,
                'audience' => $state['audience'] ?? $form->audience,
                'total_rows' => (int) ($this->preview['total_rows'] ?? 0),
                'cleaning_rules' => $cleaningRules,
            ], auth()->id());

            if (! empty($batch->path)) {
                $this->preview['path'] = $batch->path;
                $this->data['file'] = [$batch->path];
            }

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

    public function reconcileImportedExamSessions(bool $splitByExamDate = false): void
    {
        try {
            $stats = SurveyResultImportService::reconcileExamSessions($splitByExamDate, auth()->id());

            Notification::make()
                ->title('Rekonsiliasi & Penggabungan 3 File Selesai')
                ->body("{$stats['synced_sessions']} Sesi Ujian disinkronkan · {$stats['relinked_submissions']} respons dipindahkan ke sesi yang tepat · {$stats['fully_linked_relations']} relasi Pengawas–Peserta–Penyelenggara terhubung.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal merekonsiliasi data ujian')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function undoActiveImportBatch(): void
    {
        if (! $this->importBatchId) {
            return;
        }

        try {
            $batch = SurveyImportBatch::findOrFail($this->importBatchId);
            $stats = SurveyResultImportService::rollbackBatch($batch, auth()->id());
            $batch->refresh();
            $this->importProgress = $this->progressFromBatch($batch);
            $this->importFinished = true;

            Notification::make()
                ->title('Undo Import Batch #'.$batch->id.' Berhasil')
                ->body("{$stats['deleted_submissions']} kuesioner ditarik kembali · {$stats['deleted_sessions']} sesi ujian kosong dihapus · {$stats['resynced_sessions']} sesi ujian diperbarui.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal melakukan Undo Import')
                ->body($e->getMessage())
                ->danger()
                ->send();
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
        if ($this->importBatchId && $this->importFinished) {
            session(['dismissed_import_batch_id' => $this->importBatchId]);
        }
        $this->previewDialogOpen = false;
        $this->previewDialogMinimized = false;
        $this->previewDialogMaximized = false;
        $this->cleaningReviewDialogOpen = false;
    }

    public function openPreviewDialog(): void
    {
        if (! $this->hasPreview && ! $this->importBatchId) {
            return;
        }
        $this->previewDialogOpen = true;
        $this->previewDialogMinimized = false;
    }

    public function openImportProgressDetail(): void
    {
        if (! $this->importBatchId && ! $this->hasPreview) {
            return;
        }
        $this->previewTab = 'progress';
        $this->previewDialogOpen = true;
        $this->previewDialogMinimized = false;
    }

    public function openGoogleFormStandardModal(?string $preset = null): void
    {
        if ($preset !== null && in_array($preset, ['peserta_online', 'peserta_daerah', 'pengawas_daerah', 'pelaksana_daerah'], true)) {
            $this->standardSpecTab = $preset;
        } else {
            $audience = (string) ($this->data['audience'] ?? 'peserta');
            $deliveryMode = (string) ($this->data['delivery_mode'] ?? 'online');
            $this->standardSpecTab = match ($audience) {
                'pengawas' => 'pengawas_daerah',
                'pelaksana' => 'pelaksana_daerah',
                default => $deliveryMode === 'ujian_daerah' ? 'peserta_daerah' : 'peserta_online',
            };
        }
        $this->googleFormStandardModalOpen = true;
    }

    public function closeGoogleFormStandardModal(): void
    {
        $this->googleFormStandardModalOpen = false;
    }

    public function setStandardSpecTab(string $tab): void
    {
        if (in_array($tab, ['peserta_online', 'peserta_daerah', 'pengawas_daerah', 'pelaksana_daerah'], true)) {
            $this->standardSpecTab = $tab;
        }
    }

    public function currentGoogleFormSpecification(): array
    {
        [$audience, $deliveryMode] = match ($this->standardSpecTab) {
            'peserta_daerah' => ['peserta', 'ujian_daerah'],
            'pengawas_daerah' => ['pengawas', 'ujian_daerah'],
            'pelaksana_daerah' => ['pelaksana', 'ujian_daerah'],
            default => ['peserta', 'online'],
        };

        $targetFormId = ! empty($this->data['target_form_id']) ? (int) $this->data['target_form_id'] : null;
        if ($targetFormId) {
            $selectedForm = SurveyForm::find($targetFormId);
            if ($selectedForm && $selectedForm->audience !== $audience) {
                $targetFormId = null;
            }
        }

        return SurveyResultImportService::googleFormStandardSpecification($audience, $deliveryMode, $targetFormId);
    }

    public function downloadGoogleFormTemplate(?string $preset = null)
    {
        $tab = $preset ?: $this->standardSpecTab;
        [$audience, $deliveryMode] = match ($tab) {
            'peserta_daerah' => ['peserta', 'ujian_daerah'],
            'pengawas_daerah' => ['pengawas', 'ujian_daerah'],
            'pelaksana_daerah' => ['pelaksana', 'ujian_daerah'],
            default => ['peserta', 'online'],
        };

        $targetFormId = ! empty($this->data['target_form_id']) ? (int) $this->data['target_form_id'] : null;
        if ($targetFormId) {
            $selectedForm = SurveyForm::find($targetFormId);
            if ($selectedForm && $selectedForm->audience !== $audience) {
                $targetFormId = null;
            }
        }

        $csv = SurveyResultImportService::generateStandardCsvTemplate($audience, $deliveryMode, $targetFormId);
        $filename = "standar-google-form-{$tab}.csv";

        return response()->streamDownload(static function () use ($csv): void {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
                if ($tab === 'cleaning' && empty($this->data['metadata_auto_initialized']) && empty($this->data['metadata_replacements'])) {
                    $this->autoGenerateAllSmartCorrections(true, true);
                }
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
        $keepOriginal = $this->data['cleaning_keep_original'] ?? [];
        $issueCount = 0;

        foreach ($profiles as $profileIndex => $profile) {
            $source = (string) ($profile['source'] ?? '');
            if (! empty($keepOriginal[$source])) {
                continue;
            }
            $issueCount += (int) ($profile['omitted_distinct_count'] ?? 0);
            foreach ($profile['values'] as $valueIndex => $value) {
                if (! $this->isCleaningValueResolved($profileIndex, $valueIndex)) {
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

        $source = (string) ($profile['source'] ?? '');
        if ($source !== '' && ! empty($this->data['cleaning_keep_original'][$source])) {
            return true;
        }

        $action = (string) ($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'review');
        if (in_array($action, ['keep', 'skip'], true)) {
            return true;
        }

        $cleanedValue = $this->cleaningValueForAction(
            $profile,
            $value,
            $action,
            (string) ($this->data['cleaning_replacements'][$profileIndex][$valueIndex] ?? ''),
        );

        return $action !== 'review'
            && $cleanedValue !== null
            && SurveyResultImportService::isValidImportedAnswer(
                $profile['type'] ?? 'radio',
                $cleanedValue,
                $profile['options'] ?? [],
                $profile['config'] ?? [],
            );
    }

    public function cleaningValueStatusLabel(int $profileIndex, int $valueIndex): string
    {
        if (! $this->isCleaningValueResolved($profileIndex, $valueIndex)) {
            return 'Perlu ditinjau';
        }

        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        $source = (string) ($profile['source'] ?? '');
        if ($source !== '' && ! empty($this->data['cleaning_keep_original'][$source])) {
            return 'Sesuai data asli';
        }

        $wasValid = (bool) ($profile['values'][$valueIndex]['is_valid'] ?? true);

        return match ($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'keep') {
            'skip' => 'Dikosongkan',
            'keep' => $wasValid ? 'Sesuai' : 'Sesuai data asli',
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

    public function profileHasIssues(int $profileIndex): bool
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return false;
        }

        $source = (string) ($profile['source'] ?? '');
        if ($source !== '' && ! empty($this->data['cleaning_keep_original'][$source])) {
            return false;
        }

        if ((int) ($profile['omitted_distinct_count'] ?? 0) > 0) {
            return true;
        }

        if (empty($profile['values'])) {
            return ! ($profile['is_all_valid'] ?? true);
        }

        foreach ($profile['values'] as $valueIndex => $value) {
            if (! $this->isCleaningValueResolved($profileIndex, $valueIndex)) {
                return true;
            }
        }

        return false;
    }

    public function profileIsFixed(int $profileIndex): bool
    {
        if ($this->profileHasIssues($profileIndex)) {
            return false;
        }

        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        $source = (string) ($profile['source'] ?? '');
        if ($source !== '' && ! empty($this->data['cleaning_keep_original'][$source])) {
            return true;
        }

        $actions = $this->data['cleaning_actions'][$profileIndex] ?? [];
        foreach ($actions as $valueIndex => $action) {
            $wasValid = (bool) ($profile['values'][$valueIndex]['is_valid'] ?? true);
            if (in_array($action, ['skip', 'replace'], true) || str_starts_with((string) $action, 'map:') || ($action === 'keep' && ! $wasValid)) {
                return true;
            }
        }

        return false;
    }

    public function profileIsValid(int $profileIndex): bool
    {
        return ! $this->profileHasIssues($profileIndex) && ! $this->profileIsFixed($profileIndex);
    }

    public function cleaningStats(): array
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $totalReview = 0;
        $totalFixed = 0;
        $totalValid = 0;

        foreach (array_keys($profiles) as $idx) {
            if ($this->profileHasIssues($idx)) {
                $totalReview++;
            } elseif ($this->profileIsFixed($idx)) {
                $totalFixed++;
            } else {
                $totalValid++;
            }
        }

        // Hitung total perubahan yang dilakukan
        $appliedFixes = 0;
        foreach ($this->data['cleaning_actions'] ?? [] as $pIdx => $profileActions) {
            foreach ($profileActions as $vIdx => $action) {
                $wasValid = (bool) ($profiles[$pIdx]['values'][$vIdx]['is_valid'] ?? true);
                if (in_array($action, ['skip', 'replace'], true) || str_starts_with((string) $action, 'map:') || ($action === 'keep' && ! $wasValid)) {
                    $appliedFixes++;
                }
            }
        }

        return [
            'review' => $totalReview,
            'fixed' => $totalFixed,
            'valid' => $totalValid,
            'all' => count($profiles),
            'applied_fixes' => $appliedFixes,
        ];
    }

    public function getCleaningSuggestions(): array
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $suggestions = [];
        $counter = 1;

        foreach ($profiles as $profileIndex => $profile) {
            $source = $profile['source'];
            $type = $profile['type'];
            $hasIssues = $this->profileHasIssues($profileIndex);
            $isFixed = $this->profileIsFixed($profileIndex);

            if ($hasIssues) {
                if ($type === 'date' && ! empty($profile['can_autofix_date'])) {
                    $suggestions[] = [
                        'number' => $counter++,
                        'badge' => 'Perbaikan Format',
                        'badge_color' => 'amber',
                        'title' => "Standarisasi Format Tanggal \"{$source}\"",
                        'description' => 'Terdeteksi format tanggal "'.($profile['detected_format'] ?? 'DD/MM/YYYY').'" yang dapat distandarisasi otomatis ke format ISO YYYY-MM-DD.',
                        'action_label' => '⚡ Format ke YYYY-MM-DD',
                        'action_method' => 'autoFixDateColumn('.$profileIndex.')',
                        'profile_index' => $profileIndex,
                        'source' => $source,
                    ];
                } elseif (! empty($profile['can_automatch_choices'])) {
                    $suggestions[] = [
                        'number' => $counter++,
                        'badge' => 'Pencocokan Jawaban',
                        'badge_color' => 'blue',
                        'title' => "Pencocokan Otomatis Pilihan \"{$source}\"",
                        'description' => 'Terdapat variasi penulisan jawaban (kapitalisasi/spasi) yang cocok dengan opsi pertanyaan yang tersedia.',
                        'action_label' => '⚡ Cocokkan Otomatis',
                        'action_method' => 'autoMatchChoices('.$profileIndex.')',
                        'profile_index' => $profileIndex,
                        'source' => $source,
                    ];
                } elseif (! empty($profile['has_dash_values'])) {
                    $suggestions[] = [
                        'number' => $counter++,
                        'badge' => 'Simbol Nullable (-)',
                        'badge_color' => 'indigo',
                        'title' => "Deteksi Simbol Pengosongan (-) pada \"{$source}\"",
                        'description' => 'Responden mengisi simbol "-" yang merupakan indikasi sengaja tidak mengisi (nullable). Simbol ini dapat otomatis dikosongkan.',
                        'action_label' => '⚡ Kosongkan Simbol (-)',
                        'action_method' => 'autoSkipDashValues('.$profileIndex.')',
                        'profile_index' => $profileIndex,
                        'source' => $source,
                    ];
                } else {
                    $invalidCount = $profile['invalid_answers'] ?? count($profile['values'] ?? []);
                    $suggestions[] = [
                        'number' => $counter++,
                        'badge' => 'Perlu Ditinjau',
                        'badge_color' => 'rose',
                        'title' => "Klarifikasi Nilai pada \"{$source}\"",
                        'description' => "Ditemukan {$invalidCount} data yang tidak cocok dengan tipe jawaban ".$this->cleaningTypeLabel($type).'. Tentukan tindakan perbaikan atau periksa responden terkait.',
                        'action_label' => '👁 Lihat Data Asli',
                        'action_method' => 'inspectRawRowsByProfile('.$profileIndex.')',
                        'profile_index' => $profileIndex,
                        'source' => $source,
                    ];
                }
            } elseif ($isFixed) {
                $suggestions[] = [
                    'number' => $counter++,
                    'badge' => 'Telah Diperbaiki',
                    'badge_color' => 'emerald',
                    'title' => "Perbaikan Kolom \"{$source}\" Diterapkan",
                    'description' => 'Nilai anomali pada kolom ini telah diperbaiki dan siap masuk ke tahap Persiapan Data.',
                    'action_label' => '👁 Cek Data Asli',
                    'action_method' => 'inspectRawRowsByProfile('.$profileIndex.')',
                    'profile_index' => $profileIndex,
                    'source' => $source,
                ];
            }
        }

        if (empty($suggestions)) {
            $suggestions[] = [
                'number' => 1,
                'badge' => 'Semua Sesuai',
                'badge_color' => 'emerald',
                'title' => 'Semua Kolom Pertanyaan Siap Diimpor',
                'description' => 'Tidak ditemukan inkonsistensi tipe data atau pilihan jawaban. Anda dapat langsung melanjutkan ke tahap Konfigurasi Data.',
                'action_label' => null,
                'action_method' => null,
                'profile_index' => null,
                'source' => null,
            ];
        }

        return $suggestions;
    }

    public function autoFixDateColumn(int $profileIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile || $profile['type'] !== 'date') {
            return;
        }

        $fixedCount = 0;
        foreach ($profile['values'] as $valueIndex => $value) {
            $rawVal = (string) ($value['value'] ?? '');
            $parsed = SurveyResultImportService::parseDate($rawVal);
            if ($parsed) {
                $formatted = $parsed->format('Y-m-d');
                $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'replace';
                $this->data['cleaning_replacements'][$profileIndex][$valueIndex] = $formatted;
                $fixedCount++;
            }
        }

        Notification::make()
            ->title('Format tanggal berhasil diperbarui')
            ->body("{$fixedCount} nilai pada kolom \"{$profile['source']}\" disesuaikan ke format YYYY-MM-DD.")
            ->success()
            ->send();
    }

    public function autoMatchChoices(int $profileIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return;
        }

        $matchedCount = 0;
        foreach ($profile['values'] as $valueIndex => $value) {
            $rawVal = (string) ($value['value'] ?? '');
            $choiceIdx = SurveyResultImportService::suggestedChoiceIndex($rawVal, $profile['options'] ?? []);
            if ($choiceIdx !== null) {
                $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'map:'.$choiceIdx;
                $matchedCount++;
            }
        }

        Notification::make()
            ->title('Pencocokan otomatis selesai')
            ->body("{$matchedCount} nilai pada kolom \"{$profile['source']}\" berhasil dicocokkan dengan opsi pilihan.")
            ->success()
            ->send();
    }

    public function autoSkipDashValues(int $profileIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return;
        }

        $skippedCount = 0;
        foreach ($profile['values'] as $valueIndex => $value) {
            $rawVal = trim((string) ($value['value'] ?? ''));
            if (in_array($rawVal, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'skip';
                $skippedCount++;
            }
        }

        Notification::make()
            ->title('Simbol (-) berhasil dikosongkan')
            ->body("{$skippedCount} nilai simbol pada kolom \"{$profile['source']}\" diset untuk dikosongkan (nullable).")
            ->success()
            ->send();
    }

    public function autoFixAllQuestions(): void
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $totalFixed = 0;

        foreach ($profiles as $profileIndex => $profile) {
            if ($profile['type'] === 'date' && ! empty($profile['can_autofix_date'])) {
                foreach ($profile['values'] as $valueIndex => $value) {
                    $rawVal = (string) ($value['value'] ?? '');
                    $parsed = SurveyResultImportService::parseDate($rawVal);
                    if ($parsed) {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'replace';
                        $this->data['cleaning_replacements'][$profileIndex][$valueIndex] = $parsed->format('Y-m-d');
                        $totalFixed++;
                    }
                }
            } elseif (! empty($profile['can_automatch_choices'])) {
                foreach ($profile['values'] as $valueIndex => $value) {
                    $rawVal = (string) ($value['value'] ?? '');
                    $choiceIdx = SurveyResultImportService::suggestedChoiceIndex($rawVal, $profile['options'] ?? []);
                    if ($choiceIdx !== null) {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'map:'.$choiceIdx;
                        $totalFixed++;
                    }
                }
            }

            foreach ($profile['values'] as $valueIndex => $value) {
                $rawVal = trim((string) ($value['value'] ?? ''));
                if (in_array($rawVal, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                    if (($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'review') === 'review') {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'skip';
                        $totalFixed++;
                    }
                }
            }
        }

        Notification::make()
            ->title('Perbaikan otomatis diterapkan')
            ->body("{$totalFixed} nilai berhasil diperbaiki atau dikosongkan secara otomatis.")
            ->success()
            ->send();
    }

    public function applyOriginalDataForColumn(int $profileIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return;
        }

        $source = (string) ($profile['source'] ?? '');
        if ($source !== '') {
            $this->data['cleaning_keep_original'][$source] = true;
        }

        $this->preview['cleaning_profiles'][$profileIndex]['omitted_distinct_count'] = 0;

        foreach ($profile['values'] ?? [] as $valueIndex => $value) {
            $valStr = trim((string) ($value['value'] ?? ''));
            if (in_array($valStr, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'skip';
            } else {
                $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'keep';
            }
        }

        $this->syncNewQuestionToOriginalData($source, $profile['values'] ?? []);

        if ($this->cleaningFilterTab === 'review' && $this->cleaningIssueCount() === 0) {
            $this->cleaningFilterTab = 'all';
        }

        Notification::make()
            ->title('Data asli diterapkan')
            ->body("Kolom \"{$source}\" diset menggunakan nilai sesuai data asli.")
            ->success()
            ->send();
    }

    public function applyOriginalDataAll(): void
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $appliedColumns = 0;

        foreach ($profiles as $profileIndex => $profile) {
            $source = (string) ($profile['source'] ?? '');
            if ($source !== '') {
                $this->data['cleaning_keep_original'][$source] = true;
            }
            $this->preview['cleaning_profiles'][$profileIndex]['omitted_distinct_count'] = 0;

            foreach ($profile['values'] ?? [] as $valueIndex => $value) {
                $currentAction = (string) ($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'review');
                $valStr = trim((string) ($value['value'] ?? ''));
                if ($currentAction === 'review' || ! $this->isCleaningValueResolved($profileIndex, $valueIndex)) {
                    if (in_array($valStr, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'skip';
                    } else {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'keep';
                    }
                }
            }

            $this->syncNewQuestionToOriginalData($source, $profile['values'] ?? []);
            $appliedColumns++;
        }

        $this->cleaningReviewDialogOpen = false;
        if ($this->cleaningFilterTab === 'review') {
            $this->cleaningFilterTab = 'all';
        }

        Notification::make()
            ->title('Sesuai data asli diterapkan')
            ->body("Seluruh kolom ({$appliedColumns} kolom) diset mengikuti data asli dari file sumber.")
            ->success()
            ->send();
    }

    public function applyOriginalDataAndContinue(): void
    {
        $this->applyOriginalDataAll();
        $this->setPreviewTab('configuration');
    }

    private function syncNewQuestionToOriginalData(string $source, array $values): void
    {
        if ($source === '' || empty($this->data['new_questions']) || ! is_array($this->data['new_questions'])) {
            return;
        }

        $rawValues = array_values(array_filter(
            array_map(static fn (array $item): string => trim((string) ($item['value'] ?? '')), $values),
            static fn (string $v): bool => $v !== '' && ! in_array($v, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true),
        ));

        if ($rawValues === []) {
            return;
        }

        $inferred = SurveyFormImportService::inferForResult($source, $rawValues);

        foreach ($this->data['new_questions'] as $idx => $question) {
            if (($question['source'] ?? '') !== $source) {
                continue;
            }

            $currentType = (string) ($question['type'] ?? 'text');
            if (in_array($currentType, ['time', 'date'], true) && $inferred['type'] !== $currentType) {
                $this->data['new_questions'][$idx]['type'] = $inferred['type'];
                if (! empty($inferred['options'])) {
                    $this->data['new_questions'][$idx]['options_text'] = implode("\n", $inferred['options']);
                }
            } elseif (in_array($currentType, ['radio', 'select', 'checkbox'], true)) {
                $existingOptions = preg_split('/[\r\n|]+/', (string) ($question['options_text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $merged = array_values(array_unique(array_merge(array_map('trim', $existingOptions), $rawValues)));
                if (count($merged) <= 12) {
                    $this->data['new_questions'][$idx]['options_text'] = implode("\n", $merged);
                } else {
                    $this->data['new_questions'][$idx]['type'] = 'text';
                }
            }
        }
    }

    public function getImportFilePath(): string
    {
        if (! empty($this->preview['path']) && is_string($this->preview['path'])) {
            return $this->preview['path'];
        }

        $file = $this->data['file'] ?? null;

        return self::pathFromState($file);
    }

    public function loadRawRows(): void
    {
        $filePath = $this->getImportFilePath();
        if ($filePath === '' || ! Storage::disk('local')->exists($filePath)) {
            Notification::make()
                ->title('File hasil tidak ditemukan')
                ->body('File sumber tidak tersedia di penyimpanan. Unggah ulang file lalu klik Preview hasil.')
                ->danger()
                ->send();

            return;
        }

        $profile = $this->preview['cleaning_profiles'][$this->rawInspectionProfileIndex] ?? [];

        try {
            $this->rawRowsData = SurveyResultImportService::getRawRows(
                $filePath,
                'local',
                $this->rawInspectionColumn,
                $this->rawInspectionValue,
                (string) ($profile['type'] ?? 'text'),
                is_array($profile['options'] ?? null) ? $profile['options'] : [],
                is_array($profile['config'] ?? null) ? $profile['config'] : [],
                $this->rawDataPage,
                10,
            );
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Gagal membaca data asli')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->rawDataModalOpen = true;
        $this->previewDialogOpen = true;
    }

    public function inspectRawRowsByProfile(int $profileIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return;
        }

        $this->rawInspectionProfileIndex = $profileIndex;
        $this->rawInspectionValueIndex = null;
        $this->rawInspectionColumn = (string) $profile['source'];
        $this->rawInspectionValue = null;
        $this->rawDataPage = 1;
        $this->loadRawRows();
    }

    public function inspectRawRowsByProfileValue(int $profileIndex, int $valueIndex): void
    {
        $profile = $this->preview['cleaning_profiles'][$profileIndex] ?? null;
        if (! $profile) {
            return;
        }

        $value = $profile['values'][$valueIndex]['value'] ?? null;
        $this->rawInspectionProfileIndex = $profileIndex;
        $this->rawInspectionValueIndex = $valueIndex;
        $this->rawInspectionColumn = (string) $profile['source'];
        $this->rawInspectionValue = $value !== null ? (string) $value : null;
        $this->rawDataPage = 1;
        $this->loadRawRows();
    }

    public function nextRawDataPage(): void
    {
        $lastPage = (int) ($this->rawRowsData['last_page'] ?? 1);
        if ($this->rawDataPage < $lastPage) {
            $this->rawDataPage++;
            $this->loadRawRows();
        }
    }

    public function previousRawDataPage(): void
    {
        if ($this->rawDataPage > 1) {
            $this->rawDataPage--;
            $this->loadRawRows();
        }
    }

    public function inspectRawRows(string $column = '', ?string $value = null): void
    {
        $this->rawInspectionProfileIndex = null;
        $this->rawInspectionValueIndex = null;
        $this->rawInspectionColumn = $column;
        $this->rawInspectionValue = $value;
        $this->rawDataPage = 1;
        $this->loadRawRows();
    }

    public function closeRawDataModal(): void
    {
        $this->rawDataModalOpen = false;
        $this->rawRowsData = [];
        $this->previewDialogOpen = true;
    }

    public function inspectFullRowDetail(int $rowNumber): void
    {
        $filePath = $this->getImportFilePath();
        if ($filePath === '' || ! Storage::disk('local')->exists($filePath)) {
            Notification::make()
                ->title('File hasil tidak ditemukan')
                ->body('File sumber tidak tersedia di penyimpanan. Unggah ulang file lalu klik Preview hasil.')
                ->danger()
                ->send();

            return;
        }

        try {
            $detail = SurveyResultImportService::getFullRowDetails(
                $filePath,
                'local',
                $rowNumber,
                $this->preview['cleaning_profiles'] ?? [],
            );
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Gagal membaca detail baris')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        if ($detail !== null) {
            $this->selectedRowDetail = $detail;
            $this->rowDetailModalOpen = true;
            $this->previewDialogOpen = true;
        }
    }

    public function closeRowDetailModal(): void
    {
        $this->rowDetailModalOpen = false;
        $this->selectedRowDetail = [];
        $this->previewDialogOpen = true;
    }

    public function cleaningProfiles(): array
    {
        return $this->preview['cleaning_profiles'] ?? [];
    }

    private function refreshCleaningProfiles(): void
    {
        $state = $this->data ?? [];
        $filePath = $this->getImportFilePath();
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
        $inferredBySource = [];
        foreach ($inspected['questions'] ?? [] as $index => $question) {
            $source = (string) ($inspected['headers'][$index] ?? '');
            if ($source !== '' && in_array($question['type'] ?? '', $cleanableTypes, true)) {
                $inferredBySource[$source] = [
                    'type' => $question['type'],
                    'options' => $question['options'] ?? [],
                    'config' => $question['config'] ?? [],
                ];
            }
        }

        $questionsBySource = ($state['mode'] ?? 'existing') === 'existing' ? $inferredBySource : [];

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

                $inferred = $inferredBySource[$source] ?? null;
                if (in_array($question->type, ['time', 'date'], true) && ($inferred['type'] ?? null) === 'radio') {
                    $questionsBySource[$source] = $inferred;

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

        $keepOriginalBySource = $state['cleaning_keep_original'] ?? [];
        $profiles = [];
        foreach ($inspected['value_profiles'] ?? [] as $valueProfile) {
            $source = (string) ($valueProfile['source'] ?? '');
            $question = $questionsBySource[$source] ?? null;
            if (! $question) {
                continue;
            }

            $type = (string) $question['type'];
            $options = $question['options'];
            $config = $question['config'];

            $rawDistinct = $valueProfile['all_values'] ?? $valueProfile['values'] ?? [];
            $allValues = array_values(array_filter($rawDistinct, fn (array $value): bool => trim((string) ($value['value'] ?? '')) !== ''));

            $validValues = [];
            $invalidValues = [];
            $detectedFormat = null;

            if ($type === 'date') {
                foreach ($allValues as $val) {
                    $fmt = SurveyResultImportService::detectDateFormat((string) ($val['value'] ?? ''));
                    if ($fmt !== null) {
                        $detectedFormat = $fmt;
                        break;
                    }
                }
            }

            foreach ($allValues as $val) {
                $strVal = (string) ($val['value'] ?? '');
                $isValid = SurveyResultImportService::isValidImportedAnswer($type, $strVal, $options, $config);
                $val['is_valid'] = $isValid;

                if (! $isValid && in_array($type, ['radio', 'select', 'checkbox', 'multiple_grid', 'checkbox_grid'], true)) {
                    $val['suggested_choice_index'] = SurveyResultImportService::suggestedChoiceIndex($strVal, $options);
                }

                if ($type === 'date') {
                    $parsed = SurveyResultImportService::parseDate($strVal);
                    if ($parsed) {
                        $val['suggested_date'] = $parsed->format('Y-m-d');
                    }
                }

                if ($isValid) {
                    $validValues[] = $val;
                } else {
                    $invalidValues[] = $val;
                }
            }

            $isAllValid = empty($invalidValues);
            $totalCount = array_sum(array_column($allValues, 'count'));
            $validCount = array_sum(array_column($validValues, 'count'));
            $invalidCount = array_sum(array_column($invalidValues, 'count'));

            // Kolom non-pilihan yang 100% valid diringkas agar pengguna tidak scroll panjang
            if ($isAllValid && in_array($type, ['date', 'time', 'number', 'linear_scale', 'rating'], true)) {
                $displayValues = [];
                $omittedDistinctCount = 0;
            } elseif (! empty($invalidValues)) {
                $displayValues = array_merge($invalidValues, array_slice($validValues, 0, 10));
                $omittedDistinctCount = ! empty($keepOriginalBySource[$source]) ? 0 : max(0, count($invalidValues) - 50);
            } else {
                $displayValues = array_slice($validValues, 0, 50);
                $omittedDistinctCount = 0;
            }

            $hasDashValues = false;
            foreach ($invalidValues as $val) {
                $valStr = trim((string) ($val['value'] ?? ''));
                if (in_array($valStr, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                    $hasDashValues = true;
                    break;
                }
            }

            $profile = [
                'source' => $source,
                'type' => $type,
                'options' => $options,
                'config' => $config,
                'values' => $displayValues,
                'distinct_count' => count($allValues),
                'total_answers' => $totalCount,
                'valid_answers' => $validCount,
                'invalid_answers' => $invalidCount,
                'is_all_valid' => $isAllValid,
                'detected_format' => $detectedFormat,
                'can_autofix_date' => ($type === 'date' && ! empty($invalidValues) && count(array_filter($invalidValues, fn ($v) => ! empty($v['suggested_date']))) > 0),
                'can_automatch_choices' => (in_array($type, ['radio', 'select', 'checkbox', 'multiple_grid', 'checkbox_grid'], true) && count(array_filter($invalidValues, fn ($v) => isset($v['suggested_choice_index']) && $v['suggested_choice_index'] !== null)) > 0),
                'has_dash_values' => $hasDashValues,
                'omitted_distinct_count' => $omittedDistinctCount,
                'omitted_answer_count' => 0,
            ];

            $profiles[] = $profile;
        }

        return $profiles;
    }

    private function defaultCleaningActions(array $profiles): array
    {
        $actions = [];
        foreach ($profiles as $profileIndex => $profile) {
            foreach ($profile['values'] as $valueIndex => $value) {
                $valStr = trim((string) ($value['value'] ?? ''));
                if (in_array($valStr, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                    $actions[$profileIndex][$valueIndex] = 'skip';

                    continue;
                }

                $optionIndex = in_array($profile['type'], ['radio', 'select', 'checkbox', 'multiple_grid', 'checkbox_grid'], true)
                    ? SurveyResultImportService::suggestedChoiceIndex($valStr, $profile['options'])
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
        $keepOriginal = $this->data['cleaning_keep_original'] ?? [];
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
            $source = (string) ($profile['source'] ?? '');
            $isKeepOriginalColumn = ! empty($keepOriginal[$source]);

            foreach ($profile['values'] as $valueIndex => $value) {
                $sourceValue = (string) $value['value'];
                if ($isKeepOriginalColumn) {
                    $valStr = trim($sourceValue);
                    $actions[$profileIndex][$valueIndex] = in_array($valStr, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)
                        ? 'skip'
                        : 'keep';

                    continue;
                }

                $oldValue = $oldProfilesBySource[$source][$sourceValue] ?? null;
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
            $normalized = SurveyResultImportService::normalizeImportedAnswer($profile['type'] ?? 'radio', $sourceValue, $profile['options'] ?? []);

            return $normalized ?? trim($sourceValue);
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
        $keepOriginal = $this->data['cleaning_keep_original'] ?? [];
        $issueCount = 0;
        foreach ($profiles as $profileIndex => $profile) {
            $source = (string) ($profile['source'] ?? '');
            if (! empty($keepOriginal[$source])) {
                continue;
            }
            $issueCount += (int) ($profile['omitted_distinct_count'] ?? 0);
            foreach ($profile['values'] as $valueIndex => $value) {
                $action = (string) ($actions[$profileIndex][$valueIndex] ?? 'review');
                if (in_array($action, ['keep', 'skip'], true)) {
                    continue;
                }
                $cleanedValue = $this->cleaningValueForAction(
                    $profile,
                    $value,
                    $action,
                    (string) ($replacements[$profileIndex][$valueIndex] ?? ''),
                );
                if ($action === 'review' || $cleanedValue === null || ! SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'] ?? 'radio',
                    $cleanedValue,
                    $profile['options'] ?? [],
                    $profile['config'] ?? [],
                )) {
                    $issueCount++;
                }
            }
        }

        return $issueCount > 0;
    }

    private function compileCleaningRules(array $profiles, array $actions, array $replacements = []): array
    {
        $keepOriginal = $this->data['cleaning_keep_original'] ?? [];
        $rules = [];
        foreach ($profiles as $profileIndex => $profile) {
            $source = (string) ($profile['source'] ?? '');
            $isKeepOriginalColumn = ! empty($keepOriginal[$source]);

            foreach ($profile['values'] as $valueIndex => $value) {
                $sourceValue = (string) ($value['value'] ?? '');
                $action = $isKeepOriginalColumn
                    ? 'keep'
                    : (string) ($actions[$profileIndex][$valueIndex] ?? 'review');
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
                if (! in_array($action, ['skip', 'keep'], true) && ($cleanedValue === null || ! SurveyResultImportService::isValidImportedAnswer(
                    $profile['type'] ?? 'radio',
                    $cleanedValue,
                    $profile['options'] ?? [],
                    $profile['config'] ?? [],
                ))) {
                    throw new \RuntimeException('Nilai untuk kolom "'.$profile['source'].'" belum sesuai dengan tipe jawaban "'.($profile['type'] ?? 'pilihan').'".');
                }

                $rules[$profile['source']][$sourceValue] = $cleanedValue ?? '';
            }
            if (! $isKeepOriginalColumn && ($profile['omitted_distinct_count'] ?? 0) > 0) {
                throw new \RuntimeException('Kolom "'.$profile['source'].'" memiliki nilai unik yang belum ditampilkan. Unggah file dengan kelompok data lebih kecil agar seluruh nilai dapat ditinjau sebelum import.');
            }
        }

        // Gabungkan penyeragaman metadata utama (Pelaksana, Pengawas, Lokasi, Tanggal, Instansi) & edit sel spreadsheet
        $metaReplacements = is_array($this->data['metadata_replacements'] ?? null) ? $this->data['metadata_replacements'] : [];
        foreach ($metaReplacements as $header => $valueMap) {
            if (! is_array($valueMap)) {
                continue;
            }
            foreach ($valueMap as $rawVal => $targetVal) {
                $targetStr = trim((string) $targetVal);
                $rules[(string) $header][(string) $rawVal] = $targetStr;
                $rules['__ci__'][(string) $header][mb_strtolower((string) $rawVal)] = $targetStr;
            }
        }

        $cellOverrides = is_array($this->data['cell_overrides'] ?? null) ? $this->data['cell_overrides'] : [];
        if ($cellOverrides !== []) {
            $rules['__cell_overrides__'] = $cellOverrides;
        }

        return $rules;
    }

    /**
     * Kompilasi aturan pembersihan & penyeragaman tanpa melempar exception untuk ditampilkan secara real-time pada Spreadsheet Preview.
     */
    public function buildEffectivePreviewRules(): array
    {
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $actions = $this->data['cleaning_actions'] ?? [];
        $replacements = $this->data['cleaning_replacements'] ?? [];
        $keepOriginal = $this->data['cleaning_keep_original'] ?? [];
        $rules = [];

        foreach ($profiles as $profileIndex => $profile) {
            $source = (string) ($profile['source'] ?? '');
            $isKeepOriginalColumn = ! empty($keepOriginal[$source]);

            foreach ($profile['values'] ?? [] as $valueIndex => $value) {
                $sourceValue = (string) ($value['value'] ?? '');
                $action = $isKeepOriginalColumn
                    ? 'keep'
                    : (string) ($actions[$profileIndex][$valueIndex] ?? 'review');

                if ($action === 'review' || $action === 'keep') {
                    continue;
                }

                $cleanedValue = $this->cleaningValueForAction(
                    $profile,
                    $value,
                    $action,
                    (string) ($replacements[$profileIndex][$valueIndex] ?? ''),
                );
                if ($cleanedValue !== null || $action === 'skip') {
                    $rules[$source][$sourceValue] = $cleanedValue ?? '';
                }
            }
        }

        $metaReplacements = is_array($this->data['metadata_replacements'] ?? null) ? $this->data['metadata_replacements'] : [];
        foreach ($metaReplacements as $header => $valueMap) {
            if (! is_array($valueMap)) {
                continue;
            }
            foreach ($valueMap as $rawVal => $targetVal) {
                $targetStr = trim((string) $targetVal);
                $rules[(string) $header][(string) $rawVal] = $targetStr;
                $rules['__ci__'][(string) $header][mb_strtolower((string) $rawVal)] = $targetStr;
            }
        }

        $cellOverrides = is_array($this->data['cell_overrides'] ?? null) ? $this->data['cell_overrides'] : [];
        if ($cellOverrides !== []) {
            $rules['__cell_overrides__'] = $cellOverrides;
        }

        return $rules;
    }

    public function metadataCleaningProfiles(): array
    {
        $filePath = $this->getImportFilePath();
        if ($filePath === '' || ! Storage::disk('local')->exists($filePath)) {
            return [];
        }

        try {
            return SurveyResultImportService::extractMetadataCleaningProfiles(
                $filePath,
                'local',
                (string) ($this->data['audience'] ?? 'peserta'),
                is_array($this->data['metadata_replacements'] ?? null) ? $this->data['metadata_replacements'] : [],
                is_array($this->data['cell_overrides'] ?? null) ? $this->data['cell_overrides'] : [],
            );
        } catch (Throwable) {
            return [];
        }
    }

    public function interactiveSpreadsheetSlice(): array
    {
        $filePath = $this->getImportFilePath();
        if ($filePath === '' || ! Storage::disk('local')->exists($filePath)) {
            return [
                'columns' => [],
                'all_columns_count' => 0,
                'visible_columns_count' => 0,
                'rows' => [],
                'total_rows' => 0,
                'total_matches' => 0,
                'variation_rows_count' => 0,
                'edited_rows_count' => 0,
                'edited_cells_count' => 0,
                'page' => 1,
                'per_page' => $this->sheetPerPage,
                'last_page' => 1,
            ];
        }

        try {
            return SurveyResultImportService::getInteractiveSpreadsheetSlice(
                $filePath,
                'local',
                $this->sheetPage,
                $this->sheetPerPage,
                $this->sheetColumnScope,
                $this->sheetRowScope,
                $this->sheetSearch,
                (string) ($this->data['audience'] ?? 'peserta'),
                $this->buildEffectivePreviewRules(),
                $this->preview['cleaning_profiles'] ?? [],
            );
        } catch (Throwable) {
            return [
                'columns' => [],
                'all_columns_count' => 0,
                'visible_columns_count' => 0,
                'rows' => [],
                'total_rows' => 0,
                'total_matches' => 0,
                'variation_rows_count' => 0,
                'edited_rows_count' => 0,
                'edited_cells_count' => 0,
                'page' => 1,
                'per_page' => $this->sheetPerPage,
                'last_page' => 1,
            ];
        }
    }

    public function setCleaningViewMode(string $mode): void
    {
        if (in_array($mode, ['spreadsheet', 'columns'], true)) {
            $this->cleaningViewMode = $mode;
        }
    }

    public function setSheetColumnScope(string $scope): void
    {
        if (in_array($scope, ['priority', 'metadata', 'all'], true)) {
            $this->sheetColumnScope = $scope;
        }
    }

    public function setSheetRowScope(string $scope): void
    {
        if (in_array($scope, ['all', 'variations', 'edited'], true)) {
            $this->sheetRowScope = $scope;
            $this->sheetPage = 1;
        }
    }

    public function updatedSheetSearch(): void
    {
        $this->sheetPage = 1;
    }

    public function updatedSheetPerPage(): void
    {
        if (! in_array($this->sheetPerPage, [15, 30, 50], true)) {
            $this->sheetPerPage = 15;
        }
        $this->sheetPage = 1;
    }

    public function gotoSheetPage(int $page): void
    {
        $this->sheetPage = max(1, $page);
    }

    public function selectMetadataTab(int $index): void
    {
        $this->selectedMetadataTab = max(0, $index);
    }

    public function setMetadataValueFilter(string $filter): void
    {
        if (in_array($filter, ['modified', 'all'], true)) {
            $this->metadataValueFilter = $filter;
        }
    }

    public function revertMetadataDistinctValue(string $header, string $rawValue): void
    {
        $header = trim($header);
        if ($header === '' || $rawValue === '') {
            return;
        }

        unset($this->data['metadata_replacements'][$header][$rawValue]);
    }

    /**
     * Generate otomatis seluruh koreksi cerdas (Tanggal fleksibel 22Jan, Singkatan IAPI/LKPP/TNI AU,
     * Gelar Akademik Dr./S.E./S.Kom., Huruf Awal Nama Besar, serta Penyatuan Kelompok Nama Pelaksana/Pengawas)
     * sejak awal preview sehingga pengguna cukup meninjau nilai yang telah dimodifikasi.
     */
    public function autoGenerateAllSmartCorrections(bool $silent = false, bool $includeClusters = true): void
    {
        $this->data['metadata_auto_initialized'] = true;
        $filePath = $this->getImportFilePath();
        $audience = (string) ($this->data['audience'] ?? 'peserta');

        $metaResult = [
            'replacements' => [],
            'stats' => [
                'modified_values' => 0,
                'modified_rows' => 0,
                'unified_clusters' => 0,
            ],
        ];

        if ($filePath !== '' && Storage::disk('local')->exists($filePath)) {
            try {
                $metaResult = SurveyResultImportService::generateAutoMetadataReplacements(
                    $filePath,
                    'local',
                    $audience,
                    $includeClusters,
                );
            } catch (Throwable) {
                // Abaikan jika gagal membaca sementara
            }
        }

        foreach ($metaResult['replacements'] ?? [] as $header => $map) {
            foreach ($map as $raw => $target) {
                $this->data['metadata_replacements'][$header][$raw] = $target;
            }
        }

        // Jalankan juga perbaikan otomatis untuk kolom pertanyaan (Tanggal, Pencocokan Pilihan, Simbol -)
        $profiles = $this->preview['cleaning_profiles'] ?? [];
        $questionFixes = 0;

        foreach ($profiles as $profileIndex => $profile) {
            if (($profile['type'] ?? '') === 'date' && ! empty($profile['can_autofix_date'])) {
                foreach ($profile['values'] ?? [] as $valueIndex => $value) {
                    $rawVal = (string) ($value['value'] ?? '');
                    $parsed = SurveyResultImportService::parseDate($rawVal);
                    if ($parsed) {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'replace';
                        $this->data['cleaning_replacements'][$profileIndex][$valueIndex] = $parsed->format('Y-m-d');
                        $questionFixes++;
                    }
                }
            } elseif (! empty($profile['can_automatch_choices'])) {
                foreach ($profile['values'] ?? [] as $valueIndex => $value) {
                    $rawVal = (string) ($value['value'] ?? '');
                    $choiceIdx = SurveyResultImportService::suggestedChoiceIndex($rawVal, $profile['options'] ?? []);
                    if ($choiceIdx !== null) {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'map:'.$choiceIdx;
                        $questionFixes++;
                    }
                }
            }

            foreach ($profile['values'] ?? [] as $valueIndex => $value) {
                $rawVal = trim((string) ($value['value'] ?? ''));
                if (in_array($rawVal, ['-', '–', '—', 'N/A', 'n/a', 'NA', 'null', 'None', 'none'], true)) {
                    if (($this->data['cleaning_actions'][$profileIndex][$valueIndex] ?? 'review') === 'review') {
                        $this->data['cleaning_actions'][$profileIndex][$valueIndex] = 'skip';
                        $questionFixes++;
                    }
                }
            }
        }

        $modValues = (int) ($metaResult['stats']['modified_values'] ?? 0);
        $modRows = (int) ($metaResult['stats']['modified_rows'] ?? 0);
        $unifiedClusters = (int) ($metaResult['stats']['unified_clusters'] ?? 0);

        $this->autoCorrectionSummary = [
            'modified_values' => $modValues,
            'modified_rows' => $modRows,
            'unified_clusters' => $unifiedClusters,
            'question_fixes' => $questionFixes,
        ];

        if ($modValues > 0) {
            $this->metadataValueFilter = 'modified';
            $this->sheetRowScope = 'all';

            // Fokuskan tab metadata pertama yang memiliki kelompok nama beririsan atau nilai dimodifikasi
            $freshMeta = $this->metadataCleaningProfiles();
            foreach ($freshMeta as $idx => $mProf) {
                if (! empty($mProf['smart_groups']) || (int) ($mProf['modified_count'] ?? 0) > 0) {
                    $this->selectedMetadataTab = $idx;
                    break;
                }
            }
        } else {
            $this->metadataValueFilter = 'all';
            $this->sheetRowScope = 'all';
        }

        if (! $silent) {
            Notification::make()
                ->title('Generate Auto-Correct Selesai')
                ->body($modValues > 0 || $questionFixes > 0
                    ? "{$modValues} variasi metadata ({$modRows} baris, {$unifiedClusters} kelompok nama beririsan) & {$questionFixes} jawaban pertanyaan telah diseragamkan otomatis. Silakan tinjau item yang dimodifikasi."
                    : 'Seluruh data sudah rapi dan sesuai standar penulisan.')
                ->success()
                ->send();
        }
    }

    /**
     * Edit nilai sel secara langsung dari tampilan Spreadsheet Interaktif.
     * Jika $this->spreadsheetSyncAllIdentical aktif dan nilai sumber tidak kosong,
     * maka seluruh nilai serupa pada kolom tersebut (termasuk variasi kapitalisasi) ikut diseragamkan!
     */
    public function updateSpreadsheetCell(int $rowNumber, int $colIndex, string $rawCellValue, string $newValue): void
    {
        $header = (string) ($this->preview['headers'][$colIndex] ?? '');
        if ($header === '') {
            return;
        }

        $trimmedNew = trim($newValue);
        $trimmedRaw = trim($rawCellValue);

        $this->data['cell_overrides'][$rowNumber][$header] = $trimmedNew;

        if ($this->spreadsheetSyncAllIdentical && $trimmedRaw !== '') {
            $this->data['metadata_replacements'][$header][$trimmedRaw] = $trimmedNew;

            // Sinkronkan juga ke cleaning_actions bila kolom ini termasuk dalam cleaning_profiles pertanyaan
            foreach ($this->preview['cleaning_profiles'] ?? [] as $pIdx => $prof) {
                if (($prof['source'] ?? '') !== $header) {
                    continue;
                }
                foreach ($prof['values'] ?? [] as $vIdx => $valItem) {
                    if (mb_strtolower(trim((string) ($valItem['value'] ?? ''))) === mb_strtolower($trimmedRaw)) {
                        if ($trimmedNew === '') {
                            $this->data['cleaning_actions'][$pIdx][$vIdx] = 'skip';
                        } else {
                            $optIdx = SurveyResultImportService::suggestedChoiceIndex($trimmedNew, $prof['options'] ?? []);
                            if ($optIdx !== null) {
                                $this->data['cleaning_actions'][$pIdx][$vIdx] = 'map:'.$optIdx;
                            } else {
                                $this->data['cleaning_actions'][$pIdx][$vIdx] = 'replace';
                                $this->data['cleaning_replacements'][$pIdx][$vIdx] = $trimmedNew;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Seragamkan sekelompok variasi penulisan metadata (misal: "Diponegoro", "DIPONEGORO", "UNDIP Diponegoro")
     * menjadi satu kesatuan nama standar.
     */
    public function applySmartMetadataCluster(string $header, array $variants, string $recommendedTarget): void
    {
        $header = trim($header);
        $target = trim($recommendedTarget);
        if ($header === '' || $target === '') {
            return;
        }

        $countRows = 0;
        foreach ($variants as $rawVariant => $cnt) {
            $variantStr = is_int($rawVariant) ? (string) $cnt : (string) $rawVariant;
            $this->data['metadata_replacements'][$header][$variantStr] = $target;
            if (is_numeric($cnt)) {
                $countRows += (int) $cnt;
            }
        }

        Notification::make()
            ->title('Variasi Metadata Diseragamkan')
            ->body('Seluruh variasi pada kolom "'.$header.'" telah disatukan menjadi "'.$target.'".')
            ->success()
            ->send();
    }

    /**
     * Ubah satu nilai unik metadata pada panel penyeragaman menjadi nilai target baru di seluruh baris.
     */
    public function updateMetadataDistinctValue(string $header, string $rawValue, string $targetValue): void
    {
        $header = trim($header);
        if ($header === '' || $rawValue === '') {
            return;
        }

        $this->data['metadata_replacements'][$header][$rawValue] = trim($targetValue);
    }

    /**
     * Seragamkan otomatis seluruh kolom Metadata Utama (Pelaksana, Pengawas, Responden, Lokasi, Tanggal, Instansi, Fasilitator)
     * mengikuti standar kapitalisasi Title Case, Gelar Akademik, Akronim Resmi (IAPI, LKPP, TNI AU), dan ISO Date (22Jan -> YYYY-MM-DD).
     */
    public function autoStandardizeAllMetadata(): void
    {
        $this->autoGenerateAllSmartCorrections(false, true);
    }

    /**
     * Seragamkan semua nilai yang mengandung kata kunci tertentu (misal kata "Diponegoro" / "DIPONEGORO")
     * menjadi satu kesatuan nilai standar pada kolom metadata yang dipilih.
     */
    public function applyBulkKeywordUnify(): void
    {
        $keyword = trim($this->bulkUnifyKeyword);
        $target = trim($this->bulkUnifyTarget);

        if ($keyword === '' || $target === '') {
            Notification::make()
                ->title('Lengkapi kata kunci & nama standar tujuan')
                ->body('Masukkan kata kunci yang ingin dicari (misal: Diponegoro) dan nama hasil penyeragamannya.')
                ->warning()
                ->send();

            return;
        }

        $metaProfiles = $this->metadataCleaningProfiles();
        $keywordLower = mb_strtolower($keyword);
        $matchedVariants = 0;
        $matchedRows = 0;

        foreach ($metaProfiles as $mProf) {
            $header = (string) ($mProf['source'] ?? '');
            if ($header === '') {
                continue;
            }
            if ($this->bulkUnifyColumn !== '' && $this->bulkUnifyColumn !== $header) {
                continue;
            }

            foreach ($mProf['values'] ?? [] as $item) {
                $raw = (string) ($item['raw'] ?? '');
                $effective = (string) ($item['current_target'] ?? $raw);
                if (str_contains(mb_strtolower($raw), $keywordLower) || str_contains(mb_strtolower($effective), $keywordLower)) {
                    $this->data['metadata_replacements'][$header][$raw] = $target;
                    $matchedVariants++;
                    $matchedRows += (int) ($item['count'] ?? 1);
                }
            }
        }

        if ($matchedVariants === 0) {
            Notification::make()
                ->title('Kata kunci tidak ditemukan')
                ->body("Tidak ditemukan nilai metadata yang mengandung kata \"{$keyword}\".")
                ->warning()
                ->send();

            return;
        }

        $this->bulkUnifyKeyword = '';
        $this->bulkUnifyTarget = '';

        Notification::make()
            ->title('Penyeragaman Satu Kesatuan Berhasil')
            ->body("{$matchedVariants} variasi nilai ({$matchedRows} baris) yang mengandung \"{$keyword}\" telah diseragamkan menjadi \"{$target}\".")
            ->success()
            ->send();
    }

    public function resetSpreadsheetEdits(): void
    {
        $this->data['metadata_replacements'] = [];
        $this->data['cell_overrides'] = [];
        $this->metadataValueFilter = 'all';
        $this->sheetRowScope = 'all';
        $this->autoCorrectionSummary = [
            'modified_values' => 0,
            'modified_rows' => 0,
            'unified_clusters' => 0,
            'question_fixes' => 0,
        ];

        Notification::make()
            ->title('Kembali ke Data Asli Excel')
            ->body('Seluruh hasil Auto-Correct dan edit manual dikembalikan ke nilai awal file Excel. Klik "Generate Ulang Auto-Correct" jika ingin mengaktifkannya kembali.')
            ->info()
            ->send();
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

        $batch = SurveyResultImportService::advanceBatchIfStalled($batch, 60);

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
            'filename' => $batch->original_filename,
            'total' => (int) $batch->total_rows,
            'processed' => $processed,
            'success' => (int) $batch->success_rows,
            'failed' => (int) $batch->failed_rows,
            'percent' => (int) round(($processed / $total) * 100),
            'error_summary' => $batch->error_summary,
        ];
    }

    private static function pathFromState(mixed $file): string
    {
        if (is_array($file)) {
            // FileUpload menyimpan state sebagai array berkunci UUID, bukan indeks numerik.
            $file = $file === [] ? null : reset($file);
            if (is_array($file)) {
                $file = $file['path'] ?? $file['name'] ?? null;
            }
        }

        if ($file instanceof TemporaryUploadedFile) {
            return '';
        }

        return is_string($file) ? $file : '';
    }

    public function uploadedFileName(): string
    {
        $clientName = self::pathFromState($this->data['original_client_filename'] ?? null);
        if ($clientName !== '') {
            return basename($clientName);
        }

        $fromState = self::pathFromState($this->data['file'] ?? null);
        if ($fromState !== '') {
            return basename($fromState);
        }

        return (string) ($this->importProgress['filename'] ?? 'hasil.xlsx');
    }

    private static function fileNameFromState(mixed $file, mixed $originalClientFilename = null): string
    {
        $clientName = self::pathFromState($originalClientFilename);
        if ($clientName !== '') {
            return basename($clientName);
        }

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
