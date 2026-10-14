<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('portal.login'));
        }

        abort_unless($user->hasAdminPanelAccess(), 403, 'Anda tidak memiliki akses ke panel admin.');

        return $next($request);
    }
}
