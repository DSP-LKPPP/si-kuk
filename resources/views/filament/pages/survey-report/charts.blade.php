{{-- BARIS 1: HIERARKI UTAMA (8 KOLOM TREN LEBAR : 4 KOLOM PIE INDEKS BAGIAN) --}}
<section class="report-bento-grid">
    <article class="report-panel report-trend-panel bento-span-8 panel-accent-primary">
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

    <article class="report-panel bento-span-4 panel-accent-emerald">
        <div class="panel-heading">
            <div>
                <span class="panel-overline"><span class="overline-dot green"></span> KOMPOSISI INDEKS · PIE / DONUT</span>
                <h2>Indeks penilaian tiap bagian</h2>
                <p>Proporsi & capaian indeks (0–100) antar bagian evaluasi</p>
            </div>
            <div class="panel-header-actions">
                @if(count($report['section_chart']['index_values']))
                    <div class="drilldown-limit-toggle" id="rp-section-index-type-toggle" title="Ubah tampilan grafik">
                        <button type="button" class="drilldown-pill is-active" data-section-index-type="pie">Pie</button>
                        <button type="button" class="drilldown-pill" data-section-index-type="bar">Batang</button>
                    </div>
                @endif
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-section-index" aria-label="Opsi grafik Indeks penilaian tiap bagian" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        @if(count($report['section_chart']['index_values']))
            <div id="rp-section-index" class="chart-area chart-pie-featured" style="height:330px"></div>
        @else
            <div class="chart-note">
                <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
                <span>Belum ada butir skala/rating pada data ini.</span>
            </div>
        @endif
    </article>
</section>

{{-- BARIS 2: PRIORITAS PERBAIKAN (7 KOLOM) VS DISTRIBUSI JAWABAN PER ASPEK (5 KOLOM) --}}
@if(count($report['lowest_questions']['values']))
    <section class="report-bento-grid">
        <article class="report-panel bento-span-7 panel-accent-amber">
            <div class="panel-heading">
                <div>
                    <span class="panel-overline"><span class="overline-dot red"></span> PRIORITAS EVALUASI (LEBAR & TINGGI)</span>
                    <h2>Butir dengan indeks terendah</h2>
                    <p>Sepuluh pertanyaan skala dengan indeks terendah (0–100) yang memerlukan perhatian utama</p>
                </div>
                <div class="panel-header-actions">
                    <span class="panel-badge neutral">Bukan nilai kelulusan</span>
                    <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-lowest" aria-label="Opsi grafik Butir dengan indeks terendah" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div id="rp-lowest" class="chart-area chart-wide" style="height:{{ max(340, 44 * count($report['lowest_questions']['values']) + 80) }}px"></div>
        </article>
        <article class="report-panel bento-span-5">
            <div class="panel-heading">
                <div>
                    <span class="panel-overline">VOLUME SAMPEL PER BAGIAN</span>
                    <h2>Respons per aspek</h2>
                    <p>Jumlah jawaban yang terekam di setiap bagian kuesioner</p>
                </div>
                <div class="panel-header-actions">
                    <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-section-counts" aria-label="Opsi grafik Respons per aspek" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div id="rp-section-counts" class="chart-area chart-wide" style="height:{{ max(340, 44 * count($report['section_chart']['count_labels']) + 80) }}px"></div>
        </article>
    </section>
@else
    <section class="report-panel">
        <div class="panel-heading">
            <div>
                <span class="panel-overline">DISTRIBUSI JAWABAN</span>
                <h2>Respons per aspek</h2>
                <p>Jumlah jawaban yang terekam di setiap bagian</p>
            </div>
            <div class="panel-header-actions">
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-section-counts" aria-label="Opsi grafik Respons per aspek" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        <div id="rp-section-counts" class="chart-area chart-bars" style="height:{{ max(280, 42 * count($report['section_chart']['count_labels']) + 80) }}px"></div>
    </section>
@endif

