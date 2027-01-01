<?php

declare(strict_types=1);

namespace Rbnset\FilamentEncstudio\Support;

use Filament\Support\Colors\Color;

/**
 * Warna aksen yang dimasukkan sendiri oleh pengguna.
 */
class CustomColor
{
    /** Kroma warna acuan Filament; kroma tiap tingkat diskalakan terhadapnya. */
    private const float BASE_CHROMA = .17;

    private const array SHADE_CHROMAS = [
        50 => .014, 100 => .033, 200 => .063, 300 => .106, 400 => .15, 500 => .17, 600 => .169, 700 => .149, 800 => .123, 900 => .1, 950 => .071,
    ];

    /**
     * Menerima #RGB, #RRGGBB (dengan atau tanpa #), dan rgb(1, 2, 3).
     *
     * @return string|null #RRGGBB, atau null bila kodenya tidak dikenali
     */
    public static function normalize(?string $value): ?string
    {
        $value = strtoupper(trim((string) $value));

        if (preg_match('/^(?:RGB\()?\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*\)?$/', $value, $parts) === 1) {
            $channels = array_map(intval(...), array_slice($parts, 1));

            return max($channels) <= 255 ? sprintf('#%02X%02X%02X', ...$channels) : null;
        }

        if (preg_match('/^#?([0-9A-F]{3}|[0-9A-F]{6})$/', $value, $parts) !== 1) {
            return null;
        }

        $hex = strlen($parts[1]) === 3 ? preg_replace('/(.)/', '$1$1', $parts[1]) : $parts[1];

        return '#'.$hex;
    }

    /**
     * Color::hex() hanya mengambil ronanya, sehingga merah tua menjadi merah muda. Di sini terang dan
     * pekatnya ikut dipertahankan, tetapi dibatasi supaya teks dan tombol tetap terbaca.
     *
     * @return array<int, string>
     */
    public static function palette(string $hex): array
    {
        [$lightness, $chroma, $hue] = sscanf(Color::convertToOklch($hex), 'oklch(%f %f %f)');

        $base = min(.8, max(.45, $lightness));
        $lightnesses = [50 => .977, 100 => .95, 200 => .905, 300 => .87, 400 => max(.72, min(.87, $base + .07)), 500 => $base];
        $lightnesses[300] = max($lightnesses[300], min(.9, $lightnesses[400] + .03));
        $lightnesses[600] = min(.6, $base - .05);
        $lightnesses[700] = min(.515, $lightnesses[600] - .07);
        $lightnesses[800] = min(.446, $lightnesses[700] - .05);
        $lightnesses[900] = min(.395, $lightnesses[800] - .04);
        $lightnesses[950] = min(.278, $lightnesses[900] - .06);

        $chromaScale = $chroma < .03 ? 0 : $chroma / self::BASE_CHROMA;
        $palette = [];

        foreach (self::SHADE_CHROMAS as $shade => $shadeChroma) {
            $palette[$shade] = sprintf('oklch(%.4F %.4F %.3F)', $lightnesses[$shade], $shadeChroma * $chromaScale, $hue);
        }

        return $palette;
    }
}
