<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\AssessmentSession;
use App\Models\QuestionnaireLevel;
use App\Services\SurveyReportAnalytics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Filter & pembangunan data dashboard laporan kuesioner yang dipakai bersama
 * oleh laporan Peserta, Pengawas, dan Penyelenggara.
 */
trait BuildsSurveyReport
{
    public string $mode = 'all';

    public string $levelId = 'all';

    public string $programId = 'all';

    public string $period = 'all';

    public ?string $startDate = null;

    public ?string $endDate = null;

    /** @var array<int|string, string> */
    public array $levelOptions = [];

    /** @var array<int|string, string> */
    public array $programOptions = [];

    abstract protected function audience(): string;

    public function mount(): void
    {
        $mode = (string) request()->query('mode', 'all');
        $this->mode = in_array($mode, ['all', 'online', 'ujian_daerah'], true) ? $mode : 'all';

        $levelId = (string) request()->query('level', 'all');
        $this->levelId = $levelId === 'all' || QuestionnaireLevel::query()->whereKey($levelId)->exists() ? $levelId : 'all';

        $period = (string) request()->query('period', 'all');
        $this->period = in_array($period, ['7d', '30d', '90d', '12m', 'last_month', 'this_year', 'all', 'custom'], true) ? $period : 'all';

        $this->startDate = $this->validatedDate(request()->query('start_date'));
        $this->endDate = $this->validatedDate(request()->query('end_date'));
        if ($this->startDate && $this->endDate && $this->startDate > $this->endDate) {
            [$this->startDate, $this->endDate] = [$this->endDate, $this->startDate];
        }
        if ($this->startDate || $this->endDate) {
            $this->period = 'custom';
        }

        $programId = (string) request()->query('program', 'all');
        $this->programId = $programId === 'all' || AssessmentSession::query()->whereKey($programId)->exists() ? $programId : 'all';

        $this->levelOptions = QuestionnaireLevel::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        $this->programOptions = AssessmentSession::query()
            ->when($this->mode !== 'all', fn (Builder $query) => $query->where('delivery_mode', $this->mode))
            ->when($this->levelId !== 'all', fn (Builder $query) => $query->where('questionnaire_level_id', (int) $this->levelId))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();

        if ($this->programId !== 'all' && ! array_key_exists((int) $this->programId, $this->programOptions)) {
            $this->programId = 'all';
        }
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
                'level' => $this->levelId,
                'program' => $this->programId,
                'from' => $from,
                'to' => $to,
            ]))->build(),
            'audience' => $this->audience(),
            'audienceLabel' => match ($this->audience()) {
                'pengawas' => 'Pengawas',
                'pelaksana' => 'Penyelenggara',
                default => 'Peserta',
            },
        ];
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
        if ($this->startDate || $this->endDate) {
            return [
                $this->startDate ? Carbon::parse($this->startDate)->startOfDay() : null,
                $this->endDate ? Carbon::parse($this->endDate)->endOfDay() : null,
            ];
        }

        $now = now();
        $from = match ($this->period) {
            '7d' => $now->copy()->subDays(6)->startOfDay(),
            '30d' => $now->copy()->subDays(29)->startOfDay(),
            '90d' => $now->copy()->subDays(89)->startOfDay(),
            '12m' => $now->copy()->subMonths(12)->startOfDay(),
            'last_month' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
            'this_year' => $now->copy()->startOfYear(),
            default => null,
        };
        $to = $this->period === 'last_month' ? $now->copy()->subMonthNoOverflow()->endOfMonth() : null;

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
        return $this->levelId === 'all' ? 'Semua level' : (string) ($this->levelOptions[$this->levelId] ?? 'Level terpilih');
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
            'all' => 'Semua periode',
            'custom' => 'Rentang khusus',
            default => '12 bulan terakhir',
        };
    }
}
