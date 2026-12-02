<?php

namespace App\Filament\Resources\SurveyFormActivityLogs\Pages;

use App\Filament\Resources\SurveyFormActivityLogs\SurveyFormActivityLogResource;
use App\Filament\Resources\SurveyFormActivityLogs\Tables\SurveyFormActivityLogTable;
use Filament\Resources\Pages\ListRecords;

class ListSurveyFormActivityLogs extends ListRecords
{
    protected static string $resource = SurveyFormActivityLogResource::class;

    protected static ?string $title = 'Riwayat Perubahan Template';

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getContextualTableHeading(): string
    {
        return SurveyFormActivityLogTable::hasActiveFilters($this->tableFilters, $this->tableSearch)
            ? 'Riwayat Perubahan Template · Hasil Filter'
            : 'Riwayat Perubahan Template';
    }

    public function getContextualTableDescription(): string
    {
        $activeFilters = SurveyFormActivityLogTable::activeFilterLabels($this->tableFilters);

        if (filled($this->tableSearch)) {
            $activeFilters[] = 'Pencarian: '.$this->tableSearch;
        }

        return $activeFilters === []
            ? 'Jejak perubahan pada template, termasuk penyimpanan draf dan publikasi. Gunakan pencarian atau Filter untuk mempersempit hasil.'
            : 'Filter aktif: '.implode(' · ', $activeFilters).'.';
    }
}
