<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveySubmission;
use App\Support\PesertaLevelOneClusters;
use Illuminate\Support\Carbon;

/**
 * Indeks Pengelolaan Sertifikasi (IPS) PBJ Level 1 sesuai sheet "IPS PBJ" pada workbook
 * "REKAP OLAH HASIL KUESIONER + OLAH SKM.xlsx", disajikan pada skala 0–100.
 *
 * - Unsur Peserta = bagian kuesioner (Pendaftaran, Pelaksana, Pengawas, Sarana & Prasarana, Materi).
 * - Unsur PUK = kluster Pengawas, Tata Kelola, dan Sistem.
 * - Unsur Pengawas = kluster Pelaksana Uji Kompetensi.
 * - Nilai unsur = rata-rata nilai butir (simpulan % jawaban sesuai harapan, atau rata-rata skor ÷ skor maksimum).
 * - Nilai pihak = rata-rata unsur yang memiliki data; IPS = rata-rata pihak yang memiliki data (bobot sama).
 *
 * Perbaikan terhadap rumus Excel: unsur Pengawas memakai semua butir kluster Pelaksana Uji Kompetensi
 * (butir 1–7 dan 9–11) pada nilai periode, sama seperti nilai kumulatif. Excel periode hanya memakai
 * butir 6, 7, 9, 10, 11. Unsur atau pihak tanpa data tidak dihitung, tidak membuat hasil #DIV/0!.
 */
final class IpsPbjAnalytics
{
    /** @var array<string, array{label: string, scheme: string}> */
    public const PARTIES = [
        'peserta' => ['label' => 'Peserta', 'scheme' => 'level_1_peserta'],
        'pelaksana' => ['label' => 'PUK (Penyelenggara)', 'scheme' => 'level_1_pelaksana'],
        'pengawas' => ['label' => 'Pengawas', 'scheme' => 'level_1_pengawas'],
    ];

    /** Kluster Level-1 (kelulusan peserta, user tambahan waktu) mengukur hasil ujian, bukan pengelolaan. */
    private const EXCLUDED_CLUSTER = 'level_1';

    /** Aspek Peserta "Peserta yang Tidak Lulus Ujian": refleksi diri peserta yang tidak lulus, bukan penilaian layanan. */
    private const EXCLUDED_PESERTA_ASPECT = 'E';

    /** @var array<string, array<string, string>> */
    private const CLUSTER_ELEMENT_LABELS = [
        'pelaksana' => ['tata_kelola' => 'Pedoman/Tata Kelola'],
        'pengawas' => ['pelaksana' => 'Kinerja Pelaksana Uji Kompetensi'],
    ];

    /** @var array<string, string> */
    private const EXCLUSION_NOTES = [
        'peserta' => 'Tidak dihitung: bagian "Peserta yang Tidak Lulus Ujian" dan butir "Apakah Anda lulus?" (kluster Level-1).',
        'pelaksana' => '',
        'pengawas' => 'Tidak dihitung: butir 8 "User Tambahan Waktu digunakan" (kluster Level-1).',
    ];

    public function __construct(private readonly ?Carbon $from = null, private readonly ?Carbon $to = null) {}

