<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveySubmission extends EditRecord
{
    protected static string $resource = SurveySubmissionResource::class;
}
