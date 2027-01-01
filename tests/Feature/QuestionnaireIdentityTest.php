<?php

declare(strict_types=1);

use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Services\MetabaseUserSyncService;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentIdentity;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

const LKPP_PROFILE_URL = 'https://katalog-layanan.lkpp.go.id/profile';

beforeEach(function (): void {
    $this->travelTo('2026-12-19 12:00:00');
    $this->seed(QuestionnaireMasterSeeder::class);
    foreach (['peserta', 'pengawas'] as $role) {
        Role::findOrCreate($role, 'web');
    }
});

/**
 * @param  array<string, mixed>  $overrides
 */
function lkppParticipant(array $overrides = []): User
{
    $user = app(MetabaseUserSyncService::class)->sync([
        'id' => 1001, 'name' => 'Budi Contoh', 'birth_date' => '1990-05-17', 'handphone' => '081200000000',
        'email' => 'budi@example.test', 'gender' => 1, 'nip' => '', 'nik' => '0000000000000001', 'nrp' => null,
        'last_education' => 'S-1/Sarjana', 'exam_number' => '012345678', 'employment' => 'PNS', 'institution' => 'Instansi Contoh', ...$overrides,
    ])['user']->refresh();
    $user->forceFill(['account_status' => 'approved', 'terms_accepted_at' => now(), 'uses_temporary_password' => false])->save();

    return $user;
}

function identitySession(User $user): AssessmentSession
{
    $session = AssessmentSession::query()->create([
        'name' => 'Ujian Contoh', 'delivery_mode' => 'tuk_sewaktu_tersebar', 'status' => 'open',
        'starts_at' => '2026-12-19 08:00:00', 'ends_at' => '2026-12-19 11:00:00',
    ]);
    $session->sessionMembers()->create(['user_id' => $user->id, 'full_name' => $user->name, 'role' => 'peserta']);

    return $session;
}

/**
 * @param  array<string, mixed>  $identity
 * @return array<string, mixed>
 */
function identityPayload(AssessmentSession $session, array $identity, string $audience = 'peserta'): array
{
    $answers = $session->resolveActiveFormVersion($audience)->sections->flatMap->questions->where('is_active', true)->mapWithKeys(fn ($question): array => [
        $question->id => match (true) {
            $question->options->isNotEmpty() && $question->type === 'checkbox' => [$question->options->first()->value],
            $question->options->isNotEmpty() => $question->options->first()->value,
            $question->type === 'linear_scale' => 4,
            $question->type === 'date' => '2026-12-19',
            default => 'Isi',
        },
    ])->all();

    return ['has_issue' => '0', 'answers' => $answers, ...$identity];
}

it('locks the lkpp identity and points to the lkpp profile for corrections', function (): void {
    $user = lkppParticipant();
    $session = identitySession($user);

    $response = $this->actingAs($user)->get(route('portal.program.open', $session))->assertOk()->assertSee(LKPP_PROFILE_URL);

    foreach (['respondent_name' => 'Budi Contoh', 'identity_number' => '0000000000000001', 'institution' => 'Instansi Contoh', 'age_group' => '31 - 40 Tahun', 'occupation' => 'PNS', 'education' => 'D4 / S1'] as $name => $value) {
        $response->assertSee('<input class="input locked" id="'.$name.'" name="'.$name.'" value="'.$value.'" readonly tabindex="-1">', false);
    }
});

it('stores the lkpp identity whatever the request says', function (): void {
    $user = lkppParticipant();
    $session = identitySession($user);

    $this->actingAs($user)->get(route('portal.program.open', $session))->assertOk();
    $this->post(route('portal.program.submit', $session), identityPayload($session, [
        'respondent_name' => 'Orang Lain', 'identity_number' => '999', 'institution' => 'Instansi Lain',
        'age_group' => '> 50 Tahun', 'occupation' => 'PPPK', 'education' => 'S3',
    ]))->assertSessionHasNoErrors();

    expect(SurveySubmission::query()->sole()->only(['respondent_name', 'identity_number', 'institution', 'age_group', 'occupation', 'education']))->toBe([
        'respondent_name' => 'Budi Contoh', 'identity_number' => '0000000000000001', 'institution' => 'Instansi Contoh',
        'age_group' => '31 - 40 Tahun', 'occupation' => 'PNS', 'education' => 'D4 / S1',
    ]);
});

