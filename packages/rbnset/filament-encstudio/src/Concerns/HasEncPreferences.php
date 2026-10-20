<?php

namespace Rbnset\FilamentEncstudio\Concerns;

use Rbnset\FilamentEncstudio\Support\PreferenceResolver;

/**
 * Satu trait untuk model User, menggantikan HasThemePreference
 * (filament-user-themes) + akses langsung ke kolom nav_layout /
 * filament-user-navigation.
 *
 * Preferensi tampilan utama (tema, layout navigasi, skin, content, density,
 * dan navbar behavior) hidup sebagai kolom di tabel
 * `users` dan diakses lewat trait ini — bukan session, bukan
 * localStorage — jadi konsisten di semua perangkat & browser user.
 */
trait HasEncPreferences
{
    /*
    |--------------------------------------------------------------------
    | Tema
    |--------------------------------------------------------------------
    */

    public function getAvailableThemes(): array
    {
        return config('filament-encstudio.themes.items', []);
    }

    public function getCurrentThemeKey(): string
    {
        return $this->color_theme ?? config('filament-encstudio.themes.default', 'none');
    }

    /**
     * Ganti tema user ini. Return false kalau key tema tidak valid.
     */
    public function setTheme(string $key): bool
    {
        if ($key !== 'none' && ! array_key_exists($key, $this->getAvailableThemes())) {
            return false;
        }

        $saved = (bool) $this->forceFill(['color_theme' => $key])->save();

        if ($saved) {
            PreferenceResolver::forget($this);
        }

        return $saved;
    }

    public function getSkin(): string
    {
        return $this->skin ?: config('filament-encstudio.skins.default', 'default');
    }

    public function setSkin(string $value): bool
    {
        return $this->setPreference('skin', $value, config('filament-encstudio.skins.options', []));
    }

    public function getContentWidth(): string
    {
        return $this->content_width ?: config('filament-encstudio.content.default_width', 'boxed');
    }

    public function setContentWidth(string $value): bool
    {
        return $this->setPreference('content_width', $value, config('filament-encstudio.content.options', []));
    }

    public function getTableDensity(): string
    {
        return $this->table_density ?: config('filament-encstudio.table.default_density', 'comfortable');
    }

    public function setTableDensity(string $value): bool
    {
        return $this->setPreference('table_density', $value, config('filament-encstudio.table.options', []));
    }

    public function getNavbarBehavior(): string
    {
        return $this->navbar_behavior ?: config('filament-encstudio.navbar.default_behavior', 'sticky');
    }

    public function setNavbarBehavior(string $value): bool
    {
        return $this->setPreference('navbar_behavior', $value, config('filament-encstudio.navbar.options', []));
    }

    protected function setPreference(string $column, string $value, array $allowed): bool
    {
        if (! in_array($value, $allowed, true)) {
            return false;
        }

        $saved = (bool) $this->forceFill([$column => $value])->save();
        if ($saved) {
            PreferenceResolver::forget($this);
        }

        return $saved;
    }

    /*
    |--------------------------------------------------------------------
    | Layout navigasi
    |--------------------------------------------------------------------
    */

    public function getNavLayout(): string
    {
        return $this->nav_layout ?: config('filament-encstudio.navigation.default_layout', 'sidebar');
    }

    public function setNavLayout(string $layout): bool
    {
        if (! in_array($layout, ['sidebar', 'compact', 'no_topbar', 'topbar'], true)) {
            return false;
        }

        $saved = (bool) $this->forceFill(['nav_layout' => $layout])->save();

        if ($saved) {
            PreferenceResolver::forget($this);
        }

        return $saved;
    }
}
