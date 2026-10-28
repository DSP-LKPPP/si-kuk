<x-filament-panels::page>
    @php
        $kpi = $report['kpis'];
        $att = $report['attendance'];
        $breakdownMeta = match ($audience) {
            'peserta' => [
                'age_group' => ['Kelompok usia', 'Profil responden', 'pie'],
                'occupation' => ['Pekerjaan / jabatan', 'Profil responden', 'bar'],
                'education' => ['Pendidikan terakhir', 'Profil responden', 'pie'],
                'institution' => ['Instansi asal peserta', 'Asal peserta', 'bar'],
                'execution_label' => ['Pelaksana uji kompetensi', 'Penyelenggaraan', 'bar'],
                'main_proctor_name' => ['Pengawas / breakout room', 'Penyelenggaraan', 'bar'],
                'location' => ['Lokasi pelaksanaan / TUK', 'Penyelenggaraan', 'bar'],
            ],
            default => [
                'institution' => ['Instansi / asal responden', 'Asal responden', 'bar'],
                'execution_label' => ['Pelaksana uji kompetensi', 'Penyelenggaraan', 'bar'],
                'location' => ['Lokasi pelaksanaan / TUK', 'Penyelenggaraan', 'bar'],
            ],
        };
        $heroText = match ($audience) {
            'pengawas' => 'Ringkasan penilaian pengawas atas kesiapan TUK, ketertiban ujian, dan kehadiran peserta. Bandingkan antar mode, level, program, dan periode.',
            'pelaksana' => 'Ringkasan evaluasi penyelenggara / pelaksana uji kompetensi onsite, termasuk kesiapan sarana, koordinasi, dan kendala yang dilaporkan.',
            default => 'Ringkasan hasil evaluasi peserta Uji Kompetensi PBJP: kepuasan per aspek, profil responden, asal instansi, dan kendala yang dialami.',
        };
    @endphp
    <div class="kuk-report space-y-6">
        <section class="report-hero">
            <div class="report-hero-copy">
                <span class="report-eyebrow"><span class="eyebrow-dot"></span> DASHBOARD KUESIONER · {{ strtoupper($audienceLabel) }}</span>
                <h1>Hasil Kuesioner {{ $audienceLabel }}</h1>
                <p>{{ $heroText }} Data bersumber dari hasil import dan pengisian langsung, disajikan agregat tanpa membuka jawaban individual.</p>
                <div class="report-context">
                    <span title="Jenis kuesioner"><strong>Jenis:</strong> Kuesioner Uji Kompetensi</span>
                    <span title="Mode: {{ $this->getModeLabel() }}"><strong>Mode:</strong> {{ $this->getModeLabel() }}</span>
                    <span title="Level: {{ $this->getLevelLabel() }}"><strong>Level:</strong> {{ $this->getLevelLabel() }}</span>
                    <span title="Program: {{ $this->getProgramLabel() }}"><strong>Program:</strong> {{ $this->getProgramLabel() }}</span>
                    <span title="Periode: {{ $this->getPeriodLabel() }}"><strong>Periode:</strong> {{ $this->getPeriodLabel() }}</span>
                </div>
                <div class="report-fullscreen-tools">
                    <button type="button" class="report-fullscreen-button" data-report-fullscreen aria-pressed="false" hidden>
                        <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
                        <span>Tampilkan layar penuh</span>
                    </button>
                    <span class="report-fullscreen-status" data-report-fullscreen-status role="status" aria-live="polite" hidden></span>
                </div>
            </div>
            <div class="hero-mark" aria-hidden="true">
                <div class="hero-mark-ring ring-one"></div><div class="hero-mark-ring ring-two"></div>
                <div class="hero-mark-center"><x-filament::icon icon="heroicon-o-chart-pie" class="h-10 w-10" /></div>
                <span class="hero-float float-one"><x-filament::icon icon="heroicon-o-chart-bar" class="h-4 w-4" /></span>
                <span class="hero-float float-two"><x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-4 w-4" /></span>
            </div>
        </section>

        <form method="GET" action="{{ url()->current() }}" class="report-filters">
            <div class="filter-heading">
                <div>
                    <strong>Filter laporan</strong>
                    <span>Sesuaikan data yang ingin dianalisis (dapat memilih lebih dari satu level dan program).</span>
                </div>
                <a href="{{ url()->current() }}" class="reset-filter">Reset filter</a>
            </div>
            <div class="filter-fields">
                <label>
                    <span>Mode ujian</span>
                    <select name="mode">
                        <option value="all" @selected($mode === 'all')>Semua mode</option>
                        <option value="online" @selected($mode === 'online')>Online</option>
                        <option value="ujian_daerah" @selected($mode === 'ujian_daerah')>Ujian Daerah (Onsite)</option>
                    </select>
                </label>

                {{-- Dropdown Checkbox Level --}}
                <div class="filter-dropdown-wrap" x-data="{
                    open: false,
                    selected: @js(array_values(array_map('strval', $levelIds))),
                    labels: @js($levelOptions),
                    get label() {
                        if (this.selected.length === 0) return 'Semua level';
                        if (this.selected.length === 1) return this.labels[this.selected[0]] || '1 level terpilih';
                        return this.selected.length + ' level terpilih';
                    },
                    selectAll() {
                        this.selected = Object.keys(this.labels).map(String);
                    },
                    clearAll() {
                        this.selected = [];
                    }
                }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <span class="filter-field-label">Level kuesioner</span>
                    <button type="button" class="filter-dropdown-trigger" @click="open = !open" :aria-expanded="open" :title="label" title="{{ $this->getLevelLabel() }}">
                        <span class="filter-trigger-text" x-text="label">{{ $this->getLevelLabel() }}</span>
                        <span class="filter-count-badge" x-show="selected.length > 0" x-text="selected.length" @if(count($levelIds) === 0) x-cloak style="display: none;" @endif>{{ count($levelIds) }}</span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4 filter-chevron" ::class="open ? 'rotate-180' : ''" />
                    </button>
                    <div class="filter-dropdown-panel" x-show="open" x-transition.origin.top x-cloak style="display: none;">
                        <div class="filter-panel-header">
                            <span class="panel-counter" x-text="selected.length + ' dipilih'">{{ count($levelIds) }} dipilih</span>
                            <div class="panel-quick-actions">
                                <button type="button" class="quick-btn" @click="selectAll()">Pilih semua</button>
                                <span class="divider">·</span>
                                <button type="button" class="quick-btn" @click="clearAll()">Batal</button>
                            </div>
                        </div>
                        <div class="filter-options-list">
                            @foreach($levelOptions as $id => $name)
                                <label class="filter-option-item" title="{{ $name }}">
                                    <input type="checkbox" name="levels[]" value="{{ $id }}" x-model="selected" class="filter-checkbox" />
                                    <span class="filter-option-name" title="{{ $name }}">{{ $name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Dropdown Checkbox Program / Pelaksana --}}
                <div class="filter-dropdown-wrap" x-data="{
                    open: false,
                    search: '',
                    selected: @js(array_values(array_map('strval', $programIds))),
                    labels: @js($programOptions),
                    get label() {
                        if (this.selected.length === 0) return 'Semua program';
                        if (this.selected.length === 1) return this.labels[this.selected[0]] || '1 program terpilih';
                        return this.selected.length + ' program terpilih';
                    },
                    selectAll() {
                        this.selected = Object.keys(this.labels).map(String);
                    },
                    clearAll() {
                        this.selected = [];
                    }
                }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <span class="filter-field-label">Program / pelaksana</span>
                    <button type="button" class="filter-dropdown-trigger" @click="open = !open" :aria-expanded="open" :title="label" title="{{ $this->getProgramLabel() }}">
                        <span class="filter-trigger-text" x-text="label">{{ $this->getProgramLabel() }}</span>
                        <span class="filter-count-badge" x-show="selected.length > 0" x-text="selected.length" @if(count($programIds) === 0) x-cloak style="display: none;" @endif>{{ count($programIds) }}</span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4 filter-chevron" ::class="open ? 'rotate-180' : ''" />
                    </button>
                    <div class="filter-dropdown-panel" x-show="open" x-transition.origin.top x-cloak style="display: none;">
                        @if(count($programOptions) > 6)
                            <div class="filter-panel-search">
                                <input type="text" x-model="search" placeholder="Cari program / pelaksana..." class="filter-search-input" />
                            </div>
                        @endif
                        <div class="filter-panel-header">
                            <span class="panel-counter" x-text="selected.length + ' dipilih'">{{ count($programIds) }} dipilih</span>
                            <div class="panel-quick-actions">
                                <button type="button" class="quick-btn" @click="selectAll()">Pilih semua</button>
                                <span class="divider">·</span>
                                <button type="button" class="quick-btn" @click="clearAll()">Batal</button>
                            </div>
                        </div>
                        <div class="filter-options-list">
                            @forelse($programOptions as $id => $name)
                                <label class="filter-option-item" title="{{ $name }}" x-show="!search || '{{ strtolower(addslashes($name)) }}'.includes(search.toLowerCase())">
                                    <input type="checkbox" name="programs[]" value="{{ $id }}" x-model="selected" class="filter-checkbox" />
                                    <span class="filter-option-name" title="{{ $name }}">{{ $name }}</span>
                                </label>
                            @empty
                                <div class="filter-option-empty">Tidak ada program yang sesuai.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <label>
                    <span>Periode cepat</span>
                    <select name="period">
                        <option value="7d" @selected($period === '7d')>7 hari terakhir</option>
                        <option value="30d" @selected($period === '30d')>30 hari terakhir</option>
                        <option value="90d" @selected($period === '90d')>90 hari terakhir</option>
                        <option value="12m" @selected($period === '12m')>12 bulan terakhir</option>
                        <option value="last_month" @selected($period === 'last_month')>Bulan lalu</option>
                        <option value="this_year" @selected($period === 'this_year')>Tahun ini</option>
                        <option value="all" @selected($period === 'all')>Semua periode</option>
                        <option value="custom" @selected($period === 'custom' || $startDate || $endDate)>Rentang khusus</option>
                    </select>
                </label>
                <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif>
                    <span>Dari tanggal</span>
                    <input type="date" name="start_date" value="{{ $startDate }}" aria-label="Tanggal mulai" />
                </label>
                <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif>
                    <span>Sampai tanggal</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" aria-label="Tanggal akhir" />
                </label>
                <button type="submit" class="apply-filter">
                    <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" />
                    <span>Terapkan filter</span>
                </button>
            </div>
        </form>

        <section class="report-kpis" aria-label="Ringkasan hasil">
            <article class="report-kpi" title="Total kuesioner terkirim">
                <span class="kpi-icon kpi-blue"><x-filament::icon icon="heroicon-o-inbox-stack" class="h-5 w-5" /></span>
                <div>
                    <span>Total respons masuk</span>
                    <strong>{{ number_format($kpi['responses'], 0, ',', '.') }}</strong>
                    <small>Kuesioner {{ strtolower($audienceLabel) }} terkirim</small>
                </div>
            </article>
            <article class="report-kpi" title="Program / kegiatan yang memiliki respons">
                <span class="kpi-icon kpi-violet"><x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" /></span>
                <div>
                    <span>Program dengan respons</span>
                    <strong>{{ number_format($kpi['programs'], 0, ',', '.') }}</strong>
                    <small>Pelaksana / kegiatan</small>
                </div>
            </article>
            <article class="report-kpi" title="Jumlah isian pertanyaan terekam">
                <span class="kpi-icon kpi-teal"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" /></span>
                <div>
                    <span>Jawaban terekam</span>
                    <strong>{{ number_format($kpi['answers'], 0, ',', '.') }}</strong>
                    <small>Isian pertanyaan</small>
                </div>
            </article>
            <article class="report-kpi" title="Rerata kelengkapan isian saat dikirim">
                <span class="kpi-icon kpi-amber"><x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" /></span>
                <div>
                    <span>Kelengkapan rata-rata</span>
                    <strong>{{ number_format($kpi['completion'], 1, ',', '.') }}<small class="kpi-percent">%</small></strong>
                    <small>Persentase terisi saat dikirim</small>
                </div>
            </article>
            <article class="report-kpi" title="Indeks rata-rata butir skala terhadap nilai maksimum (0-100)">
                <span class="kpi-icon kpi-green"><x-filament::icon icon="heroicon-o-face-smile" class="h-5 w-5" /></span>
                <div>
                    <span>Indeks penilaian</span>
                    <strong>@if($kpi['index'] !== null){{ number_format($kpi['index'], 1, ',', '.') }}<small class="kpi-percent">/100</small>@else<span class="muted-dash">—</span>@endif</strong>
                    <small>Rerata butir skala terhadap skala maks.</small>
                </div>
            </article>
            <article class="report-kpi" title="Responden yang mencatat kendala pelaksanaan">
                <span class="kpi-icon kpi-red"><x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" /></span>
                <div>
                    <span>Melaporkan kendala</span>
                    <strong>{{ number_format($kpi['issues'], 0, ',', '.') }}<small class="kpi-percent">({{ number_format($kpi['issue_rate'], 1, ',', '.') }}%)</small></strong>
                    <small>Responden dengan catatan kendala</small>
                </div>
            </article>
        </section>

        @if($kpi['responses'] === 0)
            <section class="report-empty">
                <span class="empty-chart-icon"><x-filament::icon icon="heroicon-o-chart-bar-square" class="h-7 w-7" /></span>
                <h2>Belum ada hasil untuk filter ini</h2>
                <p>Coba pilih mode, level, program, atau periode yang berbeda. Grafik akan terisi otomatis ketika ada hasil kuesioner {{ strtolower($audienceLabel) }} berstatus terkirim (termasuk hasil import).</p>
                <a href="{{ url()->current() }}" class="empty-reset">Tampilkan semua data</a>
            </section>
        @else
            <section class="report-chart-grid">
                <article class="report-panel report-trend-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">TREN RESPONS</span>
                            <h2>Perkembangan pengisian</h2>
                            <p>{{ $this->getPeriodLabel() }} · jumlah kuesioner yang dikirim</p>
                        </div>
                        <div class="panel-header-actions">
                            <span class="panel-badge"><x-filament::icon icon="heroicon-o-arrow-trending-up" class="h-4 w-4" /> Tren</span>
                            <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-trend" aria-label="Opsi grafik Perkembangan pengisian" title="Opsi grafik">
                                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    <div id="rp-trend" class="chart-area chart-trend"></div>
                </article>
                <article class="report-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">INDEKS PER ASPEK</span>
                            <h2>Indeks penilaian tiap bagian</h2>
                            <p>Skala 0–100 dari butir skala/rating pada setiap bagian</p>
                        </div>
                        <div class="panel-header-actions">
                            <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-section-index" aria-label="Opsi grafik Indeks penilaian tiap bagian" title="Opsi grafik">
                                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    @if(count($report['section_chart']['index_values']))
                        <div id="rp-section-index" class="chart-area chart-bars" style="height:{{ max(260, 48 * count($report['section_chart']['index_labels']) + 80) }}px"></div>
                    @else
                        <div class="chart-note">
                            <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
                            <span>Belum ada butir skala/rating pada data ini.</span>
                        </div>
                    @endif
                </article>
            </section>

            @if(count($report['lowest_questions']['values']))
                <section class="report-chart-grid">
                    <article class="report-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-overline">PRIORITAS PERBAIKAN</span>
                                <h2>Butir dengan indeks terendah</h2>
                                <p>Sepuluh pertanyaan skala dengan indeks terendah (0–100)</p>
                            </div>
                            <div class="panel-header-actions">
                                <span class="panel-badge neutral">Bukan nilai kelulusan</span>
                                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-lowest" aria-label="Opsi grafik Butir dengan indeks terendah" title="Opsi grafik">
                                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <div id="rp-lowest" class="chart-area chart-wide" style="height:{{ max(280, 34 * count($report['lowest_questions']['values']) + 80) }}px"></div>
                    </article>
                    <article class="report-panel">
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
                        <div id="rp-section-counts" class="chart-area chart-wide" style="height:{{ max(280, 42 * count($report['section_chart']['count_labels']) + 80) }}px"></div>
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

            @if(count($report['scale_stack']['series']))
                <section class="report-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">SEBARAN SKOR</span>
                            <h2>Distribusi skor per butir pertanyaan</h2>
                            <p>Persentase pilihan skor pada tiap butir skala/rating (maks. 20 butir pertama)</p>
                        </div>
                        <div class="panel-header-actions">
                            <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-scale-stack" aria-label="Opsi grafik Distribusi skor per butir pertanyaan" title="Opsi grafik">
                                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    <div id="rp-scale-stack" class="chart-area chart-stack" style="height:{{ max(320, 36 * count($report['scale_stack']['categories']) + 90) }}px"></div>
                </section>
            @endif

            @if(count($report['choice_stack']['series']))
                <section class="report-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">PILIHAN JAWABAN</span>
                            <h2>Sebaran jawaban pertanyaan pilihan</h2>
                            <p>Persentase setiap pilihan (Ya/Tidak, dropdown, dll.) pada tiap butir</p>
                        </div>
                        <div class="panel-header-actions">
                            <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-choice-stack" aria-label="Opsi grafik Sebaran jawaban pertanyaan pilihan" title="Opsi grafik">
                                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    <div id="rp-choice-stack" class="chart-area chart-stack" style="height:{{ max(320, 36 * count($report['choice_stack']['categories']) + 90) }}px"></div>
                </section>
            @endif

            @php($visibleBreakdowns = collect($breakdownMeta)->filter(fn ($meta, $key) => count($report['breakdowns'][$key]['labels'] ?? []) > 0))
            @if($visibleBreakdowns->isNotEmpty())
                <section class="report-detail-section">
                    <div class="detail-heading">
                        <div>
                            <span class="panel-overline">PROFIL & ASAL DATA</span>
                            <h2>Siapa yang mengisi dan di mana</h2>
                            <p>Dihitung dari data profil yang diimport atau terkunci saat pengisian.</p>
                        </div>
                    </div>
                    <div class="report-bd-grid">
                        @foreach($visibleBreakdowns as $key => $meta)
                            <article class="report-panel">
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
                                <div id="rp-bd-{{ $key }}" class="chart-area chart-bd"></div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(count($att['rows']))
                <section class="report-panel">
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
                <section class="report-chart-grid">
                    <article class="report-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-overline">KENDALA</span>
                                <h2>Proporsi kendala pelaksanaan</h2>
                                <p>Responden yang melaporkan kendala vs tanpa kendala</p>
                            </div>
                            <div class="panel-header-actions">
                                <button type="button" class="chart-header-menu-btn" data-chart-menu="rp-issue-ratio" aria-label="Opsi grafik Proporsi kendala pelaksanaan" title="Opsi grafik">
                                    <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <div id="rp-issue-ratio" class="chart-area chart-bd"></div>
                    </article>
                    <article class="report-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-overline">PENANGANAN</span>
                                <h2>Petugas penanganan kendala</h2>
                                <p>Jumlah kendala per petugas / tim yang menangani</p>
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

            <section class="report-detail-section">
                <div class="detail-heading">
                    <div>
                        <span class="panel-overline">RINCIAN LAPORAN</span>
                        <h2>Hasil berdasarkan bagian pertanyaan</h2>
                        <p>Bagian dan subpertanyaan mengikuti template kuesioner yang digunakan pada program.</p>
                    </div>
                    <span class="detail-count">{{ count($report['sections']) }} bagian</span>
                </div>
                @forelse($report['sections'] as $sectionIndex => $section)
                    <details class="section-accordion" @if($sectionIndex === 0) open @endif>
                        <summary>
                            <span class="section-index">{{ str_pad((string) ($sectionIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="section-summary-copy">
                                <strong>{{ $section['title'] }}</strong>
                                <small>{{ count($section['questions']) }} pertanyaan · {{ number_format($section['answer_count'], 0, ',', '.') }} jawaban terekam</small>
                            </span>
                            @if($section['index'] !== null)
                                <span class="score-pill">Indeks {{ number_format($section['index'], 1, ',', '.') }}</span>
                            @endif
                            <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 section-chevron" />
                        </summary>
                        <div class="section-table-wrap">
                            <table class="section-table">
                                <caption class="section-table-caption">Rincian jawaban — {{ $section['title'] }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Subpertanyaan</th>
                                        <th scope="col">Tipe jawaban</th>
                                        <th scope="col">Respons</th>
                                        <th scope="col">Rata-rata</th>
                                        <th scope="col">Indeks</th>
                                        <th scope="col">Sebaran jawaban</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($section['questions'] as $questionIndex => $question)
                                        <tr>
                                            <td data-label="Subpertanyaan" title="{{ $question['label'] }}">
                                                <span class="question-number">{{ $sectionIndex + 1 }}.{{ $questionIndex + 1 }}</span>
                                                <span class="question-label" title="{{ $question['label'] }}">{{ $question['label'] }}</span>
                                            </td>
                                            <td data-label="Tipe jawaban"><span class="type-tag">{{ $question['type'] }}</span></td>
                                            <td data-label="Respons">{{ number_format($question['answer_count'], 0, ',', '.') }}</td>
                                            <td data-label="Rata-rata">
                                                @if($question['average_score'] !== null)
                                                    <strong>{{ number_format($question['average_score'], 2, ',', '.') }}</strong>
                                                @else
                                                    <span class="muted-dash">—</span>
                                                @endif
                                            </td>
                                            <td data-label="Indeks">
                                                @if($question['index'] !== null)
                                                    <strong>{{ number_format($question['index'], 1, ',', '.') }}</strong>
                                                @else
                                                    <span class="muted-dash">—</span>
                                                @endif
                                            </td>
                                            <td data-label="Sebaran jawaban">
                                                @forelse($question['distribution'] as $dist)
                                                    <span class="dist-chip" title="{{ $dist['label'] }} · {{ $dist['count'] }} ({{ number_format($dist['pct'], 0) }}%)">
                                                        {{ $dist['label'] }} · {{ $dist['count'] }} ({{ number_format($dist['pct'], 0) }}%)
                                                    </span>
                                                @empty
                                                    <span class="muted-dash">—</span>
                                                @endforelse
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @empty
                    <div class="chart-note">Belum ada rincian jawaban yang dapat ditampilkan.</div>
                @endforelse
            </section>
        @endif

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
    </div>

    @once
        <script src="https://code.highcharts.com/highcharts.js"></script>
        <script src="https://code.highcharts.com/modules/exporting.js"></script>
        <script src="https://code.highcharts.com/modules/export-data.js"></script>
        <script src="https://code.highcharts.com/modules/full-screen.js"></script>
        <script src="https://code.highcharts.com/modules/offline-exporting.js"></script>
        <script src="https://code.highcharts.com/modules/accessibility.js"></script>
    @endonce

    <style>
        .kuk-report {
            --kr-ink: #172b4d;
            --kr-muted: #6b7b91;
            --kr-line: #e5ebf4;
            --kr-blue: #4169e1;
            --kr-bg: #f8faff;
            color: var(--kr-ink);
        }
        .report-hero {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            overflow: hidden;
            padding: 28px 32px;
            border-radius: 24px;
            background: linear-gradient(118deg, #122e68 0%, #244fbd 58%, #4978ef 100%);
            color: white;
            box-shadow: 0 16px 40px #214dbb20;
        }
        .report-hero:after {
            content: "";
            position: absolute;
            width: 380px;
            height: 380px;
            right: 9%;
            top: -265px;
            border: 1px solid #ffffff20;
            border-radius: 50%;
            box-shadow: 0 0 0 34px #ffffff08, 0 0 0 68px #ffffff06;
            pointer-events: none;
        }
        .report-hero-copy {
            position: relative;
            z-index: 1;
            max-width: 740px;
        }
        .report-eyebrow, .panel-overline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .13em;
        }
        .report-eyebrow {
            color: #dce8ff;
        }
        .eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #86efac;
            box-shadow: 0 0 0 4px #86efac22;
        }
        .report-hero h1 {
            margin: 9px 0 9px;
            font-size: clamp(23px, 3vw, 34px);
            line-height: 1.15;
            font-weight: 750;
            letter-spacing: -.045em;
            color: white;
        }
        .report-hero p {
            max-width: 720px;
            margin: 0;
            color: #e0eaff;
            font-size: 13px;
            line-height: 1.75;
        }
        .report-context {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 17px;
        }
        .report-context span {
            padding: 7px 11px;
            border: 1px solid #ffffff2b;
            border-radius: 999px;
            background: #ffffff0e;
            color: #eff5ff;
            font-size: 10px;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .hero-mark {
            position: relative;
            z-index: 1;
            width: 152px;
            height: 142px;
            flex: none;
            display: grid;
            place-items: center;
            margin-right: 16px;
        }
        .hero-mark-ring {
            position: absolute;
            border: 1px solid #ffffff30;
            border-radius: 50%;
        }
        .ring-one {
            width: 140px;
            height: 140px;
        }
        .ring-two {
            width: 100px;
            height: 100px;
            border-style: dashed;
        }
        .hero-mark-center {
            width: 64px;
            height: 64px;
            border-radius: 22px;
            display: grid;
            place-items: center;
            background: #ffffff1c;
            border: 1px solid #ffffff45;
            color: white;
            backdrop-filter: blur(6px);
        }
        .hero-float {
            position: absolute;
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            background: #fff;
            color: #2756c7;
            border-radius: 11px;
            box-shadow: 0 8px 18px #09245a35;
        }
        .float-one {
            top: 9px;
            right: 5px;
        }
        .float-two {
            left: 2px;
            bottom: 7px;
        }

        .report-filters, .report-panel, .report-kpi, .report-empty, .section-accordion {
            background: var(--filament-card-bg, #fff);
            border: 1px solid var(--kr-line);
            border-radius: 18px;
            box-shadow: 0 3px 12px #172b4d04;
        }
        .report-filters {
            padding: 18px 20px;
        }
        .filter-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }
        .filter-heading div {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .filter-heading strong {
            font-size: 13px;
        }
        .filter-heading span {
            font-size: 11px;
            color: var(--kr-muted);
        }
        .reset-filter {
            font-size: 11px;
            font-weight: 700;
            color: var(--kr-blue);
        }
        .filter-fields {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
        }
        .filter-fields label {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 6px;
        }
        .filter-fields label span {
            font-size: 10px;
            font-weight: 750;
            color: #596b84;
        }
        .filter-fields select, .filter-fields input[type=date] {
            width: 100%;
            min-width: 0;
            min-height: 42px;
            padding: 0 11px;
            border: 1px solid #dce4f0;
            border-radius: 11px;
            background: #fff;
            color: #273c5c;
            font-size: 12px;
            outline: none;
        }
        .filter-fields select:focus, .filter-fields input[type=date]:focus {
            border-color: #7195f4;
            box-shadow: 0 0 0 3px #4169e118;
        }
        .filter-fields .date-field[hidden] {
            display: none;
        }

        .filter-dropdown-wrap {
            position: relative;
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 6px;
        }
        .filter-field-label {
            font-size: 10px;
            font-weight: 750;
            color: #596b84;
        }
        .filter-dropdown-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
            min-width: 0;
            min-height: 42px;
            padding: 0 11px;
            border: 1px solid #dce4f0;
            border-radius: 11px;
            background: #fff;
            color: #273c5c;
            font-size: 12px;
            outline: none;
            cursor: pointer;
            text-align: left;
        }
        .filter-dropdown-trigger:focus {
            border-color: #7195f4;
            box-shadow: 0 0 0 3px #4169e118;
        }
        .filter-trigger-text {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .filter-count-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 7px;
            border-radius: 999px;
            background: #edf3ff;
            color: #315ee7;
            font-size: 10px;
            font-weight: 800;
            flex: none;
        }
        .filter-chevron {
            color: #8090a5;
            transition: transform .2s;
            flex: none;
        }
        .filter-dropdown-panel {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            right: 0;
            z-index: 50;
            max-height: 280px;
            display: flex;
            flex-direction: column;
            border: 1px solid #dce4f0;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 12px 30px #091e421a;
            overflow: hidden;
        }
        .filter-panel-search {
            padding: 8px;
            border-bottom: 1px solid #eef2f7;
        }
        .filter-search-input {
            width: 100%;
            height: 32px;
            padding: 0 10px;
            border: 1px solid #dce4f0;
            border-radius: 8px;
            font-size: 11px;
            outline: none;
        }
        .filter-search-input:focus {
            border-color: #7195f4;
        }
        .filter-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            border-bottom: 1px solid #eef2f7;
            background: #f8faff;
            font-size: 11px;
        }
        .panel-counter {
            color: #6b7b91;
            font-weight: 600;
            font-size: 10px;
        }
        .panel-quick-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .panel-quick-actions .divider {
            color: #cbd5e1;
            font-size: 10px;
        }
        .quick-btn {
            border: 0;
            background: transparent;
            padding: 0;
            color: #315ee7;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }
        .quick-btn:hover {
            text-decoration: underline;
        }
        .filter-options-list {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 6px;
            overflow-y: auto;
            max-height: 190px;
        }
        .filter-option-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 8px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 11px;
            color: #273c5c;
        }
        .filter-option-item:hover {
            background: #f1f5fd;
        }
        .filter-checkbox {
            width: 15px;
            height: 15px;
            border-radius: 4px;
            accent-color: #315ee7;
            cursor: pointer;
        }
        .filter-option-name {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .filter-option-empty {
            padding: 12px;
            text-align: center;
            color: #8996a9;
            font-size: 11px;
        }

        .apply-filter {
            display: inline-flex;
            grid-column: 1/-1;
            justify-self: start;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 42px;
            padding: 0 15px;
            border: 0;
            border-radius: 11px;
            background: #315ee7;
            color: white;
            font-size: 11px;
            font-weight: 750;
            white-space: nowrap;
            cursor: pointer;
        }
        .apply-filter:hover {
            background: #244fc9;
        }

        /* KPI Cards Grid */
        .report-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 13px;
        }
        @media (min-width: 1280px) {
            .report-kpis {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }
        .report-kpi {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 18px 16px;
            min-width: 0;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .report-kpi:hover {
            box-shadow: 0 6px 18px #172b4d08;
        }
        .kpi-icon {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            flex: none;
        }
        .kpi-blue { background: #edf3ff; color: #315ee7; }
        .kpi-violet { background: #f2edff; color: #7954d8; }
        .kpi-teal { background: #e8faf7; color: #078776; }
        .kpi-amber { background: #fff5e6; color: #b76b0c; }
        .kpi-green { background: #e7f8ee; color: #0a8a4b; }
        .kpi-red { background: #fdecec; color: #c53030; }

        .report-kpi > div {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .report-kpi > div > span {
            font-size: 11px;
            color: var(--kr-muted);
            line-height: 1.4;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .report-kpi strong {
            margin-top: 5px;
            font-size: 26px;
            line-height: 1.1;
            letter-spacing: -.045em;
            font-weight: 780;
        }
        .report-kpi small {
            margin-top: 5px;
            color: #8996a9;
            font-size: 10px;
            line-height: 1.4;
        }
        .report-kpi .kpi-percent {
            display: inline;
            margin: 0;
            font-size: 13px;
            color: var(--kr-muted);
            letter-spacing: 0;
        }

        /* Charts & Panels */
        .report-chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 460px), 1fr));
            gap: 15px;
        }
        .report-panel {
            padding: 20px;
            min-width: 0;
        }
        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
        }
        .panel-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .chart-header-menu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 1px solid var(--kr-line);
            border-radius: 9px;
            background: #ffffff;
            color: #64748b;
            cursor: pointer;
            transition: all .15s ease;
        }
        .chart-header-menu-btn:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #cbd5e1;
        }
        .chart-header-menu-btn:focus-visible {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }
        .panel-overline {
            color: #6580ba;
            font-size: 9px;
        }
        .panel-heading h2, .detail-heading h2 {
            margin: 5px 0 4px;
            font-size: 16px;
            font-weight: 760;
            letter-spacing: -.025em;
            color: var(--kr-ink);
        }
        .panel-heading p, .detail-heading p {
            margin: 0;
            color: var(--kr-muted);
            font-size: 11px;
            line-height: 1.55;
        }
        .panel-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 9px;
            border-radius: 9px;
            background: #eef4ff;
            color: #315ee7;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }
        .panel-badge.neutral {
            background: #f1f4f8;
            color: #68788e;
        }
        .chart-area {
            position: relative;
            width: 100%;
            min-width: 0;
        }
        .chart-trend {
            height: 290px;
            margin-top: 8px;
        }
        .chart-bars {
            height: 290px;
            margin-top: 8px;
        }
        .chart-score {
            height: 280px;
            margin-top: 8px;
        }
        .chart-wide {
            height: 330px;
            margin-top: 8px;
        }
        .chart-stack {
            margin-top: 8px;
        }
        .chart-bd {
            height: 290px;
            margin-top: 8px;
        }
        .report-bd-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }
        .chart-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 16px;
            margin-top: 14px;
            border: 1px solid #e2eafa;
            border-radius: 13px;
            background: #f7faff;
            color: #687a94;
            font-size: 12px;
            line-height: 1.65;
        }
        .chart-note svg {
            color: #5178d9;
            flex: none;
        }
        .report-empty {
            text-align: center;
            padding: 44px 22px;
        }
        .empty-chart-icon {
            display: grid;
            place-items: center;
            width: 54px;
            height: 54px;
            margin: 0 auto 14px;
            border-radius: 17px;
            background: #edf3ff;
            color: #315ee7;
        }
        .report-empty h2 {
            margin: 0 0 6px;
            font-size: 17px;
            font-weight: 750;
        }
        .report-empty p {
            max-width: 510px;
            margin: 0 auto 15px;
            color: var(--kr-muted);
            font-size: 12px;
            line-height: 1.7;
        }
        .empty-reset {
            font-size: 12px;
            color: #315ee7;
            font-weight: 750;
        }

        /* Detail Accordion & Tables */
        .report-detail-section {
            display: grid;
            gap: 11px;
        }
        .detail-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 2px;
        }
        .detail-count {
            padding: 7px 10px;
            border: 1px solid var(--kr-line);
            border-radius: 9px;
            color: #60728b;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }
        .section-accordion {
            overflow: hidden;
        }
        .section-accordion summary {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 16px 18px;
            list-style: none;
            cursor: pointer;
        }
        .section-accordion summary::-webkit-details-marker {
            display: none;
        }
        .section-index {
            display: grid;
            place-items: center;
            width: 35px;
            height: 35px;
            flex: none;
            border-radius: 11px;
            background: #edf3ff;
            color: #315ee7;
            font-size: 11px;
            font-weight: 800;
        }
        .section-summary-copy {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .section-summary-copy strong {
            font-size: 12px;
            font-weight: 750;
            line-height: 1.5;
        }
        .section-summary-copy small {
            color: var(--kr-muted);
            font-size: 10px;
        }
        .score-pill {
            padding: 6px 9px;
            border-radius: 9px;
            background: #eaf8f1;
            color: #087443;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }
        .section-chevron {
            color: #8090a5;
            transition: transform .18s;
        }
        .section-accordion[open] .section-chevron {
            transform: rotate(180deg);
        }

        .section-table-wrap {
            overflow-x: auto;
            border: 1px solid #e5ebf4;
            border-radius: 12px;
            background: var(--filament-card-bg, #fff);
        }
        .section-table {
            width: 100%;
            min-width: 760px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .section-table-caption {
            padding: 13px 16px;
            text-align: left;
            color: #263b59;
            font-size: 12px;
            font-weight: 750;
        }
        .section-table th, .section-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #e9eef5;
            font-size: 11px;
        }
        .section-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #f6f8fc;
            color: #7c8ba0;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-size: 9px;
            font-weight: 800;
            text-align: left;
        }
        .section-table td {
            color: #52647d;
            vertical-align: top;
        }
        .section-table tbody tr:nth-child(even) {
            background: #f9fbfe;
        }
        .section-table tbody tr:hover {
            background: #f0f5ff;
        }
        .section-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .section-table td:first-child {
            min-width: 240px;
        }
        .section-table td:last-child {
            min-width: 210px;
        }
        .question-number {
            display: inline-flex;
            min-width: 30px;
            margin-right: 8px;
            color: #7185a8;
            font-weight: 800;
            font-size: 10px;
        }
        .question-label {
            display: inline;
            line-height: 1.65;
            color: #263b59;
        }
        .type-tag {
            display: inline-flex;
            padding: 4px 7px;
            border-radius: 7px;
            background: #f0f4f9;
            color: #687991;
            font-size: 9px;
            white-space: nowrap;
        }
        .dist-chip {
            display: inline-flex;
            margin: 0 4px 4px 0;
            padding: 3px 7px;
            border-radius: 7px;
            background: #f0f4f9;
            color: #52647d;
            font-size: 9px;
            white-space: nowrap;
        }
        .att-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .att-pill {
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 750;
        }
        .att-pill.ok { background: #e7f8ee; color: #0a8a4b; }
        .att-pill.bad { background: #fdecec; color: #c53030; }
        .att-pill.neutral { background: #f1f4f8; color: #68788e; }
        .muted-dash {
            color: #a3adbb;
        }
        .report-disclaimer {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 15px 17px;
            border: 1px solid #dce8fb;
            border-radius: 15px;
            background: #f4f8ff;
            color: #4f6689;
        }
        .report-disclaimer svg {
            color: #3565d9;
            flex: none;
            margin-top: 1px;
        }
        .report-disclaimer p {
            margin: 0;
            font-size: 11px;
            line-height: 1.7;
        }
        .report-disclaimer strong {
            color: #284878;
        }

        /* Fullscreen Controls & Container */
        .report-fullscreen-tools {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 16px;
        }
        .report-fullscreen-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 0 14px;
            border: 1px solid #ffffff45;
            border-radius: 10px;
            background: #ffffff16;
            color: #fff;
            font-size: 11px;
            font-weight: 750;
            cursor: pointer;
            transition: background-color .18s ease, border-color .18s ease;
        }
        .report-fullscreen-button[hidden], .report-fullscreen-status[hidden] {
            display: none;
        }
        .report-fullscreen-button:hover {
            border-color: #ffffff80;
            background: #ffffff26;
        }
        .report-fullscreen-button:focus-visible {
            outline: 3px solid #bfdbfe;
            outline-offset: 2px;
        }
        .report-fullscreen-status {
            color: #fee2e2;
            font-size: 11px;
        }
        /* Whole Report Fullscreen */
        .kuk-report {
            transition: background-color .24s ease;
        }
        .kuk-report:fullscreen {
            box-sizing: border-box;
            width: 100%;
            height: 100%;
            overflow-y: auto;
            padding: clamp(16px, 2.5vw, 36px);
            background-color: #f1f5f9 !important;
            scrollbar-gutter: stable;
            animation: kukFullscreenFadeIn .16s ease-out;
        }
        .kuk-report:fullscreen > *:not(.report-fullscreen-floating):not(.chart-dropdown-menu) {
            width: 100%;
            max-width: 1560px;
            margin-left: auto;
            margin-right: auto;
            box-sizing: border-box;
        }
        .kuk-report:fullscreen .report-hero {
            flex-shrink: 0;
        }
        .dark .kuk-report:fullscreen,
        html.dark .kuk-report:fullscreen,
        .kuk-report.dark:fullscreen {
            background-color: #070b12 !important;
        }

        @keyframes kukFullscreenFadeIn {
            from {
                opacity: 0.96;
            }
            to {
                opacity: 1;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .kuk-report:fullscreen {
                animation: none;
            }
        }

        /* Floating Exit Fullscreen Button in Report Fullscreen */
        .report-fullscreen-floating {
            display: none;
            position: fixed;
            top: 20px;
            right: 28px;
            left: auto;
            width: auto;
            max-width: none;
            margin: 0 !important;
            z-index: 9999999;
            pointer-events: none;
        }
        .kuk-report:fullscreen .report-fullscreen-floating,
        .kuk-report:-webkit-full-screen .report-fullscreen-floating {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
        .report-fullscreen-floating-btn {
            pointer-events: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 18px;
            background: rgba(15, 23, 42, 0.92);
            color: #ffffff;
            border: 1px solid rgba(148, 163, 184, 0.35);
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 750;
            line-height: 1;
            white-space: nowrap;
            box-shadow: 0 12px 32px rgba(2, 6, 23, 0.42), 0 2px 8px rgba(2, 6, 23, 0.24);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            cursor: pointer;
            transition: all .18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .report-fullscreen-floating-btn:hover {
            background: #ef4444;
            border-color: #f87171;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 14px 34px rgba(239, 68, 68, 0.45);
        }
        .report-fullscreen-floating-btn:focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }
        .report-fullscreen-floating-btn svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            color: #fca5a5;
            transition: color .16s ease, transform .16s ease;
        }
        .report-fullscreen-floating-btn:hover svg {
            color: #ffffff;
            transform: scale(1.06);
        }
        @media (max-width: 768px) {
            .report-fullscreen-floating {
                top: 14px;
                right: 14px;
            }
            .report-fullscreen-floating-btn {
                min-height: 38px;
                padding: 0 14px;
                font-size: 11px;
            }
        }

        /* Individual Chart Fullscreen */
        .highcharts-fullscreen-chart,
        .highcharts-fullscreen-chart:fullscreen,
        .chart-area.is-single-chart-fullscreen,
        .chart-area.is-single-chart-fullscreen:fullscreen {
            box-sizing: border-box !important;
            background-color: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            scrollbar-gutter: stable;
            animation: kukFullscreenFadeIn .28s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .dark .highcharts-fullscreen-chart,
        html.dark .highcharts-fullscreen-chart,
        .dark .highcharts-fullscreen-chart:fullscreen,
        html.dark .highcharts-fullscreen-chart:fullscreen,
        .dark .chart-area.is-single-chart-fullscreen,
        html.dark .chart-area.is-single-chart-fullscreen,
        .dark .chart-area.is-single-chart-fullscreen:fullscreen,
        html.dark .chart-area.is-single-chart-fullscreen:fullscreen {
            background-color: #070b12 !important;
        }
        .highcharts-fullscreen-chart.has-fullscreen-data-table,
        .highcharts-fullscreen-chart.has-fullscreen-data-table:fullscreen,
        .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table,
        .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table:fullscreen {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            justify-content: flex-start !important;
            padding-bottom: 36px !important;
        }
        .highcharts-fullscreen-chart.has-fullscreen-data-table > .highcharts-container,
        .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table > .highcharts-container {
            flex: 0 0 auto !important;
            margin: 0 auto !important;
        }
        .highcharts-fullscreen-chart > .highcharts-data-table,
        .chart-area.is-single-chart-fullscreen > .highcharts-data-table {
            flex: 0 0 auto;
            width: calc(100% - clamp(32px, 5vw, 64px));
            max-width: 1480px;
            margin: 8px auto 28px !important;
            box-sizing: border-box;
        }

        /* Chart Header Floating Dropdown Menu */
        .chart-dropdown-menu {
            position: fixed;
            z-index: 999999;
            min-width: 220px;
            padding: 6px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08);
            transform-origin: top right;
            animation: chartDropdownIn .14s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes chartDropdownIn {
            from {
                opacity: 0;
                transform: scale(0.96) translateY(-4px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        .chart-dropdown-menu[hidden] {
            display: none !important;
        }
        .chart-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 8px 12px;
            border: none;
            background: transparent;
            color: #000000;
            font-size: 11.5px;
            font-weight: 600;
            text-align: left;
            border-radius: 8px;
            cursor: pointer;
            transition: background .12s ease, color .12s ease;
        }
        .chart-menu-item:hover {
            background: #f1f5f9;
            color: #000000;
        }
        .chart-menu-item svg {
            flex-shrink: 0;
            color: #1e293b;
            transition: color .12s ease;
        }
        .chart-menu-item:hover svg {
            color: #2563eb;
        }
        .chart-menu-divider {
            height: 1px;
            margin: 4px 6px;
            background: #e2e8f0;
        }
        .dark .chart-dropdown-menu,
        html.dark .chart-dropdown-menu {
            background: #0b0f19;
            border-color: #334155;
            box-shadow: 0 16px 42px rgba(0, 0, 0, 0.75), 0 2px 8px rgba(0, 0, 0, 0.5);
        }
        .dark .chart-menu-item,
        html.dark .chart-menu-item {
            color: #ffffff;
            font-weight: 600;
        }
        .dark .chart-menu-item:hover,
        html.dark .chart-menu-item:hover {
            background: #1e293b;
            color: #ffffff;
        }
        .dark .chart-menu-item svg,
        html.dark .chart-menu-item svg {
            color: #93c5fd;
        }
        .dark .chart-menu-item:hover svg,
        html.dark .chart-menu-item:hover svg {
            color: #60a5fa;
        }
        .dark .chart-menu-divider,
        html.dark .chart-menu-divider {
            background: #334155;
        }

        /* Highcharts Context Menu Styling - Strict Theme Matching */
        .highcharts-contextmenu {
            z-index: 999999 !important;
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 12px !important;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08) !important;
            padding: 6px !important;
            overflow: hidden !important;
        }
        .highcharts-contextmenu ul,
        .highcharts-contextmenu .highcharts-menu {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            list-style: none !important;
            border: none !important;
        }
        .highcharts-contextmenu li,
        .highcharts-contextmenu .highcharts-menu-item {
            padding: 8px 12px !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            color: #000000 !important;
            background: transparent !important;
            border-radius: 8px !important;
            cursor: pointer !important;
            transition: background .12s ease, color .12s ease !important;
        }
        .highcharts-contextmenu li:hover,
        .highcharts-contextmenu .highcharts-menu-item:hover {
            background: #f1f5f9 !important;
            color: #000000 !important;
        }
        .highcharts-contextmenu hr {
            border: none !important;
            border-top: 1px solid #e2e8f0 !important;
            margin: 4px 0 !important;
        }

        /* Dark Mode Context Menu */
        .dark .highcharts-contextmenu,
        html.dark .highcharts-contextmenu,
        .highcharts-fullscreen-chart.dark .highcharts-contextmenu,
        .dark .highcharts-fullscreen-chart .highcharts-contextmenu,
        html.dark .highcharts-fullscreen-chart .highcharts-contextmenu {
            background: #0b0f19 !important;
            border-color: #334155 !important;
            box-shadow: 0 16px 42px rgba(0, 0, 0, 0.75), 0 2px 8px rgba(0, 0, 0, 0.5) !important;
        }
        .dark .highcharts-contextmenu ul,
        html.dark .highcharts-contextmenu ul,
        .dark .highcharts-contextmenu .highcharts-menu,
        html.dark .highcharts-contextmenu .highcharts-menu {
            background: #0b0f19 !important;
        }
        .dark .highcharts-contextmenu li,
        html.dark .highcharts-contextmenu li,
        .dark .highcharts-contextmenu .highcharts-menu-item,
        html.dark .highcharts-contextmenu .highcharts-menu-item {
            color: #ffffff !important;
            background: transparent !important;
        }
        .dark .highcharts-contextmenu li:hover,
        html.dark .highcharts-contextmenu li:hover,
        .dark .highcharts-contextmenu .highcharts-menu-item:hover,
        html.dark .highcharts-contextmenu .highcharts-menu-item:hover {
            background: #1e293b !important;
            color: #ffffff !important;
        }
        .dark .highcharts-contextmenu hr,
        html.dark .highcharts-contextmenu hr {
            border-top-color: #334155 !important;
        }

        /* Highcharts Export "View Data Table" Styling */
        .kuk-report .highcharts-data-table,
        .highcharts-fullscreen-chart .highcharts-data-table {
            margin: 16px 0 8px;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #dce4f0;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        }
        .kuk-report .highcharts-data-table table,
        .highcharts-fullscreen-chart .highcharts-data-table table {
            width: 100%;
            min-width: 440px;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 11px;
        }
        .kuk-report .highcharts-data-table caption,
        .highcharts-fullscreen-chart .highcharts-data-table caption {
            padding: 12px 16px;
            text-align: left;
            color: #1e293b;
            font-size: 12.5px;
            font-weight: 750;
            letter-spacing: -0.01em;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            caption-side: top;
            display: table-caption;
        }
        .kuk-report .highcharts-data-table thead th,
        .highcharts-fullscreen-chart .highcharts-data-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 10px 14px;
            background: #f1f5f9;
            color: #475569;
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border-bottom: 2px solid #cbd5e1;
            white-space: nowrap;
            text-align: left;
        }
        .kuk-report .highcharts-data-table tbody th,
        .kuk-report .highcharts-data-table tbody td,
        .highcharts-fullscreen-chart .highcharts-data-table tbody th,
        .highcharts-fullscreen-chart .highcharts-data-table tbody td {
            padding: 10px 14px;
            border-bottom: 1px solid #eef2f6;
            color: #334155;
            vertical-align: middle;
            line-height: 1.45;
        }
        .kuk-report .highcharts-data-table tbody th,
        .highcharts-fullscreen-chart .highcharts-data-table tbody th {
            font-weight: 600;
            text-align: left;
            max-width: 320px;
            word-break: break-word;
        }
        .kuk-report .highcharts-data-table tbody td,
        .highcharts-fullscreen-chart .highcharts-data-table tbody td {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            white-space: nowrap;
        }
        .kuk-report .highcharts-data-table tbody tr:nth-child(even),
        .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .kuk-report .highcharts-data-table tbody tr:hover,
        .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover {
            background: #eff6ff;
        }
        .kuk-report .highcharts-data-table tbody tr:last-child th,
        .kuk-report .highcharts-data-table tbody tr:last-child td,
        .highcharts-fullscreen-chart .highcharts-data-table tbody tr:last-child th,
        .highcharts-fullscreen-chart .highcharts-data-table tbody tr:last-child td {
            border-bottom: 0;
        }

        /* Hover Feedback on Axis & Truncated Labels */
        .chart-axis-cat {
            display: inline-block;
            transition: color .15s ease;
            cursor: help;
        }
        .chart-axis-cat.is-cut {
            border-bottom: 1px dashed currentColor;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .report-chart-grid {
                grid-template-columns: 1fr;
            }
            .report-bd-grid {
                grid-template-columns: 1fr;
            }
            .filter-fields {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .apply-filter {
                grid-column: 1 / -1;
            }
            .report-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* STRICT 1 SINGLE COLUMN ON MOBILE (<= 768px) */
        @media (max-width: 768px) {
            .kuk-report {
                padding: 0;
            }
            .report-hero {
                flex-direction: column;
                align-items: flex-start;
                padding: 22px 20px;
                border-radius: 20px;
                gap: 16px;
            }
            .hero-mark {
                display: none;
            }
            .report-hero h1 {
                font-size: 22px;
            }
            .report-hero p {
                font-size: 12px;
            }
            .report-context {
                gap: 6px;
                margin-top: 14px;
            }
            .report-context span {
                font-size: 9.5px;
                padding: 6px 10px;
            }
            .report-fullscreen-tools {
                margin-top: 14px;
                width: 100%;
            }
            .report-fullscreen-button {
                width: 100%;
                min-height: 40px;
            }
            .report-filters {
                padding: 16px;
                border-radius: 16px;
            }
            .filter-heading {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            .filter-fields {
                grid-template-columns: 1fr !important;
                gap: 12px;
            }
            .apply-filter {
                grid-column: 1 / -1;
                width: 100%;
                min-height: 44px;
            }

            /* STRICT 1 COLUMN FOR KPIS */
            .report-kpis {
                grid-template-columns: 1fr !important;
                gap: 10px;
            }
            .report-kpi {
                display: flex;
                flex-direction: row;
                align-items: center;
                gap: 14px;
                padding: 14px 16px;
                border-radius: 14px;
            }
            .kpi-icon {
                width: 44px;
                height: 44px;
                border-radius: 12px;
                flex: none;
            }
            .report-kpi strong {
                font-size: 22px;
                margin-top: 2px;
            }
            .report-kpi small {
                font-size: 9.5px;
                margin-top: 2px;
            }

            /* STRICT 1 COLUMN FOR ALL CHARTS */
            .report-chart-grid {
                grid-template-columns: 1fr !important;
                gap: 14px;
            }
            .report-bd-grid {
                grid-template-columns: 1fr !important;
                gap: 14px;
            }
            .report-panel {
                padding: 16px;
                border-radius: 16px;
            }
            .panel-heading h2, .detail-heading h2 {
                font-size: 14.5px;
            }
            .panel-heading p, .detail-heading p {
                font-size: 10.5px;
            }
            .chart-trend, .chart-bars, .chart-score {
                height: 280px;
            }
            .chart-bd {
                height: 280px;
            }
            .chart-wide {
                height: 310px;
            }

            /* Accordion & Details */
            .section-accordion summary {
                padding: 13px 14px;
                gap: 10px;
            }
            .section-index {
                width: 30px;
                height: 30px;
                font-size: 10px;
            }
            .section-summary-copy strong {
                font-size: 11.5px;
            }
            .section-summary-copy small {
                font-size: 9.5px;
            }
            .score-pill {
                font-size: 9px;
                padding: 5px 7px;
            }

            /* Table transformation on mobile */
            .section-table-wrap {
                overflow: visible;
                border: 0;
                background: transparent;
            }
            .section-table {
                display: block;
                min-width: 0;
            }
            .section-table caption {
                display: block;
            }
            .section-table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                border: 0;
            }
            .section-table tbody {
                display: grid;
                gap: 10px;
            }
            .section-table tbody tr {
                display: grid;
                gap: 0;
                padding: 6px 14px;
                border: 1px solid #e5ebf4;
                border-radius: 12px;
                background: var(--filament-card-bg, #fff);
                box-shadow: 0 2px 8px #172b4d08;
            }
            .section-table tbody tr:nth-child(even) {
                background: var(--filament-card-bg, #fff);
            }
            .section-table tbody tr:hover {
                background: var(--filament-card-bg, #fff);
            }
            .section-table td, .section-table td:first-child, .section-table td:last-child {
                display: grid;
                grid-template-columns: minmax(95px, 36%) minmax(0, 1fr);
                gap: 10px;
                min-width: 0;
                padding: 9px 0;
                border-bottom: 1px solid #edf1f7;
            }
            .section-table td::before {
                content: attr(data-label);
                color: #75849a;
                font-size: 9px;
                font-weight: 750;
            }
            .section-table td:first-child {
                align-items: start;
            }
            .section-table td:last-child {
                border-bottom: 0;
            }
            .section-table .question-number {
                min-width: 0;
                margin-right: 5px;
            }
            .section-table .question-label {
                overflow-wrap: anywhere;
            }
            .section-table .dist-chip {
                white-space: normal;
            }

            .report-disclaimer {
                padding: 13px;
                border-radius: 14px;
            }
            .report-disclaimer p {
                font-size: 10.5px;
            }
            .kuk-report:fullscreen {
                padding: 12px;
            }
        }

        /* DARK MODE SUPPORT */
        html.dark .kuk-report, .dark .kuk-report {
            --kr-ink: #ffffff;
            --kr-muted: #e2e8f0;
            --kr-line: #334155;
            --kr-bg: #0b0f19;
            color: #ffffff;
        }
        html.dark .kuk-report:fullscreen, .dark .kuk-report:fullscreen {
            background-color: #070b12 !important;
        }
        html.dark .report-filters, html.dark .report-panel, html.dark .report-kpi,
        html.dark .report-empty, html.dark .section-accordion,
        .dark .report-filters, .dark .report-panel, .dark .report-kpi,
        .dark .report-empty, .dark .section-accordion {
            background: #0f172a;
            border-color: #334155;
            box-shadow: none;
        }
        html.dark .filter-fields select, html.dark .filter-fields input[type=date],
        .dark .filter-fields select, .dark .filter-fields input[type=date] {
            background: #0b0f19;
            border-color: #334155;
            color: #ffffff;
            font-weight: 600;
        }
        html.dark .filter-fields label span, .dark .filter-fields label span,
        html.dark .filter-field-label, .dark .filter-field-label {
            color: #ffffff;
            font-weight: 700;
        }
        html.dark .filter-dropdown-trigger, .dark .filter-dropdown-trigger {
            background: #0b0f19;
            border-color: #334155;
            color: #ffffff;
            font-weight: 600;
        }
        html.dark .filter-count-badge, .dark .filter-count-badge {
            background: #1e2d48;
            color: #93c5fd;
        }
        html.dark .filter-dropdown-panel, .dark .filter-dropdown-panel {
            background: #0f172a;
            border-color: #334155;
            box-shadow: 0 14px 36px #00000080;
        }
        html.dark .filter-panel-search, .dark .filter-panel-search {
            border-color: #2a3b53;
        }
        html.dark .filter-search-input, .dark .filter-search-input {
            background: #0b0f19;
            border-color: #334155;
            color: #ffffff;
        }
        html.dark .filter-panel-header, .dark .filter-panel-header {
            background: #0b0f19;
            border-color: #2a3b53;
        }
        html.dark .panel-counter, .dark .panel-counter {
            color: #ffffff;
            font-weight: 700;
        }
        html.dark .filter-option-item, .dark .filter-option-item {
            color: #ffffff;
        }
        html.dark .filter-option-item:hover, .dark .filter-option-item:hover {
            background: #1e293b;
        }
        html.dark .filter-option-empty, .dark .filter-option-empty {
            color: #94a3b8;
        }
        html.dark .panel-heading h2, html.dark .detail-heading h2, html.dark .report-kpi strong,
        html.dark .section-summary-copy strong, html.dark .question-label,
        .dark .panel-heading h2, .dark .detail-heading h2, .dark .report-kpi strong,
        .dark .section-summary-copy strong, .dark .question-label {
            color: #ffffff !important;
        }
        html.dark .panel-heading p, html.dark .detail-heading p,
        .dark .panel-heading p, .dark .detail-heading p {
            color: #ffffff !important;
        }
        html.dark .panel-overline, .dark .panel-overline {
            color: #93c5fd !important;
            font-weight: 750;
        }

        /* Highcharts Universal Axis Labels & Description Styling */
        .dark .highcharts-axis-labels text,
        html.dark .highcharts-axis-labels text,
        .dark .highcharts-yaxis-labels text,
        html.dark .highcharts-yaxis-labels text,
        .dark .highcharts-xaxis-labels text,
        html.dark .highcharts-xaxis-labels text,
        .dark .highcharts-axis-title,
        html.dark .highcharts-axis-title,
        .dark .highcharts-data-labels text,
        html.dark .highcharts-data-labels text,
        .dark .highcharts-legend-item text,
        html.dark .highcharts-legend-item text,
        .dark .highcharts-title,
        html.dark .highcharts-title,
        .dark .highcharts-subtitle,
        html.dark .highcharts-subtitle,
        .dark .chart-axis-cat,
        html.dark .chart-axis-cat,
        .dark .highcharts-label text,
        html.dark .highcharts-label text {
            fill: #ffffff !important;
            color: #ffffff !important;
        }

        :root:not(.dark) .highcharts-axis-labels text,
        html:not(.dark) .highcharts-axis-labels text,
        :root:not(.dark) .highcharts-yaxis-labels text,
        html:not(.dark) .highcharts-yaxis-labels text,
        :root:not(.dark) .highcharts-xaxis-labels text,
        html:not(.dark) .highcharts-xaxis-labels text,
        :root:not(.dark) .highcharts-axis-title,
        html:not(.dark) .highcharts-axis-title,
        :root:not(.dark) .highcharts-data-labels text,
        html:not(.dark) .highcharts-data-labels text,
        :root:not(.dark) .highcharts-legend-item text,
        html:not(.dark) .highcharts-legend-item text,
        :root:not(.dark) .highcharts-title,
        html:not(.dark) .highcharts-title,
        :root:not(.dark) .chart-axis-cat,
        html:not(.dark) .chart-axis-cat,
        :root:not(.dark) .highcharts-label text,
        html:not(.dark) .highcharts-label text {
            fill: #000000 !important;
            color: #000000 !important;
        }
        html.dark .chart-header-menu-btn {
            background: #0b0f19;
            border-color: #334155;
            color: #ffffff;
        }
        html.dark .chart-header-menu-btn:hover {
            background: #1e293b;
            color: #ffffff;
            border-color: #64748b;
        }
        html.dark .section-table th, .dark .section-table th {
            background: #0b0f19;
            color: #ffffff !important;
            font-weight: 800;
            border-color: #334155;
        }
        html.dark .section-table td, html.dark .filter-heading span, html.dark .report-kpi > div > span,
        .dark .section-table td, .dark .filter-heading span, .dark .report-kpi > div > span {
            color: #ffffff !important;
            border-color: #1e293b;
        }
        html.dark .section-table tbody tr:nth-child(even),
        .dark .section-table tbody tr:nth-child(even) {
            background: #0d1527;
        }
        html.dark .section-table tbody tr:hover,
        .dark .section-table tbody tr:hover {
            background: #16243d;
        }
        html.dark .chart-note, html.dark .report-disclaimer,
        .dark .chart-note, .dark .report-disclaimer {
            background: #0f1c30;
            border-color: #223759;
            color: #ffffff;
        }
        html.dark .report-disclaimer strong, .dark .report-disclaimer strong {
            color: #ffffff;
        }
        html.dark .dist-chip, .dark .dist-chip,
        html.dark .att-pill.neutral, .dark .att-pill.neutral {
            background: #0b0f19;
            color: #ffffff;
            border: 1px solid #334155;
        }
        html.dark .section-table-wrap, .dark .section-table-wrap {
            border-color: #334155;
            background: #0f172a;
        }
        html.dark .section-table-caption, .dark .section-table-caption {
            color: #ffffff;
            font-weight: 800;
        }
        @media (max-width: 768px) {
            .dark .section-table tbody tr {
                border-color: #334155;
                background: #0f172a;
                box-shadow: none;
            }
            .dark .section-table td {
                border-color: #1e293b;
            }
            .dark .section-table td::before {
                color: #cbd5e1;
            }
        }
        /* Dark mode data table */
        .dark .kuk-report .highcharts-data-table,
        html.dark .kuk-report .highcharts-data-table,
        .dark .highcharts-fullscreen-chart .highcharts-data-table,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table {
            border-color: #334155;
            background: #0f172a;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
        }
        .dark .kuk-report .highcharts-data-table caption,
        html.dark .kuk-report .highcharts-data-table caption,
        .dark .highcharts-fullscreen-chart .highcharts-data-table caption,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table caption {
            background: #0b0f19;
            color: #ffffff !important;
            font-weight: 800;
            border-bottom-color: #334155;
        }
        .dark .kuk-report .highcharts-data-table thead th,
        html.dark .kuk-report .highcharts-data-table thead th,
        .dark .highcharts-fullscreen-chart .highcharts-data-table thead th,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table thead th {
            background: #070b12;
            color: #ffffff !important;
            font-weight: 800;
            border-bottom-color: #334155;
        }
        .dark .kuk-report .highcharts-data-table tbody th,
        .dark .kuk-report .highcharts-data-table tbody td,
        html.dark .kuk-report .highcharts-data-table tbody th,
        html.dark .kuk-report .highcharts-data-table tbody td,
        .dark .highcharts-fullscreen-chart .highcharts-data-table tbody th,
        .dark .highcharts-fullscreen-chart .highcharts-data-table tbody td,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody th,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody td {
            border-bottom-color: #1e293b;
            color: #ffffff !important;
        }
        .dark .kuk-report .highcharts-data-table tbody tr:nth-child(even),
        html.dark .kuk-report .highcharts-data-table tbody tr:nth-child(even),
        .dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even),
        html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even) {
            background: #0d1527;
        }
        .dark .kuk-report .highcharts-data-table tbody tr:hover,
        html.dark .kuk-report .highcharts-data-table tbody tr:hover,
        .dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover,
        html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover {
            background: #16243d;
        }
    </style>

    <script>
        (() => {
            const report = @json($report);

            const escapeHtml = (str) => {
                if (typeof str !== 'string') return str ?? '';
                return str
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const formatCatLabel = (val, maxDesktop = 44, maxMobile = 20) => {
                if (!val) return '';
                const text = String(val);
                const isMobile = window.innerWidth < 640;
                const activeFsElement = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
                const isChartFullscreen = Boolean(activeFsElement && activeFsElement.classList && activeFsElement.classList.contains('chart-area'));
                const maxLen = isMobile ? maxMobile : (isChartFullscreen ? Math.max(maxDesktop, 64) : maxDesktop);
                const escapedFull = escapeHtml(text);
                const isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                const catColor = isDark ? '#ffffff' : '#000000';
                if (text.length <= maxLen) {
                    return `<span class="chart-axis-cat" style="color:${catColor};font-weight:600;" title="${escapedFull}">${escapedFull}</span>`;
                }
                const disp = text.substring(0, maxLen - 1) + '…';
                const maxW = isMobile ? '120px' : (isChartFullscreen ? '420px' : '240px');
                return `<span class="chart-axis-cat is-cut" title="${escapedFull}" style="color:${catColor};font-weight:600;cursor:help;display:inline-block;max-width:${maxW};overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escapeHtml(disp)}</span>`;
            };

            const isSingleChartInFullscreen = (chart) => {
                if (!chart || !chart.renderTo) return false;
                const activeFsElement = (
                    document.fullscreenElement ||
                    document.webkitFullscreenElement ||
                    document.mozFullScreenElement ||
                    document.msFullscreenElement
                );
                return Boolean(chart.fullscreen?.isOpen || activeFsElement === chart.renderTo);
            };

            const getTableElement = (chart, chartId) => {
                if (chart && chart.dataTableDiv && chart.dataTableDiv.parentNode) {
                    return chart.dataTableDiv;
                }
                const renderEl = chart?.renderTo || (chartId ? document.getElementById(chartId) : null);
                if (!renderEl) return null;
                if (renderEl.querySelector('.highcharts-data-table')) {
                    return renderEl.querySelector('.highcharts-data-table');
                }
                const panel = renderEl.closest('.report-panel') || renderEl.parentNode;
                return panel ? panel.querySelector('.highcharts-data-table') : null;
            };

            const isTableShowing = (chart, chartId) => {
                const table = getTableElement(chart, chartId);
                if (!table) {
                    if (chart) chart.isDataTableVisible = false;
                    return false;
                }
                const isVisible = table.style.display !== 'none' && !table.hidden && (table.offsetHeight > 0 || table.isConnected);
                if (chart) {
                    chart.isDataTableVisible = isVisible;
                }
                return isVisible;
            };

            const syncChartFullscreenLayout = (chart, chartId = null, shouldScrollToTable = false) => {
                if (!chart || !chart.renderTo || !chart.renderTo.isConnected) return;
                const renderEl = chart.renderTo;
                const panel = renderEl.closest('.report-panel') || renderEl.parentNode;
                const inSingleFs = isSingleChartInFullscreen(chart);
                const table = getTableElement(chart, chartId || renderEl.id);
                const tableVisible = Boolean(table && table.style.display !== 'none' && !table.hidden);

                renderEl.classList.toggle('is-single-chart-fullscreen', inSingleFs);

                if (inSingleFs) {
                    if (table && tableVisible) {
                        if (table.parentElement !== renderEl) {
                            renderEl.appendChild(table);
                        }
                        renderEl.classList.add('has-fullscreen-data-table');
                        const rect = renderEl.getBoundingClientRect();
                        const targetWidth = Math.max(320, Math.round(renderEl.clientWidth || rect.width || window.innerWidth));
                        const targetHeight = Math.max(400, Math.round((window.innerHeight || rect.height || 760) * 0.62));
                        chart.setSize(targetWidth, targetHeight, false);
                        chart.redraw(false);

                        if (shouldScrollToTable) {
                            setTimeout(() => {
                                try {
                                    table.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                } catch (e) {}
                            }, 60);
                        }
                    } else {
                        renderEl.classList.remove('has-fullscreen-data-table');
                        const rect = renderEl.getBoundingClientRect();
                        const targetWidth = Math.max(320, Math.round(renderEl.clientWidth || rect.width || window.innerWidth));
                        const targetHeight = Math.max(320, Math.round(window.innerHeight || rect.height || 760));
                        chart.setSize(targetWidth, targetHeight, false);
                        chart.redraw(false);
                    }
                } else {
                    renderEl.classList.remove('has-fullscreen-data-table');
                    if (table && panel && table.parentElement === renderEl) {
                        panel.insertBefore(table, renderEl.nextSibling);
                    }
                }
            };

            const ensureTableElement = (chart, chartId) => {
                let table = getTableElement(chart, chartId);
                if (!table && chart) {
                    if (typeof chart.getTable === 'function') {
                        try {
                            const div = document.createElement('div');
                            div.className = 'highcharts-data-table';
                            div.innerHTML = chart.getTable();
                            const renderEl = chart.renderTo || (chartId ? document.getElementById(chartId) : null);
                            if (renderEl) {
                                if (isSingleChartInFullscreen(chart)) {
                                    renderEl.appendChild(div);
                                } else if (renderEl.parentNode) {
                                    renderEl.parentNode.insertBefore(div, renderEl.nextSibling);
                                }
                            }
                            chart.dataTableDiv = div;
                            table = div;
                        } catch (e) {}
                    }
                    if (!table && typeof chart.viewData === 'function') {
                        try {
                            if (chart.options?.exporting) {
                                chart.options.exporting.showTable = false;
                            }
                            chart.isDataTableVisible = false;
                            chart.viewData();
                            table = getTableElement(chart, chartId);
                        } catch (e) {}
                    }
                }
                if (table && typeof chart?.getTable === 'function' && !table.querySelector('table')) {
                    try {
                        table.innerHTML = chart.getTable();
                    } catch (e) {}
                }
                return table;
            };

            const toggleTable = (chart, chartId) => {
                if (!chart) return;
                const isShowing = isTableShowing(chart, chartId);
                const table = getTableElement(chart, chartId);

                if (isShowing) {
                    if (typeof chart.hideData === 'function') {
                        try { chart.hideData(); } catch (e) {}
                    }
                    if (chart.options?.exporting) {
                        chart.options.exporting.showTable = false;
                    }
                    if (chart.dataTableDiv) {
                        chart.dataTableDiv.style.display = 'none';
                        chart.dataTableDiv.hidden = true;
                    }
                    if (table) {
                        table.style.display = 'none';
                        table.hidden = true;
                    }
                    chart.isDataTableVisible = false;
                    syncChartFullscreenLayout(chart, chartId, false);
                } else {
                    if (typeof chart.viewData === 'function') {
                        try { chart.viewData(); } catch (e) {}
                    }
                    const newTable = ensureTableElement(chart, chartId);
                    if (newTable) {
                        newTable.style.display = '';
                        newTable.hidden = false;
                    }
                    if (chart.options?.exporting) {
                        chart.options.exporting.showTable = true;
                    }
                    chart.isDataTableVisible = true;
                    syncChartFullscreenLayout(chart, chartId, true);
                }
            };

            const renderCharts = () => {
                if (!window.Highcharts) return;

                const dark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                const axisText = dark ? '#ffffff' : '#000000';
                const gridLine = dark ? '#263345' : '#e2e8f0';
                const axisLine = dark ? '#334155' : '#cbd5e1';
                const dataLabelText = dark ? '#ffffff' : '#000000';
                const palette = ['#4169e1', '#10b981', '#f59e0b', '#ef4444', '#7c3aed', '#06b6d4', '#84cc16', '#ec4899', '#64748b'];

                Highcharts.setOptions({
                    lang: {
                        thousandsSep: '.',
                        decimalPoint: ',',
                        noData: 'Belum ada data',
                        viewFullscreen: 'Tampilkan layar penuh',
                        exitFullscreen: 'Sembunyikan layar penuh',
                        viewData:'Lihat data tabel',
                        hideData: 'Sembunyikan data tabel',
                        downloadCSV: 'Unduh CSV',
                        downloadXLS: 'Unduh Excel',
                        downloadPNG: 'Unduh gambar PNG',
                        downloadJPEG: 'Unduh gambar JPEG',
                        downloadPDF: 'Unduh dokumen PDF',
                        downloadSVG: 'Unduh vektor SVG',
                        printChart: 'Cetak grafik'
                    },
                    navigation: {
                        menuStyle: {
                            background: dark ? '#0b0f19' : '#ffffff',
                            border: dark ? '1px solid #334155' : '1px solid #cbd5e1',
                            padding: '6px',
                            borderRadius: '12px',
                            boxShadow: dark ? '0 16px 42px rgba(0, 0, 0, 0.75)' : '0 14px 34px rgba(15, 23, 42, 0.16)'
                        },
                        menuItemStyle: {
                            padding: '8px 12px',
                            color: dark ? '#ffffff' : '#000000',
                            background: 'transparent',
                            fontSize: '11.5px',
                            fontWeight: '600',
                            borderRadius: '8px',
                            cursor: 'pointer',
                            transition: 'background .12s ease'
                        },
                        menuItemHoverStyle: {
                            background: dark ? '#1e293b' : '#f1f5f9',
                            color: dark ? '#ffffff' : '#000000'
                        }
                    },
                    credits: { enabled: false },
                    colors: palette,
                    chart: {
                        style: { fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif' }
                    },
                    title: { style: { fontSize: '14px', fontWeight: '800', color: dark ? '#ffffff' : '#000000' } },
                    xAxis: {
                        labels: {
                            autoRotation: false,
                            rotation: 0
                        }
                    },
                    yAxis: {
                        labels: {
                            autoRotation: false,
                            rotation: 0
                        }
                    },
                    tooltip: {
                        useHTML: true,
                        borderRadius: 10,
                        shadow: false,
                        backgroundColor: dark ? '#0b0f19' : '#ffffff',
                        borderColor: dark ? '#334155' : '#cbd5e1',
                        borderWidth: 1,
                        style: {
                            fontSize: '11px',
                            color: dark ? '#ffffff' : '#000000'
                        }
                    }
                });

                const menuItemsList = [
                    'viewFullscreen',
                    'printChart',
                    'separator',
                    'downloadPNG',
                    'downloadJPEG',
                    'downloadSVG',
                    'downloadPDF',
                    'separator',
                    'downloadCSV',
                    'downloadXLS',
                    'viewData'
                ];

                const exp = {
                    enabled: true,
                    local: true,
                    libURL: 'https://code.highcharts.com/{version}/lib/',
                    filename: 'laporan-kuesioner-{{ $audience }}',
                    menuItemDefinitions: {
                        viewFullscreen: {
                            textKey: 'viewFullscreen',
                            onclick: function() {
                                if (this.fullscreen) {
                                    this.fullscreen.toggle();
                                }
                            }
                        },
                        viewData: {
                            textKey: 'viewData',
                            onclick: function() {
                                toggleTable(this, this.renderTo?.id);
                            }
                        }
                    },
                    buttons: {
                        contextButton: {
                            enabled: false, // Hidden in normal mode inside chart canvas; rendered in .panel-heading
                            align: 'right',
                            verticalAlign: 'top',
                            x: 0,
                            y: 0,
                            symbolStroke: axisText,
                            symbolSize: 13,
                            theme: {
                                fill: 'transparent',
                                stroke: 'none',
                                'stroke-width': 0,
                                r: 6
                            },
                            menuItems: menuItemsList
                        }
                    }
                };

                const base = {
                    exporting: exp,
                    title: { text: null },
                    credits: { enabled: false }
                };

                const xCat = (cats, extra = {}) => {
                    const extraLabels = extra.labels || {};
                    const mergedExtra = { ...extra };
                    delete mergedExtra.labels;

                    return {
                        categories: cats,
                        lineColor: axisLine,
                        tickLength: 0,
                        labels: {
                            style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                            useHTML: true,
                            autoRotation: false,
                            rotation: 0,
                            formatter: function() { return formatCatLabel(this.value, 44, 20); },
                            ...extraLabels,
                            autoRotation: false,
                            rotation: 0
                        },
                        ...mergedExtra
                    };
                };

                const yVal = (extra = {}) => ({
                    title: { text: null },
                    min: 0,
                    gridLineColor: gridLine,
                    labels: { style: { color: axisText, fontSize: '10px', fontWeight: '600' } },
                    ...extra
                });

                const legend = {
                    itemStyle: { color: dark ? '#ffffff' : '#000000', fontSize: '10.5px', fontWeight: '700' },
                    itemHoverStyle: { color: dark ? '#93c5fd' : '#2563eb' }
                };

                const make = (id, options) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    const panel = el.closest('.report-panel');
                    const headingTitle = panel?.querySelector('.panel-heading h2')?.textContent?.trim() || 'Grafik Laporan';
                    const headingSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
                    const tableCaption = 'Tabel Data: ' + headingTitle;

                    const mergedChart = {
                        spacingTop: 12,
                        spacingRight: 14,
                        spacingBottom: 12,
                        spacingLeft: 8,
                        ...(options.chart || {}),
                        events: {
                            fullscreenOpen: function() {
                                const chart = this;
                                if (floatingMenu && chart.renderTo && floatingMenu.parentElement !== chart.renderTo) {
                                    chart.renderTo.append(floatingMenu);
                                }
                                chart.reportAxisLabels = chart.xAxis.map(axis => ({ ...axis.options.labels }));
                                chart.xAxis.forEach(axis => {
                                    axis.update({
                                        labels: {
                                            useHTML: false,
                                            step: axis.horiz && axis.categories
                                                ? Math.max(1, Math.ceil(axis.categories.length / Math.max(2, Math.floor(chart.chartWidth / 110))))
                                                : 1,
                                            style: {
                                                ...axis.options.labels.style,
                                                ...(!axis.horiz ? {
                                                    width: chart.chartWidth < 900 ? '180px' : '280px',
                                                    textOverflow: 'ellipsis'
                                                } : {})
                                            },
                                            formatter: function() {
                                                const value = String(this.value ?? '');
                                                const maxLength = this.axis.horiz ? 18 : (chart.chartWidth < 900 ? 28 : 44);

                                                return value.length > maxLength
                                                    ? value.substring(0, maxLength - 1) + '…'
                                                    : value;
                                            }
                                        }
                                    }, false);
                                });
                                [40, 120, 250, 450].forEach(delay => {
                                    setTimeout(() => {
                                        if (chart && chart.renderTo && chart.renderTo.isConnected && typeof chart.reflow === 'function') {
                                            syncChartFullscreenLayout(chart, el.id, false);
                                        }
                                    }, delay);
                                });
                                window.requestAnimationFrame(() => {
                                    setTimeout(() => {
                                        chart.update({
                                            chart: {
                                                backgroundColor: dark ? '#070b12' : '#ffffff',
                                                spacingTop: 28,
                                                spacingRight: 32,
                                                spacingBottom: 24,
                                                spacingLeft: 24
                                            },
                                            title: {
                                                text: headingTitle,
                                                align: 'left',
                                                style: {
                                                    fontSize: '18px',
                                                    fontWeight: '800',
                                                    color: dark ? '#ffffff' : '#000000',
                                                    letterSpacing: '-0.02em',
                                                    fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                                                },
                                                margin: 16
                                            },
                                            subtitle: {
                                                text: headingSubtitle,
                                                align: 'left',
                                                style: {
                                                    fontSize: '12px',
                                                    color: dark ? '#ffffff' : '#000000',
                                                    fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                                                },
                                                margin: 24
                                            },
                                            exporting: {
                                                buttons: {
                                                    contextButton: {
                                                        enabled: true,
                                                        symbolStroke: dark ? '#ffffff' : '#000000',
                                                        align: 'right',
                                                        verticalAlign: 'top',
                                                        x: -12,
                                                        y: 12,
                                                        onclick: () => openFloatingMenu(el.id),
                                                        theme: {
                                                            fill: 'transparent',
                                                            stroke: 'none',
                                                            'stroke-width': 0,
                                                            r: 6,
                                                            states: {
                                                                hover: {
                                                                    fill: dark ? '#1e293b' : '#f1f5f9',
                                                                    stroke: dark ? '#334155' : '#cbd5e1',
                                                                    style: { color: dark ? '#ffffff' : '#000000' }
                                                                },
                                                                select: {
                                                                    fill: dark ? '#1e293b' : '#f1f5f9',
                                                                    stroke: dark ? '#334155' : '#cbd5e1',
                                                                    style: { color: dark ? '#ffffff' : '#000000' }
                                                                }
                                                            }
                                                        }
                                                    }
                                                },
                                                menuItemDefinitions: {
                                                    viewFullscreen: {
                                                        text: 'Sembunyikan layar penuh',
                                                        onclick: function() {
                                                            if (this.fullscreen) {
                                                                this.fullscreen.close();
                                                            } else if (document.fullscreenElement) {
                                                                document.exitFullscreen();
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }, false);
                                        syncChartFullscreenLayout(chart, el.id, false);
                                        chart.redraw(true);
                                    }, 80);
                                });
                            },
                            fullscreenClose: function() {
                                const chart = this;
                                hideFloatingMenu();
                                syncChartFullscreenLayout(chart, el.id, false);
                                if (floatingMenuHome && floatingMenu.parentElement !== floatingMenuHome) {
                                    floatingMenuHome.insertBefore(
                                        floatingMenu,
                                        floatingMenuHomeNextSibling?.parentElement === floatingMenuHome
                                            ? floatingMenuHomeNextSibling
                                            : null
                                    );
                                }
                                [40, 120, 250, 450].forEach(delay => {
                                    setTimeout(() => {
                                        if (chart && chart.renderTo && chart.renderTo.isConnected && typeof chart.reflow === 'function') {
                                            chart.reflow();
                                        }
                                    }, delay);
                                });
                                window.requestAnimationFrame(() => {
                                    setTimeout(() => {
                                        chart.update({
                                            chart: {
                                                backgroundColor: 'transparent',
                                                spacingTop: 12,
                                                spacingRight: 14,
                                                spacingBottom: 12,
                                                spacingLeft: 8
                                            },
                                            title: { text: null },
                                            subtitle: { text: null },
                                            exporting: {
                                                buttons: {
                                                    contextButton: {
                                                        enabled: false
                                                    }
                                                },
                                                menuItemDefinitions: {
                                                    viewFullscreen: {
                                                        text: 'Tampilkan layar penuh',
                                                        onclick: function() {
                                                            if (this.fullscreen) {
                                                                this.fullscreen.open();
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }, false);
                                        chart.xAxis.forEach((axis, index) => {
                                            if (chart.reportAxisLabels?.[index]) {
                                                axis.update({ labels: chart.reportAxisLabels[index] }, false);
                                            }
                                        });
                                        chart.reflow();
                                        chart.redraw(true);
                                    }, 80);
                                });
                            },
                            ...(options.chart?.events || {})
                        }
                    };

                    Highcharts.chart(el, {
                        ...base,
                        ...options,
                        chart: mergedChart,
                        exporting: {
                            ...exp,
                            tableCaption: tableCaption,
                            chartOptions: {
                                title: {
                                    text: headingTitle,
                                    align: 'left',
                                    style: {
                                        fontSize: '16px',
                                        fontWeight: '750',
                                        color: dark ? '#ffffff' : '#000000'
                                    }
                                },
                                subtitle: {
                                    text: headingSubtitle,
                                    align: 'left',
                                    style: {
                                        fontSize: '11px',
                                        color: dark ? '#ffffff' : '#000000'
                                    }
                                }
                            }
                        }
                    });
                };

                /* 1. Tren Perkembangan Pengisian */
                const trendLabelStep = Math.max(
                    1,
                    Math.ceil(report.trend.labels.length / Math.max(2, Math.floor((document.getElementById('rp-trend')?.clientWidth || 800) / 88)))
                );
                make('rp-trend', {
                    chart: { type: 'areaspline', backgroundColor: 'transparent' },
                    xAxis: xCat(report.trend.labels, {
                        labels: {
                            style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                            useHTML: false,
                            step: trendLabelStep,
                            autoRotation: false,
                            rotation: 0,
                            formatter: function() { return String(this.value || ''); }
                        }
                    }),
                    yAxis: yVal({ allowDecimals: false }),
                    legend: { enabled: false },
                    tooltip: {
                        shared: true,
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Respons masuk: <b>{point.y}</b> kuesioner</div>'
                    },
                    plotOptions: {
                        series: {
                            lineWidth: 3,
                            marker: { enabled: false, states: { hover: { enabled: true, radius: 5 } } },
                            fillOpacity: .12
                        }
                    },
                    series: [{
                        name: 'Respons',
                        data: report.trend.values,
                        color: '#4169e1',
                        fillColor: {
                            linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
                            stops: [[0, 'rgba(65,105,225,.25)'], [1, 'rgba(65,105,225,0.01)']]
                        }
                    }]
                });

                /* 2. Indeks Penilaian Tiap Bagian */
                const sectionIndexData = report.section_chart.index_values.map(val => {
                    let color = '#10b981';
                    if (val < 70) color = '#f59e0b';
                    else if (val < 80) color = '#4169e1';
                    return { y: val, color: color };
                });
                make('rp-section-index', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(report.section_chart.index_labels, {
                        labels: {
                            style: { color: axisText, fontSize: '10px' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 44, 20); }
                        }
                    }),
                    yAxis: yVal({
                        max: 100,
                        labels: { format: '{value}', style: { color: axisText, fontSize: '10px' } }
                    }),
                    legend: { enabled: false },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Indeks penilaian: <b style="color:' + (dark ? '#34d399' : '#059669') + '">{point.y:.1f}</b> / 100</div>'
                    },
                    plotOptions: {
                        bar: {
                            borderRadius: 6,
                            maxPointWidth: 38,
                            pointPadding: 0.1,
                            groupPadding: 0.15,
                            dataLabels: {
                                enabled: true,
                                format: '{y:.1f}',
                                style: { fontSize: '10px', fontWeight: '750', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [{ name: 'Indeks', data: sectionIndexData }]
                });

                /* 3. Butir dengan Indeks Terendah */
                make('rp-lowest', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(report.lowest_questions.labels, {
                        labels: {
                            style: { color: axisText, fontSize: '10px' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 46, 20); }
                        }
                    }),
                    yAxis: yVal({ max: 100 }),
                    legend: { enabled: false },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#fca5a5' : '#b91c1c') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Indeks butir: <b style="color:' + (dark ? '#f87171' : '#dc2626') + '">{point.y:.1f}</b> / 100</div>'
                    },
                    plotOptions: {
                        bar: {
                            borderRadius: 5,
                            maxPointWidth: 34,
                            pointPadding: 0.1,
                            groupPadding: 0.15,
                            colorByPoint: false,
                            dataLabels: {
                                enabled: true,
                                format: '{y:.1f}',
                                style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [{ name: 'Indeks', data: report.lowest_questions.values, color: '#ef4444' }]
                });

                /* 4. Distribusi Jumlah Jawaban per Aspek */
                make('rp-section-counts', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(report.section_chart.count_labels, {
                        lineColor: 'transparent',
                        labels: {
                            style: { color: axisText, fontSize: '10px' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 44, 20); }
                        }
                    }),
                    yAxis: yVal({ allowDecimals: false }),
                    legend: { enabled: false },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Total jawaban: <b>{point.y}</b></div>'
                    },
                    plotOptions: {
                        bar: {
                            borderRadius: 5,
                            maxPointWidth: 34,
                            pointPadding: 0.1,
                            groupPadding: 0.15,
                            dataLabels: {
                                enabled: true,
                                style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [{ name: 'Jawaban', data: report.section_chart.count_values, color: '#4169e1' }]
                });

                /* 5. Stacked Percent Bars: Skala & Pilihan */
                const stacked = (id, data, colors) => make(id, {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(data.categories, {
                        labels: {
                            style: { color: axisText, fontSize: '10px' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 46, 20); }
                        }
                    }),
                    yAxis: yVal({
                        max: 100,
                        labels: { format: '{value}%', style: { color: axisText, fontSize: '10px' } }
                    }),
                    legend: { ...legend },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:6px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">{series.name}: <b>{point.y}</b> ({point.percentage:.1f}%)</div>'
                    },
                    plotOptions: {
                        bar: {
                            stacking: 'percent',
                            borderWidth: 0,
                            maxPointWidth: 26
                        }
                    },
                    colors: colors,
                    series: data.series
                });

                const scaleLikertColors = ['#ef4444', '#f97316', '#eab308', '#3b82f6', '#10b981', '#7c3aed', '#06b6d4', '#ec4899', '#64748b'];
                stacked('rp-scale-stack', report.scale_stack, scaleLikertColors);
                stacked('rp-choice-stack', report.choice_stack, palette);

                /* 6. Breakdowns (Profil & Asal Responden) */
                const bdTypes = { age_group: 'pie', education: 'pie' };
                Object.entries(report.breakdowns).forEach(([key, data]) => {
                    if (!data.labels.length) return;
                    const pairs = data.labels.map((label, i) => ({ name: label, y: data.values[i] }));
                    if (bdTypes[key] === 'pie') {
                        make('rp-bd-' + key, {
                            chart: { type: 'pie', backgroundColor: 'transparent' },
                            tooltip: {
                                useHTML: true,
                                headerFormat: '',
                                pointFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:4px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.name}</div><div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden ({point.percentage:.1f}%)</div>'
                            },
                            plotOptions: {
                                pie: {
                                    innerSize: '58%',
                                    borderWidth: 0,
                                    dataLabels: {
                                        enabled: true,
                                        format: '{point.name}: {point.percentage:.0f}%',
                                        style: { fontSize: '10px', textOutline: 'none', color: dataLabelText }
                                    }
                                }
                            },
                            series: [{ name: 'Responden', data: pairs }]
                        });
                    } else {
                        make('rp-bd-' + key, {
                            chart: { type: 'bar', backgroundColor: 'transparent' },
                            xAxis: xCat(data.labels, {
                                lineColor: 'transparent',
                                labels: {
                                    style: { color: axisText, fontSize: '10px' },
                                    useHTML: true,
                                    formatter: function() { return formatCatLabel(this.value, 40, 18); }
                                }
                            }),
                            yAxis: yVal({ allowDecimals: false }),
                            legend: { enabled: false },
                            tooltip: {
                                useHTML: true,
                                headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                                pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden</div>'
                            },
                            plotOptions: {
                                bar: {
                                    borderRadius: 5,
                                    maxPointWidth: 30,
                                    dataLabels: {
                                        enabled: true,
                                        style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                                    }
                                }
                            },
                            series: [{ name: 'Responden', data: data.values, color: '#4169e1' }]
                        });
                    }
                });

                /* 7. Kehadiran vs Pengisian Kuesioner */
                const att = report.attendance;
                if (att.rows.length) {
                    make('rp-attendance', {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(att.rows.map(r => r.name), {
                            labels: {
                                style: { color: axisText, fontSize: '10px' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 42, 18); }
                            }
                        }),
                        yAxis: yVal({ allowDecimals: false }),
                        legend: { ...legend },
                        tooltip: {
                            shared: true,
                            useHTML: true,
                            headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:6px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                            pointFormat: '<div style="font-size:11px;padding:2px 0;color:' + (dark ? '#f8fafc' : '#0f172a') + ';"><span style="color:{series.color};font-weight:bold;">●</span> {series.name}: <b>{point.y}</b></div>'
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 4,
                                maxPointWidth: 28,
                                pointPadding: .05,
                                groupPadding: .12,
                                dataLabels: {
                                    enabled: true,
                                    style: { fontSize: '9px', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [
                            { name: 'Terdaftar', data: att.rows.map(r => r.registered), color: '#94a3b8' },
                            { name: 'Hadir (lapor pengawas)', data: att.rows.map(r => r.present), color: '#4169e1' },
                            { name: 'Mengisi kuesioner peserta', data: att.rows.map(r => r.participant_responses), color: '#10b981' }
                        ]
                    });
                }

                /* 8. Proporsi Kendala & Petugas Penanganan */
                make('rp-issue-ratio', {
                    chart: { type: 'pie', backgroundColor: 'transparent' },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '',
                        pointFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:4px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.name}</div><div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden ({point.percentage:.1f}%)</div>'
                    },
                    plotOptions: {
                        pie: {
                            innerSize: '60%',
                            borderWidth: 0,
                            dataLabels: {
                                enabled: true,
                                format: '{point.name}: {point.percentage:.1f}%',
                                style: { fontSize: '10px', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [{
                        name: 'Responden',
                        data: [
                            { name: 'Ada kendala', y: report.kpis.issues, color: '#ef4444' },
                            { name: 'Tanpa kendala', y: Math.max(0, report.kpis.responses - report.kpis.issues), color: '#10b981' }
                        ]
                    }]
                });

                make('rp-issue-handlers', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(report.issue_handlers.labels, {
                        lineColor: 'transparent',
                        labels: {
                            style: { color: axisText, fontSize: '10px' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 40, 18); }
                        }
                    }),
                    yAxis: yVal({ allowDecimals: false }),
                    legend: { enabled: false },
                    tooltip: {
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Kendala ditangani: <b>{point.y}</b> kasus</div>'
                    },
                    plotOptions: {
                        bar: {
                            borderRadius: 5,
                            maxPointWidth: 30,
                            dataLabels: {
                                enabled: true,
                                style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [{ name: 'Kendala', data: report.issue_handlers.values, color: '#f59e0b' }]
                });
            };

            /* Floating Dropdown Menu Controller for Chart Headers */
            let currentActiveChartId = null;
            const floatingMenu = document.getElementById('chart-floating-menu');
            const floatingMenuHome = floatingMenu?.parentElement;
            const floatingMenuHomeNextSibling = floatingMenu?.nextSibling;

            const hideFloatingMenu = () => {
                if (floatingMenu) {
                    floatingMenu.hidden = true;
                }
                currentActiveChartId = null;
            };

            const getChartById = (id) => {
                if (!window.Highcharts || !window.Highcharts.charts) return null;
                return window.Highcharts.charts.find(c => c && c.renderTo && c.renderTo.id === id);
            };

            const openFloatingMenu = (chartId, anchor = null) => {
                const chart = getChartById(chartId);
                if (!chart || !floatingMenu) return;

                if (!floatingMenu.hidden && currentActiveChartId === chartId) {
                    hideFloatingMenu();
                    return;
                }

                currentActiveChartId = chartId;

                const isFullscreen = Boolean(chart.fullscreen?.isOpen || document.fullscreenElement === chart.renderTo);
                const fullscreenText = floatingMenu.querySelector('[data-menu-text="fullscreen"]');
                if (fullscreenText) {
                    fullscreenText.textContent = isFullscreen ? 'Sembunyikan layar penuh' : 'Tampilkan layar penuh';
                }
                const viewDataText = floatingMenu.querySelector('[data-menu-text="viewData"]');
                if (viewDataText) {
                    viewDataText.textContent = isTableShowing(chart, chartId) ? 'Sembunyikan data tabel' : 'Lihat data tabel';
                }

                floatingMenu.hidden = false;
                const trigger = anchor || chart.container.querySelector('.highcharts-contextbutton');
                const triggerRect = trigger?.getBoundingClientRect();
                if (!triggerRect) {
                    hideFloatingMenu();
                    return;
                }

                const menuWidth = floatingMenu.offsetWidth || 220;
                const menuHeight = floatingMenu.offsetHeight || 320;
                let top = triggerRect.bottom + 6;
                let left = triggerRect.right - menuWidth;

                if (left < 10) left = 10;
                if (left + menuWidth > window.innerWidth - 10) {
                    left = window.innerWidth - menuWidth - 10;
                }
                if (top + menuHeight > window.innerHeight - 10) {
                    top = Math.max(10, triggerRect.top - menuHeight - 6);
                }

                floatingMenu.style.top = `${top}px`;
                floatingMenu.style.left = `${left}px`;
            };

            document.addEventListener('click', event => {
                // Check if clicking a chart header menu button
                const btn = event.target.closest('[data-chart-menu]');
                if (btn) {
                    event.stopPropagation();
                    event.preventDefault();
                    const chartId = btn.getAttribute('data-chart-menu');
                    const chart = getChartById(chartId);
                    if (!chart || !floatingMenu) return;

                    openFloatingMenu(chartId, btn);
                    return;
                }

                // Check if clicking an action inside floatingMenu
                const actionBtn = event.target.closest('.chart-menu-item');
                if (actionBtn && floatingMenu && floatingMenu.contains(actionBtn)) {
                    event.stopPropagation();
                    event.preventDefault();
                    const action = actionBtn.getAttribute('data-menu-action');
                    const targetChartId = currentActiveChartId;
                    const chart = getChartById(targetChartId);
                    hideFloatingMenu();
                    if (!chart) return;

                    switch (action) {
                        case 'fullscreen':
                            if (chart.fullscreen) {
                                if (chart.fullscreen.isOpen || document.fullscreenElement === chart.renderTo) {
                                    chart.fullscreen.close();
                                } else {
                                    chart.fullscreen.open();
                                }
                            } else if (document.fullscreenElement) {
                                document.exitFullscreen();
                            }
                            break;
                        case 'print':
                            chart.print();
                            break;
                        case 'png':
                            chart.exportChart({ type: 'image/png' });
                            break;
                        case 'jpeg':
                            chart.exportChart({ type: 'image/jpeg' });
                            break;
                        case 'pdf':
                            chart.exportChart({ type: 'application/pdf' });
                            break;
                        case 'svg':
                            chart.exportChart({ type: 'image/svg+xml' });
                            break;
                        case 'csv':
                            chart.downloadCSV();
                            break;
                        case 'xls':
                            chart.downloadXLS();
                            break;
                        case 'viewData':
                            toggleTable(chart, targetChartId);
                            break;
                    }
                    return;
                }

                // Any other click hides floating menu
                if (floatingMenu && !floatingMenu.hidden) {
                    hideFloatingMenu();
                }
            });

            // Dismiss menu on Escape, window scroll or resize
            window.addEventListener('keydown', e => {
                if (e.key === 'Escape') hideFloatingMenu();
            });
            window.addEventListener('scroll', () => {
                if (floatingMenu && !floatingMenu.hidden) hideFloatingMenu();
            }, { passive: true });

            /* Date Filter Interaction */
            const filterForm = document.querySelector('.report-filters');
            if (filterForm && !filterForm.dataset.dateBehaviorBound) {
                filterForm.dataset.dateBehaviorBound = '1';
                const periodSelect = filterForm.querySelector('select[name=period]');
                const startInput = filterForm.querySelector('input[name=start_date]');
                const endInput = filterForm.querySelector('input[name=end_date]');
                const dateFields = filterForm.querySelectorAll('.date-field');
                periodSelect?.addEventListener('change', () => {
                    const custom = periodSelect.value === 'custom';
                    dateFields.forEach(field => { field.hidden = !custom; });
                    if (!custom) {
                        if (startInput) startInput.value = '';
                        if (endInput) endInput.value = '';
                    }
                });
            }

            /* Chart Reflow & Layout Helpers */
            let reflowTimer = null;

            const performReflow = (forceRedraw = false) => {
                window.requestAnimationFrame(() => {
                    if (window.Highcharts && window.Highcharts.charts) {
                        window.Highcharts.charts.forEach(chart => {
                            if (chart && chart.renderTo && chart.renderTo.isConnected && typeof chart.reflow === 'function') {
                                if (isSingleChartInFullscreen(chart)) {
                                    syncChartFullscreenLayout(chart, chart.renderTo.id, false);
                                    return;
                                }
                                const { width, height } = chart.renderTo.getBoundingClientRect();
                                if (width > 0 && height > 0) {
                                    const chartWidth = Math.round(width);
                                    const chartHeight = Math.round(height);

                                    if (chart.chartWidth !== chartWidth || chart.chartHeight !== chartHeight) {
                                        chart.setSize(chartWidth, chartHeight, false);
                                    } else {
                                        chart.reflow();
                                    }

                                    if (chart.renderTo.id === 'rp-trend' && chart.xAxis?.[0]) {
                                        const step = Math.max(1, Math.ceil(
                                            report.trend.labels.length / Math.max(2, Math.floor(chart.chartWidth / 88))
                                        ));
                                        if (chart.xAxis[0].options.labels.step !== step) {
                                            chart.xAxis[0].update({ labels: { step } }, false);
                                            chart.redraw(false);
                                        }
                                    } else if (forceRedraw) {
                                        chart.redraw(false);
                                    }
                                }
                            }
                        });
                    }
                });
            };

            const scheduleReflow = (delay = 80, forceRedraw = false) => {
                clearTimeout(reflowTimer);
                reflowTimer = setTimeout(() => {
                    performReflow(forceRedraw);
                }, delay);
            };

            /* Report Page Fullscreen Handlers */
            let reportResizeObserver = null;
            let observedWidths = new WeakMap();

            const setupReportFullscreen = () => {
                const button = document.querySelector('[data-report-fullscreen]');
                if (button) button.hidden = !document.fullscreenEnabled;

                const reportRoot = document.querySelector('.kuk-report');
                if (window.ResizeObserver && reportRoot) {
                    if (reportResizeObserver) {
                        reportResizeObserver.disconnect();
                    }
                    observedWidths = new WeakMap();
                    reportResizeObserver = new ResizeObserver(entries => {
                        const widthChanged = entries.some(entry => {
                            const newWidth = Math.round(entry.contentRect.width);
                            const previousWidth = observedWidths.get(entry.target) || 0;
                            observedWidths.set(entry.target, newWidth);

                            return newWidth > 0 && Math.abs(newWidth - previousWidth) >= 2;
                        });

                        if (widthChanged) {
                            scheduleReflow(120);
                        }
                    });

                    [
                        reportRoot,
                        document.querySelector('.fi-main'),
                        document.querySelector('.fi-sidebar'),
                        ...reportRoot.querySelectorAll('.chart-area')
                    ].filter(Boolean).forEach(element => {
                        observedWidths.set(element, Math.round(element.getBoundingClientRect().width));
                        reportResizeObserver.observe(element);
                    });
                }
            };
            setupReportFullscreen();

            document.addEventListener('click', async event => {
                const button = event.target.closest('[data-report-fullscreen]');
                if (!button) return;
                const reportRoot = button.closest('.kuk-report');
                const status = reportRoot?.querySelector('[data-report-fullscreen-status]');
                if (!reportRoot) return;
                if (status) {
                    status.hidden = true;
                    status.textContent = '';
                }
                try {
                    const isFullscreenActive = Boolean(
                        document.fullscreenElement ||
                        document.webkitFullscreenElement ||
                        document.mozFullScreenElement ||
                        document.msFullscreenElement
                    );
                    if (isFullscreenActive) {
                        if (document.exitFullscreen) {
                            await document.exitFullscreen();
                        } else if (document.webkitExitFullscreen) {
                            await document.webkitExitFullscreen();
                        } else if (document.mozCancelFullScreen) {
                            await document.mozCancelFullScreen();
                        } else if (document.msExitFullscreen) {
                            await document.msExitFullscreen();
                        }
                    } else {
                        if (reportRoot.requestFullscreen) {
                            await reportRoot.requestFullscreen();
                        } else if (reportRoot.webkitRequestFullscreen) {
                            await reportRoot.webkitRequestFullscreen();
                        } else if (reportRoot.mozRequestFullScreen) {
                            await reportRoot.mozRequestFullScreen();
                        } else if (reportRoot.msRequestFullscreen) {
                            await reportRoot.msRequestFullscreen();
                        }
                    }
                } catch (error) {
                    if (status) {
                        status.hidden = false;
                        status.textContent = 'Mode layar penuh tidak dapat dibuka. Coba gunakan browser lain.';
                    }
                    console.error('Tidak dapat membuka laporan dalam mode layar penuh.', error);
                }
            });

            let wasSingleChartFullscreen = false;

            const handleFullscreenChange = () => {
                const activeFsElement = (
                    document.fullscreenElement ||
                    document.webkitFullscreenElement ||
                    document.mozFullScreenElement ||
                    document.msFullscreenElement
                );
                const isFullscreen = Boolean(activeFsElement);
                const isSingleChartFullscreen = Boolean(activeFsElement && activeFsElement.classList && activeFsElement.classList.contains('chart-area'));
                const exitedSingleChartFullscreen = !isFullscreen && wasSingleChartFullscreen;
                wasSingleChartFullscreen = isSingleChartFullscreen;

                document.querySelectorAll('[data-report-fullscreen]').forEach(btn => {
                    btn.setAttribute('aria-pressed', String(isFullscreen && !isSingleChartFullscreen));
                    const textSpan = btn.querySelector('span');
                    if (textSpan) {
                        textSpan.textContent = (isFullscreen && !isSingleChartFullscreen) ? 'Sembunyikan layar penuh' : 'Tampilkan layar penuh';
                    }
                    if (isFullscreen && !isSingleChartFullscreen) {
                        btn.classList.add('is-fullscreen');
                    } else {
                        btn.classList.remove('is-fullscreen');
                    }
                });

                if (!isSingleChartFullscreen && !exitedSingleChartFullscreen) {
                    window.requestAnimationFrame(() => {
                        renderCharts();
                        performReflow(true);
                    });
                    [60, 180, 340].forEach(delay => {
                        setTimeout(() => performReflow(true), delay);
                    });
                } else {
                    scheduleReflow(50, true);
                    setTimeout(() => performReflow(true), 220);
                }
            };

            ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(evt => {
                document.addEventListener(evt, handleFullscreenChange);
            });

            /* Reflow after the native sidebar finishes its width transition. */
            document.querySelector('.fi-sidebar')?.addEventListener('transitionend', event => {
                if (['width', 'inline-size', 'transform'].includes(event.propertyName)) {
                    scheduleReflow(40);
                }
            });

            window.addEventListener('resize', () => {
                scheduleReflow(120);
            });

            window.addEventListener('enc-sidebar-toggled', () => {
                scheduleReflow(50);
                setTimeout(() => scheduleReflow(260), 100);
            });

            const startChartsAndReflow = () => {
                renderCharts();
                scheduleReflow(60);
                setTimeout(() => scheduleReflow(180), 180);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startChartsAndReflow, { once: true });
            } else {
                startChartsAndReflow();
            }

            window.addEventListener('load', () => {
                scheduleReflow(50);
            }, { once: true });

            document.addEventListener('livewire:navigated', () => {
                setupReportFullscreen();
                startChartsAndReflow();
            });
        })();
    </script>
</x-filament-panels::page>
