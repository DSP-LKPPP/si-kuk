<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Forms;

use App\Filament\Resources\QuestionnaireRespondents\QuestionnaireRespondentResource;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\IdentityNumberDisplay;
use App\Support\RespondentType;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class QuestionnaireRespondentSelect
{
    private const USER_PREFIX = 'user:';

    private const SUBMISSION_PREFIX = 'submission:';

    private const RESULTS_LIMIT = 50;

    public static function make(string|Closure $respondentType): Select
    {
        return Select::make('respondent_submission_id')
            ->label(fn (): string => self::canSelectAccounts()
                ? 'Pilih Akun Terdaftar / Direktori Pengisi Kuesioner'
                : 'Pilih dari Direktori Pengisi Kuesioner')
            ->helperText(fn (): string => self::canSelectAccounts()
                ? 'Pilih akun user dengan role yang sesuai atau orang yang sudah pernah mengisi kuesioner, atau biarkan kosong untuk input manual.'
                : 'Pilih orang yang sudah pernah mengisi, atau biarkan kosong untuk input manual. Penambahan dari akun terdaftar hanya dapat dilakukan oleh Super Admin.')
            ->searchable()
            ->live()
            ->options(function (Get $get) use ($respondentType): array {
                $role = self::resolveRespondentType($respondentType, $get);

                if (! $role) {
                    return [];
                }

                return self::accountOptions(self::accountsQuery($role)->orderBy('name'));
            })
            ->getSearchResultsUsing(function (string $search, Get $get) use ($respondentType): array {
                $role = self::resolveRespondentType($respondentType, $get);
                $search = trim($search);

                if (! $role) {
                    return [];
                }

                if ($search === '') {
                    return self::accountOptions(self::accountsQuery($role)->orderBy('name'));
                }

                $canSearchByIdentityNumber = IdentityNumberDisplay::canViewFullValue();
                $pattern = '%'.$search.'%';

                $accountOptions = self::accountOptions(
                    self::accountsQuery($role)
                        ->where(function (Builder $query) use ($pattern, $canSearchByIdentityNumber): void {
                            $query->where('users.name', 'like', $pattern)
                                ->orWhere('users.email', 'like', $pattern);

                            if ($canSearchByIdentityNumber) {
                                $query->orWhere('users.identity_number', 'like', $pattern);
                            }
                        })
                        ->orderBy('name'),
                );

                $submissionOptions = self::respondentsQuery($role)
                    ->where(function (Builder $query) use ($pattern, $canSearchByIdentityNumber): void {
                        $query->where('respondent_name', 'like', $pattern)
                            ->orWhere('respondent_email', 'like', $pattern);

                        if ($canSearchByIdentityNumber) {
                            $query->orWhere('identity_number', 'like', $pattern);
                        }
                    })
                    ->limit(self::RESULTS_LIMIT)
                    ->get()
                    ->mapWithKeys(fn (SurveySubmission $submission): array => [
                        self::SUBMISSION_PREFIX.$submission->getKey() => self::submissionLabel($submission),
                    ])
                    ->all();

                return $accountOptions + $submissionOptions;
            })
            ->getOptionLabelUsing(function (mixed $value, Get $get) use ($respondentType): ?string {
                $role = self::resolveRespondentType($respondentType, $get);

                if (! $role) {
                    return null;
                }

                $source = self::resolveSource($value, $role);

                return match (true) {
                    $source instanceof User => self::accountLabel($source),
                    $source instanceof SurveySubmission => self::submissionLabel($source),
                    default => null,
                };
            })
            ->afterStateUpdated(function (mixed $state, Get $get, Set $set) use ($respondentType): void {
                $role = self::resolveRespondentType($respondentType, $get);

                if (! $role) {
                    return;
                }

                $source = self::resolveSource($state, $role);

                if (! $source) {
                    return;
                }

                $identity = self::identityFromSource($source);

                $set('full_name', $identity['full_name']);

                if (IdentityNumberDisplay::canViewFullValue()) {
                    $set('identity_number', $identity['identity_number']);
                }

                $set('email', $identity['email']);
            });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyToMemberData(array $data, string $respondentType): array
    {
        $selectedValue = $data['respondent_submission_id'] ?? null;
        unset($data['respondent_submission_id'], $data['user_id']);

        if ($selectedValue === null || $selectedValue === '') {
            return $data;
        }

        $source = self::resolveSource($selectedValue, $respondentType);

        if (! $source) {
            throw ValidationException::withMessages([
                'respondent_submission_id' => 'Akun atau pengisi kuesioner tidak ditemukan pada jenis responden ini.',
            ]);
        }

        $identity = self::identityFromSource($source);

        $data['user_id'] = $identity['user_id'];
        $data['full_name'] = filled($data['full_name'] ?? null) ? $data['full_name'] : $identity['full_name'];
        $data['identity_number'] = filled($data['identity_number'] ?? null) ? $data['identity_number'] : $identity['identity_number'];
        $data['email'] = filled($data['email'] ?? null) ? $data['email'] : $identity['email'];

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

        return RespondentType::isValid($role) ? $role : null;
    }

    /**
     * Resolve a selected option into a user account (`user:{id}`) or a questionnaire submission
     * (`submission:{id}`, or a plain numeric id kept for backwards compatibility).
     */
    private static function resolveSource(mixed $value, string $respondentType): User|SurveySubmission|null
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = (string) $value;

        if (str_starts_with($value, self::USER_PREFIX)) {
            $userId = substr($value, strlen(self::USER_PREFIX));

            return self::canSelectAccounts() && ctype_digit($userId)
                ? self::accountsQuery($respondentType)->whereKey((int) $userId)->first()
                : null;
        }

        if (str_starts_with($value, self::SUBMISSION_PREFIX)) {
            $value = substr($value, strlen(self::SUBMISSION_PREFIX));
        }

        return ctype_digit($value)
            ? self::respondentsQuery($respondentType)->whereKey((int) $value)->first()
            : null;
    }

    /**
     * @return array{user_id: int|null, full_name: string|null, identity_number: string|null, email: string|null}
     */
    private static function identityFromSource(User|SurveySubmission $source): array
    {
        if ($source instanceof User) {
            return [
                'user_id' => $source->getKey(),
                'full_name' => $source->name,
                'identity_number' => $source->identity_number,
                'email' => $source->email,
            ];
        }

        return [
            'user_id' => $source->user_id,
            'full_name' => $source->respondent_name,
            'identity_number' => $source->identity_number,
            'email' => $source->respondent_email,
        ];
    }

    /**
     * Only Super Admins may add session members directly from registered user accounts.
     */
    private static function canSelectAccounts(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    /**
     * Approved user accounts that hold the Spatie role matching the respondent type.
     *
     * @return Builder<User>
     */
    private static function accountsQuery(string $respondentType): Builder
    {
        return User::query()
            ->where('account_status', 'approved')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $respondentType));
    }

    /**
     * @param  Builder<User>  $query
     * @return array<string, string>
     */
    private static function accountOptions(Builder $query): array
    {
        if (! self::canSelectAccounts()) {
            return [];
        }

        return $query
            ->limit(self::RESULTS_LIMIT)
            ->get(['users.id', 'users.name', 'users.email', 'users.identity_number'])
            ->mapWithKeys(fn (User $user): array => [
                self::USER_PREFIX.$user->getKey() => self::accountLabel($user),
            ])
            ->all();
    }

    private static function respondentsQuery(string $respondentType): Builder
    {
        return QuestionnaireRespondentResource::getEloquentQuery()
            ->where('survey_submissions.respondent_type', $respondentType);
    }

    private static function accountLabel(User $user): string
    {
        return implode(' · ', array_filter([
            $user->name ?: 'Nama tidak tercatat',
            IdentityNumberDisplay::forCurrentUser($user->identity_number),
            $user->email,
            'Akun terdaftar',
        ]));
    }

    private static function submissionLabel(SurveySubmission $submission): string
    {
        return implode(' · ', array_filter([
            $submission->respondent_name ?: 'Nama tidak tercatat',
            IdentityNumberDisplay::forCurrentUser($submission->identity_number),
            $submission->respondent_email,
        ]));
    }
}
