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
                    <span><strong>Jenis:</strong> Kuesioner Uji Kompetensi</span>
                    <span><strong>Mode:</strong> {{ $this->getModeLabel() }}</span>
                    <span><strong>Level:</strong> {{ $this->getLevelLabel() }}</span>
                    <span><strong>Periode:</strong> {{ $this->getPeriodLabel() }}</span>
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
            <div class="filter-heading"><div><strong>Filter laporan</strong><span>Sesuaikan data yang ingin dianalisis.</span></div><a href="{{ url()->current() }}" class="reset-filter">Reset filter</a></div>
            <div class="filter-fields">
                <label><span>Mode ujian</span><select name="mode"><option value="all" @selected($mode === 'all')>Semua mode</option><option value="online" @selected($mode === 'online')>Online</option><option value="ujian_daerah" @selected($mode === 'ujian_daerah')>Ujian Daerah (Onsite)</option></select></label>
                <label><span>Level kuesioner</span><select name="level"><option value="all" @selected($levelId === 'all')>Semua level</option>@foreach($levelOptions as $id => $label)<option value="{{ $id }}" @selected((string) $levelId === (string) $id)>{{ $label }}</option>@endforeach</select></label>
                <label><span>Program / pelaksana</span><select name="program"><option value="all" @selected($programId === 'all')>Semua program</option>@foreach($programOptions as $id => $label)<option value="{{ $id }}" @selected((string) $programId === (string) $id)>{{ $label }}</option>@endforeach</select></label>
                <label><span>Periode cepat</span><select name="period"><option value="7d" @selected($period === '7d')>7 hari terakhir</option><option value="30d" @selected($period === '30d')>30 hari terakhir</option><option value="90d" @selected($period === '90d')>90 hari terakhir</option><option value="12m" @selected($period === '12m')>12 bulan terakhir</option><option value="last_month" @selected($period === 'last_month')>Bulan lalu</option><option value="this_year" @selected($period === 'this_year')>Tahun ini</option><option value="all" @selected($period === 'all')>Semua periode</option><option value="custom" @selected($period === 'custom' || $startDate || $endDate)>Rentang khusus</option></select></label>
                <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif><span>Dari tanggal</span><input type="date" name="start_date" value="{{ $startDate }}" aria-label="Tanggal mulai" /></label>
                <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif><span>Sampai tanggal</span><input type="date" name="end_date" value="{{ $endDate }}" aria-label="Tanggal akhir" /></label>
                <button type="submit" class="apply-filter"><x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" /> Terapkan filter</button>
            </div>
        </form>

        <section class="report-kpis" aria-label="Ringkasan hasil">
            <article class="report-kpi"><span class="kpi-icon kpi-blue"><x-filament::icon icon="heroicon-o-inbox-stack" class="h-5 w-5" /></span><div><span>Total respons masuk</span><strong>{{ number_format($kpi['responses'], 0, ',', '.') }}</strong><small>Kuesioner {{ strtolower($audienceLabel) }} terkirim</small></div></article>
            <article class="report-kpi"><span class="kpi-icon kpi-violet"><x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" /></span><div><span>Program dengan respons</span><strong>{{ number_format($kpi['programs'], 0, ',', '.') }}</strong><small>Pelaksana / kegiatan</small></div></article>
            <article class="report-kpi"><span class="kpi-icon kpi-teal"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" /></span><div><span>Jawaban terekam</span><strong>{{ number_format($kpi['answers'], 0, ',', '.') }}</strong><small>Isian pertanyaan</small></div></article>
            <article class="report-kpi"><span class="kpi-icon kpi-amber"><x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" /></span><div><span>Kelengkapan rata-rata</span><strong>{{ number_format($kpi['completion'], 1, ',', '.') }}<small class="kpi-percent">%</small></strong><small>Persentase terisi saat dikirim</small></div></article>
            <article class="report-kpi"><span class="kpi-icon kpi-green"><x-filament::icon icon="heroicon-o-face-smile" class="h-5 w-5" /></span><div><span>Indeks penilaian</span><strong>@if($kpi['index'] !== null){{ number_format($kpi['index'], 1, ',', '.') }}<small class="kpi-percent">/100</small>@else<span class="muted-dash">—</span>@endif</strong><small>Rerata butir skala terhadap skala maks.</small></div></article>
            <article class="report-kpi"><span class="kpi-icon kpi-red"><x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" /></span><div><span>Melaporkan kendala</span><strong>{{ number_format($kpi['issues'], 0, ',', '.') }}<small class="kpi-percent">({{ number_format($kpi['issue_rate'], 1, ',', '.') }}%)</small></strong><small>Responden dengan catatan kendala</small></div></article>
        </section>

        @if($kpi['responses'] === 0)
            <section class="report-empty"><span class="empty-chart-icon"><x-filament::icon icon="heroicon-o-chart-bar-square" class="h-7 w-7" /></span><h2>Belum ada hasil untuk filter ini</h2><p>Coba pilih mode, level, program, atau periode yang berbeda. Grafik akan terisi otomatis ketika ada hasil kuesioner {{ strtolower($audienceLabel) }} berstatus terkirim (termasuk hasil import).</p><a href="{{ url()->current() }}" class="empty-reset">Tampilkan semua data</a></section>
        @else
            <section class="report-chart-grid">
                <article class="report-panel report-trend-panel"><div class="panel-heading"><div><span class="panel-overline">TREN RESPONS</span><h2>Perkembangan pengisian</h2><p>{{ $this->getPeriodLabel() }} · jumlah kuesioner yang dikirim</p></div><span class="panel-badge"><x-filament::icon icon="heroicon-o-arrow-trending-up" class="h-4 w-4" /> Tren</span></div><div id="rp-trend" class="chart-area chart-trend"></div></article>
                <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">INDEKS PER ASPEK</span><h2>Indeks penilaian tiap bagian</h2><p>Skala 0–100 dari butir skala/rating pada setiap bagian</p></div></div>@if(count($report['section_chart']['index_values']))<div id="rp-section-index" class="chart-area chart-bars"></div>@else<div class="chart-note"><x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" /><span>Belum ada butir skala/rating pada data ini.</span></div>@endif</article>
            </section>

            @if(count($report['lowest_questions']['values']))
                <section class="report-chart-grid">
                    <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">PRIORITAS PERBAIKAN</span><h2>Butir dengan indeks terendah</h2><p>Sepuluh pertanyaan skala dengan indeks terendah (0–100)</p></div><span class="panel-badge neutral">Bukan nilai kelulusan</span></div><div id="rp-lowest" class="chart-area chart-wide"></div></article>
                    <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">DISTRIBUSI JAWABAN</span><h2>Respons per aspek</h2><p>Jumlah jawaban yang terekam di setiap bagian</p></div></div><div id="rp-section-counts" class="chart-area chart-wide"></div></article>
                </section>
            @else
                <section class="report-panel"><div class="panel-heading"><div><span class="panel-overline">DISTRIBUSI JAWABAN</span><h2>Respons per aspek</h2><p>Jumlah jawaban yang terekam di setiap bagian</p></div></div><div id="rp-section-counts" class="chart-area chart-bars"></div></section>
            @endif

            @if(count($report['scale_stack']['series']))
                <section class="report-panel"><div class="panel-heading"><div><span class="panel-overline">SEBARAN SKOR</span><h2>Distribusi skor per butir pertanyaan</h2><p>Persentase pilihan skor pada tiap butir skala/rating (maks. 20 butir pertama)</p></div></div><div id="rp-scale-stack" class="chart-area chart-stack" style="height:{{ max(320, 34 * count($report['scale_stack']['categories']) + 90) }}px"></div></section>
            @endif

            @if(count($report['choice_stack']['series']))
                <section class="report-panel"><div class="panel-heading"><div><span class="panel-overline">PILIHAN JAWABAN</span><h2>Sebaran jawaban pertanyaan pilihan</h2><p>Persentase setiap pilihan (Ya/Tidak, dropdown, dll.) pada tiap butir</p></div></div><div id="rp-choice-stack" class="chart-area chart-stack" style="height:{{ max(320, 34 * count($report['choice_stack']['categories']) + 90) }}px"></div></section>
            @endif

            @php($visibleBreakdowns = collect($breakdownMeta)->filter(fn ($meta, $key) => count($report['breakdowns'][$key]['labels'] ?? []) > 0))
            @if($visibleBreakdowns->isNotEmpty())
                <section class="report-detail-section"><div class="detail-heading"><div><span class="panel-overline">PROFIL & ASAL DATA</span><h2>Siapa yang mengisi dan di mana</h2><p>Dihitung dari data profil yang diimport atau terkunci saat pengisian.</p></div></div>
                    <div class="report-bd-grid">
                        @foreach($visibleBreakdowns as $key => $meta)
                            <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">{{ strtoupper($meta[1]) }}</span><h2>{{ $meta[0] }}</h2></div></div><div id="rp-bd-{{ $key }}" class="chart-area chart-bd"></div></article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(count($att['rows']))
                <section class="report-panel"><div class="panel-heading"><div><span class="panel-overline">KEHADIRAN & PARTISIPASI</span><h2>Terdaftar vs hadir vs mengisi kuesioner</h2><p>Dicocokkan dengan jumlah hadir yang dilaporkan pengawas (maks. 12 program)</p></div><span class="panel-badge neutral">Total: {{ number_format($att['registered'], 0, ',', '.') }} terdaftar · {{ number_format($att['present'], 0, ',', '.') }} hadir · {{ number_format($att['participant_responses'], 0, ',', '.') }} mengisi</span></div>
                    <div class="att-pills"><span class="att-pill ok">Sesuai: {{ $att['matched'] }}</span><span class="att-pill bad">Tidak sesuai: {{ $att['unmatched'] }}</span><span class="att-pill neutral">Belum diisi pengawas: {{ $att['unrecorded'] }}</span></div>
                    <div id="rp-attendance" class="chart-area chart-stack" style="height:{{ max(300, 38 * count($att['rows']) + 100) }}px"></div></section>
            @endif

            @if($kpi['issues'] > 0 || count($report['issue_handlers']['labels']))
                <section class="report-chart-grid">
                    <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">KENDALA</span><h2>Proporsi kendala pelaksanaan</h2><p>Responden yang melaporkan kendala vs tanpa kendala</p></div></div><div id="rp-issue-ratio" class="chart-area chart-bd"></div></article>
                    <article class="report-panel"><div class="panel-heading"><div><span class="panel-overline">PENANGANAN</span><h2>Petugas penanganan kendala</h2><p>Jumlah kendala per petugas / tim yang menangani</p></div></div>@if(count($report['issue_handlers']['labels']))<div id="rp-issue-handlers" class="chart-area chart-bd"></div>@else<div class="chart-note"><x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" /><span>Belum ada data petugas penanganan kendala.</span></div>@endif</article>
                </section>
                @if(count($report['recent_issues']))
                    <section class="report-panel"><div class="panel-heading"><div><span class="panel-overline">CATATAN KENDALA</span><h2>Kendala terbaru yang dilaporkan</h2><p>Ditampilkan tanpa identitas responden</p></div></div>
                        <div class="section-table-wrap" style="margin-top:12px"><table class="section-table"><thead><tr><th>Program</th><th>Tanggal</th><th>Petugas</th><th>Kendala</th></tr></thead><tbody>@foreach($report['recent_issues'] as $issue)<tr><td>{{ $issue['program'] }}</td><td>{{ $issue['date'] ?? '—' }}</td><td>{{ $issue['handler'] ?? '—' }}</td><td>{{ $issue['description'] }}</td></tr>@endforeach</tbody></table></div></section>
                @endif
            @endif

            <section class="report-detail-section"><div class="detail-heading"><div><span class="panel-overline">RINCIAN LAPORAN</span><h2>Hasil berdasarkan bagian pertanyaan</h2><p>Bagian dan subpertanyaan mengikuti template kuesioner yang digunakan pada program.</p></div><span class="detail-count">{{ count($report['sections']) }} bagian</span></div>
                @forelse($report['sections'] as $sectionIndex => $section)
                    <details class="section-accordion" @if($sectionIndex === 0) open @endif>
                        <summary><span class="section-index">{{ str_pad((string) ($sectionIndex + 1), 2, '0', STR_PAD_LEFT) }}</span><span class="section-summary-copy"><strong>{{ $section['title'] }}</strong><small>{{ count($section['questions']) }} pertanyaan · {{ number_format($section['answer_count'], 0, ',', '.') }} jawaban terekam</small></span>@if($section['index'] !== null)<span class="score-pill">Indeks {{ number_format($section['index'], 1, ',', '.') }}</span>@endif<x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 section-chevron" /></summary>
                        <div class="section-table-wrap"><table class="section-table"><thead><tr><th>Subpertanyaan</th><th>Tipe jawaban</th><th>Respons</th><th>Rata-rata</th><th>Indeks</th><th>Sebaran jawaban</th></tr></thead><tbody>@foreach($section['questions'] as $questionIndex => $question)<tr><td><span class="question-number">{{ $sectionIndex + 1 }}.{{ $questionIndex + 1 }}</span><span class="question-label">{{ $question['label'] }}</span></td><td><span class="type-tag">{{ $question['type'] }}</span></td><td>{{ number_format($question['answer_count'], 0, ',', '.') }}</td><td>@if($question['average_score'] !== null)<strong>{{ number_format($question['average_score'], 2, ',', '.') }}</strong>@else<span class="muted-dash">—</span>@endif</td><td>@if($question['index'] !== null)<strong>{{ number_format($question['index'], 1, ',', '.') }}</strong>@else<span class="muted-dash">—</span>@endif</td><td>@forelse($question['distribution'] as $dist)<span class="dist-chip">{{ $dist['label'] }} · {{ $dist['count'] }} ({{ number_format($dist['pct'], 0) }}%)</span>@empty<span class="muted-dash">—</span>@endforelse</td></tr>@endforeach</tbody></table></div>
                    </details>
                @empty
                    <div class="chart-note">Belum ada rincian jawaban yang dapat ditampilkan.</div>
                @endforelse
            </section>
        @endif

        <footer class="report-disclaimer"><x-filament::icon icon="heroicon-o-shield-check" class="h-5 w-5" /><p><strong>Perlindungan data responden.</strong> Laporan ini menyajikan data agregat, bukan jawaban per individu. Indeks penilaian adalah rerata skala terhadap skala maksimum butir (0–100) dan tidak boleh ditafsirkan sebagai nilai ujian atau penentu kelulusan.</p></footer>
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
        .kuk-report{--kr-ink:#172b4d;--kr-muted:#6b7b91;--kr-line:#e5ebf4;--kr-blue:#4169e1;--kr-bg:#f8faff;color:var(--kr-ink)}
        .report-hero{position:relative;display:flex;align-items:center;justify-content:space-between;gap:24px;overflow:hidden;padding:28px 32px;border-radius:24px;background:linear-gradient(118deg,#122e68 0%,#244fbd 58%,#4978ef 100%);color:white;box-shadow:0 16px 40px #214dbb20}
        .report-hero:after{content:"";position:absolute;width:380px;height:380px;right:9%;top:-265px;border:1px solid #ffffff20;border-radius:50%;box-shadow:0 0 0 34px #ffffff08,0 0 0 68px #ffffff06;pointer-events:none}
        .report-hero-copy{position:relative;z-index:1;max-width:740px}.report-eyebrow,.panel-overline{display:inline-flex;align-items:center;gap:8px;font-size:10px;font-weight:800;letter-spacing:.13em}.report-eyebrow{color:#dce8ff}.eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#86efac;box-shadow:0 0 0 4px #86efac22}.report-hero h1{margin:9px 0 9px;font-size:clamp(25px,3vw,34px);line-height:1.15;font-weight:750;letter-spacing:-.045em;color:white}.report-hero p{max-width:720px;margin:0;color:#e0eaff;font-size:13px;line-height:1.75}.report-context{display:flex;flex-wrap:wrap;gap:8px;margin-top:17px}.report-context span{padding:7px 10px;border:1px solid #ffffff2b;border-radius:999px;background:#ffffff0e;color:#eff5ff;font-size:10px}.hero-mark{position:relative;z-index:1;width:152px;height:142px;flex:none;display:grid;place-items:center;margin-right:16px}.hero-mark-ring{position:absolute;border:1px solid #ffffff30;border-radius:50%}.ring-one{width:140px;height:140px}.ring-two{width:100px;height:100px;border-style:dashed}.hero-mark-center{width:64px;height:64px;border-radius:22px;display:grid;place-items:center;background:#ffffff1c;border:1px solid #ffffff45;color:white;backdrop-filter:blur(6px)}.hero-float{position:absolute;width:32px;height:32px;display:grid;place-items:center;background:#fff;color:#2756c7;border-radius:11px;box-shadow:0 8px 18px #09245a35}.float-one{top:9px;right:5px}.float-two{left:2px;bottom:7px}
        .report-filters,.report-panel,.report-kpi,.report-empty,.section-accordion{background:var(--filament-card-bg, #fff);border:1px solid var(--kr-line);border-radius:18px;box-shadow:0 3px 12px #172b4d04}.report-filters{padding:18px 20px}.filter-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:15px}.filter-heading div{display:flex;flex-direction:column;gap:3px}.filter-heading strong{font-size:13px}.filter-heading span{font-size:11px;color:var(--kr-muted)}.reset-filter{font-size:11px;font-weight:700;color:var(--kr-blue)}.filter-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;align-items:end}.filter-fields label{display:flex;min-width:0;flex-direction:column;gap:6px}.filter-fields label span{font-size:10px;font-weight:750;color:#596b84}.filter-fields select,.filter-fields input[type=date]{width:100%;min-width:0;min-height:42px;padding:0 11px;border:1px solid #dce4f0;border-radius:11px;background:#fff;color:#273c5c;font-size:12px;outline:none}.filter-fields select:focus,.filter-fields input[type=date]:focus{border-color:#7195f4;box-shadow:0 0 0 3px #4169e118}.apply-filter{display:inline-flex;grid-column:1/-1;justify-self:start;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:0 15px;border:0;border-radius:11px;background:#315ee7;color:white;font-size:11px;font-weight:750;white-space:nowrap;cursor:pointer}.apply-filter:hover{background:#244fc9}
        .report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.report-kpi{display:flex;align-items:flex-start;gap:13px;padding:18px 16px;min-width:0}.kpi-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;flex:none}.kpi-blue{background:#edf3ff;color:#315ee7}.kpi-violet{background:#f2edff;color:#7954d8}.kpi-teal{background:#e8faf7;color:#078776}.kpi-amber{background:#fff5e6;color:#b76b0c}.report-kpi>div{display:flex;flex-direction:column;min-width:0}.report-kpi>div>span{font-size:11px;color:var(--kr-muted);line-height:1.4}.report-kpi strong{margin-top:5px;font-size:27px;line-height:1.1;letter-spacing:-.045em;font-weight:780}.report-kpi small{margin-top:5px;color:#8996a9;font-size:10px;line-height:1.4}.report-kpi .kpi-percent{display:inline;margin:0;font-size:13px;color:var(--kr-muted);letter-spacing:0}
        .report-chart-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:15px}.report-panel{padding:20px;min-width:0}.panel-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:14px}.panel-overline{color:#6580ba;font-size:9px}.panel-heading h2,.detail-heading h2{margin:5px 0 4px;font-size:16px;font-weight:760;letter-spacing:-.025em;color:var(--kr-ink)}.panel-heading p,.detail-heading p{margin:0;color:var(--kr-muted);font-size:11px;line-height:1.55}.panel-badge{display:inline-flex;align-items:center;gap:5px;padding:7px 9px;border-radius:9px;background:#eef4ff;color:#315ee7;font-size:10px;font-weight:750;white-space:nowrap}.panel-badge.neutral{background:#f1f4f8;color:#68788e}.chart-area{width:100%;min-width:0}.chart-trend{height:280px;margin-top:12px}.chart-bars{height:280px;margin-top:12px}.chart-score{height:270px;margin-top:12px}.chart-note{display:flex;align-items:flex-start;gap:10px;padding:16px;margin-top:14px;border:1px solid #e2eafa;border-radius:13px;background:#f7faff;color:#687a94;font-size:12px;line-height:1.65}.chart-note svg{color:#5178d9;flex:none}.report-empty{text-align:center;padding:44px 22px}.empty-chart-icon{display:grid;place-items:center;width:54px;height:54px;margin:0 auto 14px;border-radius:17px;background:#edf3ff;color:#315ee7}.report-empty h2{margin:0 0 6px;font-size:17px;font-weight:750}.report-empty p{max-width:510px;margin:0 auto 15px;color:var(--kr-muted);font-size:12px;line-height:1.7}.empty-reset{font-size:12px;color:#315ee7;font-weight:750}
        .report-detail-section{display:grid;gap:11px}.detail-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:15px;margin-bottom:2px}.detail-count{padding:7px 10px;border:1px solid var(--kr-line);border-radius:9px;color:#60728b;font-size:10px;font-weight:750;white-space:nowrap}.section-accordion{overflow:hidden}.section-accordion summary{display:flex;align-items:center;gap:13px;padding:16px 18px;list-style:none;cursor:pointer}.section-accordion summary::-webkit-details-marker{display:none}.section-index{display:grid;place-items:center;width:35px;height:35px;flex:none;border-radius:11px;background:#edf3ff;color:#315ee7;font-size:11px;font-weight:800}.section-summary-copy{display:flex;flex:1;flex-direction:column;gap:4px;min-width:0}.section-summary-copy strong{font-size:12px;font-weight:750;line-height:1.5}.section-summary-copy small{color:var(--kr-muted);font-size:10px}.score-pill{padding:6px 9px;border-radius:9px;background:#eaf8f1;color:#087443;font-size:10px;font-weight:800;white-space:nowrap}.section-chevron{color:#8090a5;transition:transform .18s}.section-accordion[open] .section-chevron{transform:rotate(180deg)}.section-table-wrap{overflow-x:auto;border-top:1px solid #edf1f7}.section-table{width:100%;border-collapse:collapse;min-width:620px}.section-table th,.section-table td{padding:12px 17px;text-align:left;border-bottom:1px solid #edf1f7;font-size:11px}.section-table th{background:#f9fbfe;color:#7c8ba0;text-transform:uppercase;letter-spacing:.06em;font-size:9px;font-weight:800}.section-table td{color:#52647d;vertical-align:top}.section-table tr:last-child td{border-bottom:0}.question-number{display:inline-flex;min-width:30px;margin-right:8px;color:#7185a8;font-weight:800;font-size:10px}.question-label{display:inline;line-height:1.65;color:#263b59}.type-tag{display:inline-flex;padding:4px 7px;border-radius:7px;background:#f0f4f9;color:#687991;font-size:9px;white-space:nowrap}.muted-dash{color:#a3adbb}.report-disclaimer{display:flex;align-items:flex-start;gap:11px;padding:15px 17px;border:1px solid #dce8fb;border-radius:15px;background:#f4f8ff;color:#4f6689}.report-disclaimer svg{color:#3565d9;flex:none;margin-top:1px}.report-disclaimer p{margin:0;font-size:11px;line-height:1.7}.report-disclaimer strong{color:#284878}
        @media(max-width:1100px){.filter-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.apply-filter{grid-column:1/-1}.report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.report-chart-grid{grid-template-columns:1fr}.chart-trend,.chart-bars{height:300px}}
        @media(max-width:640px){.report-hero{padding:22px 20px;border-radius:19px}.hero-mark{display:none}.report-hero h1{font-size:25px}.report-hero p{font-size:12px}.report-context{gap:6px}.report-context span{font-size:9px}.report-filters{padding:15px}.filter-fields{grid-template-columns:1fr;gap:10px}.apply-filter{grid-column:1/-1;width:100%}.report-kpis{grid-template-columns:1fr 1fr;gap:9px}.report-kpi{padding:13px 11px;gap:9px;flex-direction:column}.kpi-icon{width:35px;height:35px}.report-kpi strong{font-size:23px}.report-kpi>div>span{font-size:10px}.report-kpi small{font-size:9px}.report-panel{padding:15px}.panel-heading h2,.detail-heading h2{font-size:14px}.panel-heading p,.detail-heading p{font-size:10px}.chart-trend,.chart-bars{height:260px}.chart-score{height:250px}.detail-heading{align-items:flex-start}.section-accordion summary{padding:13px 12px;gap:9px}.section-index{width:30px;height:30px}.section-summary-copy strong{font-size:11px}.section-summary-copy small{font-size:9px}.score-pill{font-size:9px;padding:5px 6px}.section-table th,.section-table td{padding:10px 12px}.report-disclaimer{padding:13px}.report-disclaimer p{font-size:10px}}
        html.dark .kuk-report, .dark .kuk-report{--kr-ink:#e5edf9;--kr-muted:#9eacc0;--kr-line:#344258;--kr-bg:#182235;color:var(--kr-ink)}
        html.dark .report-filters,html.dark .report-panel,html.dark .report-kpi,html.dark .report-empty,html.dark .section-accordion,.dark .report-filters,.dark .report-panel,.dark .report-kpi,.dark .report-empty,.dark .section-accordion{background:#182235;border-color:#344258;box-shadow:none}
        html.dark .filter-fields select,html.dark .filter-fields input[type=date],.dark .filter-fields select,.dark .filter-fields input[type=date]{background:#111b2b;border-color:#344258;color:#e5edf9}html.dark .filter-fields label span,.dark .filter-fields label span{color:#aab8cc}html.dark .panel-heading h2,html.dark .detail-heading h2,html.dark .report-kpi strong,html.dark .section-summary-copy strong,html.dark .question-label,.dark .panel-heading h2,.dark .detail-heading h2,.dark .report-kpi strong,.dark .section-summary-copy strong,.dark .question-label{color:#e5edf9}html.dark .section-table th,.dark .section-table th{background:#111b2b;color:#9eacc0}html.dark .section-table td,html.dark .filter-heading span,html.dark .report-kpi>div>span,.dark .section-table td,.dark .filter-heading span,.dark .report-kpi>div>span{color:#aab8cc}html.dark .chart-note,html.dark .report-disclaimer,.dark .chart-note,.dark .report-disclaimer{background:#111f36;border-color:#2a426b;color:#afc0dd}html.dark .report-disclaimer strong,.dark .report-disclaimer strong{color:#dce8ff}html.dark .section-table-wrap,.dark .section-table-wrap{border-color:#344258}html.dark .section-table th,html.dark .section-table td,.dark .section-table th,.dark .section-table td{border-color:#2d3b50}
        .report-chart-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:15px}
        .filter-fields .date-field[hidden]{display:none}.kpi-green{background:#e7f8ee;color:#0a8a4b}.kpi-red{background:#fdecec;color:#c53030}.report-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.chart-wide{height:340px;margin-top:12px}.chart-stack{margin-top:12px}.chart-bd{height:290px;margin-top:10px}.report-bd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.dist-chip{display:inline-flex;margin:0 4px 4px 0;padding:3px 7px;border-radius:7px;background:#f0f4f9;color:#52647d;font-size:9px;white-space:nowrap}.att-pills{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.att-pill{padding:5px 10px;border-radius:999px;font-size:10px;font-weight:750}.att-pill.ok{background:#e7f8ee;color:#0a8a4b}.att-pill.bad{background:#fdecec;color:#c53030}.att-pill.neutral{background:#f1f4f8;color:#68788e}
        @media(max-width:1100px){.report-bd-grid{grid-template-columns:1fr}.report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
        html.dark .dist-chip,.dark .dist-chip{background:#111b2b;color:#aab8cc}html.dark .att-pill.neutral,.dark .att-pill.neutral{background:#111b2b;color:#aab8cc}
    </style>
    <script>
        (() => {
            const report = @json($report);
            const renderCharts = () => {
                if (!window.Highcharts) return;
                const dark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                const axisText = dark ? '#aab8cc' : '#8090a5';
                const gridLine = dark ? '#2d3b50' : '#edf1f7';
                const axisLine = dark ? '#344258' : '#e7edf5';
                const dataLabelText = dark ? '#dbe6f5' : '#425775';
                const palette = ['#4169e1', '#19a58b', '#f59e0b', '#e5484d', '#7954d8', '#0ea5e9', '#84cc16', '#ec4899', '#64748b'];
                Highcharts.setOptions({lang:{thousandsSep:'.',decimalPoint:',',noData:'Belum ada data'},credits:{enabled:false},colors:palette,chart:{style:{fontFamily:'Inter, ui-sans-serif, system-ui, sans-serif'}},title:{style:{fontSize:'13px',fontWeight:'700'}},tooltip:{borderRadius:10,shadow:false,style:{fontSize:'11px'}}});
                const exp = {enabled:true,local:true,libURL:'https://code.highcharts.com/{version}/lib/',filename:'laporan-kuesioner-{{ $audience }}',buttons:{contextButton:{menuItems:['viewFullscreen','printChart','separator','downloadPNG','downloadJPEG','downloadSVG','downloadPDF','separator','downloadCSV','downloadXLS','viewData']}}};
                const base = {exporting:exp,title:{text:null},credits:{enabled:false}};
                const xCat = (cats, extra = {}) => ({categories:cats,lineColor:axisLine,tickLength:0,labels:{style:{color:axisText,fontSize:'10px'}},...extra});
                const yVal = (extra = {}) => ({title:{text:null},min:0,gridLineColor:gridLine,labels:{style:{color:axisText,fontSize:'10px'}},...extra});
                const legend = {itemStyle:{color:axisText,fontSize:'10px',fontWeight:'600'},itemHoverStyle:{color:dataLabelText}};
                const make = (id, options) => { const el = document.getElementById(id); if (el) Highcharts.chart(el, {...base, ...options}); };

                make('rp-trend', {chart:{type:'areaspline',backgroundColor:'transparent',spacing:[14,8,4,2]},xAxis:xCat(report.trend.labels),yAxis:yVal({allowDecimals:false}),legend:{enabled:false},tooltip:{shared:true,pointFormat:'<b>{point.y}</b> respons'},plotOptions:{series:{lineWidth:3,marker:{enabled:false,states:{hover:{enabled:true,radius:5}}},fillOpacity:.12}},series:[{name:'Respons',data:report.trend.values,color:'#4169e1',fillColor:{linearGradient:{x1:0,y1:0,x2:0,y2:1},stops:[[0,'rgba(65,105,225,.25)'],[1,'rgba(65,105,225,0.01)']]}}]});

                make('rp-section-index', {chart:{type:'column',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(report.section_chart.index_labels),yAxis:yVal({max:100}),legend:{enabled:false},tooltip:{pointFormat:'Indeks: <b>{point.y:.1f}</b>/100'},plotOptions:{column:{borderRadius:6,pointWidth:34,dataLabels:{enabled:true,format:'{y:.1f}',style:{fontSize:'10px',textOutline:'none',color:dataLabelText}}}},series:[{name:'Indeks',data:report.section_chart.index_values,color:'#19a58b'}]});

                make('rp-lowest', {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(report.lowest_questions.labels,{labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({max:100}),legend:{enabled:false},tooltip:{pointFormat:'Indeks: <b>{point.y:.1f}</b>/100'},plotOptions:{bar:{borderRadius:5,pointWidth:16,colorByPoint:false,dataLabels:{enabled:true,format:'{y:.1f}',style:{fontSize:'10px',fontWeight:'700',textOutline:'none',color:dataLabelText}}}},series:[{name:'Indeks',data:report.lowest_questions.values,color:'#e5484d'}]});

                make('rp-section-counts', {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(report.section_chart.count_labels,{lineColor:'transparent',labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({allowDecimals:false}),legend:{enabled:false},tooltip:{pointFormat:'<b>{point.y}</b> jawaban'},plotOptions:{bar:{borderRadius:5,pointWidth:18,groupPadding:.16,dataLabels:{enabled:true,style:{fontSize:'10px',fontWeight:'700',textOutline:'none',color:dataLabelText}}}},series:[{name:'Jawaban',data:report.section_chart.count_values,color:'#6687ee'}]});

                const stacked = (id, data, colors) => make(id, {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(data.categories,{labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({max:100,labels:{format:'{value}%',style:{color:axisText,fontSize:'10px'}}}),legend:{...legend},tooltip:{shared:false,pointFormat:'{series.name}: <b>{point.y}</b> ({point.percentage:.0f}%)'},plotOptions:{bar:{stacking:'percent',borderWidth:0,pointWidth:18}},colors:colors,series:data.series});
                const scaleColors = ['#e5484d','#f59e0b','#84cc16','#19a58b','#4169e1','#7954d8','#0ea5e9','#ec4899','#64748b','#0f766e'];
                stacked('rp-scale-stack', report.scale_stack, scaleColors);
                stacked('rp-choice-stack', report.choice_stack, palette);

                const bdTypes = {age_group:'pie',education:'pie'};
                Object.entries(report.breakdowns).forEach(([key, data]) => {
                    if (!data.labels.length) return;
                    const pairs = data.labels.map((label, i) => ({name:label,y:data.values[i]}));
                    if (bdTypes[key] === 'pie') {
                        make('rp-bd-' + key, {chart:{type:'pie',backgroundColor:'transparent'},tooltip:{pointFormat:'<b>{point.y}</b> responden ({point.percentage:.1f}%)'},plotOptions:{pie:{innerSize:'55%',borderWidth:0,dataLabels:{enabled:true,format:'{point.name}: {point.percentage:.0f}%',style:{fontSize:'10px',textOutline:'none',color:dataLabelText}}}},series:[{name:'Responden',data:pairs}]});
                    } else {
                        make('rp-bd-' + key, {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(data.labels,{lineColor:'transparent',labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({allowDecimals:false}),legend:{enabled:false},tooltip:{pointFormat:'<b>{point.y}</b> responden'},plotOptions:{bar:{borderRadius:5,pointWidth:16,dataLabels:{enabled:true,style:{fontSize:'10px',fontWeight:'700',textOutline:'none',color:dataLabelText}}}},series:[{name:'Responden',data:data.values,color:'#4169e1'}]});
                    }
                });

                const att = report.attendance;
                if (att.rows.length) {
                    make('rp-attendance', {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(att.rows.map(r => r.name),{labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({allowDecimals:false}),legend:{...legend},tooltip:{shared:true},plotOptions:{bar:{borderRadius:4,pointPadding:.05,groupPadding:.12,dataLabels:{enabled:true,style:{fontSize:'9px',textOutline:'none',color:dataLabelText}}}},series:[{name:'Terdaftar',data:att.rows.map(r => r.registered),color:'#94a3b8'},{name:'Hadir (lapor pengawas)',data:att.rows.map(r => r.present),color:'#4169e1'},{name:'Mengisi kuesioner peserta',data:att.rows.map(r => r.participant_responses),color:'#19a58b'}]});
                }

                make('rp-issue-ratio', {chart:{type:'pie',backgroundColor:'transparent'},tooltip:{pointFormat:'<b>{point.y}</b> responden ({point.percentage:.1f}%)'},plotOptions:{pie:{innerSize:'60%',borderWidth:0,dataLabels:{enabled:true,format:'{point.name}: {point.percentage:.1f}%',style:{fontSize:'10px',textOutline:'none',color:dataLabelText}}}},series:[{name:'Responden',data:[{name:'Ada kendala',y:report.kpis.issues,color:'#e5484d'},{name:'Tanpa kendala',y:Math.max(0, report.kpis.responses - report.kpis.issues),color:'#19a58b'}]}]});
                make('rp-issue-handlers', {chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,4,0]},xAxis:xCat(report.issue_handlers.labels,{lineColor:'transparent',labels:{style:{color:axisText,fontSize:'10px'},useHTML:true}}),yAxis:yVal({allowDecimals:false}),legend:{enabled:false},tooltip:{pointFormat:'<b>{point.y}</b> kendala'},plotOptions:{bar:{borderRadius:5,pointWidth:16,dataLabels:{enabled:true,style:{fontSize:'10px',fontWeight:'700',textOutline:'none',color:dataLabelText}}}},series:[{name:'Kendala',data:report.issue_handlers.values,color:'#f59e0b'}]});
            };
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
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', renderCharts, {once:true}); else renderCharts();
            document.addEventListener('livewire:navigated', renderCharts);
        })();
    </script>
</x-filament-panels::page>
