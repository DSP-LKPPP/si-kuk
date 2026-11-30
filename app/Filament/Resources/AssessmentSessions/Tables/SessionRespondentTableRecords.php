<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Tables;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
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
    ): LengthAwarePaginator {
        $records = self::all($session, $respondentType);

        if (filled($search)) {
            $search = Str::lower(trim($search));
            $records = $records->filter(function (array $record) use ($search): bool {
                $searchable = Str::lower(implode(' ', array_filter([
                    $record['full_name'],
                    $record['identity_number'],
                    $record['email'],
                    $record['account_name'],
                    $record['roster_status'],
                    $record['questionnaire_status'],
                    $record['institution'],
                    $record['execution_label'],
                    $record['main_proctor_name'],
                    $record['location'],
                ])));

                return Str::contains($searchable, $search);
            });
        }

        $sortableColumns = [
            'full_name',
            'identity_number',
            'email',
            'account_name',
            'roster_status',
            'questionnaire_status',
            'response_count',
            'submitted_at',
            'institution',
            'location',
        ];
        $sortColumn = in_array($sortColumn, $sortableColumns, true) ? $sortColumn : 'full_name';
        $records = $records
            ->sortBy(
                static fn (array $record): mixed => $record[$sortColumn] ?? '',
                SORT_NATURAL | SORT_FLAG_CASE,
                $sortDirection === 'desc',
            )
            ->values();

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
     * @return Collection<string, array<string, mixed>>
     */
    private static function all(AssessmentSession $session, string $respondentType): Collection
    {
        $members = $session->sessionMembers()
            ->where('role', $respondentType)
            ->with('user')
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
                $submissionsByMember[$member->getKey()][] = $submission;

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

        foreach ($members as $member) {
            $memberSubmissions = $submissionsByMember[$member->getKey()] ?? [];
            $latestSubmission = $memberSubmissions[0] ?? null;
            $records->put('member-'.$member->getKey(), self::record(
                member: $member,
                latestSubmission: $latestSubmission,
                submissions: $memberSubmissions,
            ));
        }

        foreach ($submissionOnlyGroups as $group) {
            $latestSubmission = $group[0];
            $records->put('submission-'.$latestSubmission->getKey(), self::record(
                member: null,
                latestSubmission: $latestSubmission,
                submissions: $group,
            ));
        }

        return $records;
    }

    /**
     * @param  list<SurveySubmission>  $submissions
     * @return array<string, mixed>
     */
    private static function record(
        ?AssessmentSessionMember $member,
        ?SurveySubmission $latestSubmission,
        array $submissions,
    ): array {
        $user = $member?->user ?: $latestSubmission?->user;
        $responseStatus = match ($latestSubmission?->status) {
            'submitted', 'completed' => 'Selesai',
            'draft' => 'Draft',
            'voided' => 'Dibatalkan',
            null => 'Belum mengisi',
            default => ucfirst((string) $latestSubmission->status),
        };
        $id = $member
            ? 'member-'.$member->getKey()
            : 'submission-'.$latestSubmission?->getKey();

        return [
            'id' => $id,
            'member_id' => $member?->getKey(),
            'latest_submission_id' => $latestSubmission?->getKey(),
            'submission_ids' => array_map(
                static fn (SurveySubmission $submission): int => (int) $submission->getKey(),
                $submissions,
            ),
            'full_name' => $member?->full_name ?: ($latestSubmission?->respondent_name ?: $user?->name),
            'identity_number' => $member?->identity_number ?: ($latestSubmission?->identity_number ?: $user?->identity_number),
            'email' => $member?->email ?: ($latestSubmission?->respondent_email ?: $user?->email),
            'user_id' => $member?->user_id ?: $latestSubmission?->user_id,
            'attendance_status' => $member?->attendance_status,
            'account_name' => $user?->name,
            'roster_status' => $member ? 'Terdaftar' : 'Respons saja',
            'questionnaire_status' => $responseStatus,
            'response_count' => count($submissions),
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
