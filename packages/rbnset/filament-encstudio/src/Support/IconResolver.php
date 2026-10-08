<?php

namespace Rbnset\FilamentEncstudio\Support;

use BackedEnum;

/**
 * Normalizes icon values at the boundary between Filament navigation data
 * and Blade Icons. Filament navigation may expose shorthand values such as
 * `o-home`, while Blade Icons expects the registered `heroicon-o-home` name.
 */
final class IconResolver
{
    public static function normalize(mixed $icon, string $fallback = 'heroicon-m-arrow-right'): string
    {
        if ($icon instanceof BackedEnum) {
            $icon = $icon->value;
        }

        if (! is_string($icon)) {
            return $fallback;
        }

        $icon = trim($icon);

        if ($icon === '') {
            return $fallback;
        }

        // Already a fully qualified Filament/Blade Icons name.
        if (str_starts_with($icon, 'heroicon-') || str_contains($icon, ':')) {
            return $icon;
        }

        // Filament's common Heroicon shorthands.
        foreach (['o-', 's-', 'm-'] as $prefix) {
            if (str_starts_with($icon, $prefix)) {
                return 'heroicon-'.$icon;
            }
        }

        // A bare value such as `home` is not a valid Blade Icons default-set
        // name. Filament's navigation convention is the outlined Heroicon
        // equivalent, so normalize it before top-navigation rendering.
        if (preg_match('/^[a-z0-9][a-z0-9._-]*$/i', $icon)) {
            return 'heroicon-o-'.$icon;
        }

        // Preserve custom icon strings rather than guessing their set.
        return $icon;
    }

    /**
     * Normalize every navigation item in-place. This is deliberately done
     * only after Filament has built its navigation, so Resource/Page classes
     * remain untouched and application code does not need to change.
     */
    public static function normalizeNavigation(iterable $groups): void
    {
        foreach ($groups as $group) {
            if (! method_exists($group, 'getItems')) {
                continue;
            }

            foreach ($group->getItems() as $item) {
                static::normalizeNavigationItem($item);
            }
        }
    }

    protected static function normalizeNavigationItem(mixed $item): void
    {
        if (method_exists($item, 'getIcon') && method_exists($item, 'icon')) {
            $icon = $item->getIcon();

            if ($icon !== null) {
                $item->icon(static::normalize($icon));
            }
        }

        if (! method_exists($item, 'getChildItems')) {
            return;
        }

        foreach ($item->getChildItems() as $child) {
            static::normalizeNavigationItem($child);
        }
    }
}
