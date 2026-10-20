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
