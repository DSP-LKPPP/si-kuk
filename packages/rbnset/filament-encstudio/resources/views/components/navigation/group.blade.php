@props([
    'label' => null,
    'collapsed' => false,
    'collapsible' => false,
    'open' => true,
])

<section {{ $attributes->class(['enc-nav-group', 'is-collapsed' => $collapsed]) }}>
    @if (! $collapsed && $label)
        <div class="enc-nav-group-heading">
            <span>{{ $label }}</span>
            @if ($collapsible)
                <button type="button" class="enc-nav-group-toggle" x-data x-on:click="open = ! open" :aria-expanded="open.toString()" aria-label="{{ __('Toggle :label', ['label' => $label]) }}">
                    <x-filament::icon icon="heroicon-m-chevron-down" x-bind:class="{ 'is-rotated': ! open }" />
                </button>
            @endif
        </div>
    @endif

    <div class="enc-nav-group-items" @if($collapsible) x-data="{ open: @js($open) }" x-show="open" x-collapse.opacity @endif>
        {{ $slot }}
    </div>
</section>
