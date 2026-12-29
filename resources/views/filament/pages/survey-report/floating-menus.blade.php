{{-- Floating Exit Fullscreen Button in Report Fullscreen --}}
<div class="report-fullscreen-floating">
    <button type="button" class="report-fullscreen-floating-btn" data-report-fullscreen aria-pressed="true" title="Tutup mode layar penuh">
        <x-filament::icon icon="heroicon-o-arrows-pointing-in" class="h-4 w-4" />
        <span>Sembunyikan layar penuh</span>
    </button>
</div>

<footer class="report-disclaimer">
    <x-filament::icon icon="heroicon-o-shield-check" class="h-5 w-5" />
    <p><strong>Perlindungan data responden.</strong> Laporan ini menyajikan data agregat, bukan jawaban per individu. Indeks penilaian adalah rerata skala terhadap skala maksimum butir (0–100) dan tidak boleh ditafsirkan sebagai nilai ujian atau penentu kelulusan.</p>
</footer>

{{-- Floating Context Menu for Charts --}}
<div id="chart-floating-menu" class="chart-dropdown-menu" role="menu" aria-label="Menu opsi grafik" hidden>
    <button type="button" class="chart-menu-item" data-menu-action="fullscreen">
        <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
        <span data-menu-text="fullscreen">Tampilkan layar penuh</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="advancedFilter" data-menu-fullscreen-only hidden>
        <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" />
        <span>Filter lanjutan grafik</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="print">
        <x-filament::icon icon="heroicon-o-printer" class="h-4 w-4" />
        <span>Cetak grafik</span>
    </button>
    <div class="chart-menu-divider" role="separator"></div>
    <button type="button" class="chart-menu-item" data-menu-action="png">
        <x-filament::icon icon="heroicon-o-photo" class="h-4 w-4" />
        <span>Unduh gambar PNG</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="jpeg">
        <x-filament::icon icon="heroicon-o-photo" class="h-4 w-4" />
        <span>Unduh gambar JPEG</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="pdf">
        <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-4 w-4" />
        <span>Unduh dokumen PDF</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="svg">
        <x-filament::icon icon="heroicon-o-code-bracket-square" class="h-4 w-4" />
        <span>Unduh vektor SVG</span>
    </button>
    <div class="chart-menu-divider" role="separator"></div>
    <button type="button" class="chart-menu-item" data-menu-action="csv">
        <x-filament::icon icon="heroicon-o-table-cells" class="h-4 w-4" />
        <span>Unduh CSV</span>
    </button>
    <button type="button" class="chart-menu-item" data-menu-action="xls">
        <x-filament::icon icon="heroicon-o-document-text" class="h-4 w-4" />
        <span>Unduh Excel</span>
    </button>
    <div class="chart-menu-divider" role="separator"></div>
    <button type="button" class="chart-menu-item" data-menu-action="viewData">
        <x-filament::icon icon="heroicon-o-view-columns" class="h-4 w-4" />
        <span data-menu-text="viewData">Lihat data tabel</span>
    </button>
</div>

