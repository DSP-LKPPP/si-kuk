<?php

declare(strict_types=1);

use App\Enums\Participant\Gender;
use App\Filament\Resources\AssessmentSessionReports\Pages\ListAssessmentSessionReports;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\AssessmentSessions\Pages\EditAssessmentSession;
use App\Filament\Resources\AssessmentSessions\Pages\ListAssessmentSessions;
use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PengawasRelationManager;
use App\Filament\Resources\AssessmentSessions\RelationManagers\PesertaRelationManager;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Models\ApiUserMapping;
use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\User;
use App\Services\AccountLinkingService;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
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
    Http::preventStrayRequests();
    $this->seed(QuestionnaireMasterSeeder::class);
});

/**
 * @param  array<string, mixed>  $overrides
 * @param  list<array<string, mixed>>  $participants
 */
function syncSchedule(array $overrides = [], array $participants = [['id_pengguna' => 9, 'nama' => 'Budi Contoh', 'email' => 'Budi@example.test', 'nip' => '1987']]): AssessmentSession
{
    $schedule = [
        'id_jadwal' => 501, 'nama_sesi' => 'Sesi 1', 'penyelenggara' => 'Lembaga Contoh', 'mulai' => '2026-12-19 08:00:00',
        'selesai' => '2026-12-19 11:00:00', 'status' => 'APPROVED', 'jenis_tuk' => 'tuk_mandiri', 'kode_skema' => 'TU01',
        'nama_tuk' => 'Lab Contoh', 'alamat_tuk' => 'Jl. Contoh 1', 'peserta_terdaftar' => count($participants),
        'jumlah_sesi' => 1, 'hadir_per_kegiatan' => null, ...$overrides,
    ];
    $rows = array_map(fn (array $row): array => ['id_jadwal' => $schedule['id_jadwal'], 'email' => null, 'nip' => null, 'nik' => null, 'instansi' => null, ...$row], $participants);

    Http::swap(new Factory);
    Http::fake(['metabase.test/api/card/22/query' => Http::response(['status' => 'completed', 'data' => [
        'cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($rows[0] ?? [])),
        'rows' => array_map(array_values(...), $rows),
    ]], 202)]);

    return app(MetabaseScheduleSyncService::class)->save($schedule)['session']->refresh();
}

test('a schedule is stored with its questionnaire level and participants', function (string $schemeCode, string $levelCode): void {
    $session = syncSchedule(['kode_skema' => $schemeCode]);

    expect($session->questionnaireLevel->code)->toBe($levelCode)
        ->and($session->only(['name', 'delivery_mode', 'location', 'status', 'exam_scheme', 'registered_participants']))->toBe([
            'name' => 'Lembaga Contoh', 'delivery_mode' => 'tuk_mandiri', 'location' => 'Lab Contoh, Jl. Contoh 1',
            'status' => 'open', 'exam_scheme' => $schemeCode, 'registered_participants' => 1,
        ])
        ->and($session->starts_at->toDateTimeString())->toBe('2026-12-19 08:00:00')
        ->and($session->participantMembers()->sole()->only(['external_id', 'full_name', 'email', 'identity_number']))
        ->toBe(['external_id' => '9', 'full_name' => 'Budi Contoh', 'email' => 'budi@example.test', 'identity_number' => '1987']);
    $this->assertDatabaseHas('api_sync_logs', ['status' => 'success', 'sessions_synced' => 1, 'actors_synced' => 1]);
})->with([
    'level 1' => ['TU01', 'level_1'],
    'ppk tipe c' => ['SK12', 'non_level_1'],
]);

test('participants linked to a metabase account are attached to that account', function (): void {
    $user = UserFactory::new()->create();
    ApiUserMapping::query()->create([
        'provider_id' => ApiProvider::query()->firstOrCreate(['code' => 'metabase'], ['name' => 'Metabase'])->id,
        'user_id' => $user->id,
        'external_id' => '9',
    ]);

    expect(syncSchedule()->hasRosteredMember($user, 'peserta'))->toBeTrue();
});

test('each participant gets a portal account that can open the questionnaire', function (): void {
    $this->travelTo('2026-12-19 12:00:00');
    $session = syncSchedule();
    $user = User::query()->where('email', 'budi@example.test')->sole();
    $user->forceFill(['terms_accepted_at' => now()])->save();

    expect($user->hasRole('peserta'))->toBeTrue()
        ->and($user->account_status)->toBe('approved')
        ->and($user->metabaseMapping->external_id)->toBe('9')
        ->and($session->participantMembers()->sole()->user_id)->toBe($user->id);
    $this->actingAs($user)->get(route('home', ['tab' => 'survei']))->assertSee('Lembaga Contoh');

    syncSchedule(['id_jadwal' => 502]);
    expect(User::query()->where('email', 'budi@example.test')->count())->toBe(1);
});

test('the institution that created the schedule becomes its organizer', function (): void {
    $organizer = ['id_akun_penyelenggara' => 70, 'nama_akun_penyelenggara' => 'Admin Lembaga', 'email_akun_penyelenggara' => 'lembaga@example.test'];
    $session = syncSchedule($organizer);
    $user = User::query()->where('email', 'lembaga@example.test')->sole();

    expect($user->getRoleNames()->all())->toBe(['pelaksana'])
        ->and($user->institution)->toBe('Lembaga Contoh')
        ->and($session->hasRosteredMember($user, 'pelaksana'))->toBeTrue();

    $manual = UserFactory::new()->create();
    $session->assignStaff('pelaksana', [$manual->id]);
    syncSchedule(['id_akun_penyelenggara' => 71, 'nama_akun_penyelenggara' => 'Admin Baru', 'email_akun_penyelenggara' => 'baru@example.test']);

    expect($session->staff('pelaksana')->pluck('users.email')->sort()->values()->all())->toBe(collect([$manual->email, 'baru@example.test'])->sort()->values()->all());
});

