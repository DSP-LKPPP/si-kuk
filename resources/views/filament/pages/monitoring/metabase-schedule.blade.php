<x-filament-panels::page>
    @unless ($isConfigured)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
            <x-slot name="heading">Konfigurasi belum lengkap</x-slot>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Isi METABASE_SCHEDULE_CARD_ID dan METABASE_SCHEDULE_PARTICIPANTS_CARD_ID di file .env dengan nomor question di Metabase, lalu muat ulang halaman ini.
            </p>
        </x-filament::section>
    @endunless

    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <form wire:submit="fetchSchedules" class="flex flex-col gap-4 lg:flex-row lg:items-end">
            <div class="flex-1">{{ $this->rangeForm }}</div>

            <x-filament::button type="submit" icon="heroicon-m-arrow-down-tray" size="lg" :disabled="! $isConfigured" wire:target="fetchSchedules, fetchPreset">
                Tarik Jadwal
            </x-filament::button>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <span class="text-sm text-gray-500 dark:text-gray-400">Langsung tarik:</span>
            @foreach (['this_week' => 'Minggu ini', 'last_month' => 'Bulan lalu', 'this_month' => 'Bulan ini', 'next_month' => 'Bulan depan'] as $preset => $label)
                <x-filament::button color="gray" size="xs" wire:click="fetchPreset('{{ $preset }}')" :disabled="! $isConfigured">{{ $label }}</x-filament::button>
            @endforeach
        </div>
    </section>

    @if ($isSchemeMissing)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
            <x-slot name="heading">Jadwal belum bisa disimpan: skema ujian belum dikirim</x-slot>
            <x-slot name="description">Question jadwal di Metabase perlu mengirim kolom kode_skema, supaya aplikasi tahu jadwal ini Level 1, PPK Tipe C, atau skema lain. Tambahkan kolom itu, simpan question, lalu tarik ulang.</x-slot>
        </x-filament::section>
    @endif

    @if ($isOrganizerMissing)
        <x-filament::section icon="heroicon-o-information-circle" icon-color="info">
            <x-slot name="heading">Akun penyelenggara belum dikirim</x-slot>
            <x-slot name="description">Jadwal tetap bisa disimpan, tetapi akun penyelenggaranya belum dibuat. Tambahkan kolom id_akun_penyelenggara, nama_akun_penyelenggara, dan email_akun_penyelenggara di question jadwal, lalu tarik ulang.</x-slot>
        </x-filament::section>
    @endif

    @if ($isProctorMissing)
        <x-filament::section icon="heroicon-o-information-circle" icon-color="info">
            <x-slot name="heading">Penugasan pengawas belum dikirim</x-slot>
            <x-slot name="description">Jadwal tetap bisa disimpan, tetapi pengawasnya hanya diambil dari BAP. Tambahkan kolom pengawas_penugasan di question jadwal, lalu tarik ulang.</x-slot>
        </x-filament::section>
    @endif

    @if ($isReportMissing)
        <x-filament::section icon="heroicon-o-information-circle" icon-color="info">
            <x-slot name="heading">Isi BAP belum lengkap</x-slot>
            <x-slot name="description">Dari BAP baru terkirim jumlah hadir dan nama pengawas. Tambahkan kolom yang berawalan bap_ di question jadwal supaya jumlah lulus, nilai, dan keterangannya ikut tersimpan.</x-slot>
        </x-filament::section>
    @endif

    @if ($isConfigured && $isProctorDirectoryMissing)
        <x-filament::section icon="heroicon-o-information-circle" icon-color="info">
            <x-slot name="heading">Daftar akun pengawas belum dihubungkan</x-slot>
            <x-slot name="description">Nama pengawas di BAP belum bisa dicocokkan otomatis ke akun PPSDM. Isi METABASE_PROCTORS_CARD_ID di file .env dengan nomor question daftar pengawas.</x-slot>
        </x-filament::section>
    @endif

    {{-- Setiap jadwal disimpan dalam request terpisah supaya kemajuannya terlihat dan server tidak terbebani. --}}
    <div
        x-data="{
            isRunning: false,
            done: 0,
            total: 0,
            failed: 0,
            get percent() { return this.total ? Math.round((this.done / this.total) * 100) : 0 },
            async run(total) {
                if (this.isRunning) return
                Object.assign(this, { isRunning: true, done: 0, total, failed: 0 })
                try {
                    let result
                    do {
                        result = await $wire.saveNext()
                        if (! result) break
                        this.done = result.done
                        this.failed = result.failed
                    } while (! result.finished)
                } finally {
                    this.isRunning = false
                }
            },
        }"
        x-on:metabase-saving-started.window="run($event.detail.total)"
        x-on:beforeunload.window="if (isRunning) $event.preventDefault()"
        x-show="isRunning"
        x-cloak
        class="sticky top-20 z-20 rounded-xl bg-white p-5 shadow-lg ring-1 ring-primary-600/20 dark:bg-gray-900 dark:ring-primary-400/30"
        role="status"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-gray-950 dark:text-white">
                    Menyimpan jadwal <span class="tabular-nums" x-text="done"></span> dari <span class="tabular-nums" x-text="total"></span>
                </p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Biarkan halaman ini terbuka.
                    <span x-show="failed > 0" class="text-danger-600 dark:text-danger-400"><span x-text="failed"></span> gagal.</span>
                </p>
            </div>
            <x-filament::button color="gray" size="sm" wire:click="stopSaving">Hentikan</x-filament::button>
        </div>
        <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="progressbar" aria-label="Kemajuan penyimpanan" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="percent">
            <div class="h-full rounded-full bg-primary-600 transition-all duration-300 dark:bg-primary-500" x-bind:style="`width: ${percent}%`"></div>
        </div>
    </div>

    @if ($schedules === null)
        <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Belum ada jadwal yang ditarik</h2>
            <ol class="mt-5 grid gap-6 md:grid-cols-3">
                @foreach ([['Tarik', 'Pilih rentang tanggal, paling lama 31 hari. Belum ada data yang disimpan.'], ['Periksa', 'Lihat peserta dan jadwal yang datanya belum lengkap.'], ['Simpan', 'Jadwal dan pesertanya masuk ke Data Pelaksana Ujian.']] as $index => [$step, $description])
                    <li class="flex gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700 dark:bg-primary-400/10 dark:text-primary-400">{{ $index + 1 }}</span>
                        <div>
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $step }}</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @else
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @foreach ($cards as $card)
                <button
                    type="button"
                    wire:click="filterByState('{{ $card['state'] }}')"
                    aria-pressed="{{ $stateFilter === $card['state'] ? 'true' : 'false' }}"
                    @class([
                        'rounded-xl bg-white p-4 text-start shadow-sm transition hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-gray-900 dark:hover:bg-white/5',
                        'ring-2 ring-primary-600 dark:ring-primary-500' => $stateFilter === $card['state'],
                        'ring-1 ring-gray-950/5 dark:ring-white/10' => $stateFilter !== $card['state'],
                    ])
                >
                    <span class="flex items-center gap-2 text-sm font-medium text-gray-500 dark:text-gray-400">
                        <span class="size-2 shrink-0 rounded-full {{ $card['dot'] }}" aria-hidden="true"></span>
                        {{ $card['label'] }}
                    </span>
                    <span class="mt-2 block text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($card['count'], 0, ',', '.') }}</span>
                    <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">{{ $card['hint'] }}</span>
                </button>
            @endforeach
        </div>

        @if ($cards[1]['count'] > 0 || $updatableCount > 0)
            <div class="flex flex-wrap justify-end gap-3">
                @if ($updatableCount > 0)
                    @unless ($isProctorMissing)
                        {{ $this->syncProctorsAction }}
                    @endunless
                    {{ $this->updateAllStoredAction }}
                @endif
                @if ($cards[1]['count'] > 0)
                    {{ $this->saveAllReadyAction }}
                @endif
            </div>
        @endif

        {{ $this->table }}
    @endif
</x-filament-panels::page>
