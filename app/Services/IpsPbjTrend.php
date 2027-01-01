<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Support\IpsPbjPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Tren dan perbandingan IPS PBJ satu level: grafik garis kecil (sparkline) serta selisih poin terhadap
 * periode pembanding. Semua titik memakai rumus IpsPbjAnalytics yang sama dengan nilai utama.
 *
 * @phpstan-type TrendPoint array{label: string, value: float|null, responses: int}
 * @phpstan-type Comparison array{label: string, value: float|null, responses: int, change: array{delta: float, direction: string}|null, scope_changed: bool, data: array<string, mixed>|null}
 */
final class IpsPbjTrend
{
    /** Jumlah titik grafik per jenis periode, termasuk periode terpilih. */
    private const POINTS = ['month' => 12, 'quarter' => 8, 'year' => 5, 'custom' => 8];

    private const CACHE_MINUTES = 10;

    /** @var list<string> */
    private readonly array $availableMonths;

    private ?string $fingerprint = null;

    /**
     * @param  list<string>|null  $availableMonths  Bulan (Y-m) yang memiliki data, terbaru lebih dulu.
     */
    public function __construct(private readonly string $levelCode, ?array $availableMonths = null)
    {
        $this->availableMonths = $availableMonths ?? IpsPbjAnalytics::availableMonths($levelCode);
    }

    /**
     * Selisih poin terhadap pembanding, dihitung dari nilai yang ditampilkan (satu desimal).
     *
     * @return array{delta: float, direction: string}|null null bila salah satu nilai belum ada
     */
    public static function change(?float $current, ?float $baseline): ?array
    {
        if ($current === null || $baseline === null) {
            return null;
        }
        $delta = round($current - $baseline, 1);

        return ['delta' => $delta, 'direction' => match (true) {
            $delta > 0 => 'up',
            $delta < 0 => 'down',
            default => 'flat',
        }];
    }

    /**
     * @param  array<string, mixed>  $ips  Hasil IpsPbjAnalytics::build()
     */
    public static function responses(array $ips): int
    {
        return (int) array_sum(array_column($ips['parties'], 'responses'));
    }

    /**
     * Penyebab perubahan IPS: sumbangan tiap unsur terhadap selisih IPS beserta perubahan butirnya,
     * penyumbang terbesar searah perubahan IPS lebih dulu. Bila pihak atau unsur yang dihitung berbeda,
     * bobotnya tidak sebanding sehingga 'amount' berisi perubahan nilai unsur saja.
     *
     * @param  array<string, mixed>  $current  Hasil IpsPbjAnalytics::build()
     * @param  array<string, mixed>|null  $baseline
     * @return array{is_contribution: bool, elements: list<array{key: string, label: string, party: string, current: float, baseline: float, amount: float, items: list<array{label: string, current: float, baseline: float, change: array{delta: float, direction: string}}>, unmatched_items: int}>}|null null bila tidak ada unsur yang dapat dibandingkan
     */
    public static function drivers(array $current, ?array $baseline): ?array
    {
        $total = self::change($current['value'], $baseline['value'] ?? null);
        if ($total === null) {
            return null;
        }

        $countedElements = self::countedElements($current);
        $isContribution = $countedElements === self::countedElements($baseline);
        $elements = [];
        foreach ($current['parties'] as $partyIndex => $party) {
            $baselineParty = $baseline['parties'][$partyIndex];
            $weight = $isContribution ? count($countedElements) * count($countedElements[$party['audience']] ?? []) : 1;
            foreach ($party['elements'] as $elementIndex => $element) {
                $baselineValue = $baselineParty['elements'][$elementIndex]['value'] ?? null;
                if ($element['value'] === null || $baselineValue === null) {
                    continue;
                }

                $elements[] = [
                    'key' => $party['audience'].'-'.$elementIndex,
                    'label' => $element['label'],
                    'party' => $party['label'],
                    'current' => $element['value'],
                    'baseline' => $baselineValue,
                    'amount' => ($element['value'] - $baselineValue) / $weight,
                    ...self::itemChanges($party['items'][$elementIndex], $baselineParty['items'][$elementIndex], $total['direction']),
                ];
            }
        }
        if ($elements === []) {
            return null;
        }

        return ['is_contribution' => $isContribution, 'elements' => self::sortByDirection($elements, fn (array $element): float => $element['amount'], $total['direction'])];
    }