{{-- BARIS 3: GRAFIK MATRIKS PENUH (12 KOLOM LEBAR & TINGGI DINAMIS UNTUK RINCIAN BUTIR) --}}
@if(count($report['scale_stack']['series']))
    <section class="report-panel panel-full-matrix">
        <div class="panel-heading">
            <div>
                <span class="panel-overline"><span class="overline-dot violet"></span> MATRIKS DETAIL SKOR (LEBAR PENUH & TINGGI)</span>
                <h2>Distribusi skor per butir pertanyaan</h2>
                <p>Persentase pilihan skor pada tiap butir skala/rating (maks. 20 butir pertama)</p>
            </div>
            <div class="panel-header-actions">
                <span class="panel-badge neutral">{{ count($report['scale_stack']['categories']) }} butir skala</span>
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-scale-stack" aria-label="Opsi grafik Distribusi skor per butir pertanyaan" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        <div id="rp-scale-stack" class="chart-area chart-stack" style="height:{{ max(340, 38 * count($report['scale_stack']['categories']) + 95) }}px"></div>
    </section>
@endif

@if(count($report['choice_stack']['series']))
    <section class="report-panel panel-full-matrix">
        <div class="panel-heading">
            <div>
                <span class="panel-overline"><span class="overline-dot blue"></span> MATRIKS PERTANYAAN PILIHAN (LEBAR PENUH)</span>
                <h2>Sebaran jawaban pertanyaan pilihan</h2>
                <p>Persentase setiap pilihan (Ya/Tidak, dropdown, dll.) pada tiap butir</p>
            </div>
            <div class="panel-header-actions">
                <span class="panel-badge neutral">{{ count($report['choice_stack']['categories']) }} butir pilihan</span>
                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-choice-stack" aria-label="Opsi grafik Sebaran jawaban pertanyaan pilihan" title="Opsi grafik">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                </button>
            </div>
        </div>
        <div id="rp-choice-stack" class="chart-area chart-stack" style="height:{{ max(320, 38 * count($report['choice_stack']['categories']) + 95) }}px"></div>
    </section>
@endif

{{-- BARIS 4: PROFIL & ASAL DATA (HIERARKI ASIMETRIS DRILLDOWN PELAKSANA LEBAR 8 KOLOM : PROFIL 4 KOLOM) --}}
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
                <p>Ukuran panel disesuaikan dengan tingkat kedalaman data: grafik Pelaksana & Drilldown TUK ditampilkan lebih lebar.</p>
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
                                    <span class="panel-overline" id="rp-bd-exec-overline"><span class="overline-dot blue"></span> {{ strtoupper($meta[1]) }} · DRILLDOWN UTAMA</span>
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

{{-- BARIS 5: KENDALA (5 KOLOM PIE RINGKAS) VS PETUGAS PENANGANAN (7 KOLOM BAR LEBAR) --}}
@if($kpi['issues'] > 0 || count($report['issue_handlers']['labels']))
    <section class="report-bento-grid">
        <article class="report-panel bento-span-5">
            <div class="panel-heading">
                <div>
                    <span class="panel-overline"><span class="overline-dot red"></span> PROPORSI KENDALA · PIE</span>
                    <h2>Proporsi kendala pelaksanaan</h2>
                    <p>Perbandingan responden dengan kendala vs tanpa kendala</p>
                </div>
                <div class="panel-header-actions">
                    <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-issue-ratio" aria-label="Opsi grafik Proporsi kendala pelaksanaan" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div id="rp-issue-ratio" class="chart-area chart-bd"></div>
        </article>
        <article class="report-panel bento-span-7">
            <div class="panel-heading">
                <div>
                    <span class="panel-overline"><span class="overline-dot blue"></span> DISTRIBUSI PENANGANAN (LEBAR)</span>
                    <h2>Petugas penanganan kendala</h2>
                    <p>Jumlah laporan kendala yang ditangani per pengawas / tim teknis</p>
                </div>
                <div class="panel-header-actions">
                    <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-issue-handlers" aria-label="Opsi grafik Petugas penanganan kendala" title="Opsi grafik">
                        <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                    </button>
                </div>
            </div>
            @if(count($report['issue_handlers']['labels']))
                <div id="rp-issue-handlers" class="chart-area chart-bd"></div>
            @else
                <div class="chart-note">
                    <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
                    <span>Belum ada data petugas penanganan kendala.</span>
                </div>
            @endif
        </article>
    </section>
    @if(count($report['recent_issues']))
        <section class="report-panel">
            <div class="panel-heading">
                <div>
                    <span class="panel-overline">CATATAN KENDALA</span>
                    <h2>Kendala terbaru yang dilaporkan</h2>
                    <p>Ditampilkan tanpa identitas responden</p>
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
        </section>
    @endif
@endif
