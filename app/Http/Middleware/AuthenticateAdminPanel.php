<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Akun portal (responden) yang sudah login lalu membuka URL panel admin diarahkan
 * kembali ke portal kuesioner, bukan dihentikan dengan halaman 403.
 */
class AuthenticateAdminPanel extends Authenticate
{
    /**
     * @param  array<string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            abort_if($request->expectsJson(), 403);

            throw new HttpResponseException(redirect()->to($user->homeUrl()));
        }

        parent::authenticate($request, $guards);
    }
}
