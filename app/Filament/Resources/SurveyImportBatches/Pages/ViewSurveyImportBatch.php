<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\SurveyImportBatch;
use App\Models\SurveyImportRow;
use App\Services\SurveyResultImportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ViewSurveyImportBatch extends Page
{
    protected static string $resource = SurveyImportBatchResource::class;

    protected string $view = 'filament.resources.survey-import-batches.pages.view-survey-import-batch';

    public SurveyImportBatch|int|string|null $record = null;

    public ?string $fallbackFromMissingId = null;

    public string $statusTab = 'all';

    public string $search = '';

    public string $errorFilter = '';

    public int $perPage = 25;

    public int $rowPage = 1;

    public ?int $inspectingRowId = null;

    public string $inspectModalTab = 'excel';

    public array $inspectedRowData = [];

    public function mount(SurveyImportBatch|int|string $record): void
    {
        $resolved = $record instanceof SurveyImportBatch
            ? $record->loadMissing('uploader:id,name,email')
            : SurveyImportBatch::with('uploader:id,name,email')->find($record);

        if (! $resolved) {
            $this->fallbackFromMissingId = (string) $record;
            $resolved = SurveyImportBatch::with('uploader:id,name,email')->latest('id')->first();
        }

        if (! $resolved) {
            Notification::make()
                ->title('Riwayat Import belum tersedia')
                ->body('Belum ada data batch import yang dapat ditampilkan.')
                ->warning()
                ->send();
            $this->redirect(SurveyImportBatchResource::getUrl('index'), navigate: false);

            return;
        }

        $this->record = $resolved;
        $this->autoOrganizeLegacyFileIfNeeded();

        if ((int) $this->record->failed_rows > 0 && (int) $this->record->success_rows === 0) {
            $this->statusTab = 'failed';
        } elseif ((int) $this->record->success_rows > 0 && (int) $this->record->failed_rows === 0) {
            $this->statusTab = 'success';
        } else {
            $this->statusTab = 'all';
        }
    }

    protected function autoOrganizeLegacyFileIfNeeded(): void
    {
        if (! ($this->record instanceof SurveyImportBatch)) {
            return;
        }

        $path = (string) ($this->record->path ?? '');
        $orig = (string) ($this->record->original_filename ?? '');
        $normalizedPath = str_replace('\\', '/', $path);

        if ($path === '' || (! str_starts_with($normalizedPath, 'survey-result-imports/') && ! SurveyResultImportService::isRandomHashFilename($orig))) {
            return;
        }

        $options = is_array($this->record->options) ? $this->record->options : [];
        $audience = (string) ($options['audience'] ?? 'peserta');
        $contextName = (string) ($options['form_name'] ?? '');

        $organized = SurveyResultImportService::organizeImportFileStorage(
            $path,
            (string) ($this->record->disk ?: 'local'),
            $audience,
            $orig,
            $contextName,
        );

        $options['original_client_filename'] = $organized['original_filename'];
        $options['archived_filename'] = $organized['archived_filename'];
        $options['archive_directory'] = $organized['archive_directory'];

        $this->record->update([
            'original_filename' => $organized['original_filename'],
            'path' => $organized['path'],
            'options' => $options,
        ]);
        $this->record->refresh();
    }

    public function getBatchModel(): SurveyImportBatch
    {
        if ($this->record instanceof SurveyImportBatch) {
            return $this->record;
        }

        return SurveyImportBatch::with('uploader:id,name,email')->findOrFail($this->record);
    }

    public function getTitle(): string
    {
        $batch = $this->getBatchModel();

        return 'Detail Riwayat Import #'.$batch->id;
    }

    public function getSubheading(): ?string
    {
        $batch = $this->getBatchModel();
        $fileSummary = SurveyResultImportService::formatBatchFileSummary($batch);

        return $fileSummary['display_name'].' · Arsip: '.$fileSummary['archive_directory'].' · Diunggah pada '.($batch->created_at?->translatedFormat('d M Y, H:i') ?? '—');
    }

    protected function getHeaderActions(): array
    {
        $batch = $this->getBatchModel();
        $fileSummary = SurveyResultImportService::formatBatchFileSummary($batch);

        return [
            Action::make('download_excel')
                ->label('Unduh File Excel Arsip')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->visible(fn (): bool => $fileSummary['exists_on_disk'])
                ->action(fn (): ?StreamedResponse => $this->downloadArchiveFile()),

            Action::make('undo_import')
                ->label(fn (): string => in_array($this->getBatchModel()->status, ['queued', 'processing'], true)
                    ? 'Batalkan & Tarik Import'
                    : 'Undo / Tarik Kembali Data Import')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn (): bool => $this->getBatchModel()->status !== 'rolled_back' && ((int) $this->getBatchModel()->success_rows > 0 || in_array($this->getBatchModel()->status, ['queued', 'processing'], true)))
                ->requiresConfirmation()
                ->modalHeading('Undo / Tarik Kembali Seluruh Data Batch #'.$batch->id.'?')
                ->modalDescription('Tindakan ini akan menarik kembali (menghapus) seluruh data kuesioner, jawaban, kendala, serta memperbarui grafik laporan & kalender dasbor yang berasal dari batch import ini. Riwayat baris Excel tetap disimpan dengan status "Dibatalkan (Undo)".')
                ->modalSubmitActionLabel('Ya, Tarik Kembali Semua Data')
                ->action(function (): void {
                    $this->performRollback();
                }),

            Action::make('back')
                ->label('Kembali ke Riwayat Import')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(SurveyImportBatchResource::getUrl('index')),
        ];
    }

    public function downloadArchiveFile(): ?StreamedResponse
    {
        $batch = $this->getBatchModel();
        $summary = SurveyResultImportService::formatBatchFileSummary($batch);
        $disk = (string) ($batch->disk ?: 'local');

        if (! $summary['exists_on_disk']) {
            Notification::make()
                ->title('File arsip tidak ditemukan di penyimpanan lokal')
                ->warning()
                ->send();

            return null;
        }

        return Storage::disk($disk)->download($summary['full_path'], $summary['archived_filename']);
    }

    public function performRollback(): void
    {
        try {
            $batch = $this->getBatchModel();
            $stats = SurveyResultImportService::rollbackBatch($batch, auth()->id());
            $batch->refresh();
            $this->record = $batch;
            $this->statusTab = 'all';
            $this->rowPage = 1;

            Notification::make()
                ->title('Undo Import Berhasil')
                ->body("{$stats['deleted_submissions']} data kuesioner telah ditarik kembali, {$stats['deleted_sessions']} sesi kosong dihapus, dan {$stats['resynced_sessions']} sesi ujian diperbarui pada Dashboard & Laporan.")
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

    public function setStatusTab(string $tab): void
    {
        if (in_array($tab, ['all', 'success', 'failed', 'rolled_back'], true)) {
            $this->statusTab = $tab;
            $this->rowPage = 1;
            if ($tab !== 'failed') {
                $this->errorFilter = '';
            }
        }
    }

    public function filterByErrorReason(string $reason): void
    {
        if ($this->errorFilter === $reason) {
            $this->errorFilter = '';
        } else {
            $this->errorFilter = $reason;
            $this->statusTab = 'failed';
        }
        $this->rowPage = 1;
    }

    public function updatedSearch(): void
    {
        $this->rowPage = 1;
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 25, 50, 100], true)) {
            $this->perPage = 25;
        }
        $this->rowPage = 1;
    }

    public function gotoRowPage(int $page): void
    {
        $this->rowPage = max(1, $page);
    }

    public function setInspectModalTab(string $tab): void
    {
        if (in_array($tab, ['excel', 'answers'], true)) {
            $this->inspectModalTab = $tab;
        }
    }

    public function inspectRow(int $rowId, string $defaultTab = 'excel'): void
    {
        $batch = $this->getBatchModel();
        $row = SurveyImportRow::with([
            'submission:id,survey_form_version_id,respondent_name,respondent_email,respondent_type,assessment_session_id,execution_label,assessment_date,location,main_proctor_name,has_issue',
            'submission.assessmentSession:id,name',
            'submission.formVersion.sections.questions:id,survey_section_id,label,type,sort_order',
            'submission.answers:id,survey_submission_id,survey_question_id,value_text,value_number,value_boolean,value_date,value_datetime,value_json',
        ])
            ->where('survey_import_batch_id', $batch->id)
            ->find($rowId);

        if (! $row) {
            return;
        }

        $savedQuestionsList = [];
        if ($row->submission) {
            $answersByQId = $row->submission->answers->keyBy('survey_question_id');
            foreach ($row->submission->formVersion?->sections ?? [] as $sec) {
                foreach ($sec->questions ?? [] as $q) {
                    $ans = $answersByQId->get($q->id);
                    $ansDisplay = null;
                    if ($ans) {
                        if ($ans->value_text !== null && trim((string) $ans->value_text) !== '') {
                            $ansDisplay = trim((string) $ans->value_text).($ans->note() ? ' · Catatan: '.$ans->note() : '');
                        } elseif ($ans->value_number !== null) {
                            $ansDisplay = (string) $ans->value_number;
                        } elseif ($ans->value_date !== null) {
                            $ansDisplay = $ans->value_date->format('Y-m-d');
                        } elseif (is_array($ans->value_json) && $ans->value_json !== []) {
                            $ansDisplay = implode(', ', $ans->value_json);
                        }
                    }
                    $savedQuestionsList[] = [
                        'section' => $sec->title,
                        'question' => $q->label,
                        'type' => $q->type,
                        'answer' => $ansDisplay,
                    ];
                }
            }
        }

        $this->inspectingRowId = $row->id;
        $this->inspectModalTab = ($defaultTab === 'answers' && $row->submission) ? 'answers' : 'excel';
        $this->inspectedRowData = [
            'id' => $row->id,
            'row_number' => $row->row_number,
            'status' => $row->status,
            'error_message' => $row->error_message,
            'source_data' => is_array($row->source_data) ? $row->source_data : [],
            'submission' => $row->submission ? [
                'id' => $row->submission->id,
                'respondent_name' => $row->submission->respondent_name,
                'respondent_email' => $row->submission->respondent_email,
                'respondent_type' => $row->submission->respondent_type,
                'execution_label' => $row->submission->execution_label,
                'assessment_date' => $row->submission->assessment_date?->format('Y-m-d'),
                'location' => $row->submission->location,
                'main_proctor_name' => $row->submission->main_proctor_name,
                'session_id' => $row->submission->assessment_session_id,
                'session_name' => $row->submission->assessmentSession?->name,
                'saved_questions' => $savedQuestionsList,
            ] : null,
        ];
    }

    public function closeInspectModal(): void
    {
        $this->inspectingRowId = null;
        $this->inspectedRowData = [];
        $this->inspectModalTab = 'excel';
    }

    /**
     * Rekapitulasi pengelompokan penyebab error menggunakan agregasi SQL berindeks (cepat).
     */
    public function groupedErrors(): Collection
    {
        $batch = $this->getBatchModel();
        if ((int) $batch->failed_rows === 0) {
            return collect();
        }

        return SurveyImportRow::query()
            ->where('survey_import_batch_id', $batch->id)
            ->where('status', 'failed')
            ->whereNotNull('error_message')
            ->where('error_message', '!=', '')
            ->selectRaw('error_message, COUNT(*) as total, MIN(`row_number`) as first_row, MAX(`row_number`) as last_row')
            ->groupBy('error_message')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    /**
     * Hitung jumlah baris per status menggunakan 1 query agregasi terindeks (sir_batch_status_idx).
     *
     * @return array{all: int, success: int, failed: int, rolled_back: int}
     */
    public function statusCounts(): array
    {
        $batch = $this->getBatchModel();
        $rawCounts = SurveyImportRow::query()
            ->where('survey_import_batch_id', $batch->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $success = (int) ($rawCounts['success'] ?? 0);
        $failed = (int) ($rawCounts['failed'] ?? 0);
        $rolledBack = (int) ($rawCounts['rolled_back'] ?? 0);
        $other = (int) ($rawCounts['processing'] ?? 0) + (int) ($rawCounts['pending'] ?? 0);

        return [
            'all' => $success + $failed + $rolledBack + $other,
            'success' => $success,
            'failed' => $failed,
            'rolled_back' => $rolledBack,
        ];
    }

    /**
     * Ambil daftar baris Excel dengan paginasi database berindeks tinggi.
     */
    public function paginatedRows(): LengthAwarePaginator
    {
        $batch = $this->getBatchModel();
        $query = SurveyImportRow::query()
            ->with([
                'submission:id,respondent_name,respondent_email,respondent_type,assessment_session_id,execution_label,assessment_date,location,main_proctor_name,has_issue',
                'submission.assessmentSession:id,name',
            ])
            ->where('survey_import_batch_id', $batch->id);

        if ($this->statusTab !== 'all') {
            $query->where('status', $this->statusTab);
        }

        if ($this->errorFilter !== '') {
            $query->where('error_message', $this->errorFilter);
        }

        $q = trim($this->search);
        if ($q !== '') {
            if (ctype_digit(ltrim($q, '#'))) {
                $rowNum = (int) ltrim($q, '#');
                $query->where('row_number', $rowNum);
            } else {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('error_message', 'like', "%{$q}%")
                        ->orWhere('source_data', 'like', "%{$q}%");
                });
            }
        }

        return $query
            ->orderBy('row_number')
            ->paginate($this->perPage, ['*'], 'rowPage', $this->rowPage);
    }

    /**
     * Ekstrak ringkasan kolom identitas utama dari JSON source_data baris Excel.
     *
     * @return array{respondent: string, email: string, organizer: string, date: string, proctor: string, location: string}
     */
    public function extractRowSummary(array $sourceData): array
    {
        $respondent = '';
        $email = '';
        $organizer = '';
        $date = '';
        $proctor = '';
        $location = '';

        foreach ($sourceData as $header => $value) {
            $val = trim((string) $value);
            if ($val === '' || $val === '-') {
                continue;
            }
            $h = mb_strtolower(trim((string) $header));

            if ($respondent === '' && (str_contains($h, 'nama lengkap') || $h === 'nama' || $h === 'nama peserta' || $h === 'pengawas ujian')) {
                $respondent = $val;
            }
            if ($email === '' && (str_contains($h, 'email') || str_contains($h, 'surel'))) {
                $email = $val;
            }
            if ($organizer === '' && (str_contains($h, 'pelaksana uji') || str_contains($h, 'data pelaksanaan'))) {
                $organizer = $val;
            }
            if ($date === '' && str_contains($h, 'tanggal pelaksanaan')) {
                $date = $val;
            }
            if ($proctor === '' && str_contains($h, 'pengawas')) {
                $proctor = $val;
            }
            if ($location === '' && str_contains($h, 'lokasi')) {
                $location = $val;
            }
        }

        return [
            'respondent' => $respondent !== '' ? $respondent : ($organizer !== '' ? $organizer : '—'),
            'email' => $email !== '' ? $email : '—',
            'organizer' => $organizer !== '' ? $organizer : '—',
            'date' => $date !== '' ? $date : '—',
            'proctor' => $proctor !== '' ? $proctor : '—',
            'location' => $location !== '' ? $location : '—',
        ];
    }
}