it('leaves what lkpp does not know to the participant', function (): void {
    $user = lkppParticipant(['institution' => null, 'employment' => 'Honorer/Kontrak', 'last_education' => 'Profesi']);
    $session = identitySession($user);

    $this->actingAs($user)->get(route('portal.program.open', $session))
        ->assertSee(['<select class="select" id="occupation"', '<select class="select" id="education"', '<input class="input" id="institution"'], false);
    $this->post(route('portal.program.submit', $session), identityPayload($session, ['institution' => 'Diisi Sendiri', 'occupation' => 'PPPK']))
        ->assertSessionHasNoErrors();

    expect(SurveySubmission::query()->sole())
        ->respondent_name->toBe('Budi Contoh')
        ->institution->toBe('Diisi Sendiri')
        ->occupation->toBe('PPPK')
        ->education->toBeNull();
});

it('does not lock accounts that are not from lkpp', function (): void {
    expect(RespondentIdentity::lockedFor(UserFactory::new()->create(['institution' => 'LKPP']), 'peserta'))->toBe([])
        ->and(RespondentIdentity::lockedFor(null, 'peserta'))->toBe([]);
});

it('translates ppsdm wording into the questionnaire choices', function (string $employment, ?string $occupation, string $lastEducation, ?string $education): void {
    $locked = RespondentIdentity::lockedFor(lkppParticipant(['employment' => $employment, 'last_education' => $lastEducation]), 'peserta');

    expect($locked['occupation'] ?? null)->toBe($occupation)
        ->and($locked['education'] ?? null)->toBe($education);
})->with([
    ['TNI AD', 'TNI / Polri', 'SLTA Kejuruan', 'SMA / Sederajat'],
    ['Polri', 'TNI / Polri', 'Diploma III/Sarjana Muda', 'D1 / D2 / D3'],
    ['BUMD', 'Pegawai BUMN / BUMD', 'Diploma IV', 'D4 / S1'],
    ['Swasta', 'Swasta / Lainnya', 'S-2', 'S2'],
    ['Honorer/Kontrak', null, 'S-3/Doktor', 'S3'],
    ['', null, 'Profesi', null],
]);

it('keeps the ppsdm attendance when the proctor sends other numbers', function (): void {
    $session = AssessmentSession::query()->create([
        'name' => 'Ujian Contoh', 'delivery_mode' => 'tuk_sewaktu_tersebar', 'status' => 'open',
        'starts_at' => '2026-12-19 08:00:00', 'ends_at' => '2026-12-19 11:00:00', 'present_participants' => 11, 'is_attendance_matched' => false,
    ]);
    $provider = ApiProvider::query()->firstOrCreate(['code' => MetabaseClient::PROVIDER_CODE], ['name' => 'Metabase']);
    ApiAssessmentSessionMapping::query()->create(['provider_id' => $provider->id, 'assessment_session_id' => $session->id, 'external_id' => '18633229']);
    $session->report()->create(['external_id' => '1', 'attended' => 11]);
    $proctor = UserFactory::new()->create(['account_status' => 'approved']);
    $proctor->forceFill(['terms_accepted_at' => now()])->save();
    $proctor->assignRole('pengawas');
    $session->sessionMembers()->create(['user_id' => $proctor->id, 'full_name' => $proctor->name, 'role' => 'pengawas']);

    $this->actingAs($proctor)->get(route('portal.program.open', $session))->assertOk()->assertSee('jumlah hadir mengikuti BAP di PPSDM');
    $this->post(route('portal.program.submit', $session), identityPayload($session, [
        'respondent_name' => $proctor->name, 'present_participants' => 99, 'is_attendance_matched' => '1', 'attendance_notes' => 'Satu peserta sakit',
    ], 'pengawas'))->assertSessionHasNoErrors();

    expect(SurveySubmission::query()->count())->toBe(1)
        ->and($session->refresh())
        ->present_participants->toBe(11)
        ->is_attendance_matched->toBeFalse()
        ->attendance_notes->toBe('Satu peserta sakit')
        ->attendance_recorded_by->toBeNull();
});

it('opens on the question with the exam info and question list tucked in a closed drawer', function (): void {
    $user = lkppParticipant();
    $session = identitySession($user);

    $this->actingAs($user)->get(route('portal.program.open', $session))
        ->assertOk()
        ->assertSee('<div class="drawer-backdrop" id="drawerBackdrop" inert>', false)
        ->assertSee('id="btnToggleDrawer"', false)
        ->assertDontSee('class="rail"', false);

});

it('shows the section guide on every question of the section', function (): void {
    $user = lkppParticipant();

    $html = $this->actingAs($user)->get(route('portal.program.open', identitySession($user)))->assertOk()->getContent();

    expect(substr_count($html, '<details class="section-guide" open>'))
        ->toBeGreaterThan(1)
        ->toBe(substr_count($html, '<details class="section-guide"'));
});
