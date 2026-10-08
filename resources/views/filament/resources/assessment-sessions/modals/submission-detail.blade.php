<div class="space-y-5">
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border p-4"><div class="text-xs text-gray-500">Responden</div><div class="mt-1 font-semibold">{{ $submission->respondent_name ?: 'Tanpa nama' }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-xs text-gray-500">Email</div><div class="mt-1 font-semibold break-all">{{ $submission->respondent_email ?: '—' }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-xs text-gray-500">Dikirim</div><div class="mt-1 font-semibold">{{ $submission->submitted_at?->format('d M Y, H:i') ?: '—' }}</div></div>
    </div>
    <div class="space-y-3">
        @forelse($submission->answers->sortBy(fn ($answer) => $answer->question?->sort_order ?? 0) as $answer)
            <div class="rounded-xl border p-4">
                <div class="text-sm font-semibold">{{ $answer->question?->label ?: 'Pertanyaan' }}</div>
                <div class="mt-2 whitespace-pre-wrap text-sm text-gray-600 dark:text-gray-300">{{ collect([$answer->value_text, $answer->value_number, $answer->value_boolean === null ? null : ($answer->value_boolean ? 'Ya' : 'Tidak'), $answer->value_date, $answer->value_datetime])->filter(fn ($value) => $value !== null && $value !== '')->first() ?? (is_array($answer->value_json) ? json_encode($answer->value_json, JSON_UNESCAPED_UNICODE) : '—') }}</div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed p-6 text-center text-sm text-gray-500">Belum ada jawaban yang tersimpan.</div>
        @endforelse
    </div>
</div>
