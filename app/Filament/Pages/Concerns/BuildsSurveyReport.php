<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Services\SurveyReportAnalytics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Renderless;

/**
 * Filter & pembangunan data dashboard laporan kuesioner yang dipakai bersama
 * oleh laporan Peserta, Pengawas, dan Penyelenggara.
 */
trait BuildsSurveyReport
{
    public string $mode = 'all';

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

    public function mount(): void
    {
        $user = auth()->user();
        $isScoped = $user?->isLevelScopedOperator() ?? false;
        $allowedLevels = $isScoped ? array_map('strval', $user->allowedQuestionnaireLevelIds()) : [];

        $mode = (string) request()->query('mode', 'all');
        $this->mode = $isScoped ? 'all' : (in_array($mode, ['all', 'online', 'ujian_daerah'], true) ? $mode : 'all');

        // ponytail: multi-select via query params; upgrade to saved custom filter presets when requested.
        $rawLevels = request()->query('levels', request()->query('level'));
        $levelList = is_array($rawLevels) ? $rawLevels : (is_string($rawLevels) && $rawLevels !== 'all' ? explode(',', $rawLevels) : []);
        $allValidLevels = QuestionnaireLevel::query()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->levelIds = $isScoped ? $allowedLevels : array_values(array_intersect(array_map('strval', $levelList), $allValidLevels));
        $this->levelId = count($this->levelIds) === 1 ? $this->levelIds[0] : (count($this->levelIds) > 1 ? implode(',', $this->levelIds) : 'all');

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

        $this->levelOptions = QuestionnaireLevel::query()
            ->when($isScoped, fn (Builder $query) => $query->whereIn('id', $user->allowedQuestionnaireLevelIds()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        $this->programOptions = AssessmentSession::query()
            ->when($this->mode !== 'all', fn (Builder $query) => $query->where('delivery_mode', $this->mode))
            ->when($this->levelIds !== [], fn (Builder $query) => $query->whereIn('questionnaire_level_id', array_map('intval', $this->levelIds)))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        $rawPrograms = request()->query('programs', request()->query('program'));
        $programList = is_array($rawPrograms) ? $rawPrograms : (is_string($rawPrograms) && $rawPrograms !== 'all' ? explode(',', $rawPrograms) : []);
        $allValidPrograms = AssessmentSession::query()
            ->when($this->levelIds !== [], fn (Builder $query) => $query->whereIn('questionnaire_level_id', array_map('intval', $this->levelIds)))
            ->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->programIds = array_values(array_intersect(array_map('strval', $programList), $allValidPrograms));
        if ($isScoped) {
            $this->programIds = [];
        }
        $this->programId = count($this->programIds) === 1 ? $this->programIds[0] : (count($this->programIds) > 1 ? implode(',', $this->programIds) : 'all');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$from, $to] = $this->dateRange();

        return [
            'report' => (new SurveyReportAnalytics($this->audience(), [
                'mode' => $this->mode,
                'levels' => $this->levelIds,
                'programs' => $this->programIds,
                'level' => $this->levelIds === [] ? 'all' : $this->levelIds,
                'program' => $this->programIds === [] ? 'all' : $this->programIds,
                'from' => $from,
                'to' => $to,
                'period' => $this->period,
            ]))->build(),
            'audience' => $this->audience(),
            'audienceLabel' => match ($this->audience()) {
                'pengawas' => 'Pengawas',
                'pelaksana' => 'Penyelenggara',
                default => 'Peserta',
            },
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
        $allowedLevels = $isScoped ? array_map('strval', $user->allowedQuestionnaireLevelIds()) : [];
        $rawMode = (string) ($filters['mode'] ?? $this->mode);
        $mode = $isScoped ? 'all' : (in_array($rawMode, ['all', 'online', 'ujian_daerah'], true) ? $rawMode : 'all');

        $rawLevels = $filters['levels'] ?? [];
        $levelList = is_array($rawLevels) ? array_values(array_map('strval', $rawLevels)) : [];
        if ($isScoped) {
            $levelList = $allowedLevels;
        }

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

        return (new SurveyReportAnalytics($this->audience(), [
            'mode' => $mode,
            'levels' => $levelList,
            'programs' => $programList,
            'level' => $levelList === [] ? 'all' : $levelList,
            'program' => $programList === [] ? 'all' : $programList,
            'from' => $from,
            'to' => $to,
            'period' => $period,
        ]))->build();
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

            return [$from, $from->copy()->endOfYear()];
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
        return match ($this->mode) {
            'online' => 'Online',
            'ujian_daerah' => 'Ujian Daerah (Onsite)',
            default => 'Semua mode',
        };
    }

    public function getLevelLabel(): string
    {
        $count = count($this->levelIds);
        if ($count === 0) {
            return 'Semua level';
        }
        if ($count === 1) {
            return (string) ($this->levelOptions[$this->levelIds[0]] ?? '1 level terpilih');
        }

        return $count.' level terpilih';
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
            'year' => 'Tahunan '.$this->year,
            'all' => 'Semua periode',
            'custom' => 'Rentang khusus',
            default => '12 bulan terakhir',
        };
    }
}