test('people whose account cannot be created stay on the roster', function (): void {
    $admin = UserFactory::new()->create(['email' => 'admin@example.test']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $session = syncSchedule(participants: [
        ['id_pengguna' => 9, 'nama' => 'Tanpa Email'],
        ['id_pengguna' => 10, 'nama' => 'Email Admin', 'email' => 'admin@example.test'],
        ['id_pengguna' => 11, 'nama' => 'Email Sama', 'email' => 'sama@example.test'],
        ['id_pengguna' => 12, 'nama' => 'Email Sama Dua', 'email' => 'sama@example.test'],
    ]);

    expect($session->participantMembers()->count())->toBe(4)
        ->and($session->participantMembers()->whereNotNull('user_id')->pluck('full_name')->all())->toBe(['Email Sama'])
        ->and($admin->refresh()->getRoleNames()->all())->toBe(['super_admin']);
});

test('an existing staff account also becomes a participant without losing its role', function (): void {
    $user = UserFactory::new()->create(['email' => 'budi@example.test']);
    $user->assignRole(Role::findOrCreate('pengawas', 'web'));

    syncSchedule();

    expect($user->refresh()->getRoleNames()->sort()->values()->all())->toBe(['pengawas', 'peserta']);
});

test('proctors are filled from the official report after the exam', function (): void {
    $this->travelTo('2026-12-20 06:00:00');
    $session = syncSchedule(['pengawas_bap' => null]);
    expect($session->sessionMembers()->where('role', 'pengawas')->count())->toBe(0);

    $columns = ['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_bap' => '80|awas@example.test|Pengawas Satu;;||Nama Tanpa Akun'];
    Http::swap(new Factory);
    Http::fake(['metabase.test/api/card/21/query' => Http::response(['status' => 'completed', 'data' => [
        'cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($columns)),
        'rows' => [array_values($columns)],
    ]], 202)]);
    $this->artisan('metabase:sync-proctors')->assertSuccessful();
    $this->artisan('metabase:sync-proctors')->assertSuccessful();

    $user = User::query()->where('email', 'awas@example.test')->sole();
    expect($user->getRoleNames()->all())->toBe(['pengawas'])
        ->and($session->hasRosteredMember($user, 'pengawas'))->toBeTrue()
        ->and($session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->all())->toBe(['Pengawas Satu', 'Nama Tanpa Akun'])
        ->and($session->participantMembers()->count())->toBe(1);
    Http::assertSentCount(2);
});

test('a proctor linked by an admin keeps the account when the report is matched later', function (): void {
    $session = syncSchedule(['pengawas_bap' => '||Pengawas Satu']);
    $user = UserFactory::new()->create(['email' => 'awas@example.test']);
    $session->sessionMembers()->where('role', 'pengawas')->sole()->update(['user_id' => $user->id]);

    syncSchedule(['pengawas_bap' => '80|awas@example.test|Pengawas Satu']);

    expect($session->sessionMembers()->where('role', 'pengawas')->sole()->only(['external_id', 'user_id']))
        ->toBe(['external_id' => '80', 'user_id' => $user->id]);

    syncSchedule(['pengawas_bap' => null]);
    expect($session->hasRosteredMember($user, 'pengawas'))->toBeTrue();
});

test('the proctor command explains a missing report column', function (): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response(['status' => 'completed', 'data' => [
        'cols' => [['name' => 'id_jadwal']], 'rows' => [[501]],
    ]], 202)]);

    $this->artisan('metabase:sync-proctors')->expectsOutputToContain('pengawas_bap')->assertFailed();
});

test('sessions whose proctor has no account stay in the missing staff filter', function (): void {
    $admin = UserFactory::new()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    $unlinked = syncSchedule(['pengawas_bap' => '||Nama Tanpa Akun']);
    $linked = syncSchedule(['id_jadwal' => 502, 'pengawas_bap' => '80|awas@example.test|Pengawas Satu']);

    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->filterTable('missing_staff', 'pengawas')
        ->assertCanSeeTableRecords([$unlinked])
        ->assertCanNotSeeTableRecords([$linked]);
});

test('storing the same schedule again updates it and keeps local work', function (): void {
    $session = syncSchedule(participants: [
        ['id_pengguna' => 9, 'nama' => 'Budi', 'email' => 'budi@example.test'],
        ['id_pengguna' => 10, 'nama' => 'Keluar', 'email' => 'keluar@example.test'],
    ]);
    $session->update(['status' => 'closed', 'questionnaire_deadline_at' => '2026-12-31 23:00:00', 'present_participants' => 1]);
    $session->sessionMembers()->create(['full_name' => 'Tambahan Manual', 'email' => 'manual@example.test', 'role' => 'peserta']);

    $updated = syncSchedule(['nama_tuk' => 'Lab Baru', 'hadir_per_kegiatan' => 5], [
        ['id_pengguna' => 9, 'nama' => 'Budi Baru', 'email' => 'budi@example.test'],
    ]);

    expect(AssessmentSession::query()->count())->toBe(1)
        ->and($updated->location)->toBe('Lab Baru, Jl. Contoh 1')
        ->and($updated->status)->toBe('closed')
        ->and($updated->questionnaire_closes_at->toDateTimeString())->toBe('2026-12-31 23:00:00')
        ->and($updated->present_participants)->toBe(1)
        ->and($updated->participantMembers()->orderBy('full_name')->pluck('full_name')->all())->toBe(['Budi Baru', 'Tambahan Manual']);
});

test('a manually added participant is not duplicated', function (): void {
    $session = syncSchedule(participants: [['id_pengguna' => 10, 'nama' => 'Lain', 'email' => 'lain@example.test']]);
    $session->sessionMembers()->create(['full_name' => 'Budi', 'email' => 'budi@example.test', 'role' => 'peserta']);

    syncSchedule();

    expect($session->participantMembers()->pluck('email')->all())->toBe(['budi@example.test']);
});

test('a stored schedule that is canceled and later approved follows metabase', function (): void {
    syncSchedule();

    expect(syncSchedule(['status' => 'CANCELED', 'jenis_tuk' => null])->status)->toBe('cancelled')
        ->and(syncSchedule()->status)->toBe('open');
});

test('unusable schedules are refused without storing anything', function (array $overrides): void {
    expect(fn () => syncSchedule($overrides))->toThrow(MetabaseSyncException::class);

    $this->assertDatabaseCount('assessment_sessions', 0);
    $this->assertDatabaseHas('api_sync_logs', ['status' => 'failed']);
})->with([
    'empty tuk' => [['jenis_tuk' => null]],
    'unknown scheme' => [['kode_skema' => 'XX99']],
    'never stored and canceled' => [['status' => 'CANCELED']],
    'ends before it starts' => [['selesai' => '2026-12-18 08:00:00']],
]);

test('an unexpectedly empty participant list keeps the stored participants', function (): void {
    $session = syncSchedule();

    expect(fn () => syncSchedule(['peserta_terdaftar' => 1], []))->toThrow(MetabaseSyncException::class)
        ->and($session->participantMembers()->count())->toBe(1);
});

