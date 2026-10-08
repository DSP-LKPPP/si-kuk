@props([
    'icon',
    'label',
    'variant' => 'ghost',
    'size' => 'md',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'enc-icon-btn-primary',
        'danger' => 'enc-icon-btn-danger',
        'outline' => 'enc-icon-btn-outline',
        default => 'enc-icon-btn-ghost',
    };

    $sizeClasses = match ($size) {
        'sm' => 'enc-icon-btn-sm',
        'lg' => 'enc-icon-btn-lg',
        default => 'enc-icon-btn-md',
    };
@endphp

<button
    type="button"
    {{ $attributes->class(['enc-icon-btn', $variantClasses, $sizeClasses]) }}
    aria-label="{{ $label }}"
    title="{{ $label }}"
>
    <x-filament::icon :icon="$icon" class="enc-icon-btn-icon" aria-hidden="true" />
</button>
