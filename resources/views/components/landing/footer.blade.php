@php
    /**
     * Kanal resmi Direktorat Sertifikasi Profesi PBJ (sumber: microsite s.id/serasipbj).
     *
     * @var array<int, array{label: string, handle: string, url: string, icon: string}> $socialLinks
     */
    $socialLinks = [
        ['label' => 'Instagram', 'handle' => '@sertifikasi_pbj', 'url' => 'https://www.instagram.com/sertifikasi_pbj/', 'icon' => 'instagram'],
        ['label' => 'YouTube', 'handle' => 'Direktorat Sertifikasi Profesi', 'url' => 'https://www.youtube.com/@direktoratsertifikasiprofe9987', 'icon' => 'youtube'],
        ['label' => 'TikTok', 'handle' => '@sertifikasi_pbj', 'url' => 'https://www.tiktok.com/@sertifikasi_pbj', 'icon' => 'tiktok'],
        ['label' => 'X', 'handle' => '@Sertifikasi_PBJ', 'url' => 'https://x.com/Sertifikasi_PBJ', 'icon' => 'x'],
    ];

    $whatsappNumber = config('services.support.whatsapp_number');
    $whatsappDisplay = config('services.support.whatsapp_display');
@endphp

<footer class="landing-footer" data-footer>
    <div class="footer-glow" aria-hidden="true"></div>

    <div class="landing-shell footer-inner">
        <div class="footer-top">
            <div class="footer-brand-col footer-reveal">
                <a href="#top" class="footer-brand" aria-label="Kuesioner LKPP, kembali ke atas">
                    <span class="brand-mark">LKPP</span>
                    <span><strong>Kuesioner LKPP</strong><small>Platform Kuesioner Uji Kompetensi</small></span>
                </a>
                <p>Ruang masukan untuk evaluasi kegiatan Uji Kompetensi PBJ yang singkat, aman, dan bermakna.</p>
                <span class="footer-org"><i aria-hidden="true"></i>Direktorat Sertifikasi Profesi PBJ · LKPP</span>
            </div>

            <nav class="footer-col footer-reveal" aria-label="Jelajahi">
                <h3>Jelajahi</h3>
                <ul>
                    <li><a href="#cara-kerja">Cara kerja</a></li>
                    <li><a href="#peran">Peran pengguna</a></li>
                    <li><a href="#privasi">Privasi &amp; kepercayaan</a></li>
                    <li><a href="#faq">Pertanyaan umum</a></li>
                    <li><a href="{{ route('portal.login') }}">Masuk ke akun</a></li>
                    <li><a href="{{ route('portal.register') }}">Buat akun baru</a></li>
                </ul>
            </nav>

            <div class="footer-col footer-reveal">
                <h3>Bantuan</h3>
                <a class="footer-contact" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer">
                    <span class="footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 19.5 5.6 16A8 8 0 1 1 8.4 18.6L4.5 19.5Z"/><path d="M9.2 8.6c.2-.5.5-.5.8-.5h.5c.2 0 .4.1.5.4l.6 1.4c.1.3 0 .5-.1.7l-.4.5c.5 1 1.3 1.8 2.3 2.3l.5-.4c.2-.2.5-.2.7-.1l1.4.6c.3.1.4.3.4.5v.5c0 .3 0 .6-.5.8-.6.3-1.6.4-3-.3a8 8 0 0 1-3.5-3.5c-.7-1.4-.6-2.4-.3-3Z"/></svg>
                    </span>
                    <span><strong>WhatsApp</strong><small>{{ $whatsappDisplay }}</small></span>
                </a>
                <p class="footer-note">Tanyakan kendala akun atau pengisian kuesioner kepada tim kami.</p>
            </div>

            <div class="footer-col footer-reveal">
                <h3>Ikuti kami</h3>
                <ul class="footer-social">
                    @foreach ($socialLinks as $socialLink)
                        <li>
                            <a href="{{ $socialLink['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLink['label'] }} {{ $socialLink['handle'] }}">
                                <span class="footer-social-icon" aria-hidden="true">
                                    @switch($socialLink['icon'])
                                        @case('instagram')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/></svg>
                                            @break
                                        @case('youtube')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10.2 9.3 4.6 2.7-4.6 2.7V9.3Z" fill="currentColor"/></svg>
                                            @break
                                        @case('tiktok')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3.5v11.2a3.8 3.8 0 1 1-3.8-3.8"/><path d="M14 3.5c.4 2.6 2.2 4.4 5 4.7"/></svg>
                                            @break
                                        @default
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m4.5 4.5 15 15"/><path d="m19.5 4.5-6.2 6.8"/><path d="m10.7 13.2-6.2 6.3"/></svg>
                                    @endswitch
                                </span>
                                <span class="footer-social-copy"><strong>{{ $socialLink['label'] }}</strong><small>{{ $socialLink['handle'] }}</small></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="footer-bottom footer-reveal">
            <span>© {{ now()->year }} Kuesioner LKPP. Hak cipta dilindungi.</span>
            <nav class="footer-legal" aria-label="Dokumen hukum"><a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a><a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a></nav>
            <a href="#top" class="footer-top-link">Kembali ke atas <span aria-hidden="true">↑</span></a>
        </div>
    </div>

    <div class="footer-watermark" aria-hidden="true">KUESIONER</div>
</footer>
