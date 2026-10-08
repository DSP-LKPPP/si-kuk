<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireLevels\Pages;

use App\Filament\Resources\QuestionnaireLevels\QuestionnaireLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireLevels extends ListRecords
{
    protected static string $resource = QuestionnaireLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Level Kuesioner'),
        ];
    }
}
