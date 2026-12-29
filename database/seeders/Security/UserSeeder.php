<?php

declare(strict_types=1);

namespace Database\Seeders\Security;

use App\Enums\Security\RoleName;
use App\Models\QuestionnaireLevel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Password default untuk akun development/staging; tidak pernah dibuat di production.
     *
     * Hanya digunakan ketika akun belum ada. Password akun existing
     * tidak akan ditimpa saat seeder dijalankan ulang.
     */
    private const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Akun dev tidak dibuat di production.');

            return;
        }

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
                $user->forceFill([
                    'password' => Hash::make(self::DEFAULT_PASSWORD),
                    'account_status' => 'approved',
                    'approved_at' => now(),
                    'email_verified_at' => now(),
                ]);
            }

            $user->save();
            $user->syncRoles([$data['role']->value]);
            if (isset($data['levels'])) {
                $user->questionnaireLevels()->sync(
                    QuestionnaireLevel::query()->whereIn('code', $data['levels'])->pluck('id')->all(),
                );
            }
        }
    }

    /**
     * Daftar akun development/staging.
     *
     * @return list<array{name: string, email: string, phone: ?string, role: RoleName, levels?: list<string>}>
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
                'name' => 'Asesor Uji Kompetensi',
                'email' => 'asesor@survey.test',
                'phone' => null,
                'role' => RoleName::Asesor,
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
                'name' => 'Tim Layanan LKPP',
                'email' => 'tim.layanan@survey.test',
                'phone' => null,
                'role' => RoleName::TimLayanan,
            ],
            [
                'name' => 'Pimpinan Level 1',
                'email' => 'pimpinan@survey.test',
                'phone' => null,
                'role' => RoleName::Pimpinan,
                'levels' => ['level_1'],
            ],
            [
                'name' => 'Pengelola Level 1',
                'email' => 'pengelola.level1@survey.test',
                'phone' => null,
                'role' => RoleName::Pengelola,
                'levels' => ['level_1'],
            ],
        ];
    }
}
