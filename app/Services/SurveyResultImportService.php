<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Jobs\ImportSurveyResultsJob;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyImportBatch;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Support\ChoiceNote;
use App\Support\OtherChoiceAnswer;
use App\Support\RespondentType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SurveyResultImportService
{
    /**
     * Jenis responden selain Peserta yang dapat dikenali dari judul kolom file hasil.
     *
     * @var list<string>
     */
    public const NON_PESERTA_AUDIENCES = ['pengawas', 'pelaksana', 'asesor', 'tim_layanan'];

    public static function inspect(string $path, string $disk = 'local'): array
    {
        $data = SurveyFormImportService::readData($path, $disk);
        $absolutePath = Storage::disk($disk)->path($path);
        $structure = Str::lower(pathinfo($absolutePath, PATHINFO_EXTENSION)) === 'xlsx'
            ? SurveyFormImportService::readStructure($absolutePath)
            : [];
        $questions = [];
        $scoreColumns = [];
        $metadataColumns = [];
        $textColumns = [];
        $emptyColumns = [];
        $valueProfiles = [];

        foreach ($data['headers'] as $index => $header) {
            $values = array_values(array_filter(array_map(fn ($row) => trim((string) ($row[$index] ?? '')), $data['rows']), fn ($v) => $v !== ''));
            $inferred = SurveyFormImportService::applyStructureToColumn(
                $header,
                SurveyFormImportService::inferForResult($header, $values),
                $structure,
            );
            $questions[] = $inferred;
            $valueCounts = [];
            foreach ($values as $value) {
                $key = 'value:'.$value;
                if (! isset($valueCounts[$key])) {
                    $valueCounts[$key] = ['value' => $value, 'count' => 0];
                }
                $valueCounts[$key]['count']++;
            }
            $distinctValues = array_values($valueCounts);
            $valueProfiles[] = [
                'source' => $header,
                'values' => array_slice($distinctValues, 0, 50),
                'distinct_count' => count($distinctValues),
                'omitted_distinct_count' => max(0, count($distinctValues) - 50),
                'omitted_answer_count' => array_sum(array_column(array_slice($distinctValues, 50), 'count')),
                'all_values' => $distinctValues,
            ];

            $metadataTarget = self::metadataTargetForHeader($header);
            if ($metadataTarget !== null || self::isTimestampHeader(self::normalize($header)) || self::isNameHeader(self::normalize($header)) || self::isEmailHeader(self::normalize($header))) {
                $metadataColumns[] = ['label' => $header, 'filled' => count($values), 'target' => $metadataTarget ?? (self::isTimestampHeader(self::normalize($header)) ? 'timestamp' : (self::isEmailHeader(self::normalize($header)) ? 'respondent_email' : 'respondent_name'))];

                continue;
            }

            if ($values === []) {
                $emptyColumns[] = $header;
            } elseif (in_array($inferred['type'] ?? 'text', ['linear_scale', 'rating', 'number'], true)) {
                $numbers = array_values(array_filter(array_map(static fn ($value): ?float => is_numeric(str_replace(',', '.', $value)) ? (float) str_replace(',', '.', $value) : null, $values), static fn ($value): bool => $value !== null));
                if ($numbers !== []) {
                    $scoreColumns[] = [
                        'label' => $header,
                        'type' => $inferred['type'],
                        'count' => count($numbers),
                        'average' => round(array_sum($numbers) / count($numbers), 2),
                        'min' => min($numbers),
                        'max' => max($numbers),
                    ];
                } else {
                    $textColumns[] = $header;
                }
            } else {
                $textColumns[] = $header;
            }
        }

        $normalizedHeaders = array_map(fn (string $header): string => self::normalize($header), $data['headers']);
        $audienceHint = self::detectAudienceFromHeaders($normalizedHeaders, basename($path));

        $deliveryModeHint = null;
        $hasOnlineHeader = in_array('data pelaksanaan ujian', $normalizedHeaders, true)
            || count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'breakoutroom') || str_contains($header, 'tersebar sewaktu') || str_contains($header, 'secara online') || str_contains($header, 'aplikasi zoom'))) > 0;
        if ($hasOnlineHeader) {
            $deliveryModeHint = 'online';
        } elseif (in_array('pelaksana uji kompetensi', $normalizedHeaders, true)) {
            $deliveryModeHint = 'ujian_daerah';
        }

        $executionTypes = [];
        $organizers = [];
        $institutions = [];
        $proctors = [];
        $locations = [];
        $parsedDates = [];
        $headerTargets = [];

        foreach ($data['headers'] as $index => $header) {
            $metaTarget = self::metadataTargetForHeader($header, $audienceHint);
            $headerTargets[$index] = $metaTarget;
            $colValues = array_values(array_filter(array_map(fn ($row) => trim((string) ($row[$index] ?? '')), $data['rows']), fn ($v) => $v !== '' && ! in_array($v, ['-', '—', '–'], true)));

            if ($metaTarget === 'metadata:execution_type') {
                $executionTypes = array_values(array_unique(array_map(fn (string $v): string => self::normalizeOrganizerName($v), $colValues)));
            } elseif ($metaTarget === 'metadata:pelaksana') {
                $organizers = array_values(array_unique(array_map(fn (string $v): string => self::normalizeOrganizerName($v), $colValues)));
            } elseif ($metaTarget === 'metadata:institution') {
                $institutions = array_values(array_unique(array_map(fn (string $v): string => self::normalizeOrganizerName($v), $colValues)));
            } elseif ($metaTarget === 'metadata:main_proctor') {
                $proctors = array_values(array_unique(array_filter(array_map(fn (string $v): string => self::normalizeProctorName($v), $colValues))));
            } elseif ($metaTarget === 'metadata:location') {
                $locations = array_values(array_unique(array_filter(array_map(fn (string $v): string => trim((string) preg_replace('/\s+/u', ' ', $v)), $colValues))));
                if ($deliveryModeHint === null) {
                    foreach (array_slice($colValues, 0, 20) as $locVal) {
                        if (str_contains(Str::lower($locVal), 'daring') || str_contains(Str::lower($locVal), 'online')) {
                            $deliveryModeHint = 'online';
                            break;
                        }
                    }
                }
            } elseif ($metaTarget === 'metadata:assessment_date') {
                foreach (array_slice($colValues, 0, 200) as $rawDateVal) {
                    $dt = self::parseDate($rawDateVal);
                    if ($dt) {
                        $parsedDates[] = $dt->toDateString();
                    }
                }
            }
        }

        $primaryGroupValues = $executionTypes !== [] ? $executionTypes : $organizers;

        // Bangun ringkasan keterkaitan ujian (Pelaksana + Tanggal + Pengawas + Lokasi) dari baris file
        $examEventsMap = [];
        foreach (array_slice($data['rows'], 0, 500) as $row) {
            $rowExec = '';
            $rowDate = '';
            $rowProctor = '';
            $rowLoc = '';
            foreach ($headerTargets as $colIdx => $mTarget) {
                $cellVal = trim((string) ($row[$colIdx] ?? ''));
                if ($cellVal === '' || in_array($cellVal, ['-', '—', '–', '.'], true)) {
                    continue;
                }
                if ($mTarget === 'metadata:pelaksana' || $mTarget === 'metadata:execution_type') {
                    $rowExec = self::normalizeOrganizerName($cellVal);
                } elseif ($mTarget === 'metadata:assessment_date') {
                    $rowDate = self::parseDate($cellVal)?->format('Y-m-d') ?? '';
                } elseif ($mTarget === 'metadata:main_proctor') {
                    $rowProctor = self::normalizeProctorName($cellVal);
                } elseif ($mTarget === 'metadata:location') {
                    $rowLoc = trim((string) preg_replace('/\s+/u', ' ', $cellVal));
                }
            }
            if ($rowExec === '') {
                continue;
            }
            $evtKey = Str::lower($rowExec).'|'.($rowDate ?: 'no-date');
            if (! isset($examEventsMap[$evtKey])) {
                $examEventsMap[$evtKey] = [
                    'organizer' => $rowExec,
                    'date' => $rowDate ?: null,
                    'proctors' => [],
                    'locations' => [],
                    'row_count' => 0,
                ];
            }
            $examEventsMap[$evtKey]['row_count']++;
            if ($rowProctor !== '') {
                $examEventsMap[$evtKey]['proctors'][$rowProctor] = true;
            }
            if ($rowLoc !== '') {
                $examEventsMap[$evtKey]['locations'][$rowLoc] = true;
            }
        }

        $examEventsPreview = [];
        foreach (array_slice(array_values($examEventsMap), 0, 20) as $evt) {
            $examEventsPreview[] = [
                'organizer' => $evt['organizer'],
                'date' => $evt['date'],
                'proctors' => array_keys($evt['proctors']),
                'locations' => array_keys($evt['locations']),
                'row_count' => $evt['row_count'],
            ];
        }

        sort($parsedDates);
        $minDate = $parsedDates !== [] ? $parsedDates[0] : null;
        $maxDate = $parsedDates !== [] ? $parsedDates[count($parsedDates) - 1] : null;

        $suggestedProgramName = count($primaryGroupValues) === 1
            ? $primaryGroupValues[0]
            : match ($audienceHint) {
                'peserta' => $deliveryModeHint === 'online' ? 'Data Pelaksanaan Ujian Online' : 'Pelaksana Uji Kompetensi Daerah',
                'pengawas' => 'Pelaksana Uji Kompetensi Daerah',
                'pelaksana' => 'Pelaksana Uji Kompetensi Daerah',
                default => 'Data Pelaksana Ujian',
            };

        return [
            'headers' => $data['headers'],
            'total_rows' => $data['total_rows'],
            'questions' => $questions,
            'value_profiles' => $valueProfiles,
            'sample_rows' => array_slice($data['rows'], 0, 12),
            'analysis' => [
                'audience_hint' => $audienceHint,
                'delivery_mode_hint' => $deliveryModeHint,
                'execution_types' => $primaryGroupValues,
                'organizers' => $organizers,
                'proctors' => $proctors,
                'locations' => $locations,
                'exam_events_count' => count($examEventsMap),
                'exam_events_preview' => $examEventsPreview,
                'institutions_count' => count($institutions),
                'date_range' => [
                    'min' => $minDate,
                    'max' => $maxDate,
                ],
                'suggested_program_name' => $suggestedProgramName,
                'column_count' => count($data['headers']),
                'row_count' => count($data['rows']),
                'metadata_count' => count($metadataColumns),
                'score_count' => count($scoreColumns),
                'text_count' => count($textColumns),
                'empty_count' => count($emptyColumns),
                'metadata_columns' => $metadataColumns,
                'score_columns' => $scoreColumns,
                'text_columns' => $textColumns,
                'empty_columns' => $emptyColumns,
            ],
        ];
    }

    public static function detectAudienceFromHeaders(array $headers, ?string $contextHint = null): ?string
    {
        $normalizedHeaders = array_map(fn (string $header): string => self::normalize($header), $headers);

        $nonLevelOneAudience = self::detectNonLevelOneAudience($normalizedHeaders, $contextHint);
        if ($nonLevelOneAudience !== null) {
            return $nonLevelOneAudience;
        }

        if ($contextHint !== null) {
            $lowerCtx = Str::lower($contextHint);
            if (str_contains($lowerCtx, 'penyelenggara') || str_contains($lowerCtx, 'pelaksana')) {
                return 'pelaksana';
            }
            if (str_contains($lowerCtx, 'pengawas')) {
                return 'pengawas';
            }
        }

        // 1. Peserta memiliki kolom demografi peserta yang eksklusif
        $hasPesertaDemographic = in_array('asal instansi', $normalizedHeaders, true)
            || in_array('nik nip', $normalizedHeaders, true)
            || in_array('nik', $normalizedHeaders, true)
            || in_array('nip', $normalizedHeaders, true)
            || in_array('pekerjaan', $normalizedHeaders, true)
            || in_array('pendidikan terakhir', $normalizedHeaders, true)
            || in_array('data pelaksanaan ujian', $normalizedHeaders, true)
            || in_array('nama pengawas utama di breakoutroom', $normalizedHeaders, true)
            || in_array('nama lengkap', $normalizedHeaders, true)
            || in_array('nama lengkap tanpa gelar', $normalizedHeaders, true);

        if ($hasPesertaDemographic) {
            return 'peserta';
        }

        // 2. Penyelenggara (Pelaksana) memiliki kolom Fasilitator atau evaluasi staf LKPP / pengajuan
        $hasPelaksanaSignature = in_array('pengajar fasilitator pelatihan', $normalizedHeaders, true)
            || in_array('pengajar fasilitator', $normalizedHeaders, true)
            || count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'staf lkpp') || str_contains($header, 'direktorat sertifikasi profesi') || str_contains($header, 'pengawas ujian melakukan koordinasi dengan panitia') || str_contains($header, 'prosedur pengajuan uji kompetensi'))) > 0;

        if ($hasPelaksanaSignature) {
            return 'pelaksana';
        }

        // 3. Pengawas Ujian memiliki kolom Pengawas Ujian (tanpa demografi peserta & tanpa fasilitator) atau indikator ruang/kecurangan
        if (
            in_array('pengawas ujian', $normalizedHeaders, true)
            || count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'indikasi kecurangan') || str_contains($header, 'layout ruang ujian') || str_contains($header, 'user tambahan waktu digunakan'))) > 0
        ) {
            return 'pengawas';
        }

        if (count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'pelaksana uji kompetensi'))) >= 2) {
            return 'pelaksana';
        }

        return null;
    }

    /**
     * Ekspor Google Form Non Level 1 selalu memuat kolom "Skema Uji Kompetensi" dan "Periode/Batch Pelaksanaan Ujian".
     *
     * @param  list<string>  $headers
     */
    public static function isNonLevelOneHeaders(array $headers): bool
    {
        $normalizedHeaders = array_map(fn (string $header): string => self::normalize($header), $headers);

        return in_array('skema uji kompetensi', $normalizedHeaders, true)
            && in_array('periode batch pelaksanaan ujian', $normalizedHeaders, true);
    }

    /**
     * Jenis responden kuesioner Non Level 1 dari kolom khas tiap formulir.
     *
     * @param  list<string>  $normalizedHeaders
     */
    private static function detectNonLevelOneAudience(array $normalizedHeaders, ?string $contextHint): ?string
    {
        if (! in_array('skema uji kompetensi', $normalizedHeaders, true) || ! in_array('periode batch pelaksanaan ujian', $normalizedHeaders, true)) {
            return null;
        }

        $hasHeader = static fn (string $needle): bool => in_array($needle, $normalizedHeaders, true);
        $hasHeaderStartingWith = static fn (string $prefix): bool => array_filter($normalizedHeaders, static fn (string $header): bool => str_starts_with($header, $prefix)) !== [];

        return match (true) {
            $hasHeader('nama puk') => RespondentType::PELAKSANA,
            $hasHeader('tanggal mulai asesmen') || $hasHeaderStartingWith('saya menghadiri pelaksanaan asesmen') => RespondentType::ASESOR,
            $hasHeader('tanggal uji tes tertulis') || $hasHeader('unit kerja') => RespondentType::PENGAWAS,
            $hasHeader('nip nrp') || $hasHeader('latar belakang pelatihan') => RespondentType::PESERTA,
            $hasHeaderStartingWith('apakah pada periode uji kompetensi ini terdapat lebih dari satu asesor') => RespondentType::TIM_LAYANAN,
            $contextHint !== null && str_contains(Str::lower($contextHint), 'tim layanan') => RespondentType::TIM_LAYANAN,
            default => null,
        };
    }

    public static function isNonQuestionHeader(string $header): bool
    {
        $normalized = self::normalize($header);

        return self::metadataTargetForHeader($header) !== null
            || self::isTimestampHeader($normalized)
            || self::isNameHeader($normalized)
            || self::isEmailHeader($normalized);
    }

    public static function suggestedChoiceIndex(string $value, array $options): ?int
    {
        $normalizedValue = self::normalize($value);
        foreach ($options as $index => $option) {
            if (self::normalize((string) $option) === $normalizedValue) {
                return $index;
            }
        }

        $polarity = match ($normalizedValue) {
            'ya', 'iya', 'yes' => 'affirmative',
            'tidak', 'no' => 'negative',
            default => null,
        };
        if ($polarity === null) {
            return null;
        }

        foreach ($options as $index => $option) {
            $normalizedOption = self::normalize((string) $option);
            $optionPolarity = match ($normalizedOption) {
                'ya', 'iya', 'yes' => 'affirmative',
                'tidak', 'no' => 'negative',
                default => null,
            };
            if ($optionPolarity === $polarity) {
                return $index;
            }
        }

        return null;
    }

    public static function isValidImportedAnswer(string $type, string $value, array $options = [], array $config = []): bool
    {
        $value = trim($value);
        if ($value === '') {
            return false;
        }

        $allowsOther = OtherChoiceAnswer::isEnabled($type, $config);

        if (ChoiceNote::isEnabled($type, $config) && ChoiceNote::split($value, $options) !== null) {
            return true;
        }

        if (in_array($type, ['radio', 'select', 'multiple_grid'], true)) {
            return $allowsOther || self::suggestedChoiceIndex($value, $options) !== null;
        }

        if (in_array($type, ['checkbox', 'checkbox_grid'], true)) {
            return self::canonicalChoiceValues($value, $options, $allowsOther) !== null;
        }

        if (in_array($type, ['number', 'linear_scale', 'rating'], true)) {
            $numericValue = str_replace(',', '.', $value);
            if (! is_numeric($numericValue)) {
                return false;
            }

            $number = (float) $numericValue;
            if (in_array($type, ['linear_scale', 'rating'], true) && floor($number) !== $number) {
                return false;
            }

            $minimum = match ($type) {
                'linear_scale' => (float) ($config['scale_min'] ?? 1),
                'rating' => 1.0,
                default => null,
            };
            $maximum = match ($type) {
                'linear_scale' => (float) ($config['scale_max'] ?? 5),
                'rating' => (float) ($config['rating_max'] ?? 5),
                default => null,
            };

            return ($minimum === null || $number >= $minimum)
                && ($maximum === null || $number <= $maximum);
        }

        if ($type === 'date') {
            return self::parseDate($value) !== null;
        }

        if ($type === 'time') {
            if (preg_match('/^(\d{1,2}):([0-5]\d)(?::([0-5]\d))?$/', $value, $matches) !== 1) {
                return false;
            }

            return (int) $matches[1] <= 23;
        }

        return true;
    }

    /**
     * @param  array<int, string>  $options
     * @param  array<string, mixed>  $config
     */
    public static function normalizeImportedAnswer(string $type, string $value, array $options = [], array $config = []): ?string
    {
        $allowsOther = OtherChoiceAnswer::isEnabled($type, $config);
        $noted = ChoiceNote::isEnabled($type, $config) ? ChoiceNote::split($value, $options) : null;

        if ($noted !== null) {
            return implode(', ', array_filter($noted, filled(...)));
        }

        if (in_array($type, ['radio', 'select', 'multiple_grid'], true)) {
            $optionIndex = self::suggestedChoiceIndex($value, $options);

            if ($optionIndex === null) {
                return $allowsOther && trim($value) !== '' ? trim($value) : null;
            }

            return (string) $options[$optionIndex];
        }

        if (in_array($type, ['checkbox', 'checkbox_grid'], true)) {
            $canonicalValues = self::canonicalChoiceValues($value, $options, $allowsOther);

            return $canonicalValues === null ? null : implode(', ', $canonicalValues);
        }

        return trim($value);
    }

    /**
     * Pisahkan jawaban kotak centang lalu seragamkan dengan teks pilihan. Bila opsi
     * "Lainnya" diizinkan, bagian yang tidak cocok dengan pilihan disimpan apa adanya.
     *
     * @param  array<int, string>  $options
     * @return array<int, string>|null
     */
    private static function canonicalChoiceValues(string $value, array $options, bool $allowsOther = false): ?array
    {
        $parts = self::splitChoiceValue($value, $options);
        if ($parts === []) {
            return null;
        }

        $canonicalValues = [];
        foreach ($parts as $part) {
            $optionIndex = self::suggestedChoiceIndex($part, $options);
            if ($optionIndex === null) {
                if (! $allowsOther) {
                    return null;
                }

                $canonicalValues[] = $part;

                continue;
            }

            $canonicalValues[] = (string) $options[$optionIndex];
        }

        return array_values(array_unique($canonicalValues));
    }

    public static function metadataTargetLabels(): array
    {
        return [
            'metadata:pelaksana' => 'Template Tabel · Pelaksana Uji Kompetensi (Onsite/Daerah)',
            'metadata:execution_type' => 'Template Tabel · Data Pelaksanaan Ujian (Online)',
            'metadata:assessment_date' => 'Template Tabel · Tanggal Pelaksanaan Ujian',
            'metadata:location' => 'Template Tabel · Lokasi Pelaksanaan / TUK',
            'metadata:identity_number' => 'Template Tabel · NIK / NIP Peserta',
            'metadata:institution' => 'Template Tabel · Asal Instansi',
            'metadata:age_group' => 'Template Tabel · Usia Responden',
            'metadata:occupation' => 'Template Tabel · Pekerjaan Responden',
            'metadata:education' => 'Template Tabel · Pendidikan Terakhir',
            'metadata:main_proctor' => 'Template Tabel · Nama Pengawas Ujian / BreakoutRoom',
            'metadata:facilitator' => 'Template Tabel · Pengajar / Fasilitator Pelatihan',
            'metadata:issue_proctor' => 'Tabel Kendala · Siapa yang Menangani Kendala (Pengawas)',
            'metadata:issue_notes' => 'Tabel Kendala · Detail / Catatan Kendala Ujian',
        ];
    }

    public static function metadataTargetForHeader(string $header, ?string $audience = null): ?string
    {
        $normalized = self::normalize($header);

        if (in_array($normalized, ['data pelaksanaan ujian', 'data pelaksanaan uji', 'jenis pelaksanaan ujian', 'skema pelaksanaan ujian', 'skema uji kompetensi'], true)) {
            return 'metadata:execution_type';
        }
        if (in_array($normalized, ['tanggal pelaksanaan uji', 'tanggal pelaksanaan ujian', 'tanggal pelaksanaan', 'tanggal ujian', 'tanggal mulai pelaksanaan ujian', 'tanggal mulai asesmen', 'tanggal uji tes tertulis'], true)) {
            return 'metadata:assessment_date';
        }
        if (in_array($normalized, ['nama puk'], true) || str_starts_with($normalized, 'nama pelaksana uji kompetensi')) {
            return 'metadata:pelaksana';
        }
        if ($normalized === 'nip nrp') {
            return 'metadata:identity_number';
        }
        if ($normalized === 'unit kerja') {
            return 'metadata:institution';
        }
        if (str_starts_with($normalized, 'nama pengawas ujian ')) {
            return 'metadata:main_proctor';
        }
        if (in_array($normalized, ['lokasi pelaksanaan uji', 'lokasi pelaksanaan ujian', 'lokasi pelaksanaan', 'lokasi ujian'], true)) {
            return 'metadata:location';
        }
        if (in_array($normalized, ['nik nip', 'nik', 'nip', 'nomor induk kependudukan'], true)) {
            return 'metadata:identity_number';
        }
        if (in_array($normalized, ['asal instansi', 'instansi', 'nama instansi', 'instansi asal'], true)) {
            return 'metadata:institution';
        }
        if (
            in_array($normalized, ['usia', 'usia diisi dengan angka saja', 'rentang usia', 'kelompok usia'], true)
            || str_starts_with($normalized, 'usia ')
        ) {
            return 'metadata:age_group';
        }
        if (in_array($normalized, ['pekerjaan', 'profesi', 'status pekerjaan'], true)) {
            return 'metadata:occupation';
        }
        if (in_array($normalized, ['pendidikan terakhir', 'pendidikan', 'jenjang pendidikan'], true)) {
            return 'metadata:education';
        }
        if (
            in_array($normalized, ['nama pengawas ujian', 'nama pengawas utama di breakoutroom', 'nama pengawas utama di breakout room', 'nama pengawas utama', 'pengawas utama breakoutroom'], true)
            || str_starts_with($normalized, 'nama pengawas utama')
            || ($normalized === 'pengawas ujian' && in_array($audience, ['pelaksana', 'peserta'], true))
        ) {
            return 'metadata:main_proctor';
        }
        if (
            in_array($normalized, ['nama pengawas penanganan kendala bila ada kendala', 'nama pengawas penanganan kendala'], true)
            || str_starts_with($normalized, 'nama pengawas penanganan kendala')
        ) {
            return 'metadata:issue_proctor';
        }
        if (
            in_array($normalized, ['catatan kendala yang dialami bila ada kendala', 'catatan kendala yang dialami', 'catatan kendala'], true)
            || str_starts_with($normalized, 'catatan kendala yang dialami')
            || str_starts_with($normalized, 'tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi')
        ) {
            return 'metadata:issue_notes';
        }
        if ($normalized === 'pelaksana uji kompetensi' || $normalized === 'pelaksana') {
            return 'metadata:pelaksana';
        }
        if ($normalized === 'pengajar fasilitator pelatihan' || $normalized === 'pengajar fasilitator' || $normalized === 'fasilitator pelatihan') {
            return 'metadata:facilitator';
        }

        return null;
    }

    public static function buildMapping(array $headers, ?SurveyFormVersion $version, ?string $audience = null): array
    {
        $resolvedAudience = $audience ?? $version?->form?->audience;
        $questions = $version?->sections()->with('questions')->get()->flatMap->questions->where('is_active', true)->values() ?? collect();
        $usedQuestionIds = [];

        return array_map(function (string $header) use ($questions, $resolvedAudience, &$usedQuestionIds): array {
            $normalized = self::normalize($header);
            $baseHeader = (string) preg_replace('/\s*\(\d+\)$/', '', $header);
            $normalizedBase = self::normalize($baseHeader);
            $target = 'ignore';
            // Pertanyaan penilaian/pilihan yang judulnya sama persis dengan kolom (mis. rating "Pengawas Ujian"
            // pada kuesioner Non Level 1) didahulukan dari kolom identitas berjudul sama pada Level 1.
            $scoredQuestion = $questions->first(fn (SurveyQuestion $q): bool => ! isset($usedQuestionIds[$q->id])
                && in_array($q->type, ['linear_scale', 'rating', 'checkbox'], true)
                && self::normalize($q->label) === $normalized);
            if (self::isTimestampHeader($normalized)) {
                $target = 'timestamp';
            } elseif ($scoredQuestion) {
                $usedQuestionIds[$scoredQuestion->id] = true;
                $target = 'question:'.$scoredQuestion->id;
            } elseif (self::metadataTargetForHeader($header, $resolvedAudience) !== null) {
                $target = self::metadataTargetForHeader($header, $resolvedAudience);
            } elseif (self::isNameHeader($normalized, $resolvedAudience)) {
                $target = 'respondent_name';
            } elseif (self::isEmailHeader($normalized)) {
                $target = 'respondent_email';
            } else {
                $best = $questions->first(fn (SurveyQuestion $q): bool => ! isset($usedQuestionIds[$q->id]) && self::normalize($q->label) === $normalized)
                    ?? $questions->first(fn (SurveyQuestion $q): bool => ! isset($usedQuestionIds[$q->id]) && self::normalize($q->label) === $normalizedBase)
                    ?? $questions->first(fn (SurveyQuestion $q): bool => self::normalize($q->label) === $normalized);
                if ($best) {
                    $usedQuestionIds[$best->id] = true;
                    $target = 'question:'.$best->id;
                }
            }

            return ['source' => $header, 'target' => $target];
        }, $headers);
    }

    /**
     * Deteksi apakah nama file merupakan nama acak bawaan upload (ULID / UUID / Hash).
     */
    public static function isRandomHashFilename(string $filename): bool
    {
        $base = pathinfo(basename($filename), PATHINFO_FILENAME);
        if ($base === '' || $base === 'hasil') {
            return true;
        }

        // ULID 26 karakter (misal: 01JKY89Z3Q7X9R2M4N6P8Q1234) atau hash heksadesimal/alfanumerik panjang tanpa spasi/kata bermakna
        if (preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $base) === 1) {
            return true;
        }
        if (preg_match('/^[a-f0-9]{24,64}$/i', $base) === 1) {
            return true;
        }
        if (preg_match('/^[a-zA-Z0-9]{28,}$/', $base) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Organisasikan file Excel/CSV hasil import ke dalam struktur folder khusus riwayat import:
     *   riwayat-import-excel/{YYYY-MM}/{YYYY-MM-DD}/{audience}/{YYYYMMDD}_{HHmmss}_{audience}_{slug}.{ext}
     *
     * @return array{
     *     path: string,
     *     original_filename: string,
     *     archived_filename: string,
     *     archive_directory: string
     * }
     */
    public static function organizeImportFileStorage(
        string $path,
        string $disk = 'local',
        string $audience = 'peserta',
        ?string $originalFilename = null,
        ?string $contextName = null,
    ): array {
        $audience = RespondentType::isValid($audience) ? $audience : 'peserta';
        $ext = strtolower(pathinfo($originalFilename ?: $path, PATHINFO_EXTENSION)) ?: 'xlsx';
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'xlsx';
        }

        $candidateOriginal = trim((string) ($originalFilename ?: basename($path)));
        $candidateBase = pathinfo($candidateOriginal, PATHINFO_FILENAME);

        $audienceLabel = RespondentType::label($audience);

        if ($candidateBase === '' || self::isRandomHashFilename($candidateOriginal)) {
            $contextClean = trim((string) $contextName);
            $readableBase = $contextClean !== '' && ! str_starts_with(Str::lower($contextClean), 'instrumen evaluasi')
                ? "Kuesioner {$audienceLabel} - {$contextClean}"
                : "Kuesioner {$audienceLabel} (".now()->format('d-m-Y H.i').')';
            $cleanOriginalFilename = $readableBase.'.'.$ext;
        } else {
            // Jika sudah diawali timestamp YYYYMMDD_HHmmss_audience_, ambil bagian nama aslinya agar tidak berulang
            $strippedBase = (string) preg_replace('/^\d{8}_\d{6}_(?:peserta|pengawas|pelaksana|asesor|tim_layanan)_/i', '', $candidateBase);
            $cleanOriginalFilename = ($strippedBase !== '' ? $strippedBase : $candidateBase).'.'.$ext;
        }

        $slugSource = (string) preg_replace('/^\d{8}_\d{6}_(?:peserta|pengawas|pelaksana|asesor|tim_layanan)_/i', '', pathinfo($cleanOriginalFilename, PATHINFO_FILENAME));
        $slug = Str::limit(Str::slug($slugSource) ?: ('kuesioner-'.$audience), 70, '');

        $dateFolder = now()->format('Y-m').'/'.now()->format('Y-m-d');
        $archiveDirectory = "riwayat-import-excel/{$dateFolder}/{$audience}";
        $archivedFilename = now()->format('Ymd_His')."_{$audience}_{$slug}.{$ext}";
        $targetPath = "{$archiveDirectory}/{$archivedFilename}";

        $normalizedCurrentPath = str_replace('\\', '/', $path);
        $alreadyOrganizedForAudience = str_starts_with($normalizedCurrentPath, 'riwayat-import-excel/')
            && str_contains($normalizedCurrentPath, "/{$audience}/")
            && ! self::isRandomHashFilename(basename($normalizedCurrentPath));

        if ($alreadyOrganizedForAudience) {
            return [
                'path' => $normalizedCurrentPath,
                'original_filename' => $cleanOriginalFilename,
                'archived_filename' => basename($normalizedCurrentPath),
                'archive_directory' => dirname($normalizedCurrentPath),
            ];
        }

        try {
            if (Storage::disk($disk)->exists($path)) {
                $isTempUploadDir = str_starts_with($normalizedCurrentPath, 'survey-result-imports/')
                    || str_starts_with($normalizedCurrentPath, 'riwayat-import-excel/');

                if ($isTempUploadDir) {
                    Storage::disk($disk)->move($path, $targetPath);
                } else {
                    Storage::disk($disk)->copy($path, $targetPath);
                }
                $path = $targetPath;
            }
        } catch (Throwable) {
            // Jika gagal memindahkan file karena lock OS, tetap gunakan path yang ada
        }

        return [
            'path' => str_replace('\\', '/', $path),
            'original_filename' => $cleanOriginalFilename,
            'archived_filename' => basename($path),
            'archive_directory' => str_replace('\\', '/', dirname($path)),
        ];
    }

    /**
     * Ringkasan informasi file & arsip untuk ditampilkan pada tabel maupun detail Riwayat Import.
     *
     * @return array{
     *     display_name: string,
     *     raw_filename: string,
     *     archived_filename: string,
     *     archive_directory: string,
     *     full_path: string,
     *     exists_on_disk: bool
     * }
     */
    public static function formatBatchFileSummary(SurveyImportBatch $batch): array
    {
        $options = is_array($batch->options) ? $batch->options : [];
        $rawFilename = trim((string) ($batch->original_filename ?? ''));
        $fullPath = str_replace('\\', '/', trim((string) ($batch->path ?? '')));
        $archivedFilename = trim((string) ($options['archived_filename'] ?? basename($fullPath)));
        $archiveDirectory = trim((string) ($options['archive_directory'] ?? dirname($fullPath)));
        if ($archiveDirectory === '.' || $archiveDirectory === '') {
            $archiveDirectory = 'riwayat-import-excel';
        }

        $audience = (string) ($options['audience'] ?? 'peserta');
        $audienceLabel = RespondentType::label($audience);
        $ext = strtolower(pathinfo($rawFilename ?: $fullPath, PATHINFO_EXTENSION)) ?: 'xlsx';
        $dateStr = $batch->created_at?->format('d M Y, H:i') ?? now()->format('d M Y');

        if (! empty($options['original_client_filename']) && ! self::isRandomHashFilename((string) $options['original_client_filename'])) {
            $displayName = (string) $options['original_client_filename'];
        } elseif ($rawFilename !== '' && ! self::isRandomHashFilename($rawFilename)) {
            $displayName = $rawFilename;
        } else {
            $displayName = "Data Import {$audienceLabel} · {$dateStr}.{$ext}";
        }

        $disk = (string) ($batch->disk ?: 'local');
        $existsOnDisk = $fullPath !== '' && Storage::disk($disk)->exists($fullPath);

        return [
            'display_name' => $displayName,
            'raw_filename' => $rawFilename,
            'archived_filename' => $archivedFilename !== '' ? $archivedFilename : $displayName,
            'archive_directory' => $archiveDirectory,
            'full_path' => $fullPath,
            'exists_on_disk' => $existsOnDisk,
        ];
    }

    public static function createFormFromResultImport(array $data, ?int $userId = null): SurveyForm
    {
        $questions = [];
        foreach (($data['questions'] ?? []) as $question) {
            if (! ($question['include'] ?? true)) {
                continue;
            }
            $questions[] = [
                'label' => (string) ($question['label'] ?? ''),
                'type' => (string) ($question['type'] ?? 'text'),
                'is_required' => false,
                'config' => $question['config'] ?? [],
                'options' => array_map(fn ($v) => ['label' => (string) $v], $question['options'] ?? []),
            ];
        }

        return SurveyFormImportService::createFormFromImport([
            'name' => $data['name'] ?? 'Form hasil import',
            'assessment_session_id' => $data['assessment_session_id'] ?? null,
            'description' => $data['description'] ?? 'Form dibuat otomatis saat import hasil lama.',
            'audience' => $data['audience'] ?? 'pengawas',
            'questionnaire_level_id' => $data['questionnaire_level_id'] ?? null,
            'tuk_types' => $data['tuk_types'] ?? null,
            'section_title' => $data['section_title'] ?? 'Pertanyaan',
            'questions' => $questions,
            'filename' => $data['filename'] ?? null,
        ], $userId);
    }

    public static function queueImport(array $data, int $userId): SurveyImportBatch
    {
        $files = $data['files'] ?? [];
        $disk = (string) ($data['disk'] ?? 'local');
        $form = $data['form'] ?? null;

        if (empty($files)) {
            throw new RuntimeException('File import tidak ditemukan.');
        }
        if (! $form instanceof SurveyForm) {
            throw new RuntimeException('Form tujuan tidak valid.');
        }

        $mainPath = $files['peserta'] ?? reset($files);
        $absolutePath = Storage::disk($disk)->path($mainPath);
        if (! is_file($absolutePath)) {
            throw new RuntimeException('File import utama tidak ditemukan pada penyimpanan. Unggah ulang file lalu coba lagi.');
        }

        $fingerprint = hash_file('sha256', $absolutePath);
        $sessionId = $data['assessment_session_id'] ?? $form->assessment_session_id;

        // Tolak klik ganda/worker aktif dan pengiriman ulang file identik yang sudah berhasil.
        $priorBatches = SurveyImportBatch::query()
            ->where('options->fingerprint', $fingerprint)
            ->latest('id')
            ->limit(100)
            ->get();

        foreach ($priorBatches as $priorBatch) {
            $options = $priorBatch->options ?? [];
            if (($options['fingerprint'] ?? null) !== $fingerprint) {
                continue;
            }
            if ((int) ($options['form_id'] ?? 0) !== (int) $form->id) {
                continue;
            }
            if ((string) ($options['assessment_session_id'] ?? '') !== (string) ($sessionId ?? '')) {
                continue;
            }
            if ((string) ($options['audience'] ?? '') !== (string) ($data['audience'] ?? $form->audience)) {
                continue;
            }

            if (in_array($priorBatch->status, ['queued', 'processing'], true)) {
                if ($priorBatch->updated_at && $priorBatch->updated_at->lt(now()->subMinutes(30))) {
                    $priorBatch->update([
                        'status' => 'failed',
                        'finished_at' => now(),
                        'error_summary' => 'Batch ditandai gagal otomatis karena tidak ada pembaruan progres selama lebih dari 30 menit. Periksa baris yang sudah berhasil sebelum mencoba ulang.',
                    ]);

                    continue;
                }
                throw new RuntimeException('File ini masih sedang diproses pada Batch Import #'.$priorBatch->id.'. Tunggu sampai statusnya selesai sebelum mencoba lagi.');
            }
            if ((int) $priorBatch->success_rows > 0 && $priorBatch->status !== 'rolled_back') {
                throw new RuntimeException('File identik sudah pernah menghasilkan '.number_format((int) $priorBatch->success_rows, 0, ',', '.').' baris berhasil pada Batch #'.$priorBatch->id.'. Import ulang diblokir untuk mencegah data ganda. Buka Riwayat Import untuk memeriksa hasil atau lakukan Undo Import terlebih dahulu.');
            }
        }

        $resolvedAudience = (string) ($data['audience'] ?? $form->audience ?? 'peserta');

        // Organize all files
        $organizedFiles = [];
        foreach ($files as $key => $path) {
            $organized = self::organizeImportFileStorage(
                $path,
                $disk,
                $resolvedAudience,
                isset($data['filename']) ? (string) $data['filename'] : null,
                $form->name,
            );
            $organizedFiles[$key] = $organized['path'];
        }
        $mainPath = $organizedFiles['peserta'] ?? reset($organizedFiles);

        $totalRows = (int) ($data['total_rows'] ?? 0);
        $batch = SurveyImportBatch::create(['uploaded_by' => $userId,
            'original_filename' => $data['filename'] ?? 'import_files',
            'disk' => $disk,
            'path' => $mainPath,
            'status' => 'queued',
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
            'options' => [
                'form_id' => $form->id,
                'form_name' => $form->name,
                'fingerprint' => $fingerprint,
                'files' => $organizedFiles,
                'assessment_session_id' => $sessionId,
                'session_mode' => $data['session_mode'] ?? 'existing',
                'session_prefix' => $data['session_prefix'] ?? null,
                'delivery_mode' => $data['delivery_mode'] ?? 'online',
                'exam_scheme' => $data['exam_scheme'] ?? null,
                'questionnaire_type_id' => $data['questionnaire_type_id'] ?? null,
                'questionnaire_level_id' => $data['questionnaire_level_id'] ?? null,
                'audience' => $resolvedAudience,
                'mapping' => $data['mapping'] ?? [],
                'cleaning_rules' => $data['cleaning_rules'] ?? [],
            ],
        ]);

        ImportSurveyResultsJob::dispatch(
            $batch->id,
            $form->id,
            $data['mapping'] ?? [],
            $sessionId,
            $data['audience'] ?? $form->audience,
            $data['cleaning_rules'] ?? [],
        );

        return $batch;
    }

    /**
     * Batalkan / Tarik Kembali (Undo) seluruh data hasil import pada satu SurveyImportBatch:
     * - Menghapus seluruh SurveySubmission (beserta jawaban & kendala via ON DELETE CASCADE) secara chunked bulk query.
     * - Menghapus AssessmentSession kosong yang dibuat otomatis dari import, atau menyinkronkan ulang sesi yang masih memiliki data.
     * - Mengubah status baris berhasil menjadi 'rolled_back' agar riwayat baris Excel tetap bisa diinspeksi.
     *
     * @return array{deleted_submissions: int, deleted_sessions: int, resynced_sessions: int}
     */
    public static function rollbackBatch(SurveyImportBatch $batch, ?int $actorId = null): array
    {
        return DB::transaction(function () use ($batch, $actorId): array {
            // Tandai status batch terlebih dahulu agar jika ada worker aktif, worker berhenti pada iterasi berikutnya
            $batch->update(['status' => 'rolled_back']);

            $rowSubmissionIds = $batch->rows()
                ->whereNotNull('survey_submission_id')
                ->pluck('survey_submission_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $metaSubmissionIds = SurveySubmission::query()
                ->where('metadata->import_batch_id', $batch->id)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $allSubmissionIds = array_values(array_unique(array_filter(array_merge($rowSubmissionIds, $metaSubmissionIds))));

            $affectedSessionIds = [];
            if ($allSubmissionIds !== []) {
                foreach (array_chunk($allSubmissionIds, 500) as $idChunk) {
                    $sessionIds = SurveySubmission::query()
                        ->whereIn('id', $idChunk)
                        ->whereNotNull('assessment_session_id')
                        ->distinct()
                        ->pluck('assessment_session_id')
                        ->all();
                    foreach ($sessionIds as $sid) {
                        $affectedSessionIds[(int) $sid] = true;
                    }
                }
            }

            $options = is_array($batch->options) ? $batch->options : [];
            if (! empty($options['assessment_session_id'])) {
                $affectedSessionIds[(int) $options['assessment_session_id']] = true;
            }

            // Bulk delete submissions (survey_answers, survey_answer_options, survey_submission_issues cascade otomatis)
            $deletedSubmissionsCount = 0;
            if ($allSubmissionIds !== []) {
                foreach (array_chunk($allSubmissionIds, 500) as $idChunk) {
                    $deletedSubmissionsCount += SurveySubmission::query()->whereIn('id', $idChunk)->delete();
                }
            }

            // Update status baris import secara bulk tanpa meload ke memori PHP
            $batch->rows()
                ->where('status', 'success')
                ->update([
                    'status' => 'rolled_back',
                    'survey_submission_id' => null,
                    'error_message' => 'Data ditarik kembali (Undo Import)',
                ]);

            $batch->rows()
                ->whereIn('status', ['pending', 'processing'])
                ->update([
                    'status' => 'rolled_back',
                    'error_message' => 'Proses import dibatalkan oleh pengguna',
                ]);

            // Bersihkan atau sinkronkan ulang AssessmentSession yang terdampak (termasuk Kalender Dashboard & Laporan)
            $deletedSessionsCount = 0;
            $resyncedSessionsCount = 0;

            foreach (array_keys($affectedSessionIds) as $sessionId) {
                $session = AssessmentSession::find((int) $sessionId);
                if (! $session) {
                    continue;
                }

                $remainingSubmissions = SurveySubmission::query()
                    ->where('assessment_session_id', $session->id)
                    ->count();

                if ($remainingSubmissions === 0) {
                    $sessionMeta = is_array($session->metadata) ? $session->metadata : [];
                    $isCreatedViaImport = ($sessionMeta['created_via'] ?? '') === 'survey_result_import';
                    $hasBoundForms = $session->forms()->exists();

                    if ($isCreatedViaImport && ! $hasBoundForms) {
                        $session->delete();
                        $deletedSessionsCount++;

                        continue;
                    }

                    // Jika sesi dibuat manual oleh admin, bersihkan counter import-nya
                    $sessionMeta['total_submissions'] = 0;
                    $sessionMeta['peserta_count'] = 0;
                    $sessionMeta['pengawas_count'] = 0;
                    $sessionMeta['pelaksana_count'] = 0;
                    $sessionMeta['issues_count'] = 0;
                    $sessionMeta['exam_relations'] = [];
                    $session->update(['metadata' => $sessionMeta]);
                    $resyncedSessionsCount++;
                } else {
                    self::syncAssessmentSessionFromSubmissions($session->id);
                    $resyncedSessionsCount++;
                }
            }

            $options['rolled_back_at'] = now()->toIso8601String();
            $options['rolled_back_by'] = $actorId;
            $options['rolled_back_submissions'] = $deletedSubmissionsCount;
            $options['rolled_back_sessions'] = $deletedSessionsCount;

            $batch->update([
                'status' => 'rolled_back',
                'success_rows' => 0,
                'finished_at' => now(),
                'error_summary' => "Undo Import selesai: {$deletedSubmissionsCount} data kuesioner ditarik kembali"
                    .($deletedSessionsCount > 0 ? " dan {$deletedSessionsCount} sesi ujian otomatis dihapus." : '.'),
                'options' => $options,
            ]);

            return [
                'deleted_submissions' => $deletedSubmissionsCount,
                'deleted_sessions' => $deletedSessionsCount,
                'resynced_sessions' => $resyncedSessionsCount,
            ];
        });
    }

    public static function advanceBatchIfStalled(SurveyImportBatch $batch, int $chunkSize = 60): SurveyImportBatch
    {
        if (! in_array($batch->status, ['queued', 'processing'], true)) {
            return $batch;
        }

        $isQueuedStalled = $batch->status === 'queued'
            && (! $batch->created_at || $batch->created_at->diffInSeconds(now()) >= 2);
        $isProcessingStalled = $batch->status === 'processing'
            && (! $batch->updated_at || $batch->updated_at->diffInSeconds(now()) >= 4);

        if (! $isQueuedStalled && ! $isProcessingStalled) {
            return $batch;
        }

        $options = is_array($batch->options) ? $batch->options : [];
        if (($options['source'] ?? null) === GoogleFormResponseImporter::SOURCE) {
            return $batch;
        }

        $formId = (int) ($options['form_id'] ?? 0);
        $form = $formId > 0 ? SurveyForm::find($formId) : null;
        if (! $form) {
            return $batch;
        }

        try {
            self::processBatch(
                $batch,
                $form,
                is_array($options['mapping'] ?? null) ? $options['mapping'] : [],
                $options['assessment_session_id'] ?? null,
                (string) ($options['audience'] ?? $form->audience ?? 'peserta'),
                is_array($options['cleaning_rules'] ?? null) ? $options['cleaning_rules'] : [],
                $chunkSize,
            );
        } catch (Throwable $e) {
            $batch->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_summary' => Str::limit('Import terhenti: '.$e->getMessage(), 2000),
            ]);
        }

        return $batch->fresh() ?? $batch;
    }

    public static function processBatch(
        SurveyImportBatch $batch,
        SurveyForm $form,
        array $mapping,
        mixed $assessmentSessionId,
        string $audience,
        array $cleaningRules = [],
        ?int $maxRowsToProcess = null,
    ): void {
        $disk = $batch->disk;
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) {
            throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');
        }

        $batchOptions = is_array($batch->options) ? $batch->options : [];
        $files = $batchOptions['files'] ?? [];
        $deliveryMode = (string) ($batchOptions['delivery_mode'] ?? 'online');

        // Gabung multi-file hanya bila file utama adalah daftar Peserta (basis merge) dan ada file pendamping
        if ($deliveryMode !== 'online' && $audience === 'peserta' && count($files) > 1) {
            self::processMultiFileBatch(
                $batch,
                $form,
                $mapping,
                $assessmentSessionId,
                $audience,
                $cleaningRules,
                $maxRowsToProcess,
                $files,
                $disk,
                $version,
                $batchOptions,
            );

            return;
        }

        // Single file import (original logic)
        $path = $batch->path;
        $source = SurveyFormImportService::readData($path, $disk);
        $totalRows = count($source['rows']);
        $batch->update(['total_rows' => $totalRows]);
        $mapping = collect($mapping)->keyBy('source');
        $questions = $version->sections()->with('questions.options')->get()->flatMap->questions
            ->where('is_active', true)->keyBy('id');

        $detectedAudience = self::detectAudienceFromHeaders($source['headers'], $form->name.' '.($batch->original_filename ?? ''));
        if ($detectedAudience && in_array($detectedAudience, self::NON_PESERTA_AUDIENCES, true) && $audience === 'peserta') {
            $audience = $detectedAudience;
        }
        if (in_array($audience, self::NON_PESERTA_AUDIENCES, true) && $form->audience !== $audience) {
            $form->update(['audience' => $audience]);
        }
        $sessionMode = (string) ($batchOptions['session_mode'] ?? 'existing');
        $touchedSessionIds = [];
        if ($assessmentSessionId) {
            $touchedSessionIds[(int) $assessmentSessionId] = true;
        }

        $batch->refresh();
        if ($batch->status === 'rolled_back') {
            return;
        }

        $batch->update(['status' => 'processing', 'started_at' => $batch->started_at ?? now()]);
        $success = (int) $batch->rows()->where('status', 'success')->count();
        $failed = (int) $batch->rows()->where('status', 'failed')->count();
        $processedInThisCall = 0;
        $completedAllRows = true;

        $existingRowsByNumber = $batch->rows()
            ->whereIn('status', ['success', 'failed', 'rolled_back'])
            ->pluck('status', 'row_number')
            ->all();

        foreach ($source['rows'] as $index => $row) {
            $rowNumber = $index + 2;
            if (isset($existingRowsByNumber[$rowNumber])) {
                unset($source['rows'][$index], $row);

                continue;
            }

            if ($processedInThisCall > 0 && ($processedInThisCall % 20) === 0) {
                $currentStatus = SurveyImportBatch::query()->whereKey($batch->id)->value('status');
                if ($currentStatus === 'rolled_back') {
                    return;
                }
            }

            if ($maxRowsToProcess !== null && $processedInThisCall >= $maxRowsToProcess) {
                $completedAllRows = false;
                break;
            }

            $row = self::applyCleaningAndOverridesToRow($source['headers'], $row, $rowNumber, $cleaningRules);

            $importRow = $batch->rows()->firstOrCreate(
                ['row_number' => $rowNumber],
                [
                    'status' => 'processing',
                    'source_data' => self::rowAsAssoc($source['headers'], $row),
                ],
            );

            $importRow->update([
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($source['headers'], $row),
                'error_message' => null,
            ]);

            try {
                $submission = DB::transaction(function () use ($source, $row, $mapping, $version, $assessmentSessionId, $audience, $batch, $questions, $cleaningRules, $sessionMode, $batchOptions, &$touchedSessionIds): SurveySubmission {
                    $timestamp = self::mappedValue($source['headers'], $row, $mapping, 'timestamp');
                    $name = self::normalizeRespondentName(self::mappedValue($source['headers'], $row, $mapping, 'respondent_name'));
                    $email = self::normalizeRespondentEmail(self::mappedValue($source['headers'], $row, $mapping, 'respondent_email'));
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

                    $legacyMetadata = [
                        'source' => 'legacy_import',
                        'import_batch_id' => $batch->id,
                        'import_filename' => $batch->original_filename,
                    ];
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'metadata:')) {
                            continue;
                        }
                        $metaKey = Str::after($target, 'metadata:');
                        $metaValue = self::valueForHeader($source['headers'], $row, (string) $sourceHeader);
                        if ($metaValue !== '' && ! in_array($metaValue, ['-', '—', '–'], true)) {
                            $legacyMetadata[$metaKey] = self::normalizeMetadataValue($metaKey, $metaValue);
                        }
                    }

                    if ($audience === 'pengawas') {
                        if ($name === '' && ! empty($legacyMetadata['main_proctor'])) {
                            $name = (string) $legacyMetadata['main_proctor'];
                        } elseif ($name !== '' && empty($legacyMetadata['main_proctor'])) {
                            $legacyMetadata['main_proctor'] = $name;
                        }
                    }
                    if ($audience === 'pelaksana') {
                        if ($name === '' && ! empty($legacyMetadata['pelaksana'])) {
                            $name = (string) $legacyMetadata['pelaksana'];
                        } elseif ($name !== '' && empty($legacyMetadata['pelaksana'])) {
                            $legacyMetadata['pelaksana'] = $name;
                        }
                    }

                    $resolvedSessionId = $assessmentSessionId;
                    $primaryGroupKey = $legacyMetadata['pelaksana'] ?? $legacyMetadata['execution_type'] ?? null;
                    if (in_array($sessionMode, ['split_by_execution', 'split_by_exam_event'], true) && ! empty($primaryGroupKey)) {
                        $rowOptions = $batchOptions;
                        if (! empty($legacyMetadata['pelaksana'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'ujian_daerah');
                        } elseif (! empty($legacyMetadata['execution_type'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'online');
                        }
                        if (! empty($legacyMetadata['location'])) {
                            $rowOptions['location'] = (string) $legacyMetadata['location'];
                        }
                        $resolvedSessionId = self::resolveOrCreateSessionForExamEvent(
                            (string) $primaryGroupKey,
                            $legacyMetadata,
                            $rowOptions,
                            (int) ($batch->uploaded_by ?: 0) ?: null,
                        );
                    }

                    if ($resolvedSessionId) {
                        $touchedSessionIds[(int) $resolvedSessionId] = true;
                    }

                    // Tolak duplikat sebelum membuat submission:
                    // 1) email yang sama pada tanggal yang sama dalam form/sesi yang sama;
                    // 2) timestamp yang sama persis untuk email yang sama.
                    self::assertNotDuplicate(
                        $version->id,
                        $resolvedSessionId,
                        $email,
                        $submittedAt,
                        $source['headers'],
                        $row,
                    );

                    $submission = self::persistNormalizedSubmission([
                        'survey_form_version_id' => $version->id,
                        'assessment_session_id' => $resolvedSessionId,
                        'respondent_type' => $audience,
                        'respondent_name' => $name !== '' ? $name : null,
                        'respondent_email' => $email !== '' ? $email : null,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt ?? now(),
                    ], $legacyMetadata);

                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) {
                            continue;
                        }
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) {
                            continue;
                        }
                        $value = self::valueForHeader($source['headers'], $row, (string) $sourceHeader);
                        $value = self::cleanImportedValue((string) $sourceHeader, $value, $cleaningRules);
                        if ($value === null) {
                            continue;
                        }
                        self::storeAnswer($submission, $question, $value);
                    }

                    return $submission;
                });

                $importRow->update(['status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
                $success++;
            } catch (Throwable $e) {
                $importRow->update(['status' => 'failed', 'error_message' => Str::limit($e->getMessage(), 2000)]);
                $failed++;
            }

            $processedInThisCall++;

            if (($processedInThisCall % 20) === 0 || ($index + 1) === $totalRows) {
                $batch->update([
                    'processed_rows' => min($totalRows, $success + $failed),
                    'success_rows' => $success,
                    'failed_rows' => $failed,
                ]);
            }
        }

        foreach (array_keys($touchedSessionIds) as $syncedSessionId) {
            self::syncAssessmentSessionFromSubmissions((int) $syncedSessionId, $batch->id);
        }

        if (! $completedAllRows) {
            $batch->update([
                'status' => 'processing',
                'processed_rows' => min($totalRows, $success + $failed),
                'success_rows' => $success,
                'failed_rows' => $failed,
            ]);

            return;
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => $totalRows,
            'success_rows' => $success,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
        ]);
    }

    /**
     * Process multi-file import for ujian_daerah mode.
     * Merges Peserta, Pengawas, and Penyelenggara files based on pelaksana + assessment_date.
     */
    public static function processMultiFileBatch(
        SurveyImportBatch $batch,
        SurveyForm $form,
        array $mapping,
        mixed $assessmentSessionId,
        string $audience,
        array $cleaningRules,
        ?int $maxRowsToProcess,
        array $files,
        string $disk,
        SurveyFormVersion $version,
        array $batchOptions,
    ): void {
        // Read all three files
        $pesertaPath = $files['peserta'] ?? null;
        $pengawasPath = $files['pengawas'] ?? null;
        $penyelenggaraPath = $files['penyelenggara'] ?? null;

        if (! $pesertaPath) {
            throw new RuntimeException('File Peserta tidak ditemukan untuk import multi-file.');
        }

        $pesertaData = SurveyFormImportService::readData($pesertaPath, $disk);
        $pengawasData = $pengawasPath ? SurveyFormImportService::readData($pengawasPath, $disk) : ['headers' => [], 'rows' => []];
        $penyelenggaraData = $penyelenggaraPath ? SurveyFormImportService::readData($penyelenggaraPath, $disk) : ['headers' => [], 'rows' => []];

        // Build lookup maps for Pengawas and Penyelenggara by pelaksana|assessment_date
        $pengawasMap = self::buildMergeLookupMap($pengawasData);
        $penyelenggaraMap = self::buildMergeLookupMap($penyelenggaraData);

        $totalRows = count($pesertaData['rows']);
        $batch->update(['total_rows' => $totalRows]);
        $mapping = collect($mapping)->keyBy('source');
        $questions = $version->sections()->with('questions.options')->get()->flatMap->questions
            ->where('is_active', true)->keyBy('id');

        $detectedAudience = self::detectAudienceFromHeaders($pesertaData['headers'], $form->name.' '.($batch->original_filename ?? ''));
        if ($detectedAudience && in_array($detectedAudience, self::NON_PESERTA_AUDIENCES, true) && $audience === 'peserta') {
            $audience = $detectedAudience;
        }
        if (in_array($audience, self::NON_PESERTA_AUDIENCES, true) && $form->audience !== $audience) {
            $form->update(['audience' => $audience]);
        }
        $sessionMode = (string) ($batchOptions['session_mode'] ?? 'existing');
        $touchedSessionIds = [];
        if ($assessmentSessionId) {
            $touchedSessionIds[(int) $assessmentSessionId] = true;
        }

        $batch->refresh();
        if ($batch->status === 'rolled_back') {
            return;
        }

        $batch->update(['status' => 'processing', 'started_at' => $batch->started_at ?? now()]);
        $success = (int) $batch->rows()->where('status', 'success')->count();
        $failed = (int) $batch->rows()->where('status', 'failed')->count();
        $processedInThisCall = 0;
        $completedAllRows = true;

        $existingRowsByNumber = $batch->rows()
            ->whereIn('status', ['success', 'failed', 'rolled_back'])
            ->pluck('status', 'row_number')
            ->all();

        foreach ($pesertaData['rows'] as $index => $row) {
            $rowNumber = $index + 2;
            if (isset($existingRowsByNumber[$rowNumber])) {
                unset($pesertaData['rows'][$index], $row);

                continue;
            }

            if ($processedInThisCall > 0 && ($processedInThisCall % 20) === 0) {
                $currentStatus = SurveyImportBatch::query()->whereKey($batch->id)->value('status');
                if ($currentStatus === 'rolled_back') {
                    return;
                }
            }

            if ($maxRowsToProcess !== null && $processedInThisCall >= $maxRowsToProcess) {
                $completedAllRows = false;
                break;
            }

            $row = self::applyCleaningAndOverridesToRow($pesertaData['headers'], $row, $rowNumber, $cleaningRules);

            // Extract pelaksana and assessment_date from this row to find matching pengawas/penyelenggara
            $legacyMetadata = [];
            foreach ($mapping as $sourceHeader => $map) {
                $target = (string) ($map['target'] ?? 'ignore');
                if (! Str::startsWith($target, 'metadata:')) {
                    continue;
                }
                $metaKey = Str::after($target, 'metadata:');
                $metaValue = self::valueForHeader($pesertaData['headers'], $row, (string) $sourceHeader);
                if ($metaValue !== '' && ! in_array($metaValue, ['-', '—', '–'], true)) {
                    $legacyMetadata[$metaKey] = self::normalizeMetadataValue($metaKey, $metaValue);
                }
            }

            $mergeKey = ($legacyMetadata['pelaksana'] ?? '').'|'.($legacyMetadata['assessment_date'] ?? '');
            $mergedPengawas = $pengawasMap[$mergeKey] ?? [];
            $mergedPenyelenggara = $penyelenggaraMap[$mergeKey] ?? [];

            $importRow = $batch->rows()->firstOrCreate(
                ['row_number' => $rowNumber],
                [
                    'status' => 'processing',
                    'source_data' => self::rowAsAssoc($pesertaData['headers'], $row),
                ],
            );

            $importRow->update([
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($pesertaData['headers'], $row),
                'error_message' => null,
            ]);

            try {
                $submission = DB::transaction(function () use (
                    $pesertaData, $row, $mapping, $version, $assessmentSessionId, $audience, $batch,
                    $questions, $cleaningRules, $sessionMode, $batchOptions, &$touchedSessionIds,
                    $mergedPengawas, $mergedPenyelenggara, $legacyMetadata
                ): SurveySubmission {
                    $timestamp = self::mappedValue($pesertaData['headers'], $row, $mapping, 'timestamp');
                    $name = self::normalizeRespondentName(self::mappedValue($pesertaData['headers'], $row, $mapping, 'respondent_name'));
                    $email = self::normalizeRespondentEmail(self::mappedValue($pesertaData['headers'], $row, $mapping, 'respondent_email'));
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

                    // Merge metadata from pengawas and penyelenggara
                    $mergedMetadata = $legacyMetadata;
                    foreach ($mergedPengawas as $key => $value) {
                        if (! isset($mergedMetadata[$key]) && $value !== '') {
                            $mergedMetadata[$key] = $value;
                        }
                    }
                    foreach ($mergedPenyelenggara as $key => $value) {
                        if (! isset($mergedMetadata[$key]) && $value !== '') {
                            $mergedMetadata[$key] = $value;
                        }
                    }

                    if ($audience === 'pengawas') {
                        if ($name === '' && ! empty($mergedMetadata['main_proctor'])) {
                            $name = (string) $mergedMetadata['main_proctor'];
                        } elseif ($name !== '' && empty($mergedMetadata['main_proctor'])) {
                            $mergedMetadata['main_proctor'] = $name;
                        }
                    }
                    if ($audience === 'pelaksana') {
                        if ($name === '' && ! empty($mergedMetadata['pelaksana'])) {
                            $name = (string) $mergedMetadata['pelaksana'];
                        } elseif ($name !== '' && empty($mergedMetadata['pelaksana'])) {
                            $mergedMetadata['pelaksana'] = $name;
                        }
                    }

                    $resolvedSessionId = $assessmentSessionId;
                    $primaryGroupKey = $mergedMetadata['pelaksana'] ?? $mergedMetadata['execution_type'] ?? null;
                    if (in_array($sessionMode, ['split_by_execution', 'split_by_exam_event'], true) && ! empty($primaryGroupKey)) {
                        $rowOptions = $batchOptions;
                        if (! empty($mergedMetadata['pelaksana'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'ujian_daerah');
                        } elseif (! empty($mergedMetadata['execution_type'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'online');
                        }
                        if (! empty($mergedMetadata['location'])) {
                            $rowOptions['location'] = (string) $mergedMetadata['location'];
                        }
                        $resolvedSessionId = self::resolveOrCreateSessionForExamEvent(
                            (string) $primaryGroupKey,
                            $mergedMetadata,
                            $rowOptions,
                            (int) ($batch->uploaded_by ?: 0) ?: null,
                        );
                    }

                    if ($resolvedSessionId) {
                        $touchedSessionIds[(int) $resolvedSessionId] = true;
                    }

                    // Tolak duplikat sebelum membuat submission:
                    // 1) email yang sama pada tanggal yang sama dalam form/sesi yang sama;
                    // 2) timestamp yang sama persis untuk email yang sama.
                    self::assertNotDuplicate(
                        $version->id,
                        $resolvedSessionId,
                        $email,
                        $submittedAt,
                        $pesertaData['headers'],
                        $row,
                    );

                    $submission = self::persistNormalizedSubmission([
                        'survey_form_version_id' => $version->id,
                        'assessment_session_id' => $resolvedSessionId,
                        'respondent_type' => $audience,
                        'respondent_name' => $name !== '' ? $name : null,
                        'respondent_email' => $email !== '' ? $email : null,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt ?? now(),
                    ], $mergedMetadata);

                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) {
                            continue;
                        }
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) {
                            continue;
                        }
                        $value = self::valueForHeader($pesertaData['headers'], $row, (string) $sourceHeader);
                        $value = self::cleanImportedValue((string) $sourceHeader, $value, $cleaningRules);
                        if ($value === null) {
                            continue;
                        }
                        self::storeAnswer($submission, $question, $value);
                    }

                    return $submission;
                });

                $importRow->update(['status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
                $success++;
            } catch (Throwable $e) {
                $importRow->update(['status' => 'failed', 'error_message' => Str::limit($e->getMessage(), 2000)]);
                $failed++;
            }

            $processedInThisCall++;

            if (($processedInThisCall % 20) === 0 || ($index + 1) === $totalRows) {
                $batch->update([
                    'processed_rows' => min($totalRows, $success + $failed),
                    'success_rows' => $success,
                    'failed_rows' => $failed,
                ]);
            }
        }

        foreach (array_keys($touchedSessionIds) as $syncedSessionId) {
            self::syncAssessmentSessionFromSubmissions((int) $syncedSessionId, $batch->id);
        }

        if (! $completedAllRows) {
            $batch->update([
                'status' => 'processing',
                'processed_rows' => min($totalRows, $success + $failed),
                'success_rows' => $success,
                'failed_rows' => $failed,
            ]);

            return;
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => $totalRows,
            'success_rows' => $success,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
        ]);
    }

    /**
     * Build a lookup map from file data keyed by pelaksana|assessment_date
     */
    private static function buildMergeLookupMap(array $data): array
    {
        $map = [];
        if (empty($data['headers']) || empty($data['rows'])) {
            return $map;
        }

        // Find pelaksana and assessment_date column indices
        $pelaksanaIdx = null;
        $assessmentDateIdx = null;
        foreach ($data['headers'] as $i => $header) {
            $target = self::metadataTargetForHeader($header);
            if ($target === 'metadata:pelaksana') {
                $pelaksanaIdx = $i;
            } elseif ($target === 'metadata:assessment_date') {
                $assessmentDateIdx = $i;
            }
        }

        if ($pelaksanaIdx === null || $assessmentDateIdx === null) {
            return $map;
        }

        foreach ($data['rows'] as $row) {
            $pelaksana = trim((string) ($row[$pelaksanaIdx] ?? ''));
            $rawDate = $row[$assessmentDateIdx] ?? '';
            $date = self::parseDate($rawDate) ? self::parseDate($rawDate)->format('Y-m-d') : 'RAW:'.trim((string) $rawDate);

            if ($pelaksana === '' && $date === '') {
                continue;
            }

            $key = $pelaksana.'|'.$date;
            if (! isset($map[$key])) {
                $map[$key] = [];
            }

            // Store all metadata from this row
            foreach ($data['headers'] as $i => $header) {
                $target = self::metadataTargetForHeader($header);
                if ($target && Str::startsWith($target, 'metadata:')) {
                    $metaKey = Str::after($target, 'metadata:');
                    $value = trim((string) ($row[$i] ?? ''));
                    if ($value !== '' && ! in_array($value, ['-', '—', '–'], true)) {
                        $map[$key][$metaKey] = self::normalizeMetadataValue($metaKey, $value);
                    }
                }
            }
        }

        return $map;
    }

    public static function import(array $data, ?int $userId = null): SurveyImportBatch
    {
        $path = (string) ($data['path'] ?? '');
        $disk = (string) ($data['disk'] ?? 'local');
        if ($path === '') {
            throw new RuntimeException('File import tidak ditemukan.');
        }

        $form = $data['form'];
        if (! $form instanceof SurveyForm) {
            throw new RuntimeException('Form tujuan tidak valid.');
        }
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) {
            throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');
        }

        $source = SurveyFormImportService::readData($path, $disk);
        $mapping = collect($data['mapping'] ?? [])->keyBy('source');
        $resolvedBatchAudience = (string) ($data['audience'] ?? $form->audience ?? 'peserta');
        $organized = self::organizeImportFileStorage(
            $path,
            $disk,
            $resolvedBatchAudience,
            isset($data['filename']) ? (string) $data['filename'] : null,
            $form->name,
        );
        $path = $organized['path'];

        $batch = SurveyImportBatch::create([
            'uploaded_by' => $userId,
            'original_filename' => $organized['original_filename'],
            'disk' => $disk,
            'path' => $path,
            'status' => 'processing',
            'total_rows' => count($source['rows']),
            'started_at' => now(),
            'options' => [
                'form_id' => $form->id,
                'form_name' => $form->name,
                'original_client_filename' => $organized['original_filename'],
                'archived_filename' => $organized['archived_filename'],
                'archive_directory' => $organized['archive_directory'],
                'assessment_session_id' => $data['assessment_session_id'] ?? $version->form->assessment_session_id,
                'session_mode' => $data['session_mode'] ?? 'existing',
                'delivery_mode' => $data['delivery_mode'] ?? 'online',
                'audience' => $resolvedBatchAudience,
            ],
        ]);

        $batch->update(['status' => 'processing']);
        $success = 0;
        $failed = 0;
        $sessionMode = (string) ($data['session_mode'] ?? 'existing');
        $touchedSessionIds = [];
        $initialSessionId = $data['assessment_session_id'] ?? $version->form->assessment_session_id;
        if ($initialSessionId) {
            $touchedSessionIds[(int) $initialSessionId] = true;
        }

        $importCleaningRules = is_array($data['cleaning_rules'] ?? null) ? $data['cleaning_rules'] : [];

        foreach ($source['rows'] as $index => $row) {
            $rowNumber = $index + 2;
            $row = self::applyCleaningAndOverridesToRow($source['headers'], $row, $rowNumber, $importCleaningRules);
            $importRow = $batch->rows()->create([
                'row_number' => $rowNumber,
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($source['headers'], $row),
            ]);

            try {
                $submission = DB::transaction(function () use ($source, $row, $mapping, $version, $data, $sessionMode, $userId, &$touchedSessionIds): SurveySubmission {
                    $timestamp = self::mappedValue($source['headers'], $row, $mapping, 'timestamp');
                    $name = self::normalizeRespondentName(self::mappedValue($source['headers'], $row, $mapping, 'respondent_name'));
                    $email = self::normalizeRespondentEmail(self::mappedValue($source['headers'], $row, $mapping, 'respondent_email'));
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

                    $legacyMetadata = [
                        'source' => 'legacy_import',
                        'import_filename' => basename((string) ($data['filename'] ?? '')),
                    ];
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'metadata:')) {
                            continue;
                        }
                        $metaKey = Str::after($target, 'metadata:');
                        $metaValue = self::valueForHeader($source['headers'], $row, (string) $sourceHeader);
                        if ($metaValue !== '' && ! in_array($metaValue, ['-', '—', '–'], true)) {
                            $legacyMetadata[$metaKey] = self::normalizeMetadataValue($metaKey, $metaValue);
                        }
                    }

                    $resolvedAudience = (string) ($data['audience'] ?? $version->form->audience);
                    $detectedAudience = self::detectAudienceFromHeaders($source['headers'], $version->form->name.' '.($data['filename'] ?? ''));
                    if ($detectedAudience && in_array($detectedAudience, self::NON_PESERTA_AUDIENCES, true) && $resolvedAudience === 'peserta') {
                        $resolvedAudience = $detectedAudience;
                    }
                    if (in_array($resolvedAudience, self::NON_PESERTA_AUDIENCES, true) && $version->form->audience !== $resolvedAudience) {
                        $version->form->update(['audience' => $resolvedAudience]);
                    }
                    if ($resolvedAudience === 'pengawas') {
                        if ($name === '' && ! empty($legacyMetadata['main_proctor'])) {
                            $name = (string) $legacyMetadata['main_proctor'];
                        } elseif ($name !== '' && empty($legacyMetadata['main_proctor'])) {
                            $legacyMetadata['main_proctor'] = $name;
                        }
                    }
                    if ($resolvedAudience === 'pelaksana') {
                        if ($name === '' && ! empty($legacyMetadata['pelaksana'])) {
                            $name = (string) $legacyMetadata['pelaksana'];
                        } elseif ($name !== '' && empty($legacyMetadata['pelaksana'])) {
                            $legacyMetadata['pelaksana'] = $name;
                        }
                    }

                    $sessionId = $data['assessment_session_id'] ?? $version->form->assessment_session_id;
                    $primaryGroupKey = $legacyMetadata['pelaksana'] ?? $legacyMetadata['execution_type'] ?? null;
                    if (in_array($sessionMode, ['split_by_execution', 'split_by_exam_event'], true) && ! empty($primaryGroupKey)) {
                        $rowOptions = $data;
                        if (! empty($legacyMetadata['pelaksana'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'ujian_daerah');
                        } elseif (! empty($legacyMetadata['execution_type'])) {
                            $rowOptions['delivery_mode'] = self::rowDeliveryMode($rowOptions['delivery_mode'] ?? null, 'online');
                        }
                        if (! empty($legacyMetadata['location'])) {
                            $rowOptions['location'] = (string) $legacyMetadata['location'];
                        }
                        $sessionId = self::resolveOrCreateSessionForExamEvent(
                            (string) $primaryGroupKey,
                            $legacyMetadata,
                            $rowOptions,
                            $userId,
                        );
                    }

                    if ($sessionId) {
                        $touchedSessionIds[(int) $sessionId] = true;
                    }

                    self::assertNotDuplicate(
                        $version->id,
                        $sessionId,
                        $email,
                        $submittedAt,
                        $source['headers'],
                        $row,
                    );

                    $submission = self::persistNormalizedSubmission([
                        'survey_form_version_id' => $version->id,
                        'assessment_session_id' => $sessionId,
                        'respondent_type' => $resolvedAudience,
                        'respondent_name' => $name !== '' ? $name : null,
                        'respondent_email' => $email !== '' ? $email : null,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt ?? now(),
                    ], $legacyMetadata);

                    $questions = $version->sections()->with('questions.options')->get()->flatMap->questions->where('is_active', true)->keyBy('id');
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) {
                            continue;
                        }
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) {
                            continue;
                        }
                        $value = self::valueForHeader($source['headers'], $row, (string) $sourceHeader);
                        if ($value === '') {
                            continue;
                        }
                        self::storeAnswer($submission, $question, $value);
                    }

                    return $submission;
                });

                $importRow->update(['status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
                $success++;
            } catch (Throwable $e) {
                $importRow->update(['status' => 'failed', 'error_message' => Str::limit($e->getMessage(), 2000)]);
                $failed++;
            }

            if (($index + 1) % 50 === 0) {
                $batch->update(['processed_rows' => $index + 1, 'success_rows' => $success, 'failed_rows' => $failed]);
            }
        }

        foreach (array_keys($touchedSessionIds) as $syncedSessionId) {
            self::syncAssessmentSessionFromSubmissions((int) $syncedSessionId, $batch->id);
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => count($source['rows']),
            'success_rows' => $success,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
        ]);

        return $batch;
    }

    /**
     * Jenis TUK yang dipilih saat import berlaku untuk semua baris. Hanya import lama (online/ujian daerah)
     * yang menebaknya dari kolom file.
     */
    private static function rowDeliveryMode(?string $chosen, string $detected): string
    {
        return TukType::tryFrom((string) $chosen)?->value ?? $detected;
    }

    /**
     * Buat Data Pelaksana / Pelaksanaan Ujian (AssessmentSession) baru langsung dari alur Import.
     */
    public static function createAssessmentSessionForImport(array $config, ?int $userId = null): AssessmentSession
    {
        $name = self::normalizeOrganizerName((string) ($config['name'] ?? '')) ?: 'Pelaksana Uji Kompetensi (Import)';
        $deliveryMode = array_key_exists((string) ($config['delivery_mode'] ?? 'online'), TukType::optionsWithLegacy())
            ? (string) ($config['delivery_mode'] ?? 'online')
            : 'online';

        $typeId = $config['questionnaire_type_id'] ?? QuestionnaireType::query()->where('is_active', true)->orderBy('id')->value('id');
        $levelId = $config['questionnaire_level_id'] ?? QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->value('id');

        $startsAt = isset($config['starts_at']) && $config['starts_at'] !== null && $config['starts_at'] !== ''
            ? Carbon::parse((string) $config['starts_at'])
            : null;
        $endsAt = isset($config['ends_at']) && $config['ends_at'] !== null && $config['ends_at'] !== ''
            ? Carbon::parse((string) $config['ends_at'])
            : null;

        $metadata = [
            'created_via' => 'survey_result_import',
        ];
        if (! empty($config['organizer_name'])) {
            $metadata['organizer_name'] = (string) $config['organizer_name'];
        }
        if (! empty($config['assessment_date'])) {
            $metadata['assessment_date'] = (string) $config['assessment_date'];
            $metadata['assessment_dates'] = [(string) $config['assessment_date']];
        }
        if (! empty($config['assessment_date_end'])) {
            $metadata['assessment_date_end'] = (string) $config['assessment_date_end'];
        }
        if (! empty($config['proctors']) && is_array($config['proctors'])) {
            $metadata['proctors'] = array_values(array_unique(array_filter($config['proctors'])));
        }
        if (! empty($config['locations']) && is_array($config['locations'])) {
            $metadata['locations'] = array_values(array_unique(array_filter($config['locations'])));
        }

        return AssessmentSession::query()->create([
            'exam_scheme' => ExamScheme::tryFrom((string) ($config['exam_scheme'] ?? ''))?->value,
            'questionnaire_type_id' => $typeId ?: null,
            'questionnaire_level_id' => $levelId ?: null,
            'name' => $name,
            'delivery_mode' => $deliveryMode,
            'location' => $deliveryMode === 'online' ? null : (isset($config['location']) && trim((string) $config['location']) !== '' ? trim((string) $config['location']) : null),
            'status' => 'open',
            'starts_at' => $startsAt,
            'ends_at' => ($startsAt && $endsAt && $endsAt->lte($startsAt)) ? $startsAt->copy()->addHours(8) : $endsAt,
            'created_by' => $userId,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Cari atau buat Sesi Ujian (AssessmentSession) berdasarkan kombinasi multi-kunci:
     * 1. Pelaksana Uji Kompetensi / Data Pelaksanaan Ujian (kunci utama organisasi)
     * 2. Tanggal Pelaksanaan Ujian (membedakan kejadian ujian antar tanggal)
     * 3. Nama Pengawas Ujian & Lokasi Pelaksanaan (fallback toleransi ±2 hari bila tanggal selisih/kosong)
     *
     * Memastikan 3 file Excel terpisah (Peserta, Pengawas, Penyelenggara) otomatis terhubung ke sesi ujian yang sama.
     */
    public static function resolveOrCreateSessionForExamEvent(
        string $executionType,
        array $rowMetadata = [],
        array $options = [],
        ?int $userId = null,
    ): int {
        $executionType = self::normalizeOrganizerName($executionType);
        $prefix = trim((string) ($options['session_prefix'] ?? ''));
        $baseOrganizerName = $prefix !== '' && ! str_contains(Str::lower($executionType), Str::lower($prefix))
            ? $prefix.' · '.$executionType
            : $executionType;

        $parsedDate = ! empty($rowMetadata['assessment_date'])
            ? self::parseDate((string) $rowMetadata['assessment_date'])?->format('Y-m-d')
            : null;
        $proctorName = ! empty($rowMetadata['main_proctor'])
            ? self::normalizeProctorName((string) $rowMetadata['main_proctor'])
            : '';
        $locationName = ! empty($rowMetadata['location'])
            ? trim((string) preg_replace('/\s+/u', ' ', (string) $rowMetadata['location']))
            : '';

        $baseLower = Str::lower($baseOrganizerName);
        $execLower = Str::lower($executionType);
        $baseSlug = Str::limit(Str::slug($baseOrganizerName) ?: 'program-ujian', 80, '');
        $rawSlug = Str::limit(Str::slug($executionType) ?: 'program-ujian', 80, '');

        // Ambil seluruh kandidat AssessmentSession milik Pelaksana Uji Kompetensi ini
        $candidates = AssessmentSession::query()
            ->where(function ($query) use ($baseLower, $execLower, $baseSlug, $rawSlug, $executionType): void {
                $query->whereRaw('LOWER(TRIM(name)) = ?', [$baseLower])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [$execLower])
                    ->orWhereRaw('LOWER(TRIM(name)) LIKE ?', [$baseLower.' · %'])
                    ->orWhereRaw('LOWER(TRIM(name)) LIKE ?', [$execLower.' · %'])
                    ->orWhere('code', $baseSlug)
                    ->orWhere('code', $rawSlug)
                    ->orWhere('metadata->organizer_name', $executionType);
            })
            ->orderBy('id')
            ->get();

        $enrichMatchedSession = static function (AssessmentSession $matched) use ($executionType, $parsedDate, $proctorName, $locationName): int {
            $meta = is_array($matched->metadata) ? $matched->metadata : [];
            $changed = false;
            if (empty($meta['organizer_name']) && $executionType !== '') {
                $meta['organizer_name'] = $executionType;
                $changed = true;
            }
            if ($parsedDate !== null) {
                if (empty($meta['assessment_date'])) {
                    $meta['assessment_date'] = $parsedDate;
                    $meta['assessment_date_end'] = $parsedDate;
                    $changed = true;
                }
                $dates = is_array($meta['assessment_dates'] ?? null) ? $meta['assessment_dates'] : [];
                if (! in_array($parsedDate, $dates, true)) {
                    $dates[] = $parsedDate;
                    sort($dates);
                    $meta['assessment_dates'] = array_values(array_unique($dates));
                    $changed = true;
                }
            }
            if ($proctorName !== '') {
                $proctors = is_array($meta['proctors'] ?? null) ? $meta['proctors'] : [];
                $proctorLowerList = array_map(static fn ($p): string => Str::lower(trim((string) $p)), $proctors);
                if (! in_array(Str::lower($proctorName), $proctorLowerList, true)) {
                    $proctors[] = $proctorName;
                    $meta['proctors'] = array_values(array_unique(array_filter($proctors)));
                    $changed = true;
                }
            }
            if ($locationName !== '') {
                $locs = is_array($meta['locations'] ?? null) ? $meta['locations'] : [];
                if (! in_array($locationName, $locs, true)) {
                    $locs[] = $locationName;
                    $meta['locations'] = array_values(array_unique(array_filter($locs)));
                    $changed = true;
                }
            }
            if ($changed) {
                $matched->update(['metadata' => $meta]);
            }

            return (int) $matched->id;
        };

        // TIER 1: Cocokkan Pelaksana + Tanggal Pelaksanaan (+ Prioritaskan kecocokan Nama Pengawas Ujian)
        if ($parsedDate !== null) {
            $dateMatches = [];
            foreach ($candidates as $candidate) {
                $meta = is_array($candidate->metadata) ? $candidate->metadata : [];
                $sessionDate = $meta['assessment_date'] ?? null;
                $sessionDates = is_array($meta['assessment_dates'] ?? null) ? $meta['assessment_dates'] : [];
                if ($sessionDate === $parsedDate || in_array($parsedDate, $sessionDates, true)) {
                    $dateMatches[] = $candidate;
                }
            }

            if ($dateMatches !== []) {
                if ($proctorName !== '') {
                    $proctorLower = Str::lower($proctorName);
                    foreach ($dateMatches as $dm) {
                        $dmMeta = is_array($dm->metadata) ? $dm->metadata : [];
                        $dmProctors = array_map(
                            static fn ($p): string => Str::lower(trim((string) $p)),
                            is_array($dmMeta['proctors'] ?? null) ? $dmMeta['proctors'] : [],
                        );
                        if (in_array($proctorLower, $dmProctors, true)) {
                            return $enrichMatchedSession($dm);
                        }
                    }
                }

                return $enrichMatchedSession($dateMatches[0]);
            }

            // Jika ada kandidat sesi Pelaksana ini yang belum memiliki tanggal sama sekali, klaim sesi tersebut
            foreach ($candidates as $candidate) {
                $meta = is_array($candidate->metadata) ? $candidate->metadata : [];
                if (empty($meta['assessment_date']) && empty($meta['assessment_dates'])) {
                    return $enrichMatchedSession($candidate);
                }
            }
        }

        // TIER 2: Fallback Cerdas via Nama Pengawas Ujian + Toleransi Tanggal (±2 hari atau tanggal kosong)
        if ($proctorName !== '') {
            $proctorLower = Str::lower($proctorName);
            foreach ($candidates as $candidate) {
                $meta = is_array($candidate->metadata) ? $candidate->metadata : [];
                $sessionProctors = array_map(
                    static fn ($p): string => Str::lower(trim((string) $p)),
                    is_array($meta['proctors'] ?? null) ? $meta['proctors'] : [],
                );

                $proctorMatched = in_array($proctorLower, $sessionProctors, true);
                if (! $proctorMatched) {
                    $proctorMatched = SurveySubmission::query()
                        ->where('assessment_session_id', $candidate->id)
                        ->whereRaw('LOWER(TRIM(main_proctor_name)) = ?', [$proctorLower])
                        ->exists();
                }

                if ($proctorMatched) {
                    if ($parsedDate === null) {
                        return $enrichMatchedSession($candidate);
                    }
                    $sessionDate = $meta['assessment_date'] ?? null;
                    if ($sessionDate) {
                        try {
                            $diffDays = abs(Carbon::parse($parsedDate)->diffInDays(Carbon::parse((string) $sessionDate)));
                            if ($diffDays <= 2) {
                                return $enrichMatchedSession($candidate);
                            }
                        } catch (Throwable) {
                        }
                    }
                }
            }
        }

        // Jika baris tidak punya tanggal pelaksanaan dan sudah ada kandidat sesi Pelaksana, gunakan kandidat terakhir
        if ($parsedDate === null && $candidates->isNotEmpty()) {
            return $enrichMatchedSession($candidates->last());
        }

        // TIER 3: Buat Sesi Ujian Baru untuk (Pelaksana + Tanggal Pelaksanaan) ini
        $sessionDisplayName = $baseOrganizerName;
        if ($candidates->isNotEmpty() && $parsedDate !== null) {
            $formattedDate = Carbon::parse($parsedDate)->translatedFormat('d M Y');
            $sessionDisplayName = "{$baseOrganizerName} · {$formattedDate}";
        }

        $created = self::createAssessmentSessionForImport([
            'name' => $sessionDisplayName,
            'organizer_name' => $executionType,
            'delivery_mode' => $options['delivery_mode'] ?? 'online',
            'location' => $locationName !== '' ? $locationName : ($options['location'] ?? null),
            'exam_scheme' => $options['exam_scheme'] ?? null,
            'questionnaire_type_id' => $options['questionnaire_type_id'] ?? null,
            'questionnaire_level_id' => $options['questionnaire_level_id'] ?? null,
            'assessment_date' => $parsedDate,
            'assessment_date_end' => $parsedDate,
            'proctors' => $proctorName !== '' ? [$proctorName] : [],
            'locations' => $locationName !== '' ? [$locationName] : [],
        ], $userId);

        return (int) $created->id;
    }

    /**
     * Cari atau buat Data Pelaksana Ujian (Onsite: Pelaksana Uji Kompetensi) atau
     * Data Pelaksanaan Ujian (Online: Data pelaksanaan Ujian) dengan normalisasi anti-duplikat.
     */
    public static function resolveOrCreateSessionForExecutionType(
        string $executionType,
        array $options = [],
        ?int $userId = null,
    ): int {
        $executionType = self::normalizeOrganizerName($executionType);
        $prefix = trim((string) ($options['session_prefix'] ?? ''));
        $targetName = $prefix !== '' && ! str_contains(Str::lower($executionType), Str::lower($prefix))
            ? $prefix.' · '.$executionType
            : $executionType;

        $targetSlug = Str::limit(Str::slug($targetName) ?: 'program-ujian', 80, '');
        $rawSlug = Str::limit(Str::slug($executionType) ?: 'program-ujian', 80, '');

        $existing = AssessmentSession::query()
            ->where(function ($query) use ($targetName, $executionType, $targetSlug, $rawSlug): void {
                $query->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($targetName)])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [Str::lower($executionType)])
                    ->orWhere('code', $targetSlug)
                    ->orWhere('code', $rawSlug);
            })
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        $created = self::createAssessmentSessionForImport([
            'name' => $targetName,
            'organizer_name' => $executionType,
            'delivery_mode' => $options['delivery_mode'] ?? 'online',
            'location' => $options['location'] ?? null,
            'exam_scheme' => $options['exam_scheme'] ?? null,
            'questionnaire_type_id' => $options['questionnaire_type_id'] ?? null,
            'questionnaire_level_id' => $options['questionnaire_level_id'] ?? null,
        ], $userId);

        return (int) $created->id;
    }

    /**
     * Simpan SurveySubmission dengan kolom atribut melekat yang telah dinormalisasi
     * dan pisahkan data kendala ke tabel survey_submission_issues.
     */
    private static function persistNormalizedSubmission(array $baseAttributes, array $legacyMetadata): SurveySubmission
    {
        $parsedDate = null;
        if (! empty($legacyMetadata['assessment_date'])) {
            $parsedDate = self::parseDate((string) $legacyMetadata['assessment_date'])?->format('Y-m-d');
        }

        $issueNotes = isset($legacyMetadata['issue_notes']) ? trim((string) $legacyMetadata['issue_notes']) : '';
        $issueProctor = isset($legacyMetadata['issue_proctor']) ? trim((string) $legacyMetadata['issue_proctor']) : '';
        $hasMeaningfulIssue = SurveySubmissionIssue::isMeaningfulIssueDescription($issueNotes);

        $executionLabel = $legacyMetadata['pelaksana'] ?? $legacyMetadata['execution_type'] ?? null;

        $submission = SurveySubmission::create(array_merge($baseAttributes, [
            'assessment_date' => $parsedDate,
            'identity_number' => isset($legacyMetadata['identity_number']) ? Str::limit((string) $legacyMetadata['identity_number'], 50, '') : null,
            'institution' => isset($legacyMetadata['institution']) ? Str::limit((string) $legacyMetadata['institution'], 255, '') : null,
            'location' => isset($legacyMetadata['location']) ? Str::limit((string) $legacyMetadata['location'], 255, '') : null,
            'execution_label' => $executionLabel ? Str::limit((string) $executionLabel, 255, '') : null,
            'main_proctor_name' => isset($legacyMetadata['main_proctor']) ? Str::limit((string) $legacyMetadata['main_proctor'], 255, '') : null,
            'facilitator_name' => isset($legacyMetadata['facilitator']) ? Str::limit((string) $legacyMetadata['facilitator'], 255, '') : null,
            'age_group' => isset($legacyMetadata['age_group']) ? Str::limit((string) $legacyMetadata['age_group'], 60, '') : null,
            'occupation' => isset($legacyMetadata['occupation']) ? Str::limit((string) $legacyMetadata['occupation'], 100, '') : null,
            'education' => isset($legacyMetadata['education']) ? Str::limit((string) $legacyMetadata['education'], 100, '') : null,
            'has_issue' => $hasMeaningfulIssue,
            'status' => 'submitted',
            'completion_percentage' => 100,
            'metadata' => $legacyMetadata,
        ]));

        if (empty($submission->user_id)) {
            $matchedUser = AccountLinkingService::resolveMatchingUserForSubmission($submission);
            if ($matchedUser) {
                AccountLinkingService::linkSubmissionToUser($submission, $matchedUser);
            }
        }

        if ($hasMeaningfulIssue) {
            SurveySubmissionIssue::updateOrCreate(
                ['survey_submission_id' => $submission->id],
                [
                    'assessment_session_id' => $submission->assessment_session_id,
                    'respondent_type' => $submission->respondent_type ?: 'peserta',
                    'has_issue' => true,
                    'issue_handler_name' => $issueProctor !== ''
                        ? $issueProctor
                        : ($submission->main_proctor_name ?: null),
                    'issue_description' => $issueNotes,
                    'reported_at' => $submission->submitted_at ?? now(),
                ],
            );
        }

        return $submission;
    }

    /**
     * Sinkronkan jadwal (starts_at / ends_at), lokasi, dan ringkasan metadata terstandarisasi
     * serta matriks keterkaitan 3 file (Peserta ↔ Pengawas ↔ Penyelenggara) pada AssessmentSession.
     */
    public static function syncAssessmentSessionFromSubmissions(int $sessionId, ?int $batchId = null): void
    {
        $session = AssessmentSession::find($sessionId);
        if (! $session) {
            return;
        }

        $submissions = SurveySubmission::query()
            ->where('assessment_session_id', $session->id)
            ->get([
                'id', 'respondent_type', 'respondent_name', 'submitted_at', 'assessment_date',
                'location', 'institution', 'execution_label', 'main_proctor_name',
                'facilitator_name', 'has_issue', 'metadata',
            ]);

        if ($submissions->isEmpty()) {
            return;
        }

        $organizers = [];
        $executionTypes = [];
        $locations = [];
        $institutions = [];
        $proctors = [];
        $facilitators = [];
        $dates = [];
        $relationsByProctor = [];

        foreach ($submissions as $sub) {
            $subDateStr = $sub->assessment_date?->format('Y-m-d');
            if ($sub->assessment_date) {
                $dates[] = $sub->assessment_date->copy();
            }
            $meta = is_array($sub->metadata) ? $sub->metadata : [];
            if (! $subDateStr && ! empty($meta['assessment_date'])) {
                $parsed = self::parseDate((string) $meta['assessment_date']);
                if ($parsed) {
                    $dates[] = $parsed;
                    $subDateStr = $parsed->format('Y-m-d');
                }
            }

            if (! empty($meta['pelaksana'])) {
                $organizers[] = self::normalizeOrganizerName((string) $meta['pelaksana']);
            } elseif ($sub->execution_label && $session->delivery_mode !== 'online') {
                $organizers[] = self::normalizeOrganizerName((string) $sub->execution_label);
            }

            if (! empty($meta['execution_type'])) {
                $executionTypes[] = self::normalizeOrganizerName((string) $meta['execution_type']);
            }

            $loc = $sub->location ?: ($meta['location'] ?? null);
            $normLoc = '';
            if (! empty($loc)) {
                $normLoc = trim((string) preg_replace('/\s+/u', ' ', (string) $loc));
                $locations[] = $normLoc;
            }

            $inst = $sub->institution ?: ($meta['institution'] ?? null);
            if (! empty($inst)) {
                $institutions[] = self::normalizeOrganizerName((string) $inst);
            }

            $proc = $sub->main_proctor_name ?: ($meta['main_proctor'] ?? ($sub->respondent_type === 'pengawas' ? $sub->respondent_name : null));
            $normProc = '';
            if (! empty($proc)) {
                $normProc = self::normalizeProctorName((string) $proc);
                if ($normProc !== '') {
                    $proctors[] = $normProc;
                }
            }

            $fac = $sub->facilitator_name ?: ($meta['facilitator'] ?? null);
            $normFac = '';
            if (! empty($fac)) {
                $normFac = self::normalizeProctorName((string) $fac);
                if ($normFac !== '') {
                    $facilitators[] = $normFac;
                }
            }

            // Bangun matriks keterkaitan Pengawas ↔ Peserta ↔ Penyelenggara ↔ Lokasi ↔ Tanggal
            $relKey = $normProc !== '' ? Str::lower($normProc) : '__unassigned__';
            if (! isset($relationsByProctor[$relKey])) {
                $relationsByProctor[$relKey] = [
                    'proctor_name' => $normProc !== '' ? $normProc : 'Belum Tercantum',
                    'dates' => [],
                    'locations' => [],
                    'facilitators' => [],
                    'peserta_count' => 0,
                    'pengawas_count' => 0,
                    'pelaksana_count' => 0,
                    'issues_count' => 0,
                ];
            }
            if ($subDateStr) {
                $relationsByProctor[$relKey]['dates'][$subDateStr] = true;
            }
            if ($normLoc !== '') {
                $relationsByProctor[$relKey]['locations'][$normLoc] = true;
            }
            if ($normFac !== '') {
                $relationsByProctor[$relKey]['facilitators'][$normFac] = true;
            }
            $rType = (string) ($sub->respondent_type ?: 'peserta');
            if ($rType === 'peserta') {
                $relationsByProctor[$relKey]['peserta_count']++;
            } elseif ($rType === 'pengawas') {
                $relationsByProctor[$relKey]['pengawas_count']++;
            } elseif ($rType === 'pelaksana') {
                $relationsByProctor[$relKey]['pelaksana_count']++;
            }
            if ($sub->has_issue) {
                $relationsByProctor[$relKey]['issues_count']++;
            }
        }

        $examRelations = [];
        foreach ($relationsByProctor as $relKey => $rel) {
            if ($relKey === '__unassigned__' && count($relationsByProctor) > 1 && $rel['peserta_count'] === 0 && $rel['pengawas_count'] === 0 && $rel['pelaksana_count'] === 0) {
                continue;
            }
            $relDates = array_keys($rel['dates']);
            sort($relDates);
            $examRelations[] = [
                'proctor_name' => $rel['proctor_name'],
                'dates' => $relDates,
                'locations' => array_keys($rel['locations']),
                'facilitators' => array_keys($rel['facilitators']),
                'peserta_count' => $rel['peserta_count'],
                'pengawas_count' => $rel['pengawas_count'],
                'pelaksana_count' => $rel['pelaksana_count'],
                'issues_count' => $rel['issues_count'],
                'is_fully_linked' => $rel['peserta_count'] > 0 && ($rel['pengawas_count'] > 0 || $rel['pelaksana_count'] > 0),
            ];
        }

        $uniqueLocations = array_values(array_unique(array_filter($locations)));

        $sessionMeta = is_array($session->metadata) ? $session->metadata : [];
        $existingProctors = is_array($sessionMeta['proctors'] ?? null) ? $sessionMeta['proctors'] : [];
        $existingFacilitators = is_array($sessionMeta['facilitators'] ?? null) ? $sessionMeta['facilitators'] : [];
        $existingIssueHandlers = is_array($sessionMeta['issue_handlers'] ?? null) ? $sessionMeta['issue_handlers'] : [];
        $importedIssueHandlers = $session->isOnline()
            ? $session->issues()->whereNotNull('issue_handler_name')->where('issue_handler_name', '!=', '')->distinct()->pluck('issue_handler_name')->all()
            : [];
        $sessionMeta['organizers'] = array_values(array_unique(array_filter($organizers)));
        $sessionMeta['execution_types'] = array_values(array_unique(array_filter($executionTypes)));
        $sessionMeta['locations'] = $uniqueLocations;
        $sessionMeta['institutions_count'] = count(array_unique(array_filter($institutions)));
        $sessionMeta['proctors'] = array_values(array_unique(array_filter(array_merge($existingProctors, $proctors))));
        $sessionMeta['facilitators'] = array_values(array_unique(array_filter(array_merge($existingFacilitators, $facilitators))));
        $sessionMeta['exam_relations'] = $examRelations;
        if ($session->isOnline()) {
            $sessionMeta['issue_handlers'] = array_values(array_unique(array_filter(array_merge($existingIssueHandlers, $importedIssueHandlers))));
        }
        $sessionMeta['total_submissions'] = $submissions->count();
        $sessionMeta['peserta_count'] = $submissions->where('respondent_type', 'peserta')->count();
        $sessionMeta['pengawas_count'] = $submissions->where('respondent_type', 'pengawas')->count();
        $sessionMeta['pelaksana_count'] = $submissions->where('respondent_type', 'pelaksana')->count();
        $sessionMeta['issues_count'] = $submissions->where('has_issue', true)->count();
        if ($batchId !== null) {
            $sessionMeta['last_import_batch_id'] = $batchId;
        }

        if ($dates !== []) {
            // Filter tanggal pelaksanaan yang valid dari kolom Tanggal Pelaksanaan (2020 - 2100)
            $validDates = array_values(array_filter($dates, static function (Carbon $d): bool {
                return $d->year >= 2020 && $d->year <= 2100;
            }));

            if ($validDates !== []) {
                usort($validDates, static fn (Carbon $a, Carbon $b): int => $a->timestamp <=> $b->timestamp);
                $uniqueDateStrings = array_values(array_unique(array_map(
                    static fn (Carbon $d): string => $d->format('Y-m-d'),
                    $validDates,
                )));
                $sessionMeta['assessment_date'] = $uniqueDateStrings[0];
                $sessionMeta['assessment_date_end'] = $uniqueDateStrings[count($uniqueDateStrings) - 1];
                $sessionMeta['assessment_dates'] = $uniqueDateStrings;
            }
        }

        $updates = ['metadata' => $sessionMeta];

        if ($session->delivery_mode !== 'online' && $uniqueLocations !== [] && (empty($session->location) || $session->location === 'Lokasi Ujian')) {
            $updates['location'] = Str::limit(implode(' · ', array_slice($uniqueLocations, 0, 2)), 255, '');
        }

        if ($session->status === 'draft') {
            $updates['status'] = 'open';
        }

        $session->update($updates);
    }

    /**
     * Rekonsiliasi & hubungkan ulang seluruh SurveySubmission (Peserta, Pengawas, Penyelenggara)
     * yang sudah diimport agar menyatu ke AssessmentSession berdasarkan ujian yang mereka lalui:
     * - Kunci Utama: Pelaksana Uji Kompetensi + Tanggal Pelaksanaan (bila $splitByExamDate = true)
     * - Jembatan Relasi: Nama Pengawas Ujian (main_proctor_name) & Lokasi Pelaksanaan (location)
     *
     * @return array{relinked_submissions: int, synced_sessions: int, fully_linked_relations: int}
     */
    public static function reconcileExamSessions(bool $splitByExamDate = false, ?int $userId = null): array
    {
        $submissions = SurveySubmission::query()
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->orderByRaw("CASE respondent_type WHEN 'pengawas' THEN 0 WHEN 'pelaksana' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $relinkedCount = 0;
        $touchedSessionIds = [];

        foreach ($submissions as $sub) {
            $meta = is_array($sub->metadata) ? $sub->metadata : [];
            $execLabel = self::normalizeOrganizerName((string) ($sub->execution_label ?: ($meta['pelaksana'] ?? $meta['execution_type'] ?? '')));
            if ($execLabel === '') {
                continue;
            }

            $deliveryMode = self::rowDeliveryMode(
                $sub->assessmentSession?->delivery_mode,
                ! empty($meta['pelaksana']) || in_array($sub->respondent_type, ['pengawas', 'pelaksana'], true) ? 'ujian_daerah' : ($sub->assessmentSession?->delivery_mode ?: 'online'),
            );

            $rowMeta = [
                'pelaksana' => $deliveryMode !== 'online' ? $execLabel : null,
                'execution_type' => $deliveryMode === 'online' ? $execLabel : null,
                'assessment_date' => $sub->assessment_date?->format('Y-m-d') ?: ($meta['assessment_date'] ?? null),
                'main_proctor' => $sub->main_proctor_name ?: ($meta['main_proctor'] ?? ($sub->respondent_type === 'pengawas' ? $sub->respondent_name : null)),
                'location' => $sub->location ?: ($meta['location'] ?? null),
            ];

            $targetSessionId = $splitByExamDate
                ? self::resolveOrCreateSessionForExamEvent($execLabel, $rowMeta, ['delivery_mode' => $deliveryMode, 'location' => $rowMeta['location']], $userId)
                : self::resolveOrCreateSessionForExecutionType($execLabel, ['delivery_mode' => $deliveryMode, 'location' => $rowMeta['location']], $userId);

            if ((int) $sub->assessment_session_id !== $targetSessionId) {
                $oldSessionId = $sub->assessment_session_id;
                $sub->update(['assessment_session_id' => $targetSessionId]);
                if ($sub->issue) {
                    $sub->issue->update(['assessment_session_id' => $targetSessionId]);
                }
                if ($oldSessionId) {
                    $touchedSessionIds[(int) $oldSessionId] = true;
                }
                $relinkedCount++;
            }

            $touchedSessionIds[$targetSessionId] = true;
        }

        // Pastikan seluruh sesi yang ada di database juga tersinkronisasi matriks relasinya
        foreach (AssessmentSession::query()->pluck('id') as $existingSessionId) {
            $touchedSessionIds[(int) $existingSessionId] = true;
        }

        $fullyLinkedRelations = 0;
        foreach (array_keys($touchedSessionIds) as $sessionId) {
            self::syncAssessmentSessionFromSubmissions((int) $sessionId);
            $freshSession = AssessmentSession::find((int) $sessionId);
            foreach ((array) ($freshSession?->metadata['exam_relations'] ?? []) as $rel) {
                if (! empty($rel['is_fully_linked'])) {
                    $fullyLinkedRelations++;
                }
            }
        }

        return [
            'relinked_submissions' => $relinkedCount,
            'synced_sessions' => count($touchedSessionIds),
            'fully_linked_relations' => $fullyLinkedRelations,
        ];
    }

    /**
     * Standarisasi nama Pelaksana Uji Kompetensi / Data Pelaksanaan Ujian / Instansi / Lokasi
     * dengan kamus lengkap singkatan resmi (IAPI, LKPP, LPKN, TNI AU, TNI AD, TNI AL, POLRI, BUMN, Universitas, dll.)
     * serta memastikan huruf pertama setiap kata utama selalu kapital (Title Case).
     */
    public static function normalizeOrganizerName(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));
        if ($value === '' || in_array($value, ['-', '—', '–', '.'], true)) {
            return '';
        }

        $acronyms = [
            // LKPP, Pengadaan & Asosiasi Profesi
            'lkpp' => 'LKPP', 'lpkn' => 'LPKN', 'iapi' => 'IAPI', 'iai' => 'IAI', 'ifpi' => 'IFPI',
            'appi' => 'APPI', 'ippi' => 'IPPI', 'p3i' => 'P3I', 'fklpbj' => 'FKLPBJ', 'ukpbj' => 'UKPBJ',
            'lpse' => 'LPSE', 'ulp' => 'ULP', 'pbj' => 'PBJ', 'pbjp' => 'PBJP', 'pokja' => 'POKJA',
            'ppk' => 'PPK', 'kpa' => 'KPA', 'pptk' => 'PPTK', 'tuk' => 'TUK', 'lsp' => 'LSP',
            'bnsp' => 'BNSP', 'ppsdm' => 'PPSDM', 'pusdiklat' => 'Pusdiklat', 'pusdiklatwas' => 'Pusdiklatwas',

            // TNI, POLRI & Pertahanan Keamanan (misal: TNI AU, TNI AD, TNI AL, POLDA, KODAM)
            'tni' => 'TNI', 'au' => 'AU', 'ad' => 'AD', 'al' => 'AL', 'polri' => 'POLRI',
            'mabes' => 'MABES', 'mabesau' => 'MABESAU', 'mabesad' => 'MABESAD', 'mabesal' => 'MABESAL',
            'polda' => 'POLDA', 'polres' => 'POLRES', 'polresta' => 'POLRESTA', 'polrestabes' => 'POLRESTABES',
            'polsek' => 'POLSEK', 'kodam' => 'KODAM', 'korem' => 'KOREM', 'kodim' => 'KODIM', 'koramil' => 'KORAMIL',
            'kostrad' => 'KOSTRAD', 'kopassus' => 'KOPASSUS', 'kopaska' => 'KOPASKA', 'kormar' => 'KORMAR',
            'koarmada' => 'KOARMADA', 'kodiklat' => 'KODIKLAT', 'sesko' => 'SESKO', 'seskoad' => 'SESKOAD',
            'seskoal' => 'SESKOAL', 'seskoau' => 'SESKOAU', 'aau' => 'AAU', 'aal' => 'AAL', 'akmil' => 'AKMIL',
            'akpol' => 'AKPOL', 'sespim' => 'SESPIM', 'lemdiklat' => 'LEMDIKLAT', 'lanud' => 'LANUD',
            'lanal' => 'LANAL', 'brimob' => 'BRIMOB', 'bareskrim' => 'BARESKRIM', 'korlantas' => 'KORLANTAS',
            'disadaan' => 'DISADAAN', 'disaero' => 'DISAERO', 'dismatal' => 'DISMATAL', 'dislitbang' => 'DISLITBANG',
            'kemhan' => 'KEMHAN', 'lemhannas' => 'LEMHANNAS', 'bakamla' => 'BAKAMLA', 'basarnas' => 'BASARNAS',
            'bnpt' => 'BNPT', 'bnn' => 'BNN', 'bin' => 'BIN', 'bssn' => 'BSSN',

            // Kementerian, Lembaga & BadanPemerintah
            'kkp' => 'KKP', 'kpk' => 'KPK', 'bpk' => 'BPK', 'bpkp' => 'BPKP', 'ma' => 'MA', 'mk' => 'MK',
            'ky' => 'KY', 'dpr' => 'DPR', 'mpr' => 'MPR', 'dpd' => 'DPD', 'dprd' => 'DPRD', 'dpp' => 'DPP',
            'dpc' => 'DPC', 'dpw' => 'DPW', 'kpu' => 'KPU', 'kpud' => 'KPUD', 'bawaslu' => 'Bawaslu',
            'dkpp' => 'DKPP', 'ham' => 'HAM', 'bappenas' => 'Bappenas', 'bappeda' => 'Bappeda',
            'bapenda' => 'Bapenda', 'bpkad' => 'BPKAD', 'bkad' => 'BKAD', 'bkd' => 'BKD',
            'bpsdmd' => 'BPSDMD', 'bkpsdm' => 'BKPSDM', 'bpsdm' => 'BPSDM', 'bkpp' => 'BKPP', 'bkppd' => 'BKPPD',
            'lan' => 'LAN', 'bkn' => 'BKN', 'anri' => 'ANRI', 'bps' => 'BPS', 'bmkg' => 'BMKG',
            'big' => 'BIG', 'brin' => 'BRIN', 'bpom' => 'BPOM', 'bkkbn' => 'BKKBN', 'bkpm' => 'BKPM',
            'bp2mi' => 'BP2MI', 'bnpb' => 'BNPB', 'bpbd' => 'BPBD', 'bpjs' => 'BPJS', 'ojk' => 'OJK',
            'bi' => 'BI', 'lps' => 'LPS', 'ppatk' => 'PPATK', 'rri' => 'RRI', 'tvri' => 'TVRI',
            'bsn' => 'BSN', 'bapeten' => 'BAPETEN', 'lapan' => 'LAPAN', 'lipi' => 'LIPI', 'bppt' => 'BPPT',
            'pupr' => 'PUPR', 'klhk' => 'KLHK', 'atr' => 'ATR', 'bpn' => 'BPN', 'esdm' => 'ESDM',
            'panrb' => 'PANRB', 'kominfo' => 'Kominfo', 'komdigi' => 'Komdigi', 'kemenkeu' => 'Kemenkeu',
            'kemendagri' => 'Kemendagri', 'kemenlu' => 'Kemenlu', 'kemenkumham' => 'Kemenkumham',
            'kemenhub' => 'Kemenhub', 'kemenkes' => 'Kemenkes', 'kemendikbud' => 'Kemendikbud',
            'kemendikbudristek' => 'Kemendikbudristek', 'kemenag' => 'Kemenag', 'kemenaker' => 'Kemenaker',
            'kemenperin' => 'Kemenperin', 'kemendag' => 'Kemendag', 'kementan' => 'Kementan',
            'kemensos' => 'Kemensos', 'kemenpora' => 'Kemenpora', 'kemenkop' => 'Kemenkop',

            // BUMN, BUMD, Korporasi, Rumah Sakit & UPT
            'bumn' => 'BUMN', 'bumd' => 'BUMD', 'blud' => 'BLUD', 'blu' => 'BLU',
            'pt' => 'PT', 'cv' => 'CV', 'ud' => 'UD', 'pln' => 'PLN', 'bri' => 'BRI', 'bni' => 'BNI',
            'btn' => 'BTN', 'bsi' => 'BSI', 'bjb' => 'BJB', 'bpd' => 'BPD', 'pdam' => 'PDAM',
            'bulog' => 'BULOG', 'kai' => 'KAI', 'asdp' => 'ASDP', 'pelni' => 'PELNI', 'pelindo' => 'PELINDO',
            'damri' => 'DAMRI', 'antam' => 'ANTAM', 'inalum' => 'INALUM', 'pgn' => 'PGN', 'wika' => 'WIKA',
            'rsud' => 'RSUD', 'rsup' => 'RSUP', 'rsupn' => 'RSUPN', 'rsj' => 'RSJ', 'rsjd' => 'RSJD',
            'rsd' => 'RSD', 'rsau' => 'RSAU', 'rsad' => 'RSAD', 'rsal' => 'RSAL', 'rspad' => 'RSPAD',
            'rs' => 'RS', 'rsu' => 'RSU', 'rsia' => 'RSIA', 'upt' => 'UPT', 'uptd' => 'UPTD', 'uptb' => 'UPTB',
            'bda' => 'BDA', 'lppl' => 'LPPL', 'lpmp' => 'LPMP', 'bgp' => 'BGP', 'bbgp' => 'BBGP',

            // Perguruan Tinggi & Akademik
            'ui' => 'UI', 'ugm' => 'UGM', 'itb' => 'ITB', 'ipb' => 'IPB', 'its' => 'ITS',
            'unair' => 'UNAIR', 'undip' => 'UNDIP', 'unpad' => 'UNPAD', 'ub' => 'UB', 'unhas' => 'UNHAS',
            'uns' => 'UNS', 'uny' => 'UNY', 'um' => 'UM', 'upi' => 'UPI', 'unnes' => 'UNNES',
            'unesa' => 'UNESA', 'unej' => 'UNEJ', 'unsoed' => 'UNSOED', 'unand' => 'UNAND', 'usu' => 'USU',
            'unsri' => 'UNSRI', 'unila' => 'UNILA', 'untan' => 'UNTAN', 'ulm' => 'ULM', 'unmul' => 'UNMUL',
            'unsrat' => 'UNSRAT', 'unpatti' => 'UNPATTI', 'uncen' => 'UNCEN', 'unud' => 'UNUD',
            'unram' => 'UNRAM', 'uin' => 'UIN', 'iain' => 'IAIN', 'stain' => 'STAIN', 'ut' => 'UT',
            'upn' => 'UPN', 'ipdn' => 'IPDN', 'pkn' => 'PKN', 'stan' => 'STAN', 'stis' => 'STIS',

            // Wilayah, Kepegawaian & Angka Romawi
            'ri' => 'RI', 'nkri' => 'NKRI', 'dki' => 'DKI', 'diy' => 'DIY', 'jabar' => 'JABAR',
            'jateng' => 'JATENG', 'jatim' => 'JATIM', 'ntb' => 'NTB', 'ntt' => 'NTT', 'sumut' => 'SUMUT',
            'sumbar' => 'SUMBAR', 'sumsel' => 'SUMSEL', 'kepri' => 'KEPRI', 'babel' => 'BABEL',
            'kalbar' => 'KALBAR', 'kalteng' => 'KALTENG', 'kalsel' => 'KALSEL', 'kaltim' => 'KALTIM',
            'kaltara' => 'KALTARA', 'sulut' => 'SULUT', 'sulteng' => 'SULSEL', 'sulsel' => 'SULSEL',
            'sultra' => 'SULTRA', 'sulbar' => 'SULBAR', 'malut' => 'MALUT', 'pabar' => 'PABAR',
            'asn' => 'ASN', 'pns' => 'PNS', 'pppk' => 'PPPK', 'p3k' => 'P3K', 'cpns' => 'CPNS',
            'sdm' => 'SDM', 'it' => 'IT', 'tik' => 'TIK',
            'i' => 'I', 'ii' => 'II', 'iii' => 'III', 'iv' => 'IV', 'v' => 'V',
            'vi' => 'VI', 'vii' => 'VII', 'viii' => 'VIII', 'ix' => 'IX', 'x' => 'X',
        ];

        $lowercaseWords = ['di', 'ke', 'dari', 'dan', 'atau', 'untuk', 'pada', 'satu', 'dalam', 'oleh', 'bagi', 'se'];

        $words = explode(' ', $value);
        $normalizedWords = [];

        foreach ($words as $wordIndex => $word) {
            // Pisahkan sub-token berdasarkan tanda baca /, -, (, ), . namun tetap pertahankan separatornya
            $parts = preg_split('/([\/\-\(\),\.]+)/u', $word, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$word];
            $rebuiltParts = [];

            foreach ($parts as $partIdx => $part) {
                if ($part === '' || preg_match('/^[\/\-\(\),\.]+$/u', $part) === 1) {
                    $rebuiltParts[] = $part;

                    continue;
                }

                $lowerPart = mb_strtolower($part);
                if (isset($acronyms[$lowerPart])) {
                    $rebuiltParts[] = $acronyms[$lowerPart];
                } elseif ($wordIndex > 0 && $partIdx === 0 && in_array($lowerPart, $lowercaseWords, true)) {
                    $rebuiltParts[] = $lowerPart;
                } else {
                    // Pastikan huruf pertama selalu kapital dan sisanya kecil (Title Case)
                    $rebuiltParts[] = mb_strtoupper(mb_substr($lowerPart, 0, 1)).mb_substr($lowerPart, 1);
                }
            }

            $normalizedWords[] = implode('', $rebuiltParts);
        }

        return implode(' ', $normalizedWords);
    }

    /**
     * Standarisasi nama Pengawas Ujian & Fasilitator agar seragam dan tidak redundan.
     */
    public static function normalizeProctorName(string $name): string
    {
        return self::normalizeRespondentName($name);
    }

    public static function normalizeMetadataValue(string $metaKey, string $metaValue): string
    {
        $metaValue = trim((string) preg_replace('/\s+/u', ' ', $metaValue));
        if ($metaValue === '') {
            return '';
        }

        return match ($metaKey) {
            'assessment_date' => self::parseDate($metaValue)?->format('Y-m-d') ?? $metaValue,
            'pelaksana', 'execution_type', 'institution' => self::normalizeOrganizerName($metaValue),
            'main_proctor', 'issue_proctor', 'facilitator' => self::normalizeProctorName($metaValue),
            default => $metaValue,
        };
    }

    /**
     * Mencegah import membuat submission duplikat.
     * Pemeriksaan dibatasi pada versi form dan sesi yang sama agar email yang
     * sama pada kegiatan/sesi berbeda tetap dapat tercatat.
     *
     * Jika email kosong, pemeriksaan email tidak dilakukan karena tidak ada
     * identitas stabil yang aman untuk dibandingkan.
     */
    private static function assertNotDuplicate(
        int $formVersionId,
        mixed $assessmentSessionId,
        string $email,
        ?Carbon $submittedAt,
        array $headers,
        array $row,
    ): void {
        $email = Str::lower(trim($email));

        if ($email === '' || ! $submittedAt) {
            return;
        }

        $query = SurveySubmission::query()
            ->where('survey_form_version_id', $formVersionId)
            ->where('respondent_email', '!=', '')
            ->whereRaw('LOWER(TRIM(respondent_email)) = ?', [$email]);

        if ($assessmentSessionId === null) {
            $query->whereNull('assessment_session_id');
        } else {
            $query->where('assessment_session_id', $assessmentSessionId);
        }

        $sameTimestamp = (clone $query)
            ->where('submitted_at', $submittedAt->format('Y-m-d H:i:s'))
            ->exists();

        $sameEmailSameDate = (clone $query)
            ->whereDate('submitted_at', $submittedAt->toDateString())
            ->exists();

        if (! $sameTimestamp && ! $sameEmailSameDate) {
            return;
        }

        $emailColumn = self::mappedHeaderForTarget($headers, 'respondent_email');
        $timestampColumn = self::mappedHeaderForTarget($headers, 'timestamp');

        $matchedColumns = array_values(array_filter([
            $emailColumn,
            $timestampColumn,
        ]));

        $columnText = $matchedColumns !== []
            ? implode(' dan ', array_map(fn (string $column): string => '"'.$column.'"', $matchedColumns))
            : 'kolom email/timestamp';

        $reason = $sameTimestamp
            ? 'email dan timestamp sama persis dengan data yang sudah tersimpan'
            : 'email yang sama sudah memiliki submission pada tanggal '.$submittedAt->format('d-m-Y');

        throw new RuntimeException(
            'Duplikat terdeteksi pada '.$columnText.': '.$reason.'. Baris ini dilewati agar tidak membuat data ganda.'
        );
    }

    private static function mappedHeaderForTarget(array $headers, string $target): ?string
    {
        // Nama kolom dikenali dari header standar; tetap informatif meskipun
        // mapping disimpan dengan format source/target di halaman import.
        foreach ($headers as $header) {
            $normalized = self::normalize((string) $header);
            if ($target === 'respondent_email' && self::isEmailHeader($normalized)) {
                return (string) $header;
            }
            if ($target === 'timestamp' && self::isTimestampHeader($normalized)) {
                return (string) $header;
            }
        }

        return null;
    }

    private static function storeAnswer(SurveySubmission $submission, SurveyQuestion $question, string $value): void
    {
        $singleChoiceOption = null;
        $answer = [
            'survey_submission_id' => $submission->id,
            'survey_question_id' => $question->id,
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_date' => null,
            'value_datetime' => null,
            'value_json' => null,
        ];

        if (in_array($question->type, ['radio', 'select'], true)) {
            $optionLabels = $question->options->pluck('label')->all();
            $noted = ChoiceNote::isEnabled((string) $question->type, (array) ($question->config ?? [])) ? ChoiceNote::split($value, $optionLabels) : null;
            $answer['value_json'] = filled($noted['note'] ?? null) ? ['note' => $noted['note']] : null;
            $optionIndex = self::suggestedChoiceIndex($noted['answer'] ?? $value, $optionLabels);
            $singleChoiceOption = $optionIndex === null ? null : $question->options->values()->get($optionIndex);
            $answer['value_text'] = $singleChoiceOption ? $singleChoiceOption->label : $value;
        } elseif (in_array($question->type, ['checkbox', 'checkbox_grid'], true)) {
            $choiceOptions = $question->type === 'checkbox'
                ? $question->options->pluck('label')->all()
                : collect($question->config['grid_columns'] ?? [])->pluck('label')->all();
            $normalizedValue = self::normalizeImportedAnswer($question->type, $value, $choiceOptions, (array) ($question->config ?? []));
            $parts = self::splitChoiceValue($normalizedValue ?? $value, $choiceOptions);
            $answer['value_json'] = $parts;
            $answer['value_text'] = implode(', ', $parts);
        } elseif ($question->type === 'multiple_grid') {
            $options = collect($question->config['grid_columns'] ?? [])->pluck('label')->all();
            $normalizedValue = self::normalizeImportedAnswer($question->type, $value, $options);
            $answer['value_text'] = $normalizedValue ?? $value;
        } elseif ($question->type === 'number' || $question->type === 'linear_scale' || $question->type === 'rating') {
            $numericValue = str_replace(',', '.', $value);
            if (is_numeric($numericValue)) {
                $answer['value_number'] = (float) $numericValue;
            } else {
                $answer['value_text'] = $value;
            }
        } elseif ($question->type === 'date') {
            $date = self::parseDate($value);
            if ($date) {
                $answer['value_date'] = $date->format('Y-m-d');
            } else {
                $answer['value_text'] = $value;
            }
        } elseif ($question->type === 'time') {
            $answer['value_text'] = $value;
        } else {
            $answer['value_text'] = $value;
        }

        $answerModel = $submission->answers()->create($answer);
        if ($singleChoiceOption) {
            $answerModel->options()->sync([$singleChoiceOption->id]);
        } elseif ($question->type === 'checkbox') {
            $parts = array_map(fn ($v) => self::normalize($v), $answer['value_json'] ?? []);
            $optionIds = $question->options->filter(fn ($option) => in_array(self::normalize($option->label), $parts, true))->pluck('id')->all();
            $answerModel->options()->sync($optionIds);
        }
    }

    /**
     * Pecah jawaban kotak centang Google Form ("A, B, C"). Pilihan yang dikenal dicocokkan lebih dulu
     * (terpanjang dahulu) agar pilihan yang mengandung koma tidak terpotong; sisa teks dipecah per koma.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    public static function splitChoiceValue(string $value, array $options): array
    {
        $collapse = static fn (string $text): string => trim((string) preg_replace('/\s+/u', ' ', $text));
        $remaining = $collapse($value);
        $found = [];

        $candidates = array_values(array_filter(array_map(static fn ($option): string => trim((string) $option), $options), static fn (string $option): bool => $option !== ''));
        usort($candidates, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        foreach ($candidates as $option) {
            $needle = $collapse($option);
            $position = mb_stripos($remaining, $needle);
            if ($position === false) {
                continue;
            }

            $found[$position] = $option;
            $remaining = mb_substr($remaining, 0, $position).str_repeat("\n", mb_strlen($needle)).mb_substr($remaining, $position + mb_strlen($needle));
        }
        ksort($found);

        $leftovers = array_filter(
            array_map('trim', preg_split('/\s*(?:,|;|\n)\s*/u', $remaining) ?: []),
            static fn (string $part): bool => $part !== '' && preg_match('/[\pL\pN]/u', $part) === 1,
        );

        return array_values([...array_values($found), ...array_values($leftovers)]);
    }

    public static function cleanImportedValue(string $source, string $value, array $cleaningRules): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $sourceRules = $cleaningRules[$source] ?? [];
        if (is_array($sourceRules) && array_key_exists($value, $sourceRules)) {
            $cleanedValue = $sourceRules[$value];
            if (! is_string($cleanedValue) || trim($cleanedValue) === '') {
                return null;
            }

            return trim($cleanedValue);
        }

        $ciRules = $cleaningRules['__ci__'][$source] ?? [];
        if (is_array($ciRules)) {
            $lowerVal = mb_strtolower($value);
            if (array_key_exists($lowerVal, $ciRules)) {
                $cleanedValue = $ciRules[$lowerVal];
                if (! is_string($cleanedValue) || trim($cleanedValue) === '') {
                    return null;
                }

                return trim($cleanedValue);
            }
        }

        return $value;
    }

    /**
     * Terapkan aturan penyeragaman metadata, pembersihan kolom, dan pengeditan sel langsung (spreadsheet cell overrides)
     * pada satu baris data sebelum diproses ke database.
     */
    public static function applyCleaningAndOverridesToRow(
        array $headers,
        array $row,
        int $rowNumber,
        array $cleaningRules,
    ): array {
        if ($cleaningRules === []) {
            return $row;
        }

        $rowCellOverrides = $cleaningRules['__cell_overrides__'][$rowNumber] ?? ($cleaningRules['__cell_overrides__'][(string) $rowNumber] ?? []);
        $ciByHeader = is_array($cleaningRules['__ci__'] ?? null) ? $cleaningRules['__ci__'] : [];

        foreach ($headers as $colIdx => $header) {
            $headerStr = (string) $header;
            if (is_array($rowCellOverrides) && array_key_exists($headerStr, $rowCellOverrides)) {
                $row[$colIdx] = trim((string) $rowCellOverrides[$headerStr]);

                continue;
            }

            $rawVal = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
            if ($rawVal === '') {
                continue;
            }

            if (isset($cleaningRules[$headerStr]) && is_array($cleaningRules[$headerStr]) && array_key_exists($rawVal, $cleaningRules[$headerStr])) {
                $row[$colIdx] = trim((string) $cleaningRules[$headerStr][$rawVal]);

                continue;
            }

            if (isset($ciByHeader[$headerStr]) && is_array($ciByHeader[$headerStr])) {
                $lowerVal = mb_strtolower($rawVal);
                if (array_key_exists($lowerVal, $ciByHeader[$headerStr])) {
                    $row[$colIdx] = trim((string) $ciByHeader[$headerStr][$lowerVal]);
                }
            }
        }

        return $row;
    }

    /**
     * Analisis & kelompokkan variasi penulisan pada kolom Metadata Utama
     * (Pelaksana Uji Kompetensi, Nama Pengawas Ujian, Lokasi Pelaksanaan, Tanggal Pelaksanaan, Asal Instansi, Fasilitator)
     * termasuk variasi huruf besar/kecil (misal: "Diponegoro" vs "DIPONEGORO") maupun kata kunci yang beririsan.
     */
    /**
     * Deteksi tahun dominan dari kolom Tanggal Pelaksanaan atau Timestamp pada baris file
     * untuk melengkapi tanggal singkat tanpa tahun (misal: "22Jan" -> "2026-01-22").
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private static function inferFallbackYearFromRows(array $headers, array $rows, string $detectedAudience = 'peserta'): ?int
    {
        $dateColIndices = [];
        foreach ($headers as $colIdx => $header) {
            $headerStr = (string) $header;
            $norm = self::normalize($headerStr);
            $metaTarget = self::metadataTargetForHeader($headerStr, $detectedAudience);
            if ($metaTarget === 'metadata:assessment_date' || self::isTimestampHeader($norm)) {
                $dateColIndices[] = $colIdx;
            }
        }

        foreach (array_slice($rows, 0, 50) as $rSample) {
            foreach ($dateColIndices as $cIdx) {
                $cellVal = (string) ($rSample[$cIdx] ?? '');
                if (preg_match('/\b(20[2-3]\d)\b/', $cellVal, $ym) === 1) {
                    return (int) $ym[1];
                }
            }
            foreach ($rSample as $cellSample) {
                if (preg_match('/\b(20[2-3]\d)\b/', (string) $cellSample, $ym) === 1) {
                    return (int) $ym[1];
                }
            }
        }

        return (int) now()->format('Y');
    }

    public static function extractMetadataCleaningProfiles(
        string $path,
        string $disk = 'local',
        ?string $audience = null,
        array $metadataReplacements = [],
        array $cellOverrides = [],
    ): array {
        $data = SurveyFormImportService::readData($path, $disk);
        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];
        if ($headers === [] || $rows === []) {
            return [];
        }

        $detectedAudience = $audience ?: self::detectAudienceFromHeaders($headers, basename($path)) ?: 'peserta';
        $metaColumns = [];

        $metaMetaDefinitions = [
            'metadata:pelaksana' => ['label' => 'Pelaksana Uji Kompetensi', 'icon' => '🏛️', 'priority' => 1, 'key' => 'pelaksana'],
            'metadata:execution_type' => ['label' => 'Data Pelaksanaan Ujian', 'icon' => '🏛️', 'priority' => 1, 'key' => 'execution_type'],
            'metadata:main_proctor' => ['label' => 'Nama Pengawas Ujian', 'icon' => '👤', 'priority' => 2, 'key' => 'main_proctor'],
            'metadata:assessment_date' => ['label' => 'Tanggal Pelaksanaan', 'icon' => '📅', 'priority' => 3, 'key' => 'assessment_date'],
            'metadata:location' => ['label' => 'Lokasi Pelaksanaan (TUK)', 'icon' => '📍', 'priority' => 4, 'key' => 'location'],
            'metadata:institution' => ['label' => 'Asal Instansi', 'icon' => '🏢', 'priority' => 5, 'key' => 'institution'],
            'metadata:facilitator' => ['label' => 'Pengajar / Fasilitator', 'icon' => '🎓', 'priority' => 6, 'key' => 'facilitator'],
            'respondent_name' => ['label' => 'Nama Responden & Gelar', 'icon' => '🪪', 'priority' => 7, 'key' => 'respondent_name'],
        ];

        $fallbackYear = self::inferFallbackYearFromRows($headers, $rows, $detectedAudience);

        foreach ($headers as $colIdx => $header) {
            $headerStr = (string) $header;
            $metaTarget = self::metadataTargetForHeader($headerStr, $detectedAudience);
            $normHeader = self::normalize($headerStr);

            if ($metaTarget === null && $detectedAudience === 'pengawas' && self::isNameHeader($normHeader, 'pengawas')) {
                $metaTarget = 'metadata:main_proctor';
            } elseif ($metaTarget === null && self::isNameHeader($normHeader, $detectedAudience)) {
                $metaTarget = 'respondent_name';
            }

            if ($metaTarget === null || ! isset($metaMetaDefinitions[$metaTarget])) {
                continue;
            }

            $def = $metaMetaDefinitions[$metaTarget];
            $metaColumns[] = [
                'col_index' => $colIdx,
                'source' => $headerStr,
                'target' => $metaTarget,
                'meta_key' => $def['key'],
                'label' => $def['label'],
                'icon' => $def['icon'],
                'priority' => $def['priority'],
            ];
        }

        usort($metaColumns, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        $stopwords = [
            'universitas', 'institut', 'politeknik', 'sekolah', 'tinggi', 'dinas', 'badan', 'kementerian',
            'balai', 'diklat', 'aparatur', 'pusdiklat', 'bpsdmd', 'bkpsdm', 'bpsdm', 'pemerintah', 'provinsi',
            'kabupaten', 'kota', 'daerah', 'pusat', 'ujian', 'khusus', 'satu', 'instansi', 'sertifikasi',
            'kompetensi', 'pengadaan', 'barang', 'jasa', 'tahun', 'ruang', 'gedung', 'kampus', 'kantor',
            'lembaga', 'nasional', 'indonesia', 'yayasan', 'perkumpulan', 'asosiasi', 'profesi',
        ];

        $profiles = [];
        foreach ($metaColumns as $col) {
            $colIdx = $col['col_index'];
            $source = $col['source'];
            $metaKey = $col['meta_key'];

            $rawCounts = [];
            $filledRows = 0;
            $emptyRows = 0;

            foreach ($rows as $rIdx => $row) {
                $rowNum = $rIdx + 2;
                $rawVal = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                if (isset($cellOverrides[$rowNum][$source])) {
                    $rawVal = trim((string) $cellOverrides[$rowNum][$source]);
                } elseif (isset($cellOverrides[(string) $rowNum][$source])) {
                    $rawVal = trim((string) $cellOverrides[(string) $rowNum][$source]);
                }

                if ($rawVal === '' || in_array($rawVal, ['-', '—', '–'], true)) {
                    $emptyRows++;

                    continue;
                }

                $filledRows++;
                if (! isset($rawCounts[$rawVal])) {
                    $rawCounts[$rawVal] = 0;
                }
                $rawCounts[$rawVal]++;
            }

            arsort($rawCounts);

            $distinctItems = [];
            $modifiedItems = [];
            $caseClusters = [];
            $tokenClusters = [];
            $variationRowCount = 0;
            $modifiedRowCount = 0;

            foreach ($rawCounts as $rawVal => $count) {
                $rawStr = (string) $rawVal;
                $suggested = match ($metaKey) {
                    'pelaksana', 'execution_type', 'institution', 'location' => self::normalizeOrganizerName($rawStr),
                    'main_proctor', 'facilitator', 'respondent_name' => self::normalizeRespondentName($rawStr),
                    'assessment_date' => self::parseDate($rawStr, $fallbackYear)?->format('Y-m-d') ?? $rawStr,
                    default => $rawStr,
                };
                if ($suggested === '') {
                    $suggested = $rawStr;
                }

                $currentTarget = array_key_exists($rawStr, $metadataReplacements[$source] ?? [])
                    ? trim((string) $metadataReplacements[$source][$rawStr])
                    : $rawStr;

                $isModified = ($currentTarget !== $rawStr);
                if ($isModified) {
                    $modifiedRowCount += $count;
                }

                $effectiveStandard = $isModified ? $currentTarget : $suggested;
                $needsCaseFix = ($rawStr !== $suggested && ! $isModified);
                if ($needsCaseFix) {
                    $variationRowCount += $count;
                }

                $clusterKey = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $suggested)));
                $caseClusters[$clusterKey]['standard'] = $caseClusters[$clusterKey]['standard'] ?? $suggested;
                $caseClusters[$clusterKey]['variants'][$rawStr] = $count;
                $caseClusters[$clusterKey]['total'] = ($caseClusters[$clusterKey]['total'] ?? 0) + $count;

                // Ekstrak kata kunci penting (>= 4 huruf, bukan stopword) untuk mendeteksi irisan nama pelaksana/pengawas (misal: "Diponegoro" vs "Universitas Diponegoro")
                if (! in_array($metaKey, ['assessment_date', 'respondent_name'], true)) {
                    $words = preg_split('/[^a-zA-Z0-9]+/u', mb_strtolower($rawStr), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    foreach ($words as $w) {
                        if (mb_strlen($w) >= 4 && ! in_array($w, $stopwords, true) && ! ctype_digit($w)) {
                            $tokenClusters[$w][$rawStr] = $count;
                        }
                    }
                }

                $itemData = [
                    'raw' => $rawStr,
                    'count' => $count,
                    'suggested' => $suggested,
                    'current_target' => $currentTarget,
                    'is_modified' => $isModified,
                    'needs_standardization' => $needsCaseFix,
                    'effective' => $effectiveStandard,
                ];
                $distinctItems[] = $itemData;
                if ($isModified) {
                    $modifiedItems[] = $itemData;
                }
            }

            // Kumpulkan grup variasi & pilihan kandidat nama kesatuan
            $smartGroups = [];
            foreach ($caseClusters as $cKey => $cData) {
                $variants = $cData['variants'];
                $standard = (string) $cData['standard'];
                if (count($variants) > 1 || (string) array_key_first($variants) !== $standard) {
                    $currentTargetsForGroup = [];
                    foreach (array_keys($variants) as $vRaw) {
                        $vRawStr = (string) $vRaw;
                        $currentTargetsForGroup[] = array_key_exists($vRawStr, $metadataReplacements[$source] ?? [])
                            ? trim((string) $metadataReplacements[$source][$vRawStr])
                            : $vRawStr;
                    }
                    $uniqueCurrent = array_values(array_unique($currentTargetsForGroup));
                    $currentUnified = count($uniqueCurrent) === 1 ? $uniqueCurrent[0] : null;
                    $candidates = array_values(array_unique(array_filter(array_merge([$standard], array_keys($variants)))));

                    $smartGroups['case:'.$cKey] = [
                        'type' => count($variants) > 1 ? 'case' : 'format',
                        'keyword' => $standard,
                        'recommended' => $standard,
                        'candidates' => array_slice($candidates, 0, 5),
                        'current_unified' => $currentUnified,
                        'variants' => $variants,
                        'total_rows' => $cData['total'],
                    ];
                }
            }

            foreach ($tokenClusters as $token => $variantsMap) {
                if (count($variantsMap) > 1) {
                    $normKeys = array_unique(array_map(static fn ($k): string => mb_strtolower(trim((string) $k)), array_keys($variantsMap)));
                    if (count($normKeys) > 1) {
                        $normalizedCandidates = [];
                        foreach (array_keys($variantsMap) as $vRaw) {
                            $vRawStr = (string) $vRaw;
                            $normCand = match ($metaKey) {
                                'pelaksana', 'execution_type', 'institution', 'location' => self::normalizeOrganizerName($vRawStr),
                                'main_proctor', 'facilitator' => self::normalizeRespondentName($vRawStr),
                                default => $vRawStr,
                            };
                            if ($normCand !== '') {
                                $normalizedCandidates[] = $normCand;
                            }
                        }
                        // Urutkan kandidat sehingga nama yang lebih lengkap/deskriptif (misal "Universitas Diponegoro") juga tersedia berdampingan dengan yang populer
                        $candidates = array_values(array_unique($normalizedCandidates));
                        usort($candidates, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
                        $recommended = $candidates[0] ?? Str::title($token);

                        $currentTargetsForGroup = [];
                        foreach (array_keys($variantsMap) as $vRaw) {
                            $vRawStr = (string) $vRaw;
                            $currentTargetsForGroup[] = array_key_exists($vRawStr, $metadataReplacements[$source] ?? [])
                                ? trim((string) $metadataReplacements[$source][$vRawStr])
                                : $vRawStr;
                        }
                        $uniqueCurrent = array_values(array_unique($currentTargetsForGroup));
                        $currentUnified = count($uniqueCurrent) === 1 ? $uniqueCurrent[0] : null;

                        $smartGroups['token:'.$token] = [
                            'type' => 'keyword',
                            'keyword' => self::normalizeOrganizerName($token) ?: Str::title($token),
                            'recommended' => $recommended,
                            'candidates' => array_slice($candidates, 0, 6),
                            'current_unified' => $currentUnified,
                            'variants' => $variantsMap,
                            'total_rows' => array_sum($variantsMap),
                        ];
                    }
                }
            }

            $profiles[] = [
                'col_index' => $colIdx,
                'source' => $source,
                'target' => $col['target'],
                'meta_key' => $metaKey,
                'label' => $col['label'],
                'icon' => $col['icon'],
                'filled_rows' => $filledRows,
                'empty_rows' => $emptyRows,
                'distinct_count' => count($distinctItems),
                'modified_count' => count($modifiedItems),
                'modified_row_count' => $modifiedRowCount,
                'variation_row_count' => $variationRowCount,
                'smart_groups' => array_values($smartGroups),
                'values' => array_slice($distinctItems, 0, 80),
                'modified_values' => array_slice($modifiedItems, 0, 80),
            ];
        }

        return $profiles;
    }

    /**
     * Generate otomatis seluruh peta perbaikan metadata & nama responden (Auto-Correct):
     * - Menyeragamkan singkatan resmi (IAPI, LKPP, LPKN, TNI AU, TNI AD, TNI AL, dll.) & Title Case
     * - Menyeragamkan singkatan gelar akademik/profesi (S.E., S.Kom., M.M., M.T., Dr., Ir., dll.)
     * - Menyeragamkan seluruh format tanggal (termasuk 22Jan, 22-Jan-26, dll.) ke YYYY-MM-DD
     * - Menyatukan kelompok nama pelaksana/pengawas yang memiliki kata kunci sama ke kandidat utama
     */
    public static function generateAutoMetadataReplacements(
        string $path,
        string $disk = 'local',
        ?string $audience = null,
        array $existingReplacements = [],
    ): array {
        $profiles = self::extractMetadataCleaningProfiles($path, $disk, $audience, $existingReplacements, []);
        $replacements = $existingReplacements;

        foreach ($profiles as $prof) {
            $header = (string) ($prof['source'] ?? '');
            $metaKey = (string) ($prof['meta_key'] ?? '');
            if ($header === '') {
                continue;
            }

            // 1. Terapkan standarisasi format / ejaan / singkatan / gelar / tanggal pada setiap nilai unik
            foreach ($prof['values'] ?? [] as $item) {
                $raw = (string) ($item['raw'] ?? '');
                $suggested = (string) ($item['suggested'] ?? '');
                if ($raw !== '' && $suggested !== '' && $raw !== $suggested) {
                    $replacements[$header][$raw] = $suggested;
                }
            }

            // 2. Untuk kolom Pelaksana, Pengawas, Instansi, dan Lokasi: satukan kelompok nama yang sama (case/keyword cluster)
            if (in_array($metaKey, ['pelaksana', 'execution_type', 'main_proctor', 'institution', 'location'], true)) {
                foreach ($prof['smart_groups'] ?? [] as $grp) {
                    $recommended = trim((string) ($grp['recommended'] ?? ''));
                    if ($recommended === '') {
                        continue;
                    }
                    foreach (array_keys($grp['variants'] ?? []) as $rawVariant) {
                        $rawVarStr = (string) $rawVariant;
                        if ($rawVarStr !== '' && $rawVarStr !== $recommended) {
                            $replacements[$header][$rawVarStr] = $recommended;
                        }
                    }
                }
            }
        }

        return $replacements;
    }

    /**
     * Ambil potongan baris spreadsheet interaktif (dengan paginasi, filter kolom metadata/semua, filter baris variasi/diedit,
     * dan pencarian kata kunci) untuk diedit langsung di tab Pembersihan Data maupun Preview.
     */
    public static function getInteractiveSpreadsheetSlice(
        string $path,
        string $disk = 'local',
        int $page = 1,
        int $perPage = 15,
        string $columnScope = 'all',
        string $rowScope = 'all',
        string $search = '',
        ?string $audience = null,
        array $compiledCleaningRules = [],
        array $cleaningProfiles = [],
    ): array {
        $data = SurveyFormImportService::readData($path, $disk);
        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];
        $detectedAudience = $audience ?: self::detectAudienceFromHeaders($headers, basename($path)) ?: 'peserta';

        $profilesByHeader = [];
        foreach ($cleaningProfiles as $prof) {
            $src = (string) ($prof['source'] ?? '');
            if ($src !== '') {
                $profilesByHeader[$src] = $prof;
            }
        }

        $columnMeta = [];
        $visibleColIndices = [];
        $fallbackYear = self::inferFallbackYearFromRows($headers, $rows, $detectedAudience);

        foreach ($headers as $colIdx => $header) {
            $headerStr = (string) $header;
            $norm = self::normalize($headerStr);
            $metaTarget = self::metadataTargetForHeader($headerStr, $detectedAudience);
            if ($metaTarget === null && $detectedAudience === 'pengawas' && self::isNameHeader($norm, 'pengawas')) {
                $metaTarget = 'metadata:main_proctor';
            } elseif ($metaTarget === null && self::isNameHeader($norm, $detectedAudience)) {
                $metaTarget = 'metadata:respondent_name';
            }

            $isIdentity = self::isTimestampHeader($norm) || self::isNameHeader($norm, $detectedAudience) || self::isEmailHeader($norm);
            $isMetadata = $metaTarget !== null;
            $metaKey = $isMetadata ? Str::after($metaTarget, 'metadata:') : null;

            $badgeLabel = match ($metaKey) {
                'pelaksana', 'execution_type' => '🏛️ Pelaksana',
                'main_proctor' => '👤 Pengawas',
                'respondent_name' => '👤 Nama & Gelar',
                'assessment_date' => '📅 Tgl Ujian',
                'location' => '📍 Lokasi',
                'institution' => '🏢 Instansi',
                'facilitator' => '🎓 Fasilitator',
                'identity_number' => '🪪 NIK/NIP',
                'issue_notes', 'issue_proctor' => '⚠️ Kendala',
                default => $isIdentity ? '👤 Identitas' : '📋 Pertanyaan',
            };

            $hasQuestionIssue = isset($profilesByHeader[$headerStr]) && ! ($profilesByHeader[$headerStr]['is_all_valid'] ?? true);

            $columnMeta[$colIdx] = [
                'index' => $colIdx,
                'letter' => self::columnLetterFromNumber($colIdx + 1),
                'header' => $headerStr,
                'is_metadata' => $isMetadata,
                'is_identity' => $isIdentity,
                'meta_key' => $metaKey,
                'badge' => $badgeLabel,
                'has_question_issue' => $hasQuestionIssue,
            ];

            if ($columnScope === 'metadata') {
                if ($isMetadata || $isIdentity) {
                    $visibleColIndices[] = $colIdx;
                }
            } elseif ($columnScope === 'priority') {
                if ($isMetadata || $isIdentity || $hasQuestionIssue) {
                    $visibleColIndices[] = $colIdx;
                }
            } else {
                $visibleColIndices[] = $colIdx;
            }
        }

        if ($visibleColIndices === []) {
            $visibleColIndices = array_keys($headers);
        }

        $cellOverrides = is_array($compiledCleaningRules['__cell_overrides__'] ?? null) ? $compiledCleaningRules['__cell_overrides__'] : [];
        $ciByHeader = is_array($compiledCleaningRules['__ci__'] ?? null) ? $compiledCleaningRules['__ci__'] : [];
        $qLower = mb_strtolower(trim($search));

        $filteredRows = [];
        $totalEditedCells = 0;
        $totalVariationRows = 0;
        $totalEditedRows = 0;

        foreach ($rows as $rIdx => $row) {
            $rowNumber = $rIdx + 2;
            $rowOverrides = $cellOverrides[$rowNumber] ?? ($cellOverrides[(string) $rowNumber] ?? []);
            $rowCells = [];
            $rowHasVariation = false;
            $rowHasEdit = false;
            $rowMatchesSearch = ($qLower === '' || ('#'.$rowNumber) === $qLower || (string) $rowNumber === $qLower);

            foreach ($headers as $colIdx => $header) {
                $headerStr = (string) $header;
                $rawVal = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                $effectiveVal = $rawVal;
                $isCellOverride = false;

                if (is_array($rowOverrides) && array_key_exists($headerStr, $rowOverrides)) {
                    $effectiveVal = trim((string) $rowOverrides[$headerStr]);
                    $isCellOverride = true;
                } elseif ($rawVal !== '') {
                    if (isset($compiledCleaningRules[$headerStr]) && is_array($compiledCleaningRules[$headerStr]) && array_key_exists($rawVal, $compiledCleaningRules[$headerStr])) {
                        $effectiveVal = trim((string) $compiledCleaningRules[$headerStr][$rawVal]);
                    } elseif (isset($ciByHeader[$headerStr]) && is_array($ciByHeader[$headerStr])) {
                        $lowerVal = mb_strtolower($rawVal);
                        if (array_key_exists($lowerVal, $ciByHeader[$headerStr])) {
                            $effectiveVal = trim((string) $ciByHeader[$headerStr][$lowerVal]);
                        }
                    }
                }

                $isEdited = ($effectiveVal !== $rawVal);
                if ($isEdited) {
                    $rowHasEdit = true;
                    $totalEditedCells++;
                }

                $metaKey = $columnMeta[$colIdx]['meta_key'] ?? null;
                $suggested = $effectiveVal;
                $hasVariation = false;

                if ($effectiveVal !== '' && ! in_array($effectiveVal, ['-', '—', '–'], true)) {
                    if (in_array($metaKey, ['pelaksana', 'execution_type', 'institution', 'location'], true)) {
                        $suggested = self::normalizeOrganizerName($effectiveVal);
                        if ($suggested !== '' && $suggested !== $effectiveVal) {
                            $hasVariation = true;
                        }
                    } elseif (in_array($metaKey, ['main_proctor', 'facilitator'], true)) {
                        $suggested = self::normalizeProctorName($effectiveVal);
                        if ($suggested !== '' && $suggested !== $effectiveVal) {
                            $hasVariation = true;
                        }
                    } elseif ($metaKey === 'respondent_name') {
                        $suggested = self::normalizeRespondentName($effectiveVal);
                        if ($suggested !== '' && $suggested !== $effectiveVal) {
                            $hasVariation = true;
                        }
                    } elseif ($metaKey === 'assessment_date') {
                        $parsed = self::parseDate($effectiveVal, $fallbackYear);
                        if ($parsed) {
                            $suggested = $parsed->format('Y-m-d');
                            if ($suggested !== $effectiveVal) {
                                $hasVariation = true;
                            }
                        } else {
                            $hasVariation = true;
                        }
                    } elseif (isset($profilesByHeader[$headerStr])) {
                        $qProf = $profilesByHeader[$headerStr];
                        if (! self::isValidImportedAnswer((string) ($qProf['type'] ?? 'text'), $effectiveVal, $qProf['options'] ?? [], $qProf['config'] ?? [])) {
                            $hasVariation = true;
                        }
                    }
                }

                if ($hasVariation) {
                    $rowHasVariation = true;
                }

                if (! $rowMatchesSearch && $qLower !== '') {
                    if (str_contains(mb_strtolower($rawVal), $qLower) || str_contains(mb_strtolower($effectiveVal), $qLower)) {
                        $rowMatchesSearch = true;
                    }
                }

                if (in_array($colIdx, $visibleColIndices, true)) {
                    $rowCells[$colIdx] = [
                        'raw' => $rawVal,
                        'value' => $effectiveVal,
                        'suggested' => $suggested,
                        'is_edited' => $isEdited,
                        'is_cell_override' => $isCellOverride,
                        'has_variation' => $hasVariation,
                    ];
                }
            }

            if ($rowHasVariation) {
                $totalVariationRows++;
            }
            if ($rowHasEdit) {
                $totalEditedRows++;
            }

            if (! $rowMatchesSearch) {
                continue;
            }
            if ($rowScope === 'variations' && ! $rowHasVariation) {
                continue;
            }
            if ($rowScope === 'edited' && ! $rowHasEdit) {
                continue;
            }

            $filteredRows[] = [
                'row_number' => $rowNumber,
                'has_variation' => $rowHasVariation,
                'has_edit' => $rowHasEdit,
                'cells' => $rowCells,
            ];
        }

        $totalMatches = count($filteredRows);
        $perPage = max(5, min(100, $perPage));
        $lastPage = max(1, (int) ceil($totalMatches / $perPage));
        $page = max(1, min($page, $lastPage));
        $offset = ($page - 1) * $perPage;
        $slicedRows = array_slice($filteredRows, $offset, $perPage);

        $visibleColumns = [];
        foreach ($visibleColIndices as $cIdx) {
            if (isset($columnMeta[$cIdx])) {
                $visibleColumns[] = $columnMeta[$cIdx];
            }
        }

        return [
            'columns' => $visibleColumns,
            'all_columns_count' => count($headers),
            'visible_columns_count' => count($visibleColumns),
            'rows' => $slicedRows,
            'total_rows' => count($rows),
            'total_matches' => $totalMatches,
            'variation_rows_count' => $totalVariationRows,
            'edited_rows_count' => $totalEditedRows,
            'edited_cells_count' => $totalEditedCells,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ];
    }

    private static function columnLetterFromNumber(int $number): string
    {
        $letters = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters ?: 'A';
    }

    private static function rowAsAssoc(array $headers, array $row): array
    {
        $out = [];
        foreach ($headers as $i => $header) {
            $out[$header] = $row[$i] ?? '';
        }

        return $out;
    }

    private static function mappedValue(array $headers, array $row, $mapping, string $target): string
    {
        foreach ($mapping as $source => $map) {
            if (($map['target'] ?? null) === $target) {
                $value = self::valueForHeader($headers, $row, (string) $source);
                if ($value !== '' && ! in_array($value, ['-', '—', '–'], true)) {
                    return $value;
                }
            }
        }

        return '';
    }

    private static function valueForHeader(array $headers, array $row, string $header): string
    {
        $index = array_search($header, $headers, true);

        return $index === false ? '' : trim((string) ($row[$index] ?? ''));
    }

    private static function parseDateTime(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value > 20000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value))->addSeconds((int) round(((float) $value - floor((float) $value)) * 86400));
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    public static function parseDate(string $value, ?int $fallbackYear = null): ?Carbon
    {
        $value = trim($value);
        if ($value === '' || in_array($value, ['-', '—', '–', '.'], true)) {
            return null;
        }

        // --- Step 1: Remove day-name prefix (original case, before lowercasing) ---
        // e.g. "Senin, 22 Januari 2026" → "22 Januari 2026", "Tgl 22 Jan" → "22 Jan"
        $afterDayPrefix = (string) preg_replace(
            '/^(?:hari\s+)?(?:senin|selasa|rabu|kamis|jum\'?at|sabtu|minggu|ahad)?[\s,\-\.]*(?:tanggal|tgl\.?)?\s*/iu',
            '',
            $value,
        );

        // --- Step 2: Normalisasi pra-pesan: strip time suffix, parenthetical, underscore, collapse spaces ---
        // Work on the value after day-prefix removal, lowercased
        $cleaned = strtolower($afterDayPrefix);
        // 2a) Remove time suffixes: "pukul", "jam", "WIB", and patterns like "08:00", "08.00", "08:00:00"
        $cleaned = (string) preg_replace(
            '/\b(pukul|jam|wib)\b\s*/i',
            '',
            $cleaned,
        );
        $cleaned = (string) preg_replace(
            '/\b\d{1,2}[:\.]\d{2}(?::\d{2})?\b\s*/',
            '',
            $cleaned,
        );
        // 2b) Remove parenthetical content like "(Senin)", "(hari)" - already removed day-prefix but keep for safety
        $cleaned = (string) preg_replace(
            '/\s*\([^)]*\)\s*/',
            ' ',
            $cleaned,
        );
        // 2c) Convert underscore to space (handles "22_01_2026")
        $cleaned = str_replace('_', ' ', $cleaned);
        // 2d) Collapse multiple spaces
        $cleaned = (string) preg_replace('/\s+/', ' ', $cleaned);
        $cleaned = trim($cleaned);
        if ($cleaned === '') {
            $cleaned = strtolower($value);
        }

        // Excel serial date (e.g. 45231)
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 100000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value));
        }

        $normalizeYear = static function (?string $rawYr) use ($fallbackYear): int {
            if ($rawYr === null || trim($rawYr) === '') {
                return $fallbackYear ?? (int) date('Y');
            }
            $rawYr = ltrim(trim($rawYr), "'’");
            $yr = (int) $rawYr;
            if (strlen($rawYr) <= 2 || $yr < 100) {
                return ($yr < 70) ? (2000 + $yr) : (1900 + $yr);
            }
            if ($yr < 1970 || $yr > 2099) {
                if (preg_match('/^(?:00?|02|29)(\d{2})$/', $rawYr, $yrM) === 1) {
                    return 2000 + (int) $yrM[1];
                }
            }

            return $yr;
        };

        // Standard DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY, DD/MM/YY, atau MM/DD/YYYY (US fallback)
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})$/', $cleaned, $matches) === 1) {
            $first = (int) $matches[1];
            $second = (int) $matches[2];
            $year = $normalizeYear($matches[3]);
            if (checkdate($second, $first, $year)) {
                return Carbon::create($year, $second, $first)->startOfDay();
            }
            // Fallback bila format AS MM/DD/YYYY (contoh: 01/26/2026)
            if (checkdate($first, $second, $year)) {
                return Carbon::create($year, $first, $second)->startOfDay();
            }
        }

        // Space-separated: DD MM YYYY atau YYYY MM DD (misal: "22 01 2026", "2026 01 22")
        if (preg_match('/^(\d{1,2})\s+(\d{1,2})\s+(\d{2,4})$/', $cleaned, $matches) === 1) {
            $first = (int) $matches[1];
            $second = (int) $matches[2];
            $year = $normalizeYear($matches[3]);
            // Coba DD MM YYYY dulu
            if (checkdate($second, $first, $year)) {
                return Carbon::create($year, $second, $first)->startOfDay();
            }
            // Fallback YYYY MM DD
            if (checkdate($first, $second, $year)) {
                return Carbon::create($year, $first, $second)->startOfDay();
            }
        }

        // Space-separated year-first: YYYY MM DD (misal: "2026 01 22")
        if (preg_match('/^(\d{4})\s+(\d{1,2})\s+(\d{1,2})$/', $cleaned, $matches) === 1) {
            $year = $normalizeYear($matches[1]);
            $month = (int) $matches[2];
            $day = (int) $matches[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day)->startOfDay();
            }
        }

        // Standard YYYY-MM-DD or YYYY/MM/DD
        if (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/', $cleaned, $matches) === 1) {
            $year = $normalizeYear($matches[1]);
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day)->startOfDay();
            }
        }

        // Kamus nama & singkatan bulan Indonesia / Inggris (termasuk singkatan umum seperti agt, agst, peb, nop)
        $monthMap = [
            'januari' => 1, 'jan' => 1, 'january' => 1,
            'februari' => 2, 'pebruari' => 2, 'feb' => 2, 'peb' => 2, 'february' => 2,
            'maret' => 3, 'mar' => 3, 'mrt' => 3, 'march' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'jun' => 6, 'june' => 6,
            'juli' => 7, 'jul' => 7, 'july' => 7,
            'agustus' => 8, 'ags' => 8, 'agst' => 8, 'agt' => 8, 'agu' => 8, 'aug' => 8, 'august' => 8,
            'september' => 9, 'sep' => 9, 'sept' => 9,
            'oktober' => 10, 'okt' => 10, 'oct' => 10, 'october' => 10,
            'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
            'desember' => 12, 'des' => 12, 'dec' => 12, 'december' => 12,
        ];

        // Pola 1: Tanggal + Nama/Singkatan Bulan (dengan atau TANPA spasi, misal: "22Jan", "22Jan2026", "22-Jan-26", "17 Mei 2025")
        if (preg_match('/^(\d{1,2})(?:st|nd|rd|th)?[\s\/\-\.,]*([a-zA-Z]{3,10})\.?[\s\/\-\.,\']*(\d{2,4})?$/u', $cleaned, $m) === 1) {
            $mLower = strtolower($m[2]);
            if (isset($monthMap[$mLower])) {
                $day = (int) $m[1];
                $month = $monthMap[$mLower];
                $year = $normalizeYear($m[3] ?? null);
                if (checkdate($month, $day, $year)) {
                    return Carbon::create($year, $month, $day)->startOfDay();
                }
            }
        }

        // Pola 2: Nama/Singkatan Bulan + Tanggal + Tahun (misal: "Jan 22, 2026", "Jan22 2026", "Jan22")
        if (preg_match('/^([a-zA-Z]{3,10})\.?[\s\/\-\.,]*(\d{1,2})(?:st|nd|rd|th)?[\s\/\-\.,\']*(\d{2,4})?$/u', $cleaned, $m) === 1) {
            $mLower = strtolower($m[1]);
            if (isset($monthMap[$mLower])) {
                $day = (int) $m[2];
                $month = $monthMap[$mLower];
                $year = $normalizeYear($m[3] ?? null);
                if (checkdate($month, $day, $year)) {
                    return Carbon::create($year, $month, $day)->startOfDay();
                }
            }
        }

        // Pola 3: Tahun + Nama/Singkatan Bulan + Tanggal (misal: "2026Jan22", "2026-Jan-22")
        if (preg_match('/^(\d{4})[\s\/\-\.,]*([a-zA-Z]{3,10})\.?[\s\/\-\.,]*(\d{1,2})$/u', $cleaned, $m) === 1) {
            $mLower = strtolower($m[2]);
            if (isset($monthMap[$mLower])) {
                $year = $normalizeYear($m[1]);
                $month = $monthMap[$mLower];
                $day = (int) $m[3];
                if (checkdate($month, $day, $year)) {
                    return Carbon::create($year, $month, $day)->startOfDay();
                }
            }
        }

        try {
            return Carbon::parse($cleaned);
        } catch (Throwable) {
            return null;
        }
    }

    public static function detectDateFormat(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 100000) {
            return 'Excel Serial Date';
        }

        // Buang penanda waktu / keterangan dalam kurung agar format tetap terdeteksi
        $value = trim((string) preg_replace(
            ['/\b(pukul|jam|wib)\b\s*/i', '/\b\d{1,2}[:\.]\d{2}(?::\d{2})?\b\s*/', '/\s*\([^)]*\)\s*/'],
            ['', '', ' '],
            $value,
        ));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return 'YYYY-MM-DD (ISO)';
        }

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}$/', $value)) {
            return 'DD/MM/YYYY';
        }

        if (preg_match('/^\d{1,2}-\d{1,2}-\d{2,4}$/', $value)) {
            return 'DD-MM-YYYY';
        }

        if (preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $value)) {
            return 'YYYY/MM/DD';
        }

        if (preg_match('/^\d{1,2}[\s_]\d{1,2}[\s_]\d{2,4}$/', $value)) {
            return 'DD MM YYYY (pemisah spasi)';
        }

        if (preg_match('/^\d{4}[\s_]\d{1,2}[\s_]\d{1,2}$/', $value)) {
            return 'YYYY MM DD (pemisah spasi)';
        }

        if (preg_match('/^\d{1,2}[a-zA-Z]{3,10}\d{0,4}$/u', $value)) {
            return 'Tanggal Singkat Tanpa Spasi (misal: 22Jan)';
        }

        if (preg_match('/^\d{1,2}[\s\/\-\.][a-zA-Z]+[\s\/\-\.]*\d{0,4}$/u', $value)) {
            return 'DD Bulan YYYY';
        }

        return null;
    }

    /**
     * Standarisasi Nama Lengkap Responden / Pengawas / Fasilitator:
     * - Setiap kata nama diawali huruf kapital (Title Case, misal: "eva nurdinna" -> "Eva Nurdinna").
     * - Singkatan gelar depan (Prof., Dr., dr., drg., Ir., Drs., Dra., H., Hj., Ns., Apt., dll.) dan
     *   gelar akademik/profesi belakang (S.E., S.H., S.T., S.Kom., S.Si., S.Sos., S.Pd., S.Psi., M.M., M.T., M.Si., Ph.D., A.Md., IPM, dll.)
     *   diformat dengan huruf besar-kecil dan tanda titik sesuai kaidah EYD/PUEBI.
     */
    public static function normalizeRespondentName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '' || in_array($name, ['-', '—', '–', '.'], true)) {
            return '';
        }

        $prefixTitles = [
            'prof. dr.' => 'Prof. Dr.',
            'prof' => 'Prof.', 'prof.' => 'Prof.',
            'dr' => 'Dr.', 'dr.' => 'Dr.', 'drg' => 'drg.', 'drg.' => 'drg.', 'drh' => 'drh.', 'drh.' => 'drh.',
            'ir' => 'Ir.', 'ir.' => 'Ir.',
            'drs' => 'Drs.', 'drs.' => 'Drs.', 'dra' => 'Dra.', 'dra.' => 'Dra.',
            'h' => 'H.', 'h.' => 'H.', 'hj' => 'Hj.', 'hj.' => 'Hj.',
            'kh' => 'K.H.', 'kh.' => 'K.H.', 'k.h' => 'K.H.', 'k.h.' => 'K.H.',
            'ns' => 'Ns.', 'ns.' => 'Ns.', 'apt' => 'Apt.', 'apt.' => 'Apt.',
            'r.' => 'R.', 'r.a.' => 'R.A.', 'r.a' => 'R.A.', 'tb.' => 'Tb.', 'tb' => 'Tb.',
            'akbp' => 'AKBP', 'kombes' => 'Kombes', 'kompol' => 'Kompol', 'akp' => 'AKP',
            'iptu' => 'Iptu', 'ipda' => 'Ipda', 'aipda' => 'Aipda', 'aiptu' => 'Aiptu',
            'bripka' => 'Bripka', 'brigadir' => 'Brigadir', 'briptu' => 'Briptu', 'bripda' => 'Bripda',
            'brigjen' => 'Brigjen', 'mayjen' => 'Mayjen', 'letjen' => 'Letjen', 'jenderal' => 'Jenderal',
            'kolonel' => 'Kolonel', 'letkol' => 'Letkol', 'mayor' => 'Mayor', 'kapten' => 'Kapten',
            'lettu' => 'Lettu', 'letda' => 'Letda',
        ];

        $suffixTitles = [
            'se' => 'S.E.', 'sh' => 'S.H.', 'st' => 'S.T.', 'sp' => 'S.P.', 'ss' => 'S.S.',
            'mm' => 'M.M.', 'mh' => 'M.H.', 'mt' => 'M.T.', 'mp' => 'M.P.', 'ms' => 'M.S.', 'ma' => 'M.A.',
            'skom' => 'S.Kom.', 'mkom' => 'M.Kom.',
            'ssi' => 'S.Si.', 'msi' => 'M.Si.',
            'ssos' => 'S.Sos.', 'msos' => 'M.Sos.',
            'spd' => 'S.Pd.', 'mpd' => 'M.Pd.', 'spdi' => 'S.Pd.I.', 'mpdi' => 'M.Pd.I.',
            'sap' => 'S.A.P.', 'map' => 'M.A.P.', 'sip' => 'S.I.P.', 'mip' => 'M.I.P.',
            'spsi' => 'S.Psi.', 'mpsi' => 'M.Psi.',
            'sked' => 'S.Ked.', 'mkes' => 'M.Kes.', 'skm' => 'S.K.M.', 'skep' => 'S.Kep.', 'mkep' => 'M.Kep.',
            'sfarm' => 'S.Farm.', 'mfarm' => 'M.Farm.',
            'sak' => 'S.Ak.', 'mak' => 'M.Ak.', 'akt' => 'Akt.', 'ak' => 'Ak.', 'ca' => 'CA', 'cpa' => 'CPA', 'bkp' => 'BKP',
            'sikom' => 'S.I.Kom.', 'mikom' => 'M.I.Kom.',
            'str' => 'S.Tr.', 'strt' => 'S.Tr.T.', 'strkom' => 'S.Tr.Kom.', 'strkes' => 'S.Tr.Kes.', 'strkeb' => 'S.Tr.Keb.', 'strap' => 'S.Tr.A.P.', 'mtr' => 'M.Tr.',
            'spt' => 'S.Pt.', 'spi' => 'S.Pi.', 'shut' => 'S.Hut.', 'mhut' => 'M.Hut.', 'stp' => 'S.T.P.', 'mtp' => 'M.T.P.',
            'sag' => 'S.Ag.', 'mag' => 'M.Ag.', 'shi' => 'S.H.I.', 'mhi' => 'M.H.I.', 'sthi' => 'S.Th.I.',
            'sds' => 'S.Ds.', 'ssn' => 'S.Sn.', 'msn' => 'M.Sn.', 'sars' => 'S.Ars.', 'mars' => 'M.Ars.',
            'sstat' => 'S.Stat.', 'mstat' => 'M.Stat.',
            'mba' => 'M.B.A.', 'mpa' => 'M.P.A.', 'mph' => 'M.P.H.', 'msc' => 'M.Sc.', 'bsc' => 'B.Sc.',
            'meng' => 'M.Eng.', 'beng' => 'B.Eng.', 'mtech' => 'M.Tech.', 'med' => 'M.Ed.',
            'llm' => 'LL.M.', 'llb' => 'LL.B.', 'phd' => 'Ph.D.',
            'amd' => 'A.Md.', 'amdkom' => 'A.Md.Kom.', 'amdkeb' => 'A.Md.Keb.', 'amdkep' => 'A.Md.Kep.', 'amdak' => 'A.Md.Ak.', 'amdt' => 'A.Md.T.', 'ama' => 'A.Ma.',
            'ipm' => 'IPM', 'ipp' => 'IPP', 'ipu' => 'IPU', 'qrmp' => 'QRMP', 'crmp' => 'CRMP', 'crgp' => 'CRGP', 'ccms' => 'CCMS', 'cpsp' => 'CPSp', 'cpst' => 'CPSt',
        ];

        $formatSuffixTitleToken = static function (string $token) use ($suffixTitles, $prefixTitles): string {
            $trimmed = trim($token, ' ,;');
            if ($trimmed === '') {
                return '';
            }
            $alphaNumKey = (string) preg_replace('/[^a-zA-Z0-9]+/u', '', mb_strtolower($trimmed));
            if (isset($suffixTitles[$alphaNumKey])) {
                return $suffixTitles[$alphaNumKey];
            }
            $lowerWithDots = mb_strtolower($trimmed);
            if (isset($prefixTitles[$lowerWithDots])) {
                return $prefixTitles[$lowerWithDots];
            }

            // Jika mengandung titik (contoh: S.Sos.I atau M.Kom), format setiap segmen titik secara cerdas
            if (str_contains($trimmed, '.')) {
                $dotParts = array_values(array_filter(explode('.', $trimmed), static fn (string $p): bool => trim($p) !== ''));
                $formattedDotParts = [];
                $upperSegments = ['ti', 'tk', 'mi', 'ak', 'ip', 'ap', 'km', 'hi', 'sd', 'ab', 'kp'];
                foreach ($dotParts as $dp) {
                    $dpLower = mb_strtolower(trim($dp));
                    if (mb_strlen($dpLower) === 1 || in_array($dpLower, $upperSegments, true)) {
                        $formattedDotParts[] = mb_strtoupper($dpLower);
                    } else {
                        $formattedDotParts[] = mb_strtoupper(mb_substr($dpLower, 0, 1)).mb_substr($dpLower, 1);
                    }
                }

                return implode('.', $formattedDotParts).'.';
            }

            return mb_strtoupper(mb_substr($lowerWithDots, 0, 1)).mb_substr($lowerWithDots, 1);
        };

        $commaSegments = array_map('trim', explode(',', $name));
        $mainSegment = array_shift($commaSegments) ?? '';
        $rawSuffixTokens = [];

        foreach ($commaSegments as $cSeg) {
            if ($cSeg === '') {
                continue;
            }
            // Di belakang koma bisa ada lebih dari 1 gelar yang dipisahkan spasi (misal: "S.E. M.M.")
            $subTokens = preg_split('/\s+/u', $cSeg, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($subTokens as $st) {
                $rawSuffixTokens[] = $st;
            }
        }

        $mainWords = preg_split('/\s+/u', $mainSegment, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Cek apakah kata paling belakang pada segmen utama sebenarnya adalah gelar belakang yang ditulis tanpa koma (misal: "Budi Santoso S.Kom")
        while (count($mainWords) > 1) {
            $lastWord = end($mainWords);
            $lastKey = (string) preg_replace('/[^a-zA-Z0-9]+/u', '', mb_strtolower((string) $lastWord));
            $isExplicitDottedDegree = preg_match('/^[sSmMaA]\.[a-zA-Z]{1,4}\./u', (string) $lastWord) === 1;
            if (isset($suffixTitles[$lastKey]) || $isExplicitDottedDegree) {
                array_unshift($rawSuffixTokens, (string) array_pop($mainWords));
            } else {
                break;
            }
        }

        $formattedMainWords = [];
        foreach ($mainWords as $wIdx => $word) {
            $lowerWord = mb_strtolower($word);
            $lowerNoTrailingDot = rtrim($lowerWord, '.');

            // Cek apakah merupakan gelar depan (di awal nama)
            if ($wIdx <= 2 && (isset($prefixTitles[$lowerWord]) || (str_ends_with($word, '.') && isset($prefixTitles[$lowerNoTrailingDot])))) {
                // Pertahankan "dr." huruf kecil bila pengguna menulis "dr." (dokter medis) dan bukan "Dr." / "DR."
                // Kecuali jika kata sebelumnya adalah "Prof." atau "Prof" - maka gunakan "Dr." (kapital)
                $isMedicalDr = ($word === 'dr.' || ($word === 'dr' && $wIdx === 0));
                $prevIsProf = $wIdx > 0 && in_array($formattedMainWords[$wIdx - 1] ?? '', ['Prof.', 'Prof'], true);
                if ($isMedicalDr && ! $prevIsProf) {
                    $formattedMainWords[] = $word === 'dr.' ? 'dr.' : 'Dr.';
                } else {
                    $formattedMainWords[] = $prefixTitles[$lowerWord] ?? $prefixTitles[$lowerNoTrailingDot];
                }

                continue;
            }

            // Format kata nama utama: huruf pertama setiap bagian selalu kapital (termasuk setelah tanda hubung '-')
            $hyphenParts = explode('-', $lowerWord);
            $formattedHyphen = array_map(static function (string $hp): string {
                if ($hp === '') {
                    return '';
                }
                if (in_array($hp, ['ii', 'iii', 'iv', 'vi', 'vii', 'viii'], true)) {
                    return mb_strtoupper($hp);
                }

                return mb_strtoupper(mb_substr($hp, 0, 1)).mb_substr($hp, 1);
            }, $hyphenParts);

            $formattedMainWords[] = implode('-', $formattedHyphen);
        }

        $formattedMain = implode(' ', $formattedMainWords);
        if ($rawSuffixTokens === []) {
            return $formattedMain;
        }

        $formattedSuffixes = array_values(array_filter(array_map($formatSuffixTitleToken, $rawSuffixTokens)));
        if ($formattedSuffixes === []) {
            return $formattedMain;
        }

        return $formattedMain.', '.implode(', ', $formattedSuffixes);
    }

    public static function detectEmailTypo(string $email): ?string
    {
        $email = trim(Str::lower($email));
        if ($email === '' || in_array($email, ['-', '—', '–', '.'], true)) {
            return null;
        }

        if (! str_contains($email, '@')) {
            return 'Tidak ada simbol @';
        }

        $parts = explode('@', $email, 2);
        $domain = $parts[1] ?? '';

        $commonTypos = [
            'gmai.com' => 'gmail.com',
            'gamil.com' => 'gmail.com',
            'gmial.com' => 'gmail.com',
            'gmaill.com' => 'gmail.com',
            'gmaik.com' => 'gmail.com',
            'yahooo.com' => 'yahoo.com',
            'yaho.com' => 'yahoo.com',
            'yaho.co.id' => 'yahoo.co.id',
            'hotmial.com' => 'hotmail.com',
            'hotmaill.com' => 'hotmail.com',
            'outlok.com' => 'outlook.com',
        ];

        if (isset($commonTypos[$domain])) {
            return "Domain '@{$domain}' kemungkinan typo (disarankan '@{$commonTypos[$domain]}')";
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Format email tidak valid';
        }

        return null;
    }

    public static function normalizeRespondentEmail(string $email): string
    {
        $email = trim(Str::lower($email));
        if ($email === '' || in_array($email, ['-', '—', '–', '.'], true)) {
            return '';
        }

        $parts = explode('@', $email, 2);
        if (count($parts) === 2) {
            $user = $parts[0];
            $domain = $parts[1];

            $commonTypos = [
                'gmai.com' => 'gmail.com',
                'gamil.com' => 'gmail.com',
                'gmial.com' => 'gmail.com',
                'gmaill.com' => 'gmail.com',
                'gmaik.com' => 'gmail.com',
                'yahooo.com' => 'yahoo.com',
                'yaho.com' => 'yahoo.com',
                'yaho.co.id' => 'yahoo.co.id',
                'hotmial.com' => 'hotmail.com',
                'hotmaill.com' => 'hotmail.com',
                'outlok.com' => 'outlook.com',
            ];

            if (isset($commonTypos[$domain])) {
                return $user.'@'.$commonTypos[$domain];
            }
        }

        return $email;
    }

    /**
     * Ambil baris mentah dari file sumber dengan filter inkonsisten & pagination
     * untuk inspeksi responden.
     */
    public static function getRawRows(
        string $path,
        string $disk = 'local',
        string $columnHeader = '',
        ?string $targetValue = null,
        string $type = 'text',
        array $options = [],
        array $config = [],
        int $page = 1,
        int $perPage = 10,
    ): array {
        $data = SurveyFormImportService::readData($path, $disk);
        if (empty($data['headers']) || empty($data['rows'])) {
            return [
                'headers' => [],
                'rows' => [],
                'total_matches' => 0,
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'inconsistent_only' => true,
            ];
        }

        $headers = $data['headers'];
        $rows = $data['rows'];

        // Cari header identitas responden
        $identHeaders = [];
        foreach ($headers as $colIndex => $hdr) {
            $norm = self::normalize((string) $hdr);
            if (self::isTimestampHeader($norm)) {
                $identHeaders['timestamp'] = (int) $colIndex;
            } elseif (self::isNameHeader($norm)) {
                $identHeaders['name'] = (int) $colIndex;
            } elseif (self::isEmailHeader($norm)) {
                $identHeaders['email'] = (int) $colIndex;
            }
        }

        $targetColIndex = false;
        if ($columnHeader !== '') {
            $targetColIndex = array_search($columnHeader, $headers, true);
            if ($targetColIndex === false) {
                $targetNorm = self::normalize($columnHeader);
                foreach ($headers as $idx => $hdr) {
                    if (self::normalize((string) $hdr) === $targetNorm) {
                        $targetColIndex = $idx;
                        break;
                    }
                }
            }
        }

        $matchedRows = [];
        $inconsistentOnly = ($targetValue === null);

        foreach ($rows as $rowIndex => $row) {
            $actualRowNumber = $rowIndex + 2;
            $cellValue = $targetColIndex !== false ? trim((string) ($row[$targetColIndex] ?? '')) : '';

            $rawName = isset($identHeaders['name']) ? trim((string) ($row[$identHeaders['name']] ?? '')) : '';
            $rawEmail = isset($identHeaders['email']) ? trim((string) ($row[$identHeaders['email']] ?? '')) : '';
            $timestamp = isset($identHeaders['timestamp']) ? trim((string) ($row[$identHeaders['timestamp']] ?? '')) : '-';

            $name = self::normalizeRespondentName($rawName);
            $email = $rawEmail;
            $emailTypo = self::detectEmailTypo($rawEmail);

            $isDashOrEmpty = in_array($cellValue, ['', '-', '—', '–', '.'], true);
            $isValid = $isDashOrEmpty ? false : self::isValidImportedAnswer($type, $cellValue, $options, $config);

            $match = false;
            if ($targetValue !== null) {
                $match = ($cellValue === $targetValue);
            } else {
                // Tampilkan data yang tidak konsisten saja
                $match = (! $isValid);
            }

            if ($match) {
                $matchedRows[] = [
                    'row_number' => $actualRowNumber,
                    'name' => $name !== '' ? $name : ($rawName !== '' ? $rawName : '-'),
                    'email' => $email !== '' ? $email : '-',
                    'email_typo' => $emailTypo,
                    'timestamp' => $timestamp !== '' ? $timestamp : '-',
                    'cell_value' => $cellValue,
                    'is_dash' => in_array($cellValue, ['-', '—', '–', '.'], true),
                    'has_inconsistency' => ! $isValid,
                    'all_cells' => $row,
                ];
            }
        }

        $totalMatches = count($matchedRows);
        $lastPage = max(1, (int) ceil($totalMatches / $perPage));
        $page = min(max(1, $page), $lastPage);
        $slicedRows = array_slice($matchedRows, ($page - 1) * $perPage, $perPage);

        return [
            'headers' => $headers,
            'target_header' => $columnHeader,
            'target_value' => $targetValue,
            'type' => $type,
            'total_matches' => $totalMatches,
            'rows' => $slicedRows,
            'page' => $page,
            'current_page' => $page,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'inconsistent_only' => $inconsistentOnly,
        ];
    }

    /**
     * Inspeksi detail lengkap seluruh kolom untuk satu baris tertentu,
     * dengan penandaan warna merah pada kolom yang tidak valid / tidak lengkap.
     */
    public static function getFullRowDetails(
        string $path,
        string $disk = 'local',
        int $rowNumber = 2,
        array $cleaningProfiles = []
    ): ?array {
        $data = SurveyFormImportService::readData($path, $disk);
        if (empty($data['headers']) || empty($data['rows'])) {
            return null;
        }

        $headers = $data['headers'];
        $rows = $data['rows'];

        $targetRow = null;
        foreach ($rows as $rowIndex => $r) {
            if (($rowIndex + 2) === $rowNumber) {
                $targetRow = $r;
                break;
            }
        }

        if ($targetRow === null) {
            return null;
        }

        $profilesBySource = [];
        foreach ($cleaningProfiles as $cp) {
            $src = (string) ($cp['source'] ?? '');
            if ($src !== '') {
                $profilesBySource[$src] = $cp;
            }
        }

        // Cari identitas
        $rawName = '';
        $rawEmail = '';
        $timestamp = '-';
        foreach ($headers as $colIndex => $hdr) {
            $norm = self::normalize((string) $hdr);
            if (self::isNameHeader($norm)) {
                $rawName = trim((string) ($targetRow[$colIndex] ?? ''));
            } elseif (self::isEmailHeader($norm)) {
                $rawEmail = trim((string) ($targetRow[$colIndex] ?? ''));
            } elseif (self::isTimestampHeader($norm)) {
                $timestamp = trim((string) ($targetRow[$colIndex] ?? ''));
            }
        }

        $cells = [];
        $invalidCount = 0;
        $emptyCount = 0;
        $warningCount = 0;
        $validCount = 0;

        foreach ($headers as $colIndex => $header) {
            $headerStr = (string) $header;
            $val = trim((string) ($targetRow[$colIndex] ?? ''));
            $normHdr = self::normalize($headerStr);

            $status = 'valid';
            $badge = 'Sesuai';
            $message = 'Data konsisten';

            if (self::isEmailHeader($normHdr)) {
                $typo = self::detectEmailTypo($val);
                if ($typo !== null) {
                    $status = 'warning';
                    $badge = 'Typo Email';
                    $message = $typo;
                    $warningCount++;
                } else {
                    $validCount++;
                }
            } elseif (in_array($val, ['', '-', '—', '–', '.'], true)) {
                $status = 'empty';
                $badge = ($val === '' ? 'Kosong' : 'Simbol (-) Nullable');
                $message = 'Responden tidak mengisi atau memasukkan simbol tanda hubung';
                $emptyCount++;
            } elseif (isset($profilesBySource[$headerStr])) {
                $cp = $profilesBySource[$headerStr];
                $isValid = self::isValidImportedAnswer(
                    (string) ($cp['type'] ?? 'text'),
                    $val,
                    $cp['options'] ?? [],
                    $cp['config'] ?? []
                );

                if (! $isValid) {
                    $status = 'invalid';
                    $badge = 'Perlu Perbaikan';
                    $message = 'Nilai tidak cocok dengan tipe pertanyaan '.($cp['type'] ?? 'jawaban');
                    $invalidCount++;
                } else {
                    $validCount++;
                }
            } else {
                $validCount++;
            }

            $cells[] = [
                'header' => $headerStr,
                'value' => $val,
                'status' => $status,
                'badge' => $badge,
                'message' => $message,
            ];
        }

        return [
            'row_number' => $rowNumber,
            'name' => self::normalizeRespondentName($rawName) ?: ($rawName ?: '-'),
            'raw_name' => $rawName,
            'email' => $rawEmail ?: '-',
            'email_typo' => self::detectEmailTypo($rawEmail),
            'timestamp' => $timestamp ?: '-',
            'cells' => $cells,
            'summary' => [
                'total' => count($cells),
                'invalid' => $invalidCount,
                'empty' => $emptyCount,
                'warning' => $warningCount,
                'valid' => $validCount,
            ],
        ];
    }

    private static function normalize(string $value): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::of($value)->lower()->replaceMatches('/[^a-z0-9]+/u', ' ')->squish()->value();
    }

    private static function isTimestampHeader(string $value): bool
    {
        return str_contains($value, 'timestamp') || str_contains($value, 'stempel waktu') || str_contains($value, 'waktu pengisian') || $value === 'waktu';
    }

    private static function isNameHeader(string $value, ?string $audience = null): bool
    {
        if (
            in_array($value, ['nama', 'nama lengkap', 'nama lengkap tanpa gelar', 'nama responden', 'nama peserta'], true)
            || str_starts_with($value, 'nama lengkap ')
        ) {
            return true;
        }

        if ($audience === null || $audience === 'pengawas') {
            return in_array($value, ['nama pengawas', 'pengawas ujian'], true);
        }

        return false;
    }

    private static function isEmailHeader(string $value): bool
    {
        return in_array($value, ['email', 'email address', 'alamat email', 'alamat e mail', 'alamat surel', 'surel', 'e mail'], true)
            || str_starts_with($value, 'email address ');
    }

    /**
     * Hasilkan spesifikasi standar Google Form (kolom identitas/atribut melekat + kendala + pertanyaan evaluasi)
     * yang selaras langsung dengan struktur tabel database (assessment_sessions, survey_submissions, survey_submission_issues, survey_questions).
     *
     * @return array{
     *     title: string,
     *     audience: string,
     *     delivery_mode: string,
     *     metadata_fields: list<array<string, mixed>>,
     *     question_fields: list<array<string, mixed>>,
     *     all_headers: list<string>,
     *     sample_row: list<string>
     * }
     */
    public static function googleFormStandardSpecification(
        string $audience = 'peserta',
        string $deliveryMode = 'online',
        ?int $formId = null,
    ): array {
        $audience = in_array($audience, ['peserta', 'pengawas', 'pelaksana'], true) ? $audience : 'peserta';
        $deliveryMode = in_array($audience, ['pengawas', 'pelaksana'], true)
            ? 'ujian_daerah'
            : (TukType::isOnline($deliveryMode) ? 'online' : 'ujian_daerah');

        $title = match ($audience) {
            'pengawas' => 'Standar Google Form · Pengawas Ujian Daerah (Onsite)',
            'pelaksana' => 'Standar Google Form · Penyelenggara / Pelaksana Ujian Daerah (Onsite)',
            default => $deliveryMode === 'online'
                ? 'Standar Google Form · Peserta Ujian Online (Daring)'
                : 'Standar Google Form · Peserta Ujian Daerah (Onsite)',
        };

        $metadataFields = match ($audience) {
            'pengawas' => [
                [
                    'header' => 'Timestamp',
                    'google_form_type' => 'Otomatis Google Form',
                    'db_column' => 'survey_submissions.submitted_at',
                    'required' => true,
                    'sample' => '2025-05-17 14:15:00',
                    'note' => 'Waktu pengiriman kuesioner (bukan Tanggal Pelaksanaan ujian).',
                ],
                [
                    'header' => 'Email Address',
                    'google_form_type' => 'Setelan Kumpulkan Email',
                    'db_column' => 'survey_submissions.respondent_email',
                    'required' => false,
                    'sample' => 'pengawas.ujian@lkpp.go.id',
                    'note' => 'Digunakan untuk deteksi duplikat dan pengaitan akun Pengawas.',
                ],
                [
                    'header' => 'Tanggal Pelaksanaan',
                    'google_form_type' => 'Tanggal (Date)',
                    'db_column' => 'survey_submissions.assessment_date',
                    'required' => true,
                    'sample' => '2025-05-17',
                    'note' => 'Acuan utama Tanggal Pelaksanaan pada Kalender (starts_at & ends_at dibiarkan nullable).',
                ],
                [
                    'header' => 'Pengawas Ujian',
                    'google_form_type' => 'Dropdown / Jawaban Singkat',
                    'db_column' => 'survey_submissions.respondent_name & main_proctor_name',
                    'required' => true,
                    'sample' => 'Laksamana',
                    'note' => 'Nama Pengawas Ujian yang bertugas.',
                ],
                [
                    'header' => 'Pelaksana Uji Kompetensi',
                    'google_form_type' => 'Dropdown / Jawaban Singkat',
                    'db_column' => 'assessment_sessions.name & survey_submissions.execution_label',
                    'required' => true,
                    'sample' => 'Balai Diklat Aparatur KKP',
                    'note' => 'Kunci pengelompokan otomatis Data Pelaksana Ujian.',
                ],
                [
                    'header' => 'Lokasi Pelaksanaan',
                    'google_form_type' => 'Jawaban Singkat',
                    'db_column' => 'assessment_sessions.location & survey_submissions.location',
                    'required' => true,
                    'sample' => 'TUK BDA Sukamandi',
                    'note' => 'Nama Tempat Uji Kompetensi (TUK).',
                ],
                [
                    'header' => 'Tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi secara keseluruhaan (Bila ada)',
                    'google_form_type' => 'Paragraf (Opsional)',
                    'db_column' => 'survey_submission_issues.issue_description',
                    'required' => false,
                    'sample' => 'Tidak ada kendala',
                    'note' => 'Otomatis dipisahkan ke tabel Kendala & Penanganan bila berisi kendala nyata.',
                ],
            ],
            'pelaksana' => [
                [
                    'header' => 'Timestamp',
                    'google_form_type' => 'Otomatis Google Form',
                    'db_column' => 'survey_submissions.submitted_at',
                    'required' => true,
                    'sample' => '2025-05-17 15:00:00',
                    'note' => 'Waktu pengiriman kuesioner (bukan Tanggal Pelaksanaan ujian).',
                ],
                [
                    'header' => 'Email Address',
                    'google_form_type' => 'Setelan Kumpulkan Email',
                    'db_column' => 'survey_submissions.respondent_email',
                    'required' => false,
                    'sample' => 'penyelenggara@instansi.go.id',
                    'note' => 'Digunakan untuk pengaitan akun Penyelenggara.',
                ],
                [
                    'header' => 'Pelaksana Uji Kompetensi',
                    'google_form_type' => 'Dropdown / Jawaban Singkat',
                    'db_column' => 'assessment_sessions.name & survey_submissions.execution_label',
                    'required' => true,
                    'sample' => 'Balai Diklat Aparatur KKP',
                    'note' => 'Kunci pengelompokan otomatis Data Pelaksana Ujian.',
                ],
                [
                    'header' => 'Tanggal Pelaksanaan',
                    'google_form_type' => 'Tanggal (Date)',
                    'db_column' => 'survey_submissions.assessment_date',
                    'required' => true,
                    'sample' => '2025-05-17',
                    'note' => 'Acuan utama Tanggal Pelaksanaan pada Kalender (starts_at & ends_at dibiarkan nullable).',
                ],
                [
                    'header' => 'Pengawas Ujian',
                    'google_form_type' => 'Dropdown / Jawaban Singkat',
                    'db_column' => 'survey_submissions.main_proctor_name',
                    'required' => true,
                    'sample' => 'Laksamana',
                    'note' => 'Nama Pengawas Ujian yang dievaluasi oleh Penyelenggara.',
                ],
                [
                    'header' => 'Pengajar/Fasilitator Pelatihan',
                    'google_form_type' => 'Jawaban Singkat',
                    'db_column' => 'survey_submissions.facilitator_name',
                    'required' => false,
                    'sample' => 'Dr. Budi Santoso',
                    'note' => 'Nama pengajar atau fasilitator pelatihan.',
                ],
                [
                    'header' => 'Lokasi Pelaksanaan',
                    'google_form_type' => 'Jawaban Singkat',
                    'db_column' => 'assessment_sessions.location & survey_submissions.location',
                    'required' => true,
                    'sample' => 'TUK BDA Sukamandi',
                    'note' => 'Nama lokasi TUK pelaksanaan.',
                ],
                [
                    'header' => 'Tuliskan kendala yang terjadi pada saat pelaksanaan uji kompetensi (bila ada)',
                    'google_form_type' => 'Paragraf (Opsional)',
                    'db_column' => 'survey_submission_issues.issue_description',
                    'required' => false,
                    'sample' => 'Tidak ada kendala',
                    'note' => 'Otomatis dipisahkan ke tabel Kendala & Penanganan bila berisi kendala nyata.',
                ],
            ],
            default => $deliveryMode === 'online'
                ? [
                    [
                        'header' => 'Timestamp',
                        'google_form_type' => 'Otomatis Google Form',
                        'db_column' => 'survey_submissions.submitted_at',
                        'required' => true,
                        'sample' => '2025-05-17 11:30:00',
                        'note' => 'Waktu pengiriman kuesioner (bukan Tanggal Pelaksanaan ujian).',
                    ],
                    [
                        'header' => 'Email Address',
                        'google_form_type' => 'Setelan Kumpulkan Email',
                        'db_column' => 'survey_submissions.respondent_email',
                        'required' => true,
                        'sample' => 'peserta.online@instansi.go.id',
                        'note' => 'Email responden untuk deteksi duplikat & sinkronisasi akun Peserta.',
                    ],
                    [
                        'header' => 'Data pelaksanaan Ujian',
                        'google_form_type' => 'Dropdown / Pilihan Ganda',
                        'db_column' => 'assessment_sessions.name & survey_submissions.execution_label',
                        'required' => true,
                        'sample' => 'Ujian Khusus satu Instansi',
                        'note' => 'Kategori pelaksanaan daring (kunci pengelompokan otomatis).',
                    ],
                    [
                        'header' => 'Tanggal Pelaksanaan Ujian',
                        'google_form_type' => 'Tanggal (Date)',
                        'db_column' => 'survey_submissions.assessment_date',
                        'required' => true,
                        'sample' => '2025-05-17',
                        'note' => 'Acuan utama Tanggal Pelaksanaan pada Kalender (starts_at & ends_at dibiarkan nullable).',
                    ],
                    [
                        'header' => 'Lokasi Ujian',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.location',
                        'required' => false,
                        'sample' => 'Kantor (Daring)',
                        'note' => 'Lokasi peserta mengikuti ujian daring.',
                    ],
                    [
                        'header' => 'Nama Lengkap',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.respondent_name',
                        'required' => true,
                        'sample' => 'Maulana Aditiya Wilman',
                        'note' => 'Otomatis dinormalisasi ke Title Case.',
                    ],
                    [
                        'header' => 'Usia',
                        'google_form_type' => 'Pilihan Ganda',
                        'db_column' => 'survey_submissions.age_group',
                        'required' => false,
                        'sample' => '26 - 35 Tahun',
                        'note' => 'Rentang usia atau angka usia peserta.',
                    ],
                    [
                        'header' => 'Pekerjaan',
                        'google_form_type' => 'Pilihan Ganda',
                        'db_column' => 'survey_submissions.occupation',
                        'required' => false,
                        'sample' => 'ASN',
                        'note' => 'Contoh: ASN, TNI, POLRI, BUMN/BUMD, Swasta.',
                    ],
                    [
                        'header' => 'Pendidikan Terakhir',
                        'google_form_type' => 'Pilihan Ganda',
                        'db_column' => 'survey_submissions.education',
                        'required' => false,
                        'sample' => 'D4/S1/Sederajat',
                        'note' => 'Jenjang pendidikan terakhir peserta.',
                    ],
                    [
                        'header' => 'Asal Instansi',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.institution',
                        'required' => true,
                        'sample' => 'Bawaslu',
                        'note' => 'Instansi asal peserta (akronim distandarisasi otomatis).',
                    ],
                    [
                        'header' => 'Nama Pengawas Utama di BreakoutRoom',
                        'google_form_type' => 'Dropdown',
                        'db_column' => 'survey_submissions.main_proctor_name',
                        'required' => true,
                        'sample' => 'Laksamana',
                        'note' => 'Masuk ke daftar Pengawas Utama pada sesi ujian.',
                    ],
                    [
                        'header' => 'Nama Pengawas Penanganan Kendala (bila ada kendala)',
                        'google_form_type' => 'Dropdown (Opsional)',
                        'db_column' => 'survey_submission_issues.issue_handler_name',
                        'required' => false,
                        'sample' => '',
                        'note' => 'Khusus Ujian Online bila peserta mengalami kendala teknis.',
                    ],
                    [
                        'header' => 'Catatan kendala yang dialami (bila ada kendala)',
                        'google_form_type' => 'Paragraf (Opsional)',
                        'db_column' => 'survey_submission_issues.issue_description',
                        'required' => false,
                        'sample' => 'Tidak ada kendala',
                        'note' => 'Otomatis masuk ke tab Kendala & Penanganan jika berisi kendala nyata.',
                    ],
                ]
                : [
                    [
                        'header' => 'Timestamp',
                        'google_form_type' => 'Otomatis Google Form',
                        'db_column' => 'survey_submissions.submitted_at',
                        'required' => true,
                        'sample' => '2025-05-17 13:50:00',
                        'note' => 'Waktu pengiriman kuesioner (bukan Tanggal Pelaksanaan ujian).',
                    ],
                    [
                        'header' => 'Email Address',
                        'google_form_type' => 'Setelan Kumpulkan Email',
                        'db_column' => 'survey_submissions.respondent_email',
                        'required' => true,
                        'sample' => 'peserta.daerah@instansi.go.id',
                        'note' => 'Email responden untuk deteksi duplikat & sinkronisasi akun Peserta.',
                    ],
                    [
                        'header' => 'NIK/NIP',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.identity_number',
                        'required' => true,
                        'sample' => '198806202010121004',
                        'note' => 'Nomor identitas peserta untuk pencocokan akun otomatis.',
                    ],
                    [
                        'header' => 'Tanggal Pelaksanaan',
                        'google_form_type' => 'Tanggal (Date)',
                        'db_column' => 'survey_submissions.assessment_date',
                        'required' => true,
                        'sample' => '2025-05-17',
                        'note' => 'Acuan utama Tanggal Pelaksanaan pada Kalender (starts_at & ends_at dibiarkan nullable).',
                    ],
                    [
                        'header' => 'Lokasi Pelaksanaan',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'assessment_sessions.location & survey_submissions.location',
                        'required' => true,
                        'sample' => 'TUK BDA Sukamandi',
                        'note' => 'Nama lokasi TUK pelaksanaan ujian daerah.',
                    ],
                    [
                        'header' => 'Nama Lengkap (Tanpa Gelar)',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.respondent_name',
                        'required' => true,
                        'sample' => 'Adi Surya',
                        'note' => 'Otomatis dinormalisasi ke Title Case.',
                    ],
                    [
                        'header' => 'Usia (diisi dengan angka saja)',
                        'google_form_type' => 'Jawaban Singkat / Angka',
                        'db_column' => 'survey_submissions.age_group',
                        'required' => false,
                        'sample' => '36',
                        'note' => 'Usia responden.',
                    ],
                    [
                        'header' => 'Pekerjaan',
                        'google_form_type' => 'Pilihan Ganda',
                        'db_column' => 'survey_submissions.occupation',
                        'required' => false,
                        'sample' => 'ASN',
                        'note' => 'Contoh: ASN, TNI, POLRI, BUMN/BUMD, Swasta.',
                    ],
                    [
                        'header' => 'Pendidikan Terakhir',
                        'google_form_type' => 'Pilihan Ganda',
                        'db_column' => 'survey_submissions.education',
                        'required' => false,
                        'sample' => 'D4/S1/Sederajat',
                        'note' => 'Jenjang pendidikan terakhir peserta.',
                    ],
                    [
                        'header' => 'Asal Instansi',
                        'google_form_type' => 'Jawaban Singkat',
                        'db_column' => 'survey_submissions.institution',
                        'required' => true,
                        'sample' => 'KKP',
                        'note' => 'Instansi asal peserta.',
                    ],
                    [
                        'header' => 'Nama Pengawas Ujian',
                        'google_form_type' => 'Dropdown',
                        'db_column' => 'survey_submissions.main_proctor_name',
                        'required' => true,
                        'sample' => 'Laksamana',
                        'note' => 'Nama Pengawas Ujian yang bertugas di lokasi TUK.',
                    ],
                    [
                        'header' => 'Pelaksana Uji Kompetensi',
                        'google_form_type' => 'Dropdown / Jawaban Singkat',
                        'db_column' => 'assessment_sessions.name & survey_submissions.execution_label',
                        'required' => true,
                        'sample' => 'Balai Diklat Aparatur KKP',
                        'note' => 'Kunci pengelompokan otomatis Data Pelaksana Ujian.',
                    ],
                    [
                        'header' => 'Catatan kendala yang dialami (bila ada kendala)',
                        'google_form_type' => 'Paragraf (Opsional)',
                        'db_column' => 'survey_submission_issues.issue_description',
                        'required' => false,
                        'sample' => 'Tidak ada kendala',
                        'note' => 'Otomatis masuk ke tab Kendala & Penanganan bila ada kendala.',
                    ],
                ],
        };

        $questionFields = [];
        if ($formId) {
            $form = SurveyForm::with('versions.sections.questions.options')->find($formId);
            $version = $form?->versions->sortByDesc('version')->first();
            foreach ($version?->sections ?? [] as $section) {
                foreach ($section->questions->where('is_active', true)->sortBy('sort_order') as $q) {
                    $opts = $q->options->pluck('label')->all();
                    $questionFields[] = [
                        'section' => $section->title,
                        'header' => $q->label,
                        'type' => $q->type,
                        'google_form_type' => self::googleFormTypeLabel($q->type, $opts, is_array($q->config) ? $q->config : []),
                        'options' => $opts,
                        'sample' => self::sampleAnswerForQuestion($q->type, $opts, is_array($q->config) ? $q->config : []),
                    ];
                }
            }
        }

        if ($questionFields === []) {
            $defaultSections = SurveySubmissionService::defaultTemplateSectionsFor($audience, $deliveryMode);
            foreach ($defaultSections as $section) {
                foreach ($section['questions'] ?? [] as $q) {
                    $opts = array_values(array_filter(array_map(
                        static fn ($o): string => is_array($o) ? (string) ($o['label'] ?? '') : (string) $o,
                        $q['options'] ?? [],
                    )));
                    $type = (string) ($q['type'] ?? 'text');
                    $cfg = is_array($q['config'] ?? null) ? $q['config'] : [];
                    $questionFields[] = [
                        'section' => (string) ($section['title'] ?? 'Pertanyaan Evaluasi'),
                        'header' => (string) ($q['label'] ?? ''),
                        'type' => $type,
                        'google_form_type' => self::googleFormTypeLabel($type, $opts, $cfg),
                        'options' => $opts,
                        'sample' => self::sampleAnswerForQuestion($type, $opts, $cfg),
                    ];
                }
            }
        }

        $allHeaders = array_merge(
            array_column($metadataFields, 'header'),
            array_column($questionFields, 'header'),
        );
        $sampleRow = array_merge(
            array_column($metadataFields, 'sample'),
            array_column($questionFields, 'sample'),
        );

        return [
            'title' => $title,
            'audience' => $audience,
            'delivery_mode' => $deliveryMode,
            'metadata_fields' => $metadataFields,
            'question_fields' => $questionFields,
            'all_headers' => $allHeaders,
            'sample_row' => $sampleRow,
        ];
    }

    public static function generateStandardCsvTemplate(
        string $audience = 'peserta',
        string $deliveryMode = 'online',
        ?int $formId = null,
    ): string {
        $spec = self::googleFormStandardSpecification($audience, $deliveryMode, $formId);
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        // UTF-8 BOM for Excel compatibility
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $spec['all_headers']);
        fputcsv($handle, $spec['sample_row']);
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private static function googleFormTypeLabel(string $type, array $options = [], array $config = []): string
    {
        return match ($type) {
            'radio' => 'Pilihan Ganda ('.($options !== [] ? implode(' / ', array_slice($options, 0, 3)) : 'Ya / Tidak').')',
            'select' => 'Dropdown',
            'checkbox' => 'Kotak Centang (Checkbox)',
            'linear_scale' => 'Skala Linier ('.($config['scale_min'] ?? 1).' s/d '.($config['scale_max'] ?? 4).')',
            'rating' => 'Rating (1 s/d '.($config['rating_max'] ?? 5).')',
            'date' => 'Tanggal (Date)',
            'time' => 'Waktu (Time)',
            'number' => 'Jawaban Singkat (Angka)',
            'textarea' => 'Paragraf',
            default => 'Jawaban Singkat',
        };
    }

    private static function sampleAnswerForQuestion(string $type, array $options = [], array $config = []): string
    {
        if ($options !== []) {
            return (string) $options[0];
        }

        return match ($type) {
            'linear_scale' => (string) ($config['scale_max'] ?? 4),
            'rating' => (string) ($config['rating_max'] ?? 5),
            'radio', 'select' => 'Ya',
            'number' => '100',
            'date' => '2025-05-17',
            'time' => '08:00',
            'textarea' => 'Pelaksanaan sudah berjalan baik dan lancar.',
            default => 'Baik',
        };
    }
}