/**
 * @return array{array<string, mixed>, array<string, mixed>} sesi pagi dan siang dari satu kegiatan
 */
function morningAndAfternoon(): array
{
    $activity = ['id_kegiatan' => 9001, 'jumlah_sesi' => 2, 'hadir_per_kegiatan' => 3, 'kuota' => 20];

    return [
        [...$activity, 'id_jadwal' => 501, 'nama_sesi' => 'Pagi', 'mulai' => '2026-12-19 08:30:00', 'selesai' => '2026-12-19 10:30:00'],
        [...$activity, 'id_jadwal' => 502, 'nama_sesi' => 'Siang', 'mulai' => '2026-12-19 11:00:00', 'selesai' => '2026-12-19 13:00:00'],
    ];
}

const MORNING_PEOPLE = [['id_pengguna' => 9, 'nama' => 'Budi Pagi', 'email' => 'pagi@example.test'], ['id_pengguna' => 10, 'nama' => 'Beni Pagi', 'email' => 'beni@example.test']];
const AFTERNOON_PEOPLE = [['id_pengguna' => 11, 'nama' => 'Sari Siang', 'email' => 'siang@example.test']];

test('sessions of one activity are stored as one activity with several slots', function (): void {
    [$morning, $afternoon] = morningAndAfternoon();
    $organizer = ['id_akun_penyelenggara' => 70, 'nama_akun_penyelenggara' => 'Admin', 'email_akun_penyelenggara' => 'lembaga@example.test'];

    expect(syncSchedule([...$morning, ...$organizer], MORNING_PEOPLE)->present_participants)->toBeNull();
    $session = syncSchedule([...$afternoon, ...$organizer], AFTERNOON_PEOPLE);

    expect(AssessmentSession::query()->count())->toBe(1)
        ->and($session->only(['name', 'registered_participants', 'present_participants']))->toBe(['name' => 'Lembaga Contoh', 'registered_participants' => 3, 'present_participants' => 3])
        ->and($session->starts_at->toDateTimeString())->toBe('2026-12-19 08:30:00')
        ->and($session->ends_at->toDateTimeString())->toBe('2026-12-19 13:00:00')
        ->and($session->slots->mapWithKeys(fn ($slot): array => [$slot->name => $slot->members()->orderBy('id')->pluck('full_name')->all()])->all())
        ->toBe(['Pagi' => ['Budi Pagi', 'Beni Pagi'], 'Siang' => ['Sari Siang']])
        ->and($session->sessionMembers()->where('role', 'pelaksana')->sole()->assessment_session_slot_id)->toBeNull();
});

test('refreshing one slot leaves the other slot and the questionnaire deadline alone', function (): void {
    [$morning, $afternoon] = morningAndAfternoon();
    syncSchedule($morning, MORNING_PEOPLE);
    $session = syncSchedule($afternoon, AFTERNOON_PEOPLE);
    $session->update(['questionnaire_deadline_at' => '2026-12-30 13:00:00']);

    $session = syncSchedule($morning, [MORNING_PEOPLE[0]]);

    expect($session->participantMembers()->orderBy('id')->pluck('full_name')->all())->toBe(['Budi Pagi', 'Sari Siang'])
        ->and($session->ends_at->toDateTimeString())->toBe('2026-12-19 13:00:00')
        ->and($session->questionnaire_closes_at->toDateTimeString())->toBe('2026-12-30 13:00:00')
        ->and($session->registered_participants)->toBe(2);
});

