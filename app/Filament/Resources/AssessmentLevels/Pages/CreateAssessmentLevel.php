<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels\Pages;

use App\Filament\Resources\AssessmentLevels\AssessmentLevelResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAssessmentLevel extends CreateRecord
{
    protected static string $resource = AssessmentLevelResource::class;
}
