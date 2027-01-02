<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveySubmission;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\PesertaLevelOneClusters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Indeks Pengelolaan Sertifikasi (IPS) PBJ per kelompok kuesioner, disajikan pada skala 0–100.
 *
 * Level 1 (sheet "IPS PBJ" pada "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx"):
 * - Unsur Peserta = bagian kuesioner (Pendaftaran, Pelaksana, Pengawas, Sarana & Prasarana, Materi).
 * - Unsur PUK = kluster Pengawas, Tata Kelola, dan Sistem. Unsur Pengawas = kluster Pelaksana Uji Kompetensi.
 * - Perbaikan rumus Excel: nilai periode unsur Pengawas memakai semua butir kluster Pelaksana Uji Kompetensi
 *   (butir 1–7 dan 9–11), sama seperti nilai kumulatif.
 *
 * Non Level 1 (rumus yang sama diterapkan pada lima Google Form Non Level 1):
 * - Unsur tiap pihak = aspek penilaian (rata-rata skor 1–4 ÷ 4). Self Declare Asesor tidak dihitung
 *   karena merupakan penilaian diri asesor, bukan penilaian layanan.
 *
 * Nilai unsur = rata-rata nilai butir; nilai pihak = rata-rata unsur yang memiliki data; IPS = rata-rata
 * pihak yang memiliki data (bobot sama). Unsur atau pihak tanpa data tidak dihitung dan disebutkan.
 */
final class IpsPbjAnalytics
{
    /**
     * @var array<string, array{label: string, parties: array<string, string>, excluded_clusters: list<string>, exclusion_notes: array<string, string>}>
     */
    public const LEVELS = [
        LevelOneClusterCatalog::LEVEL_CODE => [
            'label' => 'Level 1',
            'parties' => ['peserta' => 'Peserta', 'pelaksana' => 'PUK (Penyelenggara)', 'pengawas' => 'Pengawas'],
            'excluded_clusters' => ['level_1'],
            'exclusion_notes' => [
                'peserta' => 'Tidak dihitung: bagian "Peserta yang Tidak Lulus Ujian" dan butir "Apakah Anda lulus?" (kluster Level-1).',
                'pengawas' => 'Tidak dihitung: butir 8 "User Tambahan Waktu digunakan" (kluster Level-1).',
            ],
        ],
        NonLevelOneClusterCatalog::LEVEL_CODE => [
            'label' => 'Non Level 1',
            'parties' => ['peserta' => 'Peserta', 'asesor' => 'Asesor', 'pengawas' => 'Pengawas', 'pelaksana' => 'PUK (Penyelenggara)', 'tim_layanan' => 'Tim Layanan'],
            'excluded_clusters' => ['self_declare'],
            'exclusion_notes' => [
                'asesor' => 'Tidak dihitung: Self Declare Asesor Kompetensi (penilaian diri asesor, bukan penilaian layanan).',
            ],
        ],
    ];

    /** Aspek Peserta Level 1 "Peserta yang Tidak Lulus Ujian": refleksi diri peserta yang tidak lulus, bukan penilaian layanan. */
    private const EXCLUDED_PESERTA_ASPECT = 'E';

    /** @var array<string, array<string, string>> */
    private const LEVEL_ONE_ELEMENT_LABELS = [
        'pelaksana' => ['tata_kelola' => 'Pedoman/Tata Kelola'],
        'pengawas' => ['pelaksana' => 'Kinerja Pelaksana Uji Kompetensi'],
    ];

    /**
     * @param  array<string, SurveyReportAnalytics>  $reports  dari sharedReports()
     */
    public function __construct(
        private readonly ?Carbon $from = null,
        private readonly ?Carbon $to = null,
        private readonly string $levelCode = LevelOneClusterCatalog::LEVEL_CODE,
        private readonly array $reports = [],
    ) {}

    /**
     * Laporan tiap pihak tanpa batas tanggal, untuk dipakai bersama oleh banyak periode sehingga
     * jawabannya hanya ditarik sekali.
     *
     * @return array<string, SurveyReportAnalytics>
     */
    public static function sharedReports(string $levelCode): array
    {
        $audiences = array_keys(self::LEVELS[$levelCode]['parties'] ?? []);

        return array_combine($audiences, array_map(fn (string $audience): SurveyReportAnalytics => self::report($audience, $levelCode), $audiences));
    }

