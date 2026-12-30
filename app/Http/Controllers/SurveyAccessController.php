<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SurveyAccessLink;
use App\Services\ParticipantExamService;
use App\Services\SurveySubmissionService;
use App\Support\RespondentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SurveyAccessController extends Controller
{
    public function __invoke(Request $request, string $token, SurveySubmissionService $submissionService): View|RedirectResponse
    {
        // Seluruh pengisian KUK wajib login menggunakan akun (Google OAuth / akun terdaftar).
        if (! Auth::check()) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('portal.login');
        }

        $user = $request->user();
        if ($user->account_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')->withErrors([
                'email' => 'Akun Anda belum disetujui untuk mengisi kuesioner.',
            ]);
        }

        $link = SurveyAccessLink::query()
            ->with(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel', 'formVersion.form', 'formVersion.sections.questions.options'])
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->firstOrFail();

        if ($link->expires_at && now()->greaterThan($link->expires_at)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Tautan kuesioner ini sudah kedaluwarsa.']);
        }

        if ($link->max_submissions !== null && $link->submission_count >= $link->max_submissions) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Kuota pengisian pada tautan kuesioner ini sudah penuh.']);
        }

        $program = $link->assessmentSession;
        abort_if(! $program, 404, 'Data Pelaksana Ujian tidak ditemukan.');

        if (! $program->isOpenFor($link->respondent_type)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $program->closedReasonMessage()]);
        }

        $audience = $link->respondent_type;
        if (! $program->allowsAudience($audience)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Tautan ini tidak berlaku untuk mode pelaksanaan ujian ini.']);
        }

        if (($slotClosedReason = $program->slotClosedReason($user, $audience)) !== null) {
            return redirect()->route('home', ['tab' => 'survei'])->withErrors(['survey' => $slotClosedReason]);
        }

        if ($submissionService->findExistingSubmission($program, $user, $audience)) {
            return redirect()
                ->route('home', ['tab' => 'riwayat'])
                ->with('status', 'Anda sudah mengirimkan kuesioner untuk pelaksanaan ujian ini.');
        }

        $linkVersion = $link->formVersion?->loadMissing(['form', 'sections.questions.options']);
        $hasValidLinkVersion = $linkVersion
            && $linkVersion->form?->audience === $audience
            && $linkVersion->sections->flatMap->questions->where('is_active', true)->isNotEmpty();

        $version = $hasValidLinkVersion
            ? $linkVersion
            : $submissionService->resolveOrCreateFormVersion($program, $audience);

        return view('survey.access', [
            'link' => $link,
            'program' => $program,
            'form' => $version->form,
            'version' => $version,
            'audience' => $audience,
            'user' => $user,
            'submitUrl' => route('survey.access.submit', ['token' => $token]),
        ]);
    }

    public function submit(Request $request, string $token, SurveySubmissionService $submissionService, ParticipantExamService $participantExams): RedirectResponse
    {
        if (! Auth::check()) {
            $request->session()->put('url.intended', route('survey.access', ['token' => $token]));

            return redirect()->route('portal.login');
        }

        $user = $request->user();
        abort_unless($user && $user->account_status === 'approved', 403);

        $link = SurveyAccessLink::query()
            ->with(['assessmentSession', 'formVersion.form', 'formVersion.sections.questions.options'])
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->firstOrFail();

        if ($link->expires_at && now()->greaterThan($link->expires_at)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Tautan kuesioner ini sudah kedaluwarsa.']);
        }

        if ($link->max_submissions !== null && $link->submission_count >= $link->max_submissions) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => 'Kuota pengisian pada tautan kuesioner ini sudah penuh.']);
        }

        $program = $link->assessmentSession;
        abort_if(! $program, 404, 'Data Pelaksana Ujian tidak ditemukan.');

        if (! $program->isOpenFor($link->respondent_type)) {
            return redirect()
                ->route('home', ['tab' => 'survei'])
                ->withErrors(['survey' => $program->closedReasonMessage()]);
        }

        $audience = $link->respondent_type;
        if (($slotClosedReason = $program->slotClosedReason($user, $audience)) !== null) {
            return redirect()->route('home', ['tab' => 'survei'])->withErrors(['survey' => $slotClosedReason]);
        }

        $linkVersion = $link->formVersion?->loadMissing(['form', 'sections.questions.options']);
        $hasValidLinkVersion = $linkVersion
            && $linkVersion->form?->audience === $audience
            && $linkVersion->sections->flatMap->questions->where('is_active', true)->isNotEmpty();

        $version = $hasValidLinkVersion
            ? $linkVersion
            : $submissionService->resolveOrCreateFormVersion($program, $audience);

        $submissionService->validateAndSubmit(
            $request,
            $program,
            $version,
            $user,
            $audience,
            $link,
        );

        $hasResult = $audience === RespondentType::PESERTA && $participantExams->hasAvailableResult($user, $program);

        return redirect()
            ->route('home', ['tab' => $hasResult ? 'ujian' : 'riwayat'])
            ->with('status', "Terima kasih! Jawaban kuesioner Anda untuk \"{$program->name}\" berhasil disimpan.".($hasResult ? ' Hasil ujian Anda sudah bisa dilihat.' : ''));
    }
}
