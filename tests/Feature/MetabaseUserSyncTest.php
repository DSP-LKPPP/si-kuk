<?php

declare(strict_types=1);

use App\Filament\Pages\Monitoring\MetabaseTestPage;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Services\MetabaseUserSyncService;
use App\Models\ParticipantProfile;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function metabaseRow(array $overrides = []): array
{
    return [
        'id' => 1001,
        'name' => 'Budi Contoh',
        'birth_date' => '1990-05-17',
        'handphone' => '081200000000',
        'email' => 'Budi@Example.test',
        'gender' => 1,
        'nip' => '',
        'nik' => '0000000000000001',
        'nrp' => null,
        'last_education' => 'S-1/Sarjana',
        'exam_number' => '012345678',
        'employment' => 'Swasta',
        'institution' => 'Instansi Contoh',
        ...$overrides,
    ];
}

function syncMetabaseRow(array $overrides = []): array
{
    return app(MetabaseUserSyncService::class)->sync(metabaseRow($overrides));
}

test('an unknown user is created with a profile and mapping', function () {
    $result = syncMetabaseRow();
    $user = $result['user']->refresh();

    expect($result['created'])->toBeTrue()
        ->and($user->email)->toBe('budi@example.test')
        ->and($user->birth_date->toDateString())->toBe('1990-05-17')
        ->and($user->phone)->toBe('081200000000')
        ->and($user->identity_number)->toBe('0000000000000001')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->getRoleNames()->all())->toBe(['peserta'])
        ->and($user->participantProfile->nip)->toBeNull()
        ->and($user->participantProfile->exam_number)->toBe('012345678')
        ->and($user->participantProfile->gender)->toBe(1);
    $this->assertDatabaseHas('api_user_mappings', ['user_id' => $user->id, 'external_id' => '1001']);
    $this->assertDatabaseHas('api_sync_logs', ['status' => 'success', 'actors_synced' => 1]);
});

test('metabase replaces local personal data but never access data', function () {
    Role::findOrCreate('pengawas', 'web');
    $user = UserFactory::new()->create([
        'name' => 'Nama Lokal',
        'email' => 'budi@example.test',
        'password' => 'PasswordLama#1',
        'phone' => '0899',
    ]);
    $user->assignRole('pengawas');

    $result = syncMetabaseRow();
    $user->refresh();

    expect($result['created'])->toBeFalse()
        ->and($result['changed'])->toContain('name', 'phone', 'institution')
        ->and($user->name)->toBe('Budi Contoh')
        ->and($user->phone)->toBe('081200000000')
        ->and($user->institution)->toBe('Instansi Contoh')
        ->and(Hash::check('PasswordLama#1', $user->password))->toBeTrue()
        ->and($user->getRoleNames()->all())->toBe(['pengawas']);
});

test('values that are empty in metabase do not erase local data', function () {
    syncMetabaseRow();
    $result = syncMetabaseRow(['handphone' => '', 'institution' => null]);

    expect($result['changed'])->toBe([])
        ->and($result['user']->refresh()->phone)->toBe('081200000000')
        ->and($result['user']->institution)->toBe('Instansi Contoh');
});

test('a source email used by another local account is rejected', function () {
    syncMetabaseRow();
    UserFactory::new()->create(['email' => 'terpakai@example.test']);

    expect(fn () => syncMetabaseRow(['email' => 'terpakai@example.test']))
        ->toThrow(MetabaseSyncException::class, 'Email dari Metabase sudah dipakai akun lokal lain.');
    $this->assertDatabaseHas('users', ['email' => 'budi@example.test']);
});

test('syncing twice follows a changed source email without creating duplicates', function () {
    syncMetabaseRow();
    $result = syncMetabaseRow(['email' => 'baru@example.test']);

    expect($result['created'])->toBeFalse()
        ->and($result['changed'])->toBe(['email']);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('participant_profiles', 1);
    $this->assertDatabaseCount('api_user_mappings', 1);
    $this->assertDatabaseHas('users', ['email' => 'baru@example.test', 'email_verified_at' => null]);
});

