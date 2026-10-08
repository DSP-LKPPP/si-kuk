@props([
    'label' => null,
    'collapsed' => false,
])

<div {{ $attributes->class(['enc-nav-section', 'is-collapsed' => $collapsed]) }}>
    @if ($label && ! $collapsed)
        <div class="enc-nav-section-label">{{ $label }}</div>
    @endif
    {{ $slot }}
</div>
