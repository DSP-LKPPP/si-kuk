<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Services\SurveyFormBuilder;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Gate;

class ViewSurveyForm extends Page
{
    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.view-survey-form';

    protected static ?string $title = 'Lihat Template Form';

    public SurveyForm|int|string $record;

    public function mount(SurveyForm|int|string $record): void
    {
        $this->record = $record instanceof SurveyForm ? $record : SurveyForm::query()->findOrFail($record);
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
            'activityLogs' => Gate::allows('viewAny', SurveyFormActivityLog::class)
                ? $this->record->activityLogs()
                    ->visibleTo(auth()->user())
                    ->latest('created_at')
                    ->limit(20)
                    ->get()
                : collect(),
        ];
    }
}
