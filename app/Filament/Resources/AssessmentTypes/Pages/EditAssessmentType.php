<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentTypes\Pages;

use App\Filament\Resources\AssessmentTypes\AssessmentTypeResource;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentType extends EditRecord
{
    protected static string $resource = AssessmentTypeResource::class;
}
