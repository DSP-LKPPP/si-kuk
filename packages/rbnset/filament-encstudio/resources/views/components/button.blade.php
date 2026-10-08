@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconPosition' => 'start',
    'loading' => false,
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'enc-btn-secondary',
        'ghost' => 'enc-btn-ghost',
        'danger' => 'enc-btn-danger',
        'success' => 'enc-btn-success',
        'outline' => 'enc-btn-outline',
        default => 'enc-btn-primary',
    };

    $sizeClasses = match ($size) {
        'sm' => 'enc-btn-sm',
        'lg' => 'enc-btn-lg',
        default => 'enc-btn-md',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class(['enc-btn', $variantClasses, $sizeClasses, 'is-loading' => $loading]) }}
    @disabled($loading)
    @if($loading) aria-busy="true" @endif
>
    @if($loading)
        <x-filament::icon icon="heroicon-m-arrow-path" class="enc-btn-icon enc-spin" aria-hidden="true" />
    @elseif($icon && $iconPosition === 'start')
        <x-filament::icon :icon="$icon" class="enc-btn-icon" aria-hidden="true" />
    @endif

    <span>{{ $slot }}</span>

    @if($icon && $iconPosition === 'end' && ! $loading)
        <x-filament::icon :icon="$icon" class="enc-btn-icon" aria-hidden="true" />
    @endif
</button>
