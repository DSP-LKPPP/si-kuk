<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\Actions\AutoAssignClustersAction;
use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\SurveyCluster;
use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Models\SurveyQuestion;
use App\Services\SurveyClusterAssigner;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ViewSurveyClusterScheme extends ViewRecord
{
    private const array SCORING_NOTES = [
        SurveyCluster::SCORING_SCALE => 'Skala',
        SurveyCluster::SCORING_YES_NO => 'Ya/Tidak',
        SurveyCluster::SCORING_INFO => 'Tidak dinilai',
    ];

    protected static string $resource = SurveyClusterSchemeResource::class;

    protected string $view = 'filament.resources.survey-cluster-schemes.pages.view-survey-cluster-scheme';

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): string
    {
        $scheme = $this->getRecord();

        return 'Kuesioner '.$scheme->levelLabel().' · diisi oleh '.$scheme->audienceLabel().($scheme->is_active ? '' : ' · Nonaktif');
    }

    protected function getHeaderActions(): array
    {
        return [
            AutoAssignClustersAction::make(),
            EditAction::make()->label('Ubah')->icon('heroicon-o-pencil-square'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var SurveyClusterScheme $scheme */
        $scheme = $this->getRecord();
        $clusters = $scheme->clusters()->get();
        $forms = $scheme->forms()->orderBy('name')->get();
        $questions = $this->questions($forms);
        $questionsByCluster = $questions->groupBy('survey_cluster_id');

        $clusterRows = $clusters->map(fn (SurveyCluster $cluster): array => [
            'id' => $cluster->id,
            'name' => $cluster->name,
            'description' => $cluster->description,
            'questions' => $this->questionRows(
                $questionsByCluster->get($cluster->id, collect())->sortBy(fn (SurveyQuestion $question): int => (int) ($question->config[SurveyCluster::CONFIG_ORDER] ?? PHP_INT_MAX)),
                $forms->count() > 1,
                true,
            ),
        ])->all();

        $unclustered = $questions
            ->whereNotIn('survey_cluster_id', $clusters->modelKeys())
            ->whereIn('type', SurveyCluster::SCORABLE_TYPES);

        return [
            'clusters' => $clusterRows,
            'clusteredCount' => array_sum(array_map(fn (array $cluster): int => count($cluster['questions']), $clusterRows)),
            'unclustered' => $this->questionRows($unclustered, $forms->count() > 1, false),
            'templates' => $forms->map(fn (SurveyForm $form): array => [
                'name' => $form->name,
                'is_active' => $form->is_active,
                'view_url' => SurveyFormResource::canView($form) ? SurveyFormResource::getUrl('view', ['record' => $form]) : null,
                'edit_url' => SurveyFormResource::canEdit($form) ? SurveyFormResource::getUrl('edit', ['record' => $form]) : null,
            ])->all(),
            'templatesUrl' => SurveyFormResource::canViewAny() ? SurveyFormResource::getUrl('index') : null,
        ];
    }

    /**
     * @param  Collection<int, SurveyForm>  $forms
     * @return Collection<int, SurveyQuestion>
     */
    private function questions(Collection $forms): Collection
    {
        return SurveyQuestion::query()
            ->inLatestTemplateVersion()
            ->whereHas('section.formVersion', fn (Builder $version): Builder => $version->whereIn('survey_form_id', $forms->modelKeys()))
            ->with('section.formVersion.form')
            ->get()
            ->sortBy(fn (SurveyQuestion $question): array => [
                $question->section->formVersion->survey_form_id,
                $question->section->sort_order,
                $question->sort_order,
            ])
            ->values();
    }

    /**
     * @param  Collection<int, SurveyQuestion>  $questions
     * @return list<array{label: string, template: string|null, scoring: string|null}>
     */
    private function questionRows(Collection $questions, bool $showTemplate, bool $showScoring): array
    {
        return $questions->map(fn (SurveyQuestion $question): array => [
            'label' => SurveyClusterAssigner::plainLabel((string) $question->label),
            'template' => $showTemplate ? $question->section->formVersion->form->name : null,
            'scoring' => $showScoring
                ? self::SCORING_NOTES[$question->config[SurveyCluster::CONFIG_SCORING] ?? SurveyCluster::defaultScoringFor((string) $question->type)] ?? null
                : null,
        ])->values()->all();
    }
}
