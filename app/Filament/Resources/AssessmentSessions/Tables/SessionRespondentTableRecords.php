<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Tables;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Support\IdentityNumberDisplay;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SessionRespondentTableRecords
{
    public static function paginate(
        AssessmentSession $session,
        string $respondentType,
        int $page,
        int $recordsPerPage,
        ?string $search,
        ?string $sortColumn,
        ?string $sortDirection,
        string $pageName,
        array $filters = [],
    ): LengthAwarePaginator {
        $records = self::all($session, $respondentType);
        $canViewFullIdentityNumber = IdentityNumberDisplay::canViewFullValue();

        foreach (['questionnaire_status' => 'questionnaire_status', 'attendance_status' => 'attendance', 'slot_id' => 'slot_id', 'exam_result' => 'exam_result'] as $filterName => $column) {
            $filterValue = $filters[$filterName]['value'] ?? null;

            if (filled($filterValue)) {
                $records = $records->where($column, (string) $filterValue);
            }
        }

        if (filled($search)) {
            $search = Str::lower(trim($search));
            $records = $records->filter(function (array $record) use ($search, $canViewFullIdentityNumber): bool {
                $searchableValues = [
                    $record['full_name'],
                    $record['email'],
                    $record['account_name'],
                    $record['questionnaire_status'],
                    $record['institution'],
                    $record['execution_label'],
                    $record['main_proctor_name'],
                    $record['location'],
                    $record['slot_name'],
                    $record['exam_number'],
                    $record['certificate_number'],
                ];

                if ($canViewFullIdentityNumber) {
                    $searchableValues[] = $record['identity_number'];
                }

                $searchable = Str::lower(implode(' ', array_filter($searchableValues)));

                return Str::contains($searchable, $search);
            });
        }

        $sortableColumns = [
            'full_name',
            'questionnaire_status',
            'submitted_at',
            'slot_name',
            'exam_score',
        ];
        $sortColumn = in_array($sortColumn, $sortableColumns, true) ? $sortColumn : 'full_name';
        $records = $records
            ->sortBy(
                static fn (array $record): mixed => $record[$sortColumn === 'slot_name' ? 'slot_sort' : $sortColumn] ?? '',
                SORT_NATURAL | SORT_FLAG_CASE,
                $sortDirection === 'desc',
            );

        if (! $canViewFullIdentityNumber) {
            $records = $records->map(static function (array $record): array {
                $record['identity_number'] = IdentityNumberDisplay::forCurrentUser($record['identity_number']);

                return $record;
            });
        }

        $total = $records->count();
        $recordsPerPage = max($recordsPerPage, 1);
        $page = max($page, 1);

        return new LengthAwarePaginator(
            $records->forPage($page, $recordsPerPage),
            $total,
            $recordsPerPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ],
        );
    }

    public static function count(AssessmentSession $session, string $respondentType): int
    {
        return self::all($session, $respondentType)->count();
    }

    /**
     * @return array{filled: int, total: int}
     */
    public static function responseCounts(AssessmentSession $session, string $respondentType): array
    {
        $records = self::all($session, $respondentType);

        return ['filled' => $records->where('questionnaire_status', 'submitted')->count(), 'total' => $records->count()];
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private static function all(AssessmentSession $session, string $respondentType): Collection
    {
        $members = $session->sessionMembers()
            ->where('role', $respondentType)
            ->with(['user', 'slot'])
            ->orderBy('id')
            ->get();
        $submissions = $session->submissions()
            ->where('respondent_type', $respondentType)
            ->with('user')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $submissionsByMember = [];
        $submissionOnlyGroups = [];

        foreach ($submissions as $submission) {
            $member = $members->first(fn (AssessmentSessionMember $member): bool => self::sameRespondent($member, $submission));

            if ($member) {
                $submissionsByMember[$member->getKey()] ??= $submission;

                continue;
            }

            $groupIndex = null;
            foreach ($submissionOnlyGroups as $index => $group) {
                if (self::sameRespondent($group[0], $submission)) {
                    $groupIndex = $index;
                    break;
                }
            }

            if ($groupIndex === null) {
                $submissionOnlyGroups[] = [$submission];
            } else {
                $submissionOnlyGroups[$groupIndex][] = $submission;
            }
        }

        $records = collect();
        $hasExamScores = $members->contains(fn (AssessmentSessionMember $member): bool => $member->exam_score !== null);

        foreach ($members as $member) {
            $records->put('member-'.$member->getKey(), self::record(
                member: $member,
                hasExamScores: $hasExamScores,
                latestSubmission: $submissionsByMember[$member->getKey()] ?? null,
            ));
        }

        foreach ($submissionOnlyGroups as $group) {
            $latestSubmission = $group[0];
            $records->put('submission-'.$latestSubmission->getKey(), self::record(
                member: null,
                latestSubmission: $latestSubmission,
            ));
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private static function record(
        ?AssessmentSessionMember $member,
        ?SurveySubmission $latestSubmission,
        bool $hasExamScores = false,
    ): array {
        $user = $member?->user ?: $latestSubmission?->user;
        $responseStatus = match ($latestSubmission?->status) {
            'submitted', 'completed' => 'submitted',
            'draft' => 'draft',
            'voided' => 'voided',
            null => 'not_submitted',
            default => 'not_submitted',
        };
        $id = $member
            ? 'member-'.$member->getKey()
            : 'submission-'.$latestSubmission?->getKey();

        return [
            'id' => $id,
            'member_id' => $member?->getKey(),
            'is_managed_by_metabase' => $member?->isManagedByMetabase() ?? false,
            'slot_id' => $member?->assessment_session_slot_id,
            'slot_name' => $member?->slot ? ($member->slot->name ?: 'Sesi ujian') : null,
            'slot_time' => $member?->slot?->timeLabel(),
            'slot_sort' => $member?->slot ? $member->slot->starts_at?->format('YmdHi').'-'.$member->slot->getKey() : null,
            'latest_submission_id' => $latestSubmission?->getKey(),
            'full_name' => $member?->full_name ?: ($latestSubmission?->respondent_name ?: $user?->name),
            'identity_number' => $member?->identity_number ?: ($latestSubmission?->identity_number ?: $user?->identity_number),
            'email' => $member?->email ?: ($latestSubmission?->respondent_email ?: $user?->email),
            'user_id' => $member?->user_id ?: $latestSubmission?->user_id,
            'attendance_status' => $member?->attendance_status,
            'attendance' => $member?->attendance($hasExamScores),
            'missed_exam' => $member?->missedExam($hasExamScores) ?? false,
            'exam_number' => $member?->exam_number,
            'exam_score' => $member?->exam_score,
            'exam_result' => $member?->exam_result,
            'is_exam_result_published' => $member?->is_exam_result_published,
            'certificate_number' => $member?->certificate_number,
            'account_name' => $user?->name,
            'questionnaire_status' => $responseStatus,
            'submitted_at' => $latestSubmission?->submitted_at,
            'institution' => $latestSubmission?->institution,
            'execution_label' => $latestSubmission?->execution_label,
            'main_proctor_name' => $latestSubmission?->main_proctor_name,
            'facilitator_name' => $latestSubmission?->facilitator_name,
            'location' => $latestSubmission?->location,
            'assessment_date' => $latestSubmission?->assessment_date,
            'has_issue' => $latestSubmission?->has_issue,
        ];
    }

    private static function sameRespondent(AssessmentSessionMember|SurveySubmission $left, AssessmentSessionMember|SurveySubmission $right): bool
    {
        $leftUserId = $left->user_id ? (int) $left->user_id : null;
        $rightUserId = $right->user_id ? (int) $right->user_id : null;

        if ($leftUserId !== null && $rightUserId !== null) {
            return $leftUserId === $rightUserId;
        }

        $leftIdentityNumber = trim((string) $left->identity_number);
        $rightIdentityNumber = trim((string) $right->identity_number);

        if ($leftIdentityNumber !== '' && $rightIdentityNumber !== '' && $leftIdentityNumber === $rightIdentityNumber) {
            return true;
        }

        $leftEmail = Str::lower(trim((string) ($left instanceof SurveySubmission ? $left->respondent_email : $left->email)));
        $rightEmail = Str::lower(trim((string) ($right instanceof SurveySubmission ? $right->respondent_email : $right->email)));

        if ($leftEmail !== '' && $rightEmail !== '' && $leftEmail === $rightEmail) {
            return true;
        }

        $leftHasIdentity = $leftUserId !== null || $leftIdentityNumber !== '' || $leftEmail !== '';
        $rightHasIdentity = $rightUserId !== null || $rightIdentityNumber !== '' || $rightEmail !== '';

        if ($leftHasIdentity || $rightHasIdentity) {
            return false;
        }

        $leftName = Str::lower(trim((string) ($left instanceof SurveySubmission ? $left->respondent_name : ($left->full_name ?: $left->user?->name))));
        $rightName = Str::lower(trim((string) ($right instanceof SurveySubmission ? $right->respondent_name : ($right->full_name ?: $right->user?->name))));

        return $leftName !== '' && $leftName === $rightName;
    }
}
