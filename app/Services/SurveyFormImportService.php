<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Support\OtherChoiceAnswer;
use App\Support\YesNoAnswer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SurveyFormImportService
{
    /**
     * Nama tab opsional pada file .xlsx yang menjelaskan jenis setiap kolom.
     */
    public const STRUCTURE_SHEET = 'Struktur Form';

    /**
     * Penulisan jenis pertanyaan yang dikenali pada kolom "Jenis" sheet Struktur Form
     * (istilah Google Form berbahasa Indonesia, istilah aplikasi, dan kode tipe).
     *
     * @var array<string, string>
     */
    public const STRUCTURE_TYPES = [
        'jawaban singkat' => 'text', 'teks singkat' => 'text', 'isian singkat' => 'text', 'uraian singkat' => 'text', 'text' => 'text',
        'paragraf' => 'textarea', 'uraian' => 'textarea', 'textarea' => 'textarea',
        'pilihan ganda' => 'radio', 'radio' => 'radio',
        'kotak centang' => 'checkbox', 'checkbox' => 'checkbox',
        'drop-down' => 'select', 'dropdown' => 'select', 'select' => 'select',
        'skala linier' => 'linear_scale', 'skala linear' => 'linear_scale', 'linear_scale' => 'linear_scale',
        'rating' => 'rating',
        'kisi pilihan ganda' => 'multiple_grid', 'petak pilihan ganda' => 'multiple_grid', 'multiple_grid' => 'multiple_grid',
        'kisi kotak centang' => 'checkbox_grid', 'petak kotak centang' => 'checkbox_grid', 'checkbox_grid' => 'checkbox_grid',
        'tanggal' => 'date', 'date' => 'date',
        'waktu' => 'time', 'time' => 'time',
        'angka' => 'number', 'number' => 'number',
    ];

    /**
     * Jenis pada sheet Struktur Form yang tidak dijadikan pertanyaan (sudah diisi lewat isian bawaan sistem).
     *
     * @var array<int, string>
     */
    public const STRUCTURE_IGNORED_TYPES = ['data identitas', 'identitas', 'otomatis google form', 'abaikan', 'timestamp'];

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

        $structure = $extension === 'xlsx' ? self::readStructure($absolute) : [];

        $questions = [];
        foreach ($headers as $index => $header) {
            if ($header === '') {
                continue;
            }
            $values = array_values(array_filter(array_map(fn ($row) => $row[$index] ?? '', $dataRows), fn ($v) => $v !== ''));
            $question = self::structureQuestionFor($header, $structure) ?? self::inferQuestion($header, $values);
            $question['include'] ??= ! SurveyResultImportService::isNonQuestionHeader($header);
            $questions[] = self::withSuggestedPlaceholder($question);
        }

        return [
            'headers' => $headers,
            'sample_rows' => array_slice($dataRows, 0, $sampleRows),
            'total_rows' => count($dataRows),
            'questions' => self::groupGridQuestions($questions),
            'uses_structure_sheet' => $structure !== [],
        ];
    }

    /**
     * Baca sheet "Struktur Form" (bila ada) yang menjelaskan jenis tiap kolom:
     * jenis pertanyaan, pilihan, opsi "Lainnya", skala, placeholder, dan bagian.
     *
     * @return array<string, array<string, string>> Kunci: judul kolom yang dinormalisasi.
     */
    public static function readStructure(string $absolutePath): array
    {
        $sheetEntry = self::xlsxSheetEntry($absolutePath, self::STRUCTURE_SHEET);
        if ($sheetEntry === null) {
            return [];
        }

        $rows = self::readXlsx($absolutePath, $sheetEntry);
        $headerIndex = null;
        foreach ($rows as $index => $row) {
            if (in_array('kolom', array_map(static fn ($value): string => Str::lower(trim((string) $value)), $row), true)) {
                $headerIndex = $index;

                break;
            }
        }
        if ($headerIndex === null) {
            return [];
        }

        $columns = array_map(static fn ($value): string => Str::lower(trim((string) $value)), $rows[$headerIndex]);
        $structure = [];
        foreach (array_slice($rows, $headerIndex + 1) as $row) {
            $entry = [];
            foreach ($columns as $position => $column) {
                if ($column !== '') {
                    $entry[$column] = trim((string) ($row[$position] ?? ''));
                }
            }
            $label = $entry['kolom'] ?? '';
            if ($label !== '') {
                $structure[self::structureKey($label)] = $entry;
            }
        }

        return $structure;
    }

    /**
     * Terapkan definisi sheet "Struktur Form" ke satu kolom tanpa menggabungkan kolom kisi,
     * sehingga tetap satu pertanyaan per kolom (dipakai import hasil).
     *
     * @param  array<string, mixed>  $inferred
     * @param  array<string, array<string, string>>  $structure
     * @return array<string, mixed>
     */
    public static function applyStructureToColumn(string $header, array $inferred, array $structure): array
    {
        $question = self::structureQuestionFor($header, $structure);
        if ($question === null) {
            return $inferred;
        }

        if (in_array($question['type'], ['multiple_grid', 'checkbox_grid'], true)) {
            $question['type'] = $question['type'] === 'checkbox_grid' ? 'checkbox' : 'radio';
            $question['options'] = array_column($question['config']['grid_columns'] ?? [], 'label');
            unset($question['config']['grid_rows'], $question['config']['grid_columns']);
        }

        return $question;
    }

    /**
     * @param  array<string, array<string, string>>  $structure
     * @return array<string, mixed>|null
     */
    private static function structureQuestionFor(string $header, array $structure): ?array
    {
        $entry = $structure[self::structureKey($header)] ?? null;
        if ($entry === null) {
            return null;
        }

        $typeText = Str::lower(trim($entry['jenis'] ?? ''));
        $type = self::STRUCTURE_TYPES[$typeText] ?? null;
        $isIgnored = in_array($typeText, self::STRUCTURE_IGNORED_TYPES, true);
        if ($type === null && ! $isIgnored) {
            return null;
        }
        $type ??= 'text';

        $options = array_values(array_filter(
            array_map('trim', preg_split('/\s*[|\n]\s*/', $entry['pilihan'] ?? '') ?: []),
            static fn (string $option): bool => $option !== '',
        ));

        $config = self::structureClusterConfig($entry);
        if (in_array($type, ['text', 'textarea', 'number'], true) && ($entry['placeholder'] ?? '') !== '') {
            $config['placeholder'] = $entry['placeholder'];
        }
        if (in_array($type, OtherChoiceAnswer::CHOICE_TYPES, true) && self::isTruthy($entry['opsi lainnya'] ?? '')) {
            $config['allow_other'] = true;
            if (($entry['placeholder'] ?? '') !== '') {
                $config['other_placeholder'] = $entry['placeholder'];
            }
        }
        if ($type === 'linear_scale') {
            $minimum = is_numeric($entry['skala min'] ?? null) ? (int) $entry['skala min'] : (is_numeric($options[0] ?? null) ? (int) $options[0] : 1);
            $maximum = is_numeric($entry['skala maks'] ?? null) ? (int) $entry['skala maks'] : (is_numeric(end($options) ?: null) ? (int) end($options) : 5);
            $config += [
                'scale_min' => $minimum,
                'scale_max' => max($maximum, $minimum + 1),
                'min_label' => $entry['label min'] ?? '',
                'max_label' => $entry['label maks'] ?? '',
            ];
            $options = [];
        }

        if (in_array($type, ['multiple_grid', 'checkbox_grid'], true)) {
            $rowLabel = self::splitGridHeader($header)[1] ?? $header;
            $config['grid_rows'] = [['label' => $rowLabel]];
            $config['grid_columns'] = array_map(static fn (string $option): array => ['label' => $option], $options);
            $options = [];
        }

        return [
            'label' => $header,
            'type' => $type,
            'is_required' => self::isTruthy($entry['wajib'] ?? ''),
            'options' => $options,
            'config' => $config,
            'help_text' => ($entry['deskripsi'] ?? '') !== '' ? $entry['deskripsi'] : null,
            'section' => ($entry['bagian'] ?? '') !== '' && $entry['bagian'] !== '-' ? $entry['bagian'] : null,
            'section_description' => ($entry['keterangan bagian'] ?? '') !== '' ? $entry['keterangan bagian'] : null,
            'include' => ! $isIgnored,
            'cluster' => ($entry['kluster'] ?? '') !== '' ? $entry['kluster'] : null,
        ];
    }

    /**
     * Rincian kluster dari kolom "No. Butir", "Cara Hitung", dan "Jawaban Diharapkan" sheet Struktur Form.
     *
     * @param  array<string, string>  $entry
     * @return array<string, mixed>
     */
    private static function structureClusterConfig(array $entry): array
    {
        $scoring = match (Str::lower(trim($entry['cara hitung'] ?? ''))) {
            'skala', 'scale' => SurveyCluster::SCORING_SCALE,
            'ya/tidak', 'ya / tidak', 'ya-tidak', 'yes_no' => SurveyCluster::SCORING_YES_NO,
            'informasi', 'info', 'tidak dinilai' => SurveyCluster::SCORING_INFO,
            default => null,
        };
        $expected = YesNoAnswer::normalize((string) ($entry['jawaban diharapkan'] ?? ''));
        $item = trim((string) ($entry['no. butir'] ?? $entry['no butir'] ?? ''));

        return array_filter([
            SurveyCluster::CONFIG_ITEM => $item !== '' && $item !== '-' ? $item : null,
            SurveyCluster::CONFIG_ORDER => is_numeric($entry['urutan kluster'] ?? null) ? (int) $entry['urutan kluster'] : null,
            SurveyCluster::CONFIG_SCORING => $scoring,
            SurveyCluster::CONFIG_EXPECTED => $expected,
        ], fn ($value): bool => $value !== null);
    }

    /**
     * Gabungkan kolom ekspor Google Form "Pertanyaan [Baris]" menjadi satu pertanyaan kisi.
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<int, array<string, mixed>>
     */
    private static function groupGridQuestions(array $questions): array
    {
        $grouped = [];
        $openGroupIndex = null;

        foreach ($questions as $question) {
            $config = is_array($question['config'] ?? null) ? $question['config'] : [];
            $parts = self::splitGridHeader((string) ($question['label'] ?? ''));
            $isStructuredGrid = in_array($question['type'] ?? '', ['multiple_grid', 'checkbox_grid'], true);
            $isInferredGrid = ! $isStructuredGrid && $parts !== null && in_array($question['type'] ?? '', ['radio', 'select', 'checkbox'], true);

            if ($parts === null || (! $isStructuredGrid && ! $isInferredGrid)) {
                $grouped[] = $question;
                $openGroupIndex = null;

                continue;
            }

            [$baseLabel, $rowLabel] = $parts;
            $gridType = $isStructuredGrid ? $question['type'] : (($question['type'] ?? '') === 'checkbox' ? 'checkbox_grid' : 'multiple_grid');
            $columns = $isStructuredGrid
                ? array_column($config['grid_columns'] ?? [], 'label')
                : array_values(array_map('strval', $question['options'] ?? []));

            $previous = $openGroupIndex !== null ? $grouped[$openGroupIndex] : null;
            if ($previous !== null && $previous['label'] === $baseLabel && $previous['type'] === $gridType) {
                $grouped[$openGroupIndex]['config']['grid_rows'][] = ['label' => $rowLabel];
                $existingColumns = array_column($grouped[$openGroupIndex]['config']['grid_columns'], 'label');
                foreach ($columns as $column) {
                    if (! in_array($column, $existingColumns, true)) {
                        $grouped[$openGroupIndex]['config']['grid_columns'][] = ['label' => $column];
                    }
                }
                $grouped[$openGroupIndex]['is_required'] = $grouped[$openGroupIndex]['is_required'] || (bool) ($question['is_required'] ?? false);

                continue;
            }

            unset($config['grid_rows'], $config['grid_columns']);
            $grouped[] = array_merge($question, [
                'label' => $baseLabel,
                'type' => $gridType,
                'options' => [],
                'config' => $config + [
                    'grid_rows' => [['label' => $rowLabel]],
                    'grid_columns' => array_map(static fn (string $column): array => ['label' => $column], $columns),
                ],
            ]);
            $openGroupIndex = array_key_last($grouped);
        }

        return $grouped;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function splitGridHeader(string $header): ?array
    {
        if (preg_match('/^(.+?)\s*\[([^\[\]]+)\]\s*$/u', trim($header), $matches) !== 1) {
            return null;
        }

        return [trim($matches[1]), trim($matches[2])];
    }

    /**
     * Placeholder bawaan untuk jawaban singkat, paragraf, dan angka bila file tidak menentukannya.
     *
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    private static function withSuggestedPlaceholder(array $question): array
    {
        $type = (string) ($question['type'] ?? 'text');
        $config = is_array($question['config'] ?? null) ? $question['config'] : [];
        if (! in_array($type, ['text', 'textarea', 'number'], true) || filled($config['placeholder'] ?? null)) {
            return $question;
        }

        $config['placeholder'] = self::suggestedPlaceholder((string) ($question['label'] ?? ''), $type);
        $question['config'] = $config;

        return $question;
    }

    public static function suggestedPlaceholder(string $label, string $type): string
    {
        $normalized = Str::lower(trim(strip_tags($label)));

        return match (true) {
            str_contains($normalized, 'nik') || str_contains($normalized, 'nip') => 'Contoh: 3201xxxxxxxxxxxx (NIK 16 digit) atau NIP 18 digit',
            str_contains($normalized, 'usia') || str_contains($normalized, 'umur') => 'Contoh: 35',
            str_contains($normalized, 'nama lengkap') || $normalized === 'nama' => 'Tulis nama lengkap tanpa gelar',
            str_contains($normalized, 'pengawas') => 'Tulis nama pengawas ujian',
            str_contains($normalized, 'fasilitator') || str_contains($normalized, 'pengajar') => 'Tulis nama pengajar/fasilitator pelatihan',
            str_contains($normalized, 'pelaksana uji kompetensi') || $normalized === 'pelaksana' => 'Tulis nama lembaga pelaksana uji kompetensi',
            str_contains($normalized, 'lokasi') || str_contains($normalized, 'tempat') => 'Contoh: nama gedung/ruang ujian dan kota',
            str_contains($normalized, 'instansi') => 'Tulis nama instansi asal Anda',
            str_contains($normalized, 'masukan') || str_contains($normalized, 'saran') => 'Tuliskan masukan atau saran Anda untuk perbaikan layanan…',
            str_contains($normalized, 'email') || str_contains($normalized, 'surel') => 'Contoh: nama@instansi.go.id',
            $type === 'number' => 'Masukkan angka…',
            $type === 'textarea' => 'Tulis jawaban Anda di sini…',
            default => 'Ketik jawaban singkat Anda…',
        };
    }

    private static function structureKey(string $label): string
    {
        return Str::lower(trim((string) preg_replace('/\s+/u', ' ', $label)));
    }

    private static function isTruthy(string $value): bool
    {
        return in_array(Str::lower(trim($value)), ['ya', 'iya', 'yes', 'y', 'true', '1', 'wajib'], true);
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
            'questionnaire_level_id' => $data['questionnaire_level_id'] ?? null,
            'tuk_types' => $data['tuk_types'] ?? null,
            'audience' => $audience,
            'allow_guest' => true,
            'is_active' => true,
        ]);
        $form->save();

        $hasClusterColumn = collect($questions)->contains(static fn ($question): bool => is_array($question) && filled($question['cluster'] ?? null));
        $clusterScheme = filled($data['survey_cluster_scheme_id'] ?? null)
            ? SurveyClusterScheme::query()->with('clusters')->find((int) $data['survey_cluster_scheme_id'])
            : ($hasClusterColumn ? self::schemeMatchingClusterColumn($questions, $form) : null);
        if ($clusterScheme) {
            $form->forceFill(['survey_cluster_scheme_id' => $clusterScheme->id])->saveQuietly();
            $clusterScheme->loadMissing('clusters');
        }

        $normalizedQuestions = array_values(array_map(static function (array $question) use ($clusterScheme): array {
            return self::withImportedCluster($question, $clusterScheme) + [
                'label' => self::toString($question['label'] ?? null),
                'type' => self::toString($question['type'] ?? null, 'text'),
                'help_text' => self::toNullableString($question['help_text'] ?? null),
                'is_required' => (bool) ($question['is_required'] ?? false),
                'config' => is_array($question['config'] ?? null) ? $question['config'] : [],
                'options' => array_values(array_filter(array_map(static fn ($label): array => ['label' => self::toString(is_array($label) && array_key_exists('label', $label) ? $label['label'] : $label)], is_array($question['options'] ?? null) ? $question['options'] : []), static fn (array $option): bool => $option['label'] !== '')),
                'section' => self::toNullableString($question['section'] ?? null),
                'section_description' => self::toNullableString($question['section_description'] ?? null),
            ];
        }, $questions));

        $defaultSectionTitle = self::toString($data['section_title'] ?? null, 'Pertanyaan hasil import');
        $defaultSectionDescription = 'Diimpor dari file '.self::toString($data['filename'] ?? null, 'Excel/CSV').'.';
        $hasExplicitSections = collect($normalizedQuestions)->contains(static fn (array $question): bool => $question['section'] !== null);

        $sections = $hasExplicitSections
            ? self::sectionsFromExplicitTitles($normalizedQuestions, $defaultSectionTitle, $defaultSectionDescription)
            : self::groupQuestionsIntoSections(
                array_map(static fn (array $question): array => array_diff_key($question, ['section' => true, 'section_description' => true]), $normalizedQuestions),
                $audience,
                $defaultSectionTitle,
                $defaultSectionDescription,
            );

        SurveyFormBuilder::saveSections($form, $sections, recordActivity: true);

        return $form;
    }

    /**
     * Skema untuk kolom "Kluster" bila skema tidak dipilih: skema jenis responden ini yang paling banyak
     * mengenali isian kluster (kode atau nama), mis. template Non Level 1 tidak jatuh ke skema Level 1.
     * Bila sama banyak, dipakai skema bawaan template.
     *
     * @param  array<int, mixed>  $questions
     */
    private static function schemeMatchingClusterColumn(array $questions, SurveyForm $form): ?SurveyClusterScheme
    {
        $defaultScheme = app(SurveyClusterAssigner::class)->defaultSchemeFor($form);
        $clusterTexts = collect($questions)
            ->map(static fn ($question): string => is_array($question) ? Str::lower(trim((string) ($question['cluster'] ?? ''))) : '')
            ->filter(static fn (string $text): bool => $text !== '' && $text !== '-')
            ->unique();
        if ($clusterTexts->isEmpty()) {
            return $defaultScheme;
        }

        $scores = SurveyClusterScheme::query()->active()->forAudience((string) $form->audience)->with('clusters')->orderBy('id')->get()
            ->mapWithKeys(static fn (SurveyClusterScheme $scheme): array => [$scheme->id => [
                'scheme' => $scheme,
                'score' => $clusterTexts->filter(static fn (string $text): bool => $scheme->clusters->contains(
                    static fn (SurveyCluster $cluster): bool => Str::lower($cluster->code) === $text || Str::lower($cluster->name) === $text,
                ))->count(),
            ]]);
        $bestScore = (int) $scores->max('score');
        if ($bestScore === 0 || ($defaultScheme && ($scores[$defaultScheme->id]['score'] ?? 0) === $bestScore)) {
            return $defaultScheme;
        }

        return $scores->first(static fn (array $entry): bool => $entry['score'] === $bestScore)['scheme'];
    }

    /**
     * Kluster dari kolom "Kluster" (nama atau kode kluster). "-" berarti tanpa kluster; nama yang
     * tidak dikenal atau kosong membiarkan sistem memberi saran otomatis.
     *
     * @param  array<string, mixed>  $question
     * @return array{cluster_id?: int|null}
     */
    private static function withImportedCluster(array $question, ?SurveyClusterScheme $clusterScheme): array
    {
        $clusterText = trim((string) ($question['cluster'] ?? ''));
        if ($clusterText === '' || ! $clusterScheme) {
            return [];
        }
        if ($clusterText === '-') {
            return ['cluster_id' => null];
        }

        $needle = Str::lower($clusterText);
        $cluster = $clusterScheme->clusters->first(fn (SurveyCluster $cluster): bool => Str::lower($cluster->code) === $needle || Str::lower($cluster->name) === $needle);

        return $cluster ? ['cluster_id' => (int) $cluster->id] : [];
    }

    /**
     * Susun bagian sesuai urutan nama bagian yang ditulis pada file (sheet Struktur Form).
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<int, array{title: string, description: string, questions: array<int, array<string, mixed>>}>
     */
    private static function sectionsFromExplicitTitles(array $questions, string $defaultTitle, string $defaultDescription): array
    {
        $sections = [];
        foreach ($questions as $question) {
            $title = $question['section'] ?? $defaultTitle;
            $description = $question['section_description'] ?? ($question['section'] === null ? $defaultDescription : '');
            unset($question['section'], $question['section_description']);

            $lastIndex = array_key_last($sections);
            if ($lastIndex !== null && $sections[$lastIndex]['title'] === $title) {
                $sections[$lastIndex]['questions'][] = $question;

                continue;
            }

            $sections[] = ['title' => $title, 'description' => $description, 'questions' => [$question]];
        }

        return $sections;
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

        if ($type === 'text') {
            $longestAnswer = $displayValues === [] ? 0 : max(array_map('mb_strlen', $displayValues));
            if (str_contains($headerLower, 'diisi dengan angka') || (($effectiveValues === []) && (str_starts_with($headerLower, 'usia') || str_starts_with($headerLower, 'umur')))) {
                $type = 'number';
            } elseif (str_contains($headerLower, 'masukan') || str_contains($headerLower, 'saran') || str_contains($headerLower, 'uraian') || $longestAnswer > 120) {
                $type = 'textarea';
            }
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

    /**
     * Cari berkas XML sheet berdasarkan nama tab (misalnya "Struktur Form").
     */
    private static function xlsxSheetEntry(string $path, string $sheetName): ?string
    {
        $workbookXml = self::readZipEntry($path, 'xl/workbook.xml');
        $relsXml = self::readZipEntry($path, 'xl/_rels/workbook.xml.rels');
        if ($workbookXml === null || $relsXml === null) {
            return null;
        }

        preg_match_all('/<sheet\b[^>]*\bname="([^"]*)"[^>]*\br:id="([^"]+)"/', $workbookXml, $sheets, PREG_SET_ORDER);
        $relationId = null;
        foreach ($sheets as $sheet) {
            $name = html_entity_decode($sheet[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
            if (Str::lower(trim($name)) === Str::lower($sheetName)) {
                $relationId = $sheet[2];

                break;
            }
        }
        if ($relationId === null) {
            return null;
        }

        preg_match_all('/<Relationship\b([^>]*)\/?>/', $relsXml, $relations);
        foreach ($relations[1] as $attributes) {
            if (preg_match('/\bId="'.preg_quote($relationId, '/').'"/', $attributes) === 1 && preg_match('/\bTarget="([^"]+)"/', $attributes, $target) === 1) {
                $targetPath = ltrim($target[1], '/');

                return str_starts_with($targetPath, 'xl/') ? $targetPath : 'xl/'.$targetPath;
            }
        }

        return null;
    }

    private static function readXlsx(string $path, string $sheetEntry = 'xl/worksheets/sheet1.xml'): array
    {
        $sheetXml = self::readZipEntry($path, $sheetEntry);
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
