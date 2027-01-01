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
    </div>
</header>

<main class="auth-main">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v2"/></svg>
            </div>
            <h1>Buat password baru</h1>
            <p>{{ $usedLoginCode
                ? 'Anda masuk dengan kode dari admin yang hanya berlaku sekali. Buat password supaya berikutnya bisa masuk sendiri.'
                : 'Anda masuk dengan password sementara. Sebaiknya buat password sendiri, karena NIK dan nomor ujian bisa diketahui orang lain.' }}</p>
        </div>

        @if($errors->any())
            <div class="auth-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="post" action="{{ route('portal.password.setup.store') }}" class="auth-form" data-auth-form>
            @csrf
            <input type="hidden" name="email" value="{{ auth()->user()->email }}" autocomplete="username">
            <x-auth.password-field id="password" name="password" label="Password baru" placeholder="Minimal 8 karakter" autocomplete="new-password" :strength="true" hint="Minimal 8 karakter. Kombinasikan huruf besar, angka, dan simbol agar lebih aman." />
            <x-auth.password-field id="password_confirmation" name="password_confirmation" label="Konfirmasi password baru" placeholder="Ulangi password baru" autocomplete="new-password" confirms="password" hint="Ketik ulang password yang sama." />
            <button type="submit" class="auth-submit" data-idle-label="Simpan password baru" data-busy-label="Menyimpan…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Simpan password baru</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <div class="auth-footer"><a href="{{ $continueUrl }}">Lewati untuk sekarang</a></div>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>
</body>
</html>
