{{-- ========================================================================== --}}
{{-- BARIS 1: FOKUS UTAMA (7 KOLOM TREN LEBAR : 5 KOLOM INDEKS & RASIO + DRILLDOWN) --}}
{{-- Menggabungkan 3 Grafik: (1) Indeks Tiap Bagian + (2) Rasio Respons per Aspek + (3) Drilldown Butir Indeks Terendah --}}
{{-- ========================================================================== --}}
<section class="report-bento-grid">
    <article class="report-panel report-trend-panel bento-span-7 panel-accent-primary">
        <div class="panel-heading">
            <div>
                <span class="panel-overline"><span class="overline-dot blue"></span> FOKUS UTAMA · TREN WAKTU (LEBAR)</span>
                <h2>Perkembangan pengisian</h2>
                <p>{{ $this->getPeriodLabel() }} · dinamika jumlah kuesioner yang dikirim dari waktu ke waktu</p>
            </div>
            <div class="panel-header-actions">
                <span class="panel-badge"><x-filament::icon icon="heroicon-o-arrow-trending-up" class="h-4 w-4" /> Tren Utama</span>
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-trend" aria-label="Opsi grafik Perkembangan pengisian" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        <div id="rp-trend" class="chart-area chart-trend-hero"></div>
    </article>

    <article class="report-panel bento-span-5 panel-accent-emerald" id="rp-section-unified-panel">
        <div class="panel-heading">
            <div class="drilldown-heading-wrap">
                <div class="drilldown-trail">
                    <span class="panel-overline" id="rp-sec-overline"><span class="overline-dot green"></span> {{ $report['section_grouping_meta']['overline'] ?? 'INDEKS & RASIO RESPONS ASPEK' }}</span>
                    <span class="drilldown-crumb" id="rp-sec-crumb" style="display:none;">
                        <x-filament::icon icon="heroicon-m-chevron-right" class="h-3 w-3 inline text-slate-400" />
                        <span class="drilldown-crumb-text" id="rp-sec-crumb-text"></span>
                    </span>
                </div>
                <h2 id="rp-sec-title">{{ $report['section_grouping_meta']['title'] ?? 'Indeks & rasio respons tiap bagian' }}</h2>
                <p id="rp-sec-subtitle" class="drilldown-subtitle">
                    Klik bagian pada Pie/Batang untuk drilldown ke butir pertanyaan & indeks terendah pada aspek tersebut.
                </p>
                @if(filled($report['section_grouping_meta']['scope_note'] ?? null))
                    <p class="excel-scope-note">{{ $report['section_grouping_meta']['scope_note'] }}</p>
                @endif
            </div>
            <div class="panel-header-actions">
                @if(count($report['section_chart']['index_values']) || count($report['section_chart']['count_values']))
                    <div class="drilldown-limit-toggle" id="rp-section-index-type-toggle" title="Pilih mode tampilan atau lihat butir terendah">
                        <button type="button" class="drilldown-pill is-active" data-section-view-mode="pie">Pie + Rasio</button>
                        <button type="button" class="drilldown-pill" data-section-view-mode="bar">Batang</button>
                        @if(count($report['lowest_questions']['values']))
                            <button type="button" class="drilldown-pill" data-section-view-mode="lowest" title="Lihat 10 butir dengan indeks terendah">🔥 Terendah</button>
                        @endif
                    </div>
                @endif
                <button type="button" class="drilldown-btn drilldown-back-btn" id="rp-sec-back-btn" style="display:none;" title="Kembali ke ringkasan bagian">
                    <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="h-3.5 w-3.5" />
                    <span>Semua Bagian</span>
                </button>
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-section-index" aria-label="Opsi grafik Indeks penilaian tiap bagian" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        @if(count($report['section_chart']['index_values']) || count($report['section_chart']['count_values']))
            <div id="rp-section-index" class="chart-area chart-pie-featured" style="height:340px"></div>
        @else
            <div class="chart-note">
                <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
                <span>Belum ada data aspek penilaian pada filter ini.</span>
            </div>
        @endif
    </article>
</section>

{{-- ========================================================================== --}}
{{-- BARIS 2: PANEL MATRIKS TERPADU (MENGGABUNGKAN SKALA/RATING & PILIHAN YA/TIDAK) --}}
{{-- ========================================================================== --}}
@php
    $hasScaleStack = count($report['scale_stack']['series']) > 0;
    $hasChoiceStack = count($report['choice_stack']['series']) > 0;
