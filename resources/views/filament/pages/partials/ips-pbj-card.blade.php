{{-- Kartu ringkas IPS PBJ (kumulatif) pada dasbor. Membutuhkan $ips dari IpsPbjAnalytics::build(). --}}
@php($formatIndex = fn (?float $value): string => $value === null ? 'Belum ada data' : number_format($value, 1, ',', '.'))

<div class="rounded-2xl border border-indigo-200/80 bg-white p-5 shadow-sm dark:border-indigo-900/60 dark:bg-slate-900">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                <x-filament::icon icon="heroicon-o-presentation-chart-line" class="h-6 w-6" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">IPS PBJ Level 1 · Kumulatif</span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight {{ $ips['value'] === null ? 'text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white' }}">
                        {{ $ips['value'] === null ? '—' : number_format($ips['value'], 1, ',', '.') }}
                    </span>
                    @if($ips['value'] !== null)
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">/ 100</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Indeks Pengelolaan Sertifikasi PBJ</p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 text-xs lg:min-w-96">
            @foreach($ips['parties'] as $party)
                <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                    <span class="block text-slate-500 dark:text-slate-400">{{ $party['label'] }}</span>
                    <strong class="{{ $party['value'] === null ? 'font-semibold text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white' }}">{{ $formatIndex($party['value']) }}</strong>
                </div>
            @endforeach
        </div>

        <a href="{{ \App\Filament\Pages\IpsPbjReport::getUrl() }}"
           class="inline-flex shrink-0 items-center gap-1.5 text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">
            <span>Lihat rincian</span>
            <x-filament::icon icon="heroicon-o-arrow-right" class="h-3.5 w-3.5" />
        </a>
    </div>

    @include('filament.pages.partials.ips-pbj-missing-note', ['ips' => $ips])
</div>
