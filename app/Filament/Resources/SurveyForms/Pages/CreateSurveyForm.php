<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Services\SurveyFormBuilder;
use Filament\Resources\Pages\Page;

class CreateSurveyForm extends Page
{
    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.create-survey-form';

    protected static ?string $title = 'Buat Template Form';

    public function getViewData(): array
    {
        return [
            'programs' => $this->programs(),
            'clusterSchemes' => SurveyFormBuilder::clusterSchemeOptions(),
            'initialSections' => [[
                'title' => 'Bagian pertanyaan',
                'description' => '',
                'questions' => [[
                    'label' => '', 'type' => 'text', 'help_text' => '', 'is_required' => true, 'cluster_id' => null,
                    'options' => [['label' => ''], ['label' => '']],
                    'config' => ['placeholder' => '', 'scale_min' => 1, 'scale_max' => 5, 'min_label' => '', 'max_label' => '', 'rating_max' => 5, 'grid_rows_text' => '', 'grid_columns_text' => '', 'file_kind' => 'any', 'max_file_size' => 5, 'image' => '', 'video_url' => ''],
                ]],
            ]],
            'form' => null,
            'mode' => 'create',
        ];
    }

    private function programs(): array
    {
        return AssessmentSession::query()->with(['questionnaireType', 'questionnaireLevel'])
            ->orderByDesc('starts_at')->orderByDesc('id')
            ->get(['id', 'name', 'code', 'delivery_mode', 'status', 'questionnaire_type_id', 'questionnaire_level_id'])
            ->map(fn (AssessmentSession $program): array => [
                'id' => $program->id, 'name' => $program->name, 'code' => $program->code,
                'delivery_mode' => $program->delivery_mode, 'status' => $program->status,
                'type' => $program->questionnaireType?->name, 'level' => $program->questionnaireLevel?->name,
            ])->all();
    }
}
