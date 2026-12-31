<?php

declare(strict_types=1);

use App\Enums\Assessment\ExamSyncStatus;
use App\Filament\Pages\Monitoring\MetabaseSchedulePage;
use App\Filament\Resources\ExamSyncRequests\Pages\ManageExamSyncRequests;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use App\Models\AssessmentSession;
use App\Models\ExamSyncRequest;
use App\Models\SurveyForm;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\ExamSyncRequestService;
use App\Services\SurveyReportAnalytics;
use Database\Factories\UserFactory;
use Database\Seeders\NonLevelOneTemplateSeeder;
use Database\Seeders\QuestionnaireMasterSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'integrations.metabase.base_url' => 'https://metabase.test',
        'integrations.metabase.api_key' => 'mb_secret',
        'integrations.metabase.schedule_card_id' => 21,
        'integrations.metabase.schedule_participants_card_id' => 22,
        'integrations.metabase.proctors_card_id' => null,
        'integrations.metabase.supervisor_card_id' => null,
    ]);
    $this->travelTo('2026-12-19 12:00:00');
    $this->seed(QuestionnaireMasterSeeder::class);
    $this->user = UserFactory::new()->create(['name' => 'Budi Contoh', 'email' => 'budi@example.test', 'account_status' => 'approved']);
    $this->user->forceFill(['terms_accepted_at' => now()])->save();
    $this->user->assignRole(Role::findOrCreate('peserta', 'web'));
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function outageSchedule(array $overrides = []): array
{
    return [
        'id_jadwal' => 501, 'id_kegiatan' => 9001, 'nama_sesi' => 'Pagi', 'penyelenggara' => 'Lembaga Contoh',
        'mulai' => '2026-12-19 08:00:00', 'selesai' => '2026-12-19 11:00:00', 'status' => 'APPROVED', 'jenis_tuk' => 'tuk_mandiri',
        'kode_skema' => 'TU01', 'nama_tuk' => 'Lab Contoh', 'alamat_tuk' => 'Jl. Contoh 1', 'peserta_terdaftar' => 1, 'jumlah_sesi' => 1,
        'pengawas_penugasan' => null, 'pengawas_bap' => null, 'bap_id' => null, 'hadir_per_kegiatan' => null, ...$overrides,
    ];
}

/**
 * @param  list<array<string, mixed>>  $schedules
 * @param  array<string, mixed>  $person
 */
function metabaseIsUp(array $schedules, array $person = []): void
{
    $respond = fn (array $rows) => Http::response(['status' => 'completed', 'data' => [
        'cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($rows[0] ?? [])),
        'rows' => array_map(array_values(...), $rows),
    ]], 202);
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake([
        'metabase.test/api/card/21/query' => function (Request $request) use ($schedules, $respond) {
            [$from, $until] = array_column($request['parameters'], 'value');

            return $respond(array_values(array_filter($schedules, fn (array $row): bool => substr($row['mulai'], 0, 10) >= $from && substr($row['mulai'], 0, 10) <= $until)));
        },
        'metabase.test/api/card/22/query' => fn (Request $request) => $respond([[
            'id_jadwal' => $request['parameters'][0]['value'][0], 'id_pengguna' => 9, 'nama' => 'Budi Contoh',
            'email' => 'budi@example.test', 'nip' => null, 'nik' => '3201010101010001', 'instansi' => 'Dinas Contoh', ...$person,
        ]]),
    ]);
}

