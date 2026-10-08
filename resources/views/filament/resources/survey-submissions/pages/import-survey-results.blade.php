<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        @if($importBatchId)
            <div wire:poll.2s="refreshImportProgress">
                <x-filament::section heading="Proses import" description="File sedang diproses di background, jadi halaman tidak akan terkena batas waktu 30 detik PHP.">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-950 dark:text-white">{{ ucfirst(str_replace('_', ' ', $importProgress['status'] ?? 'queued')) }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ number_format((int)($importProgress['processed'] ?? 0), 0, ',', '.') }} dari {{ number_format((int)($importProgress['total'] ?? 0), 0, ',', '.') }} baris</div>
                            </div>
                            <div class="text-lg font-semibold">{{ (int)($importProgress['percent'] ?? 0) }}%</div>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div class="h-full rounded-full transition-all duration-500" style="width: {{ (int)($importProgress['percent'] ?? 0) }}%"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-3 text-sm">
                            <div class="rounded-lg border p-3"><div class="text-gray-500">Berhasil</div><div class="mt-1 text-lg font-semibold">{{ number_format((int)($importProgress['success'] ?? 0), 0, ',', '.') }}</div></div>
                            <div class="rounded-lg border p-3"><div class="text-gray-500">Gagal</div><div class="mt-1 text-lg font-semibold">{{ number_format((int)($importProgress['failed'] ?? 0), 0, ',', '.') }}</div></div>
                            <div class="rounded-lg border p-3"><div class="text-gray-500">Status</div><div class="mt-1 font-semibold">{{ ($importProgress['status'] ?? 'queued') === 'queued' ? 'Menunggu worker' : 'Berjalan' }}</div></div>
                        </div>
                        @if(($importProgress['status'] ?? '') === 'queued')
                            <div class="text-sm text-gray-500">Jika status tetap <strong>queued</strong>, jalankan <code>php artisan queue:work</code> di terminal.</div>
                        @endif
                        @if($importFinished)
                            <div class="flex justify-end">
                                <a href="{{ SurveySubmissionResource::getUrl('index') }}" class="fi-btn fi-btn-size-md fi-color-primary fi-btn-color-primary inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold shadow-sm">Lihat Hasil Kuesioner</a>
                            </div>
                        @endif
                    </div>
                </x-filament::section>
            </div>
        @endif

        @if($hasPreview)
            <x-filament::section heading="Preview isi file" description="Periksa apakah kolom sudah sesuai sebelum data dimasukkan ke Hasil Pengisian.">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                @foreach($preview['headers'] ?? [] as $header)
                                    <th class="whitespace-nowrap px-4 py-3 text-left font-semibold">{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach(array_slice($preview['sample_rows'] ?? [], 0, 8) as $row)
                                <tr>
                                    @foreach($preview['headers'] ?? [] as $index => $header)
                                        <td class="max-w-xs px-4 py-3 align-top">{{ \Illuminate\Support\Str::limit((string)($row[$index] ?? ''), 120) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
