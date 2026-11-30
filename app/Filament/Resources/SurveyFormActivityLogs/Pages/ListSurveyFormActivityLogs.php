<?php

namespace App\Filament\Resources\SurveyFormActivityLogs\Pages;

use App\Filament\Resources\SurveyFormActivityLogs\SurveyFormActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListSurveyFormActivityLogs extends ListRecords
{
    protected static string $resource = SurveyFormActivityLogResource::class;

    protected static ?string $title = 'Riwayat Perubahan Template';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
