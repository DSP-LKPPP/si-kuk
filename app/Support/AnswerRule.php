<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan isi jawaban teks dan angka yang diatur admin pada config pertanyaan, mis. "hanya angka, 16 digit".
 * Halaman pengisian menahan ketikan yang tidak sesuai; server memeriksanya lagi saat dikirim.
 *
 * Aturan dibaca menurut jenis pertanyaan, jadi sisa aturan dari jenis sebelumnya diabaikan.
 */
final class AnswerRule
{
    public const CONFIG_FORMAT = 'answer_format';

    public const CONFIG_MIN_LENGTH = 'min_length';

    public const CONFIG_MAX_LENGTH = 'max_length';

    public const CONFIG_MIN = 'number_min';

    public const CONFIG_MAX = 'number_max';

    public const CONFIG_INTEGER = 'number_integer';

    /** Isi jawaban singkat yang bisa dipilih di editor template. */
    public const FORMATS = [
        'digits' => 'Hanya angka',
        'letters' => 'Hanya huruf',
        'alphanumeric' => 'Hanya huruf dan angka',
        'email' => 'Alamat email',
    ];

    private const PATTERNS = [
        'digits' => '/^[0-9]+$/',
        'letters' => "/^[\pL\pM\s.,'’-]+$/u",
        'alphanumeric' => '/^[\pL\pM\pN\s]+$/u',
    ];

    private const MAX_TEXT = 10000;

    /**
     * @param  array<string, mixed>  $config
     */
    public static function format(string $type, array $config): ?string
    {
        $format = (string) ($config[self::CONFIG_FORMAT] ?? '');

        return $type === 'text' && isset(self::FORMATS[$format]) ? $format : null;
    }

    /**
     * Aturan validasi tambahan di luar wajib/opsional dan jenis datanya.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    public static function validationRules(string $type, array $config): array
    {
        $format = self::format($type, $config);
        [$min, $max] = self::bounds($type, $config);

        return array_values(array_filter([
            $format === 'email' ? 'email' : null,
            isset(self::PATTERNS[$format]) ? 'regex:'.self::PATTERNS[$format] : null,
            self::isInteger($type, $config) ? 'integer' : null,
            $min !== null ? 'min:'.$min : null,
            $max !== null ? 'max:'.$max : null,
        ]));
    }

    /**
     * Kalimat untuk responden, mis. "Hanya angka, 16 digit." Null bila jawabannya bebas.
     *
     * @param  array<string, mixed>  $config
     */
    public static function hint(string $type, array $config): ?string
    {
        $format = self::format($type, $config);
        [$min, $max] = self::bounds($type, $config);
        $unit = match (true) {
            $type === 'number' => '',
            $format === 'digits' => ' digit',
            default => ' karakter',
        };
        $range = match (true) {
            $min !== null && $min === $max => $min.$unit,
            $min !== null && $max !== null => "{$min} sampai {$max}{$unit}",
            $min !== null => "minimal {$min}{$unit}",
            $max !== null => "maksimal {$max}{$unit}",
            default => null,
        };
        $parts = array_filter([
            $format !== null ? self::FORMATS[$format] : null,
            self::isInteger($type, $config) ? 'Angka bulat tanpa koma' : null,
            $range,
        ]);

        return $parts === [] ? null : ucfirst(implode(', ', $parts)).'.';
    }

    /**
     * Atribut HTML untuk isian responden.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, int|float|string>
     */
    public static function inputAttributes(string $type, array $config): array
    {
        [$min, $max] = self::bounds($type, $config);

        if ($type === 'number') {
            $isInteger = self::isInteger($type, $config);

            return array_filter([
                'type' => 'number',
                'step' => $isInteger ? 1 : 'any',
                'inputmode' => $min !== null && $min >= 0 ? ($isInteger ? 'numeric' : 'decimal') : null,
                'min' => $min,
                'max' => $max,
                'data-answer-format' => $isInteger ? 'integer' : 'decimal',
            ], static fn (mixed $value): bool => $value !== null);
        }

        $format = self::format($type, $config);

        return array_filter([
            'type' => $type === 'textarea' ? null : ($format === 'email' ? 'email' : 'text'),
            'inputmode' => $format === 'digits' ? 'numeric' : null,
            'minlength' => $min,
            'maxlength' => $max,
            'data-answer-format' => $format,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function without(array $config): array
    {
        return array_diff_key($config, array_flip([
            self::CONFIG_FORMAT, self::CONFIG_MIN_LENGTH, self::CONFIG_MAX_LENGTH, self::CONFIG_MIN, self::CONFIG_MAX, self::CONFIG_INTEGER,
        ]));
    }

    /**
     * Batas panjang teks atau nilai angka. Batas atas yang lebih kecil dari batas bawah diabaikan
     * supaya pertanyaannya tetap bisa dijawab.
     *
     * @param  array<string, mixed>  $config
     * @return array{0: int|float|null, 1: int|float|null}
     */
    private static function bounds(string $type, array $config): array
    {
        $isNumber = $type === 'number';
        if (! $isNumber && (! in_array($type, ['text', 'textarea'], true) || self::format($type, $config) === 'email')) {
            return [null, null];
        }

        $read = static function (string $key) use ($config, $isNumber): int|float|null {
            $value = $config[$key] ?? null;
            if (! is_numeric($value)) {
                return null;
            }

            return $isNumber ? $value + 0 : (($length = min((int) $value, self::MAX_TEXT)) > 0 ? $length : null);
        };
        $min = $read($isNumber ? self::CONFIG_MIN : self::CONFIG_MIN_LENGTH);
        $max = $read($isNumber ? self::CONFIG_MAX : self::CONFIG_MAX_LENGTH);

        return [$min, $min !== null && $max !== null && $max < $min ? null : $max];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function isInteger(string $type, array $config): bool
    {
        return $type === 'number' && filter_var($config[self::CONFIG_INTEGER] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
