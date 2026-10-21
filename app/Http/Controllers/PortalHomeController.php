<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\SurveySubmission;
use App\Services\AccountLinkingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalHomeController extends Controller
{
    public function index(Request $request)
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
            ->where('status', 'open')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->whereHas('accessLinks', fn ($query) => $query
                ->whereIn('respondent_type', $respondentTypes)
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions')))
            ->latest('starts_at')
            ->get()
            ->filter(function (AssessmentSession $program) use ($user, $userRoles): bool {
                $programTypes = $program->accessLinks->pluck('respondent_type')->unique()->all();
                $staffRoles = array_values(array_intersect(['pengawas', 'pelaksana'], $userRoles));

                if (in_array('peserta', $programTypes, true) && in_array('peserta', $userRoles, true)) {
                    return true;
                }

                foreach ($staffRoles as $role) {
                    if (in_array($role, $programTypes, true) && $user->assessmentPrograms()
                        ->where('assessment_sessions.id', $program->id)
                        ->wherePivot('role', $role)
                        ->exists()) {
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

        $completedProgramIds = $history->pluck('assessment_session_id')->filter()->unique()->all();
        $surveys = $programs->filter(fn (AssessmentSession $program) => ! in_array($program->id, $completedProgramIds, true))->values();
        $greeting = match (true) {
            (int) $now->format('G') < 11 => 'Selamat pagi',
            (int) $now->format('G') < 15 => 'Selamat siang',
            (int) $now->format('G') < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $avatarUrl = $user->socialAccounts()->whereNotNull('avatar_url')->value('avatar_url');

        return view('welcome', compact(
            'user', 'tab', 'programs', 'surveys', 'history', 'completedProgramIds', 'greeting', 'avatarUrl', 'respondentTypes'
        ));
    }

    public function openProgram(Request $request, AssessmentSession $assessmentSession)
    {
        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);
        abort_unless($assessmentSession->status === 'open', 403, 'Program belum dibuka atau sudah ditutup.');
        abort_if($assessmentSession->starts_at && now()->lt($assessmentSession->starts_at), 403, 'Program belum dimulai.');
        abort_if($assessmentSession->ends_at && now()->gt($assessmentSession->ends_at), 403, 'Waktu pengisian sudah berakhir.');

        $roles = $user->getRoleNames()->all();
        $allowedTypes = [];
        if (in_array('peserta', $roles, true)) {
            $allowedTypes[] = 'peserta';
        }
        foreach (['pengawas', 'pelaksana'] as $role) {
            if (in_array($role, $roles, true) && $user->assessmentPrograms()
                ->where('assessment_sessions.id', $assessmentSession->id)
                ->wherePivot('role', $role)->exists()) {
                $allowedTypes[] = $role;
            }
        }

        abort_if($allowedTypes === [], 403, 'Anda tidak memiliki akses ke program ini.');

        $link = $assessmentSession->accessLinks()
            ->with(['formVersion.form', 'formVersion.sections'])
            ->whereIn('respondent_type', $allowedTypes)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('max_submissions')->orWhereColumn('submission_count', '<', 'max_submissions'))
            ->first();

        abort_unless($link, 404, 'Kuesioner aktif untuk peran Anda belum tersedia.');

        return view('survey.access', [
            'link' => $link,
            'program' => $assessmentSession->load(['questionnaireType', 'questionnaireLevel']),
            'form' => $link->formVersion?->form,
        ]);
    }
}
