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

        return redirect()->intended('/');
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
            return redirect()->route('portal.login')->with('status', 'Pendaftaran berhasil. Akun Pelaksana/Pengawas akan dapat digunakan setelah diverifikasi admin.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('portal.login');
    }
}
