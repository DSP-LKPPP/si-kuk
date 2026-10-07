<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentLevels\Pages;

use App\Filament\Resources\AssessmentLevels\AssessmentLevelResource;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentLevel extends EditRecord
{
    protected static string $resource = AssessmentLevelResource::class;
}
