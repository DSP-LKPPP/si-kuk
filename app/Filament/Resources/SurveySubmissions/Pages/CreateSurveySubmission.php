<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSurveySubmission extends CreateRecord
{
    protected static string $resource = SurveySubmissionResource::class;
}
