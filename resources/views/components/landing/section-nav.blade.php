@props(['variant' => 'top', 'baseUrl' => ''])

@php
    /*
     * Navigasi antar-section landing page.
     * variant="top": pill di top navigation (desktop).
     * variant="bottom": bottom navigation melayang ala launcher (layar sempit).
     */
    $sections = [
        ['target' => 'top', 'label' => 'Beranda', 'path' => 'M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z', 'bottomOnly' => true],
        ['target' => 'cara-kerja', 'label' => 'Cara kerja', 'path' => 'M4 6h10M4 12h16M4 18h7m9-12-3 3-1.5-1.5'],
        ['target' => 'peran', 'label' => 'Peran', 'path' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-6 10a6 6 0 0 1 12 0m1-17.9a4 4 0 0 1 0 7.8m5 10.1a6 6 0 0 0-3.5-5.4'],
        ['target' => 'privasi', 'label' => 'Privasi', 'path' => 'M12 3 19 6v5.5c0 4.6-3 8.1-7 9.5-4-1.4-7-4.9-7-9.5V6l7-3Zm-3 9 2 2 4-4'],
        ['target' => 'faq', 'label' => 'FAQ', 'path' => 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m.1 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z'],
    ];

    if ($variant === 'top') {
        $sections = array_values(array_filter($sections, fn (array $section): bool => empty($section['bottomOnly'])));
    }
@endphp

@if($variant === 'top')
    <nav class="desktop-nav guest-nav" aria-label="Navigasi landing page" data-section-nav>
        <span class="guest-nav-indicator" aria-hidden="true"></span>
        @foreach($sections as $section)
            <a class="nav-link" href="{{ $baseUrl }}#{{ $section['target'] }}" data-section-link="{{ $section['target'] }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $section['path'] }}"/></svg>
                {{ $section['label'] }}
            </a>
        @endforeach
    </nav>
@else
    <nav class="landing-dock" aria-label="Navigasi bawah landing page" data-section-nav data-landing-dock>
        @foreach($sections as $section)
            <a class="dock-link{{ $loop->first ? ' is-active' : '' }}" href="#{{ $section['target'] }}" data-section-link="{{ $section['target'] }}" @if($loop->first) aria-current="true" @endif>
                <span class="dock-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $section['path'] }}"/></svg></span>
                <span class="dock-label">{{ $section['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
