<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use Illuminate\Support\Str;

/**
 * Catatan pada pertanyaan pilihan tunggal yang hanya muncul bila responden memilih jawaban tertentu
 * (mis. "Tidak" pada pernyataan yang diharapkan "Iya").
 *
 * Catatan disimpan terpisah dari jawabannya, pada value_json, agar hitungan jawaban di laporan tetap bersih.
 */
final class ChoiceNote
{
    /** Label pilihan yang memunculkan catatan. */
    public const CONFIG_ANSWER = 'note_when';

    public const CONFIG_REQUIRED = 'note_required';

    public const CONFIG_PLACEHOLDER = 'note_placeholder';

    /** Teks pertanyaan lanjutan, mis. "Jelaskan alasannya". */
    public const CONFIG_LABEL = 'note_label';

    /** "short" untuk satu baris; selain itu paragraf. */
    public const CONFIG_INPUT = 'note_input';

    public const DEFAULT_LABEL = 'Mohon tambahkan catatan';

    public const DEFAULT_PLACEHOLDER = 'Ceritakan singkat apa yang terjadi…';

    public const MAX_LENGTH = 1000;

    public const QUESTION_TYPES = ['radio', 'select'];

    /**
     * @param  array<string, mixed>  $config
     */
    public static function isEnabled(string $questionType, array $config): bool
    {
        return in_array($questionType, self::QUESTION_TYPES, true) && trim((string) ($config[self::CONFIG_ANSWER] ?? '')) !== '';
    }

    /**
     * Pilihan yang memunculkan catatan, atau null bila tidak diatur atau pilihannya sudah tidak ada.
     */
    public static function triggerOption(SurveyQuestion $question): ?SurveyOption
    {
        $config = (array) ($question->config ?? []);
        if (! self::isEnabled((string) $question->type, $config)) {
            return null;
        }

        $answer = self::fold((string) $config[self::CONFIG_ANSWER]);

        return $question->options->first(static fn (SurveyOption $option): bool => $option->is_active && self::fold((string) $option->label) === $answer);
    }

    public static function isTriggered(SurveyQuestion $question, mixed $rawAnswer): bool
    {
        $option = self::triggerOption($question);
        if ($option === null || ! is_scalar($rawAnswer)) {
            return false;
        }

        return in_array(self::fold((string) $rawAnswer), [(string) $option->id, self::fold((string) $option->label), self::fold((string) $option->value)], true);
    }

    public static function isRequired(SurveyQuestion $question): bool
    {
        return filter_var($question->config[self::CONFIG_REQUIRED] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function label(array $config): string
    {
        return trim((string) ($config[self::CONFIG_LABEL] ?? '')) ?: self::DEFAULT_LABEL;
    }

    /**
     * Pisahkan jawaban Google Form "Tidak, kipas mati" menjadi pilihan dan catatannya.
     * Null bila pilihannya tidak ada atau lebih dari satu, karena jawabannya tidak bisa dipastikan.
     *
     * @param  array<int, string>  $options
     * @return array{answer: string, note: string|null}|null
     */
    public static function split(string $value, array $options): ?array
    {
        [$first, $rest] = self::cut($value);
        $answer = self::matchOption($first, $options);
        if ($answer === null || self::matchOption(self::cut($rest)[0], $options) !== null) {
            return null;
        }

        return ['answer' => $answer, 'note' => $rest !== '' ? $rest : null];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function cut(string $value): array
    {
        $parts = preg_split('/\s*[,;]\s*/u', trim($value), 2) ?: [''];

        return [$parts[0], trim($parts[1] ?? '')];
    }

    /**
     * @param  array<int, string>  $options
     */
    private static function matchOption(string $text, array $options): ?string
    {
        if ($text === '') {
            return null;
        }

        foreach ($options as $option) {
            $polarity = YesNoAnswer::normalize((string) $option);
            if (self::fold((string) $option) === self::fold($text) || ($polarity !== null && $polarity === YesNoAnswer::normalize($text))) {
                return (string) $option;
            }
        }

        return null;
    }

    private static function fold(string $text): string
    {
        return Str::lower(trim($text));
    }
}
