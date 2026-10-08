@props(['key' => null])

<kbd {{ $attributes->class(['enc-shortcut']) }}>
    {{ $key ?? $slot }}
</kbd>
