@props([
    'id',
    'name',
    'label',
    'placeholder' => '',
    'autocomplete' => 'current-password',
    'hint' => null,
    'strength' => false,
    'confirms' => null,
])

@php
    $describedBy = collect([
        $hint ? "{$id}-hint" : null,
        "{$id}-caps",
        $errors->has($name) ? "{$id}-error" : null,
    ])->filter()->implode(' ');
@endphp

<div class="field" data-password-field>
    <label class="field-label" for="{{ $id }}">{{ $label }}</label>
    <div class="input-wrap has-toggle">
        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10.5" width="16" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
        <input
            class="field-input"
            id="{{ $id }}"
            type="password"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            autocomplete="{{ $autocomplete }}"
            aria-describedby="{{ $describedBy }}"
            @if($errors->has($name)) aria-invalid="true" @endif
            @if($strength) data-password-strength @endif
            @if($confirms) data-password-confirms="{{ $confirms }}" @endif
            required
        >
        <button type="button" class="password-toggle" data-password-toggle aria-controls="{{ $id }}" aria-pressed="false" aria-label="Tampilkan password" title="Tampilkan password">
            <svg class="eye-open" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-closed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.6A10 10 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.6 6.7C3.9 8.5 2.5 12 2.5 12s3.5 6.5 9.5 6.5a9.7 9.7 0 0 0 4.9-1.3"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/></svg>
        </button>
    </div>

    @if($strength)
        <div class="password-meter" data-password-meter data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    @endif

    @if($hint)
        <p class="field-hint" id="{{ $id }}-hint" @if($strength || $confirms) data-password-hint aria-live="polite" @endif>{{ $hint }}</p>
    @endif

    <p class="field-caps" id="{{ $id }}-caps" data-caps-warning hidden>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 4 8 8h-4.5v4h-7v-4H4l8-8Z"/><path d="M8.5 20h7"/></svg>
        Caps Lock sedang aktif
    </p>

    @error($name)
        <p class="field-error" id="{{ $id }}-error">{{ $message }}</p>
    @enderror
</div>
