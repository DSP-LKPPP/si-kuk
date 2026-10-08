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

        if ($link->requires_login && ! Auth::check()) {
            session()->put('url.intended', url()->current());
            return redirect()->route('portal.login');
        }

        if (Auth::check() && Auth::user()->account_status !== 'approved') {
            Auth::logout();
            return redirect()->route('portal.login')->withErrors(['email' => 'Akun Anda belum disetujui untuk mengisi kuesioner.']);
        }

        return view('survey.access', [
            'link' => $link,
            'program' => $program,
            'form' => $link->formVersion?->form,
        ]);
    }
}