@endphp
@if($hasScaleStack || $hasChoiceStack)
    <section
        x-data="{ activeMatrixTab: '{{ $hasScaleStack ? 'scale' : 'choice' }}' }"
        class="report-panel panel-full-matrix"
    >
        <div class="panel-heading">
            <div>
                <span class="panel-overline"><span class="overline-dot violet"></span> MATRIKS DISTRIBUSI JAWABAN PER BUTIR (LEBAR PENUH & TINGGI)</span>
                <h2 x-text="activeMatrixTab === 'scale' ? 'Distribusi skor per butir pertanyaan (Skala)' : 'Sebaran jawaban pertanyaan pilihan (Ya/Tidak & Opsi)'">
                    Distribusi skor per butir pertanyaan
                </h2>
                <p x-text="activeMatrixTab === 'scale' ? 'Persentase pilihan skor pada tiap butir skala/rating (maks. 20 butir pertama)' : 'Persentase setiap pilihan (Ya/Tidak, dropdown, dll.) pada tiap butir'">
                    Persentase pilihan skor pada tiap butir skala/rating (maks. 20 butir pertama)
                </p>
            </div>
            <div class="panel-header-actions">
                @if($hasScaleStack && $hasChoiceStack)
                    <div class="drilldown-limit-toggle" role="tablist" aria-label="Pilih jenis matriks pertanyaan">
                        <button
                            type="button"
                            @click="activeMatrixTab = 'scale'; $nextTick(() => window.dispatchEvent(new Event('resize')))"
                            :class="activeMatrixTab === 'scale' ? 'is-active' : ''"
                            class="drilldown-pill"
                        >
                            Skala / Rating ({{ count($report['scale_stack']['categories']) }})
                        </button>
                        <button
                            type="button"
                            @click="activeMatrixTab = 'choice'; $nextTick(() => window.dispatchEvent(new Event('resize')))"
                            :class="activeMatrixTab === 'choice' ? 'is-active' : ''"
                            class="drilldown-pill"
                        >
                            Pilihan / Ya-Tidak ({{ count($report['choice_stack']['categories']) }})
                        </button>
                    </div>
                @endif
                @if($hasScaleStack)
                    <button
                        type="button"
                        x-show="activeMatrixTab === 'scale'"
                        class="chart-header-menu-btn"
                        data-chart-menu="rp-scale-stack"
                        aria-label="Opsi grafik Distribusi skor per butir pertanyaan"
                        title="Opsi grafik"
                    >
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                @endif
                @if($hasChoiceStack)
                    <button
                        type="button"
                        x-show="activeMatrixTab === 'choice'"
                        x-cloak
                        class="chart-header-menu-btn"
                        data-chart-menu="rp-choice-stack"
                        aria-label="Opsi grafik Sebaran jawaban pertanyaan pilihan"
                        title="Opsi grafik"
                    >
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                @endif
            </div>
        </div>

        @if($hasScaleStack)
            <div x-show="activeMatrixTab === 'scale'">
                <div id="rp-scale-stack" class="chart-area chart-stack" style="height:{{ max(340, 38 * count($report['scale_stack']['categories']) + 95) }}px"></div>
            </div>
        @endif

        @if($hasChoiceStack)
            <div x-show="activeMatrixTab === 'choice'" @if($hasScaleStack) x-cloak @endif>
                <div id="rp-choice-stack" class="chart-area chart-stack" style="height:{{ max(320, 38 * count($report['choice_stack']['categories']) + 95) }}px"></div>
            </div>
        @endif
    </section>
@endif

{{-- ========================================================================== --}}
{{-- BARIS 3: PROFIL & SEBARAN PENYELENGGARAAN (DRILLDOWN PELAKSANA → TUK)      --}}
{{-- ========================================================================== --}}
@php
    $hasExecutionData = count($report['breakdowns']['execution_label']['labels'] ?? []) > 0;
    $totalPelaksana = count($report['breakdowns']['execution_label']['labels'] ?? []);
    $visibleBreakdowns = collect($breakdownMeta)->filter(function ($meta, $key) use ($report, $hasExecutionData) {
        if ($key === 'location' && $hasExecutionData) {
            return false;
        }
        return count($report['breakdowns'][$key]['labels'] ?? []) > 0;
    });
    $bdCount = $visibleBreakdowns->count();
