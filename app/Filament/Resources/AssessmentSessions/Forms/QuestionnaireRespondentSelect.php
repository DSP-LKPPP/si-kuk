<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Forms;

use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Support\IdentityNumberDisplay;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class QuestionnaireRespondentSelect
{
    public static function make(string|Closure $respondentType): Select
    {
        return Select::make('respondent_submission_id')
            ->label('Pilih dari Direktori Pengisi Kuesioner')
            ->helperText('Pilih orang yang sudah pernah mengisi, atau biarkan kosong untuk input manual.')
            ->searchable()
            ->live()
            ->getSearchResultsUsing(function (string $search, Get $get) use ($respondentType): array {
                $role = self::resolveRespondentType($respondentType, $get);
                $search = trim($search);

                if (! $role || $search === '') {
                    return [];
                }

                $canSearchByIdentityNumber = IdentityNumberDisplay::canViewFullValue();

                return self::respondentsQuery($role)
                    ->where(function (Builder $query) use ($search, $canSearchByIdentityNumber): void {
                        $pattern = '%'.$search.'%';
                        $query->where('respondent_name', 'like', $pattern)
                            ->orWhere('respondent_email', 'like', $pattern);

                        if ($canSearchByIdentityNumber) {
                            $query->orWhere('identity_number', 'like', $pattern);
                        }
                    })
                    ->limit(50)
                    ->get()
                    ->mapWithKeys(fn (SurveySubmission $submission): array => [
                        $submission->getKey() => self::label($submission),
                    ])
                    ->all();
            })
            ->getOptionLabelUsing(function (mixed $value, Get $get) use ($respondentType): ?string {
                $role = self::resolveRespondentType($respondentType, $get);

                if (! $role || ! is_numeric($value)) {
                    return null;
                }

                $submission = self::respondentsQuery($role)->whereKey((int) $value)->first();

                return $submission ? self::label($submission) : null;
            })
            ->afterStateUpdated(function (mixed $state, Get $get, Set $set) use ($respondentType): void {
                $role = self::resolveRespondentType($respondentType, $get);

                if (! $role || ! is_numeric($state)) {
                    return;
                }

                $submission = self::respondentsQuery($role)->whereKey((int) $state)->first();

                if (! $submission) {
                    return;
                }

                $set('full_name', $submission->respondent_name);

                if (IdentityNumberDisplay::canViewFullValue()) {
                    $set('identity_number', $submission->identity_number);
                }

                $set('email', $submission->respondent_email);
            });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyToMemberData(array $data, string $respondentType): array
    {
        $submissionId = $data['respondent_submission_id'] ?? null;
        unset($data['respondent_submission_id'], $data['user_id']);

        if ($submissionId === null || $submissionId === '') {
            return $data;
        }

        $submission = is_numeric($submissionId)
            ? self::respondentsQuery($respondentType)->whereKey((int) $submissionId)->first()
            : null;

        if (! $submission) {
            throw ValidationException::withMessages([
                'respondent_submission_id' => 'Pengisi kuesioner tidak ditemukan pada jenis responden ini.',
            ]);
        }

        $data['user_id'] = $submission->user_id;
        $data['full_name'] = $data['full_name'] ?? $submission->respondent_name;
        $data['identity_number'] = $data['identity_number'] ?? $submission->identity_number;
        $data['email'] = $data['email'] ?? $submission->respondent_email;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function ensureNotAlreadyRostered(array $data, string $respondentType, int $sessionId): void
    {
        $userId = $data['user_id'] ?? null;
        $identityNumber = trim((string) ($data['identity_number'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));

        if (! $userId && $identityNumber === '' && $email === '') {
            return;
        }

        $isAlreadyRostered = AssessmentSessionMember::query()
            ->where('assessment_session_id', $sessionId)
            ->where('role', $respondentType)
            ->where(function (Builder $query) use ($userId, $identityNumber, $email): void {
                if ($userId) {
                    $query->orWhere('user_id', $userId);
                }

                if ($identityNumber !== '') {
                    $query->orWhere('identity_number', $identityNumber);
                }

                if ($email !== '') {
                    $query->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                }
            })
            ->exists();

        if ($isAlreadyRostered) {
            throw ValidationException::withMessages([
                'full_name' => 'Orang ini sudah terdaftar pada sesi dengan jenis yang sama.',
            ]);
        }
    }

    private static function resolveRespondentType(string|Closure $respondentType, Get $get): ?string
    {
        $role = $respondentType instanceof Closure ? $respondentType($get) : $respondentType;

        return in_array($role, ['peserta', 'pengawas', 'pelaksana'], true) ? $role : null;
    }

    private static function respondentsQuery(string $respondentType): Builder
    {
        return QuestionnaireRespondentResource::getEloquentQuery()
            ->where('survey_submissions.respondent_type', $respondentType);
    }

    private static function label(SurveySubmission $submission): string
    {
        return implode(' · ', array_filter([
            $submission->respondent_name ?: 'Nama tidak tercatat',
            IdentityNumberDisplay::forCurrentUser($submission->identity_number),
            $submission->respondent_email,
        ]));
    }
}