test('proctors of every slot are kept and assignments come before the report', function (): void {
    [$morning, $afternoon] = morningAndAfternoon();
    $names = fn (AssessmentSession $session): array => $session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->all();
    $morning = [...$morning, 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu', 'pengawas_bap' => '||Nama BAP'];
    $afternoon = [...$afternoon, 'pengawas_penugasan' => '', 'pengawas_bap' => '||Nama BAP'];
    syncSchedule($morning, MORNING_PEOPLE);

    expect($names(syncSchedule($afternoon, AFTERNOON_PEOPLE)))->toBe(['Pengawas Satu']);

    $service = app(MetabaseScheduleSyncService::class);
    $result = $service->syncProctors([
        ['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu'],
        ['id_jadwal' => 502, 'status' => 'APPROVED', 'pengawas_penugasan' => '81|dua@example.test|Pengawas Dua'],
    ]);

    expect($result['sessions'])->toBe(1)
        ->and($names(AssessmentSession::query()->sole()))->toBe(['Pengawas Satu', 'Pengawas Dua'])
        ->and($names(syncSchedule($morning, MORNING_PEOPLE)))->toBe(['Pengawas Satu', 'Pengawas Dua']);
});

test('the report is stored beside the schedule and never replaces it', function (): void {
    $report = [
        'id_kegiatan' => 9001, 'peserta_terdaftar' => 1, 'nama_tuk' => null, 'alamat_tuk' => null, 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu',
        'pengawas_bap' => '||Pengawas Pengganti', 'hadir_per_kegiatan' => 1, 'bap_id' => 7, 'bap_jumlah' => 1, 'bap_lulus' => 1, 'bap_diskualifikasi' => 0,
        'bap_nilai_tertinggi' => 90, 'bap_nilai_terendah' => 40, 'bap_persen_lulus' => 100, 'bap_keterangan' => "<!--Template-->\r\n<b>1. Persiapan</b>\r\n<br>\r\n- Ujian lancar &amp; tertib\r\n<br>\r\n<script>x</script>",
        'bap_lokasi' => 'Aula Contoh', 'bap_mulai' => '2026-12-19 09:00:00', 'bap_selesai' => '2026-12-19 12:00:00',
    ];
    expect(syncSchedule(['nama_tuk' => null, 'alamat_tuk' => null])->report)->toBeNull();
    $session = syncSchedule($report);

    expect($session->location)->toBeNull()
        ->and($session->starts_at->toDateTimeString())->toBe('2026-12-19 08:00:00')
        ->and($session->report->only(['proctor_names', 'location', 'attended', 'passed', 'highest_score', 'pass_percentage', 'notes']))->toBe([
            'proctor_names' => 'Pengawas Pengganti', 'location' => 'Aula Contoh', 'attended' => 1, 'passed' => 1, 'highest_score' => 90, 'pass_percentage' => 100, 'notes' => "1. Persiapan\n- Ujian lancar & tertib\nx",
        ])
        ->and($session->sessionMembers()->where('role', 'pengawas')->sole()->full_name)->toBe('Pengawas Satu');

    // Tarikan berikutnya tanpa kolom BAP tidak menghapus isinya.
    $session = syncSchedule(['pengawas_bap' => null]);
    expect($session->report->location)->toBe('Aula Contoh');

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    $session->update(['location' => null]);

    $this->actingAs($admin)->get(AssessmentSessionResource::getUrl('view', ['record' => $session]))
        ->assertOk()
        ->assertSee(['Lihat BAP', 'Aula Contoh', 'Dari BAP'])
        ->assertDontSee('Menurut Jadwal');
    Livewire::actingAs($admin)->test(ListAssessmentSessionReports::class)
        ->assertCanSeeTableRecords([$session->report])
        ->assertSee(['Lembaga Contoh', '1 / 100%'])
        ->filterTable('exam_date', ['from' => '2026-12-20'])
        ->assertCanNotSeeTableRecords([$session->report]);
    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->filterTable('report', 'missing')
        ->assertCanNotSeeTableRecords([$session])
        ->filterTable('report', 'available')
        ->assertCanSeeTableRecords([$session]);
});

test('exam results are stored per participant and shown in the participant table', function (): void {
    $people = [
        ['id_pengguna' => 9, 'nama' => 'Budi Lulus', 'email' => 'lulus@example.test', 'nomor_ujian' => '1126', 'nilai_ujian' => '82', 'hasil_ujian' => 'LULUS', 'hasil_dipublikasi' => 1, 'nomor_sertifikat' => '01-1-1226'],
        ['id_pengguna' => 10, 'nama' => 'Beni Gagal', 'email' => 'gagal@example.test', 'nomor_ujian' => '1127', 'nilai_ujian' => '{"score":"42"}', 'hasil_ujian' => 'TIDAK LULUS', 'hasil_dipublikasi' => 0, 'nomor_sertifikat' => null],
    ];
    syncSchedule(participants: $people);
    // Question yang belum mengirim hasil ujian tidak menghapus yang sudah tersimpan.
    $session = syncSchedule(participants: array_map(fn (array $person): array => array_slice($person, 0, 3), $people));

    expect($session->participantMembers()->orderBy('id')->get()->map->only(['exam_number', 'exam_score', 'exam_result', 'is_exam_result_published', 'certificate_number'])->all())->toBe([
        ['exam_number' => '1126', 'exam_score' => 82.0, 'exam_result' => 'LULUS', 'is_exam_result_published' => true, 'certificate_number' => '01-1-1226'],
        ['exam_number' => '1127', 'exam_score' => 42.0, 'exam_result' => 'TIDAK LULUS', 'is_exam_result_published' => false, 'certificate_number' => null],
    ]);

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])
        ->assertSee(['Skor Ujian', 'Hasil Ujian', '82', 'Belum dipublikasikan'])
        ->filterTable('exam_result', 'LULUS')
        ->assertSee('Budi Lulus')
        ->assertDontSee('Beni Gagal');
});

test('a location detail entered by an admin survives the next sync', function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $session = syncSchedule();

    Livewire::actingAs($admin)->test(EditAssessmentSession::class, ['record' => $session->id])
        ->assertFormFieldDisabled('location')
        ->fillForm(['location_detail' => 'Ruang Contoh, Hotel Contoh'])
        ->call('save')
        ->assertHasNoFormErrors();
    $session = syncSchedule(['nama_tuk' => 'Lab Baru']);

    expect($session->only(['location', 'location_detail']))->toBe(['location' => 'Lab Baru, Jl. Contoh 1', 'location_detail' => 'Ruang Contoh, Hotel Contoh'])
        ->and($session->displayLocation())->toBe('Ruang Contoh, Hotel Contoh');
});

test('a revised report updates attendance unless an admin verified it', function (): void {
    $service = app(MetabaseScheduleSyncService::class);
    $revise = fn (int $attended): array => $service->syncProctors([['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_bap' => null, 'hadir_per_kegiatan' => $attended]]);
    $session = syncSchedule(['hadir_per_kegiatan' => 5]);

    expect($revise(4)['reports'])->toBe(1)
        ->and($session->refresh()->present_participants)->toBe(4);

    $session->update(['attendance_recorded_by' => UserFactory::new()->create()->id]);
    $revise(3);

    expect($session->refresh()->present_participants)->toBe(4)
        ->and($session->report->refresh()->attended)->toBe(3);
});

test('an activity is canceled only when all of its slots are canceled', function (): void {
    [$morning, $afternoon] = morningAndAfternoon();
    syncSchedule($morning, MORNING_PEOPLE);
    syncSchedule($afternoon, AFTERNOON_PEOPLE);

    $session = syncSchedule([...$morning, 'status' => 'CANCELED']);
    expect($session->status)->toBe('open')
        ->and($session->starts_at->toDateTimeString())->toBe('2026-12-19 11:00:00')
        ->and($session->registered_participants)->toBe(1);

    expect(syncSchedule([...$afternoon, 'status' => 'CANCELED'])->status)->toBe('cancelled')
        ->and(syncSchedule($afternoon, AFTERNOON_PEOPLE)->status)->toBe('open');
});

test('sessions with another scheme or without an activity id stay separate', function (): void {
    [$morning, $afternoon] = morningAndAfternoon();
    syncSchedule($morning);
    syncSchedule([...$afternoon, 'kode_skema' => 'SK12']);
    syncSchedule([...$afternoon, 'id_jadwal' => 503, 'id_kegiatan' => null]);
    syncSchedule([...$afternoon, 'id_jadwal' => 504, 'id_kegiatan' => null]);

    expect(AssessmentSession::query()->count())->toBe(4);
});

