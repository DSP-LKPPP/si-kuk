<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurveySubmissions extends ListRecords
{
    protected static string $resource = SurveySubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Import hasil lama')->icon('heroicon-o-arrow-up-tray')->url(SurveySubmissionResource::getUrl('import'))->color('gray'),
            CreateAction::make()->label('Input hasil manual'),
        ];
    }
}
