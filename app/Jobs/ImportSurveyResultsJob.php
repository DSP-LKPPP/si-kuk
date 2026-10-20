<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\SurveyForm;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ImportSurveyResultsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(
        public int $batchId,
        public int $formId,
        public array $mapping,
        public mixed $assessmentSessionId,
        public string $audience,
        public array $cleaningRules = [],
    ) {}

    public function handle(): void
    {
        // XLSX XML expands significantly in memory compared with the uploaded file.
        // Keep this limit scoped to the worker job; do not rely on php.ini defaults.
        ini_set('memory_limit', '512M');

        $batch = SurveyImportBatch::findOrFail($this->batchId);
        $form = SurveyForm::findOrFail($this->formId);

        try {
            SurveyResultImportService::processBatch(
                $batch,
                $form,
                $this->mapping,
                $this->assessmentSessionId,
                $this->audience,
                $this->cleaningRules,
            );
        } catch (Throwable $exception) {
            // Do not leave the UI stuck forever at a stale percentage.
            $batch->refresh();
            $batch->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_summary' => mb_substr('Import terhenti: '.$exception->getMessage(), 0, 2000),
            ]);
            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        $batch = SurveyImportBatch::find($this->batchId);
        if (! $batch) {
            return;
        }

        $batch->update([
            'status' => 'failed',
            'finished_at' => now(),
            'error_summary' => mb_substr('Import gagal: '.$exception->getMessage(), 0, 2000),
        ]);
    }
}
