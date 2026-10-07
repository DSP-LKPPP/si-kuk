<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Services\SurveyFormBuilder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateSurveyForm extends CreateRecord
{
    protected static string $resource = SurveyFormResource::class;

    protected array $builderSections = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->builderSections = $data['builder_sections'] ?? [];
        unset($data['builder_sections']);

        // Internal identifier: generated automatically so form authors never need to manage codes.
        $data['code'] = 'FORM-' . Str::upper(Str::random(10));
        $data['allow_guest'] = true;
        $data['is_active'] = true;

        return $data;
    }

    protected function afterCreate(): void
    {
        SurveyFormBuilder::saveSections($this->record, $this->builderSections);
    }
}
