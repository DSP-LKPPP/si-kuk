<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use Filament\Resources\Pages\Page;

class ViewSurveyForm extends Page
{
    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.view-survey-form';

    protected static ?string $title = 'Lihat Template Form';

    public SurveyForm $record;

    public function mount(SurveyForm $record): void
    {
        $this->record = $record;
    }

    public function getViewData(): array
    {
        return [
            'form' => $this->record->load(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel']),
            'sections' => SurveyFormBuilder::loadSections($this->record),
        ];
    }
}