{{-- Floating Toolbar & Advanced Filter Modal inside Individual Chart Fullscreen --}}
<div id="chart-fs-toolbar" class="chart-fs-toolbar" hidden>
    <button type="button" class="chart-fs-drilldown-btn" id="chart-fs-drilldown-back" title="Kembali ke langkah sebelumnya" hidden>
        <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="h-4 w-4" />
        <span id="chart-fs-drilldown-back-label">Kembali ke Pelaksana</span>
    </button>
    {{-- Fullscreen Mode Switcher for Unified Section Chart (Pie + Rasio | Batang | Terendah) --}}
    <div class="drilldown-limit-toggle chart-fs-limit-toggle" id="chart-fs-section-mode-toggle" title="Pilih tampilan grafik aspek" hidden>
        <button type="button" class="drilldown-pill is-active" data-fs-section-mode="pie">Pie + Rasio</button>
        <button type="button" class="drilldown-pill" data-fs-section-mode="bar">Batang</button>
        @if(count($report['lowest_questions']['values'] ?? []))
            <button type="button" class="drilldown-pill" data-fs-section-mode="lowest">🔥 Terendah</button>
        @endif
    </div>
    {{-- Direct Fullscreen Limit Toggle (Top 10 vs Lihat Semua) --}}
    <div class="drilldown-limit-toggle chart-fs-limit-toggle" id="chart-fs-limit-toggle" title="Batas tampilan grafik" hidden>
        <button type="button" class="drilldown-pill is-active" data-fs-limit="10" id="chart-fs-pill-top10">Top 10</button>
        <button type="button" class="drilldown-pill" data-fs-limit="0" id="chart-fs-pill-all">Lihat Semua</button>
    </div>
    {{-- Fullscreen Loading Progress Indicator --}}
    <div class="chart-fs-progress-item" id="chart-fs-progress-item" hidden>
        <div class="chart-fs-progress-bar-line"><div class="chart-fs-progress-bar-fill" id="chart-fs-progress-fill"></div></div>
        <div class="chart-fs-progress-text-row">
            <span class="chart-inline-spinner" id="chart-fs-progress-spinner"></span>
            <span id="chart-fs-progress-label">Menyiapkan data (Eager Loading)...</span>
        </div>
    </div>
    <span id="chart-fs-filter-badge" class="chart-fs-filter-badge" hidden>Filter khusus aktif</span>
    <button type="button" class="chart-fs-filter-btn" data-chart-fs-open-filter title="Filter lanjutan untuk grafik ini">
        <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" />
        <span>Filter Grafik</span>
    </button>
    <button type="button" class="chart-fs-icon-btn" data-chart-fs-open-menu title="Opsi & ekspor grafik" aria-label="Opsi grafik">
        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
    </button>
    <button type="button" class="chart-fs-icon-btn is-danger" data-chart-fs-exit title="Sembunyikan layar penuh" aria-label="Sembunyikan layar penuh">
        <x-filament::icon icon="heroicon-o-arrows-pointing-in" class="h-4 w-4" />
    </button>
</div>

{{-- Fullscreen Loading Progress Banner --}}
<div id="chart-fs-progress-banner" class="chart-fs-progress-banner" hidden>
    <div class="chart-fs-progress-bar-line"><div class="chart-fs-progress-bar-fill" id="chart-fs-progress-fill"></div></div>
    <div class="chart-fs-progress-text-row">
        <span class="chart-inline-spinner" id="chart-fs-progress-spinner"></span>
        <span id="chart-fs-progress-label">Menyiapkan data (Eager Loading)...</span>
    </div>
</div>