    /**
     * Nilai periode-periode berurutan yang berakhir pada periode terpilih.
     *
     * @param  array<string, mixed>  $current  Hasil IpsPbjAnalytics::build() periode terpilih
     * @return list<TrendPoint>
     */
    public function periodSeries(IpsPbjPeriod $period, array $current): array
    {
        $points = [];
        for ($step = self::POINTS[$period->mode] - 1; $step > 0; $step--) {
            $earlier = $period->previous($step);
            $points[] = $this->point($earlier->shortLabel(), $this->buildPeriod($earlier));
        }
        $points[] = $this->point($period->shortLabel(), $current);

        return $this->withoutLeadingGaps($points);
    }

    /**
     * @param  array<string, mixed>  $current
     * @return Comparison
     */
    public function comparePeriod(array $current, IpsPbjPeriod $baseline): array
    {
        return $this->comparison($current, $this->buildPeriod($baseline), $baseline->label());
    }

    /**
     * Perkembangan nilai kumulatif pada setiap akhir bulan hingga bulan data terbaru, beserta
     * perbandingan dengan nilai kumulatif sebelum data bulan terbaru masuk.
     *
     * @param  array<string, mixed>  $current  Hasil IpsPbjAnalytics::build() seluruh data
     * @return array{points: list<TrendPoint>, comparison: Comparison|null}
     */
    public function cumulative(array $current): array
    {
        if ($this->availableMonths === []) {
            return ['points' => [], 'comparison' => null];
        }

        $latest = IpsPbjPeriod::month($this->availableMonths[0]);
        $points = [];
        $baseline = null;
        for ($step = self::POINTS['month'] - 1; $step > 0; $step--) {
            $month = $latest->previous($step);
            if ($baseline === null || $month->overlapsAnyMonth($this->availableMonths)) {
                $baseline = $this->buildUntil($month->to);
            }
            $points[] = $this->point($month->shortLabel(), $baseline);
        }
        $points[] = $this->point($latest->shortLabel(), $current);

        return [
            'points' => $this->withoutLeadingGaps($points),
            'comparison' => $this->comparison($current, $baseline, 'akhir '.$latest->previous()->label()),
        ];
    }

    /**
     * Ringkasan untuk kartu dasbor: tren kumulatif serta bulan data terbaru dibandingkan bulan
     * sebelumnya dan bulan yang sama tahun lalu.
     *
     * @param  array<string, mixed>  $current  Hasil IpsPbjAnalytics::build() seluruh data
     * @return array{points: list<TrendPoint>, comparison: Comparison|null, latest: array{label: string, value: float|null, responses: int, previous: Comparison, last_year: Comparison}|null}
     */
    public function dashboardSummary(array $current): array
    {
        $summary = [...$this->cumulative($current), 'latest' => null];
        if ($this->availableMonths === []) {
            return $summary;
        }

        $month = IpsPbjPeriod::month($this->availableMonths[0]);
        $latest = $this->cachedBuild($month->from, $month->to);

        return [...$summary, 'latest' => [
            'label' => $month->label(),
            'value' => $latest['value'],
            'responses' => self::responses($latest),
            'previous' => $this->comparePeriod($latest, $month->previous()),
            'last_year' => $this->comparePeriod($latest, $month->sameLastYear()),
        ]];
    }

    /**
     * Unsur yang memiliki nilai pada setiap pihak yang dihitung.
     *
     * @param  array<string, mixed>  $ips
     * @return array<string, list<string>>
     */
    private static function countedElements(array $ips): array
    {
        return collect($ips['parties'])
            ->mapWithKeys(fn (array $party): array => [$party['audience'] => collect($party['elements'])->whereNotNull('value')->pluck('label')->all()])
            ->filter()
            ->all();
    }

