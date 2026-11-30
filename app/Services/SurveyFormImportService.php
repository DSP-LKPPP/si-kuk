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

        $normalizedQuestions = array_values(array_map(static function (array $question): array {
            return [
                'label' => self::toString($question['label'] ?? null),
                'type' => self::toString($question['type'] ?? null, 'text'),
                'help_text' => self::toNullableString($question['help_text'] ?? null),
                'is_required' => (bool) ($question['is_required'] ?? false),
                'config' => is_array($question['config'] ?? null) ? $question['config'] : [],
                'options' => array_values(array_filter(array_map(static fn ($label): array => ['label' => self::toString(is_array($label) && array_key_exists('label', $label) ? $label['label'] : $label)], is_array($question['options'] ?? null) ? $question['options'] : []), static fn (array $option): bool => $option['label'] !== '')),
            ];
        }, $questions));

        $sections = self::groupQuestionsIntoSections(
            $normalizedQuestions,
            $audience,
            self::toString($data['section_title'] ?? null, 'Pertanyaan hasil import'),
            'Diimpor dari file '.self::toString($data['filename'] ?? null, 'Excel/CSV').'.',
        );

        SurveyFormBuilder::saveSections($form, $sections, recordActivity: true);

        return $form;
    }

    /**
     * Kelompokkan pertanyaan ke dalam bagian (section) yang terstruktur
     * untuk instrumen Peserta (Online & Daerah), Pengawas, dan Penyelenggara (Pelaksana).
     */
    public static function groupQuestionsIntoSections(
        array $questions,
        string $audience = 'peserta',
        string $defaultTitle = 'Pertanyaan hasil import',
        string $defaultDescription = '',
    ): array {
        if (count($questions) < 4) {
            return [[
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => $questions,
            ]];
        }

        if ($audience === 'pengawas') {
            return self::groupPengawasQuestions($questions, $defaultTitle, $defaultDescription);
        }

        if ($audience === 'pelaksana') {
            return self::groupPelaksanaQuestions($questions, $defaultTitle, $defaultDescription);
        }

        $sectionBuckets = [
            'pendaftaran' => [
                'title' => 'Pendaftaran & Akun PPSDM',
                'description' => 'Evaluasi kemudahan pembuatan akun, login, dan pendaftaran ujian pada ppsdm.lkpp.go.id.',
                'questions' => [],
            ],
            'pelayanan_pelaksana' => [
                'title' => 'Pelayanan Pelaksana Uji Kompetensi',
                'description' => 'Evaluasi bantuan informasi, pendampingan pendaftaran, dan integritas Pelaksana Uji Kompetensi.',
                'questions' => [],
            ],
            'tuk_online' => [
                'title' => 'Kesiapan Tempat Uji Kompetensi (TUK) Tersebar-Sewaktu',
                'description' => 'Evaluasi surat pernyataan dan persyaratan kesiapan TUK untuk ujian secara online.',
                'questions' => [],
            ],
            'sarana_pelaksanaan' => [
                'title' => 'Sarana, Jaringan & Administrasi Ujian',
                'description' => 'Kondisi ruangan/jaringan, kelistrikan, daftar hadir, dan kelancaran fasilitas selama ujian berlangsung.',
                'questions' => [],
            ],
            'pengawas' => [
                'title' => 'Kinerja Pengawas Ujian',
                'description' => 'Evaluasi pemaparan, pemeriksaan identitas/modul, pengaturan perangkat, dan ketanggapan Pengawas Ujian.',
                'questions' => [],
            ],
            'hasil' => [
                'title' => 'Hasil Uji Kompetensi & Evaluasi Materi Ujian',
                'description' => 'Informasi hasil kelulusan, kesiapan mandiri, kecukupan waktu, dan kesesuaian materi soal.',
                'questions' => [],
            ],
            'umum' => [
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => [],
            ],
        ];

        $matchedSpecializedCount = 0;

        foreach ($questions as $question) {
            $labelLower = Str::lower(trim((string) ($question['label'] ?? '')));

            if (str_starts_with($labelLower, 'pelaksana uji kompetensi ')) {
                $sectionBuckets['pelayanan_pelaksana']['questions'][] = $question;
                $matchedSpecializedCount++;
            } elseif (
                str_contains($labelLower, 'ppsdm.lkpp.go.id')
                || str_contains($labelLower, 'pembuatan akun')
                || str_contains($labelLower, 'membuat akun')
                || str_contains($labelLower, 'pendaftaran ujian')
                || str_contains($labelLower, 'mendaftar ujian')
                || str_contains($labelLower, 'perbaikan data diri')
                || str_contains($labelLower, 'mengisi data diri')
                || str_contains($labelLower, 'persyaratan mengikuti uji kompetensi')
            ) {
                $sectionBuckets['pendaftaran']['questions'][] = $question;
                $matchedSpecializedCount++;
            } elseif (
                str_contains($labelLower, 'tersebar-sewaktu')
                || str_contains($labelLower, 'tersebar sewaktu')
            ) {
                $sectionBuckets['tuk_online']['questions'][] = $question;
                $matchedSpecializedCount++;
            } elseif (
                str_contains($labelLower, 'pengawas ujian')
                || str_contains($labelLower, 'breakout')
                || str_contains($labelLower, 'mikrofon')
                || str_contains($labelLower, 'posisi kamera')
                || str_contains($labelLower, 'tata tertib')
            ) {
                $sectionBuckets['pengawas']['questions'][] = $question;
                $matchedSpecializedCount++;
            } elseif (
                str_contains($labelLower, 'jaringan yang digunakan')
                || str_contains($labelLower, 'pemadaman listrik')
                || str_contains($labelLower, 'tanda tangan pada daftar hadir')
                || str_contains($labelLower, 'sarana utama')
                || str_contains($labelLower, 'sarana pendukung')
                || str_contains($labelLower, 'bersih dan nyaman')
            ) {
                $sectionBuckets['sarana_pelaksanaan']['questions'][] = $question;
                $matchedSpecializedCount++;
            } elseif (
                str_contains($labelLower, 'apakah anda lulus')
                || str_contains($labelLower, 'kelulusan')
                || str_contains($labelLower, 'tidak lulus')
                || str_contains($labelLower, 'lulus ujian')
                || str_contains($labelLower, 'saya sudah optimal')
                || str_contains($labelLower, 'menjawab soal')
                || str_contains($labelLower, 'soal ujian')
                || str_contains($labelLower, 'soal yang diujikan')
                || str_contains($labelLower, 'waktu ujian')
                || str_contains($labelLower, 'waktu ideal')
                || str_contains($labelLower, 'mengerjakan ujian')
            ) {
                $sectionBuckets['hasil']['questions'][] = $question;
                $matchedSpecializedCount++;
            } else {
                $sectionBuckets['umum']['questions'][] = $question;
            }
        }

        if ($matchedSpecializedCount < 2) {
            return [[
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => $questions,
            ]];
        }

        // Gunakan judul singkat 'Hasil Uji Kompetensi' bila hanya berisi 1 pertanyaan kelulusan (Peserta Online)
        if (count($sectionBuckets['hasil']['questions']) === 1) {
            $sectionBuckets['hasil']['title'] = 'Hasil Uji Kompetensi';
        }
        if ($sectionBuckets['pelayanan_pelaksana']['questions'] === [] && $sectionBuckets['tuk_online']['questions'] !== []) {
            $sectionBuckets['pengawas']['title'] = 'Kinerja Pengawas Ujian (Breakout Room)';
        }

        $finalSections = [];
        foreach ($sectionBuckets as $bucket) {
            if ($bucket['questions'] !== []) {
                $finalSections[] = $bucket;
            }
        }

        return $finalSections;
    }

    private static function groupPengawasQuestions(array $questions, string $defaultTitle, string $defaultDescription): array
    {
        $buckets = [
            'kesiapan' => [
                'title' => 'Koordinasi & Kesiapan Sarana TUK',
                'description' => 'Evaluasi koordinasi penyelenggara, kesiapan perangkat, spesifikasi TUK, layout ruangan, dan teknisi IT.',
                'questions' => [],
            ],
            'administrasi' => [
                'title' => 'Ketertiban Administrasi & Kendala Pelaksanaan',
                'description' => 'Pemeriksaan identitas peserta, daftar hadir, perubahan jadwal/TUK, dan kendala teknis.',
                'questions' => [],
            ],
            'integritas' => [
                'title' => 'Integritas & Kepatuhan Ujian',
                'description' => 'Pemantauan indikasi kecurangan, janji kelulusan, atau penggunaan aplikasi remote.',
                'questions' => [],
            ],
            'umum' => [
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => [],
            ],
        ];

        $matched = 0;
        foreach ($questions as $q) {
            $l = Str::lower(trim((string) ($q['label'] ?? '')));
            if (str_contains($l, 'kecurangan') || str_contains($l, 'menjanjikan kelulusan') || str_contains($l, 'remote') || str_contains($l, 'vnc')) {
                $buckets['integritas']['questions'][] = $q;
                $matched++;
            } elseif (str_contains($l, 'identitas diri') || str_contains($l, 'daftar hadir') || str_contains($l, 'perubahan tuk') || str_contains($l, 'perubahan jadwal') || str_contains($l, 'kendala teknis') || str_contains($l, 'tambahan waktu')) {
                $buckets['administrasi']['questions'][] = $q;
                $matched++;
            } elseif (str_contains($l, 'komunikatif') || str_contains($l, 'sarana dan prasarana') || str_contains($l, 'layout ruang') || str_contains($l, 'teknisi it')) {
                $buckets['kesiapan']['questions'][] = $q;
                $matched++;
            } else {
                $buckets['umum']['questions'][] = $q;
            }
        }

        if ($matched < 2) {
            return [[
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => $questions,
            ]];
        }

        return array_values(array_filter($buckets, static fn (array $b): bool => $b['questions'] !== []));
    }

    private static function groupPelaksanaQuestions(array $questions, string $defaultTitle, string $defaultDescription): array
    {
        $buckets = [
            'pengawas' => [
                'title' => 'Evaluasi Kinerja Pengawas Ujian',
                'description' => 'Penilaian penyelenggara terhadap koordinasi, kedisiplinan, dan integritas Pengawas Ujian.',
                'questions' => [],
            ],
            'layanan_lkpp' => [
                'title' => 'Evaluasi Layanan & Portal Sertifikasi LKPP',
                'description' => 'Penilaian terhadap kemudahan informasi, respons staf LKPP, dan portal ppsdm.lkpp.go.id.',
                'questions' => [],
            ],
            'masukan' => [
                'title' => 'Masukan & Saran',
                'description' => 'Saran dan masukan penyelenggara untuk peningkatan layanan uji kompetensi.',
                'questions' => [],
            ],
        ];

        $matched = 0;
        foreach ($questions as $q) {
            $l = Str::lower(trim((string) ($q['label'] ?? '')));
            if (str_starts_with($l, 'pengawas ujian ')) {
                $buckets['pengawas']['questions'][] = $q;
                $matched++;
            } elseif (str_contains($l, 'masukan') || str_contains($l, 'saran')) {
                $buckets['masukan']['questions'][] = $q;
                $matched++;
            } else {
                $buckets['layanan_lkpp']['questions'][] = $q;
                if (str_contains($l, 'lkpp') || str_contains($l, 'direktorat sertifikasi') || str_contains($l, 'permohonan uji kompetensi')) {
                    $matched++;
                }
            }
        }

        if ($matched < 2) {
            return [[
                'title' => $defaultTitle,
                'description' => $defaultDescription,
                'questions' => $questions,
            ]];
        }

        return array_values(array_filter($buckets, static fn (array $b): bool => $b['questions'] !== []));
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
        $agreementSet = ['sangat setuju', 'setuju', 'kurang setuju', 'tidak setuju', 'sangat tidak setuju'];
        $allAgreementValues = $normalized !== [] && count(array_diff($normalized, $agreementSet)) === 0;
        $headerLower = Str::lower(trim($header));
        $isQuestionSentence = str_starts_with($headerLower, 'apakah ')
            || str_starts_with($headerLower, 'bagaimana ')
            || str_starts_with($headerLower, 'seberapa ')
            || str_starts_with($headerLower, 'menurut saya')
            || str_starts_with($headerLower, 'selama ')
            || str_starts_with($headerLower, 'terdapat ')
            || str_contains($headerLower, '?')
            || mb_strlen($headerLower) > 35;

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
        } elseif ($allAgreementValues) {
            $type = 'radio';
            $options = array_values(array_unique(array_merge(['Sangat Setuju', 'Setuju', 'Tidak Setuju', 'Sangat Tidak Setuju'], $displayValues)));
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

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = ',';
        if (is_string($firstLine)) {
            $commaCount = substr_count($firstLine, ',');
            $semicolonCount = substr_count($firstLine, ';');
            if ($semicolonCount > $commaCount && $semicolonCount >= 2) {
                $delimiter = ';';
            }
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($rows === [] && isset($row[0]) && is_string($row[0])) {
                $row[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
            }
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
            preg_match_all('/<si\b[^>]*?(?:\/>|>(.*?)<\/si>)/s', $sharedXml, $items, PREG_SET_ORDER);
            foreach ($items as $itemMatch) {
                $item = $itemMatch[1] ?? '';
                if ($item === '') {
                    $shared[] = '';

                    continue;
                }
                preg_match_all('/<t\b[^>]*?(?:\/>|>(.*?)<\/t>)/s', $item, $texts);
                $shared[] = html_entity_decode(strip_tags(implode('', $texts[1] ?? [])), ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        $rows = [];
        preg_match_all('/<row\b[^>]*?(?:\/>|>(.*?)<\/row>)/s', $sheetXml, $rowMatches, PREG_SET_ORDER);
        foreach ($rowMatches as $rowMatch) {
            $rowXml = $rowMatch[1] ?? '';
            if ($rowXml === '') {
                continue;
            }

            $values = [];
            $nextColumn = 0;
            preg_match_all('/<c\b([^>]*?)(?:\/>|>(.*?)<\/c>)/s', $rowXml, $cellMatches, PREG_SET_ORDER);
            foreach ($cellMatches as $cell) {
                $attributes = $cell[1] ?? '';
                $body = $cell[2] ?? '';

                if (preg_match('/\br="([A-Z]+)\d+"/i', $attributes, $refMatch) === 1) {
                    $column = self::columnNumber(strtoupper($refMatch[1]));
                    $nextColumn = $column + 1;
                } else {
                    $column = $nextColumn;
                    $nextColumn++;
                }

                // Sel kosong (self-closing <c r="C2" s="1"/> atau tanpa isi) tetap dipertahankan kosong pada indeks kolom aslinya
                if ($body === '') {
                    $values[$column] = '';

                    continue;
                }

                preg_match('/\bt="([^"]+)"/', $attributes, $typeMatch);
                preg_match('/<v\b[^>]*?(?:\/>|>(.*?)<\/v>)/s', $body, $valueMatch);
                $type = $typeMatch[1] ?? '';
                $value = html_entity_decode((string) ($valueMatch[1] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');

                if ($type === 's') {
                    $sharedIdx = is_numeric($value) ? (int) $value : -1;
                    $value = $sharedIdx >= 0 ? ($shared[$sharedIdx] ?? '') : $value;
                } elseif ($type === 'inlineStr') {
                    preg_match_all('/<t\b[^>]*?(?:\/>|>(.*?)<\/t>)/s', $body, $texts);
                    $value = html_entity_decode(strip_tags(implode('', $texts[1] ?? [])), ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
                $values[$column] = $value;
            }
            if ($values !== []) {
                $max = max(array_keys($values));
                $headerCount = isset($rows[0]) ? count($rows[0]) : 0;
                $totalColumns = max($max + 1, $headerCount);
                $out = array_fill(0, $totalColumns, '');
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
