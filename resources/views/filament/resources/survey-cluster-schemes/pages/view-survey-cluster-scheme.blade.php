@php
    $card = 'rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
    $muted = 'text-gray-500 dark:text-gray-400';
    $strong = 'text-gray-950 dark:text-white';
    $unclusteredCount = count($unclustered);
    $stats = [
        ['icon' => 'heroicon-o-squares-2x2', 'value' => count($clusters), 'label' => 'Kluster'],
        ['icon' => 'heroicon-o-check-circle', 'value' => $clusteredCount, 'label' => 'Pertanyaan masuk kluster'],
        ['icon' => 'heroicon-o-minus-circle', 'value' => $unclusteredCount, 'label' => 'Pilihan/skala di luar kluster'],
        ['icon' => 'heroicon-o-document-text', 'value' => count($templates), 'label' => 'Template yang memakai'],
    ];
@endphp

<x-filament-panels::page>
    @if ($templates === [])
        <div class="flex flex-col gap-4 rounded-xl bg-primary-50 p-5 ring-1 ring-primary-600/15 sm:flex-row sm:items-center dark:bg-primary-400/10 dark:ring-primary-400/20">
            <x-filament::icon icon="heroicon-o-light-bulb" class="h-6 w-6 shrink-0 text-primary-600 dark:text-primary-400" />
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold {{ $strong }}">Belum ada template yang memakai kluster ini</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Buka template kuesioner, pilih "{{ $this->getRecord()->name }}", lalu tentukan kluster untuk tiap pertanyaan.</p>
            </div>
            @if ($templatesUrl)
                <x-filament::button tag="a" :href="$templatesUrl" icon="heroicon-o-arrow-right" icon-position="after">Buka template</x-filament::button>
            @endif
        </div>
    @else
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="{{ $card }} flex items-start gap-3 p-4">
                    <span class="rounded-lg bg-primary-50 p-2 dark:bg-primary-400/10">
                        <x-filament::icon :icon="$stat['icon']" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                    </span>
                    <div class="flex min-w-0 flex-col-reverse">
                        <dt class="text-xs leading-5 {{ $muted }}">{{ $stat['label'] }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums {{ $strong }}">{{ $stat['value'] }}</dd>
                    </div>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <section class="space-y-3 lg:col-span-2" aria-labelledby="daftar-kluster">
            <div>
                <h2 id="daftar-kluster" class="text-base font-semibold {{ $strong }}">Daftar kluster</h2>
                <p class="text-sm {{ $muted }}">Urutannya sama dengan urutan di laporan. Klik kluster untuk melihat pertanyaannya.</p>
            </div>

            @forelse ($clusters as $cluster)
                <details class="{{ $card }} group" wire:key="kluster-{{ $cluster['id'] }}" @if ($loop->first && $cluster['questions'] !== []) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl p-4 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:bg-white/5 [&::-webkit-details-marker]:hidden">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-sm font-semibold text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">{{ $loop->iteration }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold {{ $strong }}">{{ $cluster['name'] }}</span>
                            @if (filled($cluster['description']))
                                <span class="mt-0.5 block text-sm {{ $muted }}">{{ $cluster['description'] }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 text-xs {{ $muted }}">{{ count($cluster['questions']) }} pertanyaan</span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180" />
                    </summary>
                    <div class="border-t border-gray-100 px-4 py-2 dark:border-white/10">
                        @include('filament.resources.survey-cluster-schemes.partials.question-list', [
                            'questions' => $cluster['questions'],
                            'emptyText' => 'Belum ada pertanyaan di kluster ini.',
                        ])
                    </div>
                </details>
            @empty
                <p class="{{ $card }} p-6 text-center text-sm {{ $muted }}">Belum ada kluster. Klik "Ubah" untuk menambahkannya.</p>
            @endforelse
        </section>

        <aside class="space-y-6">
            @if ($templates !== [])
                <section class="{{ $card }} p-4" aria-labelledby="daftar-template">
                    <h2 id="daftar-template" class="text-sm font-semibold {{ $strong }}">Template yang memakai</h2>
                    <ul class="mt-2 divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($templates as $template)
                            <li class="py-3 last:pb-0">
                                <p class="text-sm {{ $strong }}">{{ $template['name'] }}</p>
                                @unless ($template['is_active'])
                                    <p class="text-xs {{ $muted }}">Nonaktif</p>
                                @endunless
                                <div class="mt-1 flex gap-4 text-sm">
                                    @if ($template['view_url'])
                                        <x-filament::link :href="$template['view_url']">Lihat</x-filament::link>
                                    @endif
                                    @if ($template['edit_url'])
                                        <x-filament::link :href="$template['edit_url']">Atur pertanyaan</x-filament::link>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($unclusteredCount > 0)
                <details class="{{ $card }} group">
                    <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl p-4 focus-visible:outline-2 focus-visible:outline-primary-600 [&::-webkit-details-marker]:hidden">
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold {{ $strong }}">{{ $unclusteredCount }} pertanyaan di luar kluster</span>
                            <span class="mt-0.5 block text-xs leading-5 {{ $muted }}">Tidak ikut dinilai. Wajar untuk data diri, seperti jenis kelamin.</span>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180" />
                    </summary>
                    <div class="border-t border-gray-100 px-4 py-2 dark:border-white/10">
                        @include('filament.resources.survey-cluster-schemes.partials.question-list', ['questions' => $unclustered, 'emptyText' => ''])
                    </div>
                </details>
            @endif
        </aside>
    </div>
</x-filament-panels::page>
