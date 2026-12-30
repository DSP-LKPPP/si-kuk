<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    foreach (['peserta', 'pengawas'] as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function examUser(string $role = 'peserta'): User
{
    $user = UserFactory::new()->create(['account_status' => 'approved']);
    $user->forceFill(['terms_accepted_at' => now()])->save();
    $user->assignRole($role);

    return $user;
}

/**
 * @param  array<string, mixed>  $session
 * @param  array<string, mixed>  $member
 */
function examMember(User $user, array $session = [], array $member = []): AssessmentSessionMember
{
    return AssessmentSession::query()->create([
        'name' => 'Ujian Contoh', 'delivery_mode' => 'tuk_sewaktu_tersebar', 'status' => 'open',
        'starts_at' => '2026-12-19 08:00:00', 'ends_at' => '2026-12-19 11:00:00', ...$session,
    ])->sessionMembers()->create([
        'user_id' => $user->id, 'full_name' => $user->name, 'role' => 'peserta', 'exam_number' => 'NU-1126',
        'exam_score' => 82.5, 'exam_result' => 'LULUS', 'is_exam_result_published' => true, 'certificate_number' => 'SERT-778', ...$member,
    ]);
}

function submitExamQuestionnaire(AssessmentSessionMember $member): void
{
    $form = SurveyForm::query()->create(['code' => 'F-UJIAN', 'name' => 'Form', 'audience' => 'peserta', 'is_active' => true]);
    SurveySubmission::query()->create([
        'survey_form_version_id' => $form->versions()->create(['version' => 1, 'status' => 'published'])->id,
        'assessment_session_id' => $member->assessment_session_id, 'user_id' => $member->user_id,
        'respondent_type' => 'peserta', 'status' => 'submitted', 'submitted_at' => now(),
    ]);
}

it('keeps the result out of the page until the questionnaire is sent', function (): void {
    $user = examUser();
    $member = examMember($user);

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))
        ->assertOk()
        ->assertSee(['Ujian Contoh', 'NU-1126', 'Isi kuesioner untuk melihat skor dan hasil Anda.'])
        ->assertDontSee('82,5')
        ->assertDontSee('SERT-778');
    $this->get(route('home'))->assertSee('Hasil ujian Anda sudah keluar')->assertDontSee('82,5');

    submitExamQuestionnaire($member);

    $this->get(route('home', ['tab' => 'ujian']))->assertSee(['82,5', 'Lulus', 'SERT-778', 'Sudah diisi']);
});

it('opens the result once the admin has closed the questionnaire', function (array $session): void {
    $user = examUser();
    examMember($user, $session);

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))->assertSee(['82,5', 'Tidak diisi, sudah ditutup']);
})->with([
    'deadline passed' => [['questionnaire_deadline_at' => '2026-12-20 08:00:00']],
    'closed by the admin' => [['status' => 'closed']],
]);

it('keeps the result locked after the automatic deadline and lets the participant fill in late', function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    $user = examUser();
    $member = examMember($user, ['starts_at' => '2026-12-01 08:00:00', 'ends_at' => '2026-12-01 11:00:00']);
    $session = $member->assessmentSession;

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))
        ->assertSee(['Isi kuesioner untuk melihat skor dan hasil Anda.', 'masih bisa diisi susulan'])
        ->assertDontSee('82,5')
        ->assertDontSee('SERT-778');
    $this->get(route('home'))->assertSee(['Hasil ujian terkunci', route('portal.program.open', ['assessmentSession' => $session, 'role' => 'peserta'])]);
    $this->get(route('home', ['tab' => 'survei']))->assertSee('Kuesioner susulan menunggu Anda');
    $this->get(route('portal.program.open', $session))->assertOk()->assertSee('Pengisian susulan');

    $answers = $session->resolveActiveFormVersion('peserta')->sections->flatMap->questions->where('is_active', true)->mapWithKeys(fn ($question): array => [
        $question->id => match (true) {
            $question->options->isNotEmpty() && $question->type === 'checkbox' => [$question->options->first()->value],
            $question->options->isNotEmpty() => $question->options->first()->value,
            $question->type === 'linear_scale' => 4,
            $question->type === 'date' => '2026-12-01',
            default => 'Isi',
        },
    ])->all();
    $this->post(route('portal.program.submit', $session), ['respondent_name' => $user->name, 'institution' => 'LKPP', 'assessment_date' => '2026-12-01', 'has_issue' => '0', 'answers' => $answers])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home', ['tab' => 'ujian']));

    $this->get(route('home', ['tab' => 'ujian']))->assertSee(['82,5', 'SERT-778', 'Sudah diisi']);
});

it('only lets participants fill in after the automatic deadline', function (?string $deadline, string $audience, bool $isOpen): void {
    $session = examMember(examUser(), [
        'starts_at' => '2026-12-01 08:00:00', 'ends_at' => '2026-12-01 11:00:00', 'questionnaire_deadline_at' => $deadline,
    ])->assessmentSession;

    expect($session->isOpenFor($audience))->toBe($isOpen);
})->with([
    'participant' => [null, 'peserta', true],
    'proctor' => [null, 'pengawas', false],
    'participant after the admin deadline' => ['2026-12-10 11:00:00', 'peserta', false],
]);

it('never shows a result that ppsdm has not published', function (?bool $isPublished): void {
    $user = examUser();
    submitExamQuestionnaire(examMember($user, member: ['is_exam_result_published' => $isPublished]));

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))
        ->assertSee('Hasil ujian belum diumumkan.')
        ->assertDontSee(['82,5', 'SERT-778']);
})->with(['unpublished' => false, 'unknown' => null]);

it('shows a pass without a score', function (): void {
    $user = examUser();
    submitExamQuestionnaire(examMember($user, member: ['exam_score' => null]));

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))->assertSee(['Tanpa skor', 'Lulus']);
});

it('shows where the exam took place', function (array $session, ?string $reportedCity, string $expected): void {
    $user = examUser();
    $member = examMember($user, $session);
    $member->assessmentSession->report()->create(['location' => $reportedCity, 'source_count' => 1]);

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))->assertSeeInOrder(['Tempat', $expected, 'Jenis TUK', 'TUK Sewaktu Tersebar']);
})->with([
    'filled in by the admin' => [['location' => 'LKPP', 'location_detail' => 'Ruang Cakrawala'], 'KAB. BANYUMAS', 'Ruang Cakrawala'],
    'from the schedule' => [['location' => 'LKPP'], 'KAB. BANYUMAS', 'LKPP'],
    'from the report' => [[], 'KAB. BANYUMAS', 'KAB. BANYUMAS'],
    'unknown' => [[], null, 'Belum tercatat'],
]);

it('only lists the exams of the participant', function (): void {
    $user = examUser();
    examMember(examUser(), ['name' => 'Ujian Orang Lain']);

    $this->actingAs($user)->get(route('home', ['tab' => 'ujian']))->assertSee('Belum ada data ujian')->assertDontSee('Ujian Orang Lain');
    $this->actingAs(examUser('pengawas'))->get(route('home', ['tab' => 'ujian']))->assertOk()->assertDontSee('Informasi ujian');
});
