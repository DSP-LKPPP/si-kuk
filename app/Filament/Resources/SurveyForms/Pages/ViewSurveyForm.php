<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\Pages\Concerns\ComparesFormVersions;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use Filament\Resources\Pages\Concerns\HasRelationManagers;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;

class ViewSurveyForm extends Page
{
    use ComparesFormVersions;
    use HasRelationManagers;

    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.view-survey-form';

    protected static ?string $title = 'Lihat Template Kuesioner';

    public SurveyForm|int|string $record;

    public function mount(SurveyForm|int|string $record): void
    {
        $this->record = $record instanceof SurveyForm ? $record : SurveyForm::query()->findOrFail($record);
    }

    public function getRecord(): SurveyForm
    {
        if (! $this->record instanceof SurveyForm) {
            $this->record = SurveyForm::query()->findOrFail($this->record);
        }

        return $this->record;
    }

    public function hasRecord(): bool
    {
        return isset($this->record) && $this->record instanceof SurveyForm;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function getViewData(): array
    {
        $latestVersion = $this->record->versions()->with(['publisher', 'sections.questions.options'])->orderByDesc('version')->first();
        $publishedVersion = $this->record->versions()->with(['publisher'])->where('status', 'published')->orderByDesc('version')->first();

        return [
            'form' => $this->record->load(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel']),
            'sections' => SurveyFormBuilder::loadSections($this->record, $latestVersion),
            'latestVersion' => $latestVersion,
            'publishedVersion' => $publishedVersion,
            'versionHistory' => SurveyFormBuilder::versionHistory($this->record),
        ];
    }
}
