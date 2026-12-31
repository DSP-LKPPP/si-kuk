<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Integrations\Metabase\Services\MetabaseSchedulePullService;
use App\Models\AssessmentSession;
use App\Models\ExamSyncRequest;
use App\Models\SurveyAccessLink;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\AccountLinkingService;
use App\Services\ExamSyncRequestService;
use App\Services\ParticipantExamService;
use App\Services\SurveySubmissionService;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalHomeController extends Controller
{
    public function index(Request $request, ParticipantExamService $participantExams, ExamSyncRequestService $syncRequests, MetabaseSchedulePullService $metabase): View|RedirectResponse
    {
        if (! Auth::check()) {
            return view('welcome');
        }

        $user = $request->user();
        if ($user->hasAdminPanelAccess()) {
            return redirect()->to($user->homeUrl());
        }

        if ($user->account_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')->withErrors([
                'email' => 'Akun Anda belum aktif. Silakan hubungi administrator.',
            ]);
        }

        // Dicocokkan lebih dulu karena ujian yang baru masuk bisa menambah peran akun ini.
        $examSyncRequests = $user->examSyncRequests()->with('submission')->latest('id')->limit(20)->get();
        $examSyncRequests->each(fn (ExamSyncRequest $examRequest): bool => $syncRequests->match($examRequest));
        $openExamSyncCount = $examSyncRequests->filter(fn (ExamSyncRequest $examRequest): bool => $examRequest->status->isOpen())->count();

        $canViewTemplateActivityLogs = $user->hasRole('pengawas');
        $allowedTabs = ['beranda', 'survei', 'riwayat', 'bantuan', 'profil', ExamSyncRequestController::TAB];
        if ($canViewTemplateActivityLogs) {
            $allowedTabs[] = 'audit';
        }

        $userRoles = $user->getRoleNames()->all();
        $respondentTypes = array_values(array_intersect(RespondentType::values(), $userRoles));
        $respondentTypes = $respondentTypes ?: ['peserta'];
        $canViewExams = in_array(RespondentType::PESERTA, $respondentTypes, true);
        if ($canViewExams) {
            $allowedTabs[] = 'ujian';
        }

        $tab = $request->query('tab', 'beranda');
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'beranda';
        }

        // Sinkronkan otomatis riwayat kuesioner lama & penugasan program saat pengguna masuk ke portal
        AccountLinkingService::linkUserToLegacyData($user);

        $now = now();

        $programQuery = AssessmentSession::query()->openAndWithinSchedule($now)
            ->where(fn (Builder $query) => $this->constrainToAllowedAudiences($query, $user, $respondentTypes));
        $activeProgramCount = $programQuery->count();
        $programs = $programQuery->with(['questionnaireType', 'questionnaireLevel', 'report'])->limit(4)->get();

        $historyQuery = SurveySubmission::query()
            ->with(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel', 'assessmentSession.report', 'formVersion.form'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['submitted', 'completed'])
            ->latest('submitted_at');
        $historyCount = (clone $historyQuery)->count();
        $history = $tab === 'riwayat' ? $historyQuery->get() : collect();
        $recentSubmissions = $tab === 'beranda' ? (clone $historyQuery)->limit(4)->get() : collect();
        $supportTickets = $tab === 'bantuan' ? $user->supportTickets()->latest()->latest('id')->limit(20)->get() : collect();
        $templateActivityLogs = collect();
        $auditFormId = $request->integer('form_id') ?: null;

        if ($tab === 'audit') {
            $activityQuery = SurveyFormActivityLog::query()
                ->visibleTo($user)
                ->with('assessmentSession')
                ->when($auditFormId, fn ($query) => $query->where('survey_form_id', $auditFormId))
                ->latest('created_at')
                ->latest('id');
            $templateActivityLogs = $activityQuery->paginate(20)->withQueryString();
        }

        $completedProgramIds = SurveySubmission::query()
            ->where('user_id', $user->id)
            ->whereIn('respondent_type', $respondentTypes)
            ->whereIn('status', ['submitted', 'completed'])
            ->whereNotNull('assessment_session_id')
            ->distinct()
            ->pluck('assessment_session_id')
            ->all();

        $surveyQuery = AssessmentSession::query()
            ->with(['questionnaireType', 'questionnaireLevel', 'report'])
            ->openAndWithinSchedule($now)
            ->where(fn (Builder $query) => $this->constrainToAllowedAudiences($query, $user, $respondentTypes))
            ->when($completedProgramIds, fn ($query) => $query->whereNotIn('id', $completedProgramIds))
            ->orderByQuestionnaireDeadline()
            ->latest('starts_at')
            ->latest('id');
        $availableCount = $surveyQuery->count();
        $endingSoonCount = (clone $surveyQuery)->questionnaireClosesBefore($now->copy()->addDays(3))->count();
        $surveys = $tab === 'survei'
            ? $surveyQuery->paginate(12)->withQueryString()
            : $surveyQuery->limit(30)->get();
        $questionCounts = match ($tab) {
            'beranda' => $this->countQuestions($surveys->take(1), $user, $respondentTypes),
            'survei' => $this->countQuestions($surveys->getCollection(), $user, $respondentTypes),
            default => [],
        };
        $monthlyActivity = $tab === 'riwayat' ? $this->monthlyActivity($history, $now) : [];

        $exams = $canViewExams && in_array($tab, ['beranda', 'survei', 'ujian'], true) ? $participantExams->for($user) : collect();

        $isMetabaseUnreachable = $tab === ExamSyncRequestController::TAB && $metabase->isRecentlyUnreachable();

        $isAwaitingExam = $examSyncRequests->contains(fn (ExamSyncRequest $examRequest): bool => $examRequest->isAwaitingExam());
        $selectableQuestionnaires = $tab === 'survei' && $activeProgramCount === 0 && ! $isAwaitingExam ? $syncRequests->availableQuestionnaires() : [];

        $greeting = match (true) {
            (int) $now->format('G') < 11 => 'Selamat pagi',
            (int) $now->format('G') < 15 => 'Selamat siang',
            (int) $now->format('G') < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $googleAccount = $tab === 'profil' ? $user->socialAccounts()->where('provider', 'google')->latest('id')->first() : null;
        $avatarUrl = $user->socialAccounts()->whereNotNull('avatar_url')->value('avatar_url');

        return view('welcome', compact(
            'user',
            'tab',
            'programs',
            'surveys',
            'history',
            'completedProgramIds',
            'activeProgramCount',
            'availableCount',
            'endingSoonCount',
            'questionCounts',
            'monthlyActivity',
            'historyCount',
            'recentSubmissions',
            'supportTickets',
            'templateActivityLogs',
            'auditFormId',
            'canViewTemplateActivityLogs',
            'greeting',
            'avatarUrl',
            'googleAccount',
            'respondentTypes',
            'canViewExams',
            'exams',
            'examSyncRequests',
            'openExamSyncCount',
            'isMetabaseUnreachable',
            'selectableQuestionnaires',
        ));
    }

    public function openProgram(
        Request $request,
        AssessmentSession $assessmentSession,
        SurveySubmissionService $submissionService,
    ): View|RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);

        $audience = $this->resolveUserAudienceForSession($user, $assessmentSession, (string) $request->query('role', ''));
        if (! $assessmentSession->isOpenFor($audience)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $assessmentSession->closedReasonMessage()]);
        }

        if (! $audience) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Anda tidak terdaftar pada pelaksanaan ujian ini, atau peran akun Anda tidak dapat mengisi kuesioner pada mode pelaksanaan ini.']);
        }

        if (($slotClosedReason = $assessmentSession->slotClosedReason($user, $audience)) !== null) {
            return redirect()->route('home', ['tab' => 'survei'])->withErrors(['survey' => $slotClosedReason]);
        }

        if ($submissionService->findExistingSubmission($assessmentSession, $user, $audience)) {
            return redirect()
                ->route('home', ['tab' => 'riwayat'])
                ->with('status', 'Anda sudah mengirimkan kuesioner untuk pelaksanaan ujian ini.');
        }

        $link = $this->usableAccessLinks($assessmentSession, $audience)
            ->with(['formVersion.form', 'formVersion.sections.questions.options'])
            ->first();

        $version = $link?->formVersion?->loadMissing(['form', 'sections.questions.options'])
            ?? $submissionService->resolveOrCreateFormVersion($assessmentSession, $audience);

        return view('survey.access', [
            'link' => $link,
            'program' => $assessmentSession->load(['questionnaireType', 'questionnaireLevel']),
            'form' => $version->form,
            'version' => $version,
            'audience' => $audience,
            'user' => $user,
            'submitUrl' => route('portal.program.submit', ['assessmentSession' => $assessmentSession, 'role' => $audience]),
        ]);
    }

    public function submitProgram(
        Request $request,
        AssessmentSession $assessmentSession,
        SurveySubmissionService $submissionService,
        ParticipantExamService $participantExams,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);

        $audience = $this->resolveUserAudienceForSession($user, $assessmentSession, (string) $request->query('role', $request->input('audience', '')));
        if (! $assessmentSession->isOpenFor($audience)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $assessmentSession->closedReasonMessage()]);
        }

        if (! $audience) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Anda tidak terdaftar pada pelaksanaan ujian ini, atau peran akun Anda tidak dapat mengisi kuesioner pada mode pelaksanaan ini.']);
        }

        if (($slotClosedReason = $assessmentSession->slotClosedReason($user, $audience)) !== null) {
            return redirect()->route('home', ['tab' => 'survei'])->withErrors(['survey' => $slotClosedReason]);
        }

        $link = $assessmentSession->accessLinks()
            ->where('respondent_type', $audience)
            ->where('is_active', true)
            ->whereHas('formVersion.form', fn ($query) => $query->where('audience', $audience)->where('is_active', true))
            ->whereHas('formVersion.sections.questions', fn ($query) => $query->where('is_active', true))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions'))
            ->first();

        $version = $link?->formVersion?->loadMissing(['form', 'sections.questions.options'])
            ?? $submissionService->resolveOrCreateFormVersion($assessmentSession, $audience);

        $submissionService->validateAndSubmit(
            $request,
            $assessmentSession,
            $version,
            $user,
            $audience,
            $link,
        );

        $hasResult = $audience === RespondentType::PESERTA && $participantExams->hasAvailableResult($user, $assessmentSession);

        return redirect()
            ->route('home', ['tab' => $hasResult ? 'ujian' : 'riwayat'])
            ->with('status', "Terima kasih! Jawaban kuesioner Anda untuk \"{$assessmentSession->name}\" berhasil disimpan.".($hasResult ? ' Hasil ujian Anda sudah bisa dilihat.' : ''));
    }

    /**
     * Link akses yang masih dapat dipakai untuk membuka formulir kegiatan.
     *
     * @return HasMany<SurveyAccessLink, AssessmentSession>
     */
    private function usableAccessLinks(AssessmentSession $session, string $audience): HasMany
    {
        return $session->accessLinks()
            ->where('respondent_type', $audience)
            ->where('is_active', true)
            ->whereHas('formVersion.form', fn ($query) => $query->where('audience', $audience)->where('is_active', true))
            ->whereHas('formVersion.sections.questions', fn ($query) => $query->where('is_active', true))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions'));
    }

    /**
     * Jumlah pertanyaan formulir yang akan dibuka openProgram() untuk tiap kegiatan.
     * Kegiatan yang formulirnya belum tersedia tidak disertakan.
     *
     * @param  Collection<int, AssessmentSession>  $sessions
     * @param  list<string>  $respondentTypes
     * @return array<int, int>
     */
    private function countQuestions(Collection $sessions, User $user, array $respondentTypes): array
    {
        $versionIds = $sessions
            ->mapWithKeys(function (AssessmentSession $session) use ($user, $respondentTypes): array {
                $audience = count($respondentTypes) === 1
                    ? $respondentTypes[0]
                    : $this->resolveUserAudienceForSession($user, $session);

                return [$session->id => $audience === null ? null : (
                    $this->usableAccessLinks($session, $audience)->value('survey_form_version_id')
                    ?? $session->resolveActiveFormVersion($audience)?->id
                )];
            })
            ->filter();

        $countsByVersion = SurveyQuestion::query()
            ->join('survey_sections', 'survey_sections.id', '=', 'survey_questions.survey_section_id')
            ->whereIn('survey_sections.survey_form_version_id', $versionIds->unique()->values())
            ->where('survey_questions.is_active', true)
            ->groupBy('survey_sections.survey_form_version_id')
            ->selectRaw('survey_sections.survey_form_version_id as version_id, count(*) as total')
            ->pluck('total', 'version_id');

        return $versionIds
            ->map(fn (int $versionId): int => (int) $countsByVersion->get($versionId, 0))
            ->filter()
            ->all();
    }

    /**
     * Jumlah kuesioner terkirim per bulan selama 12 bulan terakhir, termasuk bulan berjalan.
     *
     * @param  Collection<int, SurveySubmission>  $history
     * @return list<array{month: CarbonInterface, count: int}>
     */
    private function monthlyActivity(Collection $history, CarbonInterface $now): array
    {
        $countsByMonth = $history->countBy(fn (SurveySubmission $submission): string => (string) $submission->submitted_at?->format('Y-m'));

        return array_map(function (int $monthsAgo) use ($countsByMonth, $now): array {
            $month = $now->copy()->startOfMonth()->subMonths($monthsAgo);

            return ['month' => $month, 'count' => (int) $countsByMonth->get($month->format('Y-m'), 0)];
        }, range(11, 0));
    }

    /**
     * Keep the portal session list in line with resolveUserAudienceForSession(): respondents only
     * see sessions whose roster lists them under their role, except tim layanan who sees every
     * Non Level 1 session.
     *
     * @param  Builder<AssessmentSession>  $query
     * @param  list<string>  $respondentTypes
     */
    private function constrainToAllowedAudiences(Builder $query, User $user, array $respondentTypes): void
    {
        $query->where(function (Builder $visible) use ($user, $respondentTypes): void {
            $visible->whereRaw('1 = 0');

            foreach ($respondentTypes as $role) {
                $visible->orWhere(function (Builder $session) use ($user, $role): void {
                    if ($role !== RespondentType::TIM_LAYANAN) {
                        $session->whereRosteredInStartedSlot($user, $role, now());
                    }

                    match ($role) {
                        RespondentType::PESERTA => null,
                        RespondentType::PENGAWAS, RespondentType::PELAKSANA => $session->where(fn (Builder $query) => $query
                            ->where('delivery_mode', '!=', 'online')
                            ->orWhereRelation('questionnaireLevel', 'code', NonLevelOneClusterCatalog::LEVEL_CODE)),
                        default => $session->whereRelation('questionnaireLevel', 'code', NonLevelOneClusterCatalog::LEVEL_CODE),
                    };
                });
            }
        });
    }

    private function resolveUserAudienceForSession(User $user, AssessmentSession $session, string $preferredRole = ''): ?string
    {
        $roles = $user->getRoleNames()->all();
        $candidateRoles = array_values(array_intersect(RespondentType::values(), $roles));
        if ($candidateRoles === []) {
            $candidateRoles = ['peserta'];
        }

        $allowedRoles = array_values(array_filter(
            $candidateRoles,
            fn (string $role): bool => $session->allowsAudience($role)
                && ($role === RespondentType::TIM_LAYANAN || $session->hasRosteredMember($user, $role))
        ));

        if ($allowedRoles === []) {
            return null;
        }

        if ($preferredRole !== '' && in_array($preferredRole, $allowedRoles, true)) {
            return $preferredRole;
        }

        return $allowedRoles[0];
    }
}
