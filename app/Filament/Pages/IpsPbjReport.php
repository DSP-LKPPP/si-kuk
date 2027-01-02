<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\RefreshesReportData;
use App\Models\QuestionnaireLevel;
use App\Services\IpsPbjAnalytics;
use App\Services\IpsPbjTrend;
use App\Support\IpsPbjPeriod;
use App\Support\LevelOneClusterCatalog;
use App\Support\ReportCache;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * Indeks Pengelolaan Sertifikasi (IPS) PBJ: kesimpulan seluruh Google Form satu level kuesioner
 * (Level 1 atau Non Level 1) untuk satu periode pilihan (bulan, triwulan, tahun, atau rentang tanggal)
 * dan seluruh data (kumulatif).
 */
class IpsPbjReport extends Page
{
    use RefreshesReportData;

    /** @var array<string, string> */
    public const PERIOD_MODES = [
        'month' => 'Bulanan',
        'quarter' => 'Triwulan (TW)',
        'year' => 'Tahunan',
        'custom' => 'Rentang tanggal',
    ];

    /** @var array<int, string> */
    public const QUARTERS = [
        1 => 'TW 1 · Jan–Mar',
        2 => 'TW 2 · Apr–Jun',
        3 => 'TW 3 · Jul–Sep',
        4 => 'TW 4 · Okt–Des',
    ];

    /** @var array<string, array<string, string>> jenis periode => pilihan pembanding */
    public const COMPARISONS = [
        'month' => ['previous' => 'Bulan sebelumnya', 'last_year' => 'Bulan sama tahun lalu'],
        'quarter' => ['previous' => 'Triwulan sebelumnya', 'last_year' => 'Triwulan sama tahun lalu'],
        'year' => ['previous' => 'Tahun sebelumnya'],
        'custom' => ['previous' => 'Rentang sebelumnya', 'last_year' => 'Rentang sama tahun lalu'],
    ];

    protected string $view = 'filament.pages.ips-pbj-report';

    protected static ?string $title = 'Indeks Pengelolaan Sertifikasi PBJ';

    protected static ?string $navigationLabel = 'IPS PBJ';

    protected static string|\UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = 0;

    #[Url(as: 'level')]
    public string $level = LevelOneClusterCatalog::LEVEL_CODE;

