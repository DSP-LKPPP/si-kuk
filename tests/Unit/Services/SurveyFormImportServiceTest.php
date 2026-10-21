<?php

use App\Services\SurveyFormImportService;

test('infers yes and no options when numeric answers are mixed into the column', function () {
    $question = SurveyFormImportService::inferForResult(
        'Apakah data sudah sesuai?',
        ['Iya', 'Tidak', '1'],
    );

    expect($question['type'])->toBe('radio')
        ->and($question['options'])->toBe(['Iya', 'Tidak']);
});

test('does not infer time format when question contains waktu or jam but answers are yes or no', function () {
    $question = SurveyFormImportService::inferForResult(
        'Apakah waktu pelaksanaan ujian sudah tepat waktu?',
        ['Iya', 'Tidak', 'Iya'],
    );

    expect($question['type'])->toBe('radio')
        ->and($question['options'])->toBe(['Iya', 'Tidak']);

    $singleOptionQuestion = SurveyFormImportService::inferForResult(
        'Apakah alokasi jam ujian sudah cukup?',
        ['Iya', 'Iya', '-'],
    );

    expect($singleOptionQuestion['type'])->toBe('radio')
        ->and($singleOptionQuestion['options'])->toBe(['Iya', 'Tidak']);
});

test('infers time format only when values actually look like time', function () {
    $question = SurveyFormImportService::inferForResult(
        'Waktu mulai ujian',
        ['08:00', '08:30', '09:00'],
    );

    expect($question['type'])->toBe('time');
});
