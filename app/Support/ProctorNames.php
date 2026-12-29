<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Nama pengawas di BAP diketik bebas: beberapa orang sering ditulis dalam satu teks.
 */
class ProctorNames
{
    private const SEPARATOR = '/[,;\r\n&]+|\s+dan\s+/iu';

    private const LIST_NUMBER = '/^\s*(?:\d+\s*[.)]|[-•*])\s*/u';

    /** Gelar bertitik seperti S.H. atau S.Kom, atau gelar umum tanpa titik. Huruf besar dibedakan dari nama. */
    private const DEGREE = '/^(?:\p{L}{1,5}(?:\.\p{L}{1,6})+\.?|(?:S\.?\s?(?:E|H|T|S|Sos|Kom|IP|AP|Pd|Si|STP|Psi)|M\.?\s?(?:M|T|H|Si|Kom|AP|Pd|A|BA|Sc|Eng)|Ph\.?\s?D|Ak|CA|CPA)\.?)$/u';

    private const TITLES = ['prof', 'dr', 'drs', 'dra', 'ir', 'hj', 'h'];

    /**
     * Memecah teks menjadi satu nama per orang. Gelar di belakang koma tetap menempel pada pemiliknya.
     *
     * @return list<string>
     */
    public static function split(string $text): array
    {
        $names = [];

        foreach (preg_split(self::SEPARATOR, $text) ?: [] as $part) {
            $part = Str::squish((string) preg_replace(self::LIST_NUMBER, '', $part));

            if ($names !== [] && preg_match(self::DEGREE, $part) === 1) {
                $names[array_key_last($names)] .= ', '.$part;

                continue;
            }

            $name = preg_match('/[,\s]\p{L}{1,5}(?:\.\p{L}{1,6})+\.$/u', $part) === 1 ? $part : rtrim($part, '. ');

            if (preg_match('/\p{L}/u', $name) === 1) {
                $names[] = $name;
            }
        }

        return collect($names)->unique(self::normalize(...))->values()->all();
    }

    /**
     * Mencari satu-satunya orang yang cocok dengan nama yang diketik. Nama lengkap didahulukan, lalu
     * nama panggilan, singkatan ("M. Abu"), dan nama yang ditulis lebih panjang. Null jika tidak ada
     * atau lebih dari satu orang yang cocok.
     *
     * @param  array<array-key, string>  $candidates  nama per ID
     */
    public static function match(string $name, array $candidates): ?string
    {
        $words = self::words($name);

        if ($words === []) {
            return null;
        }

        $candidateWords = array_filter(array_map(self::words(...), $candidates));
        $rules = [
            static fn (array $candidate): bool => $candidate === $words,
            static fn (array $candidate): bool => self::isContained($words, $candidate),
            static fn (array $candidate): bool => count($candidate) > 1 && self::isContained($candidate, $words),
        ];

        foreach ($rules as $rule) {
            $matches = array_keys(array_filter($candidateWords, $rule));

            if ($matches !== []) {
                return count($matches) === 1 ? (string) $matches[0] : null;
            }
        }

        return null;
    }

    /**
     * Kata pembentuk nama, tanpa gelar di depan maupun di belakang koma.
     *
     * @return list<string>
     */
    private static function words(string $name): array
    {
        $words = preg_split('/[^\p{L}\']+/u', Str::lower(Str::before($name, ',')), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        while (count($words) > 1 && in_array($words[0], self::TITLES, true)) {
            array_shift($words);
        }

        return $words;
    }

    /**
     * Setiap kata harus punya pasangannya sendiri. Satu huruf dianggap inisial, tetapi minimal satu kata harus utuh.
     *
     * @param  list<string>  $words
     * @param  list<string>  $fullName
     */
    private static function isContained(array $words, array $fullName): bool
    {
        $initials = array_filter($words, static fn (string $word): bool => mb_strlen($word) === 1);

        if (max(array_map(mb_strlen(...), $words)) < 3) {
            return false;
        }

        foreach ([...array_diff_key($words, $initials), ...$initials] as $word) {
            $position = array_search($word, $fullName, true);

            if ($position === false && mb_strlen($word) === 1) {
                $position = array_key_first(array_filter($fullName, static fn (string $other): bool => str_starts_with($other, $word))) ?? false;
            }

            if ($position === false) {
                return false;
            }

            unset($fullName[$position]);
        }

        return true;
    }

    /**
     * Bentuk pembanding: huruf kecil, spasi tunggal, tanpa titik di akhir.
     */
    public static function normalize(?string $name): string
    {
        return rtrim(Str::lower(Str::squish((string) $name)), '. ');
    }
}
