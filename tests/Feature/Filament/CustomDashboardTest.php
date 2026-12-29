<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\QuestionnaireReport;
use App\Models\AssessmentSession;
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
        ->assertSee('Buka aksi cepat')
        ->assertSee('Impor Hasil Kuesioner')
        ->assertSee('Buat Sesi Ujian Baru')
        ->assertSee(route('filament.admin.resources.survey-import-batches.index'), false)
        ->assertDontSee('Riwayat Impor Data Terakhir')
        ->assertDontSee('Program & Sesi Ujian Terbaru')
        ->assertDontSee('Laporan Penyelenggara');
});

test('dasbor menampilkan pilihan analisis untuk peserta pengawas dan penyelenggara', function (): void {
    $admin = User::create([
        'name' => 'Admin Analitik',
        'email' => 'analitik.admin@example.com',
        'password' => bcrypt('password'),
        'account_status' => 'approved',
    ]);
    $admin->assignRole('admin');

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('Lihat Analitik')
        ->assertSee('Laporan Level 1')
        ->assertSee('Laporan Non Level 1')
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'non_level_1', 'pengisi' => 'asesor'])), false)
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'non_level_1', 'pengisi' => 'tim_layanan'])), false)
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'non_level_1', 'pengisi' => 'peserta'])), false)
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'level_1', 'pengisi' => 'peserta'])), false)
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'level_1', 'pengisi' => 'pengawas'])), false)
        ->assertSee(e(QuestionnaireReport::getUrl(['kuesioner' => 'level_1', 'pengisi' => 'pelaksana'])), false);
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
        ->assertSee('Total Partisipan Survei')
        ->assertDontSee('Pusat Laporan & Evaluasi Mutu Nasional')
        ->assertDontSee('Buka aksi cepat');
});

test('dasbor menampilkan kalender pelaksanaan ujian dengan jadwal mulai dan selesai', function (): void {
    $admin = User::create([
        'name' => 'Admin Kalender',
        'email' => 'kalender.admin@example.com',
        'password' => bcrypt('password'),
        'account_status' => 'approved',
    ]);
    $admin->assignRole('admin');

    AssessmentSession::query()->create([
        'name' => 'Uji Kompetensi PBJP Level 1 Surabaya',
        'code' => 'uk-pbjp-surabaya',
        'delivery_mode' => 'ujian_daerah',
        'location' => 'Graha ITS Surabaya',
        'status' => 'open',
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->addDays(2)->setTime(16, 0),
    ]);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSuccessful()
        ->assertSee('Kalender Pelaksanaan Ujian')
        ->assertSee('Uji Kompetensi PBJP Level 1 Surabaya')
        ->assertSee('Graha ITS Surabaya');
});