test('participants fill the questionnaire from the start of their own slot', function (): void {
    $this->travelTo('2026-12-19 09:00:00');
    [$morning, $afternoon] = morningAndAfternoon();
    syncSchedule($morning, MORNING_PEOPLE);
    $session = syncSchedule([...$afternoon, 'pengawas_penugasan' => '80|awas@example.test|Pengawas Satu'], AFTERNOON_PEOPLE);
    $form = SurveyForm::query()->create(['code' => 'TPL-P', 'name' => 'Template Peserta', 'audience' => 'peserta', 'is_active' => true]);
    $form->versions()->create(['version' => 1, 'status' => 'published'])
        ->sections()->create(['code' => 'bagian', 'title' => 'Bagian', 'sort_order' => 1])
        ->questions()->create(['code' => 'q-1', 'label' => 'Pertanyaan', 'type' => 'short_text', 'sort_order' => 1, 'is_active' => true]);
    User::query()->update(['terms_accepted_at' => now()]);
    $account = fn (string $email): User => User::query()->where('email', $email)->sole();
    $open = route('portal.program.open', $session);
    $list = route('home', ['tab' => 'survei']);

    $this->actingAs($account('pagi@example.test'))->get($list)->assertSee('Lembaga Contoh');
    $this->get($open)->assertOk();
    $this->actingAs($account('awas@example.test'))->get($list)->assertSee('Lembaga Contoh');
    $this->actingAs($account('siang@example.test'))->get($list)->assertDontSee('Lembaga Contoh');
    $this->get($open)->assertRedirect($list)->assertSessionHasErrors('survey');
    $this->post(route('portal.program.submit', $session))->assertRedirect($list)->assertSessionHasErrors('survey');
    $this->assertDatabaseCount('survey_submissions', 0);

    $this->travelTo('2026-12-19 11:30:00');
    $this->get($open)->assertOk();
});

test('the detail page shows the activity, its slots, and the slot of each participant', function (): void {
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    [$morning, $afternoon] = morningAndAfternoon();
    syncSchedule($morning, MORNING_PEOPLE);
    $session = syncSchedule($afternoon, AFTERNOON_PEOPLE);
    $slots = $session->slots;

    $this->actingAs($admin)->get(AssessmentSessionResource::getUrl('view', ['record' => $session]))
        ->assertOk()
        ->assertSeeInOrder(['Data Kegiatan', 'Lembaga Contoh', 'Data Sesi Ujian', 'Pagi', '08:30 – 10:30', '2 / 20', 'Siang', '11:00 – 13:00', '1 / 20']);

    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])
        ->assertSee(['Sesi Ujian', 'Budi Pagi', 'Sari Siang', '11:00 – 13:00'])
        ->filterTable('slot_id', $slots[1]->id)
        ->assertSee('Sari Siang')
        ->assertDontSee('Budi Pagi');
    Livewire::actingAs($admin)
        ->test(PengawasRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])
        ->assertDontSee('Sesi Ujian');
    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->assertCountTableRecords(1)
        ->assertSee('08:30 – 13:00 WIB · 2 sesi');
});

test('stored schedules appear in the exam list and their metabase fields are locked', function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $session = syncSchedule(['kode_skema' => 'SK12']);

    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->assertCanSeeTableRecords([$session])
        ->assertSee(['PPK Tipe C', 'Metabase'])
        ->set('activeTab', 'skema-TU01')
        ->assertCanNotSeeTableRecords([$session]);

    Livewire::actingAs($admin)->test(EditAssessmentSession::class, ['record' => $session->id])
        ->assertFormFieldDisabled('name')
        ->assertFormFieldDisabled('delivery_mode')
        ->assertFormFieldDisabled('ends_at')
        ->assertFormFieldDisabled('registered_participants')
        ->fillForm(['questionnaire_deadline_at' => '2026-12-31 11:00:00', 'status' => 'closed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($session->refresh()->only(['name', 'delivery_mode', 'exam_scheme']))->toBe(['name' => 'Lembaga Contoh', 'delivery_mode' => 'tuk_mandiri', 'exam_scheme' => 'SK12'])
        ->and($session->status)->toBe('closed')
        ->and($session->questionnaire_closes_at->toDateTimeString())->toBe('2026-12-31 11:00:00');
});

test('the questionnaire is managed from the detail page while ppsdm data stays locked', function (): void {
    foreach (['peserta', 'pengawas', 'pelaksana'] as $roleName) {
        Role::findOrCreate($roleName, 'web');
    }
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $session = syncSchedule(['hadir_per_kegiatan' => 1]);
    $page = fn () => Livewire::actingAs($admin)->test(ViewAssessmentSession::class, ['record' => $session->id]);
    $action = TestAction::make('manage_questionnaire')->schemaComponent('kuesioner', 'infolist');

    $page()->callAction($action, ['status' => 'open', 'questionnaire_deadline_at' => '2026-12-18 08:00:00'])
        ->assertHasFormErrors(['questionnaire_deadline_at']);
    $page()->callAction($action, ['status' => 'open', 'questionnaire_deadline_at' => '2026-12-31 16:30:00'])
        ->assertHasNoFormErrors()
        ->assertSee('Diatur admin.');
    expect($session->refresh()->questionnaire_closes_at->toDateTimeString())->toBe('2026-12-31 16:30:00');

    $page()->callAction($action, ['status' => 'open', 'questionnaire_deadline_at' => null])->assertHasNoFormErrors();
    expect($session->refresh()->questionnaire_closes_at->toDateTimeString())->toBe($session->ends_at->addDays(7)->toDateTimeString());

    $this->travelTo($session->ends_at->addDays(8));
    $page()->assertSee('Masa pengisian berakhir');

    $manual = $session->sessionMembers()->create(['full_name' => 'Tambahan Manual', 'role' => 'peserta']);
    $imported = $session->participantMembers()->whereNotNull('external_id')->sole();
    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])
        ->assertTableActionHidden('delete_member', 'member-'.$imported->id)
        ->assertTableActionVisible('delete_member', 'member-'.$manual->id)
        ->callTableAction('edit_member', 'member-'.$imported->id, ['full_name' => 'Diganti', 'attendance_status' => 'hadir']);
    expect($imported->refresh()->only(['full_name', 'attendance_status']))->toBe(['full_name' => 'Budi Contoh', 'attendance_status' => 'hadir']);
    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)->assertTableActionHidden('verify_attendance', $session);
});

