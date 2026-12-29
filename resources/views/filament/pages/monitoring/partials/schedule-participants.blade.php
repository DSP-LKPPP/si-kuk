@php
    $participantCount = count($participants);
@endphp

<div x-data="{ search: '' }" class="space-y-4">
    <div @class([
        'rounded-lg px-4 py-3 text-sm',
        'bg-success-50 text-success-700 dark:bg-success-400/10 dark:text-success-400' => $participantCount === $registeredCount,
        'bg-warning-50 text-warning-700 dark:bg-warning-400/10 dark:text-warning-400' => $participantCount !== $registeredCount,
    ])>
        @if ($participantCount === $registeredCount)
            {{ $participantCount }} peserta, sesuai jumlah terdaftar
        @else
            {{ $participantCount }} peserta, tetapi yang terdaftar {{ $registeredCount }}
        @endif
    </div>

    @if ($participantCount > 0)
        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
            <x-filament::input type="search" x-model="search" placeholder="Cari nama, email, atau instansi" aria-label="Cari peserta" />
        </x-filament::input.wrapper>
    @endif

    <ul class="divide-y divide-gray-100 dark:divide-white/10">
        @forelse ($participants as $participant)
            @php
                $name = (string) ($participant['nama'] ?? '—');
                $searchText = \Illuminate\Support\Str::lower(implode(' ', [$name, $participant['email'] ?? '', $participant['instansi'] ?? '']));
            @endphp
            <li
                class="flex items-start gap-3 py-3"
                data-search="{{ $searchText }}"
                x-show="$el.dataset.search.includes(search.trim().toLowerCase())"
            >
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700 dark:bg-primary-400/10 dark:text-primary-400" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                <div class="min-w-0 text-sm">
                    <p class="font-medium text-gray-950 dark:text-white">{{ $name }}</p>
                    <p class="break-words text-gray-500 dark:text-gray-400">{{ collect([$participant['email'] ?? null, $participant['instansi'] ?? null])->filter()->implode(' · ') }}</p>
                    @if (filled($participant['nip'] ?? null) || filled($participant['nik'] ?? null))
                        <p class="tabular-nums text-gray-500 dark:text-gray-400">{{ filled($participant['nip'] ?? null) ? 'NIP '.$participant['nip'] : 'NIK '.$participant['nik'] }}</p>
                    @endif
                </div>
            </li>
        @empty
            <li class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Tidak ada peserta di jadwal ini.</li>
        @endforelse
    </ul>
</div>
