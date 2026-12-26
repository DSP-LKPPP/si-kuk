@props(['eyebrow', 'title', 'accent' => null, 'lead' => null, 'metrics' => []])

{{--
    Pembuka tiap halaman portal, sebahasa dengan judul section landing page: kicker, judul dua warna,
    dan garis bawah tangan. $metrics berisi daftar ['value' => int|string, 'label' => string].
--}}
<header {{ $attributes->class('portal-hero') }}>
    <div class="portal-hero-copy">
        <span class="landing-eyebrow">{{ $eyebrow }}</span>
        <h1><span class="portal-hero-line">{{ $title }}</span> @if($accent)<em class="portal-hero-line">{{ $accent }}<svg viewBox="0 0 120 14" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M3 9c20-5 48-7 70-5s32 3 44 1"/></svg></em>@endif</h1>
        @if($lead)<p>{{ $lead }}</p>@endif
    </div>
    @if($metrics)
        <dl class="portal-metrics">
            @foreach($metrics as $metric)
                <div style="--i:{{ $loop->index }}"><dt>{{ $metric['label'] }}</dt><dd @if(is_int($metric['value'])) data-count="{{ $metric['value'] }}" @endif>{{ $metric['value'] }}</dd></div>
            @endforeach
        </dl>
    @endif
    {{ $slot }}
</header>
