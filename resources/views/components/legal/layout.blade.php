@props([
    'title',
    'eyebrow',
    'lead',
    'lastUpdated',
    'sections' => [],
])

@php
    $isTerms = request()->routeIs('legal.terms');
    $otherDocument = $isTerms
        ? ['route' => route('legal.privacy'), 'label' => 'Kebijakan Privasi', 'text' => 'Bagaimana data dan jawaban Anda dikelola serta dilindungi.']
        : ['route' => route('legal.terms'), 'label' => 'Syarat & Ketentuan', 'text' => 'Aturan penggunaan akun dan pengisian kuesioner.'];
    $readingMinutes = max(1, (int) ceil(str_word_count(strip_tags((string) $slot)) / 200));
    $sectionCount = count($sections);
    $landingLinks = [
        ['target' => 'cara-kerja', 'label' => 'Cara kerja', 'path' => 'M4 6h10M4 12h16M4 18h7m9-12-3 3-1.5-1.5'],
        ['target' => 'peran', 'label' => 'Peran', 'path' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-6 10a6 6 0 0 1 12 0m1-17.9a4 4 0 0 1 0 7.8m5 10.1a6 6 0 0 0-3.5-5.4'],
        ['target' => 'privasi', 'label' => 'Privasi', 'path' => 'M12 3 19 6v5.5c0 4.6-3 8.1-7 9.5-4-1.4-7-4.9-7-9.5V6l7-3Zm-3 9 2 2 4-4'],
        ['target' => 'faq', 'label' => 'FAQ', 'path' => 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m.1 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z'],
    ];
    $iconTerms = 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6m-6 4h6';
    $iconPrivacy = 'M12 3 19 6v5.5c0 4.6-3 8.1-7 9.5-4-1.4-7-4.9-7-9.5V6l7-3Zm-3 9 2 2 4-4';
@endphp

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>{{ $title }} · Kuesioner LKPP</title>
    <script>
        try { const theme = localStorage.getItem('kuk-theme'); document.documentElement.dataset.theme = ['light', 'dark', 'system'].includes(theme) ? theme : 'system'; } catch (_) { document.documentElement.dataset.theme = 'system'; }
    </script>
    @vite('resources/js/legal.js')
</head>
<body class="legal-page">
<header class="legal-topbar" data-legal-topbar>
    <div class="legal-topbar-inner">
        <a href="{{ route('home') }}" class="legal-brand" aria-label="Kuesioner LKPP, ke beranda">
            <span class="legal-brand-mark">LKPP</span>
            <span class="legal-brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
        </a>

        <nav class="legal-nav" aria-label="Navigasi landing page">
            @foreach($landingLinks as $link)
                <a href="{{ route('home') }}#{{ $link['target'] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $link['path'] }}"/></svg>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="legal-actions">
            @auth
                <a class="legal-cta" href="{{ route('home') }}">Buka portal <span aria-hidden="true">→</span></a>
            @else
                <a class="legal-signin" href="{{ route('portal.login') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg><span>Masuk</span></a>
                <a class="legal-cta" href="{{ route('portal.register') }}">Daftar <span aria-hidden="true">→</span></a>
            @endauth
        </div>
    </div>
    <span class="legal-topbar-progress" aria-hidden="true"></span>
</header>

<main class="legal-stage">
    <aside class="legal-intro" aria-label="Ringkasan dokumen">
        <nav class="legal-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z"/></svg>Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Dokumen hukum</span>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $title }}</span>
        </nav>

        <div class="legal-switch {{ $isTerms ? '' : 'is-second' }}" role="navigation" aria-label="Pilih dokumen">
            <span class="legal-switch-indicator" aria-hidden="true"></span>
            <a href="{{ route('legal.terms') }}" @if($isTerms) aria-current="page" class="is-active" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $iconTerms }}"/></svg>Syarat &amp; Ketentuan</a>
            <a href="{{ route('legal.privacy') }}" @unless($isTerms) aria-current="page" class="is-active" @endunless><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $iconPrivacy }}"/></svg>Kebijakan Privasi</a>
        </div>

        <span class="legal-eyebrow">{{ $eyebrow }}</span>
        <h1 class="legal-title">{{ $title }}</h1>
        <p class="legal-lead">{{ $lead }}</p>

        <div class="legal-meta">
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16v14H4zM4 10h16M8 3v4m8-4v4"/></svg>Diperbarui {{ \Illuminate\Support\Carbon::parse($lastUpdated)->translatedFormat('d F Y') }}</span>
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>± {{ $readingMinutes }} menit baca</span>
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>{{ $sectionCount }} bagian</span>
        </div>

        <div class="legal-now" data-legal-now>
            <span class="legal-ring" aria-hidden="true">
                <svg viewBox="0 0 44 44"><circle cx="22" cy="22" r="19" pathLength="100"/><circle class="legal-ring-value" cx="22" cy="22" r="19" pathLength="100"/></svg>
                <b data-legal-percent>0%</b>
            </span>
            <span class="legal-now-copy">
                <small>Sedang dibaca</small>
                <strong data-legal-now-title>{{ reset($sections) ?: $title }}</strong>
                <span>Bagian <b data-legal-now-index>01</b> dari {{ str_pad((string) $sectionCount, 2, '0', STR_PAD_LEFT) }}</span>
            </span>
        </div>

        <div class="legal-intro-actions">
            <button type="button" class="legal-toc-button" data-legal-toc-open aria-haspopup="dialog">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                Lihat daftar isi
                <kbd aria-hidden="true">D</kbd>
            </button>
            <button type="button" class="legal-ghost-button" data-legal-print>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4v-7h16v7h-3M7 14h10v7H7z"/></svg>
                Cetak
            </button>
        </div>

        <p class="legal-copy">© {{ now()->year }} Kuesioner LKPP · Direktorat Sertifikasi Profesi PBJ</p>
    </aside>

    <section class="legal-reader" aria-label="Isi dokumen">
        <div class="legal-panel">
            <div class="legal-scroll" tabindex="0" data-legal-scroll aria-label="{{ $title }}, isi dokumen. Gunakan tombol panah untuk menggulir.">
                <p class="legal-lead-inline">{{ $lead }}</p>
                <article class="legal-article" data-legal-article>
                    {{ $slot }}
                </article>

                <footer class="legal-end">
                    <span class="legal-end-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>
                    <strong>Anda sudah sampai di akhir dokumen.</strong>
                    <p>Terima kasih telah membaca. Lanjutkan ke dokumen berikutnya atau kembali ke beranda.</p>
                    <div class="legal-end-actions">
                        <a class="legal-next" href="{{ $otherDocument['route'] }}">
                            <small>Baca juga</small>
                            <strong>{{ $otherDocument['label'] }} <span aria-hidden="true">→</span></strong>
                            <span>{{ $otherDocument['text'] }}</span>
                        </a>
                        <a class="legal-home" href="{{ route('home') }}"><span aria-hidden="true">←</span> Kembali ke beranda</a>
                    </div>
                </footer>
            </div>
        </div>

        {{-- Scrollbar kustom: rel, titik per bagian, dan thumb bernomor yang bisa diseret. --}}
        <div class="legal-rail" data-legal-rail aria-hidden="true">
            <div class="legal-rail-track" data-legal-track>
                <span class="legal-rail-fill"></span>
                <div class="legal-thumb" data-legal-thumb>
                    <span data-legal-thumb-index>01</span>
                    <span class="legal-thumb-bubble"><b data-legal-bubble-index>01</b><span data-legal-bubble-title>{{ reset($sections) ?: $title }}</span></span>
                </div>
            </div>
        </div>
    </section>
