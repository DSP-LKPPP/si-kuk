<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>Persetujuan · Kuesioner LKPP</title>
    <script>
        try { document.documentElement.dataset.theme = localStorage.getItem('kuk-theme') || 'system'; } catch (_) { document.documentElement.dataset.theme = 'system'; }
    </script>
    <style>
        :root{--ink:#172b4d;--muted:#66758b;--line:#e4eaf2;--paper:#fff;--canvas:#f6f8fc;--brand:#155eef;--brand-dark:#1248b8;--brand-soft:#edf4ff;--green:#087443;--shadow:0 12px 32px rgba(25,48,85,.055)}
        *{box-sizing:border-box;margin:0}body{background:var(--canvas);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:14px;line-height:1.55;-webkit-font-smoothing:antialiased;min-height:100vh;display:flex;flex-direction:column}a{color:var(--brand);font-weight:700;text-decoration:none}a:hover{text-decoration:underline}
        .topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.94);border-bottom:1px solid rgba(222,230,240,.9);backdrop-filter:blur(16px)}.topbar-inner{min-height:68px;display:flex;align-items:center;justify-content:space-between;gap:16px;width:min(1160px,100% - 32px);margin-inline:auto}.brand{display:inline-flex;align-items:center;gap:11px;color:inherit}.brand:hover{text-decoration:none}.brand-mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:linear-gradient(145deg,#2168e9,#0d3c9e);color:#fff;box-shadow:0 6px 15px #155eef2b;font-weight:850;letter-spacing:-1.5px;font-size:12px}.brand-copy{display:flex;flex-direction:column;line-height:1.15}.brand-copy strong{font-size:14px}.brand-copy span{margin-top:3px;font-size:10px;color:var(--muted);font-weight:500}
        .consent-main{flex:1;display:grid;place-items:center;padding:32px 16px}.consent-card{width:min(600px,100%);background:var(--paper);border:1px solid var(--line);border-radius:22px;padding:clamp(24px,5vw,40px);box-shadow:var(--shadow)}
        .consent-icon{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand);margin-bottom:18px}.consent-card h1{font-size:26px;letter-spacing:-.04em;line-height:1.2;margin-bottom:8px}.consent-lead{color:var(--muted);font-size:13.5px;line-height:1.6}
        .consent-docs{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:24px 0 20px}.consent-doc{display:grid;grid-template-rows:auto 1fr auto;gap:10px;padding:16px;border:1px solid var(--line);border-radius:16px;background:var(--canvas)}.consent-doc h2{display:flex;align-items:center;gap:8px;font-size:14px}.consent-doc ul{padding-left:18px;display:grid;gap:4px;color:var(--muted);font-size:12.5px;line-height:1.5}.consent-doc a{font-size:12.5px;justify-self:start}
        .consent-check{display:flex;gap:12px;align-items:flex-start;padding:14px 16px;border:1px solid var(--line);border-radius:14px;cursor:pointer;transition:border-color .15s,background .15s}.consent-check:hover{border-color:#b6c7e0}.consent-check:has(input:checked){border-color:var(--brand);background:var(--brand-soft)}.consent-check input{width:18px;height:18px;margin-top:1px;accent-color:var(--brand);flex:none;cursor:pointer}.consent-check span{font-size:13px;line-height:1.55}
        .consent-error{margin-top:8px;color:#b4232a;font-size:12px;font-weight:600}
        .consent-actions{display:grid;gap:10px;margin-top:18px}.consent-submit{width:100%;min-height:48px;border:0;border-radius:12px;background:var(--brand);color:#fff;font:inherit;font-weight:750;font-size:14px;cursor:pointer;box-shadow:0 5px 12px #155eef20;transition:background .15s,opacity .15s}.consent-submit:hover{background:var(--brand-dark)}.consent-submit:disabled{opacity:.5;cursor:not-allowed;box-shadow:none}.consent-submit:focus-visible{outline:2px solid var(--brand);outline-offset:3px}
        .consent-logout{border:0;background:none;color:var(--muted);font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;padding:6px;justify-self:center}.consent-logout:hover{color:var(--ink);text-decoration:underline}
        :root[data-theme="dark"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="dark"] .topbar{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="dark"] .consent-submit{color:#0c1422}:root[data-theme="dark"] .consent-error{color:#ff9aa0}
        @media(prefers-color-scheme:dark){:root[data-theme="system"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="system"] .topbar{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="system"] .consent-submit{color:#0c1422}:root[data-theme="system"] .consent-error{color:#ff9aa0}}
        @media(max-width:560px){.consent-docs{grid-template-columns:1fr}.consent-card{border-radius:18px}.consent-card h1{font-size:23px}.brand-copy span{display:none}}
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <span class="brand">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
        </span>
    </div>
</header>

<main class="consent-main">
    <div class="consent-card">
        <div class="consent-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <h1>Satu langkah lagi, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</h1>
        <p class="consent-lead">Sebelum mulai, mohon baca dan setujui ketentuan penggunaan serta cara kami menjaga data Anda. Persetujuan ini cukup diberikan sekali.</p>

        <div class="consent-docs">
            <div class="consent-doc">
                <h2>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                    Syarat &amp; Ketentuan
                </h2>
                <ul>
                    <li>Gunakan data diri yang benar.</li>
                    <li>Satu akun untuk satu orang.</li>
                    <li>Isi kuesioner secara jujur.</li>
                </ul>
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Baca selengkapnya ↗</a>
            </div>
            <div class="consent-doc">
                <h2>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10.5" width="16" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
                    Kebijakan Privasi
                </h2>
                <ul>
                    <li>Jawaban rahasia tidak dilihat per orang.</li>
                    <li>Data hanya untuk evaluasi LKPP.</li>
                    <li>Data tidak dijual atau dipakai iklan.</li>
                </ul>
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Baca selengkapnya ↗</a>
            </div>
        </div>

        <form method="post" action="{{ route('portal.consent.store') }}">
            @csrf
            <label class="consent-check">
                <input type="checkbox" name="terms" value="1" required data-consent-checkbox @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                <span>Saya telah membaca dan menyetujui <strong>Syarat &amp; Ketentuan</strong> serta <strong>Kebijakan Privasi</strong> Kuesioner LKPP.</span>
            </label>
            @error('terms')<p class="consent-error" id="terms-error">{{ $message }}</p>@enderror
            <div class="consent-actions">
                <button type="submit" class="consent-submit" data-consent-submit>Setuju dan lanjutkan →</button>
            </div>
        </form>
        <form method="post" action="{{ route('portal.logout') }}" class="consent-actions">
            @csrf
            <button type="submit" class="consent-logout">Tidak sekarang, keluar dari akun</button>
        </form>
    </div>
</main>

<script>
    (() => {
        const checkbox = document.querySelector('[data-consent-checkbox]');
        const submit = document.querySelector('[data-consent-submit]');
        const sync = () => { submit.disabled = ! checkbox.checked; };

        sync();
        checkbox.addEventListener('change', sync);
    })();
</script>
</body>
</html>
