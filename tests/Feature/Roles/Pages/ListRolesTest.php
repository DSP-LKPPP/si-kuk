<?php

declare(strict_types=1);

use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('role filters show matching records and their context', function (): void {
    $this->travelTo('2026-06-10 12:00:00');

    $admin = User::query()->create([
        'name' => 'Admin Peran',
        'email' => 'roles-list-admin@example.test',
        'password' => 'password',
        'account_status' => 'approved',
    ]);
    $admin->givePermissionTo(Permission::query()->create([
        'name' => 'ViewAny:Role',
        'guard_name' => 'web',
    ]));

    $viewSurveyPermission = Permission::query()->create([
        'name' => 'ViewAny:SurveyForm',
        'guard_name' => 'web',
    ]);

    $createRole = function (string $name, string $updatedAt, ?Permission $permission = null): Role {
        $role = Role::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
        $role->updated_at = $updatedAt;
        $role->saveQuietly();

        if ($permission instanceof Permission) {
            $role->givePermissionTo($permission);
        }

        return $role->refresh();
    };

    $matchingRole = $createRole('test_editor', '2026-06-07 10:00:00', $viewSurveyPermission);
    $withoutPermissions = $createRole('test_empty', '2026-06-08 10:00:00');
    $beforeDateRange = $createRole('test_before', '2026-06-04 10:00:00', $viewSurveyPermission);
    $afterDateRange = $createRole('test_after', '2026-06-11 10:00:00', $viewSurveyPermission);

    $page = Livewire::actingAs($admin)
        ->test(ListRoles::class)
        ->assertOk()
        ->assertSee('Panduan')
        ->assertTableColumnExists('updated_at')
        ->filterTable('guard_name', 'web')
        ->filterTable('permission_state', 'has_permissions')
        ->filterTable('updated_at', [
            'from' => '2026-06-05',
            'until' => '2026-06-10',
        ])
        ->assertCanSeeTableRecords([$matchingRole])
        ->assertCanNotSeeTableRecords([$withoutPermissions, $beforeDateRange, $afterDateRange])
        ->assertSeeText('Peran & Izin · Hasil Filter')
        ->assertSeeText('Guard: Web')
        ->assertSeeText('Izin: Memiliki izin terhubung')
        ->assertSeeText('Tanggal perubahan: 05 Jun 2026 – 10 Jun 2026');

    expect($page->instance()->getTable()->getActiveFiltersCount())->toBe(4);
});
