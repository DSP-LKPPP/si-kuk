<x-filament-panels::page>
    @php
        $formatIndex = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', '.');
        $meterWidth = fn (?float $value): string => $value === null ? '0%' : number_format(max(0, min(100, $value)), 1, '.', '').'%';
        $partyLabels = implode(', ', array_column($cumulative['parties'], 'label'));
        $summaries = array_values(array_filter([
            $period ? ['title' => 'IPS Periode', 'subtitle' => $periodLabel, 'icon' => 'heroicon-o-calendar-days', 'tone' => 'kpi-blue', 'data' => $period, 'trend' => $periodTrend] : null,
            ['title' => 'IPS Kumulatif', 'subtitle' => 'Seluruh data', 'icon' => 'heroicon-o-presentation-chart-line', 'tone' => 'kpi-violet', 'data' => $cumulative, 'trend' => $cumulativeTrend],
        ]));
        $partyTones = ['kpi-teal', 'kpi-amber', 'kpi-green', 'kpi-red', 'kpi-blue', 'kpi-violet'];
        $comparisonLabel = $periodTrend['comparison']['label'] ?? null;
        $baselineData = $periodTrend['comparison']['data'] ?? null;
        $changeOf = \App\Services\IpsPbjTrend::change(...);
    @endphp

    <div class="kuk-report ips-report space-y-6">
        {{-- Hero --}}
        <section class="report-hero">
            <div class="report-hero-copy">
                <span class="report-eyebrow"><span class="eyebrow-dot"></span> INDEKS PENGELOLAAN SERTIFIKASI · {{ strtoupper($levelLabel) }}</span>
                <h1>IPS PBJ {{ $levelLabel }}</h1>
                <p>Kesimpulan seluruh Google Form {{ $levelLabel }} ({{ $partyLabels }}) dalam skala 0–100. Nilai periode mengikuti bulan pelaksanaan, nilai kumulatif mencakup seluruh data.</p>
                <div class="report-context">
                    <span title="Level: {{ $levelLabel }}"><strong>Level:</strong> {{ $levelLabel }}</span>
                    <span title="Periode: {{ $periodLabel ?? 'Belum ada data bulan' }}"><strong>Periode:</strong> {{ $periodLabel ?? 'Belum ada data bulan' }}</span>
                    <span title="Pihak dinilai: {{ $partyLabels }}"><strong>Pihak:</strong> {{ $partyLabels }}</span>
                    <span><strong>Skala:</strong> 0–100</span>
                </div>
                @include('filament.pages.partials.report-freshness', ['onDark' => true])
            </div>
            <div class="hero-mark" aria-hidden="true">
                <div class="hero-mark-ring ring-one"></div><div class="hero-mark-ring ring-two"></div>
                <div class="hero-mark-center"><x-filament::icon icon="heroicon-o-presentation-chart-line" class="h-10 w-10" /></div>
                <span class="hero-float float-one"><x-filament::icon icon="heroicon-o-chart-bar" class="h-4 w-4" /></span>
                <span class="hero-float float-two"><x-filament::icon icon="heroicon-o-check-badge" class="h-4 w-4" /></span>
            </div>
        </section>

        {{-- Filter --}}
        <section class="report-filters" aria-label="Filter IPS PBJ">
            <div class="filter-heading">
                <div>
                    <strong>Filter laporan</strong>
                    <span>Pilih level kuesioner dan periode pelaksanaan: bulanan, triwulan (satu atau beberapa TW berurutan), tahunan, atau rentang tanggal. Hasil langsung mengikuti pilihan.</span>
                </div>
                <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl() }}" class="reset-filter">Reset filter</a>
            </div>
            <div class="filter-fields ips-filter-fields">
                <label>
                    <span>Level kuesioner</span>
                    <select wire:model.live="level" @disabled(count($levelOptions) < 2)>
                        @foreach($levelOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Jenis periode</span>
                    <select wire:model.live="periodMode">
                        @foreach($periodModes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                @if($periodMode === 'month')
                    @if($monthLabels !== [])
                        <label>
                            <span>Bulan periode</span>
                            <select wire:model.live="month">
                                @foreach($monthLabels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <div class="filter-fixed-level">
                            <span class="filter-field-label">Bulan periode</span>
                            <span class="filter-fixed-value">Belum ada data bulan pelaksanaan</span>
                        </div>
                    @endif
                @elseif($periodMode === 'quarter' || $periodMode === 'year')
                    <label>
                        <span>Tahun</span>
                        <select wire:model.live="year">
                            @foreach($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($periodMode === 'quarter')
                        <label>
                            <span>Dari triwulan</span>
                            <select wire:model.live="quarterFrom">
                                @foreach($quarterOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Sampai triwulan</span>
                            <select wire:model.live="quarterTo">
                                @foreach($quarterOptions as $value => $label)
                                    <option value="{{ $value }}" @disabled($value < $quarterFrom)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                @else
                    <label>
                        <span>Dari tanggal</span>
                        <input type="date" wire:model.live.blur="startDate" aria-label="Tanggal mulai" />
                    </label>
                    <label>
                        <span>Sampai tanggal</span>
                        <input type="date" wire:model.live.blur="endDate" min="{{ $startDate }}" aria-label="Tanggal akhir" />
                    </label>
                @endif

                <label>
                    <span>Bandingkan dengan</span>
                    <select wire:model.live="comparison" @disabled(count($comparisonOptions) < 2)>
                        @foreach($comparisonOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                @if($periodMode === 'quarter')
                    <div class="ips-quarter-presets" role="group" aria-label="Pilihan cepat triwulan">
                        <span class="filter-field-label">Pilihan cepat</span>
                        <div>
                            @foreach([[1, 1, 'TW 1'], [1, 2, 'TW 1 + TW 2'], [1, 3, 'TW 1 – TW 3'], [3, 4, 'TW 3 + TW 4'], [1, 4, 'Setahun']] as [$presetFrom, $presetTo, $presetLabel])
                                <button type="button" @class(['ips-preset', 'is-active' => $quarterFrom === $presetFrom && $quarterTo === $presetTo]) wire:click="applyQuarterPreset({{ $presetFrom }}, {{ $presetTo }})">{{ $presetLabel }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="ips-filter-status" role="status" aria-live="polite">
                    <span class="ips-filter-status-idle" wire:loading.remove wire:target="level,periodMode,comparison,month,year,quarterFrom,quarterTo,startDate,endDate,applyQuarterPreset">
                        @if($periodLabel || $periodMode === 'month')
                            <x-filament::icon icon="heroicon-o-check-circle" class="h-4 w-4" />
                            <span>Menampilkan {{ $levelLabel }}{{ $periodLabel ? ' · '.$periodLabel : '' }}</span>
                        @else
                            <x-filament::icon icon="heroicon-o-information-circle" class="h-4 w-4 ips-status-hint" />
                            <span>Isi tanggal mulai dan tanggal akhir untuk menghitung IPS periode.</span>
                        @endif
                    </span>
                    <span class="ips-filter-status-loading" wire:loading.flex wire:target="level,periodMode,comparison,month,year,quarterFrom,quarterTo,startDate,endDate,applyQuarterPreset">
                        <x-filament::loading-indicator class="h-4 w-4" />
                        <span>Memperbarui data…</span>
                    </span>
                </div>
            </div>
        </section>

        <div class="ips-content space-y-6" wire:loading.class="ips-is-loading" wire:target="level,periodMode,comparison,month,year,quarterFrom,quarterTo,startDate,endDate,applyQuarterPreset">
            {{-- Nilai IPS periode & kumulatif --}}
            <section class="ips-summary-grid {{ count($summaries) > 1 ? 'has-two' : '' }}" aria-label="Nilai IPS PBJ">
                @foreach($summaries as $summary)
                    @php($value = $summary['data']['value'])
                    @php($comparison = $summary['trend']['comparison'])
                    <article class="report-panel ips-score-card">
                        <div class="ips-score-head">
                            <span class="kpi-icon {{ $summary['tone'] }}"><x-filament::icon :icon="$summary['icon']" class="h-5 w-5" /></span>
                            <div>
                                <span class="panel-overline">{{ strtoupper($summary['title']) }}</span>
                                <h2>{{ $summary['subtitle'] }}</h2>
                            </div>
                        </div>

                        <div class="ips-score-value">
                            <strong @class(['is-empty' => $value === null])>{{ $formatIndex($value) }}</strong>
                            @if($value !== null)
                                <span>/ 100</span>
                            @else
                                <span>Belum dapat dihitung</span>
                            @endif
                            @include('filament.pages.partials.ips-pbj-delta', ['change' => $comparison['change'] ?? null, 'unit' => 'poin'])
                        </div>
                        @if($value !== null && $comparison)
                            @include('filament.pages.partials.ips-pbj-comparison-note', ['comparison' => $comparison, 'responses' => \App\Services\IpsPbjTrend::responses($summary['data'])])
                        @endif
                        @include('filament.pages.partials.ips-pbj-sparkline', ['points' => $summary['trend']['points'], 'direction' => $comparison['change']['direction'] ?? 'flat', 'title' => $summary['title']])
                        <div class="ips-meter" role="img" aria-label="Nilai {{ $summary['title'] }} {{ $formatIndex($value) }} dari 100">
                            <span style="width: {{ $meterWidth($value) }}"></span>
                        </div>

                        <div class="ips-party-grid">
                            @foreach($summary['data']['parties'] as $partyIndex => $party)
                                <div class="ips-party">
                                    <span class="ips-party-label" title="{{ $party['label'] }}">
                                        <i class="ips-party-dot {{ $partyTones[$partyIndex % count($partyTones)] }}"></i>{{ $party['label'] }}
                                    </span>
                                    <div class="ips-party-value">
                                        <strong @class(['is-empty' => $party['value'] === null])>{{ $party['value'] === null ? 'Belum ada data' : $formatIndex($party['value']) }}</strong>
                                        @include('filament.pages.partials.ips-pbj-delta', ['change' => $changeOf($party['value'], $comparison['data']['parties'][$partyIndex]['value'] ?? null), 'unit' => null])
                                    </div>
                                    <div class="ips-meter is-small"><span style="width: {{ $meterWidth($party['value']) }}"></span></div>
                                </div>
                            @endforeach
                        </div>

                        @include('filament.pages.partials.ips-pbj-missing-note', ['ips' => $summary['data']])
                    </article>
                @endforeach
            </section>

            {{-- Penyebab perubahan terhadap periode pembanding --}}
            @if($drivers)
                @include('filament.pages.partials.ips-pbj-drivers', ['comparison' => $periodTrend['comparison'], 'responses' => \App\Services\IpsPbjTrend::responses($period)])
            @endif

            {{-- Rincian per pihak & unsur (format sheet "IPS PBJ") --}}
            <section class="report-detail-section">
                <div class="detail-heading">
                    <div>
                        <span class="panel-overline">RINCIAN LAPORAN · FORMAT SHEET IPS PBJ</span>
                        <h2>Rincian per pihak dan unsur</h2>
                        <p>Unsur atau pihak yang belum ada data ditandai dan tidak ikut dihitung.</p>
                    </div>
                    <span class="detail-count">{{ count($cumulative['parties']) }} pihak</span>
                </div>
                <div class="excel-table-wrap">
                    <table class="excel-table ips-table">
                        <caption class="sr-only">Rincian IPS PBJ per pihak dan unsur</caption>
                        <thead>
                            <tr>
                                <th scope="col">Pihak</th>
                                <th scope="col">Unsur</th>
                                @if($period)
                                    <th scope="col" class="num">Periode {{ $periodLabel }}</th>
                                    <th scope="col" class="num">Perubahan vs {{ $comparisonLabel }}</th>
                                @endif
                                <th scope="col" class="num">Kumulatif</th>
                            </tr>
                        </thead>
                        @foreach($cumulative['parties'] as $partyIndex => $party)
                            @php($periodParty = $period['parties'][$partyIndex] ?? null)
                            <tbody class="excel-item">
                                @foreach($party['elements'] as $elementIndex => $element)
                                    @php($periodElement = $periodParty['elements'][$elementIndex] ?? null)
                                    <tr>
                                        @if($elementIndex === 0)
                                            <th scope="rowgroup" rowspan="{{ count($party['elements']) + 1 }}" class="excel-question ips-party-cell">
                                                <span class="ips-party-label"><i class="ips-party-dot {{ $partyTones[$partyIndex % count($partyTones)] }}"></i>{{ $party['label'] }}</span>
                                                <small>{{ number_format($party['responses'], 0, ',', '.') }} responden (kumulatif)</small>
                                            </th>
                                        @endif
                                        <td>{{ $element['label'] }}</td>
                                        @if($period)
                                            <td @class(['num', 'is-empty' => ($periodElement['value'] ?? null) === null])>{{ ($periodElement['value'] ?? null) === null ? 'Belum ada data' : $formatIndex($periodElement['value']) }}</td>
                                            <td class="num">@include('filament.pages.partials.ips-pbj-delta', ['change' => $changeOf($periodElement['value'] ?? null, $baselineData['parties'][$partyIndex]['elements'][$elementIndex]['value'] ?? null), 'unit' => null, 'placeholder' => '—'])</td>
                                        @endif
                                        <td @class(['num', 'is-empty' => $element['value'] === null])>{{ $element['value'] === null ? 'Belum ada data' : $formatIndex($element['value']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="excel-total">
                                    <td>Rata-rata {{ $party['label'] }}</td>
                                    @if($period)
                                        <td @class(['num', 'is-empty' => ($periodParty['value'] ?? null) === null])>{{ ($periodParty['value'] ?? null) === null ? 'Tidak dihitung' : $formatIndex($periodParty['value']) }}</td>
                                        <td class="num">@include('filament.pages.partials.ips-pbj-delta', ['change' => $changeOf($periodParty['value'] ?? null, $baselineData['parties'][$partyIndex]['value'] ?? null), 'unit' => null, 'placeholder' => '—'])</td>
                                    @endif
                                    <td @class(['num', 'is-empty' => $party['value'] === null])>{{ $party['value'] === null ? 'Tidak dihitung' : $formatIndex($party['value']) }}</td>
                                </tr>
                            </tbody>
                        @endforeach
                        <tfoot>
                            <tr class="ips-grand-total">
                                <th scope="row" colspan="2">Indeks Pengelolaan Sertifikasi PBJ</th>
                                @if($period)
                                    <td class="num">{{ $formatIndex($period['value']) }}</td>
                                    <td class="num">@include('filament.pages.partials.ips-pbj-delta', ['change' => $changeOf($period['value'], $baselineData['value'] ?? null), 'unit' => null, 'placeholder' => '—'])</td>
                                @endif
                                <td class="num">{{ $formatIndex($cumulative['value']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Cara menghitung --}}
            <details class="section-accordion ips-method" wire:ignore.self>
                <summary>
                    <span class="section-index"><x-filament::icon icon="heroicon-o-calculator" class="h-4 w-4" /></span>
                    <span class="section-summary-copy">
                        <span class="panel-overline"><span class="overline-dot blue"></span> METODOLOGI</span>
                        <strong>Cara menghitung IPS PBJ</strong>
                        <small>Klik untuk melihat urutan perhitungan dari nilai butir hingga indeks akhir.</small>
                    </span>
                    <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 section-chevron" />
                </summary>
                <div class="ips-method-body">
                <ol class="ips-steps">
                    <li><strong>Nilai butir</strong><span>Butir Ya/Tidak memakai simpulan (% jawaban sesuai harapan); butir skala memakai rata-rata skor ÷ skor maksimum × 100.</span></li>
                    @if($isLevelOne)
                        <li><strong>Nilai unsur</strong><span>Rata-rata nilai butir pada unsur tersebut. Unsur Peserta mengikuti bagian kuesioner; unsur PUK dan Pengawas mengikuti kluster.</span></li>
                    @else
                        <li><strong>Nilai unsur</strong><span>Nilai aspek penilaian (rata-rata skor 1–4 ÷ 4). Pilihan saran perbaikan tidak dinilai.</span></li>
                    @endif
                    <li><strong>Nilai pihak</strong><span>Rata-rata unsur yang memiliki data.</span></li>
                    <li><strong>IPS PBJ {{ $levelLabel }}</strong><span>Rata-rata nilai {{ $partyLabels }} dengan bobot sama. Pihak yang belum ada data tidak dihitung dan disebutkan pada keterangan.</span></li>
                </ol>
                <ul class="ips-notes">
                    <li>IPS Periode dihitung dari kuesioner dengan tanggal pelaksanaan di dalam periode terpilih (bulan, gabungan triwulan berurutan, tahun, atau rentang tanggal). IPS Kumulatif selalu memakai seluruh data.</li>
                    <li>Perubahan adalah selisih poin nilai periode terpilih dengan periode pembanding (hijau naik, merah turun). Pada IPS Kumulatif, pembandingnya adalah nilai kumulatif sebelum data bulan terbaru masuk. Periode tanpa data tidak dibandingkan dan tampil sebagai jeda pada grafik.</li>
                    @foreach($cumulative['parties'] as $party)
                        @if($party['exclusion_note'] !== '')
                            <li>{{ $party['label'] }}: {{ $party['exclusion_note'] }}</li>
                        @endif
                    @endforeach
                    @if($isLevelOne)
                        <li>Perbaikan dari rekap Excel: nilai periode unsur Pengawas kini memakai semua butir kluster Pelaksana Uji Kompetensi (butir 1–7 dan 9–11), sama seperti nilai kumulatif. Rumus Excel periode hanya memakai butir 6, 7, 9, 10, dan 11.</li>
                    @else
                        <li>Rekap Excel Non Level 1 belum memiliki sheet IPS; rumus Level 1 diterapkan pada aspek kelima Google Form Non Level 1.</li>
                    @endif
                </ul>
                </div>
            </details>
        </div>
    </div>

    @include('filament.pages.survey-report.styles')
    @include('filament.pages.partials.ips-pbj-styles')
    @include('filament.pages.partials.ips-pbj-trend-styles')
</x-filament-panels::page>
