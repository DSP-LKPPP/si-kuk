<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSurveyClusterScheme extends CreateRecord
{
    protected static string $resource = SurveyClusterSchemeResource::class;

    protected static ?string $title = 'Tambah Kluster Pertanyaan';

    protected static bool $canCreateAnother = false;
}
