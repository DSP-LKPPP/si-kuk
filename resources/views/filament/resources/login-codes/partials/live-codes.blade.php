@php
    use App\Enums\Security\LoginCodeStatus;
    use App\Services\LoginCodeService;

    $codes = $getLivewire()->getRecentCodes();
    $totalSeconds = LoginCodeService::VALID_MINUTES * 60;
@endphp

<div>
@if ($codes->isNotEmpty())
    <section class="kuk-codes" aria-label="Kode terbaru">
        @foreach ($codes as $loginCode)
            @php
                $status = $loginCode->status();
                $isActive = $status === LoginCodeStatus::Active;
                $plainCode = $isActive ? resolve(LoginCodeService::class)->visibleCode($loginCode, auth()->user()) : null;
                $seconds = $loginCode->secondsLeft();
                $attemptsLeft = LoginCodeService::MAX_ATTEMPTS - $loginCode->failed_attempts;
            @endphp
            <article class="kuk-code" data-status="{{ $status->value }}" wire:key="live-code-{{ $loginCode->getKey() }}-{{ $status->value }}">
                <header class="kuk-code-head">
                    <div class="kuk-code-who">
                        <strong>{{ $loginCode->user->name ?? 'Pendaftar baru' }}</strong>
                        <span>{{ $loginCode->email }}</span>
                    </div>

                    @if ($isActive)
                        <x-login-code.countdown class="kuk-code-ring" :seconds="$seconds" :total="$totalSeconds" refresh-when-done aria-label="Sisa waktu kode">
                            <svg viewBox="0 0 44 44" aria-hidden="true"><circle cx="22" cy="22" r="19"/><circle cx="22" cy="22" r="19" pathLength="1"/></svg>
                            <b x-text="label">{{ intdiv($seconds, 60) }}:{{ str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) }}</b>
                        </x-login-code.countdown>
                    @else
                        <x-filament::badge :color="$status->getColor()">{{ $status->getLabel() }}</x-filament::badge>
                    @endif
                </header>

                @if ($plainCode !== null)
                    <x-login-code.copy :code="$plainCode" class="kuk-code-value">
                        <span class="kuk-code-digits" aria-label="Kode {{ implode(' ', str_split($plainCode)) }}">
                            @foreach (str_split($plainCode) as $digit)<span aria-hidden="true">{{ $digit }}</span>@endforeach
                        </span>
                    </x-login-code.copy>
                @elseif ($isActive)
                    <p class="kuk-code-note">Kode untuk akun ini hanya terlihat oleh super admin dan pembuatnya.</p>
                @else
                    <p class="kuk-code-note">
                        {{ match ($status) {
                            LoginCodeStatus::Used => 'Kode diterima pukul '.$loginCode->used_at->format('H:i').'.',
                            LoginCodeStatus::Locked => 'Hubungi orangnya dulu sebelum membuat kode baru.',
                            default => 'Waktunya habis sebelum kode dipakai.',
                        } }}
                    </p>
                @endif

                <footer class="kuk-code-foot">
                    <div class="kuk-code-tries">
                        @for ($attempt = 1; $attempt <= LoginCodeService::MAX_ATTEMPTS; $attempt++)
                            <i @class(['is-failed' => $attempt <= $loginCode->failed_attempts]) aria-hidden="true"></i>
                        @endfor
                        <span>{{ $isActive ? "Sisa {$attemptsLeft} percobaan" : "{$loginCode->failed_attempts} kali salah" }}</span>
                    </div>
                    @if ($loginCode->canBeReissued())
                        <x-filament::button size="sm" color="gray" icon="heroicon-o-key" wire:click="mountAction('reissue_login_code', {}, { table: true, recordKey: '{{ $loginCode->getKey() }}' })">Buat kode baru</x-filament::button>
                    @endif
                </footer>
            </article>
        @endforeach
    </section>
@endif
</div>
