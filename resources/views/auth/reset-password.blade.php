<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Buat password baru · KUK</title>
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
        <div class="header-actions">
            <a class="btn btn-secondary" href="{{ route('portal.login') }}">Masuk</a>
        </div>
    </div>
</header>

<main class="auth-main">
    <div class="auth-card">
        <ol class="auth-steps" aria-label="Langkah atur ulang password">
            <li data-state="done">1. Email akun</li>
            <li data-state="done">2. Cek email</li>
            <li data-state="current" aria-current="step">3. Password baru</li>
        </ol>

        <div class="auth-header">
            <div class="auth-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v2"/></svg>
            </div>
            <h1>Buat password baru</h1>
            <p>Gunakan password yang kuat dan berbeda dari password sebelumnya. Setelah disimpan, Anda bisa langsung masuk.</p>
        </div>

        @if($errors->any())
            <div class="auth-error" role="alert">
                {{ $errors->first() }}
                @if($errors->has('email'))
                    <a href="{{ route('password.request') }}">Minta tautan baru</a>
                @endif
            </div>
        @endif

        <form method="post" action="{{ route('password.update') }}" class="auth-form" data-auth-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label class="field-label" for="email">Email</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
                    <input class="field-input" id="email" type="email" name="email" value="{{ old('email', $email) }}" placeholder="nama@instansi.go.id" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" @error('email') aria-invalid="true" @enderror @if(old('email', $email)) readonly @endif required>
                </div>
            </div>
            <x-auth.password-field id="password" name="password" label="Password baru" placeholder="Minimal 8 karakter" autocomplete="new-password" :strength="true" hint="Minimal 8 karakter. Kombinasikan huruf besar, angka, dan simbol agar lebih aman." />
            <x-auth.password-field id="password_confirmation" name="password_confirmation" label="Konfirmasi password baru" placeholder="Ulangi password baru" autocomplete="new-password" confirms="password" hint="Ketik ulang password yang sama." />
            <button type="submit" class="auth-submit" data-idle-label="Simpan password baru" data-busy-label="Menyimpan…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Simpan password baru</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <div class="auth-footer">Tautan kedaluwarsa? <a href="{{ route('password.request') }}">Minta tautan baru</a></div>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>
</body>
</html>
