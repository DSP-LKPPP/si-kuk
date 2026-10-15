<div class="space-y-3">
    @if($rows->isEmpty())
        <p class="text-sm text-gray-500">Tidak ada rincian kegagalan yang tersimpan.</p>
    @else
        <div class="max-h-[60vh] overflow-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 bg-gray-50 dark:bg-gray-900"><tr><th class="p-3">Baris Excel</th><th class="p-3">Pesan error</th><th class="p-3">Data sumber</th></tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr class="border-t border-gray-100 align-top dark:border-gray-800"><td class="p-3 font-semibold">{{ $row->row_number }}</td><td class="p-3 text-danger-600">{{ $row->error_message ?: 'Tidak ada detail error.' }}</td><td class="max-w-md whitespace-pre-wrap break-words p-3 text-xs text-gray-500">{{ json_encode($row->source_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($rows->count() >= 100)<p class="text-xs text-gray-500">Menampilkan maksimal 100 baris gagal pertama.</p>@endif
    @endif
</div>
