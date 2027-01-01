@if ($impact !== null)
    <div class="kuk-impact" data-tone="{{ $impact['tone'] }}" role="status">
        <div>
            <b>{{ $impact['title'] }}</b>
            @if ($impact['links'] !== [])
                <p>
                    @foreach ($impact['links'] as $link)
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['label'] }}</a>{{ $loop->last ? '' : ',' }}
                    @endforeach
                </p>
            @endif
            <p>{{ $impact['text'] }}</p>
        </div>
    </div>
@endif
