<div class="space-y-3">
    @forelse($submissions as $submission)
        @php
            $sessionName = $submission->assessmentSession?->name
                ?: $submission->formVersion?->form?->name
                ?: 'Kuesioner';
            $sessionUrl = $submission->assessment_session_id
                ? \App\Filament\Resources\AssessmentSessions\AssessmentSessionResource::getUrl('view', ['record' => $submission->assessment_session_id])
                : null;
        @endphp

        <article class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="font-semibold text-gray-950 dark:text-white">
                        @if($sessionUrl)
                            <a href="{{ $sessionUrl }}" class="text-primary-600 hover:underline dark:text-primary-400">
                                {{ $sessionName }}
                            </a>
                        @else
                            {{ $sessionName }}
                        @endif
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ $submission->assessmentSession?->code ?: '—' }}
                        @if($submission->assessmentSession?->location)
                            · {{ $submission->assessmentSession->location }}
                        @endif
                    </p>
                </div>

                <span class="shrink-0 text-sm text-gray-500 dark:text-gray-400">
                    {{ $submission->submitted_at?->translatedFormat('d M Y, H:i') ?: 'Tanggal tidak tersedia' }}
                </span>
            </div>
        </article>
    @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada riwayat pengisian.</p>
    @endforelse
</div>
