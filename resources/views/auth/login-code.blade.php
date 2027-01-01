<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-auth.theme-boot />
    <title>Kode dari admin · KUK</title>
    <x-auth.card-styles />
    <x-auth.form-assets />
    <x-auth.recovery-assets />
    <style>
        .code-input{height:60px;padding:0 0 0 .4em;text-align:center;font-size:26px!important;font-weight:750;letter-spacing:.4em;font-variant-numeric:tabular-nums}
        .code-input::placeholder{font-size:26px!important;font-weight:500;opacity:.35}
        .auth-sent{margin-bottom:22px}
        .code-state{display:grid;gap:12px;margin-bottom:20px;padding:14px 16px;border:1px solid var(--line);border-left:3px solid var(--brand);border-radius:12px;background:var(--canvas);font-size:13px;line-height:1.55}
        .code-state p{margin-top:3px;color:var(--muted)}
        .code-state[data-code-state="ready"]{border-left-color:var(--green)}
        .code-state[data-code-state="rejected"]{border-left-color:#d64550}
        .code-state [data-state]{display:none}
        .code-state[data-code-state="pending"] [data-state="pending"],.code-state[data-code-state="ready"] [data-state="ready"],.code-state[data-code-state="rejected"] [data-state="rejected"],.code-state[data-code-state="none"] [data-state="none"]{display:block}
        .code-state[data-code-state="pending"] [data-code-request],.code-state[data-code-state="ready"] [data-code-request]{display:none}
        .auth-sent > p strong{overflow-wrap:anywhere}
    </style>
</head>
<body>
<x-auth.topbar action="home" />

<main class="auth-main">
    <div class="auth-card">
        <a class="auth-back" href="{{ $backUrl }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Kembali</a>

        <div class="auth-sent">
            <span class="auth-sent-icon" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.7-8.7M17 6l2.5 2.5M14.5 8.5 17 11"/></svg>
            </span>
            <h1>Masukkan kode dari admin</h1>
            <p>Untuk akun <strong>{{ $email }}</strong>.</p>
        </div>

        <div class="code-state" data-code-state="{{ $requestState }}" data-status-url="{{ route('portal.login-code.status') }}" data-pulse-url="{{ $pulseUrl }}" data-pulse-version="{{ $pulseVersion }}" role="status">
            <div data-state="pending"><strong>Permintaan sudah dikirim ke admin</strong><p>Hubungi admin untuk membuktikan bahwa ini akun Anda, lalu admin menyampaikan kodenya. Biarkan halaman ini terbuka.</p></div>
            <div data-state="ready"><strong>Kode Anda sudah dibuat</strong><p>Tanyakan kodenya kepada admin dan masukkan di bawah sebelum waktunya habis.</p></div>
            <div data-state="rejected"><strong>Permintaan ditolak admin</strong><p>Hubungi admin untuk mengetahui alasannya sebelum meminta lagi.</p></div>
            <div data-state="none"><strong>Belum ada kode yang berlaku</strong><p>Kirim permintaan supaya admin bisa membuatkan kode.</p></div>
            <form method="post" action="{{ route('portal.login-code.request') }}" data-code-request>
                @csrf
                <button type="submit" class="auth-secondary">Minta kode ke admin</button>
            </form>
        </div>

        @if(session('status'))<div class="auth-status" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="auth-error" id="code-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('portal.login-code.store') }}" class="auth-form" data-auth-form>
            @csrf
            <div class="field">
                <label class="field-label" for="code">Kode 6 digit</label>
                <input class="field-input code-input" id="code" type="text" name="code" placeholder="000000" autocomplete="off" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="Masukkan 6 angka" @if($errors->any()) aria-invalid="true" aria-describedby="code-error" @endif required autofocus>
            </div>
            <button type="submit" class="auth-submit" data-idle-label="Lanjutkan" data-busy-label="Memeriksa…"><span class="spinner" aria-hidden="true"></span><span data-submit-label>Lanjutkan</span> <span class="submit-arrow" aria-hidden="true">→</span></button>
        </form>

        <ul class="auth-tips" style="margin-bottom:0">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Kode berlaku {{ \App\Services\LoginCodeService::VALID_MINUTES }} menit dan hanya bisa dipakai sekali.</li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Setelah {{ \App\Services\LoginCodeService::MAX_ATTEMPTS }} kali salah, kode hangus dan Anda perlu meminta kode baru.</li>
        </ul>

        <div class="auth-footer">Bukan email Anda? <a href="{{ route('portal.login', ['ganti' => 1]) }}">Ganti email</a></div>
    </div>
</main>

<footer class="page-footer">© {{ now()->year }} KUK · LKPP · <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> · <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></footer>

<script>
    (() => {
        const box = document.querySelector('[data-code-state]');
        let version = box.dataset.pulseVersion;
        let checkedAt = Date.now();
        const check = async () => {
            if (document.hidden) return;
            try {
                /* Status baru ditanyakan saat ada perubahan, atau tiap menit karena kode bisa kedaluwarsa. */
                const pulse = await fetch(box.dataset.pulseUrl, { credentials: 'omit' });
                if (! pulse.ok) return;
                const latest = (await pulse.json()).version;
                if (latest === version && Date.now() - checkedAt < 60000) return;
                const response = await fetch(box.dataset.statusUrl, { headers: { Accept: 'application/json' } });
                if (! response.ok) return;
                box.dataset.codeState = (await response.json()).state;
                version = latest;
                checkedAt = Date.now();
            } catch { /* Coba lagi pada putaran berikutnya. */ }
        };
        setInterval(check, 8000);
        document.addEventListener('visibilitychange', check);
    })();
</script>
</body>
</html>
