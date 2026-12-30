<?php

declare(strict_types=1);

use App\Filament\Pages\Monitoring\MetabaseSchedulePage;
use App\Models\AssessmentSession;
use App\Models\User;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'integrations.metabase.base_url' => 'https://metabase.test',
        'integrations.metabase.api_key' => 'mb_secret',
        'integrations.metabase.schedule_card_id' => 21,
        'integrations.metabase.supervisor_card_id' => null,
        'integrations.metabase.schedule_participants_card_id' => 22,
        'integrations.metabase.proctors_card_id' => null,
    ]);
    Http::preventStrayRequests();
});

function scheduleTester(string $role = 'super_admin'): User
{
    $user = UserFactory::new()->create(['account_status' => 'approved']);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function metabaseRows(array $rows): array
{
    return ['status' => 'completed', 'data' => [
        'cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($rows[0] ?? [])),
        'rows' => array_map(array_values(...), $rows),
    ]];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function scheduleRow(array $overrides = []): array
{
    return [
        'id_jadwal' => 501, 'nama_sesi' => 'Sesi Pagi', 'penyelenggara' => 'Lembaga Contoh',
        'mulai' => '2026-12-19 08:00:00', 'selesai' => '2026-12-19 11:00:00', 'status' => 'APPROVED',
        'jenis_tuk' => 'tuk_mandiri', 'kode_skema' => 'TU01', 'nama_skema' => 'Uji Kompetensi Level-1', 'jumlah_sesi' => 1, 'hadir_per_kegiatan' => null, 'nama_tuk' => 'Lab Contoh', 'alamat_tuk' => 'Jl. Contoh 1',
        'kuota' => 12, 'peserta_terdaftar' => 1, 'kolom_lain' => 'rahasia-lain',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function scheduleParticipantRow(array $overrides = []): array
{
    return ['id_jadwal' => 501, 'id_pengguna' => 9, 'nama' => 'Budi Contoh', 'email' => 'budi@example.test', 'nip' => null, 'nik' => '1234', 'instansi' => 'Dinas Contoh', ...$overrides];
}

const DECEMBER_RANGE = ['from' => '2026-12-01', 'until' => '2026-12-31'];

test('schedules and their participants are shown without saving anything', function (): void {
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([scheduleRow()]), 202),
        'metabase.test/api/card/22/query' => Http::response(metabaseRows([scheduleParticipantRow()]), 202),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertHasNoFormErrors([], 'rangeForm')
        ->assertNotified('1 jadwal ditemukan')
        ->assertSee(['Lembaga Contoh', 'Sesi Pagi', 'Lab Contoh', '1 / 12'])
        ->assertDontSee('rahasia-lain')
        ->mountTableAction('view_participants', '501')
        ->assertMountedActionModalSee(['1 peserta, sesuai jumlah terdaftar', 'Budi Contoh', 'Dinas Contoh']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/card/21/')
        && array_column($request['parameters'], 'value') === ['2026-12-01', '2026-12-31']);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/card/22/')
        && $request['parameters'][0]['value'] === [501]);
    $this->assertDatabaseCount('assessment_sessions', 0);
    $this->assertDatabaseCount('users', 1);
});

test('a participant count that differs from the schedule is reported', function (): void {
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([scheduleRow(['peserta_terdaftar' => 3])]), 202),
        'metabase.test/api/card/22/query' => Http::response(metabaseRows([scheduleParticipantRow()]), 202),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->mountTableAction('view_participants', '501')
        ->assertMountedActionModalSee('1 peserta, tetapi yang terdaftar 3');
});

test('unusable schedule responses are rejected', function (array $body, int $status, string $errorType): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response($body, $status)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertNotified('Gagal mengambil data')
        ->assertSet('schedules', null);

    $this->assertDatabaseHas('api_request_logs', ['outcome' => 'failed', 'error_type' => $errorType]);
})->with([
    'possibly truncated' => [fn (): array => metabaseRows(array_fill(0, 2000, scheduleRow())), 202, 'too_many_rows'],
    'swapped question number' => [fn (): array => metabaseRows([['id' => 1]]), 202, 'missing_column'],
    'missing variable' => [['message' => 'Card 21 does not have a template tag named "dari".'], 500, 'missing_variable'],
]);

test('participants of another schedule are rejected', function (): void {
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([scheduleRow()]), 202),
        'metabase.test/api/card/22/query' => Http::response(metabaseRows([scheduleParticipantRow(['id_jadwal' => 777])]), 202),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->mountTableAction('view_participants', '501')
        ->assertNotified('Gagal mengambil data')
        ->assertTableActionNotMounted('view_participants')
        ->assertSet('participants', []);
});