test('invalid or conflicting data is rejected without saving anything or logging personal data', function (array $overrides, string $message) {
    ParticipantProfile::factory()->create(['exam_number' => '999']);

    expect(fn () => syncMetabaseRow($overrides))->toThrow(MetabaseSyncException::class, $message);

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('api_user_mappings', 0);
    $this->assertDatabaseHas('api_sync_logs', ['status' => 'failed', 'message' => $message]);
})->with([
    'no email' => [['email' => null], 'Data Metabase tidak valid pada kolom: email.'],
    'impossible birth date' => [['birth_date' => '0000-00-00'], 'Data Metabase tidak valid pada kolom: birth_date.'],
    'exam number of another profile' => [['exam_number' => '999'], 'Nomor ujian sudah dipakai profil lain di database lokal.'],
]);

test('an account linked to another metabase id is not relinked', function () {
    syncMetabaseRow();

    expect(fn () => syncMetabaseRow(['id' => 2002]))
        ->toThrow(MetabaseSyncException::class, 'Akun lokal dengan email ini sudah terhubung ke ID Metabase lain.');
});

test('a metabase id equal to a local user id never touches that local user', function () {
    $localUser = UserFactory::new()->create(['name' => 'Akun Lokal']);

    $result = syncMetabaseRow(['id' => $localUser->id]);

    expect($result['created'])->toBeTrue()
        ->and($result['user']->id)->not->toBe($localUser->id)
        ->and($localUser->refresh()->name)->toBe('Akun Lokal')
        ->and($localUser->metabaseMapping)->toBeNull();
    $this->assertDatabaseHas('api_user_mappings', ['external_id' => (string) $localUser->id, 'user_id' => $result['user']->id]);
});

test('an admin account is never linked by email', function (string $role, string $status) {
    $admin = UserFactory::new()->create(['name' => 'Admin Lokal', 'email' => 'budi@example.test', 'account_status' => $status]);
    $admin->assignRole(Role::findOrCreate($role, 'web'));

    expect(fn () => syncMetabaseRow())
        ->toThrow(MetabaseSyncException::class, 'Email ini milik akun admin. Akun admin tidak dihubungkan ke Metabase.');

    expect($admin->refresh()->name)->toBe('Admin Lokal');
    $this->assertDatabaseCount('api_user_mappings', 0);
    $this->assertDatabaseCount('participant_profiles', 0);
})->with([
    'super admin' => ['super_admin', 'approved'],
    'suspended operator' => ['pengelola', 'suspended'],
]);

test('a linked user who became an admin keeps the local login email', function () {
    $user = syncMetabaseRow()['user'];
    $user->assignRole(Role::findOrCreate('admin', 'web'));

    syncMetabaseRow(['email' => 'baru@example.test', 'institution' => 'Instansi Baru']);

    expect($user->refresh()->email)->toBe('budi@example.test')
        ->and($user->institution)->toBe('Instansi Baru');
});

test('the save button stores the fetched data without another request', function () {
    config([
        'integrations.metabase.base_url' => 'https://metabase.test',
        'integrations.metabase.api_key' => 'mb_secret',
        'integrations.metabase.supervisor_card_id' => 12,
    ]);
    $row = metabaseRow();
    Http::preventStrayRequests();
    Http::fake(['metabase.test/*' => Http::response([
        'status' => 'completed',
        'data' => ['cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($row)), 'rows' => [array_values($row)]],
    ], 202)]);
    Role::findOrCreate('super_admin', 'web');
    $admin = UserFactory::new()->create(['account_status' => 'approved']);
    $admin->assignRole('super_admin');

    Livewire::actingAs($admin)
        ->test(MetabaseTestPage::class)
        ->assertActionHidden('save_supervisor')
        ->callAction('fetch_supervisor')
        ->assertActionVisible('save_supervisor')
        ->callAction('save_supervisor')
        ->assertNotified('Akun baru dibuat dan data disimpan');

    Http::assertSentCount(1);
    expect(User::query()->where('email', 'budi@example.test')->exists())->toBeTrue();
    $this->assertDatabaseHas('api_sync_logs', ['triggered_by' => $admin->id, 'status' => 'success']);
});
