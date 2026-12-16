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
 * (Level 1 atau Non Level 1) untuk satu bulan pelaksanaan (periode) dan seluruh data (kumulatif).
 */
class IpsPbjReport extends Page
{
    protected string $view = 'filament.pages.ips-pbj-report';

    protected static ?string $title = 'Indeks Pengelolaan Sertifikasi PBJ';

    protected static ?string $navigationLabel = 'IPS PBJ';

    protected static string|\UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = 0;

    #[Url(as: 'level')]
    public string $level = LevelOneClusterCatalog::LEVEL_CODE;

    #[Url(as: 'bulan')]
    public string $month = '';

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
        $this->refreshMonths(keepSelection: true);
    }

    public function updatedLevel(): void
    {
        if (! array_key_exists($this->level, self::accessibleLevels())) {
            $this->level = (string) array_key_first(self::accessibleLevels());
        }
        $this->refreshMonths(keepSelection: false);
    }

    private function refreshMonths(bool $keepSelection): void
    {
        $this->monthOptions = IpsPbjAnalytics::availableMonths($this->level);
        if (! $keepSelection || ! in_array($this->month, $this->monthOptions, true)) {
            $this->month = $this->monthOptions[0] ?? '';
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $periodStart = $this->month !== '' ? Carbon::createFromFormat('!Y-m', $this->month) : null;

        return [
            'levelOptions' => self::accessibleLevels(),
            'levelLabel' => IpsPbjAnalytics::levelLabel($this->level),
            'isLevelOne' => $this->level === LevelOneClusterCatalog::LEVEL_CODE,
            'period' => $periodStart ? (new IpsPbjAnalytics($periodStart, $periodStart->copy()->endOfMonth(), $this->level))->build() : null,
            'periodLabel' => $periodStart?->translatedFormat('F Y'),
            'cumulative' => (new IpsPbjAnalytics(levelCode: $this->level))->build(),
            'monthLabels' => collect($this->monthOptions)
                ->mapWithKeys(fn (string $month): array => [$month => Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y')])
                ->all(),
        ];
    }
}
