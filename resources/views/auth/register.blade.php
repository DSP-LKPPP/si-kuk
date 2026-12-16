<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>Daftar · KUK</title>
    <style>
        :root{--ink:#172b4d;--muted:#66758b;--line:#e4eaf2;--paper:#fff;--canvas:#f6f8fc;--brand:#155eef;--brand-dark:#1248b8;--brand-soft:#edf4ff;--green:#087443;--green-soft:#eaf8f0;--shadow:0 12px 32px rgba(25,48,85,.055);--radius:20px}
        *{box-sizing:border-box;margin:0}html{scroll-behavior:smooth}body{background:var(--canvas);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:14px;line-height:1.55;-webkit-font-smoothing:antialiased;min-height:100vh;display:flex;flex-direction:column}a{color:var(--brand);text-decoration:none;font-weight:700}a:hover{text-decoration:underline}
        .topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.94);border-bottom:1px solid rgba(222,230,240,.9);backdrop-filter:blur(16px)}.topbar-inner{min-height:68px;display:flex;align-items:center;justify-content:space-between;gap:16px;width:min(1160px,100% - 32px);margin-inline:auto}.brand{display:inline-flex;align-items:center;gap:11px;text-decoration:none;color:inherit}.brand-mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:linear-gradient(145deg,#2168e9,#0d3c9e);color:white;box-shadow:0 6px 15px #155eef2b;font-weight:850;letter-spacing:-1.5px;font-size:12px}.brand-copy{display:flex;flex-direction:column;line-height:1.15}.brand-copy strong{font-size:14px;letter-spacing:.01em}.brand-copy span{margin-top:3px;font-size:10px;color:var(--muted)}.header-actions{display:flex;gap:10px}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:0 15px;border:1px solid transparent;border-radius:11px;font-weight:700;font-size:13px;text-decoration:none;transition:transform .15s,background .15s}.btn:hover{text-decoration:none;transform:scale(.98)}.btn-primary{background:var(--brand);color:#fff;box-shadow:0 5px 12px #155eef20}.btn-primary:hover{background:var(--brand-dark)}.btn-secondary{background:#fff;border-color:var(--line);color:var(--ink)}.btn-secondary:hover{border-color:#b6c7e0}
        .auth-main{flex:1;display:grid;place-items:center;padding:32px 16px}.auth-card{width:min(600px,100%);background:var(--paper);border:1px solid var(--line);border-radius:22px;padding:clamp(28px,5vw,40px);box-shadow:var(--shadow)}.auth-header{margin-bottom:24px}.auth-icon{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand);margin-bottom:18px}.auth-header h1{font-size:26px;letter-spacing:-.04em;line-height:1.2;margin-bottom:8px}.auth-header p{color:var(--muted);font-size:13px;line-height:1.6}
        .auth-note{display:flex;align-items:flex-start;gap:10px;padding:14px;background:var(--brand-soft);border:1px solid #d6e4ff;border-radius:13px;font-size:12px;line-height:1.6;color:var(--ink);margin-bottom:20px}.auth-note-icon{width:22px;height:22px;border-radius:7px;display:grid;place-items:center;background:var(--brand);color:#fff;font-size:11px;font-weight:900;flex:none}
        .auth-error{padding:12px 14px;background:#fff1f1;border:1px solid #f1b4b4;color:#a11b1b;border-radius:12px;font-size:13px;font-weight:600;margin-bottom:18px}
        .auth-form{display:grid;gap:14px}.field{display:grid;gap:6px}.field-label{font-size:12px;font-weight:750;color:var(--ink)}.field-label .optional{font-weight:500;color:var(--muted)}.field-input,.field-select{width:100%;height:46px;border:1px solid var(--line);border-radius:12px;background:var(--canvas);color:var(--ink);padding:0 14px;font:inherit;font-size:13px;transition:border-color .15s,outline .15s;appearance:none}.field-select{background-image:url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%2366758b' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px}.field-input:focus,.field-select:focus{outline:2px solid #8bb5ff;border-color:#8bb5ff}.field-stack{display:grid;gap:14px}.field-row{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:12px;align-items:start}
        .auth-submit{width:100%;min-height:46px;border:0;border-radius:12px;background:var(--brand);color:#fff;font-weight:750;font-size:14px;cursor:pointer;transition:background .15s,transform .15s;box-shadow:0 5px 12px #155eef20;margin-top:4px}.auth-submit:hover{background:var(--brand-dark)}.auth-submit:active{transform:scale(.98)}
        .btn-google{width:100%;min-height:46px;border:1px solid var(--line);border-radius:12px;background:var(--paper);color:var(--ink);font-weight:750;font-size:14px;display:inline-flex;align-items:center;justify-content:center;gap:10px;text-decoration:none;transition:border-color .15s,background .15s,transform .15s;box-shadow:0 2px 8px rgba(15,23,42,.04)}.btn-google:hover{text-decoration:none;border-color:#b6c7e0;background:var(--canvas);transform:scale(.99)}
        .auth-divider{display:flex;align-items:center;gap:12px;margin:18px 0;color:var(--muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}.auth-divider::before,.auth-divider::after{content:"";flex:1;height:1px;background:var(--line)}
        .auth-footer{text-align:center;margin-top:22px;font-size:13px;color:var(--muted)}.auth-footer a{font-weight:700}
        .page-footer{text-align:center;padding:18px 16px;color:var(--muted);font-size:11px}
        :root[data-theme="dark"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--green:#68d5a0;--green-soft:#15382e;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="dark"] .topbar{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="dark"] .btn-secondary{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="dark"] .auth-note{background:#162943;border-color:#2a4164}:root[data-theme="dark"] .auth-error{background:#3b1f27;color:#ffc6cb;border-color:#71323d}
        @media(prefers-color-scheme:dark){:root[data-theme="system"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--green:#68d5a0;--green-soft:#15382e;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="system"] .topbar{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="system"] .btn-secondary{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="system"] .auth-note{background:#162943;border-color:#2a4164}:root[data-theme="system"] .auth-error{background:#3b1f27;color:#ffc6cb;border-color:#71323d}}
        @media(max-width:500px){.auth-card{border-radius:18px;padding:24px 20px}.auth-header h1{font-size:23px}.brand-copy span{display:none}.header-actions .btn{min-height:38px;padding:0 12px;font-size:12px}}
        @media(max-width:640px){.field-row{grid-template-columns:1fr}}
    </style>
    <x-auth.form-assets />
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
        <div class="auth-header">
            <div class="auth-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <h1>Buat akun baru</h1>
            <p>Daftarkan diri Anda untuk mulai mengisi kuesioner dan mengakses kegiatan.</p>
        </div>

        <div class="auth-note">
            <span class="auth-note-icon">i</span>
            <span>Pendaftaran melalui halaman ini otomatis terdaftar sebagai akun <strong>Peserta</strong> dan dapat langsung digunakan untuk mengisi kuesioner.</span>
        </div>

        @if($errors->any())<div class="auth-error" role="alert">Periksa kembali isian yang ditandai merah di bawah.</div>@endif

        <a href="{{ route('portal.auth.google') }}" class="btn-google">
            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                <path fill="#FF3D00" d="m6.306 14.691 6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238A11.91 11.91 0 0 1 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            </svg>
            <span class="google-label-full">Daftar atau masuk cepat dengan Google</span><span class="google-label-short">Lanjut dengan Google</span>
        </a>
        <p class="google-caption">Belum punya akun? Akun Peserta dibuat otomatis saat pertama kali masuk.</p>

        <div class="auth-divider">atau daftar manual</div>

        <form method="post" action="{{ route('portal.register.store') }}" class="auth-form" data-auth-form>
            @csrf
            <div class="field">
                <label class="field-label" for="name">Nama lengkap</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20.5a8 8 0 0 1 16 0"/></svg>
                    <input class="field-input" id="name" name="name" value="{{ old('name') }}" placeholder="Nama sesuai identitas resmi" autocomplete="name" autocapitalize="words" maxlength="255" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required autofocus>
                </div>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="field-row">
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>
                        <input class="field-input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@instansi.go.id" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" maxlength="255" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
                    </div>
                    @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field-label" for="phone">Telepon <span class="optional">(opsional)</span></label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg>
                        <input class="field-input" id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="08xx xxxx xxxx" autocomplete="tel" inputmode="tel" maxlength="30" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    </div>
                    @error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="field-stack">
                <x-auth.password-field id="password" name="password" label="Password" placeholder="Minimal 8 karakter" autocomplete="new-password" :strength="true" hint="Minimal 8 karakter. Kombinasikan huruf besar, angka, dan simbol agar lebih aman." />
                <x-auth.password-field id="password_confirmation" name="password_confirmation" label="Konfirmasi password" placeholder="Ulangi password" autocomplete="new-password" confirms="password" hint="Ketik ulang password yang sama." />
            </div>
            <div class="field">
                <label class="terms-check">
                    <input type="checkbox" name="terms" value="1" @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror required>
                    <span>Saya menyetujui <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a> dan <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a> Kuesioner LKPP.</span>
                </label>
                @error('terms')<p class="field-error" id="terms-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="auth-submit" data-idle-label="Buat akun" data-busy-label="Membuat akun…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Buat akun</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <div class="auth-footer">Sudah punya akun? <a href="{{ route('portal.login') }}">Masuk</a></div>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

<script>
    try { const t = localStorage.getItem('kuk-theme') || 'system'; document.documentElement.dataset.theme = t; } catch (_) { document.documentElement.dataset.theme = 'system'; }
</script>
</body>
</html>
