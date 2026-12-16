<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengarahkan akun portal yang belum menyetujui Syarat & Ketentuan ke halaman persetujuan,
 * lalu mengembalikannya ke halaman tujuan semula setelah setuju.
 */
class EnsureTermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->needsToAcceptTerms()) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Setujui Syarat & Ketentuan terlebih dahulu.');

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('portal.consent');
    }
}
