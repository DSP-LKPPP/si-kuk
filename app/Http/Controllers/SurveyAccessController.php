<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SurveyAccessLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SurveyAccessController extends Controller
{
    public function __invoke(Request $request, string $token)
    {
        $link = SurveyAccessLink::query()
            ->with(['assessmentSession.questionnaireType', 'assessmentSession.questionnaireLevel', 'formVersion.form'])
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->firstOrFail();

        abort_if($link->expires_at && now()->greaterThan($link->expires_at), 410, 'Link sudah kedaluwarsa.');

        $program = $link->assessmentSession;
        abort_if(! $program, 404, 'Program tidak ditemukan.');
        abort_if($program->status !== 'open', 403, 'Program belum dibuka atau sudah ditutup.');
        abort_if($program->starts_at && now()->lt($program->starts_at), 403, 'Program belum dimulai.');
        abort_if($program->ends_at && now()->gt($program->ends_at), 403, 'Waktu pengisian sudah berakhir.');

        // Seluruh pengisian KUK harus memakai akun, termasuk tautan QR.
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

        $respondentType = $link->respondent_type;
        abort_unless(
            in_array($respondentType, ['peserta', 'pengawas', 'pelaksana'], true)
                && $user->hasRole($respondentType),
            403,
            'Tautan ini tidak ditujukan untuk peran akun Anda.',
        );

        // Pengawas/Penyelenggara hanya dapat membuka form program yang ditugaskan kepadanya.
        if (in_array($respondentType, ['pengawas', 'pelaksana'], true)) {
            abort_unless(
                $user->assessmentPrograms()
                    ->where('assessment_sessions.id', $program->id)
                    ->wherePivot('role', $respondentType)
                    ->exists(),
                403,
                'Anda tidak ditugaskan pada program ini.',
            );
        }

        return view('survey.access', [
            'link' => $link,
            'program' => $program,
            'form' => $link->formVersion?->form,
        ]);
    }
}
