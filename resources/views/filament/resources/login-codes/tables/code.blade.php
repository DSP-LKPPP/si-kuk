@php
    $loginCode = $getRecord();
    $plainCode = resolve(\App\Services\LoginCodeService::class)->visibleCode($loginCode, auth()->user());
    $isActive = $loginCode->status() === \App\Enums\Security\LoginCodeStatus::Active;
@endphp

<div class="kuk-code-cell" wire:key="code-{{ $loginCode->getKey() }}-{{ $loginCode->status()->value }}">
    @if ($plainCode !== null && $isActive)
        <x-login-code.copy :code="$plainCode" class="kuk-code-inline"><b>{{ $plainCode }}</b></x-login-code.copy>
    @elseif ($plainCode !== null)
        <s class="kuk-code-ended" title="Sudah tidak berlaku">{{ $plainCode }}</s>
    @else
        <span class="kuk-code-ended">{{ $loginCode->code_encrypted === null ? '—' : '••••••' }}</span>
    @endif
</div>
