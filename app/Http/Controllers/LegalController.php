<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    /** Tanggal pembaruan terakhir dokumen hukum, ditampilkan di kedua halaman. */
    public const LAST_UPDATED = '2026-12-16';

    public function terms(): View
    {
        return view('legal.terms', ['lastUpdated' => self::LAST_UPDATED]);
    }

    public function privacy(): View
    {
        return view('legal.privacy', ['lastUpdated' => self::LAST_UPDATED]);
    }

    public function showConsent(Request $request): View|RedirectResponse
    {
        if (! $request->user()->needsToAcceptTerms()) {
            return redirect()->intended($request->user()->homeUrl());
        }

        return view('legal.consent');
    }

    public function acceptConsent(Request $request): RedirectResponse
    {
        $request->validate(
            ['terms' => ['accepted']],
            ['terms.accepted' => 'Centang persetujuan untuk melanjutkan.'],
        );

        $user = $request->user();

        if ($user->needsToAcceptTerms()) {
            $user->forceFill(['terms_accepted_at' => now()])->save();
        }

        return redirect()->intended($user->homeUrl());
    }
}
