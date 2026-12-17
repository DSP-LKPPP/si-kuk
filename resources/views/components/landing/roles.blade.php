@use('App\Support\RespondentType')

@php
    /*
     * Lima jenis pengisi kuesioner (App\Support\RespondentType).
     * Aspek mengikuti ringkasan laporan per responden di dashboard admin.
     */
    $roles = [
        [
            'key' => RespondentType::PESERTA,
            'tagline' => 'Pengalaman mengikuti ujian',
            'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0',
            'title' => 'Ceritakan pengalaman Anda mengikuti ujian.',
            'text' => 'Sebagai peserta, penilaian Anda menunjukkan bagaimana ujian benar-benar dirasakan, dari informasi awal hingga suasana di lokasi.',
            'aspects' => ['Pelaksanaan ujian', 'Pengawas ujian', 'Sarana & lokasi', 'Kendala yang dialami'],
        ],
        [
            'key' => RespondentType::PENGAWAS,
            'tagline' => 'Kondisi ruang ujian',
            'icon' => 'M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Zm9.5 2.8a2.8 2.8 0 1 0 0-5.6 2.8 2.8 0 0 0 0 5.6Z',
            'title' => 'Laporkan kondisi ruang ujian apa adanya.',
            'text' => 'Pengawas menilai kesiapan dan ketertiban ujian dari dalam ruangan, termasuk kendala yang perlu segera ditangani.',
            'aspects' => ['Kesiapan TUK', 'Ketertiban ujian', 'Kehadiran peserta', 'Penanganan kendala'],
        ],
        [
            'key' => RespondentType::PELAKSANA,
            'tagline' => 'Penyelenggaraan di lokasi',
            'icon' => 'M4 20V9l8-5 8 5v11M9 20v-6h6v6',
            'title' => 'Evaluasi penyelenggaraan dari balik layar.',
            'text' => 'Penyelenggara (PUK) menilai kesiapan sarana dan koordinasi pelaksanaan uji kompetensi di lokasi.',
            'aspects' => ['Kesiapan sarana', 'Koordinasi pelaksanaan', 'Kendala yang dilaporkan'],
        ],
        [
            'key' => RespondentType::ASESOR,
            'tagline' => 'Kualitas asesmen',
            'icon' => 'M9 3.5h6l1 2.5h2.5V20.5h-13V6H8l1-2.5Zm-.4 10 2.4 2.4 4.6-4.6',
            'title' => 'Nilai kualitas ujian dari sisi asesmen.',
            'text' => 'Asesor kompetensi menilai jalannya ujian, kelayakan sarana, dan kesesuaian materi uji dengan skema.',
            'aspects' => ['Pelaksanaan ujian', 'Sarana & prasarana', 'Materi Uji Kompetensi', 'Self declare asesor'],
        ],
        [
            'key' => RespondentType::TIM_LAYANAN,
            'tagline' => 'Layanan dari hulu ke hilir',
            'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-5a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM5.6 5.6l3.6 3.6m5.6 5.6 3.6 3.6m0-12.8-3.6 3.6m-5.6 5.6-3.6 3.6',
            'title' => 'Lihat keseluruhan layanan dari hulu ke hilir.',
            'text' => 'Tim Layanan LKPP menilai rangkaian layanan secara utuh, mulai dari pendaftaran hingga kinerja asesor dan pengawas.',
            'aspects' => ['Pendaftaran', 'Pelaksanaan ujian', 'Materi Uji Kompetensi', 'Asesor & pengawas'],
        ],
    ];


    /* Ikon aplikasi generik untuk dock & Launchpad pada layar laptop tiruan. */
    $apps = [
        'berkas' => ['label' => 'Berkas', 'from' => '#60a5fa', 'to' => '#1d4ed8', 'path' => 'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z'],
        'launchpad' => ['label' => 'Launchpad', 'from' => '#cbd5e1', 'to' => '#64748b', 'path' => 'M5 5h3v3H5zm5.5 0h3v3h-3zM16 5h3v3h-3zM5 10.5h3v3H5zm5.5 0h3v3h-3zm5.5 0h3v3h-3zM5 16h3v3H5zm5.5 0h3v3h-3zM16 16h3v3h-3z'],
        'peramban' => ['label' => 'Peramban', 'from' => '#7dd3fc', 'to' => '#2563eb', 'path' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm3.5-12.5-2 5-5 2 2-5 5-2Z'],
        'portal' => ['label' => 'Portal KUK', 'from' => '#3b82f6', 'to' => '#0d3c9e', 'text' => 'K'],
        'pesan' => ['label' => 'Pesan', 'from' => '#86efac', 'to' => '#16a34a', 'path' => 'M4 5h16v11H9l-5 4V5Z'],
        'kalender' => ['label' => 'Kalender', 'from' => '#fda4af', 'to' => '#e11d48', 'path' => 'M4 6h16v14H4zM4 10h16M8 3v4m8-4v4'],
        'catatan' => ['label' => 'Catatan', 'from' => '#fde68a', 'to' => '#d97706', 'path' => 'M6 4h12v16H6zM9 9h6m-6 4h6m-6 4h3'],
        'foto' => ['label' => 'Foto', 'from' => '#f9a8d4', 'to' => '#9333ea', 'path' => 'M4 7h4l2-2h4l2 2h4v12H4zm8 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
        'musik' => ['label' => 'Musik', 'from' => '#fca5a5', 'to' => '#be123c', 'path' => 'M9 18V6l10-2v12M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm10-2a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z'],
        'peta' => ['label' => 'Peta', 'from' => '#6ee7b7', 'to' => '#0d9488', 'path' => 'M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2Zm0 0v14m6-12v14'],
        'kalkulator' => ['label' => 'Kalkulator', 'from' => '#fdba74', 'to' => '#ea580c', 'path' => 'M6 3h12v18H6zM9 7h6M9 12h.01M12 12h.01M15 12h.01M9 16h.01M12 16h.01M15 16h.01'],
        'pengaturan' => ['label' => 'Pengaturan', 'from' => '#d1d5db', 'to' => '#4b5563', 'path' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm0-12v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1'],
        'sampah' => ['label' => 'Sampah', 'from' => '#f3f4f6', 'to' => '#9ca3af', 'path' => 'M5 7h14M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3'],
    ];

    $dockApps = ['berkas', 'launchpad', 'peramban', 'portal', 'pesan', 'kalender', 'catatan', 'pengaturan'];
    $launchpadApps = ['portal', 'peramban', 'pesan', 'kalender', 'catatan', 'foto', 'musik', 'peta', 'kalkulator', 'pengaturan'];
    $host = request()->getHost();
@endphp

<section class="landing-roles" id="peran" data-roles>
    <div class="landing-shell">
        <div class="roles-intro roles-head">
            <span class="landing-eyebrow">Satu platform, lima peran</span>
            <h2>Satu ujian, dinilai dari <em>lima sudut pandang.</em></h2>
            <p>Setiap pihak yang terlibat dalam uji kompetensi mengisi kuesioner sesuai perannya. Setelah masuk, Anda hanya melihat kuesioner untuk peran Anda.</p>
        </div>

        <div class="roles-body" data-roles-body>
            <div class="roles-switch-wrap">
                <div class="roles-switch" role="tablist" aria-label="Pilih peran pengisi kuesioner" aria-orientation="horizontal" data-roles-switch>
                    <span class="roles-switch-indicator" aria-hidden="true"></span>
                    @foreach($roles as $index => $role)
                        <button type="button" class="roles-tab{{ $index === 0 ? ' is-active' : '' }}" role="tab" id="roles-tab-{{ $role['key'] }}" aria-controls="roles-panel-{{ $role['key'] }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" tabindex="{{ $index === 0 ? '0' : '-1' }}" data-roles-tab>
                            <span class="roles-tab-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $role['icon'] }}"/></svg></span>
                            <span class="roles-tab-copy"><span class="roles-tab-name">{{ RespondentType::label($role['key']) }}</span><small>{{ $role['tagline'] }}</small></span>
                            <span class="roles-tab-arrow" aria-hidden="true">→</span>
                            <span class="roles-tab-progress" aria-hidden="true"></span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Perangkat tiruan (full CSS): laptop di desktop, tablet di layar sedang, ponsel di layar kecil.
                 Halaman di dalam peramban adalah panel tab; bagian lain dekoratif. --}}
            <div class="roles-device" data-roles-device data-roles-swipe>
                <div class="mac">
                    <div class="mac-lid">
                        <div class="mac-screen" data-mac-screen>
                            <div class="mac-wallpaper" aria-hidden="true"></div>

                            <div class="mac-menubar" aria-hidden="true">
                                <span class="mac-menubar-left">
                                    <svg class="mac-logo" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z"/></svg>
                                    <b>Peramban</b><span>Berkas</span><span>Edit</span><span>Tampilan</span><span>Riwayat</span><span class="mac-menu-extra">Jendela</span><span class="mac-menu-extra">Bantuan</span>
                                </span>
                                <span class="mac-menubar-right">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01"/></svg>
                                    <span class="mac-battery"><i></i></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                                    <span data-mac-clock>Rab 17 Des 09.41</span>
                                </span>
                            </div>

                            {{-- Status bar, Dynamic Island & garis home: hanya untuk bingkai tablet/ponsel. --}}
                            <div class="dev-statusbar" aria-hidden="true">
                                <span class="dev-time" data-dev-time>09.41</span>
                                <span class="dev-status-icons">
                                    <svg class="dev-signal" viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01"/></svg>
                                    <span class="mac-battery"><i></i></span>
                                </span>
                            </div>
                            <span class="dev-island" aria-hidden="true"></span>

                            <div class="mac-window" data-mac-window>
                                <div class="mac-toolbar" aria-hidden="true">
                                    <span class="mac-lights"><i></i><i></i><i></i></span>
                                    <span class="mac-nav"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 6-6 6 6 6"/></svg><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg></span>
                                    <span class="mac-address">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                        <span class="mac-url"><span data-mac-url data-host="{{ $host }}">{{ $host }}/kuesioner/{{ $roles[0]['key'] }}</span><i class="mac-caret"></i></span>
                                    </span>
                                    <span class="mac-actions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-4-8 4-4 4 4M5 13v7h14v-7"/></svg><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
                                    <span class="mac-loading" data-mac-loading></span>
                                </div>

                                <div class="mac-viewport">
                                    <div class="mac-site-header" aria-hidden="true">
                                        <span class="mac-site-brand"><i>LKPP</i>Kuesioner LKPP</span>
                                        <span class="mac-site-nav"><span>Beranda</span><span class="is-current">Peran</span><span>Privasi</span></span>
                                    </div>

                                    <div class="mac-pages">
                                        @foreach($roles as $index => $role)
                                            <div class="mac-page{{ $index === 0 ? ' is-active' : '' }}" role="tabpanel" id="roles-panel-{{ $role['key'] }}" aria-labelledby="roles-tab-{{ $role['key'] }}" data-roles-panel data-mac-page @if($index !== 0) aria-hidden="true" inert @endif>
                                                <div class="mac-page-copy">
                                                    <span class="mac-role-badge"><i aria-hidden="true"></i>{{ RespondentType::FORM_LABELS[$role['key']] }}</span>
                                                    <h3>{{ $role['title'] }}</h3>
                                                    <p>{{ $role['text'] }}</p>
                                                    <span class="mac-aspects-title">Yang dinilai</span>
                                                    <ul class="mac-aspects">
                                                        @foreach($role['aspects'] as $aspect)
                                                            <li style="--i:{{ $loop->index }}" data-mac-aspect><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $aspect }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                                <div class="mac-page-visual" aria-hidden="true">
                                                    <div class="mac-hero-tile">
                                                        <span class="mac-hero-rings"><i></i><i></i></span>
                                                        <span class="mac-hero-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $role['icon'] }}"/></svg></span>
                                                        <b>{{ RespondentType::label($role['key']) }}</b>
                                                        <small>{{ $role['tagline'] }}</small>
                                                        <span class="mac-perspectives">
                                                            @foreach($roles as $other)
                                                                <i class="{{ $other['key'] === $role['key'] ? 'is-current' : '' }}" style="--i:{{ $loop->index }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $other['icon'] }}"/></svg></i>
                                                            @endforeach
                                                        </span>
                                                        <span class="mac-perspective-count">Sudut pandang {{ $index + 1 }} dari {{ count($roles) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="mac-launchpad" aria-hidden="true" data-mac-launchpad>
                                <span class="mac-launchpad-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>Cari</span>
                                <div class="mac-launchpad-grid">
                                    @foreach($launchpadApps as $appKey)
                                        @php($app = $apps[$appKey])
                                        <span class="mac-app" style="--i:{{ $loop->index }}" @if($appKey === 'portal') data-mac-portal-app @endif>
                                            <span class="mac-app-icon" style="--from:{{ $app['from'] }};--to:{{ $app['to'] }}">@isset($app['text'])<b>{{ $app['text'] }}</b>@else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $app['path'] }}"/></svg>@endisset</span>
                                            <small>{{ $app['label'] }}</small>
                                        </span>
                                    @endforeach
                                </div>
                                <span class="mac-launchpad-dots"><i class="is-current"></i><i></i></span>
                            </div>

                            <div class="mac-dock" aria-hidden="true">
                                @foreach($dockApps as $appKey)
                                    @php($app = $apps[$appKey])
                                    <span class="mac-dock-item{{ $appKey === 'berkas' ? ' is-running' : '' }}" data-dock-app="{{ $appKey }}">
                                        <span class="mac-app-icon" style="--from:{{ $app['from'] }};--to:{{ $app['to'] }}">@isset($app['text'])<b>{{ $app['text'] }}</b>@else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $app['path'] }}"/></svg>@endisset</span>
                                    </span>
                                @endforeach
                                <span class="mac-dock-divider"></span>
                                <span class="mac-dock-item"><span class="mac-app-icon" style="--from:{{ $apps['sampah']['from'] }};--to:{{ $apps['sampah']['to'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $apps['sampah']['path'] }}"/></svg></span></span>
                            </div>

                            <span class="mac-notch" aria-hidden="true"><i></i></span>
                            <span class="dev-home-indicator" aria-hidden="true"></span>
                            <span class="mac-glare" aria-hidden="true"></span>
                        </div>
                    </div>
                    <div class="mac-base" aria-hidden="true"><span></span></div>
                    <div class="mac-shadow" aria-hidden="true"></div>
                </div>
            </div>

            {{-- Kursor demo ala video tutorial; di tablet/ponsel berubah menjadi sentuhan jari. --}}
            <span class="roles-cursor" data-roles-cursor aria-hidden="true">
                <i class="roles-cursor-ripple"></i>
                <i class="roles-touch"></i>
                <svg viewBox="0 0 24 28"><path d="M3 2.5v19.2l5-4.6 3.1 7.3 3.4-1.4-3.1-7.2h6.9L3 2.5Z" fill="#111827" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>
            </span>
        </div>
    </div>
</section>
