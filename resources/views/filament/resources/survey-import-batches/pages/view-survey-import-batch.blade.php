<x-filament-panels::page>
    @php
        $record = $this->getBatchModel();
        $fileSummary = \App\Services\SurveyResultImportService::formatBatchFileSummary($record);
        $counts = $this->statusCounts();
        $groupedErrors = $this->groupedErrors();
        $paginator = $this->paginatedRows();
        $sourceColumns = collect($paginator->items())
            ->flatMap(fn ($row) => array_keys(is_array($row->source_data) ? $row->source_data : []))
            ->unique()
            ->values();
        $options = is_array($record->options) ? $record->options : [];
        $audienceLabel = match ($options['audience'] ?? '') {
            'peserta' => 'Peserta',
            'pengawas' => 'Pengawas Ujian',
            'pelaksana' => 'Penyelenggara / Pelaksana',
            'asesor' => 'Asesor Kompetensi',
            'tim_layanan' => 'Tim Layanan LKPP',
            default => 'Responden',
        };
        $statusBadge = match ($record->status) {
            'completed' => ['label' => '✓ Berhasil Selesai', 'bg' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'],
            'completed_with_errors' => ['label' => '⚠️ Selesai dengan Catatan Error', 'bg' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
            'failed' => ['label' => '✕ Import Gagal', 'bg' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'],
            'rolled_back' => ['label' => '↩ Dibatalkan / Ditarik Kembali (Undo)', 'bg' => 'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300'],
            'processing' => ['label' => '⏳ Sedang Diproses', 'bg' => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'],
            default => ['label' => 'Menunggu', 'bg' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
        };
        $excelColLetters = static function (int $num): string {
            $letters = '';
            while ($num > 0) {
                $rem = ($num - 1) % 26;
                $letters = chr(65 + $rem).$letters;
                $num = intdiv($num - 1, 26);
            }
            return $letters ?: 'A';
        };
    @endphp

    <div class="space-y-6">
        @if($fallbackFromMissingId !== null)
            <div class="rounded-xl border border-amber-300 bg-amber-50/90 px-4 py-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
                <strong>ℹ️ Catatan Navigasi:</strong> Batch Import <code>#{{ $fallbackFromMissingId }}</code> sudah tidak ditemukan di database, sehingga sistem otomatis menampilkan Batch terbaru <strong>#{{ $record->id }}</strong>.
            </div>
        @endif

        {{-- 1. RINGKASAN EKSEKUTIF BATCH, ARSIP FILE TERSTRUKTUR & STATUS UNDO --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-4 border-b border-slate-100 bg-slate-50/70 p-5 dark:border-slate-800 dark:bg-slate-800/50 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $statusBadge['bg'] }}">
                            {{ $statusBadge['label'] }}
                        </span>
                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                            Template: {{ $audienceLabel }}
                        </span>
                        @if(!empty($options['form_name']))
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                · Form: <strong class="text-slate-800 dark:text-slate-200">{{ $options['form_name'] }}</strong>
                            </span>
                        @endif
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                        {{ $fileSummary['display_name'] }}
                    </h2>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                        <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                            📁 Folder Arsip: <strong>{{ $fileSummary['archive_directory'] }}/</strong>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                            📄 Nama Arsip: <strong>{{ $fileSummary['archived_filename'] }}</strong>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Diimpor oleh <strong>{{ $record->uploader?->name ?? 'Sistem' }}</strong>
                        · Mulai: {{ $record->started_at?->translatedFormat('d M Y, H:i:s') ?? '—' }}
                        · Selesai: {{ $record->finished_at?->translatedFormat('d M Y, H:i:s') ?? 'Masih berjalan' }}
                    </p>
                </div>

                @if($record->status === 'rolled_back')
                    <div class="rounded-xl border border-purple-200 bg-purple-50/80 px-4 py-2.5 text-xs text-purple-900 dark:border-purple-900 dark:bg-purple-950/60 dark:text-purple-200">
                        <div class="font-extrabold">↩ Data Batch Ini Telah Ditarik Kembali (Undo)</div>
                        <div class="mt-0.5 text-[11px] opacity-90">
                            {{ number_format((int) ($options['rolled_back_submissions'] ?? 0), 0, ',', '.') }} kuesioner dihapus dari laporan & kalender dasbor
                            @if(!empty($options['rolled_back_at']))
                                · pada {{ \Carbon\Carbon::parse($options['rolled_back_at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- 4 KPI Stat Cards --}}
            <div class="grid grid-cols-2 gap-3 p-5 {{ $counts['rolled_back'] > 0 ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }}">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Baris Excel</span>
                    <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">
                        {{ number_format((int) $record->total_rows, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500">Diproses: {{ number_format((int) $record->processed_rows, 0, ',', '.') }} baris</span>
                </div>

                <button
                    type="button"
                    wire:click="setStatusTab('success')"
                    class="rounded-xl border p-3.5 text-left transition {{ $statusTab === 'success' ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/40' : 'border-slate-200/80 bg-slate-50/50 hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-800/40' }}"
                >
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">✓ Baris Berhasil</span>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">
                        {{ number_format($counts['success'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500">Klik untuk melihat data masuk →</span>
                </button>

                <button
                    type="button"
                    wire:click="setStatusTab('failed')"
                    class="rounded-xl border p-3.5 text-left transition {{ $statusTab === 'failed' ? 'border-rose-500 bg-rose-50/60 dark:bg-rose-950/40' : 'border-slate-200/80 bg-slate-50/50 hover:border-rose-300 dark:border-slate-800 dark:bg-slate-800/40' }}"
                >
                    <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">⚠️ Baris Gagal (Error)</span>
                    <div class="mt-1 text-2xl font-extrabold text-rose-600 dark:text-rose-400">
                        {{ number_format($counts['failed'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500">Klik untuk inspeksi error →</span>
                </button>

                @if($counts['rolled_back'] > 0)
                    <button
                        type="button"
                        wire:click="setStatusTab('rolled_back')"
                        class="rounded-xl border p-3.5 text-left transition {{ $statusTab === 'rolled_back' ? 'border-purple-500 bg-purple-50/60 dark:bg-purple-950/40' : 'border-slate-200/80 bg-slate-50/50 hover:border-purple-300 dark:border-slate-800 dark:bg-slate-800/40' }}"
                    >
                        <span class="text-[11px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">↩ Ditarik (Undo)</span>
                        <div class="mt-1 text-2xl font-extrabold text-purple-700 dark:text-purple-300">
                            {{ number_format($counts['rolled_back'], 0, ',', '.') }}
                        </div>
                        <span class="text-[11px] text-slate-500">Baris yang telah di-undo</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- 2. PENGELOMPOKAN PENYEBAB ERROR OTOMATIS (KLIK UNTUK FILTER) --}}
        @if($groupedErrors->isNotEmpty())
            <details class="overflow-hidden rounded-2xl border border-rose-200/90 bg-white shadow-sm dark:border-rose-900/60 dark:bg-slate-900" @if($errorFilter !== '') open @endif>
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 bg-rose-50/70 px-5 py-4 transition hover:bg-rose-50 dark:bg-rose-950/30 dark:hover:bg-rose-950/50">
                    <div>
                        <h3 class="text-sm font-extrabold text-rose-900 dark:text-rose-200">Penyebab kegagalan import</h3>
                        <p class="mt-0.5 text-xs text-rose-700/80 dark:text-rose-300/80">Pilih alasan untuk memfilter baris yang terdampak.</p>
                    </div>
                    <span class="rounded-full border border-rose-200 bg-white px-3 py-1 text-xs font-bold text-rose-800 dark:border-rose-900 dark:bg-slate-900 dark:text-rose-300">
                        {{ $groupedErrors->count() }} kategori · {{ number_format($counts['failed'], 0, ',', '.') }} baris
                    </span>
                </summary>
                @if($errorFilter !== '')
                    <div class="flex justify-end border-t border-rose-100 px-4 py-2 dark:border-rose-900/50">
                        <button type="button" wire:click="filterByErrorReason('')" class="rounded-lg px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/50">
                            Hapus filter error
                        </button>
                    </div>
                @endif
                <div class="divide-y divide-slate-100 border-t border-rose-100 dark:divide-slate-800 dark:border-rose-900/50">
                    @foreach($groupedErrors as $errItem)
                        @php
                            $isSelectedErr = $errorFilter === (string) $errItem->error_message;
                        @endphp
                        <button
                            type="button"
                            wire:click="filterByErrorReason(@js((string) $errItem->error_message))"
                            class="flex w-full items-center justify-between gap-4 px-5 py-3 text-left text-xs transition {{ $isSelectedErr ? 'bg-rose-50 dark:bg-rose-950/50' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50' }}"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold text-rose-700 dark:text-rose-300">{{ $errItem->error_message }}</span>
                                <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">
                                    Baris #{{ $errItem->first_row }}{{ $errItem->last_row != $errItem->first_row ? ' s/d #'.$errItem->last_row : '' }}
                                </span>
                            </span>
                            <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-extrabold text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                                {{ number_format((int) $errItem->total, 0, ',', '.') }} baris
                            </span>
                        </button>
                    @endforeach
                </div>
            </details>
        @endif

        {{-- 3. TABEL DATA BARIS EXCEL BERPAGINASI CEPAT (BERHASIL / GAGAL / UNDO / SEMUA) --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-800/40 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-emerald-700 text-lg font-black text-white shadow-sm">X</span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Preview spreadsheet import</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Data sumber asli · {{ number_format($paginator->total(), 0, ',', '.') }} baris · {{ $sourceColumns->count() }} kolom</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-bold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                        {{ number_format($counts['success'], 0, ',', '.') }} berhasil
                    </span>
                    <span class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 font-bold text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                        {{ number_format($counts['failed'], 0, ',', '.') }} gagal
                    </span>
                    @if($counts['rolled_back'] > 0)
                        <span class="rounded-md border border-purple-200 bg-purple-50 px-2.5 py-1 font-bold text-purple-800 dark:border-purple-900 dark:bg-purple-950/50 dark:text-purple-300">
                            {{ number_format($counts['rolled_back'], 0, ',', '.') }} di-undo
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 dark:border-slate-800 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="setStatusTab('all')" class="rounded-lg px-3 py-2 text-xs font-bold transition {{ $statusTab === 'all' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        Semua ({{ number_format($counts['all'], 0, ',', '.') }})
                    </button>
                    <button type="button" wire:click="setStatusTab('success')" class="rounded-lg px-3 py-2 text-xs font-bold transition {{ $statusTab === 'success' ? 'bg-emerald-700 text-white shadow-sm' : 'text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/40' }}">
                        ✓ Berhasil ({{ number_format($counts['success'], 0, ',', '.') }})
                    </button>
                    <button type="button" wire:click="setStatusTab('failed')" class="rounded-lg px-3 py-2 text-xs font-bold transition {{ $statusTab === 'failed' ? 'bg-rose-600 text-white shadow-sm' : 'text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40' }}">
                        ⚠ Gagal ({{ number_format($counts['failed'], 0, ',', '.') }})
                    </button>
                    @if($counts['rolled_back'] > 0)
                        <button type="button" wire:click="setStatusTab('rolled_back')" class="rounded-lg px-3 py-2 text-xs font-bold transition {{ $statusTab === 'rolled_back' ? 'bg-purple-600 text-white shadow-sm' : 'text-purple-700 hover:bg-purple-50 dark:text-purple-400 dark:hover:bg-purple-950/40' }}">
                            ↩ Di-undo ({{ number_format($counts['rolled_back'], 0, ',', '.') }})
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="sr-only" for="import-history-search">Cari baris spreadsheet</label>
                    <div class="relative w-full sm:w-72">
                        <input
                            id="import-history-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari isi sel, nomor baris, atau error..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 pr-9 text-xs text-slate-800 placeholder-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        />
                        @if($search !== '')
                            <button type="button" wire:click="$set('search', '')" wire:loading.attr="disabled" wire:target="search" class="absolute inset-y-0 right-0 grid w-9 place-items-center text-slate-400 transition hover:text-slate-700 disabled:opacity-50 dark:hover:text-slate-200" aria-label="Hapus pencarian">
                                ×
                            </button>
                        @endif
                    </div>
                    <label class="sr-only" for="import-history-per-page">Baris per halaman</label>
                    <select id="import-history-per-page" wire:model.live="perPage" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        <option value="10">10 baris</option>
                        <option value="25">25 baris</option>
                        <option value="50">50 baris</option>
                        <option value="100">100 baris</option>
                    </select>
                </div>
            </div>

            <div x-data="{
                selectedAddress: '',
                selectedValue: '',
                selectCell(cell) {
                    this.selectedAddress = cell.dataset.cellAddress;
                    this.selectedValue = cell.dataset.cellValue;
                },
                moveCell(cell, offset) {
                    const cells = Array.from(this.$root.querySelectorAll('[data-cell-address]'));
                    const cellsPerRow = cell.parentElement.querySelectorAll('[data-cell-address]').length;
                    const currentIndex = cells.indexOf(cell);
                    const nextIndex = currentIndex + offset;
                    const nextCell = cells[nextIndex];

                    if (!nextCell || cellsPerRow === 0) {
                        return;
                    }

                    if (Math.abs(offset) === 1 && Math.floor(currentIndex / cellsPerRow) !== Math.floor(nextIndex / cellsPerRow)) {
                        return;
                    }

                    nextCell.focus();
                    this.selectCell(nextCell);
                }
            }">
                <div class="flex flex-col gap-2 border-b border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                    <div class="flex h-9 w-20 shrink-0 items-center justify-center rounded border border-slate-300 bg-slate-50 px-2 font-mono text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" x-text="selectedAddress || '—'" aria-label="Alamat sel terpilih"></div>
                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <span class="font-serif text-sm font-bold italic text-slate-400" aria-hidden="true">fx</span>
                        <input type="text" readonly x-bind:value="selectedValue" placeholder="Pilih sel untuk melihat isi lengkap" class="h-9 min-w-0 flex-1 rounded border border-slate-300 bg-white px-3 text-xs text-slate-700 placeholder-slate-400 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" aria-label="Nilai lengkap sel terpilih" />
                    </div>
                </div>

                <div class="relative">
                    <div class="max-h-[70vh] overflow-auto overscroll-contain bg-white transition-opacity dark:bg-slate-900" role="region" aria-label="Spreadsheet data riwayat import" tabindex="0" wire:loading.class="opacity-40" wire:target="search,perPage,setStatusTab,filterByErrorReason,gotoRowPage">
                    <table class="w-max min-w-full border-separate border-spacing-0 text-left font-sans text-xs text-slate-700 dark:text-slate-200">
                        <thead class="sticky top-0 z-20">
                            <tr class="text-center text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                <th class="sticky left-0 z-30 min-w-12 border-b border-r border-slate-300 bg-slate-200 px-2 py-1 dark:border-slate-700 dark:bg-slate-700">⌗</th>
                                @foreach($sourceColumns as $columnIndex => $columnHeader)
                                    <th class="min-w-36 border-b border-r border-slate-300 bg-slate-100 px-3 py-1 dark:border-slate-700 dark:bg-slate-800 {{ $columnIndex === 0 ? 'sticky left-12 z-30' : '' }}">
                                        {{ $excelColLetters($columnIndex + 1) }}
                                    </th>
                                @endforeach
                                <th class="min-w-72 border-b border-r border-indigo-200 bg-indigo-50 px-3 py-1 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/70 dark:text-indigo-300">HASIL IMPORT</th>
                            </tr>
                            <tr class="text-[11px] font-bold text-emerald-950 dark:text-emerald-100">
                                <th class="sticky left-0 z-30 min-w-12 border-b border-r border-slate-300 bg-slate-200 px-2 py-2 text-center font-mono dark:border-slate-700 dark:bg-slate-700">1</th>
                                @foreach($sourceColumns as $columnIndex => $columnHeader)
                                    <th title="{{ $columnHeader }}" class="min-w-36 max-w-80 border-b border-r border-emerald-200 bg-emerald-50 px-3 py-2 text-left dark:border-emerald-950 dark:bg-emerald-950/50 {{ $columnIndex === 0 ? 'sticky left-12 z-30' : '' }}">
                                        {{ $columnHeader !== '' ? $columnHeader : '(Kolom kosong)' }}
                                    </th>
                                @endforeach
                                <th class="min-w-72 border-b border-r border-indigo-200 bg-indigo-50 px-3 py-2 text-left text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950/70 dark:text-indigo-200">Status & tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paginator as $row)
                                @php
                                    $sourceData = is_array($row->source_data) ? $row->source_data : [];
                                    $rowStripe = $loop->even ? 'bg-slate-50 dark:bg-slate-800/30' : 'bg-white dark:bg-slate-900';
                                @endphp
                                <tr class="group">
                                    <th class="sticky left-0 z-10 min-w-12 border-b border-r border-slate-300 px-2 py-2 text-center font-mono text-[10px] font-bold text-slate-500 {{ $rowStripe }} group-hover:bg-blue-50 dark:border-slate-700 dark:text-slate-400 dark:group-hover:bg-blue-950/40">
                                        {{ $row->row_number }}
                                    </th>
                                    @foreach($sourceColumns as $columnIndex => $columnHeader)
                                        @php
                                            $rawCellValue = $sourceData[$columnHeader] ?? null;
                                            $cellValue = is_scalar($rawCellValue) || $rawCellValue === null
                                                ? trim((string) ($rawCellValue ?? ''))
                                                : (json_encode($rawCellValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
                                            $cellAddress = $excelColLetters($columnIndex + 1).$row->row_number;
                                        @endphp
                                        <td
                                            data-cell-address="{{ $cellAddress }}"
                                            data-cell-value="{{ $cellValue }}"
                                            title="{{ $cellValue !== '' ? $cellValue : '(kosong)' }}"
                                            tabindex="0"
                                            x-on:click="selectCell($el)"
                                            x-on:keydown.enter.prevent="selectCell($el)"
                                                x-on:keydown.arrow-right.prevent="moveCell($el, 1)"
                                                x-on:keydown.arrow-left.prevent="moveCell($el, -1)"
                                                x-on:keydown.arrow-down.prevent="moveCell($el, $el.parentElement.querySelectorAll('[data-cell-address]').length)"
                                                x-on:keydown.arrow-up.prevent="moveCell($el, -$el.parentElement.querySelectorAll('[data-cell-address]').length)"
                                            x-bind:class="selectedAddress === $el.dataset.cellAddress ? 'bg-green-50 ring-2 ring-inset ring-green-600 dark:bg-green-950/40' : ''"
                                            class="h-9 min-w-36 max-w-80 cursor-cell overflow-hidden border-b border-r border-slate-200 px-3 py-2 align-middle dark:border-slate-800 {{ $rowStripe }} group-hover:bg-blue-50 dark:group-hover:bg-blue-950/40 {{ $columnIndex === 0 ? 'sticky left-12 z-10' : '' }}"
                                        >
                                            @if($cellValue !== '')
                                                <span class="block truncate">{{ \Illuminate\Support\Str::limit($cellValue, 180) }}</span>
                                            @else
                                                <span class="text-slate-300 dark:text-slate-600">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="min-w-72 border-b border-r border-slate-200 px-3 py-2 align-middle dark:border-slate-800 {{ $rowStripe }} group-hover:bg-blue-50 dark:group-hover:bg-blue-950/40">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($row->status === 'success')
                                                <span class="rounded-md bg-emerald-100 px-2 py-1 text-[10px] font-extrabold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">✓ Berhasil</span>
                                            @elseif($row->status === 'failed')
                                                <span class="rounded-md bg-rose-100 px-2 py-1 text-[10px] font-extrabold text-rose-800 dark:bg-rose-950 dark:text-rose-300">✕ Gagal</span>
                                            @elseif($row->status === 'rolled_back')
                                                <span class="rounded-md bg-purple-100 px-2 py-1 text-[10px] font-extrabold text-purple-800 dark:bg-purple-950 dark:text-purple-300">↩ Di-undo</span>
                                            @else
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ ucfirst((string) $row->status) }}</span>
                                            @endif
                                            @if($row->status === 'success' && $row->submission)
                                                <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400">Submission #{{ $row->submission->id }}</span>
                                            @endif
                                            <div class="ml-auto flex items-center gap-1">
                                                @if($row->status === 'success' && $row->submission)
                                                    <button type="button" wire:click="inspectRow({{ $row->id }}, 'answers')" class="rounded border border-emerald-200 bg-white px-2 py-1 text-[10px] font-bold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300" aria-label="Lihat jawaban tersimpan untuk baris {{ $row->row_number }}">Jawaban</button>
                                                @endif
                                                <button type="button" wire:click="inspectRow({{ $row->id }}, 'excel')" class="rounded border border-slate-300 bg-white px-2 py-1 text-[10px] font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" aria-label="Lihat detail baris {{ $row->row_number }}">Detail</button>
                                            </div>
                                        </div>
                                        @if($row->error_message)
                                            <p class="mt-1 max-w-72 truncate text-[10px] text-rose-700 dark:text-rose-300" title="{{ $row->error_message }}">{{ $row->error_message }}</p>
                                        @elseif($row->submission?->assessmentSession)
                                            <a href="{{ \App\Filament\Resources\AssessmentSessions\AssessmentSessionResource::getUrl('view', ['record' => $row->submission->assessment_session_id]) }}" class="mt-1 inline-flex max-w-72 items-center gap-1 truncate text-[10px] font-semibold text-indigo-700 hover:text-indigo-900 dark:text-indigo-300 dark:hover:text-indigo-200">
                                                🔗 Sesi: {{ $row->submission->assessmentSession->name }} →
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $sourceColumns->count() + 2 }}" class="px-6 py-14 text-center">
                                        <div class="mx-auto flex max-w-md flex-col items-center gap-2">
                                            <span class="grid h-11 w-11 place-items-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-slate-800">⌕</span>
                                            <strong class="text-sm text-slate-800 dark:text-slate-100">
                                                @if($paginator->total() === 0 && $search === '' && $statusTab === 'all' && $errorFilter === '')
                                                    Belum ada baris pada batch ini
                                                @else
                                                    Tidak ada baris yang cocok
                                                @endif
                                            </strong>
                                            <span class="text-xs text-slate-500 dark:text-slate-400">Coba ubah kata kunci atau hapus filter untuk melihat baris lainnya.</span>
                                            <div class="mt-1 flex flex-wrap justify-center gap-2">
                                                @if($search !== '')
                                                    <button type="button" wire:click="$set('search', '')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Hapus pencarian</button>
                                                @endif
                                                @if($errorFilter !== '')
                                                    <button type="button" wire:click="filterByErrorReason('')" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/50">Hapus filter error</button>
                                                @endif
                                                @if($statusTab !== 'all')
                                                    <button type="button" wire:click="setStatusTab('all')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Tampilkan semua status</button>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                    <div wire:loading.flex wire:target="search,perPage,setStatusTab,filterByErrorReason,gotoRowPage" role="status" class="absolute inset-0 z-40 items-center justify-center bg-white/70 backdrop-blur-[1px] dark:bg-slate-950/60">
                        <span class="flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-lg dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-700 dark:border-emerald-900 dark:border-t-emerald-400"></span>
                            Memuat spreadsheet…
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-3 py-2 text-[10px] text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <div class="flex items-center gap-2">
                        <span class="rounded-t-md border border-b-0 border-slate-300 bg-white px-3 py-2 font-bold text-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-emerald-300">▦ Data Import</span>
                        <span>{{ $sourceColumns->count() }} kolom sumber</span>
                    </div>
                    <span x-text="selectedAddress ? selectedAddress + ' · tombol panah untuk pindah sel' : 'Klik sel atau gunakan tombol panah untuk membaca nilai penuh'"></span>
                </div>
            </div>

            {{-- Pagination Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 text-xs dark:border-slate-800 dark:bg-slate-800/40">
                <div class="text-slate-600 dark:text-slate-300">
                    Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}</strong> – <strong>{{ $paginator->lastItem() ?? 0 }}</strong>
                    dari total <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> baris
                    (Halaman <strong>{{ $paginator->currentPage() }}</strong> dari <strong>{{ max(1, $paginator->lastPage()) }}</strong>)
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="gotoRowPage(1)"
                        @disabled($paginator->onFirstPage())
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-bold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        « Awal
                    </button>
                    <button
                        type="button"
                        wire:click="gotoRowPage({{ $paginator->currentPage() - 1 }})"
                        @disabled($paginator->onFirstPage())
                        class="rounded-lg border border-slate-200 bg-white px-3 py-1 font-bold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        ← Sebelumnya
                    </button>
                    <button
                        type="button"
                        wire:click="gotoRowPage({{ $paginator->currentPage() + 1 }})"
                        @disabled(! $paginator->hasMorePages())
                        class="rounded-lg border border-slate-200 bg-white px-3 py-1 font-bold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        Berikutnya →
                    </button>
                    <button
                        type="button"
                        wire:click="gotoRowPage({{ $paginator->lastPage() }})"
                        @disabled(! $paginator->hasMorePages())
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-bold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        Akhir »
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL INSPEKSI DETAIL SELURUH KOLOM BARIS EXCEL & JAWABAN TERSIMPAN --}}
    @if($inspectingRowId && !empty($inspectedRowData))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs" wire:click.self="closeInspectModal">
            <div class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/70">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            Inspeksi Data Sumber Excel & Jawaban · Batch #{{ $record->id }}
                        </span>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                            Baris Excel #{{ $inspectedRowData['row_number'] }}
                            · Status: {{ strtoupper((string) $inspectedRowData['status']) }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        wire:click="closeInspectModal"
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        ×
                    </button>
                </div>

                @if(!empty($inspectedRowData['submission']))
                    <div class="flex items-center gap-2 border-b border-slate-200 bg-white px-6 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                        <button
                            type="button"
                            wire:click="setInspectModalTab('excel')"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $inspectModalTab === 'excel' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                        >
                            📊 Data Sumber Excel ({{ count($inspectedRowData['source_data'] ?? []) }} Kolom)
                        </button>
                        <button
                            type="button"
                            wire:click="setInspectModalTab('answers')"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $inspectModalTab === 'answers' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                        >
                            📋 Jawaban Kuesioner Tersimpan ({{ count($inspectedRowData['submission']['saved_questions'] ?? []) }} Pertanyaan)
                        </button>
                    </div>
                @endif

                <div class="flex-1 space-y-4 overflow-y-auto p-6">
                    @if(!empty($inspectedRowData['error_message']))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-semibold text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200">
                            <strong>Pesan Error / Keterangan:</strong> {{ $inspectedRowData['error_message'] }}
                        </div>
                    @endif

                    @if(!empty($inspectedRowData['submission']))
                        @php $subInfo = $inspectedRowData['submission']; @endphp
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                            <div class="font-extrabold">✓ Data Tersimpan di Database (Submission #{{ $subInfo['id'] }})</div>
                            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                <span>Responden: <strong>{{ $subInfo['respondent_name'] ?: '—' }}</strong></span>
                                <span>Pelaksana: <strong>{{ $subInfo['execution_label'] ?: '—' }}</strong></span>
                                <span>Tanggal Ujian: <strong>{{ $subInfo['assessment_date'] ?: '—' }}</strong></span>
                                <span>Pengawas: <strong>{{ $subInfo['main_proctor_name'] ?: '—' }}</strong></span>
                                <span>Lokasi: <strong>{{ $subInfo['location'] ?: '—' }}</strong></span>
                            </div>
                        </div>
                    @endif

                    @if($inspectModalTab === 'answers' && !empty($inspectedRowData['submission']['saved_questions']))
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800">
                                        <th class="w-14 px-3 py-2.5 text-center">No</th>
                                        <th class="w-6/12 px-4 py-2.5">Butir Pertanyaan Kuesioner</th>
                                        <th class="px-4 py-2.5">Jawaban Tersimpan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach($inspectedRowData['submission']['saved_questions'] as $qIdx => $qItem)
                                        <tr>
                                            <td class="px-3 py-2.5 text-center font-mono font-bold text-slate-400">
                                                {{ $qIdx + 1 }}
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <div class="text-[10px] font-bold uppercase text-indigo-600 dark:text-indigo-400">{{ $qItem['section'] }}</div>
                                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $qItem['question'] }}</div>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                @if($qItem['answer'] !== null && $qItem['answer'] !== '')
                                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 font-mono font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                        {{ $qItem['answer'] }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] italic text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                        Kosong / Tidak Diisi (Nullable)
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800">
                                        <th class="w-16 px-3 py-2.5 text-center">Kolom</th>
                                        <th class="w-5/12 px-4 py-2.5">Header Excel</th>
                                        <th class="px-4 py-2.5">Nilai Sumber pada Baris #{{ $inspectedRowData['row_number'] }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @php $colIdx = 0; @endphp
                                    @forelse($inspectedRowData['source_data'] as $colHeader => $colValue)
                                        @php
                                            $colIdx++;
                                            $strVal = is_scalar($colValue) || $colValue === null ? trim((string) ($colValue ?? '')) : json_encode($colValue, JSON_UNESCAPED_UNICODE);
                                        @endphp
                                        <tr>
                                            <td class="px-3 py-2.5 text-center font-mono text-[11px] font-extrabold text-slate-500 dark:text-slate-400">
                                                {{ $excelColLetters($colIdx) }}
                                            </td>
                                            <td class="px-4 py-2.5 font-semibold text-slate-700 dark:text-slate-300">
                                                {{ $colHeader }}
                                            </td>
                                            <td class="px-4 py-2.5 font-mono text-slate-900 dark:text-slate-100">
                                                @if($strVal !== '')
                                                    {{ $strVal }}
                                                @else
                                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 font-sans text-[11px] italic text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                                        Kosong / Nullable (Tidak Bergeser)
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-6 text-center text-slate-400">
                                                Data sumber tidak tersedia.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-3 dark:border-slate-800 dark:bg-slate-800/70">
                    <button
                        type="button"
                        wire:click="closeInspectModal"
                        class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700 dark:bg-slate-700"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
