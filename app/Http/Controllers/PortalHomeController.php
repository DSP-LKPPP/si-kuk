<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\SurveySubmission;
use App\Services\AccountLinkingService;
use App\Services\SurveySubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalHomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! Auth::check()) {
            return view('welcome');
        }

        $user = $request->user();
        if ($user->hasAdminPanelAccess()) {
            return redirect()->to('/admin');
        }

        if ($user->account_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')->withErrors([
                'email' => 'Akun Anda belum aktif. Silakan hubungi administrator.',
            ]);
        }

        $tab = $request->query('tab', 'beranda');
        if (! in_array($tab, ['beranda', 'survei', 'riwayat', 'bantuan'], true)) {
            $tab = 'beranda';
        }

        // Sinkronkan otomatis riwayat kuesioner lama & penugasan program saat pengguna masuk ke portal
        AccountLinkingService::linkUserToLegacyData($user);

        $userRoles = $user->getRoleNames()->all();
        $respondentTypes = array_values(array_intersect(['peserta', 'pengawas', 'pelaksana'], $userRoles));
        $respondentTypes = $respondentTypes ?: ['peserta'];
        $now = now();

        $programs = AssessmentSession::query()
            ->with([
                'questionnaireType',
                'questionnaireLevel',
                'accessLinks' => fn ($query) => $query
                    ->whereIn('respondent_type', $respondentTypes)
                    ->where('is_active', true)
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                    ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions'))
                    ->with('formVersion.form'),
            ])
            ->openAndWithinSchedule($now)
            ->latest('starts_at')
            ->get()
            ->filter(function (AssessmentSession $program) use ($respondentTypes): bool {
                foreach ($respondentTypes as $role) {
                    if ($program->allowsAudience($role)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        $history = SurveySubmission::query()
            ->with(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel', 'formVersion.form'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['submitted', 'completed'])
            ->latest('submitted_at')
            ->get();

        $completedProgramIds = $history
            ->whereIn('respondent_type', $respondentTypes)
            ->pluck('assessment_session_id')
            ->filter()
            ->unique()
            ->all();

        $surveys = $programs
            ->filter(fn (AssessmentSession $program) => ! in_array($program->id, $completedProgramIds, true))
            ->values();

        $greeting = match (true) {
            (int) $now->format('G') < 11 => 'Selamat pagi',
            (int) $now->format('G') < 15 => 'Selamat siang',
            (int) $now->format('G') < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $avatarUrl = $user->socialAccounts()->whereNotNull('avatar_url')->value('avatar_url');

        return view('welcome', compact(
            'user',
            'tab',
            'programs',
            'surveys',
            'history',
            'completedProgramIds',
            'greeting',
            'avatarUrl',
            'respondentTypes',
        ));
    }

    public function openProgram(
        Request $request,
        AssessmentSession $assessmentSession,
        SurveySubmissionService $submissionService,
    ): View|RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);

        if (! $assessmentSession->isCurrentlyOpen()) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $assessmentSession->closedReasonMessage()]);
        }

        $audience = $this->resolveUserAudienceForSession($user, $assessmentSession, (string) $request->query('role', ''));
        if (! $audience) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Peran akun Anda tidak dapat mengisi kuesioner pada mode pelaksanaan ini.']);
        }

        if ($submissionService->findExistingSubmission($assessmentSession, $user, $audience)) {
            return redirect()
                ->route('home', ['tab' => 'riwayat'])
                ->with('status', 'Anda sudah mengirimkan kuesioner untuk pelaksanaan ujian ini.');
        }

        $link = $assessmentSession->accessLinks()
            ->with(['formVersion.form', 'formVersion.sections.questions.options'])
            ->where('respondent_type', $audience)
            ->where('is_active', true)
            ->whereHas('formVersion.form', fn ($query) => $query->where('audience', $audience)->where('is_active', true))
            ->whereHas('formVersion.sections.questions', fn ($query) => $query->where('is_active', true))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions'))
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
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);

        if (! $assessmentSession->isCurrentlyOpen()) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $assessmentSession->closedReasonMessage()]);
        }

        $audience = $this->resolveUserAudienceForSession($user, $assessmentSession, (string) $request->query('role', $request->input('audience', '')));
        if (! $audience) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Peran akun Anda tidak dapat mengisi kuesioner pada mode pelaksanaan ini.']);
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

        return redirect()
            ->route('home', ['tab' => 'riwayat'])
            ->with('status', "Terima kasih! Jawaban kuesioner Anda untuk \"{$assessmentSession->name}\" berhasil disimpan.");
    }

    private function resolveUserAudienceForSession($user, AssessmentSession $session, string $preferredRole = ''): ?string
    {
        $roles = $user->getRoleNames()->all();
        $candidateRoles = array_values(array_intersect(['peserta', 'pengawas', 'pelaksana'], $roles));
        if ($candidateRoles === []) {
            $candidateRoles = ['peserta'];
        }

        $allowedRoles = array_values(array_filter(
            $candidateRoles,
            fn (string $role): bool => $session->allowsAudience($role)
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
