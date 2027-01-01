<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Anjuran membuat password sendiri setelah masuk dengan password sementara atau kode dari admin. Boleh dilewati.
 */
class PasswordSetupController extends Controller
{
    private const string ALLOWED_UNTIL_SESSION_KEY = 'password_setup_allowed_until';

    private const int ALLOWED_MINUTES = 15;

    /**
     * Orang yang masuk dengan kode admin tidak tahu password lamanya. Izinnya singkat agar sesi yang
     * ditinggal terbuka tidak bisa dipakai orang lain untuk mengganti password.
     */
    public static function allowWithoutCurrentPassword(Request $request): void
    {
        $request->session()->put(self::ALLOWED_UNTIL_SESSION_KEY, now()->addMinutes(self::ALLOWED_MINUTES)->getTimestamp());
    }

    private static function hasLoginCodeAccess(Request $request): bool
    {
        return (int) $request->session()->get(self::ALLOWED_UNTIL_SESSION_KEY, 0) > now()->getTimestamp();
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return $user->uses_temporary_password || self::hasLoginCodeAccess($request)
            ? view('auth.setup-password', [
                'continueUrl' => $request->session()->get('url.intended', $user->homeUrl()),
                'usedLoginCode' => self::hasLoginCodeAccess($request),
            ])
            : redirect()->intended($user->homeUrl());
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Akun yang sudah punya password sendiri harus lewat Ganti password, yang meminta password lama.
        abort_unless($user->uses_temporary_password || self::hasLoginCodeAccess($request), 403);

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                if ($user->isTemporaryPassword((string) $value)) {
                    $fail('Jangan memakai NIK, NIP, NRP, atau nomor ujian sebagai password.');
                }
            }],
        ], [
            'password.required' => 'Masukkan password baru.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'password.min' => 'Password baru minimal :min karakter.',
        ]);

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->forget(self::ALLOWED_UNTIL_SESSION_KEY);
        $request->session()->regenerate();

        return redirect()->intended($user->homeUrl())->with('status', 'Password berhasil dibuat. Pakai password ini saat masuk berikutnya.');
    }
}
