@props(['icon', 'title'])

<div {{ $attributes->class('portal-empty') }}>
    <span class="portal-empty-art" aria-hidden="true"><i></i><i></i><x-portal.icon :name="$icon" size="26" /></span>
    <h2>{{ $title }}</h2>
    {{ $slot }}
</div>
