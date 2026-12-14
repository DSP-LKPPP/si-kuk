@php
    $spec = $this->currentGoogleFormSpecification();
@endphp

<div class="overflow-hidden rounded-2xl border border-indigo-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
    {{-- Top Info Strip: Aturan Tanggal Pelaksanaan vs Timestamp & Standar Google Form --}}
    <div class="flex flex-col gap-4 border-b border-slate-100 bg-gradient-to-r from-indigo-50/80 via-white to-emerald-50/50 p-5 dark:border-slate-800 dark:from-indigo-950/40 dark:via-slate-900 dark:to-emerald-950/30 lg:flex-row lg:items-center lg:justify-between">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                    Standar Google Form & Database
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                    ✓ Tanggal Pelaksanaan ≠ Timestamp
                </span>
            </div>
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white sm:text-base">
                Acuan Kolom Tanggal Pelaksanaan & Template Standar Google Form
            </h3>
            <p class="max-w-3xl text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                Pada saat import: kolom <strong>Timestamp</strong> hanya disimpan sebagai waktu pengisian kuesioner (<code>submitted_at</code>).
                <strong>Tanggal Pelaksanaan</strong> diambil murni dari kolom <strong>Tanggal Pelaksanaan / Tanggal Pelaksanaan Ujian</strong> (<code>assessment_date</code>), sedangkan <strong>Waktu Mulai (<code>starts_at</code>) & Waktu Selesai (<code>ends_at</code>) dibuat <em>nullable</em> (kosong)</strong> karena tidak ada pada data Google Form.
            </p>
        </div>

        <div class="flex flex-shrink-0 flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="openGoogleFormStandardModal"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-500"
            >
                <x-filament::icon icon="heroicon-o-clipboard-document-list" class="h-4 w-4" />
                <span>Lihat Standar Google Form Database</span>
            </button>

            <button
                type="button"
                wire:click="downloadGoogleFormTemplate"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4 text-emerald-600" />
                <span>Unduh Template CSV Standar</span>
            </button>
        </div>
    </div>

    {{-- Quick 4-Template Download Bar --}}
    <div class="grid grid-cols-1 gap-2.5 bg-slate-50/60 p-4 dark:bg-slate-900/50 sm:grid-cols-2 lg:grid-cols-4">
        <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 pr-2">
                <span class="text-[10px] font-bold uppercase text-sky-600 dark:text-sky-400">Peserta · Online</span>
                <div class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">Google Form Peserta Daring</div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="openGoogleFormStandardModal('peserta_online')" class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300">Lihat</button>
                <button type="button" wire:click="downloadGoogleFormTemplate('peserta_online')" class="rounded-lg bg-indigo-50 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-indigo-300">CSV</button>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 pr-2">
                <span class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Peserta · Daerah</span>
                <div class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">Google Form Peserta Onsite</div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="openGoogleFormStandardModal('peserta_daerah')" class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300">Lihat</button>
                <button type="button" wire:click="downloadGoogleFormTemplate('peserta_daerah')" class="rounded-lg bg-indigo-50 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-indigo-300">CSV</button>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 pr-2">
                <span class="text-[10px] font-bold uppercase text-amber-600 dark:text-amber-400">Pengawas · Daerah</span>
                <div class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">Google Form Pengawas Ujian</div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="openGoogleFormStandardModal('pengawas_daerah')" class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300">Lihat</button>
                <button type="button" wire:click="downloadGoogleFormTemplate('pengawas_daerah')" class="rounded-lg bg-indigo-50 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-indigo-300">CSV</button>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 pr-2">
                <span class="text-[10px] font-bold uppercase text-purple-600 dark:text-purple-400">Penyelenggara · Daerah</span>
                <div class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">Google Form Pelaksana Uji</div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="openGoogleFormStandardModal('pelaksana_daerah')" class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300">Lihat</button>
                <button type="button" wire:click="downloadGoogleFormTemplate('pelaksana_daerah')" class="rounded-lg bg-indigo-50 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-indigo-300">CSV</button>
            </div>
        </div>
    </div>

    {{-- Strip Skema Penghubung 3 File Excel (Peserta ↔ Pengawas ↔ Penyelenggara) --}}
    <div class="border-t border-slate-200/80 bg-white px-5 py-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-slate-800 dark:text-slate-200">
                    <span class="rounded bg-indigo-100 px-2 py-0.5 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">🔗 Cara Menggabungkan 3 File Terpisah</span>
                    <span>1. Pelaksana Uji Kompetensi</span>
                    <span class="text-slate-400">+</span>
                    <span>2. Tanggal Pelaksanaan Ujian</span>
                    <span class="text-slate-400">+</span>
                    <span>3. Nama Pengawas Ujian</span>
                    <span class="text-slate-400">+</span>
                    <span>4. Lokasi Pelaksanaan (TUK)</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Unggah file <strong>Peserta</strong>, <strong>Pengawas</strong>, dan <strong>Penyelenggara</strong> — boleh sekaligus dalam satu import, boleh juga <strong>satu per satu</strong> (urutan bebas). Sistem otomatis menyatukan ketiganya ke Sesi Ujian yang sama berdasarkan kesamaan <em>Pelaksana + Tanggal Pelaksanaan</em> serta menautkan <em>Pengawas</em> dengan <em>Peserta yang memilih nama pengawas tersebut</em>. Bila diunggah terpisah, klik <strong>Sinkronkan &amp; Hubungkan Relasi Ujian</strong> setelah semua file masuk.
                </p>
            </div>

            <div class="flex flex-shrink-0 flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="reconcileImportedExamSessions(true)"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-500 disabled:opacity-50"
                    title="Kelompokkan & hubungkan otomatis data berdasarkan Pelaksana + Tanggal Pelaksanaan + Pengawas"
                >
                    <x-filament::icon icon="heroicon-o-arrows-right-left" class="h-4 w-4" />
                    <span>Sinkronkan & Hubungkan Relasi Ujian</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- INTERACTIVE MODAL: STANDAR GOOGLE FORM BERDASARKAN DATABASE --}}
