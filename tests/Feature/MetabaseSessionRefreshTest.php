<?php

declare(strict_types=1);

use App\Filament\Resources\AssessmentSessions\Pages\ViewAssessmentSession;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use App\Integrations\Metabase\Services\MetabaseSessionRefreshService;
use App\Models\AssessmentSession;
use Database\Factories\UserFactory;
use Database\Seeders\QuestionnaireMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    $this->seed(QuestionnaireMasterSeeder::class);
    $this->people = [501 => [refreshPerson(9, 'Budi Contoh'), refreshPerson(10, 'Sari Contoh')]];
    fakePpsdm([refreshRow()], $this->people);
    $this->session = app(MetabaseScheduleSyncService::class)->save(refreshRow())['session']->refresh();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function refreshRow(array $overrides = []): array
{
    return [
        'id_jadwal' => 501, 'id_kegiatan' => 9001, 'nama_sesi' => 'Pagi', 'penyelenggara' => 'Lembaga Contoh',
        'mulai' => '2026-12-19 08:00:00', 'selesai' => '2026-12-19 11:00:00', 'status' => 'APPROVED', 'jenis_tuk' => 'tuk_mandiri',
        'kode_skema' => 'TU01', 'nama_tuk' => 'Lab Contoh', 'alamat_tuk' => 'Jl. Contoh 1', 'peserta_terdaftar' => 2, 'jumlah_sesi' => 1,
        'pengawas_penugasan' => null, 'pengawas_bap' => null, 'bap_id' => null, 'hadir_per_kegiatan' => null, ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function refreshPerson(int $id, string $name, array $overrides = []): array
{
    return ['id_pengguna' => $id, 'nama' => $name, 'email' => "p{$id}@example.test", 'nip' => null, 'nik' => null, 'instansi' => null, 'nilai_ujian' => null, 'hasil_ujian' => null, ...$overrides];
}

/**
 * Tiruan Metabase yang menyaring jadwal menurut rentang tanggal, seperti question aslinya.
 *
 * @param  list<array<string, mixed>>  $schedules
 * @param  array<int, list<array<string, mixed>>>  $participants  per ID jadwal
 */
function fakePpsdm(array $schedules, array $participants): void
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
        'metabase.test/api/card/22/query' => function (Request $request) use ($participants, $respond) {
            $id = $request['parameters'][0]['value'][0];

            return isset($participants[$id]) ? $respond(array_map(fn (array $person): array => ['id_jadwal' => $id, ...$person], $participants[$id])) : Http::response([], 500);
        },
    ]);
}

function refreshSession(AssessmentSession $session): array
{
    return app(MetabaseSessionRefreshService::class)->refresh($session);
}

test('everything that belongs to the exam follows metabase', function (): void {
    $this->session->update(['location_detail' => 'Lantai 3']);
    $this->session->sessionMembers()->create(['full_name' => 'Pengawas Manual', 'role' => 'pengawas']);
    fakePpsdm([refreshRow([
        'nama_tuk' => 'Lab Baru', 'pengawas_penugasan' => '80|satu@example.test|Pengawas Satu', 'bap_id' => 7, 'hadir_per_kegiatan' => 1,
    ])], [501 => [refreshPerson(9, 'Budi Contoh', ['nilai_ujian' => '80', 'hasil_ujian' => 'LULUS']), refreshPerson(11, 'Tono Baru')]]);

    $result = refreshSession($this->session);
    $session = $this->session->fresh();

    expect($result)->toBe(['changes' => ['data kegiatan', 'BAP', 'peserta (1 baru, 1 dihapus, 1 diperbarui)', 'pengawas (1 baru)'], 'missing' => 0, 'without_account' => 0])
        ->and($session->location)->toBe('Lab Baru, Jl. Contoh 1')
        ->and($session->location_detail)->toBe('Lantai 3')
        ->and($session->participantMembers()->orderBy('id')->pluck('exam_result', 'full_name')->all())->toBe(['Budi Contoh' => 'LULUS', 'Tono Baru' => null])
        ->and($session->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->all())->toBe(['Pengawas Manual', 'Pengawas Satu'])
        ->and($session->report->attended)->toBe(1);
});

test('only this exam is touched and unchanged data reports nothing', function (): void {
    $other = refreshRow(['id_jadwal' => 777, 'id_kegiatan' => 9777, 'penyelenggara' => 'Lembaga Lain']);
    fakePpsdm([refreshRow(), $other], $this->people);

    expect(refreshSession($this->session)['changes'])->toBe([])
        ->and(AssessmentSession::query()->count())->toBe(1);
});

test('a session added to the same activity joins the exam', function (): void {
    $afternoon = refreshRow(['id_jadwal' => 502, 'nama_sesi' => 'Siang', 'mulai' => '2026-12-19 13:00:00', 'selesai' => '2026-12-19 15:00:00', 'peserta_terdaftar' => 1]);
    fakePpsdm([refreshRow(), $afternoon, [...$afternoon, 'id_jadwal' => 503, 'status' => 'DRAFT']], $this->people + [502 => [refreshPerson(12, 'Peserta Siang')]]);

    expect(refreshSession($this->session)['changes'])->toContain('sesi ujian (1 baru)', 'peserta (1 baru)')
        ->and($this->session->slots()->pluck('name')->all())->toBe(['Pagi', 'Siang']);
});

test('a rescheduled exam is found around its old date', function (): void {
    fakePpsdm([refreshRow(['mulai' => '2026-12-28 08:00:00', 'selesai' => '2026-12-28 11:00:00'])], $this->people);

    refreshSession($this->session);

    expect($this->session->fresh()->starts_at->toDateString())->toBe('2026-12-28');
});

test('nothing changes when the exam is gone from metabase', function (): void {
    fakePpsdm([], []);

    expect(fn () => refreshSession($this->session))->toThrow(MetabaseSyncException::class, 'tidak ditemukan')
        ->and($this->session->fresh()->only(['status', 'name']))->toBe(['status' => 'open', 'name' => 'Lembaga Contoh'])
        ->and($this->session->participantMembers()->count())->toBe(2);
});

test('a failure halfway says how much was already updated', function (): void {
    $afternoon = refreshRow(['id_jadwal' => 502, 'nama_sesi' => 'Siang', 'peserta_terdaftar' => 1]);
    fakePpsdm([refreshRow(), $afternoon], $this->people);

    expect(fn () => refreshSession($this->session))->toThrow(MetabaseSyncException::class, '1 dari 2 sesi sudah diperbarui');
});

test('the detail page offers the sync to super admins for metabase exams only', function (): void {
    Gate::before(fn (): bool => true);
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin);
    fakePpsdm([refreshRow(['nama_tuk' => 'Lab Baru'])], $this->people);

    Livewire::test(ViewAssessmentSession::class, ['record' => $this->session->id])
        ->callAction('sync_metabase')
        ->assertNotified('Data ujian diperbarui')
        ->assertRedirect();
    Livewire::test(ViewAssessmentSession::class, ['record' => $this->session->id])
        ->callAction('sync_metabase')
        ->assertNoRedirect();

    $manual = AssessmentSession::query()->create(['name' => 'Manual', 'delivery_mode' => 'tuk_mandiri', 'status' => 'open']);
    Livewire::test(ViewAssessmentSession::class, ['record' => $manual->id])->assertActionHidden('sync_metabase');

    $admin->syncRoles([Role::findOrCreate('admin', 'web')]);
    Livewire::test(ViewAssessmentSession::class, ['record' => $this->session->id])->assertActionHidden('sync_metabase');
});
