@props(['width' => '100%', 'height' => '1rem', 'radius' => 'md'])

@php
    $radiusClass = match ($radius) {
        'sm' => 'enc-radius-sm',
        'lg' => 'enc-radius-lg',
        'pill' => 'enc-radius-pill',
        default => 'enc-radius-md',
    };
@endphp

<div
    {{ $attributes->class(['enc-skeleton', $radiusClass]) }}
    style="width: {{ $width }}; height: {{ $height }};"
    aria-hidden="true"
></div>
