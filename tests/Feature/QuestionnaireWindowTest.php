<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Database\Factories\UserFactory;
use Database\Seeders\NonLevelOneTemplateSeeder;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    Storage::fake('local');
    foreach (RespondentType::values() as $role) {
        Role::findOrCreate($role, 'web');
    }
    $this->travelTo('2026-12-19 12:00:00');
});

function windowSession(string $levelCode, array $overrides = []): AssessmentSession
{
    return AssessmentSession::query()->create([
        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', $levelCode)->value('id'),
        'name' => 'Ujian '.$levelCode,
        'delivery_mode' => 'tuk_mandiri',
        'status' => 'open',
        'starts_at' => '2026-12-19 08:00:00',
        'ends_at' => '2026-12-19 11:00:00',
        ...$overrides,
    ]);
}

function windowRespondent(string $role): User
{
    $user = UserFactory::new()->create(['account_status' => 'approved']);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

test('schedule times are read as western indonesian time', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-12-19T01:30:00Z'));

    expect(windowSession('level_1')->isCurrentlyOpen())->toBeTrue();
});

test('the questionnaire stays open for seven days after the exam', function (string $time, bool $isOpen): void {
    $session = windowSession('level_1');
    $this->travelTo($time);

    expect($session->isCurrentlyOpen())->toBe($isOpen)
        ->and(AssessmentSession::query()->openAndWithinSchedule()->exists())->toBe($isOpen);
})->with([
    'before the exam' => ['2026-12-19 07:59:59', false],
    'during the exam' => ['2026-12-19 08:00:00', true],
    'last moment' => ['2026-12-26 11:00:00', true],
    'after seven days' => ['2026-12-26 11:00:01', false],
]);

test('a deadline set by the admin replaces the automatic one', function (string $deadline, string $time, bool $isOpen): void {
    $session = windowSession('level_1', ['questionnaire_deadline_at' => $deadline]);
    $this->travelTo($time);

    expect($session->isCurrentlyOpen())->toBe($isOpen)
        ->and(AssessmentSession::query()->openAndWithinSchedule()->exists())->toBe($isOpen);
})->with([
    'extended' => ['2027-01-10 16:30:00', '2027-01-10 16:30:00', true],
    'extended but over' => ['2027-01-10 16:30:00', '2027-01-10 16:30:01', false],
    'shortened' => ['2026-12-20 16:30:00', '2026-12-20 16:30:01', false],
]);

test('the portal shows the questionnaire deadline instead of the end of the exam', function (): void {
    $pengawas = windowRespondent('pengawas');
    windowSession('level_1')->assignStaff('pengawas', [$pengawas->id]);

    $this->actingAs($pengawas)
        ->get(route('home', ['tab' => 'survei']))
        ->assertOk()
        ->assertSee('Ujian level_1')
        ->assertSee('26 Des 2026, 11.00');
});

test('asesor and tim layanan only see and fill in non level 1 questionnaires', function (string $role): void {
    $this->seed(NonLevelOneTemplateSeeder::class);
    $levelOne = windowSession('level_1');
    $nonLevelOne = windowSession(NonLevelOneClusterCatalog::LEVEL_CODE);
    $user = windowRespondent($role);
    $nonLevelOne->assignStaff($role, [$user->id]);

    $this->actingAs($user)->get(route('home', ['tab' => 'survei']))
        ->assertSee($nonLevelOne->name)
        ->assertDontSee($levelOne->name);
    $this->get(route('portal.program.open', $nonLevelOne))->assertOk()->assertSee('Asal Instansi');
    $this->get(route('portal.program.open', $levelOne))->assertSessionHasErrors('survey');

    $version = $nonLevelOne->resolveActiveFormVersion($role);
    $answers = $version->sections->flatMap->questions->where('is_active', true)->mapWithKeys(fn ($question): array => [
        $question->id => match (true) {
            $question->options->isNotEmpty() && $question->type === 'checkbox' => [$question->options->first()->value],
            $question->options->isNotEmpty() => $question->options->first()->value,
            $question->type === 'linear_scale' => 4,
            $question->type === 'date' => '2026-12-19',
            default => 'Isi',
        },
    ])->all();

    $this->post(route('portal.program.submit', $nonLevelOne), ['respondent_name' => $user->name, 'assessment_date' => '2026-12-19', 'has_issue' => '0', 'answers' => $answers])
        ->assertSessionHasNoErrors();

    expect(SurveySubmission::query()->sole()->respondent_type)->toBe($role);
})->with(['asesor', 'tim_layanan']);

test('a respondent type without a template gets an explanation', function (): void {
    $asesor = windowRespondent('asesor');
    $session = windowSession(NonLevelOneClusterCatalog::LEVEL_CODE);
    $session->assignStaff('asesor', [$asesor->id]);

    $this->actingAs($asesor)
        ->get(route('portal.program.open', $session))
        ->assertRedirect(route('home', ['tab' => 'survei']))
        ->assertSessionHasErrors(['survey' => 'Template kuesioner Asesor belum tersedia. Hubungi pengelola.']);

    $this->assertDatabaseCount('survey_forms', 0);
});
