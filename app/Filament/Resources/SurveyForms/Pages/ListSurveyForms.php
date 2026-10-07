<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyForms extends ListRecords
{
    protected static string $resource = SurveyFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat form baru'),
        ];
    }
}
