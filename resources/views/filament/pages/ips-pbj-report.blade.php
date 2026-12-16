<x-filament-panels::page>
    @php
        $formatIndex = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', '.');
        $scoreTone = fn (?float $value): string => $value === null ? 'text-slate-400 dark:text-slate-500' : 'text-slate-900 dark:text-white';
        $summaries = array_values(array_filter([
            $period ? ['title' => 'IPS Periode', 'subtitle' => $periodLabel, 'data' => $period] : null,
            ['title' => 'IPS Kumulatif', 'subtitle' => 'Seluruh data', 'data' => $cumulative],
        ]));
    @endphp

    <div class="space-y-6">
        {{-- Filter bulan pelaksanaan --}}
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-sm font-bold text-slate-900 dark:text-white">Indeks Pengelolaan Sertifikasi PBJ {{ $levelLabel }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kesimpulan seluruh Google Form {{ $levelLabel }}: {{ implode(', ', array_column($cumulative['parties'], 'label')) }} · skala 0–100.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <span>Level kuesioner</span>
                    <select wire:model.live="level" class="rounded-lg border-slate-300 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @foreach($levelOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @if($monthLabels !== [])
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <span>Bulan periode</span>
                        <select wire:model.live="month" class="rounded-lg border-slate-300 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            @foreach($monthLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>
        </div>

        {{-- Nilai IPS periode & kumulatif --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($summaries as $summary)
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $summary['title'] }}</span>
                        <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">{{ $summary['subtitle'] }}</span>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold tracking-tight {{ $scoreTone($summary['data']['value']) }}">{{ $formatIndex($summary['data']['value']) }}</span>
                        @if($summary['data']['value'] !== null)
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">/ 100</span>
                        @endif
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 border-t sm:grid-cols-3 border-slate-100 pt-3 text-xs dark:border-slate-800">
                        @foreach($summary['data']['parties'] as $party)
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">{{ $party['label'] }}</span>
                                <strong class="{{ $scoreTone($party['value']) }}">{{ $party['value'] === null ? 'Belum ada data' : $formatIndex($party['value']) }}</strong>
                            </div>
                        @endforeach
                    </div>
                    @include('filament.pages.partials.ips-pbj-missing-note', ['ips' => $summary['data']])
                </div>
            @endforeach
        </div>

        {{-- Rincian per pihak & unsur (format sheet "IPS PBJ") --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-100 p-4 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Rincian per pihak dan unsur</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Format sheet "IPS PBJ". Unsur atau pihak yang belum ada data ditandai dan tidak ikut dihitung.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <caption class="sr-only">Rincian IPS PBJ per pihak dan unsur</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Pihak</th>
                            <th scope="col" class="px-4 py-2.5">Unsur</th>
                            @if($period)
                                <th scope="col" class="px-4 py-2.5 text-right">Periode {{ $periodLabel }}</th>
                            @endif
                            <th scope="col" class="px-4 py-2.5 text-right">Kumulatif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($cumulative['parties'] as $partyIndex => $party)
                            @php($periodParty = $period['parties'][$partyIndex] ?? null)
                            @foreach($party['elements'] as $elementIndex => $element)
                                @php($periodElement = $periodParty['elements'][$elementIndex] ?? null)
                                <tr>
                                    @if($elementIndex === 0)
                                        <th scope="rowgroup" rowspan="{{ count($party['elements']) + 1 }}" class="px-4 py-2.5 align-top font-bold text-slate-900 dark:text-white">
                                            {{ $party['label'] }}
                                            <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400">{{ number_format($party['responses'], 0, ',', '.') }} responden (kumulatif)</span>
                                        </th>
                                    @endif
                                    <td class="px-4 py-2.5 text-slate-700 dark:text-slate-300">{{ $element['label'] }}</td>
                                    @if($period)
                                        <td class="px-4 py-2.5 text-right {{ $scoreTone($periodElement['value'] ?? null) }}">{{ ($periodElement['value'] ?? null) === null ? 'Belum ada data' : $formatIndex($periodElement['value']) }}</td>
                                    @endif
                                    <td class="px-4 py-2.5 text-right {{ $scoreTone($element['value']) }}">{{ $element['value'] === null ? 'Belum ada data' : $formatIndex($element['value']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-slate-50/70 dark:bg-slate-800/30">
                                <td class="px-4 py-2.5 font-semibold text-slate-700 dark:text-slate-200">Rata-rata {{ $party['label'] }}</td>
                                @if($period)
                                    <td class="px-4 py-2.5 text-right font-bold {{ $scoreTone($periodParty['value'] ?? null) }}">{{ ($periodParty['value'] ?? null) === null ? 'Tidak dihitung' : $formatIndex($periodParty['value']) }}</td>
                                @endif
                                <td class="px-4 py-2.5 text-right font-bold {{ $scoreTone($party['value']) }}">{{ $party['value'] === null ? 'Tidak dihitung' : $formatIndex($party['value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-indigo-50 dark:bg-indigo-950/40">
                        <tr>
                            <th scope="row" colspan="2" class="px-4 py-3 text-sm font-bold text-indigo-900 dark:text-indigo-200">Indeks Pengelolaan Sertifikasi PBJ</th>
                            @if($period)
                                <td class="px-4 py-3 text-right text-sm font-extrabold text-indigo-900 dark:text-indigo-200">{{ $formatIndex($period['value']) }}</td>
                            @endif
                            <td class="px-4 py-3 text-right text-sm font-extrabold text-indigo-900 dark:text-indigo-200">{{ $formatIndex($cumulative['value']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Cara menghitung --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 text-xs leading-relaxed text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Cara menghitung</h2>
            <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li><strong>Nilai butir:</strong> butir Ya/Tidak memakai simpulan (% jawaban sesuai harapan); butir skala memakai rata-rata skor ÷ skor maksimum × 100.</li>
                @if($isLevelOne)
                    <li><strong>Nilai unsur:</strong> rata-rata nilai butir pada unsur tersebut. Unsur Peserta mengikuti bagian kuesioner; unsur PUK dan Pengawas mengikuti kluster.</li>
                @else
                    <li><strong>Nilai unsur:</strong> nilai aspek penilaian (rata-rata skor 1–4 ÷ 4). Pilihan saran perbaikan tidak dinilai.</li>
                @endif
                <li><strong>Nilai pihak:</strong> rata-rata unsur yang memiliki data.</li>
                <li><strong>IPS PBJ {{ $levelLabel }}:</strong> rata-rata nilai {{ implode(', ', array_column($cumulative['parties'], 'label')) }} dengan bobot sama. Pihak yang belum ada data tidak dihitung dan disebutkan pada keterangan.</li>
            </ol>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-slate-500 dark:text-slate-400">
                @foreach($cumulative['parties'] as $party)
                    @if($party['exclusion_note'] !== '')
                        <li>{{ $party['label'] }}: {{ $party['exclusion_note'] }}</li>
                    @endif
                @endforeach
                @if($isLevelOne)
                <li>Perbaikan dari rekap Excel: nilai periode unsur Pengawas kini memakai semua butir kluster Pelaksana Uji Kompetensi (butir 1–7 dan 9–11), sama seperti nilai kumulatif. Rumus Excel periode hanya memakai butir 6, 7, 9, 10, dan 11.</li>
                @else
                <li>Rekap Excel Non Level 1 belum memiliki sheet IPS; rumus Level 1 diterapkan pada aspek kelima Google Form Non Level 1.</li>
                @endif
            </ul>
        </div>
    </div>
</x-filament-panels::page>
