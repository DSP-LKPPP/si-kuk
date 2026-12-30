@props(['name', 'label', 'value'])

{{-- Nilai yang dikirim peramban diabaikan server; lihat RespondentIdentity. --}}
<div {{ $attributes->class('field') }}>
    <label class="field-label" for="{{ $name }}">
        <span>{{ $label }}</span>
        <span class="lock-tag">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Terkunci
        </span>
    </label>
    <input class="input locked" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" readonly tabindex="-1">
</div>
