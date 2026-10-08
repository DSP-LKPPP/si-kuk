@props([
    'variant' => 'panel',
    'padding' => 'md',
])

@php
    $variantClass = match ($variant) {
        'elevated' => 'enc-surface-elevated',
        'subtle' => 'enc-surface-subtle',
        'glass' => 'enc-surface-glass',
        default => 'enc-surface-panel',
    };

    $paddingClass = match ($padding) {
        'none' => 'enc-p-none',
        'sm' => 'enc-p-sm',
        'lg' => 'enc-p-lg',
        default => 'enc-p-md',
    };
@endphp

<section {{ $attributes->class(['enc-surface', $variantClass, $paddingClass]) }}>
    {{ $slot }}
</section>
