<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyImportBatch;
use App\Models\User;
use App\Services\SurveyResultImportService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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
        'questionnaire_type_id' => 'Jenis Ujian',
        'questionnaire_level_id' => 'Level Ujian',
    ];

    protected static string $resource = SurveyImportBatchResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua')
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()['all'] ?? 0)),
        ];

        foreach (QuestionnaireLevel::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']) as $level) {
            $levelId = (int) $level->getKey();
            $tabKey = 'level-'.$levelId;

            $tabs[$tabKey] = Tab::make(self::shortLevelLabel($level->name))
                ->badge(fn (): string => (string) ($this->getFilteredTabCounts()[$tabKey] ?? 0))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('options->questionnaire_level_id', $levelId));
        }

        return $tabs;
    }

    public function getContextualTableHeading(): string
    {
        $heading = 'Riwayat Import Kuesioner';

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

            if ($filterName === 'uploaded_by') {
                $valueLabel = (string) (User::query()->whereKey((int) $filterValue)->value('name') ?? $filterValue);
            } else {
                $options = $this->getTable()->getFilter($filterName)?->getOptions() ?? [];
                $valueLabel = (string) ($options[$filterValue] ?? $filterValue);
            }

            if ($filterName === 'questionnaire_level_id') {
                $valueLabel = self::shortLevelLabel($valueLabel);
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

        $description = 'Pantau arsip impor, jenis dan level ujian, responden, status proses, serta jumlah baris berhasil atau gagal.';
        if ($contexts === []) {
            return $description;
        }

        return $description.' Tampilan saat ini: '.implode(' · ', $contexts).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('organize_legacy_files')
                ->label('Rapikan Arsip & Nama File Excel')
                ->icon('heroicon-o-folder-arrow-down')
                ->color('gray')
                ->action(function (): void {
                    $organizedCount = 0;
                    foreach (SurveyImportBatch::query()->get() as $batch) {
                        $path = (string) ($batch->path ?? '');
                        $orig = (string) ($batch->original_filename ?? '');
                        if ($path === '' && $orig === '') {
                            continue;
                        }

                        $options = is_array($batch->options) ? $batch->options : [];
                        $audience = (string) ($options['audience'] ?? 'peserta');
                        $contextName = (string) ($options['form_name'] ?? '');

                        $organized = SurveyResultImportService::organizeImportFileStorage(
                            $path,
                            (string) ($batch->disk ?: 'local'),
                            $audience,
                            $orig,
                            $contextName,
                        );

                        $options['original_client_filename'] = $organized['original_filename'];
                        $options['archived_filename'] = $organized['archived_filename'];
                        $options['archive_directory'] = $organized['archive_directory'];

                        $batch->update([
                            'original_filename' => $organized['original_filename'],
                            'path' => $organized['path'],
                            'options' => $options,
                        ]);
                        $organizedCount++;
                    }

                    Notification::make()
                        ->title('Arsip File Excel Berhasil Dirapikan')
                        ->body("{$organizedCount} riwayat file import telah distandarisasi ke dalam folder riwayat-import-excel/{Bulan}/{Tanggal}/{Responden}/.")
                        ->success()
                        ->send();
                }),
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

        foreach (array_keys($this->getCachedTabs()) as $tabKey) {
            if (! is_string($tabKey) || ! str_starts_with($tabKey, 'level-')) {
                continue;
            }

            $levelId = (int) substr($tabKey, strlen('level-'));
            $tabCounts[$tabKey] = (clone $query)
                ->where('options->questionnaire_level_id', $levelId)
                ->count();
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