function metabaseIsDown(): void
{
    Http::swap(new Factory);
    Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function examClaim(array $overrides = []): array
{
    return [
        'respondent_type' => 'peserta', 'exam_scheme' => 'TU01', 'delivery_mode' => 'tuk_mandiri', 'exam_date' => '2026-12-19',
        'organizer_name' => 'Lembaga Contoh', 'identity_number' => '3201010101010001', ...$overrides,
    ];
}

/**
 * Mengajukan ujian dan mengisi kuesionernya lewat portal.
 *
 * @param  array<string, mixed>  $overrides
 */
function fillOwnQuestionnaire(User $user, array $overrides = []): ExamSyncRequest
{
    test()->actingAs($user)->post(route('portal.exam-sync.store'), examClaim($overrides))->assertSessionHasNoErrors();
    $claim = $user->examSyncRequests()->latest('id')->firstOrFail();
    test()->get(route('portal.exam-sync.open', $claim))->assertOk()->assertSee($claim->organizer_name);
    $answers = SurveyQuestion::query()->with('options')->get()->mapWithKeys(fn (SurveyQuestion $question): array => [
        $question->id => (string) ($question->options->first()?->id ?? 4),
    ])->all();
    test()->post(route('portal.exam-sync.submit', $claim), [
        'respondent_name' => 'Budi Contoh', 'identity_number' => '3201010101010001', 'institution' => 'Dinas Contoh', 'has_issue' => '0', 'answers' => $answers,
    ])->assertSessionHasNoErrors()->assertRedirect(route('home', ['tab' => 'mandiri']));

    return $claim->refresh();
}

test('upcoming schedules are stored automatically days before the exam and only refreshed when outdated', function (): void {
    metabaseIsUp([outageSchedule(['mulai' => '2026-12-30 08:00:00', 'selesai' => '2026-12-30 11:00:00'])]);

    $this->artisan('metabase:sync-schedules')->assertSuccessful();
    Http::assertSentCount(2);
    expect(AssessmentSession::query()->sole()->participantMembers()->sole()->user_id)->toBe($this->user->id);

    $this->artisan('metabase:sync-schedules')->assertSuccessful();
    Http::assertSentCount(3);

    $this->travel(1)->day();
    $this->artisan('metabase:sync-schedules')->assertSuccessful();
    Http::assertSentCount(5);
});

test('a failed pull is picked up by the next run', function (): void {
    metabaseIsDown();
    $this->artisan('metabase:sync-schedules')->assertFailed();
    expect(AssessmentSession::query()->count())->toBe(0);

    metabaseIsUp([outageSchedule()]);
    $this->artisan('metabase:sync-schedules')->assertSuccessful();
    expect(AssessmentSession::query()->count())->toBe(1);
});

test('answers given during an outage stay out of the reports until the exam arrives', function (): void {
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);

    expect($claim->status)->toBe(ExamSyncStatus::Pending)
        ->and($claim->submission->only(['status', 'assessment_session_id', 'execution_label']))->toBe(['status' => 'awaiting_exam', 'assessment_session_id' => null, 'execution_label' => 'Lembaga Contoh'])
        ->and($claim->submission->answers()->count())->toBeGreaterThan(0)
        ->and($this->user->fresh()->identity_number)->toBeNull();

    $this->artisan('metabase:sync-schedules')->assertFailed();
    expect($claim->refresh()->last_result)->toBe('unreachable');
    $this->get(route('home', ['tab' => 'mandiri']))->assertOk()->assertSee('Untuk saat ini data ujian belum bisa diambil');

    metabaseIsUp([outageSchedule()]);
    $this->artisan('metabase:sync-schedules')->assertSuccessful();

    $session = AssessmentSession::query()->sole();
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Completed)
        ->and($claim->assessment_session_id)->toBe($session->id)
        ->and($claim->submission->fresh()->only(['status', 'assessment_session_id', 'user_id']))->toBe(['status' => 'submitted', 'assessment_session_id' => $session->id, 'user_id' => $this->user->id])
        ->and($session->participantMembers()->count())->toBe(1)
        ->and($this->user->fresh()->isManagedByMetabase())->toBeTrue();
});

test('unmatched answers are not counted by any report', function (): void {
    metabaseIsDown();
    fillOwnQuestionnaire($this->user, ['exam_scheme' => 'TU01']);

    $counted = SurveySubmission::query()->whereIn('status', ['submitted', 'completed'])->tap(fn ($query) => SurveyReportAnalytics::scopeToLevelCode($query, 'level_1'))->count();
    expect($counted)->toBe(0);
});

