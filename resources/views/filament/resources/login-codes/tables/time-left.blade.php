@php
    $loginCode = $getRecord();
    $isActive = $loginCode->status() === \App\Enums\Security\LoginCodeStatus::Active;
    $seconds = $loginCode->secondsLeft();
@endphp

<div class="kuk-code-cell" wire:key="time-left-{{ $loginCode->getKey() }}-{{ $isActive ? 'active' : 'ended' }}">
    @if ($isActive)
        <x-login-code.countdown class="kuk-code-bar" :seconds="$seconds" :total="\App\Services\LoginCodeService::VALID_MINUTES * 60" aria-label="Sisa waktu kode">
            <b x-text="label">{{ intdiv($seconds, 60) }}:{{ str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) }}</b>
            <i aria-hidden="true"></i>
        </x-login-code.countdown>
    @else
        <span class="kuk-code-ended">—</span>
    @endif
</div>
