<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\QuestionnaireLevel;
use App\Services\IpsPbjAnalytics;
use App\Support\LevelOneClusterCatalog;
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
     * Rentang tanggal periode yang dipilih beserta labelnya; null bila periode belum lengkap.
     *
     * @return array{from: Carbon, to: Carbon, label: string}|null
     */
    public function resolvePeriod(): ?array
    {
        return match ($this->periodMode) {
            'quarter' => $this->quarterPeriod(),
            'year' => $this->yearPeriod(),
            'custom' => $this->customPeriod(),
            default => $this->monthPeriod(),
        };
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

    /**
     * @return array{from: Carbon, to: Carbon, label: string}|null
     */
    private function monthPeriod(): ?array
    {
        if (preg_match('/^\d{4}-\d{2}$/', $this->month) !== 1) {
            return null;
        }
        $from = Carbon::createFromFormat('!Y-m', $this->month);

        return ['from' => $from, 'to' => $from->copy()->endOfMonth(), 'label' => $from->translatedFormat('F Y')];
    }

    /**
     * @return array{from: Carbon, to: Carbon, label: string}|null
     */
    private function quarterPeriod(): ?array
    {
        if (preg_match('/^\d{4}$/', $this->year) !== 1) {
            return null;
        }
        $this->normalizeQuarters();
        $from = Carbon::create((int) $this->year, ($this->quarterFrom - 1) * 3 + 1, 1)->startOfDay();
        $to = Carbon::create((int) $this->year, $this->quarterTo * 3, 1)->endOfMonth();
        $quarters = implode(' + ', array_map(fn (int $quarter): string => 'TW '.$quarter, range($this->quarterFrom, $this->quarterTo)));

        return ['from' => $from, 'to' => $to, 'label' => $quarters.' '.$this->year];
    }

    /**
     * @return array{from: Carbon, to: Carbon, label: string}|null
     */
    private function yearPeriod(): ?array
    {
        if (preg_match('/^\d{4}$/', $this->year) !== 1) {
            return null;
        }
        $from = Carbon::create((int) $this->year, 1, 1)->startOfDay();

        return ['from' => $from, 'to' => $from->copy()->endOfYear(), 'label' => 'Tahun '.$this->year];
    }

    /**
     * @return array{from: Carbon, to: Carbon, label: string}|null
     */
    private function customPeriod(): ?array
    {
        $from = $this->parseDate($this->startDate);
        $to = $this->parseDate($this->endDate);
        if ($from === null || $to === null) {
            return null;
        }
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from->startOfDay(),
            'to' => $to->endOfDay(),
            'label' => $from->translatedFormat('j M Y').' – '.$to->translatedFormat('j M Y'),
        ];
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
            'levelOptions' => self::accessibleLevels(),
            'levelLabel' => IpsPbjAnalytics::levelLabel($this->level),
            'isLevelOne' => $this->level === LevelOneClusterCatalog::LEVEL_CODE,
            'period' => $resolvedPeriod ? (new IpsPbjAnalytics($resolvedPeriod['from'], $resolvedPeriod['to'], $this->level))->build() : null,
            'periodLabel' => $resolvedPeriod['label'] ?? null,
            'periodModes' => self::PERIOD_MODES,
            'quarterOptions' => self::QUARTERS,
            'yearOptions' => $this->yearOptions(),
            'cumulative' => (new IpsPbjAnalytics(levelCode: $this->level))->build(),
            'monthLabels' => collect($this->monthOptions)
                ->mapWithKeys(fn (string $month): array => [$month => Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y')])
                ->all(),
        ];
    }
}
