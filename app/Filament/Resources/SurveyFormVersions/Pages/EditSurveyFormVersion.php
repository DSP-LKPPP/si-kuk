<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions\Pages;

use App\Filament\Resources\SurveyFormVersions\SurveyFormVersionResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveyFormVersion extends EditRecord
{
    protected static string $resource = SurveyFormVersionResource::class;
}
