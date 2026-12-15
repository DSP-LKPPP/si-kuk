<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyClusterSchemes extends ListRecords
{
    protected static string $resource = SurveyClusterSchemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Skema Kluster'),
        ];
    }
}
