@props([
    'icon' => 'heroicon-o-inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->class(['enc-empty-state']) }}>
    <div class="enc-empty-state-icon" aria-hidden="true">
        <x-filament::icon :icon="$icon" />
    </div>
    <h3 class="enc-empty-state-title">{{ $title }}</h3>
    @if($description)
        <p class="enc-empty-state-description">{{ $description }}</p>
    @endif
    @if(trim((string) $slot) !== '')
        <div class="enc-empty-state-action">{{ $slot }}</div>
    @endif
</div>
