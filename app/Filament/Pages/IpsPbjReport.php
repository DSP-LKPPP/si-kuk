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
 * Indeks Pengelolaan Sertifikasi (IPS) PBJ Level 1: gabungan nilai Peserta, PUK, dan Pengawas
 * untuk satu bulan pelaksanaan (periode) dan seluruh data (kumulatif).
 */
class IpsPbjReport extends Page
{
    protected string $view = 'filament.pages.ips-pbj-report';

    protected static ?string $title = 'Indeks Pengelolaan Sertifikasi PBJ';

    protected static ?string $navigationLabel = 'IPS PBJ';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = 0;

    #[Url(as: 'bulan')]
    public string $month = '';

    /** @var list<string> */
    public array $monthOptions = [];

    /**
     * Operator berlingkup level hanya melihat IPS bila Level 1 termasuk level yang diizinkan.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }
        if (! $user->isLevelScopedOperator()) {
            return true;
        }

        $allowedLevels = $user->allowedQuestionnaireLevelIds();
        $levelOneId = QuestionnaireLevel::query()->where('code', LevelOneClusterCatalog::LEVEL_CODE)->value('id');

        return $allowedLevels === [] || in_array((int) $levelOneId, $allowedLevels, true);
    }

    public function mount(): void
    {
        $this->monthOptions = IpsPbjAnalytics::availableMonths();
        if (! in_array($this->month, $this->monthOptions, true)) {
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
            'period' => $periodStart ? (new IpsPbjAnalytics($periodStart, $periodStart->copy()->endOfMonth()))->build() : null,
            'periodLabel' => $periodStart?->translatedFormat('F Y'),
            'cumulative' => (new IpsPbjAnalytics)->build(),
            'monthLabels' => collect($this->monthOptions)
                ->mapWithKeys(fn (string $month): array => [$month => Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y')])
                ->all(),
        ];
    }
}
