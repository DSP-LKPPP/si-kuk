<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AssessmentSessions\Pages\CreateAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\QuestionnaireLevels\QuestionnaireLevelResource;
use App\Filament\Resources\QuestionnaireTypes\QuestionnaireTypeResource;
use App\Filament\Resources\SurveySubmissions\Pages\ImportSurveyResults;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\User;
use App\Services\SurveyResultImportService;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    foreach (['peserta', 'pengawas', 'pelaksana', 'asesor'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
    Gate::before(fn (): bool => true);
});

function schemeAdmin(): User
{
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    return $admin;
}

test('a manual schedule only needs its exam scheme', function (string $scheme, string $levelCode, int $audienceCount): void {
    Livewire::actingAs(schemeAdmin())->test(CreateAssessmentSession::class)
        ->assertFormFieldDoesNotExist('questionnaire_type_id')
        ->assertFormFieldDoesNotExist('questionnaire_level_id')
        ->fillForm(['name' => 'Ujian Manual', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open', 'exam_scheme' => $scheme])
        ->call('create')
        ->assertHasNoFormErrors();

    $session = AssessmentSession::query()->sole();

    expect($session->questionnaireLevel->code)->toBe($levelCode)
        ->and($session->questionnaireType)->not->toBeNull()
        ->and($session->forms()->count())->toBe($audienceCount);
})->with([
    'level 1' => ['TU01', 'level_1', 3],
    'ppk' => ['SK10', 'non_level_1', 5],
]);

test('a manual schedule cannot be created without an exam scheme', function (): void {
    Livewire::actingAs(schemeAdmin())->test(CreateAssessmentSession::class)
        ->fillForm(['name' => 'Ujian Manual', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open'])
        ->call('create')
        ->assertHasFormErrors(['exam_scheme' => 'required']);
});

test('changing the scheme changes the questionnaire', function (): void {
    $session = AssessmentSession::query()->create(['name' => 'Ujian', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open', 'exam_scheme' => 'TU01']);

    Livewire::actingAs(schemeAdmin())->test(EditAssessmentSession::class, ['record' => $session->id])
        ->fillForm(['exam_scheme' => 'SK12'])
        ->assertFormFieldVisible('asesor_ids')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($session->refresh()->questionnaireLevel->code)->toBe('non_level_1')
        ->and($session->examSchemeLabel())->toBe('PPK Tipe C');
});

test('imported sessions follow the chosen scheme', function (string $scheme, ?string $storedScheme, string $levelId, string $label): void {
    $levels = QuestionnaireLevel::query()->pluck('id', 'code');
    $session = SurveyResultImportService::createAssessmentSessionForImport([
        'name' => 'Ujian Import', 'delivery_mode' => 'online', 'exam_scheme' => $scheme, 'questionnaire_level_id' => $levels[$levelId],
    ]);

    expect($session->refresh()->exam_scheme)->toBe($storedScheme)
        ->and($session->questionnaireLevel->code)->toBe($levelId)
        ->and($session->examSchemeLabel())->toBe($label);
})->with([
    'one scheme' => ['SK09', 'SK09', 'non_level_1', 'Okupasi Pokja'],
    'mixed schemes' => ['non_level_1', null, 'non_level_1', 'Non Level 1'],
]);

test('the import form offers one scheme choice that fits the respondent', function (): void {
    Livewire::actingAs(schemeAdmin())->test(ImportSurveyResults::class)
        ->assertFormSet(['exam_scheme' => 'TU01'])
        ->assertFormFieldDoesNotExist('questionnaire_level_id')
        ->fillForm(['audience' => 'asesor'])
        ->assertFormSet(['exam_scheme' => 'non_level_1']);
});

test('type and level are no longer in the menu', function (): void {
    expect(QuestionnaireTypeResource::shouldRegisterNavigation())->toBeFalse()
        ->and(QuestionnaireLevelResource::shouldRegisterNavigation())->toBeFalse();
});

test('the dashboard calendar filters by exam scheme only', function (): void {
    AssessmentSession::query()->create(['name' => 'Ujian Kalender', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open', 'exam_scheme' => 'SK11', 'starts_at' => now()]);

    Livewire::actingAs(schemeAdmin())->test(Dashboard::class)
        ->assertOk()
        ->assertSee(['Semua Skema Ujian', 'Ujian Kalender', 'Pejabat Pengadaan'])
        ->assertDontSee(['Semua Jenis Kuesioner', 'Semua Level Kuesioner']);
});
