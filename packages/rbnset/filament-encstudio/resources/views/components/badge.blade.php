@props([
    'tone' => 'neutral',
])

@php
    $toneClass = match ($tone) {
        'primary' => 'enc-badge-primary',
        'success' => 'enc-badge-success',
        'warning' => 'enc-badge-warning',
        'danger' => 'enc-badge-danger',
        'info' => 'enc-badge-info',
        default => 'enc-badge-neutral',
    };
@endphp

<span {{ $attributes->class(['enc-badge', $toneClass]) }}>
    {{ $slot }}
</span>
