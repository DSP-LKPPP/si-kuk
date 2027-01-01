<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Tables;

use App\Filament\Resources\SurveyClusterSchemes\Actions\AutoAssignClustersAction;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyClusterScheme;
use App\Support\RespondentType;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SurveyClusterSchemeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['level', 'clusters'])
                ->withCount(['clusters', 'forms'])
                ->withQuestionProgress())
            ->columns([
                View::make('filament.resources.survey-cluster-schemes.tables.cluster-card')
                    ->components([
                        TextColumn::make('name')->searchable(),
                        TextColumn::make('clusters.name')->searchable(),
                    ]),
            ])
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->searchPlaceholder('Cari nama atau isi kluster')
            ->groups([
                Group::make('questionnaire_level_id')
                    ->label('Level')
                    ->titlePrefixedWithLabel(false)
                    ->getKeyFromRecordUsing(fn (SurveyClusterScheme $record): string => (string) ($record->questionnaire_level_id ?? 'semua'))
                    ->getTitleFromRecordUsing(fn (SurveyClusterScheme $record): string => $record->levelLabel())
                    ->orderQueryUsing(fn (Builder $query): Builder => $query
                        ->orderByRaw('CASE WHEN survey_cluster_schemes.questionnaire_level_id IS NULL THEN 1 ELSE 0 END')
                        ->orderBy(QuestionnaireLevel::query()->select('sort_order')->whereColumn('questionnaire_levels.id', 'survey_cluster_schemes.questionnaire_level_id'))
                        ->orderBy('survey_cluster_schemes.questionnaire_level_id')),
            ])
            ->defaultGroup('questionnaire_level_id')
            ->groupingSettingsHidden()
            ->filters([
                SelectFilter::make('questionnaire_level_id')
                    ->label('Level')
                    ->options(fn (): array => QuestionnaireLevel::query()->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (QuestionnaireLevel $level): array => [$level->id => $level->shortName()])->all()),
                SelectFilter::make('audience')
                    ->label('Pengisi')
                    ->options(SurveyClusterScheme::AUDIENCES),
            ], layout: FiltersLayout::Dropdown)
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->defaultSort(fn (Builder $query): Builder => self::orderByAudience($query))
            ->recordActions([
                EditAction::make()->label('Ubah'),
                AutoAssignClustersAction::make(),
            ])
            ->emptyStateIcon('heroicon-o-squares-2x2')
            ->emptyStateHeading('Belum ada kluster pertanyaan')
            ->emptyStateDescription('Tambahkan kluster agar pertanyaan di laporan dikelompokkan per topik.');
    }

    private static function orderByAudience(Builder $query): Builder
    {
        $cases = implode(' ', array_map(static fn (int $position): string => "WHEN ? THEN {$position}", array_keys(RespondentType::values())));

        return $query->orderByRaw("CASE survey_cluster_schemes.audience {$cases} ELSE 99 END", RespondentType::values())->orderBy('survey_cluster_schemes.name');
    }
}