    private static function report(string $audience, string $levelCode, ?Carbon $from = null, ?Carbon $to = null): SurveyReportAnalytics
    {
        return new SurveyReportAnalytics($audience, [
            'mode' => 'all', 'level_code' => $levelCode, 'programs' => [], 'program' => 'all',
            'from' => $from, 'to' => $to,
        ]);
    }

    public static function levelLabel(string $levelCode): string
    {
        return self::LEVELS[$levelCode]['label'] ?? $levelCode;
    }

    /**
     * Bulan pelaksanaan (Y-m) yang memiliki data kuesioner dari salah satu pihak IPS level ini, terbaru lebih dulu.
     *
     * @return list<string>
     */
    public static function availableMonths(string $levelCode = LevelOneClusterCatalog::LEVEL_CODE): array
    {
        $eventDate = 'COALESCE(assessment_date, DATE(submitted_at))';
        $query = SurveySubmission::query()
            ->whereIn('respondent_type', array_keys(self::LEVELS[$levelCode]['parties'] ?? []))
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNull('voided_at')
            ->whereRaw($eventDate.' IS NOT NULL');
        SurveyReportAnalytics::scopeToLevelCode($query, $levelCode);
        $bucketSql = $query->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$eventDate})"
            : "DATE_FORMAT({$eventDate}, '%Y-%m')";

        return $query->selectRaw($bucketSql.' as bucket')
            ->distinct()
            ->orderByDesc('bucket')
            ->pluck('bucket')
            ->map(fn (mixed $bucket): string => (string) $bucket)
            ->all();
    }

    /**
     * @return array{level_code: string, level_label: string, value: float|null, parties: list<array<string, mixed>>, counted_labels: list<string>, missing_labels: list<string>}
     */
    public function build(): array
    {
        $parties = [];
        foreach (self::LEVELS[$this->levelCode]['parties'] ?? [] as $audience => $label) {
            $parties[] = $this->party($audience, $label);
        }

        $countedValues = array_values(array_filter(array_map(fn (array $party): ?float => $party['value'], $parties), fn (?float $value): bool => $value !== null));

        return [
            'level_code' => $this->levelCode,
            'level_label' => self::levelLabel($this->levelCode),
            'value' => $this->rounded($this->average($countedValues)),
            'parties' => array_map(fn (array $party): array => [
                ...$party,
                'value' => $this->rounded($party['value']),
                'elements' => array_map(fn (array $element): array => [...$element, 'value' => $this->rounded($element['value'])], $party['elements']),
            ], $parties),
            'counted_labels' => array_values(array_column(array_filter($parties, fn (array $party): bool => $party['value'] !== null), 'label')),
            'missing_labels' => array_values(array_column(array_filter($parties, fn (array $party): bool => $party['value'] === null), 'label')),
        ];
    }

    /**
     * @return array{audience: string, label: string, responses: int, value: float|null, status: string, note: string|null, exclusion_note: string, elements: list<array{label: string, value: float|null, item_count: int}>, items: list<list<array{key: string, label: string, value: float}>>}
     */
    private function party(string $audience, string $label): array
    {
        $schemeCode = $this->levelCode.'_'.$audience;
        $summary = isset($this->reports[$audience]) && SurveyAnswerStatistics::coversWholeMonths($this->from, $this->to)
            ? $this->reports[$audience]->monthlyClusterSummary($this->from, $this->to)
            : self::report($audience, $this->levelCode, $this->from, $this->to)->clusterSummary();

        $result = [
            'audience' => $audience,
            'label' => $label,
            'responses' => $summary['responses'],
            'value' => null,
            'status' => 'no_data',
            'note' => 'Belum ada data responden pada periode ini, sehingga tidak dihitung dalam IPS.',
            'exclusion_note' => self::LEVELS[$this->levelCode]['exclusion_notes'][$audience] ?? '',
            'elements' => [],
            'items' => [],
        ];

        // clusterSummary() hanya memilih skema aktif dan sudah memuat klusternya.
        $scheme = $summary['scheme'];
        if ($scheme === null || $summary['scheme_code'] !== $schemeCode) {
            $result['status'] = 'no_scheme';
            $result['note'] = 'Skema kluster '.self::levelLabel($this->levelCode).' untuk pihak ini tidak aktif, sehingga tidak dihitung dalam IPS.';

            return $result;
        }

        $excludedClusters = self::LEVELS[$this->levelCode]['excluded_clusters'];
        $groupsByAspect = $this->groupsPesertaByAspect($audience);
        $elements = $this->emptyElements($audience, $scheme, $excludedClusters);
        $items = array_fill_keys(array_keys($elements), []);
        foreach ($summary['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                if (in_array($question['cluster_code'] ?? '', $excludedClusters, true) || $question['index'] === null) {
                    continue;
                }

                $key = $groupsByAspect ? $this->pesertaElementKey($question) : (string) ($question['cluster_code'] ?? '');
                if ($key === null || ! isset($elements[$key])) {
                    continue;
                }

                $elements[$key]['indexes'][] = (float) $question['index'];
                $items[$key][] = [
                    'key' => $question['cluster_code'].'|'.($question['item_code'] !== '' ? $question['item_code'] : Str::lower((string) $question['label'])),
                    'label' => (string) $question['label'],
                    'value' => (float) $question['index'],
                ];
            }
        }

        $result['elements'] = array_values(array_map(fn (array $element): array => [
            'label' => $element['label'],
            'value' => $this->average($element['indexes']),
            'item_count' => count($element['indexes']),
        ], $elements));
        $result['items'] = array_values($items);

        $elementValues = array_values(array_filter(array_map(fn (array $element): ?float => $element['value'], $result['elements']), fn (?float $value): bool => $value !== null));
        if ($elementValues !== []) {
            $result['value'] = $this->average($elementValues);
            $result['status'] = 'counted';
            $result['note'] = null;
        }

        return $result;
    }

    /**
     * Unsur Peserta Level 1 mengikuti bagian kuesioner (huruf kode butir), bukan kluster.
     */
    private function groupsPesertaByAspect(string $audience): bool
    {
        return $audience === 'peserta' && $this->levelCode === LevelOneClusterCatalog::LEVEL_CODE;
    }

    /**
     * Daftar unsur tiap pihak (tetap ditampilkan walau belum ada data).
     *
     * @param  list<string>  $excludedClusters
     * @return array<string, array{label: string, indexes: list<float>}>
     */
    private function emptyElements(string $audience, SurveyClusterScheme $scheme, array $excludedClusters): array
    {
        if ($this->groupsPesertaByAspect($audience)) {
            $aspects = [];
            foreach (PesertaLevelOneClusters::items() as $item) {
                $letter = substr($item['code'], 0, 1);
                if ($letter !== self::EXCLUDED_PESERTA_ASPECT) {
                    $aspects[$letter] = ['label' => 'Penilaian terhadap '.$item['aspect'], 'indexes' => []];
                }
            }

            return $aspects;
        }

        $labels = $this->levelCode === LevelOneClusterCatalog::LEVEL_CODE ? (self::LEVEL_ONE_ELEMENT_LABELS[$audience] ?? []) : [];

        return $scheme->clusters
            ->reject(fn (SurveyCluster $cluster): bool => in_array($cluster->code, $excludedClusters, true))
            ->mapWithKeys(fn (SurveyCluster $cluster): array => [(string) $cluster->code => [
                'label' => $labels[$cluster->code] ?? $cluster->name,
                'indexes' => [],
            ]])
            ->all();
    }

    /**
     * Unsur Peserta Level 1 dari huruf kode butir (A1 → aspek A), sesuai bagian pada sheet "PESERTA".
     *
     * @param  array<string, mixed>  $question
     */
    private function pesertaElementKey(array $question): ?string
    {
        $letter = strtoupper(substr((string) ($question['item_code'] ?? ''), 0, 1));

        return $letter === '' || $letter === self::EXCLUDED_PESERTA_ASPECT ? null : $letter;
    }

    /**
     * @param  list<float>  $values
     */
    private function average(array $values): ?float
    {
        return $values === [] ? null : array_sum($values) / count($values);
    }

    private function rounded(?float $value): ?float
    {
        return $value === null ? null : round($value, 1);
    }
}
