<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireTypes\Pages;

use App\Filament\Resources\QuestionnaireTypes\QuestionnaireTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireTypes extends ListRecords
{
    protected static string $resource = QuestionnaireTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Jenis Kuesioner'),
        ];
    }
}