@endphp
@if($visibleBreakdowns->isNotEmpty())
    <section class="report-detail-section">
        <div class="detail-heading">
            <div>
                <span class="panel-overline">PROFIL & SEBARAN PENYELENGGARAAN</span>
                <h2>Siapa yang mengisi dan di mana</h2>
                <p>Klik batang Pelaksana Uji Kompetensi untuk melakukan drilldown instan ke rincian Lokasi TUK.</p>
            </div>
        </div>
        <div class="report-bento-grid">
            @foreach($visibleBreakdowns as $key => $meta)
                @php
                    $isPieBd = ($meta[2] ?? 'bar') === 'pie';
                    $spanClass = match (true) {
                        $bdCount === 1 => 'bento-span-12',
                        $key === 'execution_label' && $bdCount === 2 => 'bento-span-8',
                        $key !== 'execution_label' && $bdCount === 2 && $hasExecutionData => 'bento-span-4',
                        $key === 'execution_label' => 'bento-span-8',
                        $isPieBd => 'bento-span-4',
                        default => 'bento-span-6',
                    };
                @endphp
                @if($key === 'execution_label')
                    <article class="report-panel report-drilldown-panel panel-accent-primary {{ $spanClass }}">
                        <div class="panel-heading">
                            <div class="drilldown-heading-wrap">
                                <div class="drilldown-trail">
                                    <span class="panel-overline" id="rp-bd-exec-overline"><span class="overline-dot blue"></span> {{ strtoupper($meta[1]) }} · DRILLDOWN LOKASI TUK</span>
                                    <span class="drilldown-crumb" id="rp-bd-exec-crumb" style="display:none;">
                                        <x-filament::icon icon="heroicon-m-chevron-right" class="h-3 w-3 inline text-slate-400" />
                                        <span class="drilldown-crumb-text" id="rp-bd-exec-crumb-text"></span>
                                    </span>
                                    <span id="rp-bd-exec-instant-badge" class="chart-instant-badge" style="display:none;">⚡ 0ms · Instan dari cache</span>
                                </div>
                                <h2 id="rp-bd-exec-title">{{ $totalPelaksana > 10 ? $meta[0] . ' (10 Terbesar)' : $meta[0] }}</h2>
                                <p id="rp-bd-exec-subtitle" class="drilldown-subtitle">
                                    @if($totalPelaksana > 10)
                                        Menampilkan 10 dari total {{ $totalPelaksana }} pelaksana dengan responden terbanyak. Klik batang untuk rincian TUK.
                                    @else
                                        Menampilkan seluruh {{ $totalPelaksana }} pelaksana. Klik batang untuk rincian TUK.
                                    @endif
                                </p>
                            </div>
                            <div class="panel-header-actions">
                                <div class="drilldown-limit-toggle" id="rp-bd-exec-limit-pills" title="Beralih batas tampilan data" style="{{ $totalPelaksana > 10 ? '' : 'display:none;' }}">
                                    <button type="button" class="drilldown-pill is-active" data-exec-limit="10">Top 10</button>
                                    <button type="button" class="drilldown-pill" data-exec-limit="0" id="rp-bd-exec-pill-all">Semua ({{ $totalPelaksana }})</button>
                                </div>
                                <button type="button" class="drilldown-btn drilldown-back-btn" id="rp-bd-exec-back-btn" style="display:none;" title="Kembali ke semua pelaksana">
                                    <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="h-3.5 w-3.5" />
                                    <span>Kembali ke Pelaksana</span>
                                </button>
                                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-bd-{{ $key }}" aria-label="Opsi grafik {{ $meta[0] }}" title="Opsi grafik">
                                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <div class="drilldown-progress-container" id="rp-bd-exec-progress" style="display:none;">
                            <div class="drilldown-progress-line"><div class="drilldown-progress-bar-fill" id="rp-bd-exec-progress-fill"></div></div>
                            <div class="drilldown-progress-text-row">
                                <span class="chart-inline-spinner" id="rp-bd-exec-progress-spinner"></span>
                                <span id="rp-bd-exec-progress-label">Menyiapkan data (Eager Loading)...</span>
                            </div>
                        </div>
                        <div id="rp-bd-{{ $key }}" class="chart-area chart-bd chart-drilldown-area" style="height:{{ max(310, 42 * min(10, max($totalPelaksana, 1)) + 80) }}px"></div>
                    </article>
                @else
                    <article class="report-panel {{ $spanClass }}">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-overline">{{ strtoupper($meta[1]) }}</span>
                                <h2>{{ $meta[0] }}</h2>
                            </div>
                            <div class="panel-header-actions">
                                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-bd-{{ $key }}" aria-label="Opsi grafik {{ $meta[0] }}" title="Opsi grafik">
                                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <div id="rp-bd-{{ $key }}" class="chart-area chart-bd" style="height:310px"></div>
                    </article>
                @endif
            @endforeach
        </div>
    </section>
@endif

