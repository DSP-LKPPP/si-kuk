@props(['action' => 'login', 'minimal' => false])

{{--
    Top navigation halaman autentikasi, sama dengan landing page.
    action="login": tombol Masuk; action="home": tombol Beranda (halaman yang sudah bagian dari proses masuk).
    minimal: hanya logo dan pemilih tema, untuk akun yang sudah masuk tetapi wajib menyelesaikan satu langkah.
--}}
@vite(['resources/css/auth-nav.css', 'resources/js/auth-nav.js'])

<header class="topbar landing-topbar auth-topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="Kuesioner LKPP">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
        </a>
        @unless($minimal)
            <x-landing.section-nav variant="top" :base-url="route('home')" />
        @endunless
        <div class="header-actions guest-actions-top">
            <x-theme-menu />
            @if(! $minimal && $action === 'login')
                <a class="btn btn-primary nav-cta" href="{{ route('portal.login') }}">Masuk <span class="nav-cta-arrow" aria-hidden="true">→</span></a>
            @elseif(! $minimal)
                <a class="btn btn-primary nav-cta" href="{{ route('home') }}">Beranda</a>
            @endif
        </div>
    </div>
</header>
