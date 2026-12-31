<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Semua ujian yang melibatkan satu pengguna: dari daftar anggota kegiatan, ditambah kuesioner yang ia isi
 * tanpa terdaftar (Tim Layanan atau data import lama). Terbaru di atas.
 */
class UserExamHistoryRecords
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public static function paginate(User $user, int $page, int|string $recordsPerPage, array $filters, string $pageName): LengthAwarePaginator
    {
        $records = self::all($user);

        foreach (['role', 'questionnaire_status'] as $column) {
            if (filled($filters[$column]['value'] ?? null)) {
                $records = $records->where($column, $filters[$column]['value']);
            }
        }

        $perPage = $recordsPerPage === 'all' ? max($records->count(), 1) : max((int) $recordsPerPage, 1);

        return new LengthAwarePaginator($records->forPage($page, $perPage), $records->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName,
        ]);
    }

    public static function count(User $user): int
    {
        return self::all($user)->count();
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private static function all(User $user): Collection
    {
        $relations = ['assessmentSession.questionnaireLevel', 'assessmentSession.report'];
        $members = AssessmentSessionMember::query()->where('user_id', $user->getKey())->whereHas('assessmentSession')
            ->with([...$relations, 'slot'])->get();
        $submissions = self::submissions($user)->with($relations)->orderByDesc('submitted_at')->orderByDesc('id')->get();
        $sessionIdsWithScores = AssessmentSessionMember::query()->where('role', RespondentType::PESERTA)->whereNotNull('exam_score')
            ->whereIn('assessment_session_id', $members->pluck('assessment_session_id')->unique())
            ->distinct()->pluck('assessment_session_id')->flip();

        $key = static fn (AssessmentSessionMember|SurveySubmission $item): string => $item->assessment_session_id.'|'
            .($item instanceof SurveySubmission ? $item->respondent_type : $item->role);
        $latestSubmissions = $submissions->whereNotNull('assessment_session_id')->unique($key)->keyBy($key);
        $rosteredKeys = $members->map($key)->flip();

        $rostered = $members->mapWithKeys(static fn (AssessmentSessionMember $member): array => [
            'member-'.$member->getKey() => self::record($member->assessmentSession, $member, $latestSubmissions->get($key($member)), $sessionIdsWithScores->has($member->assessment_session_id)),
        ]);
        $unrostered = $submissions
            ->filter(static fn (SurveySubmission $submission): bool => $submission->assessment_session_id === null
                || (! $rosteredKeys->has($key($submission)) && $latestSubmissions->get($key($submission))->is($submission)))
            ->mapWithKeys(static fn (SurveySubmission $submission): array => [
                'submission-'.$submission->getKey() => self::record($submission->assessmentSession, null, $submission, false),
            ]);

        return $rostered->union($unrostered)->sortByDesc('sort');
    }

    /**
     * Kuesioner milik akun ini, termasuk hasil import yang belum terhubung ke akun tetapi NIK/NIP atau emailnya sama.
     *
     * @return Builder<SurveySubmission>
     */
    public static function submissions(User $user): Builder
    {
        return SurveySubmission::query()->where(fn (Builder $owned): Builder => $owned
            ->where('user_id', $user->getKey())
            ->orWhere(fn (Builder $unlinked): Builder => $unlinked
                ->whereNull('user_id')
                ->where(fn (Builder $identity): Builder => $identity
                    ->whereRaw('1 = 0')
                    ->when(filled($user->identity_number), fn (Builder $query): Builder => $query->orWhere('identity_number', $user->identity_number))
                    ->when(filled($user->email), fn (Builder $query): Builder => $query->orWhere('respondent_email', $user->email)))));
    }

    /**
     * @return array<string, mixed>
     */
    private static function record(?AssessmentSession $session, ?AssessmentSessionMember $member, ?SurveySubmission $submission, bool $hasExamScores): array
    {
        $startsAt = $member?->slot?->starts_at ?? $session?->starts_at;
        $endsAt = $member?->slot?->starts_at !== null ? $member->slot->ends_at : $session?->ends_at;

        return [
            'session_id' => $session?->getKey(),
            'session_name' => $session?->name ?? $submission?->execution_label ?? 'Ujian tidak tercatat',
            'scheme' => $session?->examSchemeLabel(),
            'level' => $session?->questionnaireLevel?->name,
            'tuk' => filled($session?->delivery_mode) ? $session->tukLabel() : null,
            'location' => $session?->displayLocation() ?: $submission?->location,
            'starts_at' => $startsAt,
            'time' => $startsAt === null ? null : $startsAt->format('H:i').($endsAt !== null ? '–'.$endsAt->format('H:i') : ''),
            'slot_name' => $member?->slot?->name,
            'role' => $member?->role ?? $submission?->respondent_type,
            'attendance' => $member?->attendance($hasExamScores),
            'exam_number' => $member?->exam_number,
            'exam_score' => $member?->exam_score,
            'exam_result' => $member?->exam_result,
            'is_exam_result_published' => $member?->is_exam_result_published,
            'certificate_number' => $member?->certificate_number,
            'submission_id' => $submission?->getKey(),
            'questionnaire_status' => match ($submission?->status) {
                'submitted', 'completed' => 'submitted',
                'draft', 'voided', SurveySubmission::STATUS_AWAITING_EXAM => $submission->status,
                default => 'not_submitted',
            },
            'submitted_at' => $submission?->submitted_at,
            'sort' => ($startsAt ?? $submission?->submitted_at)?->format('YmdHis') ?? '',
        ];
    }
}
