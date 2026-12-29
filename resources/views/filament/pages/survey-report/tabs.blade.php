@php
    $activeAudiences = $reportTabs[$this->reportLevel]['audiences'] ?? [];
@endphp

<div class="report-tabs">
    <nav class="flex flex-wrap items-center gap-3" aria-label="Pilih kuesioner">
        <span class="text-sm font-medium text-gray-600 dark:text-gray-300">Kuesioner</span>
        <div class="flex flex-wrap gap-1 rounded-xl bg-gray-100 p-1 dark:bg-white/5">
            @foreach($reportTabs as $levelCode => $tab)
                @php
                    $isActive = $levelCode === $this->reportLevel;
                    $targetAudience = isset($tab['audiences'][$this->reportAudience]) ? $this->reportAudience : array_key_first($tab['audiences']);
                @endphp
                <a
                    href="{{ $this->tabUrl($levelCode, $targetAudience) }}"
                    @if($isActive) aria-current="page" @endif
                    @class([
                        'rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-primary-600',
                        'bg-white text-primary-700 shadow-sm dark:bg-primary-500 dark:text-white' => $isActive,
                        'text-gray-600 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white' => ! $isActive,
                    ])
                >{{ $tab['label'] }}</a>
            @endforeach
        </div>
    </nav>

    <nav class="mt-4 flex flex-wrap gap-x-1 border-b border-gray-200 dark:border-white/10" aria-label="Pilih pengisi kuesioner">
        @foreach($activeAudiences as $tabAudience => $responses)
            @php($isActive = $tabAudience === $this->reportAudience)
            <a
                href="{{ $this->tabUrl($this->reportLevel, $tabAudience) }}"
                @if($isActive) aria-current="page" @endif
                @class([
                    'flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm sm:px-4 font-medium transition focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600',
                    'border-primary-600 text-primary-700 dark:border-primary-400 dark:text-primary-300' => $isActive,
                    'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-950 dark:text-gray-300 dark:hover:border-white/20 dark:hover:text-white' => ! $isActive,
                ])
            >
                <x-filament::icon :icon="$this::AUDIENCE_ICONS[$tabAudience]" class="h-5 w-5" />
                <span>{{ \App\Support\RespondentType::label($tabAudience) }}</span>
                <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-xs tabular-nums text-gray-600 dark:bg-white/10 dark:text-gray-300" title="Jumlah respons">{{ number_format($responses, 0, ',', '.') }}<span class="sr-only"> respons</span></span>
            </a>
        @endforeach
    </nav>
</div>
