<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Services\SurveyReportAnalytics;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\ReportCache;
use App\Support\RespondentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Renderless;

/**
 * Filter & pembangunan data laporan kuesioner. Satu halaman laporan = satu Google Form: jenis
 * responden (audience) dan level kuesioner (Level 1 / Non Level 1) tetap, sehingga filter yang
 * tersedia hanya yang relevan: mode/lokasi ujian, program/pelaksana, periode, dan skema (Non Level 1).
 */
trait BuildsSurveyReport
{
    public string $mode = 'all';

    /** @var list<string> Skema Uji Kompetensi terpilih (Non Level 1). */
    public array $skemas = [];

    /** @var list<string> */
    public array $skemaOptions = [];

    public string $reportLevelName = '';

    public string $reportLevelShortName = '';

    /** @var list<string> */
    public array $levelIds = [];

    /** @var list<string> */
    public array $programIds = [];

    public string $levelId = 'all';

    public string $programId = 'all';

    public string $period = 'all';

    public int $year = 0;

    public int $quarter = 1;

    public ?string $startDate = null;

    public ?string $endDate = null;

    /** @var array<int|string, string> */
    public array $levelOptions = [];

    /** @var array<int|string, string> */
    public array $programOptions = [];

    abstract protected function audience(): string;

    /**
     * Kode level kuesioner (Google Form) laporan ini, mis. level_1 atau non_level_1.
     */
    abstract protected function reportLevelCode(): string;

    public function isNonLevelOneReport(): bool
    {
        return $this->reportLevelCode() === NonLevelOneClusterCatalog::LEVEL_CODE;
    }

    protected function mountReportFilters(): void
    {
        $user = auth()->user();
        $isScoped = $user?->isLevelScopedOperator() ?? false;

        $mode = (string) request()->query('mode', 'all');
        $this->mode = $isScoped ? 'all' : (array_key_exists($mode, $this->modeOptions()) ? $mode : 'all');

        // Level tidak dipilih di filter: setiap tab laporan sudah satu level (satu Google Form).
        $level = QuestionnaireLevel::query()->where('code', $this->reportLevelCode())->first();
        $this->reportLevelName = (string) $level?->name;
        $this->reportLevelShortName = (string) $level?->shortName();
        $this->levelIds = [];
        $this->levelId = 'all';

        $period = (string) request()->query('period', 'all');
        $this->period = in_array($period, ['7d', '30d', '90d', '12m', 'last_month', 'this_year', 'quarter', 'year', 'all', 'custom'], true) ? $period : 'all';
        $this->year = $this->validatedYear(request()->query('year'));
        $this->quarter = $this->validatedQuarter(request()->query('quarter'));

        $this->startDate = $this->validatedDate(request()->query('start_date'));
        $this->endDate = $this->validatedDate(request()->query('end_date'));
        if ($this->startDate && $this->endDate && $this->startDate > $this->endDate) {
            [$this->startDate, $this->endDate] = [$this->endDate, $this->startDate];
        }
        if (in_array($this->period, ['quarter', 'year'], true)) {
            $this->startDate = null;
            $this->endDate = null;
        } elseif ($this->startDate || $this->endDate) {
            $this->period = 'custom';
        }

        $this->levelOptions = [];

        $this->programOptions = $this->reportSessionQuery()
            ->when($this->mode !== 'all' && ! $this->isNonLevelOneReport(), fn (Builder $query) => $query->where('delivery_mode', $this->mode))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        $rawPrograms = request()->query('programs', request()->query('program'));
        $programList = is_array($rawPrograms) ? $rawPrograms : (is_string($rawPrograms) && $rawPrograms !== 'all' ? explode(',', $rawPrograms) : []);
        $allValidPrograms = $programList === [] ? [] : $this->reportSessionQuery()->whereKey($programList)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->programIds = array_values(array_intersect(array_map('strval', $programList), $allValidPrograms));
        if ($isScoped) {
            $this->programIds = [];
        }
        $this->programId = count($this->programIds) === 1 ? $this->programIds[0] : (count($this->programIds) > 1 ? implode(',', $this->programIds) : 'all');

        $skemaOptions = (new SurveyReportAnalytics($this->audience(), ['mode' => 'all', 'level_code' => $this->reportLevelCode()]))->skemaOptions();
        if ($this->isNonLevelOneReport() || count($skemaOptions) > 1) {
            $this->skemaOptions = $skemaOptions;
            $rawSkemas = request()->query('skema', []);
            $this->skemas = array_values(array_intersect(array_map('strval', is_array($rawSkemas) ? $rawSkemas : [$rawSkemas]), $this->skemaOptions));
        }
    }

    /**
     * Level dengan satu skema saja (mis. Level 1) tidak perlu filter skema.
     */
    public function hasSkemaFilter(): bool
    {
        return $this->isNonLevelOneReport() || $this->skemaOptions !== [];
    }

