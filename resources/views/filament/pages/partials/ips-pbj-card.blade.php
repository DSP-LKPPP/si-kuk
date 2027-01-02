{{-- Kartu ringkas IPS PBJ (kumulatif) per level kuesioner pada dasbor. Membutuhkan $levels: list hasil IpsPbjAnalytics::build() dengan kunci 'trend' dari IpsPbjTrend::dashboardSummary(). --}}
@php
    $formatIndex = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', '.');
    $meterWidth = fn (?float $value): string => $value === null ? '0%' : number_format(max(0, min(100, $value)), 1, '.', '').'%';
    $partyDots = ['bg-teal-500', 'bg-amber-500', 'bg-emerald-500', 'bg-rose-500', 'bg-blue-500', 'bg-violet-500'];
@endphp

<section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-label="Indeks Pengelolaan Sertifikasi PBJ">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                <x-filament::icon icon="heroicon-o-presentation-chart-line" class="h-5 w-5" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Indeks Pengelolaan Sertifikasi PBJ</span>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kumulatif seluruh data · skala 0–100</p>
            </div>
        </div>
        <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl() }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-indigo-600 transition hover:border-indigo-300 hover:bg-indigo-50 dark:border-slate-700 dark:text-indigo-400 dark:hover:border-indigo-700 dark:hover:bg-indigo-950/40">
            <span>Lihat rincian</span>
            <x-filament::icon icon="heroicon-m-arrow-right" class="h-3.5 w-3.5" />
        </a>
    </div>

    <div class="mt-4">
        @include('filament.pages.partials.report-freshness', ['takenAt' => $ipsTakenAt])
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 {{ count($levels) > 1 ? 'lg:grid-cols-2' : '' }}">
        @foreach($levels as $ips)
            @php($comparison = $ips['trend']['comparison'])
            @php($latest = $ips['trend']['latest'])
            <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl(['level' => $ips['level_code']]) }}" class="group block rounded-xl border border-slate-100 bg-slate-50/60 p-4 transition hover:border-indigo-200 hover:bg-white hover:shadow-sm dark:border-slate-800 dark:bg-slate-800/30 dark:hover:border-indigo-800 dark:hover:bg-slate-800/60">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 transition group-hover:text-indigo-600 dark:text-slate-400 dark:group-hover:text-indigo-400">IPS PBJ {{ $ips['level_label'] }}</span>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="text-3xl font-extrabold tracking-tight {{ $ips['value'] === null ? 'text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white' }}">{{ $formatIndex($ips['value']) }}</span>
                            @if($ips['value'] !== null)
                                <span class="text-xs font-semibold text-slate-400">/ 100</span>
                            @endif
                            @include('filament.pages.partials.ips-pbj-delta', ['change' => $comparison['change'] ?? null, 'unit' => 'poin'])
                        </div>
                    </div>
                    <x-filament::icon icon="heroicon-m-chevron-right" class="mb-1 h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500" />
                </div>
                @if($ips['value'] !== null && $comparison)
                    @include('filament.pages.partials.ips-pbj-comparison-note', ['comparison' => $comparison, 'responses' => \App\Services\IpsPbjTrend::responses($ips)])
                @endif
                @include('filament.pages.partials.ips-pbj-sparkline', ['points' => $ips['trend']['points'], 'direction' => $comparison['change']['direction'] ?? 'flat', 'title' => 'IPS Kumulatif '.$ips['level_label']])
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-700/60">
                    <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500" style="width: {{ $meterWidth($ips['value']) }}"></div>
                </div>

                @if($latest)
                    <dl class="ips-latest">
                        <div>
                            <dt>{{ $latest['label'] }}</dt>
                            <dd><strong>{{ $formatIndex($latest['value']) }}</strong> <small>{{ number_format($latest['responses'], 0, ',', '.') }} responden</small></dd>
                        </div>
                        @foreach(['previous' => 'vs bulan sebelumnya', 'last_year' => 'vs tahun lalu'] as $key => $label)
                            <div title="{{ $latest[$key]['label'] }}: {{ $latest[$key]['value'] === null ? 'belum ada data' : $formatIndex($latest[$key]['value']) }}">
                                <dt>{{ $label }}</dt>
                                <dd>@include('filament.pages.partials.ips-pbj-delta', ['change' => $latest[$key]['change'], 'unit' => null, 'placeholder' => 'Belum ada data'])</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($ips['parties'] as $partyIndex => $party)
                        <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2 dark:border-slate-800 dark:bg-slate-900">
                            <span class="flex items-center gap-1.5 truncate text-[11px] font-medium text-slate-500 dark:text-slate-400" title="{{ $party['label'] }}">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $partyDots[$partyIndex % count($partyDots)] }}"></span>
                                <span class="truncate">{{ $party['label'] }}</span>
                            </span>
                            <strong class="mt-1 block {{ $party['value'] === null ? 'text-xs font-semibold text-slate-400 dark:text-slate-500' : 'text-base font-extrabold text-slate-900 dark:text-white' }}">{{ $party['value'] === null ? 'Belum ada data' : $formatIndex($party['value']) }}</strong>
                            <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full {{ $partyDots[$partyIndex % count($partyDots)] }}" style="width: {{ $meterWidth($party['value']) }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @include('filament.pages.partials.ips-pbj-missing-note', ['ips' => $ips])
            </a>
        @endforeach
    </div>
</section>
@include('filament.pages.partials.ips-pbj-trend-styles')
