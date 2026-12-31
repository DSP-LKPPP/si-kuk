<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireRespondents;

use App\Filament\Resources\QuestionnaireRespondents\Pages\ListQuestionnaireRespondents;
use App\Filament\Resources\QuestionnaireRespondents\Tables\QuestionnaireRespondentsTable;
use App\Models\SurveySubmission;
use App\Support\RespondentType;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class QuestionnaireRespondentResource extends Resource
{
    protected static ?string $model = SurveySubmission::class;

    protected static ?string $navigationLabel = 'Pengisi Kuesioner';

    protected static ?string $modelLabel = 'Pengisi Kuesioner';

    protected static ?string $pluralModelLabel = 'Pengisi Kuesioner';

    protected static string|\UnitEnum|null $navigationGroup = 'Ujian';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 2;

    /** Pengisi kuesioner dilihat per ujian di Data Pelaksana Ujian, atau per orang di detail pengguna. */
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return QuestionnaireRespondentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $identityType = <<<'SQL'
            CASE
                WHEN survey_submissions.user_id IS NOT NULL THEN 'user'
                WHEN NULLIF(TRIM(survey_submissions.identity_number), '') IS NOT NULL THEN 'identity'
                WHEN NULLIF(TRIM(survey_submissions.respondent_email), '') IS NOT NULL THEN 'email'
                ELSE 'name'
            END
            SQL;

        $identity = <<<'SQL'
            CASE
                WHEN survey_submissions.user_id IS NOT NULL THEN CAST(survey_submissions.user_id AS CHAR)
                WHEN NULLIF(TRIM(survey_submissions.identity_number), '') IS NOT NULL THEN TRIM(survey_submissions.identity_number)
                WHEN NULLIF(TRIM(survey_submissions.respondent_email), '') IS NOT NULL THEN LOWER(TRIM(survey_submissions.respondent_email))
                ELSE LOWER(TRIM(survey_submissions.respondent_name))
            END
            SQL;

        $identifiedRespondents = parent::getEloquentQuery()
            ->whereIn('survey_submissions.status', ['submitted', 'completed'])
            ->whereIn('survey_submissions.respondent_type', RespondentType::values())
            ->where(function (Builder $query): void {
                $query->whereNotNull('survey_submissions.user_id')
                    ->orWhereRaw("NULLIF(TRIM(survey_submissions.identity_number), '') IS NOT NULL")
                    ->orWhereRaw("NULLIF(TRIM(survey_submissions.respondent_email), '') IS NOT NULL")
                    ->orWhereRaw("NULLIF(TRIM(survey_submissions.respondent_name), '') IS NOT NULL");
            })
            ->select([
                'survey_submissions.id',
                'survey_submissions.respondent_type',
                'survey_submissions.assessment_session_id',
                'survey_submissions.submitted_at',
            ])
            ->selectRaw("{$identityType} AS respondent_identity_type")
            ->selectRaw("{$identity} AS respondent_identity");

        $respondents = DB::query()
            ->fromSub($identifiedRespondents, 'identified_submissions')
            ->selectRaw('MIN(identified_submissions.id) AS id')
            ->selectRaw('COUNT(DISTINCT identified_submissions.assessment_session_id) AS sessions_count')
            ->selectRaw('MAX(identified_submissions.submitted_at) AS latest_submission_at')
            ->addSelect([
                'identified_submissions.respondent_type',
                'identified_submissions.respondent_identity_type',
                'identified_submissions.respondent_identity',
            ])
            ->groupBy(
                'identified_submissions.respondent_type',
                'identified_submissions.respondent_identity_type',
                'identified_submissions.respondent_identity',
            );

        return SurveySubmission::query()
            ->joinSub($respondents, 'respondent_summary', function (JoinClause $join): void {
                $join->on('survey_submissions.id', '=', 'respondent_summary.id');
            })
            ->select('survey_submissions.*')
            ->addSelect([
                'respondent_summary.sessions_count',
                'respondent_summary.latest_submission_at',
                'respondent_summary.respondent_identity_type',
                'respondent_summary.respondent_identity',
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionnaireRespondents::route('/'),
        ];
    }
}
