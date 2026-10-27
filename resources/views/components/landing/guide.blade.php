<section class="landing-guide reveal-item" id="panduan" aria-labelledby="guideTitle" data-guide-section>
    <div class="landing-guide-shell">
        <header class="guide-heading">
            <span class="guide-eyebrow">Pusat Panduan & Dokumentasi</span>
            <h2 id="guideTitle">Tata kelola operasional <em>terstruktur & transparan.</em></h2>
            <p>Jelajahi alur pengisian instrumen, penjaminan integritas data, hingga interpretasi hasil evaluasi secara terpadu melalui modul panduan interaktif.</p>
        </header>

        <div class="guide-room" data-guide-room data-expanded="false">
            <div class="guide-wall" role="group" aria-label="Rak modul panduan operasional KUK">
                {{-- Ambient Neon Glow Rail behind books --}}
                <div class="guide-wall-ambient" aria-hidden="true"></div>

                <div class="guide-book-grid" data-guide-books>
                    {{-- Modul 01: Pengisian Instrumen --}}
                    <button class="guide-book guide-book-pengisian" type="button" data-guide-book data-guide-module="pengisian" aria-controls="guideReader" aria-pressed="false" aria-expanded="false">
                        <span class="guide-book-cover">
                            <span class="guide-book-cover-content">
                                <span class="guide-book-series">MODUL OPERASIONAL <span>01</span></span>
                                <span class="guide-book-art" aria-hidden="true">
                                    <svg viewBox="0 0 88 88" fill="none">
                                        <rect x="22" y="16" width="44" height="56" rx="8" stroke="currentColor" stroke-width="2.6"/>
                                        <path d="M32 30h24M32 40h16M32 50h24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                        <circle cx="58" cy="58" r="14" fill="currentColor" fill-opacity=".15" stroke="currentColor" stroke-width="2.4"/>
                                        <path d="m53 58 3.5 3.5 6.5-7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span class="guide-book-title">Pengisian<br>Instrumen</span>
                                <span class="guide-book-subtitle">Standar & Verifikasi Respon</span>
                                <span class="guide-book-author">DOKUMENTASI KUK · MODUL 01</span>
                            </span>
                        </span>
                    </button>

                    {{-- Modul 02: Tata Kelola Lapangan --}}
                    <button class="guide-book guide-book-tata_kelola" type="button" data-guide-book data-guide-module="tata_kelola" aria-controls="guideReader" aria-pressed="false" aria-expanded="false">
                        <span class="guide-book-cover">
                            <span class="guide-book-cover-content">
                                <span class="guide-book-series">MODUL OPERASIONAL <span>02</span></span>
                                <span class="guide-book-art" aria-hidden="true">
                                    <svg viewBox="0 0 88 88" fill="none">
                                        <path d="M44 14 66 22v20c0 14.5-9.5 25.5-22 30C31.5 67.5 22 56.5 22 42V22L44 14Z" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round"/>
                                        <path d="M35 43l6 6 13-13" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="44" cy="43" r="22" stroke="currentColor" stroke-width="1.8" stroke-dasharray="3 4" opacity=".5"/>
                                    </svg>
                                </span>
                                <span class="guide-book-title">Tata Kelola<br>& Lapangan</span>
                                <span class="guide-book-subtitle">Presensi & Pengawalan Mutu</span>
                                <span class="guide-book-author">DOKUMENTASI KUK · MODUL 02</span>
                            </span>
                        </span>
                    </button>

                    {{-- Modul 03: Analisis Mutu --}}
                    <button class="guide-book guide-book-analisis" type="button" data-guide-book data-guide-module="analisis" aria-controls="guideReader" aria-pressed="false" aria-expanded="false">
                        <span class="guide-book-cover">
                            <span class="guide-book-cover-content">
                                <span class="guide-book-series">MODUL OPERASIONAL <span>03</span></span>
                                <span class="guide-book-art" aria-hidden="true">
                                    <svg viewBox="0 0 88 88" fill="none">
                                        <rect x="18" y="18" width="52" height="52" rx="10" stroke="currentColor" stroke-width="2.6"/>
                                        <path d="M30 58V46M44 58V34M58 58V24" stroke="currentColor" stroke-width="3.6" stroke-linecap="round"/>
                                        <path d="m28 36 14-8 12 6 10-12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="64" cy="22" r="3" fill="currentColor"/>
                                    </svg>
                                </span>
                                <span class="guide-book-title">Analisis<br>& Mutu</span>
                                <span class="guide-book-subtitle">Interpretasi & Kebijakan</span>
                                <span class="guide-book-author">DOKUMENTASI KUK · MODUL 03</span>
                            </span>
                        </span>
                    </button>
                </div>

                {{-- Placeholder anchor for DOM portaling when entering fullscreen --}}
                <span id="guideReaderPlaceholder" hidden aria-hidden="true"></span>

                {{-- Interactive Reading Canvas / Modal --}}
                <article class="guide-reader" id="guideReader" data-guide-reader aria-label="Buku panduan digital" aria-hidden="true" hidden>
                    {{-- Fullscreen Mode Floating Exit Header (Visible when in Fullscreen) --}}
                    <div class="guide-fullscreen-topbar" data-fullscreen-topbar hidden>
                        <div class="fullscreen-topbar-info">
                            <span class="fullscreen-badge">MODE LAYAR PENUH</span>
                            <span class="fullscreen-title" data-fullscreen-title>Panduan KUK</span>
                        </div>
                        <div class="fullscreen-topbar-actions">
                            <button type="button" class="fullscreen-action-btn" data-fullscreen-start title="Mulai ulang dari langkah pertama">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H16v13H5.5A1.5 1.5 0 0 1 4 14.5v-10Z" stroke="currentColor" stroke-width="1.6"/><path d="M4 14.5A1.5 1.5 0 0 1 5.5 13H16M8 6h5m-5 3h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                <span>Mulai Awal</span>
                            </button>
                            <button type="button" class="fullscreen-action-btn" data-fullscreen-save title="Simpan modul ke daftar baca">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 3.5h10v13L10 13l-5 3.5v-13Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                <span data-fullscreen-save-label>Simpan Modul</span>
                            </button>
                            <button type="button" class="fullscreen-action-btn" data-fullscreen-download title="Unduh dokumen e-book HTML">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 3v9m0 0 3.5-3.5M10 12 6.5 8.5M4 13.5v2A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span>Unduh</span>
                            </button>
                            <button type="button" class="guide-exit-fullscreen-btn" data-exit-fullscreen title="Keluar mode layar penuh (Esc)">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M7 3v4H3M13 3v4h4M7 17v-4H3M13 17v-4h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Keluar Layar Penuh</span>
                            </button>
                        </div>
                    </div>

                    {{-- Reader Standard Header Controls --}}
                    <div class="guide-reader-heading">
                        <div class="guide-reader-meta">
                            <span class="guide-reader-badge" data-reader-badge>MODUL OPERASIONAL</span>
                            <span class="guide-reader-title" data-reader-title></span>
                        </div>
                        <div class="guide-reader-tools">
                            {{-- Fullscreen Toggle Button --}}
                            <button class="guide-reader-tool-btn guide-fullscreen-toggle" type="button" data-reader-fullscreen aria-pressed="false" title="Buka mode layar penuh (F / Esc)">
                                <svg class="icon-expand" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M3 7V3h4M17 7V3h-4M3 13v4h4M17 13v4h-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <svg class="icon-contract" viewBox="0 0 20 20" fill="none" aria-hidden="true" hidden>
                                    <path d="M7 3v4H3M13 3v4h4M7 17v-4H3M13 17v-4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span class="tool-label">Layar Penuh</span>
                            </button>

                            {{-- Close Reader Button --}}
                            <button class="guide-reader-close" type="button" data-reader-close aria-label="Tutup buku panduan" title="Tutup buku (Esc)">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="guide-reader-layout">
                        <div class="guide-reader-book">
                            {{-- Proportional 50-50 Open Book --}}
                            <div class="guide-open-book" data-open-book>
                                {{-- Left Page (50%): Illustration & Light Overview Text --}}
                                <section class="guide-book-page guide-book-page-art" aria-label="Ilustrasi & Ikhtisar Modul">
                                    <div class="guide-page-art-header">
                                        <span class="guide-page-edition-badge" data-page-series>MODUL OPERASIONAL</span>
                                        <span class="guide-page-read-time" data-page-time>⏱ 3 mnt baca</span>
                                    </div>

                                    <div class="guide-page-illustration" data-page-illustration>
                                        {{-- SVG Illustration: Modul 01 --}}
                                        <svg class="guide-illustration" data-illustration="pengisian" viewBox="0 0 280 220" fill="none">
                                            <defs>
                                                <linearGradient id="gradP1" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#2563eb" stop-opacity=".15"/>
                                                    <stop offset="100%" stop-color="#3b82f6" stop-opacity=".04"/>
                                                </linearGradient>
                                                <linearGradient id="gradP2" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#3b82f6"/>
                                                    <stop offset="100%" stop-color="#1d4ed8"/>
                                                </linearGradient>
                                            </defs>
                                            <ellipse cx="140" cy="204" rx="94" ry="10" fill="currentColor" opacity=".07"/>
                                            <rect x="70" y="24" width="140" height="168" rx="16" fill="url(#gradP1)" stroke="#3b82f6" stroke-width="2" stroke-opacity=".35"/>
                                            <rect x="84" y="38" width="112" height="140" rx="12" fill="#fff" class="page-art-card"/>
                                            <rect x="98" y="58" width="48" height="6" rx="3" fill="#93c5fd"/>
                                            <rect x="98" y="72" width="84" height="4" rx="2" fill="#cbd5e1"/>
                                            <rect x="98" y="84" width="70" height="4" rx="2" fill="#cbd5e1"/>
                                            <rect x="98" y="104" width="84" height="32" rx="8" fill="#eff6ff" stroke="#bfdbfe"/>
                                            <circle cx="114" cy="120" r="6" fill="#3b82f6"/>
                                            <path d="M128 120h42" stroke="#60a5fa" stroke-width="3" stroke-linecap="round"/>
                                            <circle cx="140" cy="180" r="22" fill="url(#gradP2)" filter="drop-shadow(0 6px 14px rgba(37,99,235,.35))"/>
                                            <path d="m133 180 5 5 10-10" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>

                                        {{-- SVG Illustration: Modul 02 --}}
                                        <svg class="guide-illustration" data-illustration="tata_kelola" viewBox="0 0 280 220" fill="none">
                                            <defs>
                                                <linearGradient id="gradT1" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#059669" stop-opacity=".15"/>
                                                    <stop offset="100%" stop-color="#10b981" stop-opacity=".04"/>
                                                </linearGradient>
                                                <linearGradient id="gradT2" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#10b981"/>
                                                    <stop offset="100%" stop-color="#047857"/>
                                                </linearGradient>
                                            </defs>
                                            <ellipse cx="140" cy="204" rx="94" ry="10" fill="currentColor" opacity=".07"/>
                                            <rect x="66" y="26" width="148" height="164" rx="18" fill="url(#gradT1)" stroke="#10b981" stroke-width="2" stroke-opacity=".35"/>
                                            <rect x="80" y="40" width="120" height="136" rx="12" fill="#fff" class="page-art-card"/>
                                            <circle cx="140" cy="98" r="32" fill="#ecfdf5" stroke="#a7f3d0" stroke-width="2"/>
                                            <path d="M140 76 156 84v14c0 11-7 20-16 23-9-3-16-12-16-23V84l16-8Z" fill="url(#gradT2)"/>
                                            <path d="m135 98 4 4 7-7" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            <rect x="100" y="146" width="80" height="12" rx="6" fill="#d1fae5"/>
                                            <path d="M112 152h56" stroke="#059669" stroke-width="2" stroke-linecap="round"/>
                                        </svg>

                                        {{-- SVG Illustration: Modul 03 --}}
                                        <svg class="guide-illustration" data-illustration="analisis" viewBox="0 0 280 220" fill="none">
                                            <defs>
                                                <linearGradient id="gradA1" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#6366f1" stop-opacity=".15"/>
                                                    <stop offset="100%" stop-color="#8b5cf6" stop-opacity=".04"/>
                                                </linearGradient>
                                                <linearGradient id="gradA2" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#6366f1"/>
                                                    <stop offset="100%" stop-color="#4338ca"/>
                                                </linearGradient>
                                            </defs>
                                            <ellipse cx="140" cy="204" rx="94" ry="10" fill="currentColor" opacity=".07"/>
                                            <rect x="68" y="24" width="144" height="168" rx="16" fill="url(#gradA1)" stroke="#6366f1" stroke-width="2" stroke-opacity=".35"/>
                                            <rect x="82" y="38" width="116" height="140" rx="12" fill="#fff" class="page-art-card"/>
                                            <path d="M98 132h84" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round"/>
                                            <rect x="104" y="100" width="14" height="32" rx="4" fill="#c7d2fe"/>
                                            <rect x="126" y="80" width="14" height="52" rx="4" fill="url(#gradA2)"/>
                                            <rect x="148" y="92" width="14" height="40" rx="4" fill="#a5b4fc"/>
                                            <rect x="170" y="68" width="14" height="64" rx="4" fill="#4f46e5"/>
                                            <path d="m102 88 28-14 24 9 28-22" stroke="#4338ca" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                            <circle cx="182" cy="61" r="5" fill="#4338ca"/>
                                        </svg>
                                    </div>

                                    {{-- Light Overview Text at Bottom of Left Page --}}
                                    <div class="guide-left-overview-box">
                                        <div class="overview-header">
                                            <span class="overview-dot"></span>
                                            <strong class="overview-title" data-page-summary-title>Ikhtisar Panduan</strong>
                                        </div>
                                        <p class="overview-desc" data-page-summary-sub>Panduan terstandarisasi untuk menjamin kepatuhan prosedur, keabsahan data, serta kerahasiaan respon evaluasi.</p>
                                        <div class="overview-tag">
                                            <span class="tag-icon">🏛️</span>
                                            <span>Standarisasi KUK · LKPP RI</span>
                                        </div>
                                    </div>
                                </section>

                                {{-- Right Page (50%): Full Structured Step Content --}}
                                <section class="guide-book-page guide-book-page-content" aria-live="polite">
                                    {{-- Step Progress Bar for Auto-Play --}}
                                    <div class="guide-autoplay-bar-track" aria-hidden="true">
                                        <div class="guide-autoplay-bar-fill" data-autoplay-fill></div>
                                    </div>

                                    {{-- 1. Main Module Title --}}
                                    <div class="guide-content-header">
                                        <h3 class="guide-module-headline" data-reader-module-title>Panduan Pengisian Instrumen</h3>
                                        <div class="guide-step-meta-badge">
                                            <span class="guide-page-category-badge" data-page-category>Tahapan</span>
                                            <span class="guide-page-step-indicator" data-page-indicator>Langkah 01 dari 03</span>
                                        </div>
                                    </div>

                                    {{-- 2. Step Title & Description --}}
                                    <div class="guide-page-body-scroll">
                                        <div class="guide-step-card">
                                            <h4 class="guide-step-title" data-page-title></h4>
                                            <div class="guide-page-copy" data-page-copy></div>
                                        </div>

                                        {{-- 3. Detail Step (Key Takeaways) --}}
                                        <div class="guide-page-keypoints" data-page-keypoints>
                                            <div class="keypoints-header">
                                                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13Zm0 3.5v3.5m0 2.5h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                                <span>Detail & Poin Penting Operasional</span>
                                            </div>
                                            <ul class="keypoints-list" data-keypoints-list></ul>
                                        </div>
                                    </div>

                                    {{-- 4. Bottom Controls: Auto-Play Status, Step Dots, & Prev/Next --}}
                                    <div class="guide-page-footer">
                                        <div class="guide-page-footer-top">
                                            <button type="button" class="guide-autoplay-pill" data-toggle-autoplay-pill title="Klik untuk menjeda/melanjutkan auto-play">
                                                <span class="pulse-indicator"></span>
                                                <span data-autoplay-status-text>Auto-play aktif</span>
                                            </button>
                                            <div class="guide-page-progress-dots" data-page-dots aria-label="Pilih langkah"></div>
                                            <div class="guide-page-number" data-page-number>KUK · 01</div>
                                        </div>

                                        <div class="guide-step-nav-buttons">
                                            <button class="guide-step-nav-btn prev-btn" type="button" data-page-previous aria-label="Langkah sebelumnya">
                                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m12.5 4.5-5 5.5 5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                <span>Sebelumnya</span>
                                            </button>

                                            <span class="guide-nav-step-count" data-reading-progress>01 / 03</span>

                                            <button class="guide-step-nav-btn next-btn" type="button" data-page-next aria-label="Langkah berikutnya">
                                                <span>Berikutnya</span>
                                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7.5 4.5 5 5.5-5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </section>
                            </div>
                        </div>

                        {{-- Reader Actions Sidebar --}}
                        <aside class="guide-book-actions" aria-label="Aksi modul panduan">
                            <span class="guide-actions-label">FITUR PANDUAN</span>

                            <button class="guide-action guide-action-fullscreen" type="button" data-book-fullscreen-action>
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M3 7V3h4M17 7V3h-4M3 13v4h4M17 13v4h-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span><strong>Layar Penuh</strong><small>Buka kanvas baca imersif</small></span>
                            </button>

                            <button class="guide-action guide-action-primary" type="button" data-book-start>
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H16v13H5.5A1.5 1.5 0 0 1 4 14.5v-10Z" stroke="currentColor" stroke-width="1.6"/>
                                    <path d="M4 14.5A1.5 1.5 0 0 1 5.5 13H16M8 6h5m-5 3h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                </svg>
                                <span><strong>Mulai Awal</strong><small>Kembali ke langkah 01</small></span>
                            </button>

                            <button class="guide-action" type="button" data-book-preview aria-pressed="true">
                                <svg data-preview-play viewBox="0 0 20 20" fill="none" aria-hidden="true" hidden><path d="m7.5 5 7 5-7 5V5Z" fill="currentColor" stroke="currentColor" stroke-linejoin="round"/></svg>
                                <svg data-preview-pause viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7 5v10m6-10v10" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                                <span><strong data-preview-label>Pause</strong><small data-preview-description>Jeda putar otomatis</small></span>
                            </button>

                            <button class="guide-action guide-action-save" type="button" data-book-save aria-pressed="false">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 3.5h10v13L10 13l-5 3.5v-13Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                <span><strong data-save-label>Simpan modul</strong><small data-save-description>Tandai untuk dibaca nanti</small></span>
                            </button>

                            <button class="guide-action guide-download" type="button" data-book-download>
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 3v9m0 0 3.5-3.5M10 12 6.5 8.5M4 13.5v2A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span><strong>Unduh Dokumen</strong><small>Simpan e-book HTML / PDF</small></span>
                            </button>

                            <p class="guide-action-status" data-action-status role="status" aria-live="polite"></p>
                        </aside>
                    </div>

                    {{-- Fullscreen Mode Bottom Module Switcher & Keyboard Shortcut Dock --}}
                    <div class="guide-fullscreen-dock" data-fullscreen-dock hidden>
                        <div class="fullscreen-module-pills" role="group" aria-label="Ganti modul cepat layar penuh">
                            <button type="button" class="fullscreen-module-pill" data-fullscreen-select="pengisian" aria-pressed="false">
                                <span class="switcher-dot dot-pengisian"></span>
                                <span>01 · Pengisian Instrumen</span>
                            </button>
                            <button type="button" class="fullscreen-module-pill" data-fullscreen-select="tata_kelola" aria-pressed="false">
                                <span class="switcher-dot dot-tata_kelola"></span>
                                <span>02 · Tata Kelola & Validasi</span>
                            </button>
                            <button type="button" class="fullscreen-module-pill" data-fullscreen-select="analisis" aria-pressed="false">
                                <span class="switcher-dot dot-analisis"></span>
                                <span>03 · Analisis & Mutu</span>
                            </button>
                        </div>
                        <div class="fullscreen-keyboard-hint">
                            <span class="hint-key">←</span>
                            <span class="hint-key">→</span>
                            <span class="hint-text">Langkah</span>
                            <span class="hint-sep">·</span>
                            <span class="hint-key">Spasi</span>
                            <span class="hint-text">Jeda/Lanjut</span>
                            <span class="hint-sep">·</span>
                            <span class="hint-key">Esc</span>
                            <span class="hint-text">Keluar</span>
                        </div>
                    </div>
                </article>
            </div>

            <p class="guide-room-prompt" data-guide-prompt>Klik salah satu buku di atas atau pilih modul di bawah untuk membuka panduan interaktif.</p>

            {{-- Quick Module Switcher Tabs --}}
            <div class="guide-role-switcher" role="group" aria-label="Pilih modul panduan operasional">
                <button type="button" aria-controls="guideReader" aria-pressed="false" data-guide-select="pengisian">
                    <span class="switcher-dot dot-pengisian"></span>
                    <span>Pengisian Instrumen</span>
                </button>
                <button type="button" aria-controls="guideReader" aria-pressed="false" data-guide-select="tata_kelola">
                    <span class="switcher-dot dot-tata_kelola"></span>
                    <span>Tata Kelola & Validasi</span>
                </button>
                <button type="button" aria-controls="guideReader" aria-pressed="false" data-guide-select="analisis">
                    <span class="switcher-dot dot-analisis"></span>
                    <span>Analisis & Mutu</span>
                </button>
            </div>
        </div>
    </div>
</section>
