<div class="space-y-3">
    @if($rows->isEmpty())
        <p class="text-sm text-gray-500">Tidak ada rincian kegagalan yang tersimpan.</p>
    @else
        <div class="max-h-[60vh] overflow-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 bg-gray-50 dark:bg-gray-900"><tr><th class="p-3">Baris Excel</th><th class="p-3">Alasan gagal</th><th class="p-3">Kolom dan nilai sumber</th></tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr class="border-t border-gray-100 align-top dark:border-gray-800">
                            <td class="p-3 font-semibold">{{ $row->row_number }}</td>
                            <td class="p-3 text-danger-600">{{ $row->error_message ?: 'Tidak ada detail error.' }}</td>
                            <td class="p-3">
                                @if(is_array($row->source_data) && count($row->source_data))
                                    <dl class="grid min-w-[18rem] grid-cols-1 gap-2 sm:grid-cols-2">
                                        @foreach($row->source_data as $column => $value)
                                            <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                                                <dt class="text-xs font-semibold text-gray-500">{{ $column }}</dt>
                                                <dd class="mt-1 break-words text-sm text-gray-900 dark:text-gray-100">{{ is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @else
                                    <span class="text-xs text-gray-500">Data sumber tidak tersedia.</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($rows->count() >= 100)<p class="text-xs text-gray-500">Menampilkan maksimal 100 baris gagal pertama.</p>@endif
    @endif
</div>
