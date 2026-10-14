<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Security\RoleName;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PortalAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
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

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->redirectForUser($request, $user);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:peserta,pelaksana,pengawas'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $status = $data['role'] === RoleName::Peserta->value ? 'approved' : 'pending';
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'account_status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
        ]);
        $user->syncRoles([$data['role']]);

        if ($status === 'pending') {
            return redirect()->route('portal.login')->with('status', 'Pendaftaran berhasil. Akun Penyelenggara/Pengawas menunggu verifikasi admin sebelum fitur petugas dapat digunakan.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        return $this->redirectForUser($request, $user);
    }


    /** Arahkan berdasarkan akses, bukan hanya URL yang diminta sebelum login. */
    private function redirectForUser(Request $request, User $user)
    {
        if ($user->hasAdminPanelAccess()) {
            return redirect()->to('/admin');
        }

        // Pertahankan deep-link kuesioner untuk pengguna portal, tetapi jangan pernah
        // mengarahkan akun portal ke panel admin berdasarkan URL intended lama.
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended)) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '';
            if (str_starts_with($path, '/k/') || str_starts_with($path, '/program/')) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('home');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user->fill($data)->save();

        return redirect()->route('home')->with('status', 'Profil berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('portal.login');
    }
}
