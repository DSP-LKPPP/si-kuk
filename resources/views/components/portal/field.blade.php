@props(['name', 'label', 'bag', 'value' => null, 'type' => 'text', 'hint' => null, 'optional' => false])

{{-- Isian formulir portal. Password tidak pernah diisi ulang; tombol lihat password dijalankan portal-profile.js. --}}
@php
    $id = "{$bag}-{$name}";
    $message = $errors->getBag($bag)->first($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '').($message ? "{$id}-error" : ''));
@endphp

<div class="portal-field">
    <label for="{{ $id }}">{{ $label }} @if($optional)<small>(opsional)</small>@endif</label>
    <div class="portal-field-control">
        <input {{ $attributes->class('support-input') }} id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($message) aria-invalid="true" @endif>
        @if($type === 'password')<button type="button" data-password-toggle aria-controls="{{ $id }}" aria-pressed="false" hidden>Lihat</button>@endif
    </div>
    {{ $slot }}
    @if($hint)<p class="portal-field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if($message)<p class="support-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>@endif
</div>