{{-- ========================================================================== --}}
{{-- BARIS 4: KEHADIRAN & KENDALA TERPADU (PROPORSI PIE DRILLDOWN KE PETUGAS)    --}}
{{-- ========================================================================== --}}
@if(count($att['rows']))
    <section class="report-panel panel-full-matrix">
        <div class="panel-heading">
            <div>
                <span class="panel-overline">KEHADIRAN & PARTISIPASI</span>
                <h2>Terdaftar vs hadir vs mengisi kuesioner</h2>
                <p>Dicocokkan dengan jumlah hadir yang dilaporkan pengawas (maks. 12 program)</p>
            </div>
            <div class="panel-header-actions">
                <span class="panel-badge neutral">Total: {{ number_format($att['registered'], 0, ',', '.') }} terdaftar · {{ number_format($att['present'], 0, ',', '.') }} hadir · {{ number_format($att['participant_responses'], 0, ',', '.') }} mengisi</span>
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-attendance" aria-label="Opsi grafik Kehadiran dan partisipasi" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        <div class="att-pills">
            <span class="att-pill ok" title="Kehadiran cocok dengan pengisian">Sesuai: {{ $att['matched'] }}</span>
            <span class="att-pill bad" title="Terdapat selisih antara kehadiran dan pengisian">Tidak sesuai: {{ $att['unmatched'] }}</span>
            <span class="att-pill neutral" title="Pengawas belum mencatat kehadiran">Belum diisi pengawas: {{ $att['unrecorded'] }}</span>
        </div>
        <div id="rp-attendance" class="chart-area chart-stack" style="height:{{ max(300, 38 * count($att['rows']) + 100) }}px"></div>
    </section>
@endif

@if($kpi['issues'] > 0 || count($report['issue_handlers']['labels']))
    <section class="report-bento-grid">
        <article
            x-data="{ issueView: 'ratio' }"
            class="report-panel {{ count($report['recent_issues']) ? 'bento-span-6' : 'bento-span-12' }} panel-accent-amber"
        >
            <div class="panel-heading">
                <div>
                    <span class="panel-overline"><span class="overline-dot red"></span> ANALISIS KENDALA & PENANGANAN TERPADU</span>
                    <h2 x-text="issueView === 'ratio' ? 'Proporsi kendala pelaksanaan' : 'Petugas penanganan kendala'">Proporsi kendala pelaksanaan</h2>
                    <p x-text="issueView === 'ratio' ? 'Klik irisan Ada Kendala atau tombol di kanan untuk melihat distribusi petugas penanganan' : 'Jumlah laporan kendala yang ditangani per pengawas / tim teknis'">
                        Perbandingan responden dengan kendala vs tanpa kendala
                    </p>
                </div>
                <div class="panel-header-actions">
                    @if(count($report['issue_handlers']['labels']))
                        <div class="drilldown-limit-toggle">
                            <button type="button" @click="issueView = 'ratio'; $nextTick(() => window.dispatchEvent(new Event('resize')))" :class="issueView === 'ratio' ? 'is-active' : ''" class="drilldown-pill">Proporsi (Pie)</button>
                            <button type="button" @click="issueView = 'handlers'; $nextTick(() => window.dispatchEvent(new Event('resize')))" :class="issueView === 'handlers' ? 'is-active' : ''" class="drilldown-pill">Petugas ({{ count($report['issue_handlers']['labels']) }})</button>
                        </div>
                    @endif
                    <button type="button" x-show="issueView === 'ratio'" class="chart-header-menu-btn" data-chart-menu="rp-issue-ratio" aria-label="Opsi grafik Proporsi kendala pelaksanaan" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                    <button type="button" x-show="issueView === 'handlers'" x-cloak class="chart-header-menu-btn" data-chart-menu="rp-issue-handlers" aria-label="Opsi grafik Petugas penanganan kendala" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div x-show="issueView === 'ratio'">
                <div id="rp-issue-ratio" class="chart-area chart-bd"></div>
            </div>
            <div x-show="issueView === 'handlers'" x-cloak>
                @if(count($report['issue_handlers']['labels']))
                    <div id="rp-issue-handlers" class="chart-area chart-bd"></div>
                @else
                    <div class="chart-note">
                        <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
                        <span>Belum ada data petugas penanganan kendala.</span>
                    </div>
                @endif
            </div>
        </article>

        @if(count($report['recent_issues']))
            <article class="report-panel bento-span-6">
                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">CATATAN KENDALA TERBARU</span>
                        <h2>Rincian kendala yang dilaporkan</h2>
                        <p>Ditampilkan tanpa identitas responden untuk evaluasi tindak lanjut</p>
                    </div>
                </div>
                <div class="section-table-wrap">
                    <table class="section-table">
                        <caption class="section-table-caption">Daftar kendala terbaru</caption>
                        <thead>
                            <tr>
                                <th scope="col">Program</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Petugas</th>
                                <th scope="col">Kendala</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['recent_issues'] as $issue)
                                <tr>
                                    <td data-label="Program" title="{{ $issue['program'] }}">{{ $issue['program'] }}</td>
                                    <td data-label="Tanggal">{{ $issue['date'] ?? '—' }}</td>
                                    <td data-label="Petugas" title="{{ $issue['handler'] ?? '—' }}">{{ $issue['handler'] ?? '—' }}</td>
                                    <td data-label="Kendala" title="{{ $issue['description'] }}">{{ $issue['description'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endif
    </section>
@endif
