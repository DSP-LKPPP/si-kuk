<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

/**
 * Lupa password: meminta tautan reset lewat email, lalu membuat password baru.
 */
class PasswordResetController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.forgot-password', [
            'email' => (string) $request->session()->get(PortalAuthController::AUTH_EMAIL_SESSION_KEY, ''),
        ]);
    }

    /**
     * Mengirim tautan reset. Pesan yang ditampilkan selalu sama, baik email terdaftar
     * maupun tidak, agar halaman ini tidak bisa dipakai untuk menebak email pengguna.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['email' => ['required', 'email']],
            [
                'email.required' => 'Masukkan email akun Anda.',
                'email.email' => 'Format email belum benar.',
            ],
        );

        try {
            $status = Password::sendResetLink(['email' => $validated['email']]);
        } catch (Throwable $exception) {
            report($exception);

            // Tautannya tidak pernah sampai, jadi jangan membuat pengguna menunggu sebelum mencoba lagi.
            if ($user = Password::getUser(['email' => $validated['email']])) {
                Password::deleteToken($user);
            }

            $request->session()->put(PortalAuthController::AUTH_EMAIL_SESSION_KEY, Str::lower(trim($validated['email'])));

            return back()
                ->withErrors(['email' => 'Email sedang tidak dapat dikirim. Coba lagi nanti, atau minta kode masuk kepada admin.'])
                ->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withErrors(['email' => 'Tautan baru saja dikirim. Tunggu sebentar sebelum meminta lagi.'])
                ->onlyInput('email');
        }

        return back()
            ->with('reset_link_sent', true)
            ->with('reset_email', $validated['email']);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'token' => ['required', 'string'],
                'email' => ['required', 'email'],
                'password' => ['required', 'confirmed', PasswordRule::defaults()],
            ],
            [
                'email.required' => 'Masukkan email akun Anda.',
                'email.email' => 'Format email belum benar.',
                'password.required' => 'Masukkan password baru.',
                'password.confirmed' => 'Konfirmasi password belum sama.',
            ],
        );

        $status = Password::reset($validated, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withErrors(['email' => match ($status) {
                    Password::INVALID_TOKEN => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
                    Password::INVALID_USER => 'Email tidak cocok dengan tautan reset ini.',
                    default => 'Password belum dapat diperbarui. Coba lagi.',
                }])
                ->onlyInput('email');
        }

        return redirect()
            ->route('portal.login')
            ->with('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
    }
}