</main>

{{-- Daftar isi --}}
<dialog class="legal-toc" data-legal-toc aria-labelledby="legal-toc-title">
    <div class="legal-toc-head">
        <div>
            <span class="legal-eyebrow">Daftar isi</span>
            <h2 id="legal-toc-title">{{ $title }}</h2>
        </div>
        <button type="button" class="legal-toc-close" data-legal-toc-close aria-label="Tutup daftar isi">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <label class="legal-toc-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
        <span class="legal-visually-hidden">Cari bagian</span>
        <input type="search" placeholder="Cari bagian…" autocomplete="off" data-legal-toc-search>
    </label>

    <ol class="legal-toc-list" data-legal-toc-list>
        @foreach($sections as $anchor => $label)
            <li>
                <a href="#{{ $anchor }}" data-legal-toc-link="{{ $anchor }}" style="--i:{{ $loop->index }}">
                    <span class="legal-toc-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="legal-toc-label">{{ $label }}</span>
                    <span class="legal-toc-state" aria-hidden="true"></span>
                </a>
            </li>
        @endforeach
    </ol>
    <p class="legal-toc-empty" data-legal-toc-empty hidden>Tidak ada bagian yang cocok.</p>

    <div class="legal-toc-foot">
        <span class="legal-toc-progress"><i></i></span>
        <span><b data-legal-read-count>0</b> dari {{ $sectionCount }} bagian terbaca</span>
        <a href="{{ $otherDocument['route'] }}">{{ $otherDocument['label'] }} <span aria-hidden="true">→</span></a>
    </div>
</dialog>

{{-- Dock bawah (ponsel), selaras dengan landing page. --}}
<nav class="legal-dock" aria-label="Navigasi bawah">
    <a class="legal-dock-link" href="{{ route('home') }}">
        <span class="legal-dock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z"/></svg></span>
        <span class="legal-dock-label">Beranda</span>
    </a>
    <a class="legal-dock-link {{ $isTerms ? 'is-active' : '' }}" href="{{ route('legal.terms') }}" @if($isTerms) aria-current="page" @endif>
        <span class="legal-dock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $iconTerms }}"/></svg></span>
        <span class="legal-dock-label">Syarat</span>
    </a>
    <a class="legal-dock-link {{ $isTerms ? '' : 'is-active' }}" href="{{ route('legal.privacy') }}" @unless($isTerms) aria-current="page" @endunless>
        <span class="legal-dock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $iconPrivacy }}"/></svg></span>
        <span class="legal-dock-label">Privasi</span>
    </a>
    <button type="button" class="legal-dock-link legal-dock-toc" data-legal-toc-open aria-haspopup="dialog">
        <span class="legal-dock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg><b data-legal-dock-index>01</b></span>
        <span class="legal-dock-label">Daftar isi</span>
    </button>
</nav>
</body>
</html>
