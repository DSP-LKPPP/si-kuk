<?php

declare(strict_types=1);

use App\Filament\Resources\ApiRequestLogs\ApiRequestLogResource;
use App\Filament\Resources\ApiRequestLogs\Widgets\ApiRequestStatsOverview;
use App\Filament\Resources\ApiRequestLogs\Widgets\ApiRequestVolumeChart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('only admins can navigate to and query API request monitoring', function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('peserta', 'web');

    $admin = User::query()->create([
        'name' => 'API Monitor Admin',
        'email' => 'api-monitor-admin@example.test',
        'password' => 'password123',
        'account_status' => 'approved',
    ]);
    $admin->assignRole('admin');

    $participant = User::query()->create([
        'name' => 'API Monitor Participant',
        'email' => 'api-monitor-participant@example.test',
        'password' => 'password123',
    ]);
    $participant->assignRole('peserta');

    $this->actingAs($admin);
    expect(ApiRequestLogResource::canViewAny())->toBeTrue()
        ->and(ApiRequestLogResource::shouldRegisterNavigation())->toBeTrue()
        ->and(ApiRequestLogResource::getNavigationGroup())->toBe('Monitoring')
        ->and(ApiRequestLogResource::getNavigationLabel())->toBe('Monitoring API');
    $this->get(ApiRequestLogResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Monitoring API');

    Livewire::test(ApiRequestStatsOverview::class)
        ->assertSee('Ringkasan hari ini')
        ->assertSee('Total permintaan');
    Livewire::test(ApiRequestVolumeChart::class)
        ->assertSee('Permintaan API per hari');

    $this->actingAs($participant);
    expect(ApiRequestLogResource::canViewAny())->toBeFalse()
        ->and(ApiRequestLogResource::shouldRegisterNavigation())->toBeFalse()
        ->and(ApiRequestLogResource::getEloquentQuery()->count())->toBe(0);
    $this->get(ApiRequestLogResource::getUrl('index'))->assertForbidden();
});

test('guests must authenticate before opening API request monitoring', function () {
    $this->get(ApiRequestLogResource::getUrl('index'))->assertRedirect();
});

test('API volume chart starts at zero and displays whole request counts', function () {
    $chart = new class extends ApiRequestVolumeChart
    {
        public function chartOptions(): array
        {
            return $this->getOptions() ?? [];
        }
    };

    $yAxis = $chart->chartOptions()['scales']['y'];

    expect($yAxis['beginAtZero'])->toBeTrue()
        ->and($yAxis['min'])->toBe(0)
        ->and($yAxis['ticks']['precision'])->toBe(0);
});