test('a range longer than 31 days is refused before any request', function (): void {
    Http::fake(['metabase.test/*' => Http::response([], 500)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(['from' => '2026-12-01', 'until' => '2027-01-01'], 'rangeForm')
        ->call('fetchSchedules')
        ->assertHasFormErrors(['until'], 'rangeForm');

    Http::assertNothingSent();
});

test('the page asks for question numbers until they are configured', function (): void {
    config(['integrations.metabase.schedule_card_id' => null]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->assertSee('METABASE_SCHEDULE_CARD_ID');
});

test('only super admins can open the schedule page', function (): void {
    $this->actingAs(scheduleTester('admin'))
        ->get(MetabaseSchedulePage::getUrl())
        ->assertForbidden();
});

test('schedules are grouped by whether they can be stored', function (): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response(metabaseRows([
        scheduleRow(),
        scheduleRow(['id_jadwal' => 502, 'penyelenggara' => 'Tanpa TUK', 'jenis_tuk' => '']),
        scheduleRow(['id_jadwal' => 503, 'penyelenggara' => 'Skema Asing', 'kode_skema' => 'XX99']),
        scheduleRow(['id_jadwal' => 504, 'penyelenggara' => 'Batal', 'status' => 'CANCELED']),
    ]), 202)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertSee(['Jenis TUK kosong atau tidak dikenal', 'Skema ujian kosong atau tidak dikenal', 'Dibatalkan di Metabase'])
        ->call('filterByState', 'blocked')
        ->assertSee(['Tanpa TUK', 'Skema Asing', 'Batal'])
        ->assertDontSee('Lembaga Contoh')
        ->call('filterByState', 'ready')
        ->searchTable('lab contoh')
        ->assertSee('Lembaga Contoh')
        ->assertDontSee('Tanpa TUK');
});

test('a question without the scheme column explains what is missing', function (): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response(metabaseRows([
        array_diff_key(scheduleRow(), ['kode_skema' => null, 'nama_skema' => null]),
    ]), 202)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertSee(['skema ujian belum dikirim', 'Question belum mengirim kode_skema']);
});

test('all ready schedules are stored one request at a time and failures are listed', function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([
            scheduleRow(),
            scheduleRow(['id_jadwal' => 502]),
            scheduleRow(['id_jadwal' => 503, 'jenis_tuk' => null]),
        ]), 202),
        'metabase.test/api/card/22/query' => Http::sequence()
            ->push(metabaseRows([scheduleParticipantRow()]), 202)
            ->push(metabaseRows([]), 202),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->callAction('saveAllReady')
        ->assertDispatched('metabase-saving-started', total: 2)
        ->call('saveNext')
        ->assertReturned(['done' => 1, 'total' => 2, 'failed' => 0, 'finished' => false])
        ->call('saveNext')
        ->assertReturned(['done' => 2, 'total' => 2, 'failed' => 1, 'finished' => true])
        ->assertNotified('1 jadwal tersimpan, 1 gagal')
        ->assertSee(['Tersimpan', 'daftar pesertanya kosong']);

    expect(AssessmentSession::query()->count())->toBe(1);
});

test('only selected schedules that are ready are queued', function (): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response(metabaseRows([
        scheduleRow(),
        scheduleRow(['id_jadwal' => 502]),
        scheduleRow(['id_jadwal' => 503, 'jenis_tuk' => null]),
    ]), 202)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->callTableBulkAction('save_selected', ['501', '503'])
        ->assertSet('saveQueue', ['501']);
});

test('saving one session also queues the other sessions of the same activity', function (): void {
    Http::fake(['metabase.test/api/card/21/query' => Http::response(metabaseRows([
        [...scheduleRow(), 'id_kegiatan' => 9001],
        [...scheduleRow(['id_jadwal' => 502]), 'id_kegiatan' => 9001],
        [...scheduleRow(['id_jadwal' => 503]), 'id_kegiatan' => 9002],
        [...scheduleRow(['id_jadwal' => 504]), 'id_kegiatan' => null],
    ]), 202)]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->callTableAction('save', '501')
        ->assertSet('saveQueue', ['501', '502']);
});

test('saving stops after three failures in a row', function (): void {
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows(array_map(fn (int $id): array => scheduleRow(['id_jadwal' => $id]), range(1, 5))), 202),
        'metabase.test/api/card/22/query' => Http::response([], 500),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->callAction('saveAllReady')
        ->call('saveNext')
        ->call('saveNext')
        ->call('saveNext')
        ->assertSet('saveQueue', [])
        ->assertNotified('0 jadwal tersimpan, 3 gagal');

    Http::assertSentCount(4);
});

test('stored schedules can all be refreshed and report new accounts', function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([scheduleRow()]), 202),
        'metabase.test/api/card/22/query' => Http::response(metabaseRows([scheduleParticipantRow()]), 202),
    ]);

    Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertSee('Akun penyelenggara belum dikirim')
        ->callAction('saveAllReady')
        ->call('saveNext')
        ->assertSet('accountsCreated', 1)
        ->callAction('updateAllStored')
        ->call('saveNext')
        ->assertSet('accountsCreated', 0)
        ->assertNotified('1 jadwal tersimpan');

    expect(AssessmentSession::query()->count())->toBe(1);
});

test('proctors of stored schedules are filled from the fetched assignment', function (): void {
    $this->seed(QuestionnaireMasterSeeder::class);
    Http::fake([
        'metabase.test/api/card/21/query' => Http::response(metabaseRows([[...scheduleRow(), 'pengawas_penugasan' => '80|awas@example.test|Pengawas Satu', 'pengawas_bap' => '||Nama BAP']]), 202),
        'metabase.test/api/card/22/query' => Http::response(metabaseRows([scheduleParticipantRow()]), 202),
    ]);

    $page = Livewire::actingAs(scheduleTester())
        ->test(MetabaseSchedulePage::class)
        ->fillForm(DECEMBER_RANGE, 'rangeForm')
        ->call('fetchSchedules')
        ->assertSee('Pengawas Satu')
        ->assertSee('Dari penugasan')
        ->assertDontSee('Nama BAP')
        ->assertDontSee('Penugasan pengawas belum dikirim')
        ->callAction('saveAllReady')
        ->call('saveNext');
    AssessmentSession::query()->sole()->sessionMembers()->where('role', 'pengawas')->delete();

    $page->callAction('syncProctors')->assertNotified('Pengawas terisi di 1 kegiatan');

    expect(AssessmentSession::query()->sole()->staff('pengawas')->sole()->email)->toBe('awas@example.test');
    Http::assertSentCount(2);
});