    #[Url(as: 'periode')]
    public string $periodMode = 'month';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'tahun')]
    public string $year = '';

    #[Url(as: 'tw_dari')]
    public int $quarterFrom = 1;

    #[Url(as: 'tw_sampai')]
    public int $quarterTo = 1;

    #[Url(as: 'dari')]
    public string $startDate = '';

    #[Url(as: 'sampai')]
    public string $endDate = '';

    #[Url(as: 'banding')]
    public string $comparison = 'previous';

    /** @var list<string> */
    public array $monthOptions = [];

    /**
     * Level IPS yang boleh dilihat pengguna. Operator berlingkup level hanya melihat level yang
     * diizinkan (tanpa daftar level = semua).
     *
     * @return array<string, string> kode level => label
     */
    public static function accessibleLevels(): array
    {
        $levels = collect(IpsPbjAnalytics::LEVELS)->map(fn (array $level): string => $level['label'])->all();
        $user = auth()->user();
        if ($user === null) {
            return [];
        }
        if (! $user->isLevelScopedOperator() || $user->allowedQuestionnaireLevelIds() === []) {
            return $levels;
        }

        $allowedCodes = QuestionnaireLevel::query()->whereIn('id', $user->allowedQuestionnaireLevelIds())->pluck('code')->all();

        return array_intersect_key($levels, array_flip($allowedCodes));
    }

    public static function canAccess(): bool
    {
        return self::accessibleLevels() !== [];
    }

    public function mount(): void
    {
        $levels = self::accessibleLevels();
        if (! array_key_exists($this->level, $levels)) {
            $this->level = (string) array_key_first($levels);
        }
        if (! array_key_exists($this->periodMode, self::PERIOD_MODES)) {
            $this->periodMode = 'month';
        }
        $this->normalizeComparison();
        $this->refreshMonths(keepSelection: true);
        $this->normalizeQuarters();
    }

    public function updatedLevel(): void
    {
        if (! array_key_exists($this->level, self::accessibleLevels())) {
            $this->level = (string) array_key_first(self::accessibleLevels());
        }
        $this->refreshMonths(keepSelection: false);
    }

    public function updatedPeriodMode(): void
    {
        if (! array_key_exists($this->periodMode, self::PERIOD_MODES)) {
            $this->periodMode = 'month';
        }
        $this->normalizeComparison();
    }

    public function updatedComparison(): void
    {
        $this->normalizeComparison();
    }

    public function updatedQuarterFrom(): void
    {
        $this->normalizeQuarters();
        $this->quarterTo = max($this->quarterTo, $this->quarterFrom);
    }

    public function updatedQuarterTo(): void
    {
        $this->normalizeQuarters();
        $this->quarterFrom = min($this->quarterFrom, $this->quarterTo);
    }

    public function applyQuarterPreset(int $from, int $to): void
    {
        $this->quarterFrom = $from;
        $this->quarterTo = $to;
        $this->normalizeQuarters();
    }

    /**
     * Tahun yang memiliki data pelaksanaan pada level ini, terbaru lebih dulu.
     *
     * @return list<string>
     */
    public function yearOptions(): array
    {
        $years = array_values(array_unique(array_map(fn (string $month): string => substr($month, 0, 4), $this->monthOptions)));

        return $years !== [] ? $years : [(string) now()->year];
    }

    /**
     * Periode yang dipilih; null bila periode belum lengkap.
     */
    public function resolvePeriod(): ?IpsPbjPeriod
    {
        return match ($this->periodMode) {
            'quarter' => $this->quarterPeriod(),
            'year' => $this->yearPeriod(),
            'custom' => $this->customPeriod(),
            default => $this->monthPeriod(),
        };
    }

    private function normalizeComparison(): void
    {
        if (! array_key_exists($this->comparison, self::COMPARISONS[$this->periodMode] ?? [])) {
            $this->comparison = 'previous';
        }
    }

    private function refreshMonths(bool $keepSelection): void
    {
        $this->monthOptions = IpsPbjAnalytics::availableMonths($this->level);
        if (! $keepSelection || ! in_array($this->month, $this->monthOptions, true)) {
            $this->month = $this->monthOptions[0] ?? '';
        }
        if (! $keepSelection || ! in_array($this->year, $this->yearOptions(), true)) {
            $this->year = $this->yearOptions()[0];
        }
    }

    private function normalizeQuarters(): void
    {
        $this->quarterFrom = max(1, min(4, $this->quarterFrom));
        $this->quarterTo = max(1, min(4, $this->quarterTo));
        if ($this->quarterTo < $this->quarterFrom) {
            [$this->quarterFrom, $this->quarterTo] = [$this->quarterTo, $this->quarterFrom];
        }
    }

    private function monthPeriod(): ?IpsPbjPeriod
    {
        if (preg_match('/^\d{4}-\d{2}$/', $this->month) !== 1) {
            return null;
        }

        return IpsPbjPeriod::month($this->month);
    }

    private function quarterPeriod(): ?IpsPbjPeriod
    {
        if (preg_match('/^\d{4}$/', $this->year) !== 1) {
            return null;
        }
        $this->normalizeQuarters();
        $from = Carbon::create((int) $this->year, ($this->quarterFrom - 1) * 3 + 1, 1)->startOfDay();
        $to = Carbon::create((int) $this->year, $this->quarterTo * 3, 1)->endOfMonth();

        return new IpsPbjPeriod('quarter', $from, $to);
    }

    private function yearPeriod(): ?IpsPbjPeriod
    {
        if (preg_match('/^\d{4}$/', $this->year) !== 1) {
            return null;
        }
        $from = Carbon::create((int) $this->year, 1, 1)->startOfDay();

        return new IpsPbjPeriod('year', $from, $from->copy()->endOfYear());
    }

    private function customPeriod(): ?IpsPbjPeriod
    {
        $from = $this->parseDate($this->startDate);
        $to = $this->parseDate($this->endDate);
        if ($from === null || $to === null) {
            return null;
        }
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return new IpsPbjPeriod('custom', $from, $to);
    }

    private function parseDate(string $value): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resolvedPeriod = $this->resolvePeriod();

        return [
            ...ReportCache::remember(
                'ips-halaman',
                [$this->level, $this->monthOptions, $resolvedPeriod?->mode, $resolvedPeriod?->from, $resolvedPeriod?->to, $this->comparison],
                fn (): array => $this->indexData($resolvedPeriod),
            ),
            'takenAt' => ReportCache::takenAt('ips-halaman'),
            'levelOptions' => self::accessibleLevels(),
            'levelLabel' => IpsPbjAnalytics::levelLabel($this->level),
            'isLevelOne' => $this->level === LevelOneClusterCatalog::LEVEL_CODE,
            'periodLabel' => $resolvedPeriod?->label(),
            'comparisonOptions' => self::COMPARISONS[$this->periodMode] ?? [],
            'periodModes' => self::PERIOD_MODES,
            'quarterOptions' => self::QUARTERS,
            'yearOptions' => $this->yearOptions(),
            'monthLabels' => collect($this->monthOptions)
                ->mapWithKeys(fn (string $month): array => [$month => Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y')])
                ->all(),
        ];
    }

    /**
     * @return array{period: array<string, mixed>|null, periodTrend: array<string, mixed>|null, drivers: array<string, mixed>|null, cumulative: array<string, mixed>, cumulativeTrend: array<string, mixed>}
     */
    private function indexData(?IpsPbjPeriod $resolvedPeriod): array
    {
        $trend = new IpsPbjTrend($this->level, $this->monthOptions);
        $cumulative = $trend->build();
        $period = $resolvedPeriod ? $trend->build($resolvedPeriod->from, $resolvedPeriod->to) : null;
        $comparison = $resolvedPeriod
            ? $trend->comparePeriod($period, $this->comparison === 'last_year' ? $resolvedPeriod->sameLastYear() : $resolvedPeriod->previous())
            : null;

        return [
            'period' => $period,
            'periodTrend' => $resolvedPeriod ? [
                'points' => $trend->periodSeries($resolvedPeriod, $period),
                'comparison' => $comparison,
            ] : null,
            'drivers' => $comparison ? IpsPbjTrend::drivers($period, $comparison['data']) : null,
            'cumulative' => $cumulative,
            'cumulativeTrend' => $trend->cumulative($cumulative),
        ];
    }
}
