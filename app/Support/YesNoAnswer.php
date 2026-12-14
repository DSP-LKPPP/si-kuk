<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Menyeragamkan jawaban Ya/Tidak dari form aplikasi maupun hasil import Google Form
 * ("Iya", "Ya", "Yes", "Lulus" / "Tidak", "No", "Belum Lulus").
 */
final class YesNoAnswer
{
    public const YES = 'ya';

    public const NO = 'tidak';

    public static function normalize(string $answerLabel): ?string
    {
        $answer = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $answerLabel)));

        return match (true) {
            in_array($answer, ['ya', 'iya', 'yes', 'y', 'lulus', 'sudah lulus'], true) => self::YES,
            in_array($answer, ['tidak', 'tdk', 'no', 'n', 'bukan', 'belum lulus', 'tidak lulus'], true) => self::NO,
            default => null,
        };
    }
}
