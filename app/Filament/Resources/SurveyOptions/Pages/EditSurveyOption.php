<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyOptions\Pages;

use App\Filament\Resources\SurveyOptions\SurveyOptionResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveyOption extends EditRecord
{
    protected static string $resource = SurveyOptionResource::class;
}
