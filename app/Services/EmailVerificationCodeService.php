<?php

declare(strict_types=1);

namespace App\Services;

use App\Notifications\EmailVerificationCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Membuktikan kepemilikan email sebelum akun dibuat. Kode hanya disimpan sebagai hash
 * di sesi peminta, sehingga kode tidak berlaku di browser lain.
 */
class EmailVerificationCodeService
{
    public const VALID_MINUTES = 10;

    public const RESEND_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    private const MAX_SENDS_PER_HOUR = 5;

    /** Kode tetap untuk pengembangan lokal, lihat isMailOnlyLogged(). */
    private const LOCAL_CODE = '123456';

    private const PENDING_SESSION_KEY = 'auth_email_code';

    private const STARTED_SESSION_KEY = 'auth_email_verification_started';

    private const VERIFIED_SESSION_KEY = 'auth_email_verified';

    private const VERIFIED_BY_ADMIN_SESSION_KEY = 'auth_email_verified_by_admin';

    /**
     * @return string|null pesan kegagalan, atau null bila kode terkirim
     */
    public function send(string $email): ?string
    {
        session()->put(self::STARTED_SESSION_KEY, $email);
        $cooldownKey = 'email-code-cooldown:'.sha1($email);
        $hourlyKey = 'email-code-hourly:'.sha1($email);

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            return 'Kode baru saja dikirim. Tunggu '.RateLimiter::availableIn($cooldownKey).' detik sebelum meminta lagi.';
        }

        if (RateLimiter::tooManyAttempts($hourlyKey, self::MAX_SENDS_PER_HOUR)) {
            return 'Terlalu banyak permintaan kode untuk email ini. Coba lagi dalam '.max(1, (int) ceil(RateLimiter::availableIn($hourlyKey) / 60)).' menit.';
        }

        RateLimiter::hit($cooldownKey, self::RESEND_SECONDS);
        RateLimiter::hit($hourlyKey, 3600);

        $code = self::isMailOnlyLogged()
            ? self::LOCAL_CODE
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Notification::route('mail', $email)->notifyNow(new EmailVerificationCode($code, self::VALID_MINUTES));
        } catch (Throwable $exception) {
            report($exception);
            RateLimiter::clear($cooldownKey);

            return 'Email sedang tidak dapat dikirim. Coba lagi nanti, atau minta kode kepada admin.';
        }

        session()->put(self::PENDING_SESSION_KEY, [
            'id' => Str::random(20),
            'email' => $email,
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::VALID_MINUTES)->getTimestamp(),
        ]);

        return null;
    }

    /**
     * @return string|null pesan kegagalan, atau null bila kode benar
     */
    public function verify(string $email, string $code): ?string
    {
        if (! $this->hasPendingCode($email)) {
            return 'Kode sudah tidak berlaku. Minta kode baru.';
        }

        $pending = session(self::PENDING_SESSION_KEY);

        // Percobaan dihitung sebelum kode dibandingkan agar request paralel tidak melewati batas.
        if (RateLimiter::hit('email-code-attempts:'.$pending['id'], self::VALID_MINUTES * 60) > self::MAX_ATTEMPTS) {
            session()->forget(self::PENDING_SESSION_KEY);

            return 'Terlalu banyak percobaan. Minta kode baru.';
        }

        if (! Hash::check($code, $pending['hash'])) {
            return 'Kode belum sesuai. Periksa kembali email Anda.';
        }

        session()->forget(self::PENDING_SESSION_KEY);
        session()->put(self::VERIFIED_SESSION_KEY, $email);
        session()->forget(self::VERIFIED_BY_ADMIN_SESSION_KEY);

        return null;
    }

    /**
     * Sudah mencoba verifikasi lewat email, walaupun emailnya gagal dikirim.
     */
    public function hasStarted(string $email): bool
    {
        return $email !== '' && session(self::STARTED_SESSION_KEY) === $email;
    }

    public function hasPendingCode(string $email): bool
    {
        $pending = session(self::PENDING_SESSION_KEY);

        return is_array($pending)
            && $pending['email'] === $email
            && $pending['expires_at'] > now()->getTimestamp();
    }

    /**
     * Kode untuk ditampilkan di halaman saat pengembangan lokal, karena emailnya tidak benar-benar dikirim.
     */
    public function localCode(string $email): ?string
    {
        return self::isMailOnlyLogged() && $this->hasPendingCode($email)
            ? self::LOCAL_CODE
            : null;
    }

    /**
     * Kedua syarat wajib terpenuhi agar kode tetap tidak pernah berlaku di server.
     */
    private static function isMailOnlyLogged(): bool
    {
        return app()->isLocal() && config('mail.default') === 'log';
    }

    public function isVerified(string $email): bool
    {
        return $email !== '' && session(self::VERIFIED_SESSION_KEY) === $email;
    }

    /**
     * Membuka pendaftaran dengan kode dari admin saat email tidak bisa dikirim.
     */
    public function markVerifiedByAdmin(string $email): void
    {
        session()->forget(self::PENDING_SESSION_KEY);
        session()->put([self::VERIFIED_SESSION_KEY => $email, self::VERIFIED_BY_ADMIN_SESSION_KEY => $email]);
    }

    public function isVerifiedByAdmin(string $email): bool
    {
        return $email !== '' && session(self::VERIFIED_BY_ADMIN_SESSION_KEY) === $email;
    }

    public function secondsUntilResend(string $email): int
    {
        $cooldownKey = 'email-code-cooldown:'.sha1($email);

        return RateLimiter::tooManyAttempts($cooldownKey, 1) ? RateLimiter::availableIn($cooldownKey) : 0;
    }

    public function forget(): void
    {
        session()->forget([self::STARTED_SESSION_KEY, self::PENDING_SESSION_KEY, self::VERIFIED_SESSION_KEY, self::VERIFIED_BY_ADMIN_SESSION_KEY]);
    }
}
