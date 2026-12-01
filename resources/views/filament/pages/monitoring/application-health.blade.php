<x-filament-panels::page>
    @php
        $databaseIsHealthy = $snapshot['database']['status'] === 'healthy';
    @endphp

    <div wire:poll.30s class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Aplikasi</p>
                <p class="mt-3 flex items-center gap-2 text-xl font-semibold text-gray-950 dark:text-white">
                    <span class="h-2.5 w-2.5 rounded-full bg-success-500"></span>
                    Aktif
                </p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Environment: {{ $snapshot['environment'] }}</p>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Koneksi database</p>
                <p @class([
                    'mt-3 flex items-center gap-2 text-xl font-semibold',
                    'text-success-700 dark:text-success-400' => $databaseIsHealthy,
                    'text-danger-700 dark:text-danger-400' => ! $databaseIsHealthy,
                ])>
                    <span @class([
                        'h-2.5 w-2.5 rounded-full',
                        'bg-success-500' => $databaseIsHealthy,
                        'bg-danger-500' => ! $databaseIsHealthy,
                    ])></span>
                    {{ $databaseIsHealthy ? 'Terhubung' : 'Tidak tersedia' }}
                </p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    SELECT 1 · {{ number_format($snapshot['database']['duration_ms']) }} ms
                </p>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Runtime aplikasi</p>
                <p class="mt-3 text-xl font-semibold text-gray-950 dark:text-white">PHP {{ $snapshot['php_version'] }}</p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Laravel {{ $snapshot['laravel_version'] }}</p>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Memori PHP request</p>
                <p class="mt-3 text-xl font-semibold text-gray-950 dark:text-white">
                    {{ number_format($snapshot['memory_used_mb'], 1) }} MB
                </p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Puncak request ini: {{ number_format($snapshot['memory_peak_mb'], 1) }} MB
                </p>
            </section>
        </div>

        <section class="rounded-xl border border-primary-200 bg-primary-50 p-5 dark:border-primary-400/20 dark:bg-primary-400/5">
            <h2 class="text-sm font-semibold text-primary-950 dark:text-primary-100">Batas pemantauan</h2>
            <p class="mt-2 text-sm leading-6 text-primary-900 dark:text-primary-200">
                Memori yang ditampilkan adalah penggunaan PHP untuk request monitoring ini, bukan total RAM server.
                Metrik CPU, disk host, layanan sistem, dan penggunaan cloud belum tersedia karena memerlukan agent
                atau API provider yang sesuai dengan platform deployment.
            </p>
            <p class="mt-3 text-xs text-primary-800 dark:text-primary-300">
                Pemeriksaan terakhir: {{ $snapshot['checked_at'] }}
                · Halaman diperbarui otomatis setiap 30 detik selama tetap terbuka.
            </p>
        </section>
    </div>
</x-filament-panels::page>
