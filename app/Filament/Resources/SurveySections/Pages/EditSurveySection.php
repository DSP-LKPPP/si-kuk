<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySections\Pages;

use App\Filament\Resources\SurveySections\SurveySectionResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveySection extends EditRecord
{
    protected static string $resource = SurveySectionResource::class;
}
