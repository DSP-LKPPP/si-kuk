<?php

use App\Filament\Resources\SurveySubmissions\Pages\ImportSurveyResults;
use App\Models\User;
use App\Services\SurveyResultImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('raw rows service flags inconsistent respondents and exposes the current page', function () {
    Storage::fake('local');
    Storage::disk('local')->put(
        'survey-results.csv',
        "Nama,Apakah jawaban benar?\nAni,Iya\nBudi,Tidak\nCici,Mungkin\n",
    );

    $result = SurveyResultImportService::getRawRows(
        'survey-results.csv',
        'local',
        'Apakah jawaban benar?',
        'Mungkin',
        'radio',
        ['Iya', 'Tidak'],
    );

    expect($result['total_matches'])->toBe(1)
        ->and($result['page'])->toBe(1)
        ->and($result['rows'][0]['name'])->toBe('Cici')
        ->and($result['rows'][0]['has_inconsistency'])->toBeTrue();
});

test('raw data modal finds the uploaded file when upload state is keyed by uuid', function () {
    Storage::fake('local');
    Storage::disk('local')->put(
        'survey-result-imports/hasil.csv',
        "Nama,Apakah jawaban benar?\nAni,Iya\nBudi,Mungkin\n",
    );

    $page = new ImportSurveyResults;
    $page->data = ['file' => ['5d0e3a52-uuid' => 'survey-result-imports/hasil.csv']];
    $page->preview = [
        'headers' => ['Nama', 'Apakah jawaban benar?'],
        'cleaning_profiles' => [[
            'source' => 'Apakah jawaban benar?',
            'type' => 'radio',
            'options' => ['Iya', 'Tidak'],
            'config' => [],
            'values' => [],
        ]],
    ];

    $page->inspectRawRowsByProfile(0);

    expect($page->rawDataModalOpen)->toBeTrue()
        ->and($page->rawRowsData['total_matches'])->toBe(1)
        ->and($page->rawRowsData['rows'][0]['name'])->toBe('Budi');

    $page->inspectFullRowDetail(3);

    expect($page->rowDetailModalOpen)->toBeTrue()
        ->and($page->selectedRowDetail['summary']['invalid'])->toBe(1);
});

test('applyOriginalDataAll and applyOriginalDataForColumn resolve cleaning issues using original data', function () {
    Storage::fake('local');
    Storage::disk('local')->put(
        'survey-result-imports/hasil.csv',
        "Nama,Apakah waktu ujian sesuai?\nAni,Iya\nBudi,Tidak\n",
    );

    $page = new ImportSurveyResults;
    $page->data = [
        'mode' => 'new',
        'file' => ['5d0e3a52-uuid' => 'survey-result-imports/hasil.csv'],
        'new_questions' => [[
            'source' => 'Apakah waktu ujian sesuai?',
            'label' => 'Apakah waktu ujian sesuai?',
            'type' => 'time',
            'options_text' => '',
            'config' => [],
        ]],
        'cleaning_actions' => [
            0 => [0 => 'review', 1 => 'review'],
        ],
    ];
    $page->preview = [
        'headers' => ['Nama', 'Apakah waktu ujian sesuai?'],
        'cleaning_profiles' => [[
            'source' => 'Apakah waktu ujian sesuai?',
            'type' => 'time',
            'options' => [],
            'config' => [],
            'values' => [
                ['value' => 'Iya', 'count' => 1, 'is_valid' => false],
                ['value' => 'Tidak', 'count' => 1, 'is_valid' => false],
            ],
            'omitted_distinct_count' => 3,
        ]],
    ];

    expect($page->hasCleaningIssues())->toBeTrue();

    $page->applyOriginalDataForColumn(0);

    expect($page->hasCleaningIssues())->toBeFalse()
        ->and($page->data['cleaning_actions'][0][0])->toBe('keep')
        ->and($page->data['cleaning_actions'][0][1])->toBe('keep')
        ->and($page->data['new_questions'][0]['type'])->toBe('radio');
});

test('import page shows the redesigned layout without the terminal commands and google form standard panel', function () {
    Role::findOrCreate('super_admin', 'web');
    $admin = User::create([
        'name' => 'Admin Import',
        'email' => 'admin.import@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
        'approved_at' => now(),
    ]);
    $admin->assignRole('super_admin');
    $admin->givePermissionTo(Permission::findOrCreate('ViewAny:SurveySubmission', 'web'), Permission::findOrCreate('Create:SurveySubmission', 'web'));

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.survey-submissions.import'))
        ->assertSuccessful()
        ->assertSee('Import hasil kuesioner')
        ->assertSee('1. Pengaturan import')
        ->assertSee('2. Unggah file hasil kuesioner')
        ->assertSee('3. Form tujuan')
        ->assertSee(route('filament.admin.resources.survey-import-batches.index'), false)
        ->assertDontSee('Perintah terminal untuk import lama')
        ->assertDontSee('Standar Google Form & Database');
});
