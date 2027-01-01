<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Enums\Assessment\ExamScheme;
use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\SurveyImportBatch;
use App\Models\User;
use Carbon\Carbon;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSurveyImportBatches extends ListRecords
{
    /**
     * @var array<string, int>
     */
    private array $filteredTabCountsCache = [];

    private const array TABLE_FILTER_LABELS = [
        'status' => 'Status Batch',
        'uploaded_by' => 'Diimpor oleh',
        'audience' => 'Responden',
    ];

    protected static string $resource = SurveyImportBatchResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua')
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()['all'] ?? 0)),
        ];

        foreach ($this->schemeTabs() as $tabKey => $scheme) {
            $tabs[$tabKey] = Tab::make(ExamScheme::tryFrom($scheme)?->getShortLabel() ?? ExamScheme::labelFor($scheme))
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()[$tabKey] ?? 0))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->forExamScheme($scheme));
        }

        return $tabs;
    }

    public function getContextualTableHeading(): string
    {
        $heading = 'Riwayat Import Kuesioner';

        if (($schemeLabel = $this->getActiveSchemeTabLabel()) !== null) {
            $heading .= ' · '.$schemeLabel;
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

        if (($schemeLabel = $this->getActiveSchemeTabLabel()) !== null) {
            $contexts[] = 'Skema Ujian: '.$schemeLabel;
        }

        foreach (self::TABLE_FILTER_LABELS as $filterName => $filterLabel) {
            $filterValue = $this->getTableFilterState($filterName)['value'] ?? null;
            if (! is_scalar($filterValue) || blank($filterValue)) {
                continue;
            }

            if ($filterName === 'uploaded_by') {
                $valueLabel = (string) (User::query()->whereKey((int) $filterValue)->value('name') ?? $filterValue);
            } else {
                $options = $this->getTable()->getFilter($filterName)?->getOptions() ?? [];
                $valueLabel = (string) ($options[$filterValue] ?? $filterValue);
            }

            $contexts[] = $filterLabel.': '.$valueLabel;
        }

        $dateFilter = $this->getTableFilterState('import_date') ?? [];
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Tanggal import: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Tanggal import sejak '.Carbon::parse((string) $startDate)->translatedFormat('d M Y');
        } elseif (filled($endDate)) {
            $contexts[] = 'Tanggal import hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        $description = 'Pantau arsip impor, skema ujian, responden, status proses, serta jumlah baris berhasil atau gagal.';
        if ($contexts === []) {
            return $description;
        }

        return $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
        ];
    }

    private function getActiveSchemeTabLabel(): ?string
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
        $dateFilter = $this->getTableFilterState('import_date') ?? [];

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

        $tabCounts = ['all' => (clone $query)->count()];

        $schemeTabs = $this->schemeTabs();
        $schemeCounts = SurveyImportBatch::countByExamScheme($query, array_values($schemeTabs));

        foreach ($schemeTabs as $tabKey => $scheme) {
            $tabCounts[$tabKey] = $schemeCounts[$scheme];
        }

        return $this->filteredTabCountsCache[$cacheKey] = $tabCounts;
    }

    /**
     * @return array<string, string> kode skema per kunci tab
     */
    private function schemeTabs(): array
    {
        return collect(ExamScheme::importOptions())
            ->keys()
            ->mapWithKeys(static fn (string $scheme): array => ['skema-'.$scheme => $scheme])
            ->all();
    }
}
