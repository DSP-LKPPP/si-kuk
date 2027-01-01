<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSurveyClusterScheme extends CreateRecord
{
    protected static string $resource = SurveyClusterSchemeResource::class;

    protected static ?string $title = 'Buat kluster pertanyaan';

    public static bool $formActionsAreSticky = true;

    protected static bool $canCreateAnother = false;
}
