<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentSession extends EditRecord
{
    protected static string $resource = AssessmentSessionResource::class;
}
