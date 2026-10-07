<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels\Pages;

use App\Filament\Resources\AssessmentLevels\AssessmentLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentLevels extends ListRecords
{
    protected static string $resource = AssessmentLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
