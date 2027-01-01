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
                <p>Akun Anda ditemukan. Masukkan password untuk melanjutkan.</p>
            @else
                <h1>Masuk ke akun Anda</h1>
                <p>Masukkan email yang terdaftar di PPSDM LKPP.</p>
            @endif
        </div>

        @unless($isPasswordStep)
            <ul class="auth-tips" style="margin-top:0" aria-label="Perhatian">
                <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Sudah terdaftar di jadwal ujian? Akun Anda sudah dibuatkan, tidak perlu mendaftar lagi.</li>
            </ul>
        @endunless

        @if($canUseTemporaryPassword)
            <div class="auth-first-login">
                <strong>Belum pernah membuat password?</strong>
                <p>Masuk dengan NIK, NIP, NRP, atau nomor ujian Anda sebagai password sementara. Password PPSDM tidak berlaku di sini.</p>
            </div>
        @elseif($isFirstLogin)
            <div class="auth-first-login">
                <strong>Baru pertama kali masuk?</strong>
                <p>Akun Anda berasal dari PPSDM LKPP, tetapi password PPSDM tidak berlaku di sini. Buat password baru lewat email.</p>
                <a href="{{ route('password.request') }}">Buat password <span aria-hidden="true">→</span></a>
            </div>
        @endif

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
            <button type="submit" class="auth-submit" data-idle-label="{{ $isPasswordStep ? 'Masuk' : 'Lanjutkan' }}" data-busy-label="Memproses…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>{{ $isPasswordStep ? 'Masuk' : 'Lanjutkan' }}</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        @if($canUseGoogle)
            <div class="auth-divider">atau</div>
            <x-auth.google-button label="Masuk dengan Google" />
        @endif

        @if($isPasswordStep)
            <x-auth.admin-code-link>Lupa password dan email tidak masuk?</x-auth.admin-code-link>
            <div class="auth-footer">Bukan email Anda? <a href="{{ route('portal.login', ['ganti' => 1]) }}">Ganti email</a></div>
        @endif
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

</body>
</html>
