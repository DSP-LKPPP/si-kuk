<x-filament-panels::page>
    @unless ($isConfigured)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
            <x-slot name="heading">Konfigurasi belum lengkap</x-slot>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Isi METABASE_URL, METABASE_API_KEY, dan METABASE_SUPERVISOR_CARD_ID di file .env, lalu muat ulang halaman ini.
            </p>
        </x-filament::section>
    @endunless

    <x-filament::section>
        <x-slot name="heading">Hasil data</x-slot>

        @if ($displayedSupervisor === null)
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada data. Klik tombol Get 1 Data.</p>
        @else
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ($fields as $column => $label)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="text-sm font-medium text-gray-950 dark:text-white">
                            {{ array_key_exists($column, $displayedSupervisor) ? (filled($displayedSupervisor[$column]) ? $displayedSupervisor[$column] : '—') : 'Kolom tidak dikirim' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Log request</x-slot>
        <x-slot name="description">10 request terakhir ke Metabase. Isi data dan API key tidak dicatat.</x-slot>

        <div class="space-y-4">
            @forelse ($logs as $log)
                <div class="flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <x-filament::badge :color="$log->outcome === 'success' ? 'success' : 'danger'">
                        {{ $log->outcome === 'success' ? 'Berhasil' : 'Gagal' }}
                    </x-filament::badge>
                    <span>{{ $log->requested_at->format('d M Y, H:i:s') }}</span>
                    <span class="font-medium text-gray-950 dark:text-white">{{ $log->http_method }} {{ $log->endpoint }}</span>
                    <span>HTTP {{ $log->status_code ?? '—' }}</span>
                    <span>{{ number_format($log->duration_ms) }} ms</span>
                    @if ($log->error_type)
                        <span>{{ $log->error_type }}</span>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada request.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
