<?php

namespace Rbnset\FilamentEncstudio\Livewire;

use Livewire\Component;
use Rbnset\FilamentEncstudio\Support\PreferenceResolver;

/**
 * Single Livewire surface for EncStudio visual and navigation preferences.
 * Appearance (Light/Dark/System) remains owned by Filament's native user menu.
 */ class PreferenceSwitcher extends Component
{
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

    public function selectTheme(string $key): void
    {
        $themes = config('filament-encstudio.themes.items', []);

        if ($key !== 'none' && ! array_key_exists($key, $themes)) {
            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
            $user->forceFill(['color_theme' => $key])->save();
            PreferenceResolver::forget($user);
        }

        $this->currentTheme = $key;

        // Reload penuh: warna didaftarkan lewat FilamentColor::register
        // di awal request (Filament::serving()), jadi ganti tema butuh
        // request baru supaya CSS variable barunya kepakai.
        $this->redirect(request()->header('Referer') ?? url()->previous(), navigate: false);
    }

    public function selectSkin(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.skins.options', []), true)) {
            return;
        }
        $this->savePreference('skin', $value);
        $this->skin = $value;
        $this->dispatch('enc-preference-updated', preference: 'skin', value: $value);
    }

    public function selectContentWidth(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.content.options', []), true)) {
            return;
        }
        $this->savePreference('content_width', $value);
        $this->contentWidth = $value;
        $this->dispatch('enc-preference-updated', preference: 'content_width', value: $value);
    }

    public function selectTableDensity(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.table.options', []), true)) {
            return;
        }
        $this->savePreference('table_density', $value);
        $this->tableDensity = $value;
        $this->dispatch('enc-preference-updated', preference: 'table_density', value: $value);
    }

    public function selectNavbarBehavior(string $value): void
    {
        if (! in_array($value, config('filament-encstudio.navbar.options', []), true)) {
            return;
        }
        $this->savePreference('navbar_behavior', $value);
        $this->navbarBehavior = $value;
        $this->dispatch('enc-preference-updated', preference: 'navbar_behavior', value: $value);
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
            'skinOptions' => config('filament-encstudio.skins.items', []),
        ]);
    }
}
