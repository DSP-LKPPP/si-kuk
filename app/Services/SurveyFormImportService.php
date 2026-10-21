<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyForm;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SurveyFormImportService
{
    public static function inspect(string $path, string $disk = 'local', int $sampleRows = 12): array
    {
        $absolute = Storage::disk($disk)->path($path);
        if (! is_file($absolute)) {
            throw new RuntimeException('File import tidak ditemukan.');
        }

        $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $rows = match ($extension) {
            'xlsx' => self::readXlsx($absolute),
            'csv' => self::readCsv($absolute),
            default => throw new RuntimeException('Format file belum didukung. Gunakan .xlsx atau .csv.'),
        };

        if ($rows === []) {
            throw new RuntimeException('File tidak memiliki data.');
        }

        $headers = array_map(static fn ($value): string => trim((string) $value), array_shift($rows));
        $headers = self::uniqueHeaders($headers);
        $dataRows = [];
        foreach ($rows as $row) {
            $normalized = [];
            foreach ($headers as $index => $header) {
                $normalized[$index] = isset($row[$index]) ? trim((string) $row[$index]) : '';
            }
            if (collect($normalized)->filter(fn ($v) => $v !== '')->isNotEmpty()) {
                $dataRows[] = $normalized;
            }
        }

        $questions = [];
        foreach ($headers as $index => $header) {
            if ($header === '') {
                continue;
            }
            $values = array_values(array_filter(array_map(fn ($row) => $row[$index] ?? '', $dataRows), fn ($v) => $v !== ''));
            $questions[] = self::inferQuestion($header, $values);
        }

        return [
            'headers' => $headers,
            'sample_rows' => array_slice($dataRows, 0, $sampleRows),
            'total_rows' => count($dataRows),
            'questions' => $questions,
        ];
    }

    public static function readData(string $path, string $disk = 'local'): array
    {
        $absolute = Storage::disk($disk)->path($path);
        if (! is_file($absolute)) {
            throw new RuntimeException('File import tidak ditemukan.');
        }

        $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $rows = match ($extension) {
            'xlsx' => self::readXlsx($absolute),
            'csv' => self::readCsv($absolute),
            default => throw new RuntimeException('Format file belum didukung. Gunakan .xlsx atau .csv.'),
        };

        if ($rows === []) {
            throw new RuntimeException('File tidak memiliki data.');
        }

        $headers = self::uniqueHeaders(array_map(static fn ($value): string => trim((string) $value), array_shift($rows)));
        $dataRows = [];
        foreach ($rows as $row) {
            $normalized = [];
            foreach ($headers as $index => $header) {
                $normalized[$index] = isset($row[$index]) ? trim((string) $row[$index]) : '';
            }
            if (collect($normalized)->filter(fn ($v) => $v !== '')->isNotEmpty()) {
                $dataRows[] = $normalized;
            }
        }

        return ['headers' => $headers, 'rows' => $dataRows, 'total_rows' => count($dataRows)];
    }

    public static function createFormFromImport(array $data, ?int $userId = null): SurveyForm
    {
        $name = trim((string) ($data['name'] ?? '')) ?: 'Form hasil import';
        $audience = (string) ($data['audience'] ?? 'pengawas');
        $questions = $data['questions'] ?? [];

        $form = new SurveyForm;
        $form->forceFill([
            'code' => 'FORM-'.Str::upper(Str::random(10)),
            'name' => $name,
            'description' => self::toNullableString($data['description'] ?? null),
            'assessment_session_id' => $data['assessment_session_id'] ?? null,
            'audience' => $audience,
            'allow_guest' => true,
            'is_active' => true,
        ]);
        $form->save();

        SurveyFormBuilder::saveSections($form, [[
            'title' => $data['section_title'] ?? 'Pertanyaan hasil import',
            'description' => 'Diimpor dari file '.self::toString($data['filename'] ?? null, 'Excel/CSV').'.',
            'questions' => array_values(array_map(static function (array $question): array {
                return [
                    'label' => self::toString($question['label'] ?? null),
                    'type' => self::toString($question['type'] ?? null, 'text'),
                    'help_text' => self::toNullableString($question['help_text'] ?? null),
                    'is_required' => (bool) ($question['is_required'] ?? false),
                    'config' => is_array($question['config'] ?? null) ? $question['config'] : [],
                    'options' => array_values(array_filter(array_map(static fn ($label): array => ['label' => self::toString(is_array($label) && array_key_exists('label', $label) ? $label['label'] : $label)], is_array($question['options'] ?? null) ? $question['options'] : []), static fn (array $option): bool => $option['label'] !== '')),
                ];
            }, $questions)),
        ]]);

        return $form;
    }

    private static function toString(mixed $value, string $default = ''): string
    {
        if (is_array($value)) {
            if (array_key_exists('name', $value)) {
                return self::toString($value['name'], $default);
            }
            if (array_key_exists('label', $value)) {
                return self::toString($value['label'], $default);
            }
            if (array_key_exists('path', $value)) {
                return self::toString($value['path'], $default);
            }

            return $default;
        }
        if ($value instanceof \Stringable) {
            return trim((string) $value);
        }
        if ($value === null) {
            return $default;
        }

        return trim((string) $value);
    }

    private static function toNullableString(mixed $value): ?string
    {
        $value = self::toString($value);

        return $value === '' ? null : $value;
    }

    public static function inferForResult(string $header, array $values): array
    {
        return self::inferQuestion($header, $values);
    }

    private static function inferQuestion(string $header, array $values): array
    {
        $placeholders = ['-', '–', '—', 'n/a', 'na', 'null', 'none', '.'];
        $meaningfulValues = array_values(array_filter(
            $values,
            static fn ($value): bool => ! in_array(Str::lower(trim((string) $value)), $placeholders, true),
        ));
        $effectiveValues = $meaningfulValues !== [] ? $meaningfulValues : $values;

        $normalized = array_values(array_unique(array_map(static fn ($value): string => Str::lower(trim((string) $value)), $effectiveValues)));
        $displayValues = array_values(array_unique(array_map(static fn ($value): string => trim((string) $value), $effectiveValues)));
        $type = 'text';
        $options = [];
        $config = [];

        $hasAffirmative = count(array_intersect($normalized, ['ya', 'iya', 'yes'])) > 0;
        $hasNegative = count(array_intersect($normalized, ['tidak', 'no'])) > 0;
        $hasExplicitBinaryValue = $hasAffirmative || $hasNegative;
        $allBinaryValues = $normalized !== [] && count(array_diff($normalized, ['ya', 'iya', 'yes', 'tidak', 'no'])) === 0;
        $hasNumericOutlier = count(array_filter($normalized, static fn (string $value): bool => is_numeric(str_replace(',', '.', $value)))) > 0;
        $headerLower = Str::lower(trim($header));
        $isQuestionSentence = str_starts_with($headerLower, 'apakah ')
            || str_starts_with($headerLower, 'bagaimana ')
            || str_starts_with($headerLower, 'seberapa ')
            || str_contains($headerLower, '?');

        if ($hasAffirmative && $hasNegative) {
            $type = 'radio';
            $options = in_array('iya', $normalized, true) && ! in_array('ya', $normalized, true)
                ? ['Iya', 'Tidak']
                : ['Ya', 'Tidak'];
        } elseif ($allBinaryValues) {
            $type = 'radio';
            $options = in_array('iya', $normalized, true) && ! in_array('ya', $normalized, true)
                ? ['Iya', 'Tidak']
                : ['Ya', 'Tidak'];
        } elseif ($hasExplicitBinaryValue && $hasNumericOutlier) {
            $type = 'radio';
            $options = in_array('iya', $normalized, true) && ! in_array('ya', $normalized, true)
                ? ['Iya', 'Tidak']
                : ['Ya', 'Tidak'];
        } elseif (self::looksLikeDate($effectiveValues) || ($effectiveValues === [] && str_contains($headerLower, 'tanggal') && ! $isQuestionSentence)) {
            $type = 'date';
        } elseif (self::looksLikeTime($effectiveValues) || ($effectiveValues === [] && (str_contains($headerLower, 'waktu') || str_contains($headerLower, 'jam')) && ! $isQuestionSentence)) {
            $type = 'time';
        } elseif ($displayValues !== [] && count(array_filter($displayValues, static fn ($value): bool => is_numeric(str_replace(',', '.', $value)))) === count($displayValues)) {
            $numericValues = array_map(static fn ($value): float => (float) str_replace(',', '.', $value), $displayValues);
            $minimum = min($numericValues);
            $maximum = max($numericValues);
            if ($minimum >= 1 && $maximum <= 5) {
                $type = 'linear_scale';
                $config = ['scale_min' => 1, 'scale_max' => 5, 'min_label' => 'Sangat tidak puas', 'max_label' => 'Sangat puas'];
            } elseif ($minimum >= 0 && $maximum <= 10 && $maximum > $minimum) {
                $type = 'linear_scale';
                $config = ['scale_min' => (int) $minimum, 'scale_max' => (int) $maximum, 'min_label' => 'Minimum', 'max_label' => 'Maksimum'];
            } else {
                $type = 'number';
            }
        } elseif (count($displayValues) >= 2 && count($displayValues) <= 8 && count($effectiveValues) >= 5) {
            $type = 'select';
            $options = $displayValues;
        }

        return [
            'label' => $header,
            'type' => $type,
            'is_required' => false,
            'options' => $options,
            'config' => $config,
        ];
    }

    private static function looksLikeDate(array $values): bool
    {
        if ($values === []) {
            return false;
        }
        $checked = array_slice($values, 0, 20);
        $valid = 0;
        foreach ($checked as $value) {
            $v = trim((string) $value);
            if (
                preg_match('/^\d{4}-\d{2}-\d{2}/', $v)
                || preg_match('/^\d{1,2}[\/-]\d{1,2}[\/-]\d{4}$/', $v)
                || SurveyResultImportService::detectDateFormat($v) !== null
            ) {
                $valid++;
            }
        }

        return $valid > 0 && ($valid / count($checked)) >= 0.6;
    }

    private static function looksLikeTime(array $values): bool
    {
        if ($values === []) {
            return false;
        }
        $checked = array_slice($values, 0, 20);
        $valid = 0;
        foreach ($checked as $value) {
            if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', trim((string) $value))) {
                $valid++;
            }
        }

        return $valid > 0 && ($valid / count($checked)) >= 0.6;
    }

    private static function uniqueHeaders(array $headers): array
    {
        $seen = [];
        foreach ($headers as $i => $header) {
            $base = $header !== '' ? $header : 'Kolom '.($i + 1);
            $key = Str::lower($base);
            if (isset($seen[$key])) {
                $seen[$key]++;
                $headers[$i] = $base.' ('.$seen[$key].')';
            } else {
                $seen[$key] = 1;
                $headers[$i] = $base;
            }
        }

        return $headers;
    }

    private static function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('CSV tidak dapat dibaca.');
        }
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private static function readXlsx(string $path): array
    {
        $sheetXml = self::readZipEntry($path, 'xl/worksheets/sheet1.xml');
        if ($sheetXml === null) {
            throw new RuntimeException('Sheet pertama XLSX tidak ditemukan atau file tidak dapat dibaca.');
        }

        $sharedXml = self::readZipEntry($path, 'xl/sharedStrings.xml');
        $shared = [];
        if ($sharedXml !== null) {
            preg_match_all('/<si\b[^>]*>(.*?)<\/si>/s', $sharedXml, $items);
            foreach ($items[1] ?? [] as $item) {
                preg_match_all('/<t\b[^>]*>(.*?)<\/t>/s', $item, $texts);
                $shared[] = html_entity_decode(strip_tags(implode('', $texts[1] ?? [])), ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        $rows = [];
        preg_match_all('/<row\b[^>]*>(.*?)<\/row>/s', $sheetXml, $rowMatches);
        foreach ($rowMatches[1] ?? [] as $rowXml) {
            $values = [];
            preg_match_all('/<c\b([^>]*)>(.*?)<\/c>/s', $rowXml, $cellMatches, PREG_SET_ORDER);
            foreach ($cellMatches as $cell) {
                $attributes = $cell[1] ?? '';
                $body = $cell[2] ?? '';
                preg_match('/\br="([A-Z]+\d+)"/', $attributes, $refMatch);
                preg_match('/\bt="([^"]+)"/', $attributes, $typeMatch);
                preg_match('/<v\b[^>]*>(.*?)<\/v>/s', $body, $valueMatch);
                $ref = $refMatch[1] ?? '';
                preg_match('/([A-Z]+)/', $ref, $columnMatch);
                $column = self::columnNumber($columnMatch[1] ?? 'A');
                $type = $typeMatch[1] ?? '';
                $value = html_entity_decode((string) ($valueMatch[1] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');

                if ($type === 's') {
                    $value = $shared[(int) $value] ?? $value;
                } elseif ($type === 'inlineStr') {
                    preg_match_all('/<t\b[^>]*>(.*?)<\/t>/s', $body, $texts);
                    $value = html_entity_decode(strip_tags(implode('', $texts[1] ?? [])), ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
                $values[$column] = $value;
            }
            if ($values !== []) {
                $max = max(array_keys($values));
                $out = array_fill(0, $max + 1, '');
                foreach ($values as $column => $value) {
                    $out[$column] = $value;
                }
                $rows[] = $out;
            }
        }

        // Excel stores dates/timestamps as serial numbers. Google Forms commonly
        // names the timestamp column "Timestamp", which is not covered by a
        // header check for only "tanggal" or "waktu".
        if ($rows !== []) {
            $headers = array_map(static fn ($v) => Str::lower(trim((string) $v)), $rows[0]);
            foreach ($rows as $r => $row) {
                if ($r === 0) {
                    continue;
                }
                foreach ($row as $c => $value) {
                    $header = $headers[$c] ?? '';
                    if (! is_numeric($value)) {
                        continue;
                    }

                    if (self::isTimestampColumn($header) && (float) $value > 20000) {
                        $rows[$r][$c] = self::excelSerialToDateTime((float) $value);
                    } elseif ((str_contains($header, 'tanggal') || str_contains($header, 'date')) && (float) $value > 20000 && (float) $value < 100000) {
                        $rows[$r][$c] = self::excelSerialToDate((float) $value);
                    } elseif ((str_contains($header, 'waktu') || str_contains($header, 'jam') || str_contains($header, 'time')) && (float) $value >= 0 && (float) $value < 1 && str_contains((string) $value, '.')) {
                        $rows[$r][$c] = self::excelSerialToTime((float) $value);
                    }
                }
            }
        }

        return $rows;
    }

    private static function readZipEntry(string $path, string $entry): ?string
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($path) === true) {
                $content = $zip->getFromName($entry);
                $zip->close();

                return $content === false ? null : $content;
            }
        }

        $command = 'unzip -p '.escapeshellarg($path).' '.escapeshellarg($entry).' 2>/dev/null';
        $content = shell_exec($command);

        return is_string($content) && $content !== '' ? $content : null;
    }

    private static function isTimestampColumn(string $header): bool
    {
        return str_contains($header, 'timestamp')
            || str_contains($header, 'stempel waktu')
            || str_contains($header, 'waktu pengisian')
            || str_contains($header, 'tanggal dan waktu')
            || str_contains($header, 'date time')
            || str_contains($header, 'datetime');
    }

    private static function excelSerialToDateTime(float $serial): string
    {
        $seconds = (int) round($serial * 86400);

        return (new \DateTimeImmutable('1899-12-30 00:00:00'))
            ->modify('+'.$seconds.' seconds')
            ->format('n/j/Y g:i:s A');
    }

    private static function excelSerialToDate(float $serial): string
    {
        $days = (int) floor($serial);

        return (new \DateTimeImmutable('1899-12-30'))->modify('+'.$days.' days')->format('Y-m-d');
    }

    private static function excelSerialToTime(float $serial): string
    {
        $seconds = (int) round(($serial - floor($serial)) * 86400);
        $seconds = max(0, min(86399, $seconds));

        return gmdate('H:i:s', $seconds);
    }

    private static function columnNumber(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $letter) {
            $n = $n * 26 + ord($letter) - 64;
        }

        return $n - 1;
    }
}
