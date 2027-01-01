<?php

namespace Rbnset\FilamentEncstudio\Livewire;

use Livewire\Component;
use Rbnset\FilamentEncstudio\Support\CustomColor;
use Rbnset\FilamentEncstudio\Support\PreferenceResolver;
use Rbnset\FilamentEncstudio\Support\ThemePalette;

/**
 * Single Livewire surface for EncStudio visual and navigation preferences.
 * Appearance (Light/Dark/System) remains owned by Filament's native user menu.
 */
class PreferenceSwitcher extends Component
{
    private const int MAX_CUSTOM_COLORS = 6;

    public string $currentTheme;

    public string $currentLayout;

    public string $skin;

    public string $contentWidth;

    public string $tableDensity;

    public string $navbarBehavior;

    public function mount(): void
    {
        $this->currentTheme = PreferenceResolver::theme();
        $this->currentLayout = PreferenceResolver::navLayout();
        $this->skin = PreferenceResolver::skin();
        $this->contentWidth = PreferenceResolver::contentWidth();
        $this->tableDensity = PreferenceResolver::tableDensity();
        $this->navbarBehavior = PreferenceResolver::navbarBehavior();
    }

    /**
     * Warna semua tema, diambil sekali saat panel dibuka supaya mengganti warna tidak perlu memuat ulang halaman.
     *
     * @return array<string, array{variables: array<string, string>, button: array<int, string>}>
     */
    public function palettes(): array
    {
        $this->skipRender();

        $keys = [...array_keys(config('filament-encstudio.themes.items', [])), ...$this->customColors()];

        return array_combine($keys, array_map(ThemePalette::forBrowser(...), $keys));
    }

    public function selectTheme(string $key): void
    {
        $themes = config('filament-encstudio.themes.items', []);

        if ($key !== 'none' && ! array_key_exists($key, $themes) && ! in_array($key, $this->customColors(), true)) {
            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
            $user->forceFill(['color_theme' => $key])->save();
            PreferenceResolver::forget($user);
        }

        $this->currentTheme = $key;

        // Warnanya sudah diganti di browser, lihat palettes().
        $this->skipRender();
    }

    /**
     * Menyimpan warna baru di akun pengguna lalu langsung memakainya.
     *
     * @return array{error: string}|array{color: string, palette: array<string, mixed>}
     */
    public function addCustomColor(string $value): array
    {
        $this->skipRender();
        $color = CustomColor::normalize($value);
        $colors = $this->customColors();

        if ($color === null) {
            return ['error' => 'Kode warna tidak dikenali. Contoh yang benar: #7367F0 atau rgb(115, 103, 240).'];
        }

        if (! in_array($color, $colors, true)) {
            if (count($colors) >= self::MAX_CUSTOM_COLORS) {
                return ['error' => 'Maksimal '.self::MAX_CUSTOM_COLORS.' warna sendiri. Hapus salah satu dulu.'];
            }

            auth()->user()?->forceFill(['custom_colors' => [...$colors, $color]])->save();
        }

        $this->selectTheme($color);

        return ['color' => $color, 'palette' => ThemePalette::forBrowser($color)];
    }

    public function removeCustomColor(string $color): void
    {
        $this->skipRender();
        $user = auth()->user();

        if (! $user || ! in_array($color, $this->customColors(), true)) {
            return;
        }

        $user->forceFill(['custom_colors' => array_values(array_diff($this->customColors(), [$color]))])->save();

        $this->selectTheme($this->currentTheme === $color ? config('filament-encstudio.themes.default', 'none') : $this->currentTheme);
    }

    /**
     * @return array<int, string>
     */
    protected function customColors(): array
    {
        return array_values(array_filter((array) (auth()->user()?->custom_colors ?? [])));
    }

    public function selectSkin(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.skins.options', []), true)) {
            return;
        }
        $this->savePreference('skin', $value);
        $this->skin = $value;
        $this->skipRender();
    }

    public function selectContentWidth(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.content.options', []), true)) {
            return;
        }
        $this->savePreference('content_width', $value);
        $this->contentWidth = $value;
        $this->skipRender();
    }

    public function selectTableDensity(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.table.options', []), true)) {
            return;
        }
        $this->savePreference('table_density', $value);
        $this->tableDensity = $value;
        $this->skipRender();
    }

    public function selectNavbarBehavior(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.navbar.options', []), true)) {
            return;
        }
        $this->savePreference('navbar_behavior', $value);
        $this->navbarBehavior = $value;
        $this->skipRender();
    }

    public function selectLayout(string $layout): void
    {
        if (! in_array($layout, ['sidebar', 'compact', 'no_topbar', 'topbar'], true)) {
            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
            $user->forceFill(['nav_layout' => $layout])->save();
            PreferenceResolver::forget($user);
        }

        $this->currentLayout = $layout;

        // Sama seperti tema: $panel->topNavigation() dibaca di awal
        // request, jadi butuh reload penuh.
        $this->redirect(request()->header('Referer') ?? url()->previous(), navigate: false);
    }

    /**
     * Kembali ke tampilan bawaan. Mode terang/gelap disimpan di browser, jadi direset di sisi klien.
     */
    public function resetPreferences(): void
    {
        $defaults = [
            'color_theme' => config('filament-encstudio.themes.default', 'none'),
            'skin' => config('filament-encstudio.skins.default', 'default'),
            'nav_layout' => config('filament-encstudio.navigation.default_layout', 'sidebar'),
            'content_width' => config('filament-encstudio.content.default_width', 'boxed'),
            'table_density' => config('filament-encstudio.table.default_density', 'comfortable'),
            'navbar_behavior' => config('filament-encstudio.navbar.default_behavior', 'sticky'),
        ];

        if ($user = auth()->user()) {
            $user->forceFill($defaults)->save();
            PreferenceResolver::forget($user);
        }

        $this->redirect(request()->header('Referer') ?? url()->previous(), navigate: false);
    }

    protected function savePreference(string $column, string $value): void
    {
        if (! auth()->check()) {
            return;
        }
        $user = auth()->user();
        $user->forceFill([$column => $value])->save();
        PreferenceResolver::forget($user);
    }

    public function render()
    {
        return view('filament-encstudio::livewire.preference-switcher', [
            'themes' => config('filament-encstudio.themes.items', []),
            'customColors' => $this->customColors(),
            'maxCustomColors' => self::MAX_CUSTOM_COLORS,
            'defaultTheme' => config('filament-encstudio.themes.default', 'none'),
            'skinOptions' => config('filament-encstudio.skins.items', []),
        ]);
    }
}
