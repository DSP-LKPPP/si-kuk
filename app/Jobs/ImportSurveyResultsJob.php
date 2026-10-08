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
    ) {}

    public function handle(): void
    {
        $batch = SurveyImportBatch::findOrFail($this->batchId);
        $form = SurveyForm::findOrFail($this->formId);

        SurveyResultImportService::processBatch(
            $batch,
            $form,
            $this->mapping,
            $this->assessmentSessionId,
            $this->audience,
        );
    }

    public function failed(Throwable $exception): void
    {
        $batch = SurveyImportBatch::find($this->batchId);
        if (! $batch) return;

        $batch->update([
            'status' => 'failed',
            'finished_at' => now(),
            'error_summary' => $exception->getMessage(),
        ]);
    }
}
