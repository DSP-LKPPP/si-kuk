{{-- Keterangan pembanding nilai IPS. Membutuhkan $comparison dari IpsPbjTrend dan $responses (jumlah responden nilai saat ini). --}}
<p class="ips-comparison-note">
    @if($comparison['change'] === null)
        Belum ada data {{ $comparison['label'] }} untuk dibandingkan.
    @else
        dari <strong>{{ number_format($comparison['value'], 1, ',', '.') }}</strong> pada {{ $comparison['label'] }}
        · {{ number_format($responses, 0, ',', '.') }} vs {{ number_format($comparison['responses'], 0, ',', '.') }} responden
        @if($comparison['scope_changed'])
            <span class="ips-comparison-warning">Pihak yang dihitung berbeda dari pembanding, sehingga perubahan nilai perlu dibaca hati-hati.</span>
        @endif
    @endif
</p>