    /**
     * Data Pelaksana Ujian milik level laporan ini (Level 1 juga memuat sesi tanpa level).
     *
     * @return Builder<AssessmentSession>
     */
    private function reportSessionQuery(): Builder
    {
        $levelCode = $this->reportLevelCode();

        return AssessmentSession::query()->where(fn (Builder $query) => $query
            ->whereHas('questionnaireLevel', fn (Builder $level) => $level->where('code', $levelCode))
            ->when($levelCode === LevelOneClusterCatalog::LEVEL_CODE, fn (Builder $levelOne) => $levelOne->orWhereNull('questionnaire_level_id')));
    }

    /**
     * Filter analitik untuk halaman ini.
     *
     * @param  list<string>  $programIds
     * @param  list<string>  $skemas
     * @return array<string, mixed>
     */
    private function reportFilters(string $mode, array $programIds, array $skemas, ?Carbon $from, ?Carbon $to, string $period): array
    {
        return [
            'mode' => $mode,
            'level_code' => $this->reportLevelCode(),
            'levels' => [],
            'level' => 'all',
            'programs' => $programIds,
            'program' => $programIds === [] ? 'all' : $programIds,
            'skema' => $skemas,
            'from' => $from,
            'to' => $to,
            'period' => $period,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$from, $to] = $this->dateRange();

        return [
            'report' => (new SurveyReportAnalytics(
                $this->audience(),
                $this->reportFilters($this->mode, $this->programIds, $this->skemas, $from, $to, $this->period),
            ))->cached(),
            'audience' => $this->audience(),
            'reportTabs' => $reportTabs = static::reportTabs(),
            'tabResponses' => $reportTabs[$this->reportLevelCode()]['audiences'][$this->audience()] ?? 0,
            'takenAt' => ReportCache::takenAt('kuesioner', 'jumlah-respons'),
            'isNonLevelOneReport' => $this->isNonLevelOneReport(),
            'audienceLabel' => RespondentType::label($this->audience()),
        ];
    }

    /**
     * Menghitung ulang data grafik ketika pengguna menerapkan filter tingkat lanjut (advanced filter)
     * pada grafik yang sedang berada dalam mode layar penuh, tanpa mengubah filter halaman utama.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    #[Renderless]
    public function filterFullscreenChartData(array $filters): array
    {
        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }

        $user = auth()->user();
        $isScoped = $user?->isLevelScopedOperator() ?? false;
        $rawMode = (string) ($filters['mode'] ?? $this->mode);
        $mode = $isScoped ? 'all' : (array_key_exists($rawMode, $this->modeOptions()) ? $rawMode : 'all');

        $rawSkemas = $filters['skema'] ?? $this->skemas;
        $skemaList = array_values(array_intersect(array_map('strval', is_array($rawSkemas) ? $rawSkemas : []), $this->skemaOptions));

        $rawPrograms = $filters['programs'] ?? [];
        $programList = is_array($rawPrograms) ? array_values(array_map('strval', $rawPrograms)) : [];
        if ($isScoped) {
            $programList = [];
        }

        $rawPeriod = (string) ($filters['period'] ?? 'all');
        $period = in_array($rawPeriod, ['7d', '30d', '90d', '12m', 'last_month', 'this_year', 'quarter', 'year', 'all', 'custom'], true)
            ? $rawPeriod
            : 'all';

        $year = $this->validatedYear($filters['year'] ?? $this->year);
        $quarter = $this->validatedQuarter($filters['quarter'] ?? $this->quarter);
        $startDate = $this->validatedDate($filters['start_date'] ?? null);
        $endDate = $this->validatedDate($filters['end_date'] ?? null);
        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        if (! in_array($period, ['quarter', 'year'], true) && ($startDate || $endDate)) {
            $period = 'custom';
        }

        [$from, $to] = $this->resolveCustomDateRange($period, $startDate, $endDate, $year, $quarter);

        return (new SurveyReportAnalytics($this->audience(), $this->reportFilters($mode, $programList, $skemaList, $from, $to, $period)))->cached();
    }

    private function validatedYear(mixed $value): int
    {
        $year = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($year) && $year >= 1900 && $year <= now()->year + 1
        ? $year
        : now()->year;
    }

    private function validatedQuarter(mixed $value): int
    {
        $quarter = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($quarter) && in_array($quarter, [1, 2, 3, 4], true)
        ? $quarter
        : (int) ceil(now()->month / 3);
    }

    private function validatedDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function dateRange(): array
    {
        return $this->resolveCustomDateRange($this->period, $this->startDate, $this->endDate, $this->year, $this->quarter);
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function resolveCustomDateRange(string $period, ?string $startDate, ?string $endDate, int $year, int $quarter): array
    {
        if ($period === 'quarter') {
            $from = Carbon::createFromDate($year, (($quarter - 1) * 3) + 1, 1)->startOfDay();

            return [$from, $from->copy()->addMonths(3)->subDay()->endOfDay()];
        }

        if ($period === 'year') {
            $from = Carbon::createFromDate($year, 1, 1)->startOfYear();
            $lastQuarter = $this->annualQuarterCount($year);

            return [$from, Carbon::createFromDate($year, $lastQuarter * 3, 1)->endOfMonth()->endOfDay()];
        }

        if ($period === 'custom' && ($startDate || $endDate)) {
            return [
                $startDate ? Carbon::parse($startDate)->startOfDay() : null,
                $endDate ? Carbon::parse($endDate)->endOfDay() : null,
            ];
        }

        $now = now();
        $from = match ($period) {
            '7d' => $now->copy()->subDays(6)->startOfDay(),
            '30d' => $now->copy()->subDays(29)->startOfDay(),
            '90d' => $now->copy()->subDays(89)->startOfDay(),
            '12m' => $now->copy()->subMonths(12)->startOfDay(),
            'last_month' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
            'this_year' => $now->copy()->startOfYear(),
            default => null,
        };
        $to = $period === 'last_month' ? $now->copy()->subMonthNoOverflow()->endOfMonth() : null;

        return [$from, $to];
    }

    public function getModeLabel(): string
    {
        return $this->modeOptions()[$this->mode] ?? $this->modeOptions()['all'];
    }

    /**
     * Non Level 1 menyaring lokasi yang dijawab responden, laporan lain menyaring jenis TUK.
     *
     * @return array<string, string>
     */
    public function modeOptions(): array
    {
        return $this->isNonLevelOneReport()
            ? ['all' => 'Semua lokasi', 'online' => 'Online', 'ujian_daerah' => 'Offline']
            : ['all' => 'Semua jenis TUK', ...TukType::options()];
    }

