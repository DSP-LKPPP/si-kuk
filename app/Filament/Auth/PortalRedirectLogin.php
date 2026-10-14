<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Satu pintu login untuk seluruh aplikasi. Login Filament diarahkan ke halaman
 * portal bersama; setelah autentikasi, PortalAuthController memilih tujuan akun.
 */
class PortalRedirectLogin extends BaseLogin
{
    public function mount(): void
    {
        if (auth()->guest()) {
            throw new HttpResponseException(redirect()->route('portal.login'));
        }

        parent::mount();
    }
}