    /**
     * @param  list<array{key: string, label: string, value: float}>  $current
     * @param  list<array{key: string, label: string, value: float}>  $baseline
     * @return array{items: list<array{label: string, current: float, baseline: float, change: array{delta: float, direction: string}}>, unmatched_items: int}
     */
    private static function itemChanges(array $current, array $baseline, string $direction): array
    {
        $baselineValues = array_column($baseline, 'value', 'key');
        $items = [];
        foreach ($current as $item) {
            if (isset($baselineValues[$item['key']])) {
                $items[] = [
                    'label' => $item['label'],
                    'current' => $item['value'],
                    'baseline' => $baselineValues[$item['key']],
                    'change' => self::change($item['value'], $baselineValues[$item['key']]),
                ];
            }
        }

        return [
            'items' => self::sortByDirection($items, fn (array $item): float => $item['change']['delta'], $direction),
            'unmatched_items' => count($current) + count($baseline) - 2 * count($items),
        ];
    }

    /**
     * Kenaikan terbesar lebih dulu saat IPS naik; selain itu penurunan terbesar lebih dulu.
     *
     * @template TRow of array
     *
     * @param  list<TRow>  $rows
     * @param  callable(TRow): float  $value
     * @return list<TRow>
     */
    private static function sortByDirection(array $rows, callable $value, string $direction): array
    {
        return collect($rows)->sortBy($value, descending: $direction === 'up')->values()->all();
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>|null  $baseline
     * @return Comparison
     */
    private function comparison(array $current, ?array $baseline, string $label): array
    {
        $change = self::change($current['value'], $baseline['value'] ?? null);

        return [
            'label' => $label,
            'value' => $baseline['value'] ?? null,
            'responses' => $baseline === null ? 0 : self::responses($baseline),
            'change' => $change,
            'scope_changed' => $change !== null && $current['counted_labels'] !== $baseline['counted_labels'],
            'data' => $baseline,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $ips
     * @return TrendPoint
     */
    private function point(string $label, ?array $ips): array
    {
        return ['label' => $label, 'value' => $ips['value'] ?? null, 'responses' => $ips === null ? 0 : self::responses($ips)];
    }

    /**
     * @param  list<TrendPoint>  $points
     * @return list<TrendPoint>
     */
    private function withoutLeadingGaps(array $points): array
    {
        return collect($points)->skipUntil(fn (array $point): bool => $point['value'] !== null)->values()->all();
    }

    /**
     * Nilai seluruh data untuk dasbor. Halaman IPS PBJ menghitungnya langsung.
     *
     * @return array<string, mixed>
     */
    public function current(): array
    {
        return $this->cachedBuild(null, null);
    }

    /**
     * @return array<string, mixed>|null null bila tidak ada data sama sekali pada periode tersebut
     */
    private function buildPeriod(IpsPbjPeriod $period): ?array
    {
        return $period->overlapsAnyMonth($this->availableMonths) ? $this->cachedBuild($period->from, $period->to) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildUntil(Carbon $to): ?array
    {
        return min($this->availableMonths) <= $to->format('Y-m') ? $this->cachedBuild(null, $to) : null;
    }

    /**
     * Nilai yang di-cache ikut berganti saat datanya berubah; lihat fingerprint().
     *
     * @return array<string, mixed>
     */
    private function cachedBuild(?Carbon $from, ?Carbon $to): array
    {
        $key = implode(':', ['ips-pbj-trend-v2', $this->levelCode, $from?->toDateString() ?? 'awal', $to?->toDateString() ?? 'akhir', $this->fingerprint()]);

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn (): array => (new IpsPbjAnalytics($from, $to, $this->levelCode))->build());
    }

    /**
     * Berubah saat kuesioner masuk, diubah, atau dibatalkan, dan saat butir atau kluster diatur ulang,
     * sehingga riwayat lama tidak dibandingkan dengan nilai baru.
     */
    private function fingerprint(): string
    {
        return $this->fingerprint ??= md5((string) json_encode(array_map(
            fn (string $model): array => (array) $model::query()->toBase()->selectRaw('COUNT(*) as total, MAX(updated_at) as latest')->first(),
            [SurveySubmission::class, SurveyQuestion::class, SurveyCluster::class, SurveyClusterScheme::class],
        )));
    }
}
