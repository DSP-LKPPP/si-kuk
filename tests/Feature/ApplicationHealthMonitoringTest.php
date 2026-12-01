<?php

declare(strict_types=1);

use App\Filament\Pages\Monitoring\ApplicationHealthPage;
use App\Integrations\Monitoring\Services\ApplicationHealthMetrics;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('admins can view application runtime and database health', function () {
    Role::findOrCreate('admin', 'web');
    $admin = User::query()->create([
        'name' => 'Health Monitor Admin',
        'email' => 'health-monitor-admin@example.test',
        'password' => 'password123',
        'account_status' => 'approved',
    ]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(ApplicationHealthPage::getUrl())
        ->assertOk()
        ->assertSee('Kesehatan Aplikasi')
        ->assertSee('Status aplikasi')
        ->assertSee('Koneksi database')
        ->assertSee('Memori PHP request');

    $snapshot = app(ApplicationHealthMetrics::class)->snapshot();

    expect($snapshot['database']['status'])->toBe('healthy')
        ->and($snapshot['database']['duration_ms'])->toBeGreaterThanOrEqual(0)
        ->and($snapshot['memory_used_mb'])->toBeGreaterThan(0);
});

test('non-admin users cannot view application health monitoring', function () {
    Role::findOrCreate('peserta', 'web');
    $participant = User::query()->create([
        'name' => 'Health Monitor Participant',
        'email' => 'health-monitor-participant@example.test',
        'password' => 'password123',
    ]);
    $participant->assignRole('peserta');

    $this->actingAs($participant)
        ->get(ApplicationHealthPage::getUrl())
        ->assertForbidden();
});
