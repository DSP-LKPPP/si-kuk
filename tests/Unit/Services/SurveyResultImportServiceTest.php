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

test('detects date formats and parses varied date notations including excel serials', function () {
    expect(SurveyResultImportService::detectDateFormat('2025-05-17'))->toBe('YYYY-MM-DD (ISO)')
        ->and(SurveyResultImportService::detectDateFormat('17/05/2025'))->toBe('DD/MM/YYYY')
        ->and(SurveyResultImportService::detectDateFormat('17-05-2025'))->toBe('DD-MM-YYYY')
        ->and(SurveyResultImportService::detectDateFormat('17 Mei 2025'))->toBe('DD Bulan YYYY')
        ->and(SurveyResultImportService::detectDateFormat('45429'))->toBe('Excel Serial Date')
        ->and(SurveyResultImportService::detectDateFormat('bukan tanggal'))->toBeNull();
});

test('normalizes respondent name to title case', function () {
    expect(SurveyResultImportService::normalizeRespondentName('BAMBANG SAPUTRO'))->toBe('Bambang Saputro')
        ->and(SurveyResultImportService::normalizeRespondentName('bambang saputro'))->toBe('Bambang Saputro')
        ->and(SurveyResultImportService::normalizeRespondentName('  Bambang   Saputro  '))->toBe('Bambang Saputro')
        ->and(SurveyResultImportService::normalizeRespondentName(''))->toBe('');
});

test('detects and corrects common email domain typos', function () {
    expect(SurveyResultImportService::detectEmailTypo('bambang@gmai.com'))->toContain('gmail.com')
        ->and(SurveyResultImportService::detectEmailTypo('bambang@gmail.com'))->toBeNull()
        ->and(SurveyResultImportService::normalizeRespondentEmail('bambang@gmai.com'))->toBe('bambang@gmail.com')
        ->and(SurveyResultImportService::normalizeRespondentEmail('andi@yaho.com'))->toBe('andi@yahoo.com')
        ->and(SurveyResultImportService::normalizeRespondentEmail('siti@outlok.com'))->toBe('siti@outlook.com');
});

test('treats dashes and n/a as blank or skipped nullable answers', function () {
    $rules = [
        'Komentar Tambahan' => [
            '-' => '',
            'N/A' => '',
        ],
    ];

    expect(SurveyResultImportService::cleanImportedValue('Komentar Tambahan', '-', $rules))->toBeNull()
        ->and(SurveyResultImportService::cleanImportedValue('Komentar Tambahan', 'N/A', $rules))->toBeNull()
        ->and(SurveyResultImportService::cleanImportedValue('Komentar Tambahan', 'Sudah bagus', $rules))->toBe('Sudah bagus');
});

test('accepts free text answers for choice questions that allow an other option', function () {
    $options = ['Iya', 'Tidak'];
    $allowsOther = ['allow_other' => true];

    expect(SurveyResultImportService::isValidImportedAnswer('radio', 'Kadang-kadang', $options))->toBeFalse()
        ->and(SurveyResultImportService::isValidImportedAnswer('radio', 'Kadang-kadang', $options, $allowsOther))->toBeTrue()
        ->and(SurveyResultImportService::normalizeImportedAnswer('radio', 'iya', $options, $allowsOther))->toBe('Iya')
        ->and(SurveyResultImportService::normalizeImportedAnswer('radio', 'Kadang-kadang', $options, $allowsOther))->toBe('Kadang-kadang')
        ->and(SurveyResultImportService::isValidImportedAnswer('checkbox', 'Iya, Hanya sebagian', $options))->toBeFalse()
        ->and(SurveyResultImportService::normalizeImportedAnswer('checkbox', 'iya, Hanya sebagian', $options, $allowsOther))->toBe('Iya, Hanya sebagian');
});
