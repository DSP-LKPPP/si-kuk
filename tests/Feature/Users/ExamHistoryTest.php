<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\ExamHistoryRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\SurveyFormBuilder;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $viewer = UserFactory::new()->create(['account_status' => 'approved']);
    $viewer->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($viewer);
    $this->person = UserFactory::new()->create(['identity_number' => '198501012010011007']);
});

function historySession(string $name, string $date = '2026-12-19'): AssessmentSession
{
    return AssessmentSession::query()->create([
        'name' => $name, 'delivery_mode' => 'tuk_mandiri', 'location' => 'Aula Utama', 'status' => 'open',
        'starts_at' => $date.' 08:00:00', 'ends_at' => $date.' 11:00:00',
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function historySubmission(?AssessmentSession $session, array $attributes): SurveySubmission
{
    $form = SurveyForm::query()->create(['code' => fake()->unique()->uuid(), 'name' => 'Kuesioner Peserta', 'audience' => 'peserta', 'is_active' => true]);
    SurveyFormBuilder::saveSections($form, [['title' => 'Umum', 'questions' => [['label' => 'Bagaimana ujiannya?', 'type' => 'text', 'is_required' => true]]]]);
    $version = SurveyFormBuilder::publishVersion($form, 'Tayang');
    $submission = SurveySubmission::query()->create([
        'survey_form_version_id' => $form->versions()->sole()->id, 'assessment_session_id' => $session?->id, 'respondent_type' => 'peserta',
        'respondent_name' => 'Pengisi', 'status' => 'submitted', 'submitted_at' => '2026-12-19 12:15:00', ...$attributes,
    ]);
    $submission->answers()->create([
        'survey_question_id' => $form->versions()->sole()->sections()->first()->questions()->first()->id, 'value_text' => 'Lancar sekali',
    ]);

    return $submission;
}

function historyTable(User $person): Testable
{
    return Livewire::test(ExamHistoryRelationManager::class, ['ownerRecord' => $person, 'pageClass' => ViewUser::class])->loadTable();
}

it('lists every exam with its result and whether the questionnaire was filled', function (): void {
    Gate::before(fn (): bool => true);
    $done = historySession('Ujian Pertama');
    $done->sessionMembers()->create(['user_id' => $this->person->id, 'full_name' => 'X', 'role' => 'peserta', 'exam_score' => 82.5, 'exam_result' => 'LULUS']);
    historySubmission($done, ['user_id' => $this->person->id]);
    historySession('Ujian Kedua', '2026-12-28')->sessionMembers()->create(['user_id' => $this->person->id, 'full_name' => 'X', 'role' => 'pengawas']);
    historySession('Ujian Orang Lain');

    historyTable($this->person)
        ->assertSeeInOrder(['Ujian Kedua', 'Pengawas', 'Belum mengisi', 'Ujian Pertama', 'Peserta', 'Lulus', 'Skor 82,5', 'Sudah mengisi'])
        ->assertSeeHtml(AssessmentSessionResource::getUrl('view', ['record' => $done]))
        ->assertDontSee('Ujian Orang Lain')
        ->filterTable('questionnaire_status', 'submitted')
        ->assertSee('Ujian Pertama')->assertDontSee('Ujian Kedua');
    $this->get(UserResource::getUrl('view', ['record' => $this->person]))->assertSuccessful()->assertSee('Riwayat ujian')->assertSee('Data diri');
});

it('opens the answers and the exam details', function (): void {
    Gate::before(fn (): bool => true);
    $session = historySession('Ujian Pertama');
    $member = $session->sessionMembers()->create(['user_id' => $this->person->id, 'full_name' => 'X', 'role' => 'peserta', 'exam_number' => 'UJ-77']);
    historySubmission($session, ['user_id' => $this->person->id]);
    $key = 'member-'.$member->id;

    historyTable($this->person)
        ->mountAction(TestAction::make('view_answers')->table($key))
        ->assertMountedActionModalSee(['Bagaimana ujiannya?', 'Lancar sekali']);
    historyTable($this->person)
        ->mountAction(TestAction::make('view_exam')->table($key))
        ->assertMountedActionModalSee(['Aula Utama', 'UJ-77', 'Sudah mengisi']);
});

it('offers no answers when the questionnaire is not filled', function (): void {
    Gate::before(fn (): bool => true);
    $member = historySession('Ujian')->sessionMembers()->create(['user_id' => $this->person->id, 'full_name' => 'X', 'role' => 'peserta']);

    historyTable($this->person)->assertActionHidden(TestAction::make('view_answers')->table('member-'.$member->id));
});

it('includes questionnaires that were filled without being on the list', function (array $owner, bool $isShown): void {
    Gate::before(fn (): bool => true);
    historySubmission(historySession('Ujian Import'), $owner);

    $isShown ? historyTable($this->person)->assertSee('Ujian Import') : historyTable($this->person)->assertDontSee('Ujian Import');
})->with([
    'same identity number' => [['identity_number' => '198501012010011007'], true],
    'someone without identity' => [['identity_number' => null], false],
    'someone else' => [['identity_number' => '197001011990011001'], false],
]);

it('hides answers from viewers without access to questionnaires', function (): void {
    Gate::before(fn (User $viewer, string $ability, array $arguments): bool => ! ($arguments[0] ?? null) instanceof SurveySubmission);
    $session = historySession('Ujian');
    $member = $session->sessionMembers()->create(['user_id' => $this->person->id, 'full_name' => 'X', 'role' => 'peserta']);
    historySubmission($session, ['user_id' => $this->person->id]);

    historyTable($this->person)->assertSee('Sudah mengisi')->assertActionHidden(TestAction::make('view_answers')->table('member-'.$member->id));
});

it('hides the exam history from viewers without access to exams', function (): void {
    Gate::before(fn (User $viewer, string $ability, array $arguments): bool => ($arguments[0] ?? null) !== AssessmentSession::class);

    expect(ExamHistoryRelationManager::canViewForRecord($this->person, ViewUser::class))->toBeFalse();
});
