<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\RelationManagers;

use App\Filament\Resources\SurveyFormActivityLogs\Tables\SurveyFormActivityLogTable;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'activityLogs';

    protected static ?string $recordTitleAttribute = 'summary';

    protected static ?string $title = 'Riwayat Perubahan';

    public function table(Table $table): Table
    {
        return SurveyFormActivityLogTable::configure($table, includeTemplateColumn: false)
            ->modifyQueryUsing(function (Builder $query): Builder {
                $user = auth()->user();

                return $user instanceof User
                    ? $query->visibleTo($user)
                    : $query->whereRaw('1 = 0');
            })
            ->heading(fn (ActivityLogsRelationManager $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ActivityLogsRelationManager $livewire): string => $livewire->getContextualTableDescription());
    }

    public function getContextualTableHeading(): string
    {
        $formName = (string) $this->getOwnerRecord()->getAttribute('name');
        $heading = 'Riwayat Perubahan · '.$formName;

        return SurveyFormActivityLogTable::hasActiveFilters($this->tableFilters, $this->tableSearch)
            ? $heading.' · Hasil Filter'
            : $heading;
    }

    public function getContextualTableDescription(): string
    {
        $formName = (string) $this->getOwnerRecord()->getAttribute('name');
        $activeFilters = SurveyFormActivityLogTable::activeFilterLabels($this->tableFilters);

        if (filled($this->tableSearch)) {
            $activeFilters[] = 'Pencarian: '.$this->tableSearch;
        }

        return $activeFilters === []
            ? 'Jejak perubahan dan publikasi untuk template “'.$formName.'”. Gunakan pencarian atau Filter untuk mempersempit riwayat.'
            : 'Riwayat untuk template “'.$formName.'”. Filter aktif: '.implode(' · ', $activeFilters).'.';
    }
}
