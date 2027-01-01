<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Verifikasi email · KUK</title>
    <x-auth.card-styles />
    <x-auth.form-assets />
    <x-auth.recovery-assets />
    <style>
        .code-input{height:60px;padding:0 0 0 .4em;text-align:center;font-size:26px!important;font-weight:750;letter-spacing:.4em;font-variant-numeric:tabular-nums}
        .code-input::placeholder{font-size:26px!important;font-weight:500;opacity:.35}
        .auth-sent{margin-bottom:22px}
        .auth-sent > p strong{overflow-wrap:anywhere}
        .code-resend{margin-top:12px}
    </style>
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

        <x-auth.register-steps :current="2" />

        <div class="auth-sent">
            <span class="auth-sent-icon" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
            </span>
            <h1>Masukkan kode verifikasi</h1>
            @if($isCodeSent)
                <p>Kami mengirim kode 6 digit ke <strong>{{ $email }}</strong> untuk memulai pendaftaran.</p>
            @else
                <p>Belum ada kode yang berlaku untuk <strong>{{ $email }}</strong>. Kirim ulang, atau pakai kode dari admin.</p>
            @endif
        </div>

        @if(session('status'))<div class="auth-status" role="status">{{ session('status') }}</div>@endif
        @if($localCode)<div class="auth-status" role="status">Mode lokal, email tidak dikirim. Kode Anda: <strong>{{ $localCode }}</strong></div>@endif
        @if($errors->any())<div class="auth-error" id="code-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('portal.email.verify.store') }}" class="auth-form" data-auth-form>
            @csrf
            <div class="field">
                <label class="field-label" for="code">Kode 6 digit</label>
                <input class="field-input code-input" id="code" type="text" name="code" placeholder="000000" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="Masukkan 6 angka" @if($errors->any()) aria-invalid="true" aria-describedby="code-error" @endif required autofocus>
            </div>
            <button type="submit" class="auth-submit" data-idle-label="Verifikasi" data-busy-label="Memeriksa…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Verifikasi</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <form method="post" action="{{ route('portal.email.resend') }}" class="code-resend">
            @csrf
            @if($secondsUntilResend > 0)
                <button type="submit" class="auth-secondary" data-resend="{{ $secondsUntilResend }}">
                    <span data-resend-wait>Kirim ulang dalam <b data-resend-count>{{ $secondsUntilResend }}</b> detik</span>
                    <span data-resend-idle hidden>Kirim ulang kode</span>
                </button>
            @else
                <button type="submit" class="auth-secondary">Kirim ulang kode</button>
            @endif
        </form>

        <ul class="auth-tips" style="margin-bottom:0">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Kode berlaku selama {{ $validMinutes }} menit.</li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16v12H4zM4 7l8 6 8-6"/></svg>Tidak ada di kotak masuk? Periksa folder Spam atau Promosi.</li>
        </ul>

        <x-auth.admin-code-link>Email tetap tidak masuk?</x-auth.admin-code-link>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

</body>
</html>
