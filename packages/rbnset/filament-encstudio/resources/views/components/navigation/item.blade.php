@props([
    'href' => '#',
    'icon' => null,
    'label' => null,
    'active' => false,
    'badge' => null,
    'badgeTone' => 'neutral',
    'collapsed' => false,
])

<a
    href="{{ $href }}"
    @class([
        'enc-nav-item',
        'is-active' => $active,
        'is-collapsed' => $collapsed,
    ])
    {{ $attributes->except('href') }}
>
    @if ($icon)
        <span class="enc-nav-item-icon" aria-hidden="true">
            <x-filament::icon :icon="$icon" />
        </span>
    @endif

    @if (! $collapsed)
        <span class="enc-nav-item-label">{{ $label ?? $slot }}</span>

        @if ($badge !== null)
            <x-enc::badge :tone="$badgeTone" class="enc-nav-item-badge">{{ $badge }}</x-enc::badge>
        @endif
    @endif
</a>
