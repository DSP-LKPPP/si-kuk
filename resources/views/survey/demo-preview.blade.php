<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Coba isi · {{ $form->name }} · KUK</title>
    <script>
        (() => {
            const theme = localStorage.getItem('kuk-theme') || 'system';
            document.documentElement.dataset.theme = theme === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : theme;
        })();
    </script>
    <style>
        :root { --ink: #172b4d; --muted: #5a687d; --line: #dfe6f0; --paper: #fff; --brand: #155eef; --brand-soft: #e8f0ff; --stage: #f2f6fd; --glow: #3b82f638; --dot: #155eef26; }
        :root[data-theme="dark"] { color-scheme: dark; --ink: #eef3fb; --muted: #9fb0c8; --line: #26344b; --paper: #111a2b; --brand: #8ab4ff; --brand-soft: #1b2d4f; --stage: #0a111e; --glow: #3b82f633; --dot: #8ab4ff1f; }
        * { box-sizing: border-box; margin: 0; }
        [hidden] { display: none !important; }
        body { display: flex; flex-direction: column; height: 100vh; height: 100dvh; overflow: hidden; background: var(--stage); color: var(--ink); font: 14px/1.45 Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }

        .bar { z-index: 2; display: grid; flex: none; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 16px; padding: 10px 16px; border-bottom: 1px solid var(--line); background: var(--paper); }
        .bar-title { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .bar-title div { min-width: 0; }
        .bar-title strong, .bar-title small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .bar-title small { color: var(--muted); font-size: 12.5px; }
        .bar-actions { display: flex; justify-content: flex-end; gap: 4px; }
        .btn { display: inline-flex; flex: none; align-items: center; justify-content: center; gap: 8px; min-height: 40px; padding: 0 12px; border: 0; border-radius: 10px; background: transparent; color: var(--ink); font: inherit; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
        .btn:hover { background: var(--brand-soft); }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .btn svg { width: 18px; height: 18px; }
        .devices { display: flex; gap: 2px; padding: 3px; border: 1px solid var(--line); border-radius: 13px; }
        .devices .btn { min-height: 38px; color: var(--muted); }
        .devices [aria-pressed="true"] { background: var(--brand-soft); color: var(--brand); }

        .stage { position: relative; display: grid; flex: 1; place-items: center; min-height: 0; overflow: hidden; background: radial-gradient(45% 50% at 50% 55%, var(--glow), transparent 75%); }
        .stage::before { position: absolute; inset: 0; background-image: radial-gradient(var(--dot) 1px, transparent 1.4px); background-size: 24px 24px; content: ""; mask-image: radial-gradient(ellipse 65% 65% at 50% 50%, #000 20%, transparent 80%); pointer-events: none; }
        .fit { position: relative; }
        .device { position: absolute; top: 0; left: 0; transform-origin: 0 0; }

        /* Bingkai grafit bertepi perak, sama dengan perangkat di landing page. */
        .case { position: relative; width: max-content; padding: var(--pad); border-radius: var(--radius); background: linear-gradient(145deg, #2b2d33, #0d0e11); box-shadow: 0 0 0 1.5px #b9bdc4, 0 0 0 4px #6b7078, 0 40px 70px -30px #0f172a99; }
        .screen { position: relative; display: flex; flex-direction: column; overflow: hidden; border-radius: calc(var(--radius) - var(--pad)); background: var(--screen, #fff); color: var(--screen-ink, #0f172a); }
        .screen iframe { display: block; flex: 1; width: 100%; min-height: 0; border: 0; background: var(--screen, #fff); }
        .status { display: flex; flex: none; align-items: center; justify-content: space-between; padding: 0 28px; font-size: 15px; font-weight: 650; font-variant-numeric: tabular-nums; }
        .status span { display: flex; align-items: center; gap: 6px; }
        .status svg { width: 18px; height: 18px; }
        .island { position: absolute; z-index: 1; border-radius: 99px; background: #000; }
        .home { flex: none; }
        .home::after { display: block; width: 35%; height: 5px; margin: 8px auto 0; border-radius: 99px; background: currentColor; content: ""; opacity: .55; }
        .browser { display: none; flex: none; align-items: center; gap: 8px; height: 42px; padding: 0 16px; background: #e8ebf0; color: #48566b; font-size: 13px; }
        .browser i { width: 12px; height: 12px; border-radius: 50%; }
        .browser span { flex: 1; max-width: 560px; margin: 0 auto; padding: 5px 14px; overflow: hidden; border-radius: 8px; background: #fff; text-align: center; text-overflow: ellipsis; white-space: nowrap; }
        .base { display: none; }

        .is-phone .status { height: 50px; }
        .is-phone .island { top: calc(var(--pad) + 11px); left: 50%; width: 112px; height: 31px; transform: translateX(-50%); }
        .is-phone .home { height: 24px; }
        .is-tablet .status { height: 30px; font-size: 13px; }
        .is-tablet .status svg { width: 15px; height: 15px; }
        .is-tablet .island { top: calc(var(--pad) / 2 - 4px); left: 50%; width: 8px; height: 8px; background: #3b4b6b; }
        .is-tablet .home { height: 20px; }
        .is-tablet .home::after { width: 24%; }
        .is-phone.is-landscape .status { display: none; }
        .is-phone.is-landscape .screen { padding-inline: 50px; }
        .is-phone.is-landscape .island { top: 50%; left: calc(var(--pad) + 11px); width: 31px; height: 112px; transform: translateY(-50%); }
        .is-laptop .case { padding-bottom: 26px; border-radius: 22px 22px 8px 8px; margin-inline: auto; }
        .is-laptop .screen { border-radius: 9px; }
        .is-laptop .browser { display: flex; }
        .is-laptop :is(.status, .home, .island) { display: none; }
        .is-laptop .base { display: block; position: relative; height: 24px; border-radius: 3px 3px 18px 18px; background: linear-gradient(180deg, #e5e7eb, #c4c8ce 45%, #8e939b); box-shadow: inset 0 1px #fff, 0 24px 34px -10px #0f172a66; }
        .is-laptop .base::after { position: absolute; top: 0; left: 50%; width: 190px; height: 9px; border-radius: 0 0 9px 9px; background: #a3a8b0; content: ""; transform: translateX(-50%); }

        @media (max-width: 1180px) {
            .bar-actions .btn span { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        }
        /* Di HP sungguhan bingkainya tidak perlu: kuesioner langsung memenuhi layar. */
        @media (max-width: 700px) {
            .bar { grid-template-columns: minmax(0, 1fr) auto; gap: 8px; padding: 6px 8px; }
            .devices, #rotate, #fullscreen { display: none; }
            .fit, .device, .case, .screen { position: static; width: 100% !important; height: 100% !important; padding: 0 !important; border-radius: 0 !important; transform: none !important; box-shadow: none; }
            .status, .island, .home, .browser, .base { display: none !important; }
        }
    </style>
</head>
<body>
<header class="bar">
    <div class="bar-title">
        <a class="btn" href="{{ $exitUrl }}" aria-label="Keluar dan kembali ke template" title="Kembali ke template"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></a>
        <div>
            <strong>{{ $form->name }}</strong>
            <small>{{ $demoInfo['version_label'] }} · Mode coba, jawaban tidak disimpan</small>
        </div>
    </div>
    <div class="devices" role="group" aria-label="Pilih perangkat">
        <button class="btn" type="button" data-device="phone" aria-pressed="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 18h2"/></svg>HP</button>
        <button class="btn" type="button" data-device="tablet" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2.5"/><path d="M11 18h2"/></svg>Tablet</button>
        <button class="btn" type="button" data-device="laptop" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 20h20"/></svg>Laptop</button>
    </div>
    <div class="bar-actions">
        @if($alternateUrl)
            <a class="btn" href="{{ $alternateUrl }}" title="Coba {{ $demoInfo['alternate_mode_label'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h13m-4-4 4 4-4 4M20 16H7m4-4-4 4 4 4"/></svg><span>{{ $demoInfo['alternate_mode_label'] }}</span></a>
        @endif
        <button class="btn" type="button" id="rotate" title="Putar layar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="9" width="12" height="12" rx="2"/><path d="M10 3h5a6 6 0 0 1 6 6v3m-3-2 3 3 3-3" transform="translate(-1.5)"/></svg><span>Putar</span></button>
        <button class="btn" type="button" id="restart" title="Ulangi dari awal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v6h6M4.5 15a8 8 0 1 0 1-8.5L4 10"/></svg><span>Ulangi</span></button>
        <button class="btn" type="button" id="fullscreen" title="Layar penuh"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3m13 5h3a2 2 0 0 0 2-2v-3"/></svg><span>Layar penuh</span></button>
    </div>
</header>

<main class="stage" id="stage">
    <div class="fit" id="fit">
        <div class="device is-phone" id="device">
            <div class="case">
                <div class="island" aria-hidden="true"></div>
                <div class="screen" id="screen">
                    <div class="status" aria-hidden="true"><span id="clock">09.41</span><span><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 15h3v5H3zm5-3h3v8H8zm5-4h3v12h-3zm5-4h3v16h-3z"/></svg><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 9a13 13 0 0 1 18 0M6.5 13a8 8 0 0 1 11 0M10 17a3 3 0 0 1 4 0"/></svg><svg viewBox="0 0 24 24"><rect x="2" y="7" width="18" height="10" rx="3" fill="none" stroke="currentColor" stroke-width="1.6"/><rect x="4" y="9" width="12" height="6" rx="1.4" fill="currentColor"/><path d="M22 10.5v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></div>
                    <div class="browser" aria-hidden="true"><i style="background:#ff5f57"></i><i style="background:#febc2e"></i><i style="background:#28c840"></i><span>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</span></div>
                    <iframe id="frame" src="{{ $demoUrl }}" title="Kuesioner {{ $form->name }}"></iframe>
                    <div class="home" aria-hidden="true"></div>
                </div>
            </div>
            <div class="base" aria-hidden="true"></div>
        </div>
    </div>
</main>

<script>
(() => {
    const el = id => document.getElementById(id);
    const stage = el('stage'), fit = el('fit'), device = el('device'), screen = el('screen'), frame = el('frame');
    /* Ukuran layar dalam piksel CSS, seperti yang dipakai peramban di perangkat aslinya. */
    const devices = {
        phone: { width: 390, height: 844, pad: 13, radius: 62, canRotate: true },
        tablet: { width: 820, height: 1180, pad: 24, radius: 44, canRotate: true },
        laptop: { width: 1366, height: 800, pad: 16, radius: 22, canRotate: false },
    };
    const storageKey = 'kuk-demo-device';
    let current = devices[localStorage.getItem(storageKey)] ? localStorage.getItem(storageKey) : 'phone';
    let isLandscape = false;

    /* Hanya ukurannya yang berubah; kuesioner tidak dimuat ulang sehingga jawaban tetap ada. */
    function layout() {
        const spec = devices[current], isRotated = isLandscape && spec.canRotate;
        const width = isRotated ? spec.height : spec.width, height = isRotated ? spec.width : spec.height;
        device.className = `device is-${current}${isRotated ? ' is-landscape' : ''}`;
        device.style.setProperty('--pad', `${spec.pad}px`);
        device.style.setProperty('--radius', `${spec.radius}px`);
        screen.style.width = `${width}px`;
        screen.style.height = `${height}px`;
        const isLaptop = current === 'laptop';
        const outerWidth = Math.round((width + spec.pad * 2) * (isLaptop ? 1.1 : 1));
        const outerHeight = height + (isLaptop ? spec.pad + 26 + 24 : spec.pad * 2);
        const scale = Math.min(1, (stage.clientWidth - 40) / outerWidth, (stage.clientHeight - 40) / outerHeight);
        device.style.width = `${outerWidth}px`;
        device.style.transform = `scale(${scale})`;
        fit.style.width = `${outerWidth * scale}px`;
        fit.style.height = `${outerHeight * scale}px`;
        document.querySelectorAll('[data-device]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.device === current)));
        el('rotate').disabled = !spec.canRotate;
        el('rotate').style.opacity = spec.canRotate ? '' : '.35';
        syncFrame();
    }

    /* Bilah status mengikuti warna halaman, dan scrollbar disembunyikan seperti di layar sentuh. */
    function syncFrame() {
        const page = frame.contentDocument;
        if (!page?.body) return;
        page.documentElement.dataset.frame = current;
        const styles = getComputedStyle(page.body);
        const isDark = page.documentElement.dataset.theme === 'dark';
        screen.style.setProperty('--screen', isDark ? styles.backgroundColor : '#fff');
        screen.style.setProperty('--screen-ink', styles.color);
    }

    document.querySelectorAll('[data-device]').forEach(button => button.addEventListener('click', () => {
        current = button.dataset.device;
        isLandscape = false;
        localStorage.setItem(storageKey, current);
        layout();
    }));
    el('rotate').addEventListener('click', () => { isLandscape = !isLandscape; layout(); });
    el('restart').addEventListener('click', () => { frame.contentWindow.location.replace(@json($demoUrl)); });
    el('fullscreen').hidden = !document.fullscreenEnabled;
    el('fullscreen').addEventListener('click', () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen());
    document.addEventListener('fullscreenchange', () => { el('fullscreen').querySelector('span').textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Layar penuh'; });
    frame.addEventListener('load', syncFrame);
    new ResizeObserver(layout).observe(stage);
    const tick = () => { el('clock').textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); };
    tick();
    setInterval(tick, 20000);
    layout();
})();
</script>
</body>
</html>