test('each level uses its own questionnaire template', function (): void {
    $levelOneForm = SurveyForm::query()->create(['code' => 'TPL-L1', 'name' => 'Template Level 1', 'audience' => 'pengawas', 'is_active' => true]);
    $nonLevelOneForm = SurveyForm::query()->create([
        'code' => 'TPL-NL1', 'name' => 'Template Non Level 1', 'audience' => 'pengawas', 'is_active' => true,
        'survey_cluster_scheme_id' => SurveyClusterScheme::query()->where('code', 'non_level_1_pengawas')->value('id'),
    ]);
    foreach ([$levelOneForm, $nonLevelOneForm] as $form) {
        $form->versions()->create(['version' => 1, 'status' => 'published'])
            ->sections()->create(['code' => 'bagian', 'title' => 'Bagian', 'sort_order' => 1])
            ->questions()->create(['code' => 'q-'.$form->id, 'label' => 'Pertanyaan', 'type' => 'short_text', 'sort_order' => 1, 'is_active' => true]);
    }

    expect(syncSchedule(['kode_skema' => 'TU01'])->resolveActiveFormVersion('pengawas')->survey_form_id)->toBe($levelOneForm->id)
        ->and(syncSchedule(['id_jadwal' => 502, 'kode_skema' => 'SK12'])->resolveActiveFormVersion('pengawas')->survey_form_id)->toBe($nonLevelOneForm->id);

    $levelOneForm->delete();

    expect(AssessmentSession::query()->first()->resolveActiveFormVersion('pengawas'))->toBeNull();
});

test('several proctors written in one report text become separate people', function (): void {
    $account = UserFactory::new()->create(['name' => 'Osi Contoh', 'account_status' => 'approved']);
    $account->assignRole(Role::findOrCreate('pengawas', 'web'));
    UserFactory::new()->create(['name' => 'Fajar', 'account_status' => 'approved'])->assignRole('pengawas');
    UserFactory::new()->create(['name' => 'Umi Peserta', 'account_status' => 'approved'])->assignRole(Role::findOrCreate('peserta', 'web'));

    $report = ['pengawas_bap' => '80|awas@example.test|Pengawas Satu;;||Dimas Contoh, S.H., M.M., Osi Contoh, Fajar, Umi Peserta, Pengawas Satu.'];
    $session = syncSchedule($report);
    $proctors = fn (): array => $session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->get()
        ->mapWithKeys(fn ($member): array => [$member->full_name => $member->user_id !== null])->all();
    $expected = ['Pengawas Satu' => true, 'Dimas Contoh, S.H., M.M.' => false, 'Osi Contoh' => true, 'Fajar' => false, 'Umi Peserta' => false];

    expect($proctors())->toBe($expected)
        ->and($session->hasRosteredMember($account, 'pengawas'))->toBeTrue();

    syncSchedule($report);
    expect($proctors())->toBe($expected);
});

test('a merged proctor entry from an earlier sync is replaced by separate people', function (): void {
    $session = syncSchedule();
    $session->sessionMembers()->create(['external_id' => 'bap:lama', 'full_name' => 'Satu Contoh, Dua Contoh.', 'role' => 'pengawas']);

    syncSchedule(['pengawas_bap' => '||Satu Contoh, Dua Contoh.']);

    expect($session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->all())->toBe(['Satu Contoh', 'Dua Contoh']);
});

test('a session stays in the missing staff filter while one of its proctors has no account', function (): void {
    $admin = UserFactory::new()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    $session = syncSchedule(['pengawas_bap' => '80|awas@example.test|Pengawas Satu;;||Tanpa Akun']);

    Livewire::actingAs($admin)->test(ListAssessmentSessions::class)
        ->filterTable('missing_staff', 'pengawas')
        ->assertCanSeeTableRecords([$session]);
});

test('an admin gives a proctor without an account access from the schedule', function (): void {
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    $session = syncSchedule(['pengawas_bap' => '||Satu Contoh, Dua Contoh']);
    [$first, $second] = $session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->get()->all();
    $existing = UserFactory::new()->create(['account_status' => 'approved']);
    $existing->assignRole(Role::findOrCreate('pengawas', 'web'));

    $page = Livewire::actingAs($admin)
        ->test(PengawasRelationManager::class, ['ownerRecord' => $session, 'pageClass' => EditAssessmentSession::class])
        ->assertSee('Belum ada akun')
        ->callTableAction('link_account', 'member-'.$first->id, ['email' => 'satu@example.test'])
        ->assertHasNoTableActionErrors()
        ->callTableAction('link_account', 'member-'.$second->id, ['user_id' => $existing->id, 'email' => null])
        ->assertHasNoTableActionErrors();

    $created = User::query()->where('email', 'satu@example.test')->sole();
    expect($created->name)->toBe('Satu Contoh')
        ->and($created->getRoleNames()->all())->toBe(['pengawas'])
        ->and($first->refresh()->user_id)->toBe($created->id)
        ->and($second->refresh()->user_id)->toBe($existing->id);
    $page->assertDontSee('Belum ada akun');
});

