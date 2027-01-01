<?php

declare(strict_types=1);

namespace Rbnset\FilamentEncstudio\Support;

use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Colors\ColorManager;
use Filament\Support\View\Components\ButtonComponent;

/**
 * Warna satu tema: dipakai server saat halaman dibuka, dan browser saat warna diganti tanpa muat ulang.
 */
class ThemePalette
{
    /**
     * @return array<string, array<int, string>|string>|null null bila tema tidak mengubah warna bawaan
     */
    public static function colors(string $key): ?array
    {
        return str_starts_with($key, '#')
            ? ['primary' => CustomColor::palette($key), 'gray' => Color::Slate]
            : config("filament-encstudio.themes.items.{$key}.colors");
    }

    /**
     * @return array{variables: array<string, string>, button: array<int, string>}
     */
    public static function forBrowser(string $key): array
    {
        $manager = new ColorManager;
        $manager->register(Filament::getCurrentOrDefaultPanel()->getColors());
        $manager->register(self::colors($key) ?? []);

        $variables = [];

        foreach ($manager->getColors() as $name => $shades) {
            foreach ($shades as $shade => $color) {
                $variables["--{$name}-{$shade}"] = $color;
            }
        }

        return [
            'variables' => $variables,
            // Filament memilih tingkat warna tombol sesuai kontrasnya, jadi kelasnya ikut berganti.
            'button' => array_values($manager->getComponentClasses(new ButtonComponent(isOutlined: false), 'primary')),
        ];
    }
}
