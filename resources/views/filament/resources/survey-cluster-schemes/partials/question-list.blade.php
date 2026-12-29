@if ($questions === [])
    <p class="py-3 text-sm text-gray-500 dark:text-gray-400">{{ $emptyText }}</p>
@else
    <ol class="divide-y divide-gray-100 dark:divide-white/5">
        @foreach ($questions as $question)
            <li class="flex items-start gap-3 py-2.5">
                <div class="min-w-0 flex-1">
                    <p class="text-sm leading-6 text-gray-700 dark:text-gray-200">{{ $question['label'] }}</p>
                    @if ($question['template'])
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $question['template'] }}</p>
                    @endif
                </div>
                @if ($question['scoring'])
                    <x-filament::badge color="gray" size="sm" class="shrink-0">{{ $question['scoring'] }}</x-filament::badge>
                @endif
            </li>
        @endforeach
    </ol>
@endif
