<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Enums\Assessment\ExamScheme;
use App\Filament\Pages\Monitoring\MetabaseSchedulePage;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssessmentSessions extends ListRecords
{
    private const string SCHEME_TAB_PREFIX = 'skema-';

    private const string NO_SCHEME_TAB = 'tanpa-skema';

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

        foreach (ExamScheme::cases() as $scheme) {
            $tabKey = self::SCHEME_TAB_PREFIX.$scheme->value;

            $tabs[$tabKey] = Tab::make($scheme->getShortLabel())
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()[$tabKey] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('exam_scheme', $scheme->value));
        }

        // Jadwal yang dibuat manual tidak memiliki skema; tabnya hanya muncul bila ada datanya.
        if (AssessmentSessionResource::getEloquentQuery()->whereNull('exam_scheme')->exists()) {
            $tabs[self::NO_SCHEME_TAB] = Tab::make(ExamScheme::labelFor(null))
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()[self::NO_SCHEME_TAB] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('exam_scheme'));
        }

        return $tabs;
    }

    public function getContextualTableHeading(): string
    {
        $heading = 'Data Pelaksana Ujian';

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

            if ($filterName === 'exam_scheme' && $this->activeTab === self::SCHEME_TAB_PREFIX.$filterValue) {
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

        $countsByScheme = $query
            ->reorder()
            ->select('exam_scheme')
            ->selectRaw('COUNT(*) AS sessions_count')
            ->groupBy('exam_scheme')
            ->pluck('sessions_count', 'exam_scheme');

        $tabCounts = ['all' => (int) $countsByScheme->sum()];

        foreach ($countsByScheme as $schemeCode => $count) {
            $tabCounts[blank($schemeCode) ? self::NO_SCHEME_TAB : self::SCHEME_TAB_PREFIX.$schemeCode] = (int) $count;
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
