<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Opsi "Lainnya" pada pertanyaan pilihan ganda, kotak centang, dan drop-down
 * (setara opsi "Lainnya:" di Google Form): responden memilih opsi ini lalu
 * menuliskan jawabannya sendiri pada isian singkat.
 */
final class OtherChoiceAnswer
{
    public const VALUE = '__other__';

    public const DEFAULT_LABEL = 'Lainnya';

    public const DEFAULT_PLACEHOLDER = 'Tuliskan jawaban lainnya…';

    public const MAX_LENGTH = 500;

    public const CHOICE_TYPES = ['radio', 'checkbox', 'select'];

    /**
     * @param  array<string, mixed>  $config
     */
    public static function isEnabled(string $questionType, array $config): bool
    {
        return in_array($questionType, self::CHOICE_TYPES, true)
            && filter_var($config['allow_other'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function label(array $config): string
    {
        $label = trim((string) ($config['other_label'] ?? ''));

        return $label !== '' ? $label : self::DEFAULT_LABEL;
    }

    public static function isSelected(mixed $rawValue): bool
    {
        if (is_array($rawValue)) {
            return in_array(self::VALUE, array_map('strval', $rawValue), true);
        }

        return (string) $rawValue === self::VALUE;
    }

    /**
     * Ganti penanda opsi "Lainnya" dengan teks yang ditulis responden. Bila teksnya
     * kosong, penanda dibuang sehingga tidak tersimpan sebagai jawaban.
     */
    public static function resolve(mixed $rawValue, ?string $otherText): mixed
    {
        $otherText = trim((string) $otherText);

        if (is_array($rawValue)) {
            $resolved = [];
            foreach ($rawValue as $item) {
                if ((string) $item === self::VALUE) {
                    if ($otherText !== '') {
                        $resolved[] = $otherText;
                    }

                    continue;
                }
                $resolved[] = $item;
            }

            return $resolved;
        }

        if ((string) $rawValue === self::VALUE) {
            return $otherText !== '' ? $otherText : null;
        }

        return $rawValue;
    }
}
