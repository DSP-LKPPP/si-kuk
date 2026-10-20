<?php

use App\Services\SurveyResultImportService;
use Illuminate\Support\Facades\Storage;

test('inspects answer frequencies and identifies mixed yes no values', function () {
    Storage::fake('local');
    Storage::disk('local')->put(
        'survey-results.csv',
        "Apakah jawaban benar?\nIya\nTidak\nIya\n1\n",
    );

    $inspection = SurveyResultImportService::inspect('survey-results.csv');

    expect($inspection['questions'][0]['type'])->toBe('radio')
        ->and($inspection['questions'][0]['options'])->toBe(['Iya', 'Tidak'])
        ->and($inspection['value_profiles'][0]['values'])->toBe([
            ['value' => 'Iya', 'count' => 2],
            ['value' => 'Tidak', 'count' => 1],
            ['value' => '1', 'count' => 1],
        ]);
});

test('limits displayed values while reporting omitted distinct values', function () {
    Storage::fake('local');
    $answers = array_merge(['Iya', 'Tidak'], array_map(
        static fn (int $index): string => 'jawaban-'.$index,
        range(1, 50),
    ));
    $rows = implode("\n", $answers);
    Storage::disk('local')->put('survey-results.csv', "Apakah jawaban benar?\n{$rows}\n");

    $inspection = SurveyResultImportService::inspect('survey-results.csv');
    $profile = $inspection['value_profiles'][0];

    expect($profile['values'])->toHaveCount(50)
        ->and($profile['distinct_count'])->toBe(52)
        ->and($profile['omitted_distinct_count'])->toBe(2)
        ->and($profile['omitted_answer_count'])->toBe(2);
});
