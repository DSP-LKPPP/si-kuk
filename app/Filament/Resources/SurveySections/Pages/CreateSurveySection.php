<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySections\Pages;

use App\Filament\Resources\SurveySections\SurveySectionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSurveySection extends CreateRecord
{
    protected static string $resource = SurveySectionResource::class;
}
