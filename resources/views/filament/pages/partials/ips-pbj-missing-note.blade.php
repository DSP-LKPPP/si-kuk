{{-- Keterangan pihak IPS PBJ yang belum ada data sehingga tidak dihitung. Membutuhkan $ips dari IpsPbjAnalytics::build(). --}}
@if($ips['missing_labels'] !== [])
    <div class="mt-3 flex gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
        <x-filament::icon icon="heroicon-o-information-circle" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>
            @if($ips['counted_labels'] === [])
                Belum ada data dari {{ implode(', ', $ips['missing_labels']) }}, sehingga IPS belum dapat dihitung.
            @else
                <strong>{{ implode(' dan ', $ips['missing_labels']) }}</strong> belum ada data sehingga tidak dihitung.
                IPS sementara dihitung dari {{ implode(' dan ', $ips['counted_labels']) }} saja.
            @endif
        </span>
    </div>
@endif
