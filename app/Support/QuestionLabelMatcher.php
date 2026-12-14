<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Mencocokkan label pertanyaan di aplikasi dengan butir rekap Excel. Toleran terhadap
 * perbedaan kecil (tanda baca, spasi, salah ketik seperti "pengajuaan" atau "Kompetensi Kompetensi").
 */
final class QuestionLabelMatcher
{
    /** Minimum kemiripan label (persen) agar butir dianggap sama dengan butir Excel. */
    private const MATCH_THRESHOLD = 88.0;

    /**
     * Butir boleh memiliki "aliases" untuk redaksi lain dari pertanyaan yang sama
     * (mis. redaksi Google Form yang berbeda dari redaksi pada sheet Excel).
     *
     * @template TItem of array{label: string, aliases?: list<string>}
     *
     * @param  list<TItem>  $items
     * @return TItem|null
     */
    public static function match(string $questionLabel, array $items): ?array
    {
        $normalizedLabel = self::normalize($questionLabel);
        if ($normalizedLabel === '') {
            return null;
        }

        $bestItem = null;
        $bestScore = 0.0;

        foreach ($items as $item) {
            foreach ([$item['label'], ...($item['aliases'] ?? [])] as $candidateLabel) {
                $normalizedItem = self::normalize($candidateLabel);

                if ($normalizedItem === $normalizedLabel) {
                    return $item;
                }

                similar_text($normalizedItem, $normalizedLabel, $score);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestItem = $item;
                }
            }
        }

        return $bestScore >= self::MATCH_THRESHOLD ? $bestItem : null;
    }

    private static function normalize(string $label): string
    {
        $label = mb_strtolower(strip_tags($label));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '', $label));
    }
}
