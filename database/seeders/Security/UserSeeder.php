<?php

declare(strict_types=1);

namespace Database\Seeders\Security;

use App\Enums\Security\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Password default untuk akun development/staging.
     *
     * Hanya digunakan ketika akun belum ada. Password akun existing
     * tidak akan ditimpa saat seeder dijalankan ulang.
     */
    private const DEFAULT_PASSWORD = 'KuisUjiKompetensi@2026!';

    public function run(): void
    {
        foreach ($this->users() as $data) {
            $user = User::query()->firstOrNew([
                'email' => $data['email'],
            ]);

            $isNew = ! $user->exists;

            $user->fill([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
            ]);

            if ($isNew) {
                $user->password = Hash::make(self::DEFAULT_PASSWORD);
            }

            $user->save();
            $user->syncRoles([$data['role']->value]);
        }
    }

    /**
     * Daftar akun development/staging.
     *
     * @return list<array{name: string, email: string, phone: ?string, role: RoleName}>
     */
    private function users(): array
    {
        return [
            [
                'name' => 'Super Administrator',
                'email' => 'superadmin@survey.test',
                'phone' => null,
                'role' => RoleName::SuperAdmin,
            ],
            [
                'name' => 'Administrator',
                'email' => 'admin@survey.test',
                'phone' => null,
                'role' => RoleName::Admin,
            ],
            [
                'name' => 'Peserta Uji Kompetensi',
                'email' => 'peserta@survey.test',
                'phone' => null,
                'role' => RoleName::Peserta,
            ],
            [
                'name' => 'Pengawas Uji Kompetensi',
                'email' => 'pengawas@survey.test',
                'phone' => null,
                'role' => RoleName::Pengawas,
            ],
            [
                'name' => 'Pelaksana Uji Kompetensi',
                'email' => 'pelaksana@survey.test',
                'phone' => null,
                'role' => RoleName::Pelaksana,
            ],
            [
                'name' => 'Pimpinan',
                'email' => 'pimpinan@survey.test',
                'phone' => null,
                'role' => RoleName::Pimpinan,
            ],
        ];
    }
}
