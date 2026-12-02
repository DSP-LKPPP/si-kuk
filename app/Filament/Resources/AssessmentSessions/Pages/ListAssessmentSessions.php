<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\QuestionnaireLevel;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssessmentSessions extends ListRecords
{
    private const array TABLE_FILTER_LABELS = [
        'delivery_mode' => 'Mode Pelaksanaan',
        'questionnaire_type_id' => 'Jenis Ujian',
        'questionnaire_level_id' => 'Level Ujian',
        'status' => 'Status Agenda',
        'is_attendance_matched' => 'Verifikasi Kehadiran',
    ];

    protected static string $resource = AssessmentSessionResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua'),
        ];

        foreach (QuestionnaireLevel::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']) as $level) {
            $levelId = (int) $level->getKey();
            $tabLabel = self::shortLevelLabel($level->name);

            $tabs['level-'.$levelId] = Tab::make($tabLabel)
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
        foreach (array_keys(self::TABLE_FILTER_LABELS) as $filterName) {
            if (filled($this->getTableFilterState($filterName)['value'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private static function shortLevelLabel(string $label): string
    {
        return preg_match('/\blevel[-\s]?(\d+)\b/i', $label, $matches) === 1
            ? 'Level '.$matches[1]
            : $label;
    }
}
