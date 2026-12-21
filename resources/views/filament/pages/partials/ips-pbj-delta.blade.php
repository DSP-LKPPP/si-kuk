{{-- Lencana perubahan nilai IPS. Membutuhkan $change (IpsPbjTrend::change()) dan $unit (string|null); opsional $placeholder saat belum dapat dibandingkan. --}}
@if($change !== null)
    @php
        [$sign, $description, $icon] = [
            'up' => ['+', 'Naik', 'heroicon-m-arrow-trending-up'],
            'down' => ['−', 'Turun', 'heroicon-m-arrow-trending-down'],
            'flat' => ['', 'Tetap', 'heroicon-m-minus'],
        ][$change['direction']];
    @endphp
    <span class="ips-delta is-{{ $change['direction'] }}">
        <x-filament::icon :icon="$icon" class="h-3.5 w-3.5" />
        <span class="sr-only">{{ $description }}</span>
        <span>{{ $sign }}{{ number_format(abs($change['delta']), 1, ',', '.') }}{{ $unit ? ' '.$unit : '' }}</span>
    </span>
@elseif(isset($placeholder))
    <span class="ips-delta-empty">{{ $placeholder }}</span>
@endif
