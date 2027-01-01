<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Controllers\PortalAuthController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Langkah yang sama untuk semua cara masuk setelah identitas pengguna terbukti.
 */
class PortalSignInService
{
    public function __construct(private readonly EmailVerificationCodeService $verificationCodes) {}

    /**
     * @return string alamat tujuan setelah masuk
     */
    public function signIn(Request $request, User $user, bool $remember = false): string
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(PortalAuthController::AUTH_EMAIL_SESSION_KEY);
        $this->verificationCodes->forget();
        $user->forceFill(['last_login_at' => now()])->save();
        AccountLinkingService::linkUserToLegacyData($user);

        return $this->destination($request, $user);
    }

    /** Arahkan berdasarkan akses, bukan hanya URL yang diminta sebelum login. */
    public function destination(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended');
        $intendedPath = is_string($intended) ? (parse_url($intended, PHP_URL_PATH) ?: '') : '';

        // Akun admin hanya dikembalikan ke URL di dalam panel admin. Pengguna portal hanya ke tautan
        // kuesioner, dan tidak pernah ke panel admin berdasarkan URL lama.
        $isAllowed = $user->hasAdminPanelAccess()
            ? $intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/')
            : str_starts_with($intendedPath, '/k/') || str_starts_with($intendedPath, '/program/');

        return $isAllowed ? $intended : $user->homeUrl();
    }
}