    /**
     * Bulan pelaksanaan (Y-m) yang memiliki data kuesioner dari salah satu pihak IPS, terbaru lebih dulu.
     *
     * @return list<string>
     */
    public static function availableMonths(): array
    {
        $eventDate = 'COALESCE(assessment_date, DATE(submitted_at))';
        $query = SurveySubmission::query()
            ->whereIn('respondent_type', array_keys(self::PARTIES))
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNull('voided_at')
            ->whereRaw($eventDate.' IS NOT NULL');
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
     * @return array{value: float|null, parties: list<array<string, mixed>>, counted_labels: list<string>, missing_labels: list<string>}
     */
    public function build(): array
    {
        $parties = [];
        foreach (self::PARTIES as $audience => $party) {
            $parties[] = $this->party($audience, $party['label'], $party['scheme']);
        }

        $countedValues = array_values(array_filter(array_map(fn (array $party): ?float => $party['value'], $parties), fn (?float $value): bool => $value !== null));

        return [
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
     * @return array{audience: string, label: string, responses: int, value: float|null, status: string, note: string|null, exclusion_note: string, elements: list<array{label: string, value: float|null, item_count: int}>}
     */
    private function party(string $audience, string $label, string $schemeCode): array
    {
        $summary = (new SurveyReportAnalytics($audience, [
            'mode' => 'all', 'levels' => [], 'level' => 'all', 'programs' => [], 'program' => 'all',
            'from' => $this->from, 'to' => $this->to,
        ]))->clusterSummary();

        $result = [
            'audience' => $audience,
            'label' => $label,
            'responses' => $summary['responses'],
            'value' => null,
            'status' => 'no_data',
            'note' => 'Belum ada data responden pada periode ini, sehingga tidak dihitung dalam IPS.',
            'exclusion_note' => self::EXCLUSION_NOTES[$audience],
            'elements' => [],
        ];

        $scheme = SurveyClusterScheme::query()->where('code', $schemeCode)->with('clusters')->first();
        if ($scheme === null || ! $scheme->is_active || $summary['scheme_code'] !== $schemeCode) {
            $result['status'] = 'no_scheme';
            $result['note'] = 'Skema kluster Level 1 untuk pihak ini tidak aktif, sehingga tidak dihitung dalam IPS.';

            return $result;
        }

        $elements = $this->emptyElements($audience, $scheme);
        foreach ($summary['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                if (($question['cluster_code'] ?? '') === self::EXCLUDED_CLUSTER || $question['index'] === null) {
                    continue;
                }

                $key = $audience === 'peserta'
                    ? $this->pesertaElementKey($question)
                    : (string) ($question['cluster_code'] ?? '');
                if ($key === null || ! isset($elements[$key])) {
                    continue;
                }

                $elements[$key]['indexes'][] = (float) $question['index'];
            }
        }

        $result['elements'] = array_values(array_map(fn (array $element): array => [
            'label' => $element['label'],
            'value' => $this->average($element['indexes']),
            'item_count' => count($element['indexes']),
        ], $elements));

        $elementValues = array_values(array_filter(array_map(fn (array $element): ?float => $element['value'], $result['elements']), fn (?float $value): bool => $value !== null));
        if ($elementValues !== []) {
            $result['value'] = $this->average($elementValues);
            $result['status'] = 'counted';
            $result['note'] = null;
        }

        return $result;
    }

    /**
     * Daftar unsur tiap pihak (tetap ditampilkan walau belum ada data).
     *
     * @return array<string, array{label: string, indexes: list<float>}>
     */
    private function emptyElements(string $audience, SurveyClusterScheme $scheme): array
    {
        if ($audience === 'peserta') {
            $aspects = [];
            foreach (PesertaLevelOneClusters::items() as $item) {
                $letter = substr($item['code'], 0, 1);
                if ($letter !== self::EXCLUDED_PESERTA_ASPECT) {
                    $aspects[$letter] = ['label' => 'Penilaian terhadap '.$item['aspect'], 'indexes' => []];
                }
            }

            return $aspects;
        }

        return $scheme->clusters
            ->reject(fn (SurveyCluster $cluster): bool => $cluster->code === self::EXCLUDED_CLUSTER)
            ->mapWithKeys(fn (SurveyCluster $cluster): array => [(string) $cluster->code => [
                'label' => self::CLUSTER_ELEMENT_LABELS[$audience][$cluster->code] ?? $cluster->name,
                'indexes' => [],
            ]])
            ->all();
    }

    /**
     * Unsur Peserta dari huruf kode butir (A1 → aspek A), sesuai bagian pada sheet "PESERTA".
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
