<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'pimpinan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'peserta', 'guard_name' => 'web']);
});

test('admin dan super admin dapat melihat dasbor dengan tampilan pusat kendali operasional', function (): void {
    $admin = User::create([
        'name' => 'Budi Administrator',
        'email' => 'budi.admin@example.com',
        'password' => bcrypt('password'),
        'account_status' => 'approved',
    ]);
    $admin->assignRole('admin');

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('Budi Administrator')
        ->assertSee('Pusat Aksi Cepat Operasional')
        ->assertSee('Impor Hasil Kuesioner')
        ->assertSee('Buat Sesi Ujian Baru');
});

test('pimpinan dapat melihat dasbor dengan tampilan ringkasan eksekutif dan evaluasi strategis', function (): void {
    $pimpinan = User::create([
        'name' => 'Dr. Hendra Pimpinan',
        'email' => 'hendra.pimpinan@example.com',
        'password' => bcrypt('password'),
        'account_status' => 'approved',
    ]);
    $pimpinan->assignRole('pimpinan');

    Livewire::actingAs($pimpinan)
        ->test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('Dr. Hendra Pimpinan')
        ->assertSee('Pusat Laporan')
        ->assertSee('Evaluasi Mutu Nasional')
        ->assertSee('Total Partisipan Survei')
        ->assertDontSee('Pusat Aksi Cepat Operasional');
});
