<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Akun tidak ditemukan · KUK</title>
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
        <a class="auth-back" href="{{ route('portal.login', ['ganti' => 1]) }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Ganti email</a>

        <div class="auth-header">
            <div class="auth-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M3 20.5a7 7 0 0 1 11-5.7"/><path d="m16.5 16.5 4 4m0-4-4 4"/></svg>
            </div>
            <h1>Akun tidak ditemukan</h1>
            <p style="overflow-wrap:anywhere">Belum ada akun dengan email <strong>{{ $email }}</strong>. Periksa ejaannya, atau daftar dengan email yang Anda pakai di PPSDM. Kuesioner tetap bisa diisi walau data ujian Anda belum masuk.</p>
        </div>

        @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('portal.register.start') }}" class="auth-form" data-auth-form>
            @csrf
            <button type="submit" class="auth-submit" data-idle-label="Daftar dengan email ini" data-busy-label="Mengirim kode…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Daftar dengan email ini</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <div class="auth-divider">atau</div>
        <x-auth.google-button label="Daftar dengan Google" />

        <ul class="auth-tips" style="margin-bottom:0">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Sudah punya akun PPSDM LKPP? Coba email yang Anda pakai di sana lewat Ganti email.</li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16v12H4zM4 7l8 6 8-6"/></svg>Bila mendaftar dengan email, kami mengirim kode 6 digit ke alamat tersebut.</li>
        </ul>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

</body>
</html>