test('an admin account cannot be linked as a proctor', function (): void {
    $admin = UserFactory::new()->create(['email' => 'admin@example.test', 'account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $member = syncSchedule(['pengawas_bap' => '||Satu Contoh'])->sessionMembers()->where('role', 'pengawas')->sole();

    expect(fn () => AccountLinkingService::linkMemberToEmail($member, 'admin@example.test'))->toThrow(DomainException::class)
        ->and($member->refresh()->user_id)->toBeNull()
        ->and($admin->refresh()->getRoleNames()->all())->toBe(['super_admin']);
});

test('assigned proctors come before the report and get an account before the exam', function (): void {
    $this->travelTo('2026-12-18 09:00:00');
    $session = syncSchedule(['pengawas_penugasan' => '', 'pengawas_bap' => '||Nama BAP']);
    $proctors = fn (): array => $session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->all();
    expect($proctors())->toBe(['Nama BAP']);

    syncSchedule(['pengawas_penugasan' => '80|satu@example.test|Pengawas Satu;;81|dua@example.test|Pengawas Dua', 'pengawas_bap' => '||Nama BAP']);

    expect($proctors())->toBe(['Pengawas Satu', 'Pengawas Dua']);
    foreach (['satu@example.test', 'dua@example.test'] as $email) {
        $user = User::query()->where('email', $email)->sole();
        expect($user->getRoleNames()->all())->toBe(['pengawas'])
            ->and($session->hasRosteredMember($user, 'pengawas'))->toBeTrue();
    }
});

test('the proctor command also covers upcoming exams', function (): void {
    $this->travelTo('2026-12-18 09:00:00');
    Http::fake(['metabase.test/api/card/21/query' => Http::response(['status' => 'completed', 'data' => ['cols' => [['name' => 'id_jadwal'], ['name' => 'pengawas_penugasan']], 'rows' => []]], 202)]);

    $this->artisan('metabase:sync-proctors')->assertSuccessful();

    Http::assertSent(fn ($request): bool => collect($request['parameters'])->pluck('value')->all() === ['2026-11-18', '2027-01-01']);
});

test('names in the report are matched to the proctor accounts and get a portal account', function (): void {
    config(['integrations.metabase.proctors_card_id' => 23]);
    $session = syncSchedule(['pengawas_bap' => null]);
    $session->sessionMembers()->create(['external_id' => 'bap:lama', 'full_name' => 'Zulham', 'role' => 'pengawas']);
    $schedule = ['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_bap' => '||Osi Contoh, Zulham, M. Abu Contoh, Fajar, Orang Luar.'];
    $rows = [[80, 'Osi Contoh', 'osi@example.test'], [81, 'Zulham Hakim', 'zulham@example.test'], [82, 'Muhammad Abu Contoh', 'abu@example.test'], [83, 'Fajar Satu', 'fajar1@example.test'], [84, 'Fajar Dua', 'fajar2@example.test']];
    Http::swap(new Factory);
    Http::fake(['metabase.test/api/card/23/query' => Http::response(['status' => 'completed', 'data' => [
        'cols' => [['name' => 'id_pengawas'], ['name' => 'nama'], ['name' => 'email']], 'rows' => $rows,
    ]], 202)]);

    $result = app(MetabaseScheduleSyncService::class)->syncProctors([$schedule]);
    app(MetabaseScheduleSyncService::class)->syncProctors([$schedule]);

    expect($result)->toBe(['sessions' => 1, 'reports' => 1, 'accounts_created' => 3, 'without_account' => 2])
        ->and($session->staff('pengawas')->pluck('users.email')->sort()->values()->all())->toBe(['abu@example.test', 'osi@example.test', 'zulham@example.test'])
        ->and($session->sessionMembers()->where('role', 'pengawas')->whereNull('user_id')->orderBy('full_name')->pluck('full_name')->all())->toBe(['Fajar', 'Orang Luar'])
        ->and(User::query()->where('email', 'zulham@example.test')->sole()->getRoleNames()->all())->toBe(['pengawas']);
    Http::assertSentCount(1);
});

test('personal data of an assigned proctor is fetched once and stored in the profile', function (): void {
    $session = syncSchedule(['pengawas_penugasan' => '80|satu@example.test|Pengawas Satu']);
    $proctor = User::query()->where('email', 'satu@example.test')->sole();
    expect($proctor->participantProfile->nik)->toBeNull();

    config(['integrations.metabase.supervisor_card_id' => 20]);
    Http::swap(new Factory);
    Http::fake(['metabase.test/api/card/20/query' => Http::response(['status' => 'completed', 'data' => [
        'cols' => array_map(fn (string $name): array => ['name' => $name], ['id', 'name', 'email', 'nik', 'nip', 'exam_number', 'birth_date', 'institution']),
        'rows' => [[80, 'Pengawas Satu', 'satu@example.test', '3300000000000080', null, '112600080', '1990-05-17', 'Instansi Contoh']],
    ]], 202)]);
    $schedule = ['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu'];
    app(MetabaseScheduleSyncService::class)->syncProctors([$schedule]);
    app(MetabaseScheduleSyncService::class)->syncProctors([$schedule]);

    $proctor->refresh();
    expect($proctor->participantProfile->only(['nik', 'exam_number']))->toBe(['nik' => '3300000000000080', 'exam_number' => '112600080'])
        ->and($proctor->identity_number)->toBe('3300000000000080')
        ->and($proctor->institution)->toBe('Instansi Contoh')
        ->and($session->sessionMembers()->where('role', 'pengawas')->sole()->identity_number)->toBe('3300000000000080');
    Http::assertSentCount(1);
});

test('a proctor is still stored when the personal data request fails', function (): void {
    syncSchedule();
    config(['integrations.metabase.supervisor_card_id' => 20]);
    Http::swap(new Factory);
    Http::fake(['metabase.test/api/card/20/query' => Http::response([], 500)]);

    $result = app(MetabaseScheduleSyncService::class)->syncProctors([['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu']]);

    expect($result['accounts_created'])->toBe(1)
        ->and($result['without_account'])->toBe(0);
});

test('exam numbers reach the profile and a duplicate never costs a participant their account', function (): void {
    $session = syncSchedule(participants: [
        ['id_pengguna' => 9, 'nama' => 'Budi Satu', 'email' => 'satu@example.test', 'nik' => '3300000000000001', 'nomor_ujian' => '112600001'],
        ['id_pengguna' => 10, 'nama' => 'Budi Dua', 'email' => 'dua@example.test', 'nik' => '3300000000000002', 'nomor_ujian' => '112600001'],
    ]);
    $profiles = User::query()->whereIn('email', ['satu@example.test', 'dua@example.test'])->orderBy('id')->get()->map(fn (User $user): array => $user->participantProfile->only(['nik', 'exam_number']))->all();

    expect($session->participantMembers()->whereNull('user_id')->count())->toBe(0)
        ->and($profiles)->toBe([
            ['nik' => '3300000000000001', 'exam_number' => '112600001'],
            ['nik' => '3300000000000002', 'exam_number' => null],
        ]);
});

test('attendance follows the exam result unless it was recorded in the application', function (): void {
    $answers = fn (string $score): string => json_encode(['jml_soal' => '100', 'totbetul' => $score === '' ? '0' : $score, 'skor' => $score]);
    $session = syncSchedule(participants: [
        ['id_pengguna' => 9, 'nama' => 'Ikut', 'email' => 'ikut@example.test', 'nilai_ujian' => $answers('82'), 'hasil_ujian' => 'LULUS'],
        ['id_pengguna' => 10, 'nama' => 'Nilai Nol', 'email' => 'nol@example.test', 'nilai_ujian' => $answers('0'), 'hasil_ujian' => 'TIDAK LULUS'],
        ['id_pengguna' => 11, 'nama' => 'Absen', 'email' => 'absen@example.test', 'nilai_ujian' => $answers(''), 'hasil_ujian' => 'TIDAK LULUS'],
        ['id_pengguna' => 12, 'nama' => 'Belum Dinilai', 'email' => 'belum@example.test', 'nilai_ujian' => null, 'hasil_ujian' => null],
        ['id_pengguna' => 13, 'nama' => 'Dicatat Admin', 'email' => 'admin-catat@example.test', 'nilai_ujian' => $answers(''), 'hasil_ujian' => 'TIDAK LULUS'],
    ]);
    $member = fn (string $name) => $session->participantMembers()->where('full_name', $name)->sole();
    $member('Dicatat Admin')->update(['attendance_status' => 'sakit']);

    expect(array_map(fn (string $name): ?string => $member($name)->attendance(), ['Ikut', 'Nilai Nol', 'Absen', 'Belum Dinilai', 'Dicatat Admin']))
        ->toBe(['hadir', 'hadir', 'tidak ikut ujian', null, 'sakit']);

    $absent = $member('Absen');
    $version = SurveyForm::query()->create(['code' => 'TPL-HADIR', 'name' => 'Template Peserta', 'audience' => 'peserta', 'is_active' => true])
        ->versions()->create(['version' => 1, 'status' => 'published']);
    $session->submissions()->create(['survey_form_version_id' => $version->id, 'respondent_type' => 'peserta', 'user_id' => $absent->user_id, 'respondent_name' => 'Absen', 'status' => 'submitted']);
    expect($absent->refresh()->attendance())->toBe('tidak ikut ujian');

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    Livewire::actingAs($admin)
        ->test(PesertaRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewAssessmentSession::class])
        ->assertSee(['Tidak ikut ujian', 'Dari hasil ujian'])
        ->filterTable('attendance_status', 'tidak ikut ujian')
        ->assertSee('Absen')
        ->assertDontSee('Nilai Nol');
    $this->actingAs($admin)->get(AssessmentSessionResource::getUrl('view', ['record' => $session]))
        ->assertOk()
        ->assertSee('2 peserta tidak ikut ujian menurut hasil ujiannya.');
});

test('stored attendance excludes participants who missed the exam', function (): void {
    $people = [
        ['id_pengguna' => 9, 'nama' => 'Ikut', 'email' => 'ikut@example.test', 'nilai_ujian' => '82', 'hasil_ujian' => 'LULUS'],
        ['id_pengguna' => 10, 'nama' => 'Absen', 'email' => 'absen@example.test', 'nilai_ujian' => '{"skor":""}', 'hasil_ujian' => 'TIDAK LULUS'],
    ];
    $session = syncSchedule(['hadir_per_kegiatan' => 2], $people);
    expect($session->only(['registered_participants', 'present_participants', 'is_attendance_matched']))->toBe(['registered_participants' => 2, 'present_participants' => 1, 'is_attendance_matched' => false])
        ->and($session->report->attended)->toBe(2);

    // Data yang tersimpan sebelum koreksi ini diperbaiki oleh penarikan BAP, tanpa menarik ulang peserta.
    $session->update(['present_participants' => 2]);
    $refresh = fn (): array => app(MetabaseScheduleSyncService::class)->syncProctors([['id_jadwal' => 501, 'status' => 'APPROVED', 'pengawas_bap' => null, 'hadir_per_kegiatan' => 2]]);
    $refresh();
    expect($session->refresh()->present_participants)->toBe(1);

    $session->update(['present_participants' => 2, 'attendance_recorded_by' => UserFactory::new()->create()->id]);
    $refresh();
    expect($session->refresh()->present_participants)->toBe(2);

    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    Gate::before(fn (): bool => true);
    Livewire::actingAs($admin)->test(ListAssessmentSessionReports::class)->assertSee(['1 / 50%', 'Di PPSDM: 2']);
});

test('a passed participant without a score counts as present', function (): void {
    $people = fn (?string $score): array => [
        ['id_pengguna' => 9, 'nama' => 'Lulus Tanpa Skor', 'email' => 'lulus@example.test', 'nilai_ujian' => '{"skor":""}', 'hasil_ujian' => 'LULUS'],
        ['id_pengguna' => 10, 'nama' => 'Tidak Lulus', 'email' => 'tidak@example.test', 'nilai_ujian' => '{"skor":""}', 'hasil_ujian' => 'TIDAK LULUS'],
        ['id_pengguna' => 11, 'nama' => 'Skor Besar', 'email' => 'besar@example.test', 'nilai_ujian' => $score, 'hasil_ujian' => 'LULUS'],
    ];
    $attendance = fn (AssessmentSession $session): array => $session->participantMembers()->orderBy('external_id')->get()->sortBy(fn ($member): int => (int) $member->external_id)->map(fn ($member): ?string => $member->attendance())->values()->all();

    // Tanpa satu pun skor di kegiatan ini, TIDAK LULUS tidak membuktikan ketidakhadiran.
    $session = syncSchedule(['hadir_per_kegiatan' => 3], $people(null));
    expect($attendance($session))->toBe(['hadir', null, 'hadir'])->and($session->present_participants)->toBe(3);

    $session->update(['present_participants' => 0]);
    $session = syncSchedule(['hadir_per_kegiatan' => 3], $people(null));
    expect($session->present_participants)->toBe(3);

    $session = syncSchedule(['hadir_per_kegiatan' => 3], $people('{"skor":"350"}'));
    expect($attendance($session))->toBe(['hadir', 'tidak ikut ujian', 'hadir'])
        ->and($session->present_participants)->toBe(2)
        ->and($session->participantMembers()->max('exam_score'))->toEqual(350);
});

test('participant personal data is stored and one invalid column does not empty the others', function (): void {
    $details = ['nik' => '3300000000000001', 'handphone' => '0812000', 'gender' => 2, 'last_education' => 'S-1/Sarjana', 'employment' => 'PNS', 'nomor_ujian' => '112600001'];
    syncSchedule(participants: [
        ['id_pengguna' => 9, 'nama' => 'Lengkap', 'email' => 'lengkap@example.test', 'birth_date' => '1990-01-02', ...$details],
        ['id_pengguna' => 10, 'nama' => 'Tanggal Salah', 'email' => 'salah@example.test', 'birth_date' => '0000-00-00', ...$details, 'nomor_ujian' => '112600002'],
    ]);

    foreach (['lengkap@example.test' => ['1990-01-02', '112600001'], 'salah@example.test' => [null, '112600002']] as $email => [$birthDate, $examNumber]) {
        $user = User::query()->where('email', $email)->sole();
        expect($user->phone)->toBe('0812000')
            ->and($user->birth_date?->format('Y-m-d'))->toBe($birthDate)
            ->and($user->participantProfile->gender)->toBe(Gender::Female->value)
            ->and($user->participantProfile->only(['last_education', 'employment', 'exam_number']))->toBe(['last_education' => 'S-1/Sarjana', 'employment' => 'PNS', 'exam_number' => $examNumber]);
    }
});
