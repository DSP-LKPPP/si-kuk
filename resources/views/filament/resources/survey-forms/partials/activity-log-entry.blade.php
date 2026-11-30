<article class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-semibold text-gray-950 dark:text-white">{{ $activityLog->summary }}</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                {{ $activityLog->actor_name }}
                @if($activityLog->actor_role)
                    · {{ $activityLog->actor_role }}
                @endif
            </p>
        </div>
        <time class="text-sm text-gray-500 dark:text-gray-400">
            {{ $activityLog->created_at?->translatedFormat('d M Y, H:i:s') }}
        </time>
    </div>

    @if($activityLog->changes)
        <div class="space-y-2 border-t border-gray-200 pt-3 dark:border-gray-700">
            @foreach($activityLog->changes as $field => $change)
                @if($field === 'version_diff')
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                        {{ $change['summary_line'] ?? 'Struktur versi diperbarui.' }}
                    </p>
                    @foreach(['added_questions' => 'Pertanyaan ditambahkan', 'removed_questions' => 'Pertanyaan dihapus', 'modified_questions' => 'Pertanyaan diubah', 'added_sections' => 'Bagian ditambahkan', 'removed_sections' => 'Bagian dihapus', 'modified_sections' => 'Bagian diubah'] as $group => $label)
                        @if(!empty($change[$group]))
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</p>
                                <ul class="mt-1 list-inside list-disc text-sm text-gray-700 dark:text-gray-300">
                                    @foreach($change[$group] as $item)
                                        <li>
                                            {{ $item['label'] ?? $item['title'] ?? (($item['before'] ?? '').' → '.($item['after'] ?? '')) }}
                                            @if(!empty($item['changes']))
                                                · {{ implode('; ', $item['changes']) }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                @elseif(is_array($change) && array_key_exists('before', $change))
                    <div class="grid gap-1 text-sm sm:grid-cols-2">
                        <p class="text-gray-600 dark:text-gray-300">
                            <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $field)) }} · Sebelum:</span>
                            {{ is_scalar($change['before']) || $change['before'] === null ? ($change['before'] ?? '—') : json_encode($change['before'], JSON_UNESCAPED_UNICODE) }}
                        </p>
                        <p class="text-gray-600 dark:text-gray-300">
                            <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $field)) }} · Sesudah:</span>
                            {{ is_scalar($change['after']) || $change['after'] === null ? ($change['after'] ?? '—') : json_encode($change['after'], JSON_UNESCAPED_UNICODE) }}
                        </p>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</article>
