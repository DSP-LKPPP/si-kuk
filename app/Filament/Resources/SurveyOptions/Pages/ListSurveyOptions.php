<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyOptions\Pages;

use App\Filament\Resources\SurveyOptions\SurveyOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyOptions extends ListRecords
{
    protected static string $resource = SurveyOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
