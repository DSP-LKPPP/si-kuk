<?php

use App\Services\SurveyResultImportService;

test('suggests canonical options for equivalent yes and no answers but flags numeric values', function () {
    $options = ['Iya', 'Tidak'];

    expect(SurveyResultImportService::suggestedChoiceIndex('YA', $options))->toBe(0)
        ->and(SurveyResultImportService::suggestedChoiceIndex('No', $options))->toBe(1)
        ->and(SurveyResultImportService::suggestedChoiceIndex('1', $options))->toBeNull();
});

test('maps cleaned answer values and skips values marked blank', function () {
    $rules = [
        'Apakah data sudah sesuai?' => [
            'iya' => 'Iya',
            '1' => '',
        ],
    ];

    expect(SurveyResultImportService::cleanImportedValue('Apakah data sudah sesuai?', 'iya', $rules))->toBe('Iya')
        ->and(SurveyResultImportService::cleanImportedValue('Apakah data sudah sesuai?', '1', $rules))->toBeNull()
        ->and(SurveyResultImportService::cleanImportedValue('Apakah data sudah sesuai?', 'Tidak', $rules))->toBe('Tidak');
});

test('preserves zero when it is a valid numeric choice value', function () {
    $options = ['0', '1'];
    $rules = ['Skala kepuasan' => ['0' => '0']];

    expect(SurveyResultImportService::suggestedChoiceIndex('0', $options))->toBe(0)
        ->and(SurveyResultImportService::cleanImportedValue('Skala kepuasan', '0', $rules))->toBe('0');
});

test('validates imported values against their destination answer types', function () {
    expect(SurveyResultImportService::isValidImportedAnswer('radio', 'Iya', ['Iya', 'Tidak']))->toBeTrue()
        ->and(SurveyResultImportService::isValidImportedAnswer('radio', 'Barangkali', ['Iya', 'Tidak']))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('checkbox', 'A, B', ['A', 'B']))->toBeTrue()
        ->and(SurveyResultImportService::isValidImportedAnswer('checkbox', 'A, X', ['A', 'B']))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('number', '2,5'))->toBeTrue()
        ->and(SurveyResultImportService::isValidImportedAnswer('number', 'dua'))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('linear_scale', '6', [], ['scale_min' => 1, 'scale_max' => 5]))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('linear_scale', '2,5', [], ['scale_min' => 1, 'scale_max' => 5]))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('rating', '4', [], ['rating_max' => 5]))->toBeTrue()
        ->and(SurveyResultImportService::isValidImportedAnswer('date', 'bukan tanggal'))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('time', '09:30'))->toBeTrue()
        ->and(SurveyResultImportService::isValidImportedAnswer('time', '25:70'))->toBeFalse();
});

test('normalizes choice answers to the options used by the destination form', function () {
    expect(SurveyResultImportService::normalizeImportedAnswer('radio', 'YA', ['Iya', 'Tidak']))->toBe('Iya')
        ->and(SurveyResultImportService::normalizeImportedAnswer('checkbox', 'B; A', ['A', 'B']))->toBe('B, A')
        ->and(SurveyResultImportService::normalizeImportedAnswer('checkbox', 'A; Tidak dikenal', ['A', 'B']))->toBeNull();
});
