<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailVerificationCodeService;
use App\Services\LoginCodeService;
use App\Services\PortalSignInService;
use App\Support\LoginCodePulse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Masuk atau mendaftar dengan kode dari admin, untuk saat email tidak bisa dikirim.
 */
class LoginCodeController extends Controller
{
    public function __construct(
        private readonly LoginCodeService $loginCodes,
        private readonly EmailVerificationCodeService $verificationCodes,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($redirect = $this->redirectUnlessAllowed($email)) {
            return $redirect;
        }

        return view('auth.login-code', [
            'email' => $email,
            'requestState' => $this->loginCodes->requestState($email),
            'pulseUrl' => LoginCodePulse::url(),
            'pulseVersion' => LoginCodePulse::version(),
            'backUrl' => $this->isRegistered($email) ? route('portal.login') : route('portal.email.verify'),
        ]);
    }

    public function requestCode(Request $request): RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($redirect = $this->redirectUnlessAllowed($email)) {
            return $redirect;
        }

        $this->loginCodes->request($email, $request->ip());

        return redirect()->route('portal.login-code');
    }

    public function pulse(): JsonResponse
    {
        return response()->json(['version' => LoginCodePulse::version()])->header('Cache-Control', 'no-store');
    }

    public function status(Request $request): JsonResponse
    {
        $email = $this->checkedEmail($request);

        return response()->json(['state' => $email === '' ? 'none' : $this->loginCodes->requestState($email)]);
    }

    public function store(Request $request, PortalSignInService $signIn): RedirectResponse
    {
        $email = $this->checkedEmail($request);

        if ($redirect = $this->redirectUnlessAllowed($email)) {
            return $redirect;
        }

        $data = $request->validate(
            ['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']],
            ['code.*' => 'Masukkan 6 angka dari admin.'],
        );

        if ($error = $this->loginCodes->verify($email, $data['code'], $request->ip())) {
            return redirect()->route('portal.login-code')->withErrors(['code' => $error]);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->verificationCodes->markVerifiedByAdmin($email);

            return redirect()->route('portal.register');
        }

        if ($user->account_status !== 'approved') {
            return redirect()->route('portal.login')->withErrors(['email' => 'Akun Anda sedang tidak aktif. Silakan hubungi tim Kuesioner.']);
        }

        $destination = $signIn->signIn($request, $user);
        $request->session()->put('url.intended', $destination);
        PasswordSetupController::allowWithoutCurrentPassword($request);

        return redirect()->route('portal.password.setup');
    }

    /**
     * Email yang belum punya akun harus mencoba verifikasi lewat email dulu.
     */
    private function redirectUnlessAllowed(string $email): ?RedirectResponse
    {
        return match (true) {
            $email === '' => redirect()->route('portal.login')->with('status', 'Masukkan email Anda dulu, lalu pilih "Pakai kode dari admin".'),
            ! $this->isRegistered($email) && ! $this->verificationCodes->hasStarted($email) => redirect()->route('portal.account-missing'),
            default => null,
        };
    }

    private function isRegistered(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }

    private function checkedEmail(Request $request): string
    {
        return (string) $request->session()->get(PortalAuthController::AUTH_EMAIL_SESSION_KEY, '');
    }
}