test('respondents can retry the sync themselves once a day', function (): void {
    $claim = ExamSyncRequest::factory()->for($this->user)->create(examClaim());
    $this->actingAs($this->user);

    metabaseIsUp([]);
    $this->post(route('portal.exam-sync.sync', $claim))->assertSessionHasErrors('survey');
    expect($claim->refresh()->last_result)->toBe('not_found');

    metabaseIsUp([outageSchedule()]);
    $this->post(route('portal.exam-sync.sync', $claim))->assertSessionHasErrors('survey');
    Http::assertNothingSent();

    $this->travel(25)->hours();
    $this->post(route('portal.exam-sync.sync', $claim))->assertSessionHasNoErrors();
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Completed);
});

test('while metabase is known to be down visitors do not wait for it again', function (): void {
    metabaseIsDown();
    $this->artisan('metabase:sync-schedules')->assertFailed();
    ApiRequestLog::query()->create([
        'provider_id' => ApiProvider::query()->where('code', 'metabase')->value('id'),
        'http_method' => 'POST', 'endpoint' => '/', 'duration_ms' => 1, 'outcome' => 'failed', 'requested_at' => now(),
    ]);
    $claim = ExamSyncRequest::factory()->for($this->user)->create(examClaim());
    metabaseIsUp([outageSchedule()]);

    $this->actingAs($this->user)->post(route('portal.exam-sync.sync', $claim))->assertSessionHasErrors('survey');
    Http::assertNothingSent();
    expect($claim->refresh()->last_result)->toBe('unreachable');
});

test('a matching nik with another email waits for an admin and goes to the ppsdm account', function (): void {
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);
    metabaseIsUp([outageSchedule()], ['email' => 'resmi@example.test']);
    $this->artisan('metabase:sync-schedules');

    expect($claim->refresh()->status)->toBe(ExamSyncStatus::NeedsReview)
        ->and($claim->submission->fresh()->status)->toBe('awaiting_exam');

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (User $user): ?bool => $user->hasRole('super_admin') ? true : null);
    $session = AssessmentSession::query()->sole();
    Livewire::actingAs($admin)->test(ManageExamSyncRequests::class)
        ->assertCanSeeTableRecords([$claim])
        ->callAction(TestAction::make('link')->table($claim), ['assessment_session_id' => $session->id])
        ->assertHasNoFormErrors();

    $official = User::query()->where('email', 'resmi@example.test')->sole();
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Completed)
        ->and($claim->note)->toContain('re***@example.test')
        ->and($claim->handled_by)->toBe($admin->id)
        ->and($claim->submission->fresh()->only(['status', 'user_id']))->toBe(['status' => 'submitted', 'user_id' => $official->id])
        ->and($session->participantMembers()->count())->toBe(1);
});

test('an unverified email is never matched automatically', function (): void {
    metabaseIsUp([outageSchedule()], ['email' => 'lain@example.test', 'nik' => null]);
    $this->artisan('metabase:sync-schedules');
    AssessmentSession::query()->sole()->participantMembers()->update(['user_id' => null, 'email' => 'budi@example.test']);
    $this->user->forceFill(['email_verified_at' => null])->save();
    $claim = ExamSyncRequest::factory()->for($this->user)->create(examClaim());

    $this->actingAs($this->user)->get(route('home'))->assertOk();
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Pending);
});

