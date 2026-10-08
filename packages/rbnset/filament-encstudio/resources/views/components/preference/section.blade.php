@props(['title', 'description' => null])
<section {{ $attributes->class(['enc-preference-section']) }}>
    <div class="enc-preference-heading"><div class="min-w-0"><h3>{{ $title }}</h3>@if($description)<p>{{ $description }}</p>@endif</div>{{ $heading ?? '' }}</div>
    {{ $slot }}
</section>
