<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Lupa password · KUK</title>
    <x-auth.card-styles />
    <x-auth.form-assets />
    <x-auth.recovery-assets />
</head>
<body>
@php
    $sentEmail = session('reset_email');
    $atPosition = $sentEmail ? strpos($sentEmail, '@') : false;
    $maskedEmail = $sentEmail && $atPosition !== false
        ? \Illuminate\Support\Str::mask($sentEmail, '•', min(2, $atPosition), max(0, $atPosition - 2))
        : $sentEmail;
@endphp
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
        <a class="auth-back" href="{{ route('portal.login') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Kembali ke halaman masuk</a>

        <ol class="auth-steps" aria-label="Langkah atur ulang password">
            <li data-state="{{ session('reset_link_sent') ? 'done' : 'current' }}" @unless(session('reset_link_sent')) aria-current="step" @endunless>1. Email akun</li>
            <li data-state="{{ session('reset_link_sent') ? 'current' : 'next' }}" @if(session('reset_link_sent')) aria-current="step" @endif>2. Cek email</li>
            <li data-state="next">3. Password baru</li>
        </ol>

        @if(session('reset_link_sent'))
            <div class="auth-sent" role="status">
                <span class="auth-sent-icon" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
                    <span class="auth-sent-badge"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>
                </span>
                <h1>Cek email Anda</h1>
                <p>Jika <strong>{{ $maskedEmail }}</strong> terdaftar, kami telah mengirimkan tautan untuk membuat password baru.</p>

                <ul class="auth-tips">
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Tautan berlaku selama {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} menit.</li>
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16v12H4zM4 7l8 6 8-6"/></svg>Tidak ada di kotak masuk? Periksa folder Spam atau Promosi.</li>
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9M12 3v4m0-4 3 3"/></svg>Akun yang terdaftar lewat Google juga bisa membuat password dari tautan ini.</li>
                </ul>

                <form method="post" action="{{ route('password.email') }}" class="auth-resend">
                    @csrf
                    <input type="hidden" name="email" value="{{ $sentEmail }}">
                    <button type="submit" class="auth-secondary" data-resend="60">
                        <span data-resend-wait>Kirim ulang dalam <b data-resend-count>60</b> detik</span>
                        <span data-resend-idle hidden>Kirim ulang tautan</span>
                    </button>
                    <a class="auth-submit" href="{{ route('portal.login') }}" style="text-decoration:none">Kembali ke halaman masuk <span class="submit-arrow" aria-hidden="true">→</span></a>
                </form>
            </div>
        @else
            <div class="auth-header">
                <div class="auth-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.7-8.7M17 6l2.5 2.5M14.5 8.5 17 11"/></svg>
                </div>
                <h1>Lupa password?</h1>
                <p>Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.</p>
            </div>

            @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif

            <form method="post" action="{{ route('password.email') }}" class="auth-form" data-auth-form>
                @csrf
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
                        <input class="field-input" id="email" type="email" name="email" value="{{ old('email', $email) }}" placeholder="nama@instansi.go.id" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" @error('email') aria-invalid="true" @enderror required autofocus>
                    </div>
                </div>
                <button type="submit" class="auth-submit" data-idle-label="Kirim tautan reset" data-busy-label="Mengirim…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Kirim tautan reset</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
            </form>

            <x-auth.admin-code-link>Email tidak masuk?</x-auth.admin-code-link>
            <div class="auth-footer">Ingat password Anda? <a href="{{ route('portal.login') }}">Masuk</a></div>
        @endif
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>
</body>
</html>
