{{-- Penyebab perubahan IPS per unsur dan butir. Membutuhkan $drivers (IpsPbjTrend::drivers()), $comparison (IpsPbjTrend::comparePeriod()), $periodLabel, dan $responses. --}}
@php
    $number = fn (float $value): string => number_format($value, 1, ',', '.');
    $signed = fn (float $value): string => ($value > 0 ? '+' : ($value < 0 ? '−' : '')).$number(abs($value));
    $css = fn (float $value): string => number_format($value, 2, '.', '');
    $changeOf = \App\Services\IpsPbjTrend::change(...);

    $total = $comparison['change'];
    $amounts = array_column($drivers['elements'], 'amount');
    $low = min(0, ...$amounts);
    $high = max(0, ...$amounts);
    $range = max($high - $low, .1);
    $zero = -$low / $range * 100;

    $top = $drivers['elements'][0];
    $topExplainsTotal = $drivers['is_contribution'] && $total['delta'] * $top['amount'] > 0;
@endphp
<section class="report-panel ips-drivers" aria-labelledby="ips-drivers-title">
    <div class="ips-drivers-head">
        <div>
            <span class="panel-overline">PENYEBAB PERUBAHAN</span>
            <h2 id="ips-drivers-title">
                IPS {{ ['up' => 'naik '.$number($total['delta']).' poin', 'down' => 'turun '.$number(abs($total['delta'])).' poin', 'flat' => 'tidak berubah'][$total['direction']] }} dari {{ $comparison['label'] }}
            </h2>
            <p>
                @if($topExplainsTotal)
                    Penyumbang terbesar: <strong>{{ $top['label'] }}</strong> · {{ $top['party'] }}, {{ $signed($top['amount']) }} poin.
                @endif
                Klik unsur untuk melihat butir pertanyaannya.
            </p>
        </div>
        <span class="detail-count">{{ number_format($responses, 0, ',', '.') }} vs {{ number_format($comparison['responses'], 0, ',', '.') }} responden</span>
    </div>

    @unless($drivers['is_contribution'])
        <p class="ips-comparison-warning ips-drivers-note">Pihak atau unsur yang dihitung berbeda antara kedua periode, sehingga sumbangan ke IPS tidak dapat dihitung. Batang menampilkan perubahan nilai unsur yang ada pada kedua periode.</p>
    @endunless

    <div class="ips-driver-legend" aria-hidden="true">
        <span>Unsur</span>
        <span>{{ $drivers['is_contribution'] ? 'Sumbangan ke IPS (poin)' : 'Perubahan nilai unsur (poin)' }}</span>
    </div>

    @foreach($drivers['elements'] as $element)
        @php
            $direction = $changeOf($element['amount'], 0.0)['direction'];
            $width = abs($element['amount']) / $range * 100;
        @endphp
        <details class="ips-driver is-{{ $direction }}" wire:key="ips-driver-{{ $element['key'] }}" wire:ignore.self @if($loop->first) open @endif>
            <summary>
                <span class="ips-driver-name">
                    <strong>{{ $element['label'] }}</strong>
                    <small>{{ $element['party'] }} · nilai {{ $number($element['baseline']) }} → {{ $number($element['current']) }}</small>
                </span>
                <span class="ips-driver-track" aria-hidden="true">
                    <i class="ips-driver-zero" style="left: {{ $css($zero) }}%"></i>
                    <i class="ips-driver-bar" style="left: {{ $css($element['amount'] < 0 ? $zero - $width : $zero) }}%; width: {{ $css($width) }}%"></i>
                </span>
                @include('filament.pages.partials.ips-pbj-delta', ['change' => $changeOf($element['amount'], 0.0), 'unit' => null])
                <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 ips-driver-chevron" />
            </summary>
            <div class="ips-driver-items">
                @if($element['items'] !== [])
                    <table>
                        <caption class="sr-only">Perubahan nilai butir pada unsur {{ $element['label'] }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">Butir pertanyaan</th>
                                <th scope="col" class="num">{{ $comparison['label'] }}</th>
                                <th scope="col" class="num">{{ $periodLabel }}</th>
                                <th scope="col" class="num">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($element['items'] as $item)
                                <tr>
                                    <td>{{ $item['label'] }}<small class="ips-driver-item-values" aria-hidden="true">{{ $number($item['baseline']) }} → {{ $number($item['current']) }}</small></td>
                                    <td class="num">{{ $number($item['baseline']) }}</td>
                                    <td class="num">{{ $number($item['current']) }}</td>
                                    <td class="num">@include('filament.pages.partials.ips-pbj-delta', ['change' => $item['change'], 'unit' => null])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                @if($element['unmatched_items'] > 0)
                    <p class="ips-comparison-warning">{{ $element['unmatched_items'] }} butir hanya memiliki data pada salah satu periode, sehingga tidak dapat dibandingkan.</p>
                @endif
            </div>
        </details>
    @endforeach

    @if($drivers['is_contribution'])
        <p class="ips-drivers-foot">Sumbangan = perubahan nilai unsur dibagi jumlah unsur pada pihaknya dan jumlah pihak yang dihitung. Jumlah seluruh sumbangan sama dengan perubahan IPS (selisih kecil karena pembulatan).</p>
    @endif
</section>
