<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks\Pages;

use App\Filament\Resources\SurveyAccessLinks\SurveyAccessLinkResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveyAccessLinks extends ListRecords
{
    protected static string $resource = SurveyAccessLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