test('answers for another level cannot be linked and can be rejected', function (): void {
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);
    metabaseIsUp([outageSchedule(['kode_skema' => 'SK12'])]);
    $this->artisan('metabase:sync-schedules');
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::NeedsReview);

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (User $user): ?bool => $user->hasRole('super_admin') ? true : null);
    Livewire::actingAs($admin)->test(ManageExamSyncRequests::class)
        ->callAction(TestAction::make('link')->table($claim), ['assessment_session_id' => AssessmentSession::query()->sole()->id])
        ->assertNotified('Belum bisa dihubungkan');
    Livewire::actingAs($admin)->test(ManageExamSyncRequests::class)
        ->callAction(TestAction::make('answers')->table($claim))
        ->callAction(TestAction::make('reject')->table($claim), ['reason' => 'Skemanya keliru, silakan isi ulang.']);

    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Rejected)
        ->and($claim->submission->fresh()->status)->toBe('voided');
});

test('someone who is already listed goes straight to the real questionnaire', function (): void {
    metabaseIsUp([outageSchedule()]);
    $this->artisan('metabase:sync-schedules');

    $this->actingAs($this->user)->post(route('portal.exam-sync.store'), examClaim())
        ->assertRedirect(route('portal.program.open', ['assessmentSession' => AssessmentSession::query()->sole(), 'role' => 'peserta']));
    expect(ExamSyncRequest::query()->count())->toBe(0);
});

test('proctors get their role only after the exam confirms it', function (): void {
    metabaseIsDown();
    $claim = ExamSyncRequest::factory()->for($this->user)->create(examClaim(['respondent_type' => 'pengawas']));
    expect($this->user->fresh()->hasRole('pengawas'))->toBeFalse();
    $this->actingAs($this->user)->get(route('portal.exam-sync.open', $claim))->assertOk();

    metabaseIsUp([outageSchedule(['pengawas_penugasan' => '80|budi@example.test|Budi Contoh'])], ['email' => 'peserta@example.test']);
    $this->artisan('metabase:sync-schedules');
    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Completed)
        ->and($this->user->fresh()->hasRole('pengawas'))->toBeTrue();
});

test('claims are validated and private to their owner', function (array $overrides, string $field): void {
    $this->actingAs($this->user)->post(route('portal.exam-sync.store'), examClaim($overrides))->assertSessionHasErrorsIn('examSync', $field);
})->with([
    'future exam' => [['exam_date' => '2026-12-20'], 'exam_date'],
    'too old' => [['exam_date' => '2026-11-01'], 'exam_date'],
    'role outside ppsdm' => [['respondent_type' => 'tim_layanan'], 'respondent_type'],
    'identity' => [['identity_number' => 'abc'], 'identity_number'],
]);

test('other people cannot open or sync a claim', function (): void {
    $claim = ExamSyncRequest::factory()->create();

    $this->actingAs($this->user)->get(route('portal.exam-sync.open', $claim))->assertNotFound();
    $this->post(route('portal.exam-sync.sync', $claim))->assertNotFound();
});

test('schedules are only pulled automatically when that is switched on', function (bool $isOn): void {
    config(['integrations.metabase.auto_sync' => $isOn]);
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'metabase:sync-schedules'));

    expect($event->filtersPass(app()))->toBe($isOn);
})->with(['off' => [false], 'on' => [true]]);

test('an admin pulling the schedule connects everyone who was waiting', function (): void {
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);
    $this->get(route('home', ['tab' => 'mandiri']))->assertSee('sudah masuk ke pengelola')->assertDontSee('otomatis setiap jam');

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    metabaseIsUp([outageSchedule()]);
    Livewire::actingAs($admin)->test(MetabaseSchedulePage::class)
        ->call('fetchPreset', 'this_month')
        ->callAction('saveAllReady')
        ->call('saveNext');

    expect($claim->refresh()->status)->toBe(ExamSyncStatus::Completed)
        ->and($claim->submission->fresh()->status)->toBe('submitted');
});

