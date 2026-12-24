<section class="landing-hero landing-shell" data-hero-laptop-stage>
    <div class="hero-scene">
        <div class="hero-copy reveal-item" data-hero-copy>
            <div class="landing-kicker"><span class="kicker-spark">✳</span> PLATFORM KUESIONER DIGITAL LKPP</div>
            <h1>Suara Anda membantu <span>layanan terus bertumbuh.</span></h1>
            <p class="hero-lead">Satu ruang sederhana untuk memberi masukan, mengevaluasi kegiatan, dan membantu layanan publik menjadi lebih baik, tanpa proses yang berbelit.</p>
            <div class="hero-conversion">
                <div class="hero-actions">
                    <a href="{{ route('portal.auth.google') }}" class="landing-btn landing-btn-primary">Masuk dengan Google <span aria-hidden="true">↗</span></a>
                    <a href="{{ route('portal.register') }}" class="landing-btn landing-btn-light">Buat akun baru <span aria-hidden="true">→</span></a>
                </div>
                <div class="hero-trust"><span class="trust-avatars" aria-hidden="true"><i class="trust-badge is-fast" title="Singkat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13.5" r="7.5"/><path d="M12 9.5v4l2.5 1.5M9.5 2.5h5M12 2.5V6"/></svg></i><i class="trust-badge is-focus" title="Terarah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r=".6" fill="currentColor"/></svg></i><i class="trust-badge is-meaning" title="Bermakna"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5 13.9 9l5.6 1.9-5.6 1.9L12 18.5l-1.9-5.7L4.5 10.9 10.1 9 12 3.5Z"/><path d="M19 16.5v3M17.5 18h3"/></svg></i></span><span class="trust-copy"><strong>Singkat, terarah, dan bermakna.</strong><br><span>Masukan Anda menjadi bagian dari evaluasi.</span></span></div>
            </div>
        </div>
        <div class="hero-followup-copy" data-hero-followup aria-hidden="true" inert>
            <span class="landing-eyebrow">Langkah berikutnya</span>
            <h2>Dari suara Anda, lahir layanan yang lebih baik.</h2>
            <p>Satu masukan dapat menjadi langkah nyata untuk terus bertumbuh.</p>
        </div>
        <div class="hero-product" role="group" aria-label="Demo interaktif kuesioner pada perangkat Anda">
            @php
                /*
                 * Manfaat bagi pengisi ("Yang Anda dapatkan") yang tampil bergiliran di sekitar laptop, masing-masing di tempat
                 * berbeda (diatur landing-hero-floats.js). Semua sesuai fitur yang benar-benar ada.
                 * Bila kelak ada testimoni asli dari pengguna (atas izin), cukup ganti isi daftar ini.
                 */
                $heroVoices = [
                    ['text' => 'Masuk cukup dengan akun Google, tanpa perlu mengingat kata sandi baru.', 'feature' => 'Login sekali klik'],
                    ['text' => 'Setelah masuk, Anda hanya melihat kuesioner yang memang untuk peran Anda.', 'feature' => 'Sesuai peran'],
                    ['text' => 'Jawaban yang dijanjikan rahasia tidak dapat dilihat pengawas maupun penyelenggara.', 'feature' => 'Privasi terjaga'],
                    ['text' => 'Tenggat setiap kuesioner terlihat jelas, jadi Anda bisa mengatur waktu dengan tenang.', 'feature' => 'Tenggat transparan'],
                    ['text' => 'Riwayat pengisian tersimpan rapi, Anda tahu kuesioner mana yang sudah selesai.', 'feature' => 'Riwayat lengkap'],
                    ['text' => 'Tampilan sederhana dengan mode terang dan gelap, nyaman diisi kapan saja.', 'feature' => 'Nyaman di mata'],
                ];

                /*
                 * Tablet & ponsel: tidak ada ruang di samping perangkat, jadi pesan tampil di satu
                 * strip di bawah frame (landing-hero-ticker.js): dua popup sekali tampil, lalu
                 * teks berjalan berisi manfaat yang sama dengan kartu desktop.
                 */
                $heroTickerPopups = [
                    ['icon' => 'mint', 'title' => 'Giliran Anda', 'text' => 'Coba jawab demo singkat di atas'],
                    ['icon' => 'blue', 'title' => 'Jawaban tetap rahasia', 'text' => 'Tidak ditampilkan ke pengawas ujian'],
                ];
                $heroTickerItems = [
                    ['title' => 'Login sekali klik', 'text' => 'Masuk dengan akun Google'],
                    ['title' => 'Sesuai peran', 'text' => 'Hanya kuesioner untuk peran Anda'],
                    ['title' => 'Privasi terjaga', 'text' => 'Jawaban rahasia tidak dilihat pengawas'],
                    ['title' => 'Masukan yang berarti', 'text' => 'Setiap jawaban jadi bahan evaluasi'],
                    ['title' => 'Tenggat transparan', 'text' => 'Atur waktu dengan tenang'],
                    ['title' => 'Riwayat lengkap', 'text' => 'Tahu mana yang sudah selesai'],
                    ['title' => 'Bisa dari perangkat apa saja', 'text' => 'Laptop, tablet, atau ponsel'],
                    ['title' => 'Nyaman di mata', 'text' => 'Mode terang dan gelap'],
                ];
            @endphp
            <div class="hero-voices" aria-hidden="true" data-hero-voices>
                @foreach($heroVoices as $voice)
                    <div class="hero-voice" data-hero-voice>
                        <span class="voice-tag"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.8 2.7 5.5 6.1.9-4.4 4.3 1 6-5.4-2.8-5.4 2.8 1-6-4.4-4.3 6.1-.9L12 2.8Z"/></svg>Yang Anda dapatkan</span>
                        <strong class="voice-title">{{ $voice['feature'] }}</strong>
                        <p class="voice-text">{{ $voice['text'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="laptop-scene">
                <div class="product-glow"></div>
                <div class="hero-orbit orbit-one"></div>
                <div class="hero-orbit orbit-two"></div>
                <div class="device-body">
                    <div class="device-lid" data-laptop-lid>
                        <div class="device-screen-frame">
                            <span class="device-camera" aria-hidden="true"></span>
                            <div class="device-lid-cover" aria-hidden="true">
                                <strong>KUK</strong>
                                <span>PORTAL KUESIONER LKPP</span>
                            </div>
                            {{-- Layar perangkat: sama dengan perangkat di section Peran (laptop / tablet / ponsel). --}}
                            <div class="hero-screen">
                                <div class="hero-os" aria-hidden="true">
                                    <span class="hero-os-wallpaper"></span>
                                    <div class="hero-os-menubar">
                                        <span><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z"/></svg><b>Peramban</b><span>Berkas</span><span>Edit</span><span>Tampilan</span><span class="hero-os-extra">Riwayat</span><span class="hero-os-extra">Jendela</span></span>
                                        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01"/></svg><i class="hero-os-battery"><i></i></i><span data-hero-clock>Rab 17 Des 09.41</span></span>
                                    </div>
                                    <div class="hero-os-statusbar">
                                        <span data-hero-time>09.41</span>
                                        <span>
                                            <svg class="hero-os-signal" viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01"/></svg>
                                            <i class="hero-os-battery"><i></i></i>
                                        </span>
                                    </div>
                                    <span class="hero-os-notch"><i></i></span>
                                    <span class="hero-os-island"></span>
                                    <div class="hero-os-dock">
                                        <span class="mac-app-icon" style="--from:#60a5fa;--to:#1d4ed8"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg></span>
                                        <span class="mac-app-icon" style="--from:#7dd3fc;--to:#2563eb"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm3.5-12.5-2 5-5 2 2-5 5-2Z"/></svg></span>
                                        <span class="mac-app-icon is-running" style="--from:#3b82f6;--to:#0d3c9e"><b>K</b></span>
                                        <span class="mac-app-icon" style="--from:#86efac;--to:#16a34a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-5 4V5Z"/></svg></span>
                                        <span class="mac-app-icon" style="--from:#fda4af;--to:#e11d48"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v14H4zM4 10h16M8 3v4m8-4v4"/></svg></span>
                                        <span class="mac-app-icon" style="--from:#d1d5db;--to:#4b5563"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm0-12v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1"/></svg></span>
                                    </div>
                                    <span class="hero-os-home"></span>
                                </div>
                                <div class="mock-window" aria-hidden="true" inert>
                                    <div class="mock-window-bar"><div class="window-dots"><i></i><i></i><i></i></div><span>Portal KUK <b>•</b> Pratinjau</span><span class="mock-lock">⌑ Aman</span></div>
                                    <div class="mock-content" id="mockFormPreview" aria-hidden="true" inert>
                                        <div class="mock-kicker"><span class="mock-brand-mark">K</span><span>UJI KOMPETENSI <small>KUESIONER EVALUASI</small></span><span class="mock-step">01 / 03</span></div>
                                        <div class="mock-progress"><span></span></div>
                                        <h3 id="mockQuestionTitle" tabindex="-1" aria-live="polite">Bagaimana pengalaman Anda selama kegiatan?</h3>
                                        <p id="mockQuestionDesc">Pilih jawaban yang paling sesuai dengan pengalaman Anda.</p>
                                        <div class="mock-answers" id="mockAnswers">
                                            <button type="button" class="mock-answer selected" data-answer="Sangat baik" aria-pressed="true"><span class="answer-radio"></span> Sangat baik <span class="answer-check" aria-hidden="true">✓</span></button>
                                            <button type="button" class="mock-answer" data-answer="Baik" aria-pressed="false"><span class="answer-radio"></span> Baik <span class="answer-check" aria-hidden="true">✓</span></button>
                                            <button type="button" class="mock-answer" data-answer="Cukup" aria-pressed="false"><span class="answer-radio"></span> Cukup <span class="answer-check" aria-hidden="true">✓</span></button>
                                        </div>
                                        <div class="mock-submit-row"><span><span class="mock-secure-dot"></span> Demo interaktif</span><div class="mock-submit-actions"><button type="button" class="mock-repeat" id="mockRepeat" hidden>Ulangi <span aria-hidden="true">↻</span></button><button type="button" id="mockNext">Lanjut <span aria-hidden="true">→</span></button></div></div>
                                    </div>
                                    <div class="mock-scroll-summary" id="mockScrollSummary" aria-hidden="true" inert>
                                        <span class="summary-success-mark" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </span>
                                        <span class="summary-eyebrow">DEMO SELESAI</span>
                                        <h3 id="mockSuccessTitle" tabindex="-1">Terima kasih sudah mencoba.</h3>
                                        <p>Begitulah masukan membantu layanan terus berkembang.</p>
                                        <div class="summary-progress"><span></span></div>
                                        <div class="summary-metrics"><span><strong>03</strong><small>Pertanyaan demo</small></span><span><strong>0</strong><small>Data dikirim</small></span></div>
                                        <div class="summary-bars" aria-hidden="true"><i style="--bar-height:18px;--bar-delay:40ms"></i><i style="--bar-height:27px;--bar-delay:90ms"></i><i style="--bar-height:21px;--bar-delay:140ms"></i><i style="--bar-height:35px;--bar-delay:190ms"></i><i style="--bar-height:25px;--bar-delay:240ms"></i><i style="--bar-height:31px;--bar-delay:290ms"></i><i style="--bar-height:38px;--bar-delay:340ms"></i></div>
                                        <button type="button" class="summary-reset" id="mockResetSuccess">Coba lagi <span aria-hidden="true">↻</span></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="device-hinge" aria-hidden="true"></div>
                    <div class="device-base" aria-hidden="true"></div>
                    <p class="mock-product-caption">Ini hanya demo; jawaban Anda tidak dikirim atau disimpan.</p>
                    <div class="hero-ticker" data-hero-ticker aria-hidden="true">
                        @foreach($heroTickerPopups as $popup)
                            <div class="ticker-popup" data-ticker-popup>
                                <span class="chip-icon {{ $popup['icon'] }}">
                                    @if($popup['icon'] === 'blue')
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                    @else
                                        ✦
                                    @endif
                                </span>
                                <span><strong>{{ $popup['title'] }}</strong><small>{{ $popup['text'] }}</small></span>
                            </div>
                        @endforeach
                        <div class="ticker-viewport" data-ticker-viewport>
                            <div class="ticker-track" data-ticker-track>
                                @foreach([false, true] as $isCopy)
                                    <ul class="ticker-list" @if($isCopy) data-ticker-copy @endif>
                                        @foreach($heroTickerItems as $item)
                                            <li class="ticker-item"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.8 2.7 5.5 6.1.9-4.4 4.3 1 6-5.4-2.8-5.4 2.8 1-6-4.4-4.3 6.1-.9L12 2.8Z"/></svg><strong>{{ $item['title'] }}</strong><span>{{ $item['text'] }}</span></li>
                                        @endforeach
                                    </ul>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{--
                Kartu melayang di sekitar laptop dan berganti mengikuti tahap demo
                (data-demo-stage pada .hero-product): sebelum mengisi tampil ajakan, makna jawaban,
                kerahasiaan & perangkat; saat mengisi semua disembunyikan; setelah dikirim tampil dampak masukan.
                data-float-slot = tempat kartu (lihat daftar slot di landing-hero-floats.js).
            --}}
            <div class="float-chip chip-ask" data-float-chip data-float-slot="corner-top-left"><span class="chip-icon mint">✦</span><span><strong>Giliran Anda</strong><small>Coba jawab demo singkat ini</small></span></div>
            <div class="float-chip chip-meaning" data-float-chip data-float-slot="right-upper"><span class="chip-icon violet">↗</span><span><strong>Masukan yang berarti</strong><small>Setiap jawaban jadi bahan evaluasi</small></span></div>
            <div class="float-chip chip-privacy" data-float-chip data-float-slot="left-lower"><span class="chip-icon blue"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span><span><strong>Jawaban tetap rahasia</strong><small>Tidak ditampilkan ke pengawas ujian</small></span></div>
            <div class="float-chip chip-device" data-float-chip data-float-slot="corner-bottom-right"><span class="chip-icon amber"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="14" height="10" rx="1.5"/><path d="M1 17h16"/><rect x="17" y="8" width="6" height="12" rx="1.5"/></svg></span><span><strong>Bisa dari perangkat apa saja</strong><small>Laptop, tablet, atau ponsel</small></span></div>
            <div class="float-chip chip-impact" data-float-impact data-float-slot="left-lower">
                <span class="chip-icon blue" aria-hidden="true">✓</span>
                <span>
                    <strong>Dari masukan menjadi perbaikan</strong>
                    <span class="impact-flow"><i>Anda mengisi</i><i>Dievaluasi</i><i>Kegiatan berikutnya lebih baik</i></span>
                </span>
            </div>
        </div>
    </div>
</section>