<div id="chart-fs-filter-modal" class="chart-fs-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="chart-fs-modal-title" hidden>
    <div class="chart-fs-modal-dialog">
        <div class="chart-fs-modal-header">
            <div>
                <span class="chart-fs-modal-eyebrow">ADVANCED CHART FILTER</span>
                <h3 id="chart-fs-modal-title">Filter Grafik Layar Penuh</h3>
                <p id="chart-fs-modal-subtitle">Filter ini hanya berlaku selama grafik berada di mode layar penuh dan otomatis kembali mengikuti filter halaman saat ditutup.</p>
            </div>
            <button type="button" class="chart-fs-modal-close" data-chart-fs-close-filter aria-label="Tutup dialog filter">
                <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
            </button>
        </div>

        <div class="chart-fs-modal-body">
            <div class="chart-fs-grid">
                <label class="chart-fs-field">
                    <span>{{ $this->isNonLevelOneReport() ? 'Lokasi ujian' : 'Jenis TUK' }}</span>
                    <select id="cfs-mode">
                        @foreach ($this->modeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="chart-fs-field">
                    <span>Periode cepat</span>
                    <select id="cfs-period">
                        <option value="7d">7 hari terakhir</option>
                        <option value="30d">30 hari terakhir</option>
                        <option value="90d">90 hari terakhir</option>
                        <option value="12m">12 bulan terakhir</option>
                        <option value="last_month">Bulan lalu</option>
                        <option value="this_year">Tahun ini</option>
                        <option value="quarter">Triwulan kalender</option>
                        <option value="year">Tahunan</option>
                        <option value="all">Semua periode</option>
                        <option value="custom">Rentang khusus</option>
                    </select>
                </label>

                <label class="chart-fs-field cfs-calendar-year-wrap" hidden>
                    <span>Tahun laporan</span>
                    <input type="number" id="cfs-year" min="1900" max="{{ now()->year + 1 }}" value="{{ $year }}" inputmode="numeric" />
                </label>

                <label class="chart-fs-field cfs-calendar-quarter-wrap" hidden>
                    <span>Triwulan kalender</span>
                    <select id="cfs-quarter">
                        <option value="1">TW 1 · Jan–Mar</option>
                        <option value="2">TW 2 · Apr–Jun</option>
                        <option value="3">TW 3 · Jul–Sep</option>
                        <option value="4">TW 4 · Okt–Des</option>
                    </select>
                </label>

                <label class="chart-fs-field cfs-date-wrap" hidden>
                    <span>Dari tanggal</span>
                    <input type="date" id="cfs-start-date" />
                </label>

                <label class="chart-fs-field cfs-date-wrap" hidden>
                    <span>Sampai tanggal</span>
                    <input type="date" id="cfs-end-date" />
                </label>
            </div>

            <div class="chart-fs-multi-grid">
                {{-- Multi-select Level (hanya bila laporan tidak dikunci ke satu level) --}}
                <div class="chart-fs-multi-box" @if($levelOptions === []) hidden @endif>
                    <div class="chart-fs-multi-head">
                        <span>Level kuesioner</span>
                        <div class="chart-fs-multi-actions">
                            <button type="button" data-cfs-select-all="levels">Pilih semua</button>
                            <span>·</span>
                            <button type="button" data-cfs-clear-all="levels">Batal</button>
                        </div>
                    </div>
                    <div class="chart-fs-multi-list" id="cfs-levels-list">
                        @foreach($levelOptions as $id => $name)
                            <label class="chart-fs-check-item" title="{{ $name }}">
                                <input type="checkbox" value="{{ $id }}" data-cfs-check="levels" />
                                <span>{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Multi-select Program --}}
                <div class="chart-fs-multi-box">
                    <div class="chart-fs-multi-head">
                        <span>Program / pelaksana</span>
                        <div class="chart-fs-multi-actions">
                            <button type="button" data-cfs-select-all="programs">Pilih semua</button>
                            <span>·</span>
                            <button type="button" data-cfs-clear-all="programs">Batal</button>
                        </div>
                    </div>
                    @if(count($programOptions) > 5)
                        <div class="chart-fs-multi-search">
                            <input type="text" id="cfs-program-search" placeholder="Cari program / pelaksana..." />
                        </div>
                    @endif
                    <div class="chart-fs-multi-list" id="cfs-programs-list">
                        @foreach($programOptions as $id => $name)
                            <label class="chart-fs-check-item" data-cfs-program-item="{{ strtolower($name) }}" title="{{ $name }}">
                                <input type="checkbox" value="{{ $id }}" data-cfs-check="programs" />
                                <span>{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="chart-fs-divider"></div>

            <div class="chart-fs-section-title">Pengaturan Tampilan Data Grafik</div>
            <div class="chart-fs-grid">
                <label class="chart-fs-field">
                    <span>Urutan data / kategori</span>
                    <select id="cfs-sort">
                        <option value="default">Urutan bawaan</option>
                        <option value="desc">Nilai tertinggi ke terendah</option>
                        <option value="asc">Nilai terendah ke tertinggi</option>
                        <option value="alpha">Abjad kategori (A–Z)</option>
                    </select>
                </label>

                <label class="chart-fs-field">
                    <span>Batas tampilan item (Top N)</span>
                    <select id="cfs-limit">
                        <option value="0">Tampilkan semua</option>
                        <option value="5">Top 5 item</option>
                        <option value="10">Top 10 item</option>
                        <option value="15">Top 15 item</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="chart-fs-modal-footer">
            <button type="button" class="chart-fs-btn-secondary" data-chart-fs-reset-filter>
                <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4" />
                <span>Ikuti filter halaman</span>
            </button>
            <div class="chart-fs-footer-right">
                <button type="button" class="chart-fs-btn-ghost" data-chart-fs-close-filter>Batal</button>
                <button type="button" class="chart-fs-btn-primary" data-chart-fs-apply-filter>
                    <x-filament::icon icon="heroicon-o-check" class="h-4 w-4" />
                    <span data-chart-fs-apply-label>Terapkan pada grafik</span>
                </button>
            </div>
        </div>
    </div>
</div>

