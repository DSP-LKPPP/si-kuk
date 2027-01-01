<?php

declare(strict_types=1);

use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('the admin menu is grouped by what the admin wants to do', function (): void {
    Gate::before(fn (): bool => true);
    $this->actingAs(UserFactory::new()->create(['account_status' => 'approved'])->assignRole(Role::findOrCreate('super_admin', 'web')));
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();

    $menu = collect(Filament::getNavigation())->mapWithKeys(fn (NavigationGroup $group): array => [
        (string) $group->getLabel() => collect($group->getItems())->map(fn (NavigationItem $item): string => $item->getLabel())->values()->all(),
    ]);

    expect($menu->all())->toBe([
        '' => ['Dasbor'],
        'Ringkasan' => ['IPS PBJ', 'Hasil Kuesioner'],
        'Ujian' => ['Data Pelaksana Ujian', 'Tim Penanganan Kendala'],
        'Kuesioner' => ['Template Kuesioner', 'Kluster Pertanyaan', 'Link Form', 'Riwayat Import', 'Laporan Pengguna'],
        'Metabase' => ['Jadwal dari Metabase', 'Pengajuan Sync', 'Uji API Metabase'],
        'Pengguna & Akses' => ['Pengguna', 'Kode Masuk', 'Role & Permission'],
        'Monitoring' => ['Monitoring API', 'Kesehatan Aplikasi'],
    ]);
});
