<?php

namespace Rbnset\FilamentEncstudio\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

class PreferenceResolver
{
    /** @var array<int|string, array<string, mixed>> */
    protected static array $resolvedInRequest = [];

    public static function theme(): string
    {
        return static::resolve()['theme'];
    }

    public static function skin(): string
    {
        return static::resolve()['skin'];
    }

    public static function navLayout(): string
    {
        return static::resolve()['nav_layout'];
    }

    public static function contentWidth(): string
    {
        return static::resolve()['content_width'];
    }

    public static function tableDensity(): string
    {
        return static::resolve()['table_density'];
    }

    public static function navbarBehavior(): string
    {
        return static::resolve()['navbar_behavior'];
    }

    protected static function normalizeLayout(string $value): string
    {
        return match ($value) {
            'side' => 'sidebar',
            'top' => 'topbar',
            default => $value,
        };
    }

    protected static function validTheme(mixed $value, string $default): string
    {
        if ($value === 'none') {
            return 'none';
        }

        // Warna buatan pengguna disimpan sebagai kode hex, bukan nama tema.
        if (is_string($value) && str_starts_with($value, '#')) {
            return CustomColor::normalize($value) ?? $default;
        }

        $themes = config('filament-encstudio.themes.items', []);

        return is_string($value) && array_key_exists($value, $themes)
            ? $value
            : $default;
    }

    /** @return array<string, mixed> */
    protected static function resolve(): array
    {
        $defaults = [
            'theme' => config('filament-encstudio.themes.default', 'none'),
            'skin' => config('filament-encstudio.skins.default', 'default'),
            'nav_layout' => config('filament-encstudio.navigation.default_layout', 'sidebar'),
            'content_width' => config('filament-encstudio.content.default_width', 'boxed'),
            'table_density' => config('filament-encstudio.table.default_density', 'comfortable'),
            'navbar_behavior' => config('filament-encstudio.navbar.default_behavior', 'sticky'),
        ];

        $user = auth()->user();
        if (! $user) {
            return $defaults;
        }

        $userId = $user->getKey();
        if (array_key_exists($userId, static::$resolvedInRequest)) {
            return static::$resolvedInRequest[$userId];
        }

        $ttl = (int) config('filament-encstudio.cache_ttl', 60);
        $compute = function () use ($user, $defaults): array {
            $valid = function (mixed $value, string $configKey, string $default): string {
                $allowed = config("filament-encstudio.{$configKey}.options", []);

                return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
            };

            $rawLayout = static::normalizeLayout((string) ($user->nav_layout ?? ''));

            return [
                'theme' => static::validTheme($user->color_theme ?? null, $defaults['theme']),
                'skin' => $valid($user->skin ?? null, 'skins', $defaults['skin']),
                'nav_layout' => $valid($rawLayout, 'navigation', $defaults['nav_layout']),
                'content_width' => $valid($user->content_width ?? null, 'content', $defaults['content_width']),
                'table_density' => $valid($user->table_density ?? null, 'table', $defaults['table_density']),
                'navbar_behavior' => $valid(
                    (($user->navbar_behavior ?? null) === 'static') ? 'sticky' : ($user->navbar_behavior ?? null),
                    'navbar',
                    $defaults['navbar_behavior'],
                ),
            ];
        };

        $result = $ttl > 0
            ? Cache::remember(static::cacheKey($userId), now()->addMinutes($ttl), $compute)
            : $compute();

        // Backward compatibility: cached preferences from older package
        // versions may not contain the newly introduced preference keys.
        // Always merge cached data over the current defaults so adding a new
        // preference cannot cause an Undefined array key exception.
        $result = array_replace($defaults, is_array($result) ? $result : []);

        return static::$resolvedInRequest[$userId] = $result;
    }

    public static function forget(Authenticatable $user): void
    {
        $id = $user->getKey();
        unset(static::$resolvedInRequest[$id]);
        Cache::forget(static::cacheKey($id));
    }

    protected static function cacheKey(int|string $userId): string
    {
        return "filament-encstudio:preferences:{$userId}";
    }
}
