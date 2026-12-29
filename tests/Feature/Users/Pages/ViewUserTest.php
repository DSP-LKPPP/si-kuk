<?php

declare(strict_types=1);

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Integrations\Metabase\Services\MetabaseUserSyncService;
use App\Models\User;
use Database\Factories\UserFactory;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'integrations.metabase.base_url' => 'https://metabase.test',
        'integrations.metabase.api_key' => 'mb_secret',
        'integrations.metabase.supervisor_card_id' => 12,
    ]);
    Http::preventStrayRequests();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function linkedUserRow(array $overrides = []): array
{
    return [
        'id' => 1001,
        'name' => 'Budi Contoh',
        'birth_date' => '1990-05-17',
        'handphone' => '081200000000',
        'email' => 'budi@example.test',
        'gender' => 1,
        'nip' => null,
        'nik' => '3174000000001234',
        'nrp' => null,
        'last_education' => 'S-1/Sarjana',
        'exam_number' => '012345678',
        'employment' => 'Swasta',
        'institution' => 'Instansi Contoh',
        ...$overrides,
    ];
}

function linkedUser(): User
{
    return app(MetabaseUserSyncService::class)->sync(linkedUserRow())['user']->refresh();
}

/**
 * @param  array<string, mixed>  $row
 */
function fakeMetabaseUser(array $row): void
{
    Http::fake(['metabase.test/api/card/12/query' => Http::response([
        'status' => 'completed',
        'data' => ['cols' => array_map(fn (string $name): array => ['name' => $name], array_keys($row)), 'rows' => [array_values($row)]],
    ], 202)]);
}

/**
 * @param  list<string>  $abilities
 */
function userManager(string $role, array $abilities = ['ViewAny', 'View', 'Update']): User
{
    $manager = UserFactory::new()->create(['account_status' => 'approved']);
    $manager->assignRole(Role::findOrCreate($role, 'web'));
    $manager->givePermissionTo(array_map(fn (string $ability) => Permission::findOrCreate("{$ability}:User", 'web'), $abilities));

    return $manager;
}

test('the detail page shows every synced field and masks identity numbers outside super admin', function (): void {
    $user = linkedUser();

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->assertOk()
        ->assertSee(['Budi Contoh', 'Laki-laki', '17 Mei 1990', 'budi@example.test', '081200000000', '3174000000001234', '012345678', 'S-1/Sarjana', 'Swasta', 'Instansi Contoh', '1001']);

    Livewire::actingAs(userManager('admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->assertSee('************1234')
        ->assertDontSee('3174000000001234');
});

test('sync requests exactly the linked metabase user and refreshes the page', function (): void {
    $user = linkedUser();
    fakeMetabaseUser(linkedUserRow(['institution' => 'Instansi Baru']));

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->callAction('sync_metabase')
        ->assertNotified(Notification::make()->success()->title('1 data diperbarui')->body('Berubah: instansi.'))
        ->assertSee('Instansi Baru')
        ->callAction('sync_metabase');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['ignore_cache'] === true
        && $request['parameters'] === [[
            'type' => 'number/=',
            'target' => ['variable', ['template-tag', 'user_id']],
            'value' => [1001],
        ]]);
    expect($user->refresh()->institution)->toBe('Instansi Baru');
});

test('sync says so when nothing changed', function (): void {
    $user = linkedUser();
    fakeMetabaseUser(linkedUserRow());

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->callAction('sync_metabase')
        ->assertNotified(Notification::make()->success()->title('Tidak ada perubahan')->body('Data di aplikasi sudah sama dengan Metabase.'));
});

test('sync explains that the question has no user variable yet', function (): void {
    $user = linkedUser();
    Http::fake(['metabase.test/api/card/12/query' => Http::response([
        'message' => 'Invalid parameter: Card 12 does not have a template tag named "user_id".',
    ], 500)]);

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->callAction('sync_metabase')
        ->assertNotified(Notification::make()
            ->danger()
            ->title('Sync gagal, data tidak berubah')
            ->body('Question di Metabase belum memakai variabel {{user_id}}, jadi belum bisa mengambil pengguna tertentu. Ganti ID di SQL question menjadi {{user_id}} bertipe Number.')
            ->persistent());

    $this->assertDatabaseHas('api_request_logs', ['status_code' => 500, 'error_type' => 'missing_variable']);
});

test('a response for another person never overwrites the account', function (): void {
    $user = linkedUser();
    fakeMetabaseUser(linkedUserRow(['id' => 2002, 'name' => 'Orang Lain']));

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $user->id])
        ->callAction('sync_metabase')
        ->assertNotified('Sync gagal, data tidak berubah');

    expect($user->refresh()->name)->toBe('Budi Contoh');
    $this->assertDatabaseHas('api_request_logs', ['outcome' => 'failed', 'error_type' => 'user_mismatch']);
});

test('sync is hidden for local accounts and for viewers without update access', function (): void {
    $localUser = UserFactory::new()->create(['account_status' => 'approved']);

    Livewire::actingAs(userManager('super_admin'))
        ->test(ViewUser::class, ['record' => $localUser->id])
        ->assertActionHidden('sync_metabase');

    Livewire::actingAs(userManager('admin', ['ViewAny', 'View']))
        ->test(ViewUser::class, ['record' => linkedUser()->id])
        ->assertActionHidden('sync_metabase');
});

test('editing a linked account changes access only', function (): void {
    $user = linkedUser();

    Livewire::actingAs(userManager('super_admin'))
        ->test(EditUser::class, ['record' => $user->id])
        ->assertFormFieldHidden('name')
        ->assertFormFieldHidden('email')
        ->assertFormFieldVisible('account_status')
        ->set('data.name', 'Nama Diubah')
        ->fillForm(['account_status' => 'suspended'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->only(['name', 'account_status']))->toBe(['name' => 'Budi Contoh', 'account_status' => 'suspended']);
});

test('a local account can still be edited in full', function (): void {
    $user = UserFactory::new()->create(['account_status' => 'approved']);

    Livewire::actingAs(userManager('super_admin'))
        ->test(EditUser::class, ['record' => $user->id])
        ->fillForm(['name' => 'Nama Diubah'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->name)->toBe('Nama Diubah');
});

test('a linked participant sees a read only profile and cannot update it', function (): void {
    $user = linkedUser();
    $user->forceFill(['terms_accepted_at' => now()])->save();

    $this->actingAs($user)
        ->put(route('portal.profile.update'), ['name' => 'Nama Diubah', 'email' => 'budi@example.test'])
        ->assertRedirect(route('home', ['tab' => 'profil']));

    expect($user->refresh()->name)->toBe('Budi Contoh');
    $this->get(route('home', ['tab' => 'profil']))
        ->assertOk()
        ->assertSee('Instansi Contoh')
        ->assertSee('Ganti password')
        ->assertDontSee('data-profile-form', false)
        ->assertDontSee('3174000000001234');
});
