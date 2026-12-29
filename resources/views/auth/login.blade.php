<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Masuk · KUK</title>
    <x-auth.card-styles />
    <x-auth.form-assets />
    <x-auth.recovery-assets />
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="Kuesioner LKPP">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
        </a>
    </div>
</header>

<main class="auth-main">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/></svg>
            </div>
            @if($isPasswordStep)
                <h1>Masukkan password</h1>
                <p>Email Anda sudah terdaftar. Masukkan password untuk melanjutkan.</p>
            @else
                <h1>Masuk atau daftar</h1>
                <p>Masukkan email Anda. Sistem akan memeriksa apakah email sudah terdaftar.</p>
            @endif
        </div>

        @unless($isPasswordStep)
            <ul class="auth-tips" style="margin-top:0" aria-label="Perhatian">
                <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Gunakan email milik sendiri, dan yang sama dengan akun PPSDM LKPP bila sudah punya.</li>
                <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16v12H4zM4 7l8 6 8-6"/></svg>Bila belum terdaftar, kami mengirim kode verifikasi ke email tersebut.</li>
            </ul>
        @endunless

        @if(session('status'))<div class="auth-status" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ $isPasswordStep ? route('portal.login.store') : route('portal.email.check') }}" class="auth-form" data-auth-form>
            @csrf
            <div class="field">
                <label class="field-label" for="email">Email</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
                    <input class="field-input" id="email" type="email" name="email" value="{{ $isPasswordStep ? $email : old('email', $email) }}" placeholder="nama@instansi.go.id" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" @error('email') aria-invalid="true" @enderror required @if($isPasswordStep) readonly @else autofocus @endif>
                </div>
            </div>
            @if($isPasswordStep)
            <x-auth.password-field id="password" name="password" label="Password" placeholder="Masukkan password Anda" autocomplete="current-password" />
            <div class="auth-row">
                <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya di perangkat ini</label>
                <a class="auth-forgot" href="{{ route('password.request') }}">Lupa password?</a>
            </div>
            @endif
            <button type="submit" class="auth-submit" data-idle-label="{{ $isPasswordStep ? 'Masuk' : 'Masuk atau Daftar' }}" data-busy-label="Memproses…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>{{ $isPasswordStep ? 'Masuk' : 'Masuk atau Daftar' }}</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <div class="auth-divider">atau</div>

        <a href="{{ route('portal.auth.google') }}" class="btn-google">
            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                <path fill="#FF3D00" d="m6.306 14.691 6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238A11.91 11.91 0 0 1 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            </svg>
            <span>Masuk dengan Google</span>
        </a>

        @if($isPasswordStep)
            <div class="auth-footer">Bukan email Anda? <a href="{{ route('portal.login', ['ganti' => 1]) }}">Ganti email</a></div>
        @endif
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

</body>
</html>
