<?php

declare(strict_types=1);

use App\Filament\Resources\SurveyImportBatches\Pages\ViewSurveyImportBatch;
use App\Models\SurveyImportBatch;
use App\Models\SurveyImportRow;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('failed import rows are grouped with their source row range', function (): void {
    $batch = SurveyImportBatch::query()->create([
        'original_filename' => 'pengawas.csv',
        'path' => 'survey-result-imports/pengawas.csv',
        'status' => 'completed_with_errors',
        'total_rows' => 6,
        'failed_rows' => 5,
    ]);

    foreach ([
        ['row_number' => 3, 'status' => 'failed', 'error_message' => 'Tanggal tidak valid'],
        ['row_number' => 8, 'status' => 'failed', 'error_message' => 'Tanggal tidak valid'],
        ['row_number' => 5, 'status' => 'failed', 'error_message' => 'Email kosong'],
        ['row_number' => 4, 'status' => 'success', 'error_message' => 'Tanggal tidak valid'],
        ['row_number' => 7, 'status' => 'failed', 'error_message' => ''],
        ['row_number' => 9, 'status' => 'failed', 'error_message' => null],
    ] as $row) {
        SurveyImportRow::query()->create([
            'survey_import_batch_id' => $batch->id,
            'row_number' => $row['row_number'],
            'status' => $row['status'],
            'source_data' => [],
            'error_message' => $row['error_message'],
        ]);
    }

    $page = new ViewSurveyImportBatch;
    $page->record = $batch;

    $errors = $page->groupedErrors();

    expect($errors)->toHaveCount(2)
        ->and($errors->first()->error_message)->toBe('Tanggal tidak valid')
        ->and((int) $errors->first()->total)->toBe(2)
        ->and((int) $errors->first()->first_row)->toBe(3)
        ->and((int) $errors->first()->last_row)->toBe(8)
        ->and($errors->last()->error_message)->toBe('Email kosong')
        ->and((int) $errors->last()->total)->toBe(1);
});