test('one admin sync also connects other people from the same exam date', function (): void {
    $claims = ExamSyncRequest::factory()->for($this->user)->count(2)->sequence(['organizer_name' => 'Lembaga Contoh'], ['organizer_name' => 'Lembaga'])->create(examClaim());
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (User $user): ?bool => $user->hasRole('super_admin') ? true : null);
    metabaseIsUp([outageSchedule()]);

    Livewire::actingAs($admin)->test(ManageExamSyncRequests::class)->callAction(TestAction::make('sync')->table($claims[0]))->assertNotified('Pengajuan terhubung');

    expect(ExamSyncRequest::query()->pending()->count())->toBe(0);
});

test('an account without exam data picks its questionnaire from the survey menu', function (): void {
    $this->seed(NonLevelOneTemplateSeeder::class);
    $this->actingAs($this->user);
    $choice = route('home', ['tab' => 'mandiri', 'skema' => 'SK10', 'peran' => 'pengawas']);

    $this->get(route('home', ['tab' => 'survei']))->assertOk()
        ->assertSee('Pilih kuesioner sesuai ujian Anda')
        ->assertSeeInOrder(['Level 1', 'Peserta', 'Pengawas', 'Penyelenggara', 'Okupasi Pokja'])
        ->assertSee($choice);

    $this->get($choice)->assertOk()
        ->assertSee('value="SK10" selected', false)
        ->assertSee('value="pengawas" selected', false);

    SurveyForm::query()->where('audience', 'pengawas')->update(['is_active' => false]);
    $this->get(route('home', ['tab' => 'survei']))->assertOk()->assertDontSee($choice);
});

test('the questionnaire can only be filled once until the claim is settled', function (): void {
    $this->seed(NonLevelOneTemplateSeeder::class);
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);

    foreach ([[], ['exam_scheme' => 'SK10', 'exam_date' => '2026-12-18', 'organizer_name' => 'Lembaga Lain']] as $overrides) {
        $this->post(route('portal.exam-sync.store'), examClaim($overrides))->assertSessionHasErrors('survey');
    }
    $this->get(route('portal.exam-sync.open', $claim))->assertRedirect(route('home', ['tab' => 'mandiri']));
    $this->post(route('portal.exam-sync.submit', $claim))->assertRedirect(route('home', ['tab' => 'mandiri']));
    expect(ExamSyncRequest::query()->count())->toBe(1)
        ->and(SurveySubmission::query()->count())->toBe(1);

    $this->get(route('home', ['tab' => 'survei']))->assertSee('Kuesioner Anda sudah terkirim')->assertDontSee('Pilih kuesioner sesuai ujian Anda');
    $this->get(route('home', ['tab' => 'mandiri']))->assertSee('hanya bisa diisi satu kali')->assertDontSee('Lanjut isi kuesioner');

    app(ExamSyncRequestService::class)->reject($claim, 'Salah memilih skema.', UserFactory::new()->create());
    $this->get(route('home', ['tab' => 'survei']))->assertSee('Pilih kuesioner sesuai ujian Anda');
    $this->post(route('portal.exam-sync.store'), examClaim(['exam_scheme' => 'SK10']))->assertSessionHasNoErrors();
    expect(ExamSyncRequest::query()->count())->toBe(2);
});

test('an unfilled claim is corrected instead of adding another one', function (): void {
    $claim = ExamSyncRequest::factory()->for($this->user)->create(examClaim());

    $this->actingAs($this->user)->post(route('portal.exam-sync.store'), examClaim(['organizer_name' => 'Lembaga Benar']))
        ->assertRedirect(route('portal.exam-sync.open', $claim));

    expect(ExamSyncRequest::query()->sole()->organizer_name)->toBe('Lembaga Benar');
});

test('a questionnaire connected to its exam cannot be filled again', function (): void {
    metabaseIsDown();
    $claim = fillOwnQuestionnaire($this->user);
    $claim->update(['status' => ExamSyncStatus::Completed]);

    $this->post(route('portal.exam-sync.store'), examClaim(['organizer_name' => 'Nama Berbeda']))->assertSessionHasErrors('survey');
    expect(ExamSyncRequest::query()->count())->toBe(1);
});
