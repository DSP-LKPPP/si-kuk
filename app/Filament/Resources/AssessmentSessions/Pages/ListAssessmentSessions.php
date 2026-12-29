<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Pages\Monitoring\MetabaseSchedulePage;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\QuestionnaireLevel;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssessmentSessions extends ListRecords
{
    /**
     * @var array<string, array<string, int>>
     */
    private array $filteredTabCountsCache = [];

    private const array TABLE_FILTER_LABELS = [
        'delivery_mode' => 'Jenis TUK',
        'exam_scheme' => 'Skema Ujian',
        'questionnaire_type_id' => 'Jenis Ujian',
        'questionnaire_level_id' => 'Level Ujian',
        'missing_staff' => 'Belum Ada Petugas',
        'status' => 'Status Agenda',
        'is_attendance_matched' => 'Verifikasi Kehadiran',
    ];

    protected static string $resource = AssessmentSessionResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua')
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()['all'] ?? 0)),
        ];

        foreach (QuestionnaireLevel::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']) as $level) {
            $levelId = (int) $level->getKey();
            $tabLabel = self::shortLevelLabel($level->name);

            $tabs['level-'.$levelId] = Tab::make($tabLabel)
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()['level-'.$levelId] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('questionnaire_level_id', $levelId));
        }

        return $tabs;
    }

    public function getContextualTableHeading(): string
    {
        $heading = 'Data Pelaksana Ujian';

        if (($levelLabel = $this->getActiveLevelTabLabel()) !== null) {
            $heading .= ' · '.$levelLabel;
        }

        if ($this->hasActiveTableFilters()) {
            $heading .= ' · Hasil Filter';
        }

        if (filled($this->tableSearch)) {
            $heading .= ' · Hasil Pencarian';
        }

        return $heading;
    }

    public function getContextualTableDescription(): string
    {
        $contexts = [];

        if (($levelLabel = $this->getActiveLevelTabLabel()) !== null) {
            $contexts[] = 'Level: '.$levelLabel;
        }

        foreach (self::TABLE_FILTER_LABELS as $filterName => $filterLabel) {
            $filterValue = $this->getTableFilterState($filterName)['value'] ?? null;
            if (! is_scalar($filterValue) || blank($filterValue)) {
                continue;
            }

            if ($filterName === 'questionnaire_level_id' && $this->activeTab === 'level-'.$filterValue) {
                continue;
            }

            $options = $this->getTable()->getFilter($filterName)?->getOptions() ?? [];
            $valueLabel = (string) ($options[$filterValue] ?? $filterValue);

            if ($filterName === 'questionnaire_level_id') {
                $valueLabel = self::shortLevelLabel($valueLabel);
            }

            $contexts[] = $filterLabel.': '.$valueLabel;
        }

        $dateFilter = $this->getTableFilterState('assessment_date') ?? [];
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Tanggal Pelaksanaan: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Tanggal Pelaksanaan: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y').' – hari ini';
        } elseif (filled($endDate)) {
            $contexts[] = 'Tanggal Pelaksanaan hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        $description = 'Ringkasan sesi pelaksanaan ujian, jumlah kehadiran peserta, dan respons kuesioner.';
        if ($contexts === []) {
            return $description;
        }

        return $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('metabase_schedules')
                ->label('Ambil dari Metabase')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => MetabaseSchedulePage::canAccess())
                ->url(fn (): string => MetabaseSchedulePage::getUrl()),
            Action::make('import_results')
                ->label('Import Hasil Kuesioner')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->url(fn (): string => SurveySubmissionResource::getUrl('import')),
            CreateAction::make()
                ->label('Buat Data Pelaksana Ujian'),
        ];
    }

    private function getActiveLevelTabLabel(): ?string
    {
        if (blank($this->activeTab) || $this->activeTab === 'all') {
            return null;
        }

        $tab = $this->getCachedTabs()[$this->activeTab] ?? null;
        $label = $tab?->getLabel();

        return is_string($label) ? $label : null;
    }

    private function hasActiveTableFilters(): bool
    {
        $dateFilter = $this->getTableFilterState('assessment_date') ?? [];

        if (filled($dateFilter['from'] ?? null) || filled($dateFilter['until'] ?? null)) {
            return true;
        }

        foreach (array_keys(self::TABLE_FILTER_LABELS) as $filterName) {
            if (filled($this->getTableFilterState($filterName)['value'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, int>
     */
    private function getFilteredTabCounts(): array
    {
        $cacheKey = serialize([
            $this->tableFilters ?? [],
            $this->getTableSearch(),
            $this->getTableColumnSearches(),
        ]);

        if (array_key_exists($cacheKey, $this->filteredTabCountsCache)) {
            return $this->filteredTabCountsCache[$cacheKey];
        }

        $activeTab = $this->activeTab;
        $this->activeTab = 'all';

        try {
            $query = $this->getFilteredTableQuery();
        } finally {
            $this->activeTab = $activeTab;
        }

        if ($query === null) {
            return $this->filteredTabCountsCache[$cacheKey] = ['all' => 0];
        }

        $countsByLevel = $query
            ->reorder()
            ->select('questionnaire_level_id')
            ->selectRaw('COUNT(*) AS sessions_count')
            ->groupBy('questionnaire_level_id')
            ->pluck('sessions_count', 'questionnaire_level_id');

        $tabCounts = ['all' => (int) $countsByLevel->sum()];

        foreach (array_keys($this->getCachedTabs()) as $tabKey) {
            if (! is_string($tabKey) || ! str_starts_with($tabKey, 'level-')) {
                continue;
            }

            $levelId = (int) substr($tabKey, strlen('level-'));
            $tabCounts[$tabKey] = (int) ($countsByLevel[$levelId] ?? 0);
        }

        return $this->filteredTabCountsCache[$cacheKey] = $tabCounts;
    }

    private static function shortLevelLabel(string $label): string
    {
        return preg_match('/\blevel[-\s]?(\d+)\b/i', $label, $matches) === 1
            ? 'Level '.$matches[1]
            : $label;
    }
}
