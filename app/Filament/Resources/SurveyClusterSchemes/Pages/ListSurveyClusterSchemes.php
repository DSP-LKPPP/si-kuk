<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSurveyClusterSchemes extends ListRecords
{
    private const string LEVEL_TAB_PREFIX = 'kuesioner-';

    private const string ALL_LEVELS_TAB = 'semua-kuesioner';

    protected static string $resource = SurveyClusterSchemeResource::class;

    /**
     * Tab hanya dibuat untuk kuesioner yang sudah punya kluster.
     */
    public function getTabs(): array
    {
        $counts = SurveyClusterScheme::query()
            ->selectRaw('questionnaire_level_id, COUNT(*) as schemes_count')
            ->groupBy('questionnaire_level_id')
            ->toBase()
            ->get();

        $tabs = ['all' => Tab::make('Semua')->badge((string) $counts->sum('schemes_count'))];
        $countsByLevel = $counts->whereNotNull('questionnaire_level_id')->pluck('schemes_count', 'questionnaire_level_id');

        $levels = QuestionnaireLevel::query()->whereKey($countsByLevel->keys())->orderBy('sort_order')->orderBy('id')->get();
        foreach ($levels as $level) {
            $tabs[self::LEVEL_TAB_PREFIX.$level->code] = Tab::make($level->shortName())
                ->badge((string) $countsByLevel[$level->id])
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('questionnaire_level_id', $level->id));
        }

        $withoutLevel = $counts->firstWhere('questionnaire_level_id', null);
        if ($withoutLevel !== null) {
            $tabs[self::ALL_LEVELS_TAB] = Tab::make('Semua kuesioner')
                ->badge((string) $withoutLevel->schemes_count)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('questionnaire_level_id'));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Kluster Pertanyaan'),
        ];
    }
}
