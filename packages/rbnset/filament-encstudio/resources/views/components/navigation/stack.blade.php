@props([
    'gap' => 'sm',
])

<nav {{ $attributes->class(['enc-nav-stack', "is-gap-{$gap}"]) }} aria-label="{{ $attributes->get('aria-label', __('Navigation')) }}">
    {{ $slot }}
</nav>
