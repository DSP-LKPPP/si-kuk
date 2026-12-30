<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentType;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Informasi ujian milik seorang peserta untuk portal.
 *
 * Hasil ujian baru terbuka setelah kuesionernya terkirim. Lewat dari batas otomatis, peserta masih bisa
 * mengisi susulan. Hanya jika admin sendiri yang menutup kuesionernya, hasil terbuka tanpa mengisi, sehingga
 * tidak ada peserta yang kehilangan akses ke nilainya.
 */
class ParticipantExamService
{
    public const CANCELLED = 'cancelled';

    public const UPCOMING = 'upcoming';

    /** Hasil belum ada atau belum dipublikasikan PPSDM. */
    public const WAITING = 'waiting';

    /** Hasil sudah ada, tetapi kuesionernya masih menunggu diisi. */
    public const LOCKED = 'locked';

    public const AVAILABLE = 'available';

    public function __construct(private readonly SurveySubmissionService $submissions) {}

    /**
     * @return Collection<int, array{session: AssessmentSession, starts_at: CarbonInterface|null, ends_at: CarbonInterface|null, slot_name: string|null, exam_number: string|null, state: string, can_fill: bool, is_late: bool, submission: SurveySubmission|null, result: array{passed: bool, label: string, score: float|null, missed: bool, certificate_number: string|null}|null}>
     */
    public function for(User $user): Collection
    {
        return AssessmentSession::constrainMembersToUser(AssessmentSessionMember::query(), $user)
            ->where('role', RespondentType::PESERTA)
            ->whereHas('assessmentSession')
            ->with(['assessmentSession.questionnaireLevel', 'assessmentSession.report', 'slot'])
            ->get()
            ->map(fn (AssessmentSessionMember $member): array => $this->exam($member, $user))
            ->sortByDesc(static fn (array $exam): int => $exam['starts_at']?->getTimestamp() ?? 0)
            ->values();
    }

    public function hasAvailableResult(User $user, AssessmentSession $session): bool
    {
        return $this->for($user)->contains(static fn (array $exam): bool => $exam['state'] === self::AVAILABLE && $exam['session']->is($session));
    }

    /**
     * @return array<string, mixed>
     */
    private function exam(AssessmentSessionMember $member, User $user): array
    {
        $session = $member->assessmentSession;
        $startsAt = $member->slot?->starts_at ?? $session->starts_at;
        $submission = $this->submissions->findExistingSubmission($session, $user, RespondentType::PESERTA);
        $canFill = $submission === null
            && $session->isOpenFor(RespondentType::PESERTA)
            && $session->slotClosedReason($user, RespondentType::PESERTA) === null;
        $hasResult = $member->is_exam_result_published === true && filled($member->exam_result);
        $missed = $member->attendance() === AssessmentSessionMember::MISSED_EXAM;

        $state = match (true) {
            $session->status === 'cancelled' || $member->slot?->is_cancelled => self::CANCELLED,
            $hasResult && $canFill && ! $missed => self::LOCKED,
            $hasResult => self::AVAILABLE,
            $startsAt !== null && $startsAt->isFuture() => self::UPCOMING,
            default => self::WAITING,
        };

        return [
            'session' => $session,
            'starts_at' => $startsAt,
            'ends_at' => $member->slot?->ends_at ?? $session->ends_at,
            'slot_name' => $member->slot?->name,
            'exam_number' => $member->exam_number,
            'state' => $state,
            'can_fill' => $canFill,
            'is_late' => $canFill && ! $session->isCurrentlyOpen(),
            'submission' => $submission,
            'result' => $state === self::AVAILABLE ? [
                'passed' => $member->exam_result === AssessmentSessionMember::PASSED,
                'label' => ucwords(mb_strtolower($member->exam_result)),
                'score' => $member->exam_score,
                'missed' => $missed,
                'certificate_number' => $member->certificate_number,
            ] : null,
        ];
    }
}
