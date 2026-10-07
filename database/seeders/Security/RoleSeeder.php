<?php

declare(strict_types=1);

namespace Database\Seeders\Security;

use App\Enums\Security\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleName::cases() as $role) {
            Role::query()->updateOrCreate(
                [
                    'name' => $role->value,
                    'guard_name' => 'web',
                ],
                [],
            );
        }
    }
}
