<?php

namespace Rbnset\FilamentEncstudio\Support;

/**
 * Satu-satunya tempat untuk membaca `config('filament-encstudio.design_tokens')`
 * dan mengubahnya jadi sesuatu yang bisa dipakai:
 *
 * 1. `toCssVariables()` -> string isi blok `:root { ... }` yang di-inject
 *    lewat FilamentEncstudioServiceProvider::registerDesignTokensHook()
 *    (dipanggil di HEAD_END, jadi tersedia untuk SEMUA CSS/Blade di
 *    panel — termasuk enc-theme.css.stub yang sekarang membaca token
 *    ini lewat var(--enc-radius-md, ...) alih-alih angka hardcoded).
 *
 * 2. `sidebarWidth()` / `collapsedSidebarWidth()` -> nilai siap pakai
 *    untuk 2 method builder Panel yang memang TIDAK BISA didaftarkan
 *    otomatis dari dalam package (keterbatasan Filament, method ini
 *    cuma bisa dipanggil dari PanelProvider project kamu sendiri).
 *    Dengan helper ini, angkanya tetap SATU sumber kebenaran (config),
 *    bukan diketik ulang manual di PanelProvider lalu gampang beda
 *    sendiri dari yang dipakai CSS.
 *
 * Kenapa token TIDAK dibuat per-user (beda dari tema/layout/sidebar-pin
 * di PreferenceResolver): token itu keputusan desain level PROJECT
 * ("radius kartu kita segini, shadow kita segini"), bukan preferensi
 * pribadi tiap user. Yang level user tetap di PreferenceResolver;
 * yang level project/developer ada di sini. Kalau butuh token beda per
 * tema (mis. tema "Sharp" dengan radius 0), tambahkan key 'tokens' di
 * dalam entry tema itu sendiri di config — lihat contoh di
 * config/filament-encstudio.php.
 */
class DesignTokens
{
    public static function enabled(): bool
    {
        return (bool) config('filament-encstudio.design_tokens.enabled', true);
    }

    public static function sidebarWidth(): string
    {
        return (string) config('filament-encstudio.design_tokens.sidebar.width', '16rem');
    }

    public static function collapsedSidebarWidth(): string
    {
        return (string) config('filament-encstudio.design_tokens.sidebar.collapsed_width', '4.5rem');
    }

    /**
     * Bangun isi blok `:root { --enc-xxx: ...; }` dari config, dengan
     * dukungan override PER TEMA (opsional): kalau tema aktif user
     * punya key 'tokens' sendiri (mis. radius 0 untuk tema "Sharp"),
     * nilai itu MENIMPA token global untuk key yang sama saja — bukan
     * mengganti seluruhnya, jadi tema tidak perlu mendefinisikan ulang
     * semua token cuma untuk override 1-2 nilai.
     *
     * @param  array<string, mixed>  $themeOverrides  isi `$theme['tokens']` (opsional)
     */
    public static function toCssVariables(array $themeOverrides = []): string
    {
        $base = config('filament-encstudio.design_tokens', []);
        $merged = static::mergeGroups($base, $themeOverrides);

        $lines = [];

        $contentMax = config('filament-encstudio.content.max_width', '1440px');
        if (is_string($contentMax) && $contentMax !== '') {
            $lines[] = "  --enc-content-max-width: {$contentMax};";
        }

        foreach (static::flatten($merged) as $variable => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $lines[] = "  {$variable}: {$value};";
        }

        return implode("\n", $lines);
    }

    /**
     * Gabung group per group (radius, shadow, motion, sidebar, font)
     * antara token global & override tema — supaya tema cukup menulis
     * `'tokens' => ['radius' => ['md' => '0']]` tanpa perlu mengulang
     * seluruh isi 'radius' lain atau group lain (shadow, motion, dst).
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected static function mergeGroups(array $base, array $overrides): array
    {
        foreach ($overrides as $group => $values) {
            if (! is_array($values)) {
                $base[$group] = $values;

                continue;
            }

            $base[$group] = array_merge($base[$group] ?? [], $values);
        }

        return $base;
    }

    /**
     * Ubah array config bersarang jadi flat `['--enc-radius-md' => '0.75rem', ...]`.
     * 'enabled' sengaja dilewati (bukan variable CSS, cuma flag PHP).
     *
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    protected static function flatten(array $tokens, string $prefix = '--enc'): array
    {
        $out = [];

        foreach ($tokens as $key => $value) {
            if ($key === 'enabled') {
                continue;
            }

            $name = $prefix.'-'.str_replace('_', '-', (string) $key);

            if (is_array($value)) {
                $out += static::flatten($value, $name);

                continue;
            }

            if ($value === null) {
                continue;
            }

            $out[$name] = (string) $value;
        }

        return $out;
    }
}
