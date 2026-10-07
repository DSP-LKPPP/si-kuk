<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions\Pages;

use App\Filament\Resources\SurveyFormVersions\SurveyFormVersionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyFormVersions extends ListRecords
{
    protected static string $resource = SurveyFormVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
