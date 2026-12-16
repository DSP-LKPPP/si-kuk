@props([
    'title',
    'eyebrow',
    'lead',
    'lastUpdated',
    'sections' => [],
])

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>{{ $title }} · Kuesioner LKPP</title>
    <script>
        try { document.documentElement.dataset.theme = localStorage.getItem('kuk-theme') || 'system'; } catch (_) { document.documentElement.dataset.theme = 'system'; }
    </script>
    <style>
        :root{--ink:#172b4d;--muted:#66758b;--line:#e4eaf2;--paper:#fff;--canvas:#f6f8fc;--brand:#155eef;--brand-dark:#1248b8;--brand-soft:#edf4ff;--shadow:0 12px 32px rgba(25,48,85,.055)}
        *{box-sizing:border-box;margin:0}html{scroll-behavior:smooth;scroll-padding-top:90px}body{background:var(--canvas);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:14px;line-height:1.6;-webkit-font-smoothing:antialiased}
        a{color:var(--brand);font-weight:650;text-decoration:none}a:hover{text-decoration:underline}
        .topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.94);border-bottom:1px solid rgba(222,230,240,.9);backdrop-filter:blur(16px)}.topbar-inner{min-height:68px;display:flex;align-items:center;justify-content:space-between;gap:16px;width:min(1160px,100% - 32px);margin-inline:auto}.brand{display:inline-flex;align-items:center;gap:11px;color:inherit}.brand:hover{text-decoration:none}.brand-mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:linear-gradient(145deg,#2168e9,#0d3c9e);color:#fff;box-shadow:0 6px 15px #155eef2b;font-weight:850;letter-spacing:-1.5px;font-size:12px}.brand-copy{display:flex;flex-direction:column;line-height:1.15}.brand-copy strong{font-size:14px}.brand-copy span{margin-top:3px;font-size:10px;color:var(--muted);font-weight:500}
        .btn{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 15px;border:1px solid var(--line);border-radius:11px;background:var(--paper);color:var(--ink);font-weight:700;font-size:13px}.btn:hover{text-decoration:none;border-color:#b6c7e0}
        .legal-hero{width:min(1160px,100% - 32px);margin:40px auto 28px}.legal-eyebrow{display:inline-block;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--brand);margin-bottom:10px}.legal-hero h1{font-size:clamp(28px,4vw,40px);letter-spacing:-.04em;line-height:1.15;margin-bottom:12px}.legal-hero p{max-width:720px;color:var(--muted);font-size:15px}.legal-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}.legal-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:99px;background:var(--paper);border:1px solid var(--line);font-size:12px;color:var(--muted);font-weight:600}.legal-chip a{font-weight:700}
        .legal-body{width:min(1160px,100% - 32px);margin:0 auto 56px;display:grid;grid-template-columns:250px minmax(0,1fr);gap:28px;align-items:start}
        .legal-toc{position:sticky;top:92px;background:var(--paper);border:1px solid var(--line);border-radius:18px;padding:18px}.legal-toc summary{list-style:none;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);cursor:default}.legal-toc summary::-webkit-details-marker{display:none}.legal-toc ol{list-style:none;padding:0;margin-top:12px;display:grid;gap:2px;counter-reset:toc}.legal-toc li{counter-increment:toc}.legal-toc a{display:flex;gap:8px;padding:6px 8px;border-radius:9px;color:var(--ink);font-weight:550;font-size:13px;line-height:1.4}.legal-toc a::before{content:counter(toc);min-width:18px;color:var(--muted);font-variant-numeric:tabular-nums}.legal-toc a:hover{background:var(--brand-soft);color:var(--brand);text-decoration:none}
        .legal-article{background:var(--paper);border:1px solid var(--line);border-radius:22px;padding:clamp(24px,4vw,44px);box-shadow:var(--shadow);counter-reset:section}
        .legal-article section{counter-increment:section;padding-bottom:26px;margin-bottom:26px;border-bottom:1px solid var(--line)}.legal-article section:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
        .legal-article h2{display:flex;gap:10px;align-items:baseline;font-size:18px;letter-spacing:-.02em;line-height:1.35;margin-bottom:12px}.legal-article h2::before{content:counter(section) ".";color:var(--brand);font-variant-numeric:tabular-nums}
        .legal-article p,.legal-article li{color:#3a4a63;font-size:14px}.legal-article p+p,.legal-article p+ul,.legal-article ul+p{margin-top:10px}.legal-article ul{padding-left:20px;display:grid;gap:6px}.legal-article strong{color:var(--ink)}
        .legal-callout{margin-top:12px;padding:14px 16px;border-radius:14px;background:var(--brand-soft);border:1px solid #d6e4ff;font-size:13px}
        .legal-footer{border-top:1px solid var(--line);background:rgba(255,255,255,.94)}.legal-footer-inner{width:min(1160px,100% - 32px);margin:auto;padding:20px 0;display:flex;flex-wrap:wrap;gap:10px 20px;justify-content:space-between;color:var(--muted);font-size:12px}.legal-footer nav{display:flex;flex-wrap:wrap;gap:16px}
        :root[data-theme="dark"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="dark"] .topbar,:root[data-theme="dark"] .legal-footer{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="dark"] .legal-article p,:root[data-theme="dark"] .legal-article li{color:#c3cede}:root[data-theme="dark"] .legal-callout{border-color:#2a4164}
        @media(prefers-color-scheme:dark){:root[data-theme="system"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="system"] .topbar,:root[data-theme="system"] .legal-footer{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="system"] .legal-article p,:root[data-theme="system"] .legal-article li{color:#c3cede}:root[data-theme="system"] .legal-callout{border-color:#2a4164}}
        @media(max-width:900px){.legal-body{grid-template-columns:1fr}.legal-toc{position:static;padding:14px 16px}.legal-toc summary{cursor:pointer;display:flex;justify-content:space-between;align-items:center}.legal-toc summary::after{content:"+";font-size:16px;color:var(--brand)}.legal-toc[open] summary::after{content:"−"}}
        @media(max-width:500px){.brand-copy span{display:none}.legal-hero{margin-top:28px}.legal-hero p{font-size:14px}.legal-article{border-radius:18px}.legal-article h2{font-size:16.5px}}
        @media print{.topbar,.legal-toc,.legal-footer{display:none}.legal-body{display:block}.legal-article{border:0;box-shadow:none;padding:0}}
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="Kuesioner LKPP, kembali ke beranda">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
        </a>
        <a class="btn" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"><span aria-hidden="true">←</span> Kembali</a>
    </div>
</header>

<header class="legal-hero">
    <span class="legal-eyebrow">{{ $eyebrow }}</span>
    <h1>{{ $title }}</h1>
    <p>{{ $lead }}</p>
    <div class="legal-meta">
        <span class="legal-chip">Terakhir diperbarui: {{ \Illuminate\Support\Carbon::parse($lastUpdated)->translatedFormat('d F Y') }}</span>
        @if(request()->routeIs('legal.terms'))
            <span class="legal-chip">Baca juga: <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></span>
        @else
            <span class="legal-chip">Baca juga: <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a></span>
        @endif
    </div>
</header>

<main class="legal-body">
    <details class="legal-toc" open data-legal-toc>
        <summary>Daftar isi</summary>
        <ol>
            @foreach($sections as $anchor => $label)
                <li><a href="#{{ $anchor }}">{{ $label }}</a></li>
            @endforeach
        </ol>
    </details>
    <article class="legal-article">
        {{ $slot }}
    </article>
</main>

<footer class="legal-footer">
    <div class="legal-footer-inner">
        <span>© {{ now()->year }} Kuesioner LKPP · Direktorat Sertifikasi Profesi PBJ</span>
        <nav aria-label="Dokumen hukum">
            <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a>
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        </nav>
    </div>
</footer>

<script>
    (() => {
        const toc = document.querySelector('[data-legal-toc]');
        const compact = window.matchMedia('(max-width: 900px)');
        const sync = () => { toc.open = ! compact.matches; };

        sync();
        compact.addEventListener('change', sync);
        toc.querySelector('summary').addEventListener('click', (event) => {
            if (! compact.matches) {
                event.preventDefault();
            }
        });
        toc.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            if (compact.matches) {
                toc.open = false;
            }
        }));
    })();
</script>
</body>
</html>
