{{-- Grafik garis kecil IPS. Membutuhkan $points (list titik IpsPbjTrend), $direction (up|down|flat), dan $title. --}}
@php
    $values = array_values(array_filter(array_column($points, 'value'), fn (?float $value): bool => $value !== null));
@endphp
@if(count($values) > 1)
    @php
        // Rentang minimal 10 poin agar perubahan kecil tidak terlihat dramatis.
        $middle = (min($values) + max($values)) / 2;
        $span = max(10, (max($values) - min($values)) * 1.2);
        $lastIndex = count($points) - 1;
        $slot = 100 / count($points);
        $css = fn (float $number): string => number_format($number, 2, '.', '');

        $segments = [[]];
        $marks = [];
        foreach ($points as $index => $point) {
            if ($point['value'] === null) {
                $segments[] = [];

                continue;
            }
            $marks[$index] = 50 - ($point['value'] - $middle) / $span * 84;
            $segments[array_key_last($segments)][] = $css($slot * ($index + .5)).' '.$css($marks[$index]);
        }
        $segments = array_filter($segments, fn (array $segment): bool => count($segment) > 1);
        $describe = fn (array $point): string => $point['label'].' '.($point['value'] === null
            ? 'belum ada data'
            : number_format($point['value'], 1, ',', '.').' ('.number_format($point['responses'], 0, ',', '.').' responden)');
    @endphp
    <figure class="ips-spark is-{{ $direction }}">
        <div class="ips-spark-plot" aria-hidden="true">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none">
                @foreach($segments as $segment)
                    <path class="ips-spark-area" d="M{{ strtok($segment[0], ' ') }} 100 L{{ implode(' L', $segment) }} L{{ strtok($segment[count($segment) - 1], ' ') }} 100 Z" />
                    <path class="ips-spark-line" d="M{{ implode(' L', $segment) }}" vector-effect="non-scaling-stroke" />
                @endforeach
            </svg>
            @foreach($points as $index => $point)
                <span @class(['ips-spark-hit', 'is-start' => $index < $lastIndex / 3, 'is-end' => $index > $lastIndex * 2 / 3]) style="left: {{ $css($slot * $index) }}%; width: {{ $css($slot) }}%">
                    @isset($marks[$index])
                        <i @class(['ips-spark-dot', 'is-visible' => $index === $lastIndex || (! isset($marks[$index - 1]) && ! isset($marks[$index + 1]))]) style="top: {{ $css($marks[$index]) }}%"></i>
                    @endisset
                    <span class="ips-spark-tip">
                        <strong>{{ $point['value'] === null ? 'Belum ada data' : number_format($point['value'], 1, ',', '.') }}</strong>
                        {{ $point['label'] }}{{ $point['value'] === null ? '' : ' · '.number_format($point['responses'], 0, ',', '.').' responden' }}
                    </span>
                </span>
            @endforeach
        </div>
        <figcaption>
            <span class="sr-only">Tren {{ $title }}: {{ implode('; ', array_map($describe, $points)) }}</span>
            <span aria-hidden="true">{{ $points[0]['label'] }}</span>
            <span aria-hidden="true">{{ $points[$lastIndex]['label'] }}</span>
        </figcaption>
    </figure>
@endif
