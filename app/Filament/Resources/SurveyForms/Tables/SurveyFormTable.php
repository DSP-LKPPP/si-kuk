<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Tables;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyForm;
use App\Support\LevelOneClusterCatalog;
use App\Support\RespondentType;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class SurveyFormTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListSurveyForms $livewire): ?string => $livewire->getContextualTableHeading())
            ->description(fn (ListSurveyForms $livewire): ?string => $livewire->getContextualTableDescription())
            ->recordUrl(fn (SurveyForm $record): string => SurveyFormResource::getUrl('view', ['record' => $record]))
            ->columns([
                View::make('filament.resources.survey-forms.tables.template-card')
                    ->components([
                        TextColumn::make('name')->searchable(),
                        TextColumn::make('assessmentSession.name')->searchable(),
                    ]),
            ])
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->searchPlaceholder('Cari nama template')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['questionnaireLevel', 'clusterScheme.level', 'assessmentSession', 'latestVersion' => self::withQuestionCount(...), 'publishedVersion' => self::withQuestionCount(...)])
                ->withCount(['submissions' => fn (Builder $submissions): Builder => $submissions->whereIn('survey_submissions.status', ['submitted', 'completed'])]))
            ->groups([
                Group::make('questionnaire_level_id')
                    ->label('Level')
                    ->titlePrefixedWithLabel(false)
                    ->getKeyFromRecordUsing(fn (SurveyForm $record): string => $record->assessment_session_id === null ? $record->levelCode() : 'program')
                    ->getTitleFromRecordUsing(fn (SurveyForm $record): string => $record->assessment_session_id === null ? $record->levelLabel() : 'Khusus satu kegiatan')
                    ->orderQueryUsing(fn (Builder $query): Builder => self::orderByLevel($query)),
            ])
            ->defaultGroup('questionnaire_level_id')
            ->groupingSettingsHidden()
            ->filters([
                SelectFilter::make('questionnaire_level_id')
                    ->label('Level')
                    ->options(fn (): array => QuestionnaireLevel::query()->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (QuestionnaireLevel $level): array => [$level->id => $level->shortName()])->all()),
                SelectFilter::make('tuk_types')
                    ->label('Jenis TUK')
                    ->options(TukType::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $forms, string $tuk): Builder => $forms->where(fn (Builder $match): Builder => $match
                            ->where(fn (Builder $general): Builder => $general->whereNull('assessment_session_id')->whereNull('tuk_types'))
                            ->orWhereJsonContains('tuk_types', $tuk)
                            ->orWhereRelation('assessmentSession', 'delivery_mode', $tuk)),
                    )),
                SelectFilter::make('audience')
                    ->label('Pengisi')
                    ->options(RespondentType::LABELS),
                TernaryFilter::make('is_active')
                    ->label('Akses responden')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                SelectFilter::make('assessment_session_id')
                    ->label('Program')
                    ->relationship('assessmentSession', 'name')
                    ->searchable(),
                Filter::make('created_at')
                    ->label('Tanggal dibuat')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->native(false)
                            ->afterOrEqual('from'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $startDate = $data['from'] ?? null;
                        $endDate = $data['until'] ?? null;

                        if (filled($startDate)) {
                            $query->whereDate('created_at', '>=', $startDate);
                        }

                        if (filled($endDate)) {
                            $query->whereDate('created_at', '<=', $endDate);
                        } elseif (filled($startDate)) {
                            $query->whereDate('created_at', '<=', now()->toDateString());
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['from'] ?? null)) {
                            $indicators[] = Indicator::make(
                                'Dari tanggal: '.Carbon::parse((string) $data['from'])->translatedFormat('d M Y'),
                            )->removeField('from');
                        }

                        if (filled($data['until'] ?? null)) {
                            $indicators[] = Indicator::make(
                                'Sampai tanggal: '.Carbon::parse((string) $data['until'])->translatedFormat('d M Y'),
                            )->removeField('until');
                        }

                        return $indicators;
                    }),
            ], layout: FiltersLayout::Dropdown)
            ->filtersFormWidth('md')
            ->filtersFormMaxHeight('min(60vh, 400px)')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->defaultSort(fn (Builder $query): Builder => self::orderByAudience($query))
            ->recordActions([
                EditAction::make()->label('Ubah'),
                Action::make('demo')
                    ->label('Coba isi')
                    ->icon('heroicon-o-play')
                    ->color('gray')
                    ->tooltip('Coba di tampilan HP, tablet, atau laptop. Jawaban tidak disimpan.')
                    ->url(fn (SurveyForm $record): string => route('admin.survey-forms.preview', ['surveyForm' => $record]))
                    ->openUrlInNewTab(),
                SurveyFormResource::googleFormAction(),
            ]);
    }

    private static function withQuestionCount(Relation $versions): Relation
    {
        return $versions->withCount(['questions' => fn (Builder $questions): Builder => $questions->where('survey_questions.is_active', true)]);
    }

    /**
     * Template khusus satu kegiatan ditaruh terakhir. Tanpa level, urutannya sama dengan Level 1, seperti SurveyForm::levelCode().
     */
    private static function orderByLevel(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN survey_forms.assessment_session_id IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw('COALESCE('
                .'(SELECT sort_order FROM questionnaire_levels WHERE questionnaire_levels.id = COALESCE(survey_forms.questionnaire_level_id, (SELECT questionnaire_level_id FROM survey_cluster_schemes WHERE survey_cluster_schemes.id = survey_forms.survey_cluster_scheme_id))), '
                .'(SELECT sort_order FROM questionnaire_levels WHERE code = ?), 0)', [LevelOneClusterCatalog::LEVEL_CODE]);
    }

    private static function orderByAudience(Builder $query): Builder
    {
        $cases = implode(' ', array_map(static fn (int $position): string => "WHEN ? THEN {$position}", array_keys(RespondentType::values())));

        return $query->orderByRaw("CASE survey_forms.audience {$cases} ELSE 99 END", RespondentType::values())->orderByDesc('survey_forms.updated_at');
    }
}
