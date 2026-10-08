<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListSurveyForms extends ListRecords
{
    protected static string $resource = SurveyFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createTemplate')
                ->label('Buat Template Form')
                ->icon('heroicon-o-plus')
                ->url(url('/admin/survey-forms/create')),
        ];
    }
}
