<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Preview spreadsheet</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Respons lama tidak diimpor. Data hanya digunakan untuk membaca struktur kolom dan mengenali tipe pertanyaan.</p>
                </div>
                @if($hasPreview)
                    <div class="text-sm text-gray-500">{{ number_format($preview['total_rows'] ?? 0) }} baris · {{ count($preview['headers'] ?? []) }} kolom</div>
                @endif
            </div>
            @if($hasPreview)
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                @foreach($preview['headers'] ?? [] as $header)
                                    <th class="whitespace-nowrap px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach($preview['sample_rows'] ?? [] as $row)
                                <tr>
                                    @foreach($preview['headers'] ?? [] as $index => $header)
                                        <td class="max-w-xs px-4 py-3 align-top text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit((string) ($row[$index] ?? ''), 120) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/10">
                    Pilih file lalu klik <strong>Preview data</strong> untuk melihat isi spreadsheet.
                </div>
            @endif
        </div>

        {{ $this->form }}

        <div class="flex flex-wrap justify-end gap-3">
            <x-filament::button wire:click="previewImport" icon="heroicon-o-eye" color="gray">Preview data</x-filament::button>
            @if($hasPreview)
                <x-filament::button wire:click="importForm" icon="heroicon-o-arrow-up-tray">Import & buat form</x-filament::button>
            @endif
        </div>
    </div>
</x-filament-panels::page>