    public function getLevelLabel(): string
    {
        return $this->reportLevelName !== '' ? $this->reportLevelName : 'Level kuesioner';
    }

    public function getSkemaLabel(): string
    {
        return match (count($this->skemas)) {
            0 => 'Semua skema',
            1 => $this->skemas[0],
            default => count($this->skemas).' skema terpilih',
        };
    }

    public function getProgramLabel(): string
    {
        $count = count($this->programIds);
        if ($count === 0) {
            return 'Semua program';
        }
        if ($count === 1) {
            return (string) ($this->programOptions[$this->programIds[0]] ?? '1 program terpilih');
        }

        return $count.' program terpilih';
    }

    public function getPeriodLabel(): string
    {
        if ($this->startDate || $this->endDate) {
            return ($this->startDate ? Carbon::parse($this->startDate)->translatedFormat('d M Y') : 'Awal data')
                .' – '.($this->endDate ? Carbon::parse($this->endDate)->translatedFormat('d M Y') : 'Sekarang');
        }

        return match ($this->period) {
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
            '90d' => '90 hari terakhir',
            'last_month' => 'Bulan lalu',
            'this_year' => 'Tahun ini',
            'quarter' => 'TW '.$this->quarter.' '.$this->year,
            'year' => 'Tahunan '.$this->year.' ('.$this->annualQuarterRangeLabel($this->year).')',
            'all' => 'Semua periode',
            'custom' => 'Rentang khusus',
            default => '12 bulan terakhir',
        };
    }

    /**
     * Jumlah triwulan yang tercakup laporan tahunan: tahun berjalan dihitung kumulatif sampai TW
     * berjalan (mis. TW 3 = TW 1 + TW 2 + TW 3); tahun yang sudah lewat atau yang akan datang mencakup TW 1–TW 4.
     */
    public function annualQuarterCount(int $year): int
    {
        $now = now();

        return $year === $now->year ? (int) $now->quarter : 4;
    }

    public function annualQuarterRangeLabel(int $year): string
    {
        $lastQuarter = $this->annualQuarterCount($year);

        return $lastQuarter === 1 ? 'TW 1' : 'TW 1–TW '.$lastQuarter;
    }

    /**
     * Ringkasan indikator per triwulan untuk buku laporan tahunan (dipanggil saat buku disiapkan).
     *
     * @return list<array{quarter: int, label: string, responses: int, programs: int, index: float|null, completion: float, issues: int, issue_rate: float}>
     */
    #[Renderless]
    public function annualQuarterSummaries(): array
    {
        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }

        $summaries = [];
        foreach (range(1, $this->annualQuarterCount($this->year)) as $quarterNumber) {
            [$from, $to] = $this->resolveCustomDateRange('quarter', null, null, $this->year, $quarterNumber);
            $kpis = (new SurveyReportAnalytics($this->audience(), $this->reportFilters($this->mode, $this->programIds, $this->skemas, $from, $to, 'quarter')))->cached()['kpis'];
            $summaries[] = [
                'quarter' => $quarterNumber,
                'label' => 'TW '.$quarterNumber,
                'responses' => (int) $kpis['responses'],
                'programs' => (int) $kpis['programs'],
                'index' => $kpis['index'],
                'completion' => (float) $kpis['completion'],
                'issues' => (int) $kpis['issues'],
                'issue_rate' => (float) $kpis['issue_rate'],
            ];
        }

        return $summaries;
    }
}
