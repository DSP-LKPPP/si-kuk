{{-- Kartu ringkas IPS PBJ (kumulatif) per level kuesioner pada dasbor. Membutuhkan $levels: list hasil IpsPbjAnalytics::build(). --}}
@php($formatIndex = fn (?float $value): string => $value === null ? 'Belum ada data' : number_format($value, 1, ',', '.'))

<div class="rounded-2xl border border-indigo-200/80 bg-white p-5 shadow-sm dark:border-indigo-900/60 dark:bg-slate-900">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                <x-filament::icon icon="heroicon-o-presentation-chart-line" class="h-5 w-5" />
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Indeks Pengelolaan Sertifikasi PBJ</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kumulatif seluruh data · skala 0–100</p>
            </div>
        </div>
        <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl() }}" class="inline-flex shrink-0 items-center gap-1.5 text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">
            <span>Lihat rincian</span>
            <x-filament::icon icon="heroicon-o-arrow-right" class="h-3.5 w-3.5" />
        </a>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 {{ count($levels) > 1 ? 'lg:grid-cols-2' : '' }}">
        @foreach($levels as $ips)
            <div class="rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                <div class="flex items-baseline justify-between gap-2">
                    <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl(['level' => $ips['level_code']]) }}" class="text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-indigo-600 dark:text-slate-400">IPS PBJ {{ $ips['level_label'] }}</a>
                    <span class="text-2xl font-extrabold tracking-tight {{ $ips['value'] === null ? 'text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white' }}">
                        {{ $ips['value'] === null ? '—' : number_format($ips['value'], 1, ',', '.') }}
                    </span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-3">
                    @foreach($ips['parties'] as $party)
                        <div class="rounded-lg bg-slate-50 px-2.5 py-1.5 dark:bg-slate-800/60">
                            <span class="block truncate text-slate-500 dark:text-slate-400">{{ $party['label'] }}</span>
                            <strong class="{{ $party['value'] === null ? 'font-semibold text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white' }}">{{ $formatIndex($party['value']) }}</strong>
                        </div>
                    @endforeach
                </div>
                @include('filament.pages.partials.ips-pbj-missing-note', ['ips' => $ips])
            </div>
        @endforeach
    </div>
</div>
