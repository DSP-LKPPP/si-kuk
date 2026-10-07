<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormVersions\Pages;

use App\Filament\Resources\SurveyFormVersions\SurveyFormVersionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSurveyFormVersion extends CreateRecord
{
    protected static string $resource = SurveyFormVersionResource::class;
}
