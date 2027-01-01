<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Security\LoginCodeRequestStatus;
use App\Enums\Security\LoginCodeStatus;
use App\Enums\Security\RoleName;
use App\Models\LoginCode;
use App\Models\LoginCodeRequest;
use App\Models\User;
use App\Support\LoginCodePulse;
use DomainException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Jalur cadangan saat email tidak bisa dikirim: admin membuat kode, lalu menyampaikannya sendiri
 * kepada pemilik akun setelah mencocokkan identitasnya.
 */
class LoginCodeService
{
    public const int VALID_MINUTES = 5;

    public const int MAX_ATTEMPTS = 3;

    /** Membatasi total tebakan per email, karena tiap kode baru memberi tiga percobaan lagi. */
    private const int MAX_CODES_PER_HOUR = 5;

    /**
     * @return string kode asli
     *
     * @throws DomainException bila kode tidak boleh dibuat
     */
    public function issue(string $email, User $admin): string
    {
        $email = Str::lower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($reason = $this->denialReason($user, $admin)) {
            throw new DomainException($reason);
        }

        if (LoginCode::query()->where('email', $email)->where('created_at', '>', now()->subHour())->count() >= self::MAX_CODES_PER_HOUR) {
            throw new DomainException('Sudah '.self::MAX_CODES_PER_HOUR.' kode dibuat untuk email ini dalam satu jam. Coba lagi nanti.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($email, $user, $admin, $code): void {
            LoginCode::query()->open()->where('email', $email)->update(['replaced_at' => now()]);
            LoginCode::query()->create([
                'email' => $email,
                'user_id' => $user?->getKey(),
                'code_hash' => Hash::make($code),
                'code_encrypted' => Crypt::encryptString($code),
                'created_by' => $admin->getKey(),
                'expires_at' => now()->addMinutes(self::VALID_MINUTES),
            ]);
            $this->closeRequests($email, LoginCodeRequestStatus::Fulfilled, $admin);
        });
        LoginCodePulse::touch();

        return $code;
    }

    /**
     * @return string|null pesan kegagalan, atau null bila kode benar
     */
    public function verify(string $email, string $code, ?string $ipAddress): ?string
    {
        // Baris dikunci agar beberapa request bersamaan tidak mendapat lebih dari tiga percobaan.
        $error = DB::transaction(function () use ($email, $code, $ipAddress): ?string {
            $loginCode = LoginCode::query()->where('email', $email)->latest('id')->lockForUpdate()->first();

            if ($loginCode?->locked_at !== null) {
                return 'Kode sudah hangus karena salah '.self::MAX_ATTEMPTS.' kali. Minta kode baru kepada admin.';
            }

            $isUsable = $loginCode !== null
                && $loginCode->used_at === null
                && $loginCode->expires_at->isFuture()
                // Kode untuk pendaftaran tidak boleh membuka akun yang dibuat sesudahnya, begitu juga sebaliknya.
                && $loginCode->user_id === User::query()->where('email', $email)->value('id');

            if (! $isUsable) {
                return 'Belum ada kode yang berlaku untuk email ini. Minta kode baru kepada admin.';
            }

            if (Hash::check($code, $loginCode->code_hash)) {
                $loginCode->update(['used_at' => now(), 'last_ip' => $ipAddress]);

                return null;
            }

            $failedAttempts = $loginCode->failed_attempts + 1;
            $isLocked = $failedAttempts >= self::MAX_ATTEMPTS;
            $loginCode->update([
                'failed_attempts' => $failedAttempts,
                'locked_at' => $isLocked ? now() : null,
                'last_ip' => $ipAddress,
            ]);

            return $isLocked
                ? 'Kode salah '.self::MAX_ATTEMPTS.' kali dan sudah hangus. Minta kode baru kepada admin.'
                : 'Kode belum sesuai. Sisa percobaan: '.(self::MAX_ATTEMPTS - $failedAttempts).'.';
        });
        LoginCodePulse::touch();

        return $error;
    }

    /**
     * Mencatat permintaan dari halaman masuk. Satu email hanya punya satu permintaan yang menunggu.
     */
    public function request(string $email, ?string $ipAddress): void
    {
        if (in_array($this->requestState($email), ['ready', 'pending'], true)) {
            return;
        }

        LoginCodeRequest::query()->create([
            'email' => $email,
            'user_id' => User::query()->where('email', $email)->value('id'),
            'ip_address' => $ipAddress,
        ]);
        LoginCodePulse::touch();
    }

    public function reject(LoginCodeRequest $request, User $admin): void
    {
        $this->closeRequests($request->email, LoginCodeRequestStatus::Rejected, $admin);
        LoginCodePulse::touch();
    }

    /**
     * @return 'ready'|'pending'|'rejected'|'none'
     */
    public function requestState(string $email): string
    {
        $latestCode = LoginCode::query()->where('email', $email)->latest('id')->first();

        if ($latestCode?->status() === LoginCodeStatus::Active) {
            return 'ready';
        }

        return match (LoginCodeRequest::query()->recent()->where('email', $email)->latest('id')->first()?->status) {
            LoginCodeRequestStatus::Pending => 'pending',
            LoginCodeRequestStatus::Rejected => 'rejected',
            default => 'none',
        };
    }

    /**
     * Terlihat oleh pembuatnya dan admin yang memang boleh membuat kode untuk akun itu. Admin lain tidak,
     * karena kodenya bisa dipakai masuk ke akun yang aksesnya lebih tinggi.
     */
    public function visibleCode(LoginCode $loginCode, User $viewer): ?string
    {
        $isVisible = $loginCode->created_by === $viewer->getKey() || $this->denialReason($loginCode->user, $viewer) === null;

        if (! $isVisible || $loginCode->code_encrypted === null) {
            return null;
        }

        try {
            return Crypt::decryptString($loginCode->code_encrypted);
        } catch (DecryptException) {
            return null;
        }
    }

    private function closeRequests(string $email, LoginCodeRequestStatus $status, User $admin): void
    {
        LoginCodeRequest::query()->where('email', $email)->where('status', LoginCodeRequestStatus::Pending)
            ->update(['status' => $status, 'handled_by' => $admin->getKey(), 'handled_at' => now()]);
    }

    /**
     * Kode setara dengan password, jadi tidak boleh menjadi jalan untuk mengambil alih akun yang aksesnya lebih tinggi.
     */
    public function denialReason(?User $user, User $admin): ?string
    {
        return match (true) {
            $user === null => null,
            $user->is($admin) => 'Anda tidak bisa membuat kode untuk akun sendiri.',
            $user->hasAdminRole() && ! $admin->hasRole(RoleName::SuperAdmin->value) => 'Kode untuk akun pengelola hanya bisa dibuat super admin.',
            $user->account_status !== 'approved' => 'Akun ini belum aktif. Ubah status akunnya menjadi Disetujui lebih dulu.',
            default => null,
        };
    }
}
