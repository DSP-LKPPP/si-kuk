<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyAccessLinks\Pages;

use App\Filament\Resources\SurveyAccessLinks\SurveyAccessLinkResource;
use Filament\Resources\Pages\EditRecord;

class EditSurveyAccessLink extends EditRecord
{
    protected static string $resource = SurveyAccessLinkResource::class;
}
