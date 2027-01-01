<?php

declare(strict_types=1);

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Rbnset\FilamentEncstudio\Livewire\PreferenceSwitcher;
use Rbnset\FilamentEncstudio\Support\CustomColor;
use Rbnset\FilamentEncstudio\Support\PreferenceResolver;

uses(RefreshDatabase::class);

function preferenceUser(array $preferences = []): User
{
    $user = UserFactory::new()->create();
    $user->forceFill($preferences)->save();
    // Id pengguna berulang antartes, sedangkan pilihan disimpan statis selama proses.
    PreferenceResolver::forget($user);

    return $user;
}

test('choosing a display preference saves it for the user', function (string $method, string $column, string $value): void {
    $this->actingAs($user = preferenceUser());

    Livewire::test(PreferenceSwitcher::class)->call($method, $value);

    expect($user->fresh()->{$column})->toBe($value);
})->with([
    'gaya' => ['selectSkin', 'skin', 'soft'],
    'lebar' => ['selectContentWidth', 'content_width', 'full'],
    'tabel' => ['selectTableDensity', 'table_density', 'compact'],
    'bilah atas' => ['selectNavbarBehavior', 'navbar_behavior', 'hidden'],
    'warna' => ['selectTheme', 'color_theme', 'ocean'],
    'letak menu' => ['selectLayout', 'nav_layout', 'topbar'],
]);

test('unknown values are ignored', function (): void {
    $this->actingAs($user = preferenceUser(['skin' => 'soft']));

    Livewire::test(PreferenceSwitcher::class)->call('selectSkin', 'neon');

    expect($user->fresh()->skin)->toBe('soft');
});

test('resetting restores every default', function (): void {
    $this->actingAs($user = preferenceUser([
        'skin' => 'soft', 'color_theme' => 'ocean', 'nav_layout' => 'topbar', 'content_width' => 'full', 'table_density' => 'compact', 'navbar_behavior' => 'hidden',
    ]));

    Livewire::test(PreferenceSwitcher::class)->call('resetPreferences')->assertRedirect();

    expect($user->fresh()->only(['skin', 'color_theme', 'nav_layout', 'content_width', 'table_density', 'navbar_behavior']))->toEqual([
        'skin' => config('filament-encstudio.skins.default'),
        'color_theme' => config('filament-encstudio.themes.default'),
        'nav_layout' => config('filament-encstudio.navigation.default_layout'),
        'content_width' => config('filament-encstudio.content.default_width'),
        'table_density' => config('filament-encstudio.table.default_density'),
        'navbar_behavior' => config('filament-encstudio.navbar.default_behavior'),
    ]);
});

test('the top bar setting only appears when the layout has a top bar', function (string $layout, bool $isVisible): void {
    $this->actingAs(preferenceUser(['nav_layout' => $layout]));
    $panel = Livewire::test(PreferenceSwitcher::class);

    $isVisible ? $panel->assertSee('Bilah atas saat digulir') : $panel->assertDontSee('Bilah atas saat digulir');
})->with([['sidebar', true], ['no_topbar', false]]);

test('color codes are read in the usual formats', function (string $input, ?string $expected): void {
    expect(CustomColor::normalize($input))->toBe($expected);
})->with([
    ['#8b0000', '#8B0000'],
    [' 8B0000 ', '#8B0000'],
    ['#f0a', '#FF00AA'],
    ['rgb(139, 0, 0)', '#8B0000'],
    ['139 0 0', '#8B0000'],
    ['rgb(300, 0, 0)', null],
    ['merah', null],
    ['#12345', null],
    ['#fff;}body{display:none', null],
    ['', null],
]);

test('a custom color is saved, used on the page, and can be picked again', function (): void {
    $this->actingAs($user = preferenceUser());

    Livewire::test(PreferenceSwitcher::class)->call('addCustomColor', 'rgb(139, 0, 0)')
        ->assertReturned(fn (array $result): bool => $result['color'] === '#8B0000' && $result['palette']['variables']['--primary-500'] === CustomColor::palette('#8B0000')[500])
        ->assertNoRedirect();
    expect($user->fresh()->color_theme)->toBe('#8B0000')->and($user->fresh()->custom_colors)->toBe(['#8B0000']);

    $panel = Livewire::test(PreferenceSwitcher::class)->assertSee('#8B0000');
    $panel->call('selectTheme', 'ocean')->call('selectTheme', '#8B0000');
    expect($user->fresh()->color_theme)->toBe('#8B0000');

    $panel->call('addCustomColor', '8b0000');
    expect($user->fresh()->custom_colors)->toHaveCount(1);
});

test('invalid, unsaved, or too many custom colors are refused', function (): void {
    $this->actingAs($user = preferenceUser(['color_theme' => 'ocean', 'custom_colors' => ['#000001', '#000002', '#000003', '#000004', '#000005', '#000006']]));

    $panel = Livewire::test(PreferenceSwitcher::class);
    expect($panel->call('addCustomColor', 'merah')->effects['returns'][0]['error'])->toContain('tidak dikenali')
        ->and($panel->call('addCustomColor', '#ABCDEF')->effects['returns'][0]['error'])->toContain('Maksimal 6');
    $panel->call('selectTheme', '#ABCDEF');

    expect($user->fresh()->color_theme)->toBe('ocean');
});

test('removing the color in use returns to the default color', function (): void {
    $this->actingAs($user = preferenceUser(['color_theme' => '#8B0000', 'custom_colors' => ['#8B0000', '#00AA55']]));

    Livewire::test(PreferenceSwitcher::class)->call('removeCustomColor', '#8B0000');

    expect($user->fresh()->custom_colors)->toBe(['#00AA55'])
        ->and($user->fresh()->color_theme)->toBe(config('filament-encstudio.themes.default'));
});

test('the palette keeps the chosen shade but stays readable', function (): void {
    $lightness = fn (string $hex, int $shade): float => sscanf(CustomColor::palette($hex)[$shade], 'oklch(%f')[0];

    expect($lightness('#8B0000', 600))->toBeLessThan(.45);

    foreach (['#FFFFFF', '#FFFF00', '#000000', '#8B0000'] as $hex) {
        // 600 dipakai untuk teks di latar terang, 400 di latar gelap.
        expect($lightness($hex, 600))->toBeLessThanOrEqual(.6)->and($lightness($hex, 400))->toBeGreaterThanOrEqual(.72);
    }
});

test('colors can be swapped in the browser without reloading the page', function (): void {
    $this->actingAs(preferenceUser(['custom_colors' => ['#8B0000']]));

    $panel = Livewire::test(PreferenceSwitcher::class);
    $panel->call('selectTheme', 'ocean')->assertNoRedirect();
    $palettes = $panel->call('palettes')->effects['returns'][0];

    expect(array_keys($palettes))->toBe([...array_keys(config('filament-encstudio.themes.items')), '#8B0000']);

    foreach ($palettes as $palette) {
        // Semua warna harus ikut dikirim agar sisa tema sebelumnya tidak tertinggal.
        expect($palette['variables'])->toHaveKeys(['--primary-500', '--gray-500', '--success-500', '--danger-500', '--warning-500', '--info-500'])
            ->and($palette['button'])->toContain('fi-color-primary');
    }
});
