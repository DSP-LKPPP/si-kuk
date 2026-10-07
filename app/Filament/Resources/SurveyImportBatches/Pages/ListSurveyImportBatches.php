<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyImportBatches\Pages;

use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyImportBatches extends ListRecords
{
    protected static string $resource = SurveyImportBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
