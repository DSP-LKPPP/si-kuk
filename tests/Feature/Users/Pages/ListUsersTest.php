<?php

declare(strict_types=1);

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('user filters show compact matching records and their context', function (): void {
    $this->travelTo('2026-06-10 12:00:00');

    $admin = User::query()->create([
        'name' => 'Admin Pengguna',
        'email' => 'users-list-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:User',
        'guard_name' => 'web',
    ]));

    $stakeholderRole = Role::query()->create([
        'name' => 'pimpinan',
        'guard_name' => 'web',
    ]);

    $createUser = function (string $name, string $email, string $status, string $createdAt, ?Role $role = null): User {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'account_status' => $status,
        ]);
        $user->created_at = $createdAt;
        $user->saveQuietly();

        if ($role instanceof Role) {
            $user->assignRole($role);
        }

        return $user->refresh();
    };

    $matchingUser = $createUser('Stakeholder Sesuai', 'matching-user@example.test', 'approved', '2026-06-07 10:00:00', $stakeholderRole);
    $pendingUser = $createUser('Pengguna Menunggu', 'pending-user@example.test', 'pending', '2026-06-08 10:00:00', $stakeholderRole);
    $differentRole = $createUser('Pengguna Admin', 'different-role@example.test', 'approved', '2026-06-08 10:00:00');
    $beforeDateRange = $createUser('Pengguna Lama', 'before-range@example.test', 'approved', '2026-06-04 10:00:00', $stakeholderRole);
    $afterDateRange = $createUser('Pengguna Baru', 'after-range@example.test', 'approved', '2026-06-11 10:00:00', $stakeholderRole);

    $page = Livewire::actingAs($admin)
        ->test(ListUsers::class)
        ->assertOk()
        ->assertSee('Panduan')
        ->assertTableColumnExists('identity_number')
        ->assertTableColumnExists('institution')
        ->filterTable('account_status', 'approved')
        ->filterTable('role', (string) $stakeholderRole->getKey())
        ->filterTable('created_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingUser])
        ->assertCanNotSeeTableRecords([$pendingUser, $differentRole, $beforeDateRange, $afterDateRange])
        ->assertSeeText('Pengguna · Hasil Filter')
        ->assertSeeText('Status akun: Disetujui')
        ->assertSeeText('Peran: Stakeholder')
        ->assertSeeText('Tanggal dibuat: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(4);
});

test('identity numbers are masked outside the super admin user table', function (): void {
    $viewUsersPermission = Permission::query()->create([
        'name' => 'ViewAny:User',
        'guard_name' => 'web',
    ]);
    $createUsersPermission = Permission::query()->create([
        'name' => 'Create:User',
        'guard_name' => 'web',
    ]);
    $adminRole = Role::query()->create([
        'name' => 'admin',
        'guard_name' => 'web',
    ]);
    $superAdminRole = Role::query()->create([
        'name' => 'super_admin',
        'guard_name' => 'web',
    ]);

    $admin = User::query()->create([
        'name' => 'Admin Operasional',
        'email' => 'operational-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->assignRole($adminRole);
    $admin->givePermissionTo([$viewUsersPermission, $createUsersPermission]);

    $superAdmin = User::query()->create([
        'name' => 'Super Admin',
        'email' => 'super-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $superAdmin->assignRole($superAdminRole);
    $superAdmin->givePermissionTo([$viewUsersPermission, $createUsersPermission]);

    $managedUser = User::query()->create([
        'name' => 'Pengguna Dikelola',
        'email' => 'managed-user@example.test',
        'identity_number' => '317400001234',
        'password' => 'password',
        'account_status' => 'approved',
    ]);

    Livewire::actingAs($admin)
        ->test(ListUsers::class)
        ->assertTableColumnStateSet('identity_number', '********1234', $managedUser);

    Livewire::actingAs($superAdmin)
        ->test(ListUsers::class)
        ->assertTableColumnStateSet('identity_number', '317400001234', $managedUser);

    Livewire::actingAs($admin)
        ->test(CreateUser::class)
        ->assertFormFieldDoesNotExist('identity_number');

    Livewire::actingAs($superAdmin)
        ->test(CreateUser::class)
        ->assertFormFieldExists('identity_number');
});

test('the top tabs follow the roles and count users matching the active filters', function (): void {
    foreach (['super_admin', 'pengawas', 'peserta', 'pelaksana'] as $roleName) {
        Role::query()->create(['name' => $roleName, 'guard_name' => 'web']);
    }

    $createUser = function (string $email, array $roles, string $status = 'approved'): User {
        $user = User::query()->create(['name' => $email, 'email' => $email, 'password' => 'password', 'account_status' => $status]);

        return $user->assignRole($roles);
    };
    $admin = $createUser('admin@example.test', ['super_admin']);
    $admin->givePermissionTo(Permission::query()->create(['name' => 'ViewAny:User', 'guard_name' => 'web']));
    $participant = $createUser('peserta@example.test', ['peserta']);
    $pendingParticipant = $createUser('menunggu@example.test', ['peserta'], 'pending');
    $participantAndProctor = $createUser('ganda@example.test', ['peserta', 'pengawas']);

    $page = Livewire::actingAs($admin)->test(ListUsers::class)
        ->set('activeTab', 'peran-peserta')
        ->assertCanSeeTableRecords([$participant, $pendingParticipant, $participantAndProctor])
        ->assertCanNotSeeTableRecords([$admin])
        ->assertSeeText('Pengguna · Peserta');
    $badges = fn ($page): array => collect($page->instance()->getCachedTabs())
        ->mapWithKeys(fn ($tab): array => [$tab->getLabel() => $tab->getBadge()])
        ->all();

    expect($badges($page))->toBe(['Semua' => '4', 'Peserta' => '3', 'Penyelenggara' => '0', 'Pengawas' => '1', 'Super Admin' => '1']);

    $page->filterTable('account_status', 'pending');
    expect($badges($page))->toBe(['Semua' => '1', 'Peserta' => '1', 'Penyelenggara' => '0', 'Pengawas' => '0', 'Super Admin' => '0']);

    $withoutRole = $createUser('tanpa@example.test', []);
    Livewire::actingAs($admin)->test(ListUsers::class)
        ->set('activeTab', 'tanpa-peran')
        ->assertCanSeeTableRecords([$withoutRole])
        ->assertCanNotSeeTableRecords([$admin, $participant]);
});
