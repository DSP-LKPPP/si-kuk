<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Security\RoleName;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AccountLinkingService;
use App\Services\EmailVerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PortalAuthController extends Controller
{
    public function __construct(private readonly EmailVerificationCodeService $verificationCodes) {}

    /** Email yang sudah melewati langkah pertama (cek email) pada sesi ini. */
    public const AUTH_EMAIL_SESSION_KEY = 'auth_email';

    /** Dihitung per email, bukan per alamat IP, karena satu ruang ujian memakai jaringan yang sama. */
    private const int MAX_LOGIN_ATTEMPTS = 5;

    private const int LOGIN_LOCK_SECONDS = 300;

    /** Nomor ujian berurutan sehingga bisa ditebak; setelah sebanyak ini dalam sehari hanya password asli yang diterima. */
    private const int MAX_TEMPORARY_PASSWORD_ATTEMPTS = 20;

    /**
     * Langkah email, atau langkah password bila email pada sesi sudah terdaftar.
     */
    public function showLogin(Request $request): View
    {
        if ($request->boolean('ganti')) {
            $this->forgetCheckedEmail($request);
        }

        $email = $this->checkedEmail($request);
        $user = $email !== '' ? User::query()->where('email', $email)->first() : null;
        $isFirstLogin = $user !== null && $user->last_login_at === null && $user->isManagedByMetabase();

        return view('auth.login', [
            'email' => $email,
            'isPasswordStep' => $user !== null,
            'canUseTemporaryPassword' => $user !== null && $user->temporaryPasswords() !== [],
            'isFirstLogin' => $isFirstLogin,
            // Akun yang dibuat lewat Google atau Metabase belum punya password yang diketahui pemiliknya.
            'canUseGoogle' => $isFirstLogin || ($user?->socialAccounts()->where('provider', 'google')->exists() ?? false),
        ]);
    }

    /**
     * Pengecekan hanya ke database lokal; Metabase tidak dihubungi di sini.
     */
    public function checkEmail(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'email', 'max:255']],
            [
                'email.required' => 'Masukkan email Anda.',
                'email.email' => 'Format email belum benar.',
            ],
        );

        $email = Str::lower(trim($data['email']));
        $request->session()->put(self::AUTH_EMAIL_SESSION_KEY, $email);

        if ($this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        if ($this->verificationCodes->isVerified($email)) {
            return redirect()->route('portal.register');
        }

        return redirect()->route('portal.account-missing');
    }

    /**
     * Pilihan pendaftaran, hanya untuk email yang sudah dicek dan memang belum punya akun.
     */
    public function showAccountMissing(Request $request): View|RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '' || $this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        return view('auth.account-missing', ['email' => $email]);
    }

    public function startRegistration(Request $request): RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '' || $this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        if ($this->verificationCodes->isVerified($email)) {
            return redirect()->route('portal.register');
        }

        if (! $this->verificationCodes->hasPendingCode($email) && $error = $this->verificationCodes->send($email)) {
            return redirect()->route('portal.account-missing')->withErrors(['email' => $error]);
        }

        return redirect()->route('portal.email.verify');
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '' || $this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        if ($this->verificationCodes->isVerified($email)) {
            return redirect()->route('portal.register');
        }

        return view('auth.verify-code', [
            'email' => $email,
            'validMinutes' => EmailVerificationCodeService::VALID_MINUTES,
            'secondsUntilResend' => $this->verificationCodes->secondsUntilResend($email),
            'localCode' => $this->verificationCodes->localCode($email),
        ]);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '') {
            return redirect()->route('portal.login');
        }

        $data = $request->validate(
            ['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']],
            ['code.*' => 'Masukkan 6 angka dari email Anda.'],
        );

        if ($error = $this->verificationCodes->verify($email, $data['code'])) {
            return redirect()->route('portal.email.verify')->withErrors(['code' => $error]);
        }

        return redirect()->route('portal.register');
    }

    public function resendCode(Request $request): RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '' || $this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        if ($error = $this->verificationCodes->send($email)) {
            return redirect()->route('portal.email.verify')->withErrors(['code' => $error]);
        }

        return redirect()->route('portal.email.verify')->with('status', 'Kode baru sudah dikirim.');
    }

    private function forgetCheckedEmail(Request $request): void
    {
        $request->session()->forget(self::AUTH_EMAIL_SESSION_KEY);
        $this->verificationCodes->forget();
    }

    private function checkedEmail(Request $request): string
    {
        return (string) $request->session()->get(self::AUTH_EMAIL_SESSION_KEY, '');
    }

    private function isRegistered(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();
        $attemptKey = 'portal-login:'.sha1(Str::lower(trim($credentials['email'])));
        $dailyKey = $attemptKey.':daily';

        if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_LOGIN_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($attemptKey) / 60);

            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit."])->onlyInput('email');
        }

        $hasPassword = $user !== null && Hash::check($credentials['password'], $user->password);
        $hasTemporaryPassword = ! $hasPassword && $user !== null
            && ! RateLimiter::tooManyAttempts($dailyKey, self::MAX_TEMPORARY_PASSWORD_ATTEMPTS)
            && $user->isTemporaryPassword($credentials['password']);

        if (! $hasPassword && ! $hasTemporaryPassword) {
            RateLimiter::hit($attemptKey, self::LOGIN_LOCK_SECONDS);
            RateLimiter::hit($dailyKey, 86400);

            return back()->withErrors(['email' => 'Email atau password tidak sesuai.'])->onlyInput('email');
        }

        if ($user->account_status !== 'approved') {
            return back()->withErrors(['email' => match ($user->account_status) {
                'pending' => 'Akun Anda masih menunggu verifikasi admin.',
                'rejected' => 'Akun Anda ditolak. Silakan hubungi tim Kuesioner.',
                'suspended' => 'Akun Anda sedang ditangguhkan. Silakan hubungi tim Kuesioner.',
                default => 'Akun belum dapat digunakan.',
            }])->onlyInput('email');
        }

        RateLimiter::clear($attemptKey);
        RateLimiter::clear($dailyKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->forgetCheckedEmail($request);
        $user->forceFill(['last_login_at' => now()])->save();
        AccountLinkingService::linkUserToLegacyData($user);
        $destination = $this->redirectForUser($request, $user);

        if (! $hasTemporaryPassword) {
            return $destination;
        }

        $request->session()->put('url.intended', $destination->getTargetUrl());

        return redirect()->route('portal.password.setup');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($email === '' || $this->isRegistered($email)) {
            return redirect()->route('portal.login');
        }

        if (! $this->verificationCodes->isVerified($email)) {
            return redirect()->route('portal.email.verify');
        }

        return view('auth.register', ['email' => $email]);
    }

    public function register(Request $request)
    {
        $email = $this->checkedEmail($request);

        if ($email === '') {
            return redirect()->route('portal.login')->withErrors(['email' => 'Masukkan email Anda terlebih dahulu.']);
        }

        if (! $this->verificationCodes->isVerified($email)) {
            return redirect()->route('portal.email.verify')->withErrors(['code' => 'Verifikasi email Anda terlebih dahulu.']);
        }

        // Email dikunci ke hasil langkah pertama, bukan ke isian form.
        $request->merge(['email' => $email]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'identity_number' => ['nullable', 'string', 'max:60'],
            'institution' => ['nullable', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Anda perlu menyetujui Syarat & Ketentuan dan Kebijakan Privasi.',
        ]);

        $role = RoleName::Peserta->value;
        Role::findOrCreate($role, 'web');
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'identity_number' => $data['identity_number'] ?? null,
            'institution' => $data['institution'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'account_status' => 'approved',
            'approved_at' => now(),
        ]);
        $user->forceFill(['terms_accepted_at' => now(), 'email_verified_at' => now()])->save();
        $user->syncRoles([$role]);
        AccountLinkingService::linkUserToLegacyData($user);

        Auth::login($user);
        $request->session()->regenerate();
        $this->forgetCheckedEmail($request);

        return $this->redirectForUser($request, $user);
    }

    /** Arahkan berdasarkan akses, bukan hanya URL yang diminta sebelum login. */
    private function redirectForUser(Request $request, User $user)
    {
        $intended = $request->session()->pull('url.intended');
        $intendedPath = is_string($intended) ? (parse_url($intended, PHP_URL_PATH) ?: '') : '';

        if ($user->hasAdminPanelAccess()) {
            // Akun admin hanya dikembalikan ke URL intended bila URL itu berada di dalam panel admin.
            if ($intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/')) {
                return redirect()->to($intended);
            }

            return redirect()->to($user->homeUrl());
        }

        // Pertahankan deep-link kuesioner untuk pengguna portal, tetapi jangan pernah
        // mengarahkan akun portal ke panel admin berdasarkan URL intended lama.
        if (str_starts_with($intendedPath, '/k/') || str_starts_with($intendedPath, '/program/')) {
            return redirect()->to($intended);
        }

        return redirect()->to($user->homeUrl());
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isManagedByMetabase()) {
            return redirect()->route('home', ['tab' => 'profil'])
                ->with('status', 'Data profil Anda mengikuti database utama dan tidak dapat diubah di sini.');
        }

        $isEmailChanged = mb_strtolower(trim($request->string('email')->toString())) !== mb_strtolower($user->email);
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before:today'],
            'institution' => ['nullable', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\-\s]{8,}$/'],
            'current_password' => [Rule::excludeIf(! $isEmailChanged), 'required', 'current_password'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'identity_number.max' => 'NIK / NIP maksimal 50 karakter.',
            'birth_date.*' => 'Tanggal lahir belum benar.',
            'institution.max' => 'Nama instansi maksimal 191 karakter.',
            'phone.*' => 'Nomor telepon terdiri dari 8 sampai 30 angka.',
            'current_password.required' => 'Masukkan password saat ini untuk mengganti email.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        $user->fill(Arr::except($data, 'current_password'));

        if ($isEmailChanged) {
            $user->forceFill(['email_verified_at' => null]);
        }

        $user->save();
        $linkedStats = AccountLinkingService::linkUserToLegacyData($user);
        $linkedCount = (int) ($linkedStats['linked_submissions'] ?? 0);

        $message = $linkedCount > 0
            ? "Profil berhasil diperbarui dan {$linkedCount} riwayat kuesioner lama berhasil disinkronkan."
            : 'Profil berhasil diperbarui.';

        return redirect()->route('home', ['tab' => 'profil'])->with('status', $message);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.required' => 'Masukkan password saat ini.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Masukkan password baru.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
            'password.min' => 'Password baru minimal :min karakter.',
        ]);

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        // Sesi disimpan di database, jadi perangkat lain dikeluarkan dengan menghapus sesinya.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('home', ['tab' => 'profil'])->with('status', 'Password berhasil diganti.');
    }

    public function syncLegacyAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $linkedStats = AccountLinkingService::linkUserToLegacyData($user);
        $linkedCount = (int) ($linkedStats['linked_submissions'] ?? 0);

        $message = $linkedCount > 0
            ? "Berhasil mengaitkan {$linkedCount} data kuesioner lama ke akun Anda."
            : 'Tidak ditemukan data kuesioner lama tambahan yang belum terkait dengan akun Anda.';

        return redirect()->route('home', ['tab' => 'riwayat'])->with('status', $message);
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $redirectUri = trim((string) (config('services.google.redirect') ?: route('portal.auth.google.callback')));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()
                ->route('portal.login')
                ->withErrors([
                    'email' => 'Konfigurasi Google OAuth (GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET) belum diisi pada file .env.',
                ]);
        }

        $state = Str::random(40);
        $requestedRole = (string) $request->query('role', '');
        $request->session()->put('oauth_google_state', $state);
        if (in_array($requestedRole, ['peserta', 'pelaksana', 'pengawas'], true)) {
            $request->session()->put('oauth_google_role', $requestedRole);
        }

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('oauth_google_state', '');
        $requestedRole = (string) $request->session()->pull('oauth_google_role', '');

        if ($request->filled('error') || $expectedState === '' || ! hash_equals($expectedState, (string) $request->query('state', ''))) {
            return redirect()
                ->route('portal.login')
                ->withErrors(['email' => 'Autentikasi Google dibatalkan atau sesi tidak valid. Silakan coba lagi.']);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()
                ->route('portal.login')
                ->withErrors(['email' => 'Kode otorisasi Google tidak ditemukan.']);
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $redirectUri = trim((string) (config('services.google.redirect') ?: route('portal.auth.google.callback')));

        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        if (! $tokenResponse->successful() || blank($tokenResponse->json('access_token'))) {
            return redirect()
                ->route('portal.login')
                ->withErrors(['email' => 'Gagal menukar token akses Google OAuth. Pastikan GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI sudah sesuai.']);
        }

        $userResponse = Http::withToken((string) $tokenResponse->json('access_token'))
            ->timeout(15)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        $googleId = trim((string) $userResponse->json('sub', ''));
        $email = mb_strtolower(trim((string) $userResponse->json('email', '')));
        $name = trim((string) ($userResponse->json('name') ?: Str::before($email, '@')));
        $avatar = trim((string) $userResponse->json('picture', '')) ?: null;

        if (! $userResponse->successful() || $googleId === '' || $email === '') {
            return redirect()
                ->route('portal.login')
                ->withErrors(['email' => 'Gagal mengambil profil email dari akun Google Anda.']);
        }

        $socialAccount = SocialAccount::query()
            ->where('provider', 'google')
            ->where('provider_user_id', $googleId)
            ->first();

        $user = $socialAccount?->user
            ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            Role::findOrCreate(RoleName::Peserta->value, 'web');

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'account_status' => 'approved',
                'approved_at' => now(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([RoleName::Peserta->value]);
        } else {
            if (in_array($user->account_status, ['rejected', 'suspended'], true)) {
                return redirect()
                    ->route('portal.login')
                    ->withErrors(['email' => 'Akun Anda sedang ditolak atau ditangguhkan oleh administrator.']);
            }

            if ($user->account_status === 'pending') {
                $user->forceFill([
                    'account_status' => 'approved',
                    'approved_at' => now(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        }

        SocialAccount::updateOrCreate(
            [
                'provider' => 'google',
                'provider_user_id' => $googleId,
            ],
            [
                'user_id' => $user->id,
                'provider_email' => $email,
                'provider_name' => $name,
                'avatar_url' => $avatar,
            ],
        );

        $user->forceFill(['last_login_at' => now()])->save();
        $linkedStats = AccountLinkingService::linkUserToLegacyData($user);
        $linkedCount = (int) ($linkedStats['linked_submissions'] ?? 0);

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->forgetCheckedEmail($request);

        $statusMessage = $linkedCount > 0
            ? "Berhasil masuk dengan Google dan menyinkronkan {$linkedCount} riwayat pengisian kuesioner lama Anda."
            : 'Berhasil masuk menggunakan akun Google.';

        return $this->redirectForUser($request, $user)->with('status', $statusMessage);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