@if($googleFormStandardModalOpen)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            {{-- Modal Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/70">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Dokumentasi & Generator Template</span>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $spec['title'] }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="navigator.clipboard?.writeText(@js(implode("\t", $spec['all_headers'])))"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        <x-filament::icon icon="heroicon-o-clipboard-document" class="h-4 w-4 text-indigo-600" />
                        <span>Salin Baris Header (Tab-Separated)</span>
                    </button>
                    <button
                        type="button"
                        wire:click="downloadGoogleFormTemplate('{{ $standardSpecTab }}')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-500"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" />
                        <span>Unduh Template .CSV</span>
                    </button>
                    <button
                        type="button"
                        wire:click="closeGoogleFormStandardModal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/60 hover:text-slate-700 dark:hover:bg-slate-800"
                    >
                        <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                    </button>
                </div>
            </div>

            {{-- Preset Tabs --}}
            <div class="flex flex-wrap gap-1.5 border-b border-slate-200 bg-white px-6 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                <button
                    type="button"
                    wire:click="setStandardSpecTab('peserta_online')"
                    class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $standardSpecTab === 'peserta_online' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    1. Peserta · Ujian Online (Daring)
                </button>
                <button
                    type="button"
                    wire:click="setStandardSpecTab('peserta_daerah')"
                    class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $standardSpecTab === 'peserta_daerah' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    2. Peserta · Ujian Daerah (Onsite)
                </button>
                <button
                    type="button"
                    wire:click="setStandardSpecTab('pengawas_daerah')"
                    class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $standardSpecTab === 'pengawas_daerah' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    3. Pengawas · Ujian Daerah (Onsite)
                </button>
                <button
                    type="button"
                    wire:click="setStandardSpecTab('pelaksana_daerah')"
                    class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $standardSpecTab === 'pelaksana_daerah' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    4. Penyelenggara / Pelaksana · Ujian Daerah
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="flex-1 space-y-6 overflow-y-auto p-6 text-xs">
                {{-- Bagian A: Kolom Identitas, Jadwal & Kendala (Database Normalized Columns) --}}
                <div>
                    <div class="mb-2.5 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">
                                Bagian A · Pertanyaan Identitas, Tanggal Pelaksanaan & Kendala ({{ count($spec['metadata_fields']) }} Kolom)
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Kolom-kolom ini otomatis dipetakan ke tabel <code>assessment_sessions</code>, <code>survey_submissions</code>, dan <code>survey_submission_issues</code>.
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-400">
                                <tr>
                                    <th class="px-3 py-2.5">No</th>
                                    <th class="px-3 py-2.5">Judul Pertanyaan di Google Form (Header Excel/CSV)</th>
                                    <th class="px-3 py-2.5">Tipe di Google Form</th>
                                    <th class="px-3 py-2.5">Kolom Database Tujuan</th>
                                    <th class="px-3 py-2.5">Contoh Nilai</th>
                                    <th class="px-3 py-2.5">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($spec['metadata_fields'] as $idx => $field)
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-2 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                        <td class="px-3 py-2 font-bold text-slate-900 dark:text-white">
                                            {{ $field['header'] }}
                                            @if($field['required'])
                                                <span class="ml-1 text-rose-500">*</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                                {{ $field['google_form_type'] }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 font-mono text-[11px] text-emerald-700 dark:text-emerald-400">{{ $field['db_column'] }}</td>
                                        <td class="px-3 py-2 font-mono text-[11px] text-slate-600 dark:text-slate-300">{{ $field['sample'] ?: '—' }}</td>
                                        <td class="px-3 py-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $field['note'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Bagian B: Pertanyaan Evaluasi Kuesioner (survey_questions) --}}
                <div>
                    <div class="mb-2.5 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">
                                Bagian B · Pertanyaan Evaluasi Kuesioner ({{ count($spec['question_fields']) }} Pertanyaan)
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Diambil langsung dari struktur <code>survey_sections</code> & <code>survey_questions</code> pada database kita.
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-400">
                                <tr>
                                    <th class="px-3 py-2.5">No</th>
                                    <th class="px-3 py-2.5">Bagian (Section)</th>
                                    <th class="px-3 py-2.5">Pertanyaan di Google Form</th>
                                    <th class="px-3 py-2.5">Tipe Input Google Form</th>
                                    <th class="px-3 py-2.5">Contoh Jawaban</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($spec['question_fields'] as $qIdx => $qField)
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-2 font-mono text-slate-400">{{ count($spec['metadata_fields']) + $qIdx + 1 }}</td>
                                        <td class="px-3 py-2 font-semibold text-slate-600 dark:text-slate-300">{{ $qField['section'] }}</td>
                                        <td class="px-3 py-2 font-bold text-slate-900 dark:text-white">{{ $qField['header'] }}</td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                {{ $qField['google_form_type'] }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 font-mono text-[11px] text-slate-600 dark:text-slate-300">{{ $qField['sample'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
