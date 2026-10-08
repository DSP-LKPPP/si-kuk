@props([
    'icon' => null,
    'label',
    'href' => null,
    'variant' => 'ghost',
])

@php
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->class(['enc-topbar-action', "is-{$variant}"]) }}
    aria-label="{{ $label }}"
    title="{{ $label }}"
>
    @if($icon)
        <x-filament::icon :icon="$icon" class="enc-topbar-action-icon" aria-hidden="true" />
    @endif
    @if($slot->isNotEmpty())
        <span class="enc-topbar-action-label">{{ $slot }}</span>
    @endif
</{{ $tag }}>
