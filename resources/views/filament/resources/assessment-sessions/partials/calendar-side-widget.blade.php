@php
    $record = $getRecord();
    $isView = ($operation ?? '') === 'view' || ($getRecord()?->isManagedByMetabase() ?? false);

    $otherSessions = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('assessment_sessions')) {
            $otherSessions = \App\Models\AssessmentSession::query()
                ->when($record?->getKey(), fn ($q, $id) => $q->whereKeyNot($id))
                ->whereNotNull('starts_at')
                ->orderByDesc('starts_at')
                ->limit(150)
                ->get(['id', 'name', 'delivery_mode', 'status', 'starts_at', 'ends_at', 'location'])
                ->map(function (\App\Models\AssessmentSession $s): array {
                    $st = \Carbon\Carbon::parse($s->starts_at)->timezone('Asia/Jakarta');
                    $en = $s->ends_at ? \Carbon\Carbon::parse($s->ends_at)->timezone('Asia/Jakarta') : $st->copy()->addHours(4);
                    return [
                        'id' => $s->id,
                        'title' => $s->name,
                        'isOnline' => $s->isOnline(),
                        'modeLabel' => $s->tukLabel(),
                        'status' => $s->status ?: 'open',
                        'startDate' => $st->format('Y-m-d'),
                        'endDate' => $en->format('Y-m-d'),
                        'timeRange' => $st->format('H:i').' – '.$en->format('H:i'),
                        'location' => $s->location ?: 'Lokasi belum diisi',
                        'url' => route('filament.admin.resources.assessment-sessions.edit', ['record' => $s->id]),
                    ];
                })
                ->values()
                ->all();
        }
    } catch (\Throwable) {
        $otherSessions = [];
    }
@endphp

<div
    x-data="{
        isView: @js($isView),
        otherSessions: @js($otherSessions),
        pickTarget: 'start', // 'start' | 'end'
        viewYear: new Date().getFullYear(),
        viewMonth: new Date().getMonth(),
        monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],

        init() {
            this.syncCalendarToStart();
            this.$watch('$wire.data.starts_at', () => this.syncCalendarToStart());
            this.$watch('$wire.data.metadata.assessment_date', () => this.syncCalendarToStart());
        },

        syncCalendarToStart() {
            const raw = $wire.get('data.starts_at') || $wire.get('data.metadata.assessment_date');
            if (!raw) return;
            const d = new Date(String(raw).replace(' ', 'T'));
            if (!Number.isNaN(d.getTime())) {
                this.viewYear = d.getFullYear();
                this.viewMonth = d.getMonth();
            }
        },

        get startDateStr() {
            const raw = $wire.get('data.starts_at') || $wire.get('data.metadata.assessment_date');
            if (!raw) return '';
            return String(raw).slice(0, 10);
        },

        get endDateStr() {
            const raw = $wire.get('data.ends_at');
            if (!raw) return this.startDateStr;
            return String(raw).slice(0, 10);
        },

        get startTimeStr() {
            const raw = String($wire.get('data.starts_at') || '');
            const match = raw.match(/(\d{2}:\d{2})/);
            return match ? match[1] : '08:00';
        },

        get endTimeStr() {
            const raw = String($wire.get('data.ends_at') || '');
            const match = raw.match(/(\d{2}:\d{2})/);
            return match ? match[1] : '16:00';
        },

        get calendarCells() {
            const first = new Date(this.viewYear, this.viewMonth, 1);
            const offset = (first.getDay() + 6) % 7; // Monday = 0
            const start = new Date(this.viewYear, this.viewMonth, 1 - offset);
            const cells = [];

            for (let i = 0; i < 42; i++) {
                const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                const dateStr = `${y}-${m}-${day}`;
                const sDate = this.startDateStr;
                const eDate = this.endDateStr || sDate;

                const isStart = sDate !== '' && dateStr === sDate;
                const isEnd = eDate !== '' && dateStr === eDate;
                const isInRange = sDate !== '' && eDate !== '' && dateStr >= sDate && dateStr <= eDate;
                const othersCount = this.otherSessions.filter((o) => o.startDate <= dateStr && o.endDate >= dateStr).length;

                cells.push({
                    dateStr,
                    day: d.getDate(),
                    inMonth: d.getMonth() === this.viewMonth,
                    isStart,
                    isEnd,
                    isInRange,
                    othersCount,
                });
            }

            return cells;
        },

        get overlappingOtherSessions() {
            const sDate = this.startDateStr;
            const eDate = this.endDateStr || sDate;
            if (!sDate) return this.otherSessions.slice(0, 4);
            return this.otherSessions.filter((o) => o.startDate <= eDate && o.endDate >= sDate);
        },

        changeMonth(delta) {
            const d = new Date(this.viewYear, this.viewMonth + delta, 1);
            this.viewYear = d.getFullYear();
            this.viewMonth = d.getMonth();
        },

        onClickDate(dateStr) {
            if (this.isView) return;

            if (this.pickTarget === 'start' || !this.startDateStr) {
                const newStart = `${dateStr} ${this.startTimeStr}:00`;
                $wire.set('data.starts_at', newStart);
                if (!this.endDateStr || this.endDateStr < dateStr) {
                    $wire.set('data.ends_at', `${dateStr} ${this.endTimeStr}:00`);
                }
                this.pickTarget = 'end';
            } else {
                if (dateStr < this.startDateStr) {
                    $wire.set('data.starts_at', `${dateStr} ${this.startTimeStr}:00`);
                } else {
                    $wire.set('data.ends_at', `${dateStr} ${this.endTimeStr}:00`);
                }
                this.pickTarget = 'start';
            }
        },

        applyTimePreset(startHm, endHm) {
            if (this.isView) return;
            const today = new Date();
            const fallbackDate = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
            const sDate = this.startDateStr || fallbackDate;
            const eDate = this.endDateStr || sDate;
            $wire.set('data.starts_at', `${sDate} ${startHm}:00`);
            $wire.set('data.ends_at', `${eDate} ${endHm}:00`);
        }
    }"
    class="sticky top-20 space-y-4"
>
    {{-- CARD 1: INTERACTIVE GOOGLE CALENDAR MINI PICKER & RANGE PREVIEW --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
            <div class="flex items-center gap-2">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
                </div>
                <div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white">Pratinjau Kalender</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="isView ? 'Visualisasi rentang hari pelaksanaan' : 'Klik tanggal untuk mengatur Mulai / Selesai'"></p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" @click="changeMonth(-1)" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <x-filament::icon icon="heroicon-m-chevron-left" class="h-4 w-4" />
                </button>
                <span class="min-w-[105px] text-center text-xs font-bold text-slate-800 dark:text-slate-200" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
                <button type="button" @click="changeMonth(1)" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4" />
                </button>
            </div>
        </div>

        {{-- Interactive Target Toggle (Mulai vs Selesai) --}}
        <template x-if="!isView">
            <div class="mt-3 grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                <button
                    type="button"
                    @click="pickTarget = 'start'"
                    :class="pickTarget === 'start' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 dark:text-slate-400'"
                    class="rounded-lg px-2 py-1.5 text-[11px] font-bold transition"
                >
                    1. Pilih Tgl Mulai (<span x-text="startDateStr || '—'"></span>)
                </button>
                <button
                    type="button"
                    @click="pickTarget = 'end'"
                    :class="pickTarget === 'end' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 dark:text-slate-400'"
                    class="rounded-lg px-2 py-1.5 text-[11px] font-bold transition"
                >
                    2. Pilih Tgl Selesai (<span x-text="endDateStr || '—'"></span>)
                </button>
            </div>
        </template>

        {{-- Calendar Grid --}}
        <div class="mt-3">
            <div class="grid grid-cols-7 text-center text-[10px] font-bold uppercase text-slate-400">
                <span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span>
            </div>

            <div class="mt-1.5 grid grid-cols-7 gap-y-1 text-center">
                <template x-for="cell in calendarCells" :key="'side-cal-' + cell.dateStr">
                    <button
                        type="button"
                        @click="onClickDate(cell.dateStr)"
                        :disabled="isView"
                        :class="{
                            'bg-indigo-600 text-white font-extrabold rounded-l-lg': cell.isStart && !cell.isEnd,
                            'bg-indigo-600 text-white font-extrabold rounded-r-lg': cell.isEnd && !cell.isStart,
                            'bg-indigo-600 text-white font-extrabold rounded-lg shadow-xs': cell.isStart && cell.isEnd,
                            'bg-indigo-100 text-indigo-900 font-bold dark:bg-indigo-950/80 dark:text-indigo-200': cell.isInRange && !cell.isStart && !cell.isEnd,
                            'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800 rounded-lg': !cell.isInRange && cell.inMonth,
                            'text-slate-300 dark:text-slate-600 rounded-lg': !cell.isInRange && !cell.inMonth
                        }"
                        class="relative flex h-8 w-full flex-col items-center justify-center text-xs transition"
                    >
                        <span x-text="cell.day"></span>
                        <span
                            x-show="cell.othersCount > 0"
                            :class="cell.isStart || cell.isEnd ? 'bg-amber-300' : 'bg-emerald-500'"
                            class="mt-0.5 h-1 w-1 rounded-full"
                            :title="cell.othersCount + ' jadwal lain pada tanggal ini'"
                        ></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Quick Time Slot Presets --}}
        <template x-if="!isView">
            <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                <div class="mb-1.5 flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    <span>Pilih Jam Pelaksanaan</span>
                    <span class="font-mono text-indigo-600 dark:text-indigo-400" x-text="startTimeStr + ' – ' + endTimeStr + ' WIB'"></span>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <button
                        type="button"
                        @click="applyTimePreset('08:00', '16:00')"
                        class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300"
                    >
                        Seharian (08:00 – 16:00)
                    </button>
                    <button
                        type="button"
                        @click="applyTimePreset('08:00', '12:00')"
                        class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300"
                    >
                        Sesi Pagi (08:00 – 12:00)
                    </button>
                    <button
                        type="button"
                        @click="applyTimePreset('13:00', '17:00')"
                        class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300"
                    >
                        Sesi Siang (13:00 – 17:00)
                    </button>
                    <button
                        type="button"
                        @click="applyTimePreset('09:00', '17:00')"
                        class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300"
                    >
                        Reguler (09:00 – 17:00)
                    </button>
                </div>
            </div>
        </template>
    </div>

    {{-- CARD 2: MATRIKS KETERKAITAN 3 FILE (PENGAWAS ↔ PESERTA ↔ PENYELENGGARA) --}}
    @php
        $examRelations = is_array($record?->metadata['exam_relations'] ?? null) ? $record->metadata['exam_relations'] : [];
    @endphp
    @if($record && count($examRelations) > 0)
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                <div class="min-w-0">
                    <h4 class="text-sm font-semibold leading-5 tracking-tight text-slate-900 dark:text-white">Keterkaitan responden</h4>
                    <p class="mt-1 text-xs leading-4 text-slate-500 dark:text-slate-400">Ringkasan responden berdasarkan nama pengawas.</p>
                </div>
                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ count($examRelations) }} grup
                </span>
            </div>

            <div class="mt-3 max-h-64 space-y-2.5 overflow-y-auto pr-1">
                @foreach($examRelations as $rel)
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 text-xs dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 break-words font-semibold text-slate-900 dark:text-white">
                                {{ $rel['proctor_name'] ?? 'Pengawas' }}
                            </span>
                            @if(!empty($rel['is_fully_linked']))
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    Terhubung
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-x-3 gap-y-1.5 border-t border-slate-200/80 pt-2.5 dark:border-slate-700">
                            <span class="inline-flex items-baseline gap-1 text-[11px]">
                                <span class="text-slate-500 dark:text-slate-400">Peserta</span>
                                <strong class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ (int) ($rel['peserta_count'] ?? 0) }}</strong>
                            </span>
                            <span class="inline-flex items-baseline gap-1 text-[11px]">
                                <span class="text-slate-500 dark:text-slate-400">Pengawas</span>
                                <strong class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ (int) ($rel['pengawas_count'] ?? 0) }}</strong>
                            </span>
                            <span class="inline-flex items-baseline gap-1 text-[11px]">
                                <span class="text-slate-500 dark:text-slate-400">Penyelenggara</span>
                                <strong class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ (int) ($rel['pelaksana_count'] ?? 0) }}</strong>
                            </span>
                        </div>

                        @if(!empty($rel['dates']) || !empty($rel['locations']))
                            <dl class="mt-2.5 space-y-1.5 border-t border-slate-200/80 pt-2.5 text-xs leading-4 text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                @if(!empty($rel['dates']))
                                    <div class="flex items-start gap-1.5">
                                        <dt class="shrink-0 font-medium text-slate-500 dark:text-slate-400">Tanggal</dt>
                                        <dd class="min-w-0 break-words">{{ implode(', ', array_slice($rel['dates'], 0, 2)) }}</dd>
                                    </div>
                                @endif
                                @if(!empty($rel['locations']))
                                    <div class="flex items-start gap-1.5">
                                        <dt class="shrink-0 font-medium text-slate-500 dark:text-slate-400">Lokasi</dt>
                                        <dd class="min-w-0 break-words">{{ implode(' · ', array_slice($rel['locations'], 0, 2)) }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- CARD 3: OTHER SCHEDULES ON SELECTED DATE RANGE (CONFLICT / SIBLING INSPECTOR) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-slate-800">
            <div>
                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Agenda Lain di Tanggal Ini</h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pemeriksaan jadwal pelaksanaan bersamaan</p>
            </div>
            <span
                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                x-text="overlappingOtherSessions.length + ' agenda'"
            ></span>
        </div>

        <div class="mt-3 max-h-56 space-y-2 overflow-y-auto pr-1">
            <template x-for="item in overlappingOtherSessions.slice(0, 6)" :key="'other-' + item.id">
                <a
                    :href="item.url"
                    class="block rounded-xl border border-slate-200/80 bg-slate-50/50 p-2.5 text-xs transition hover:border-indigo-300 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-indigo-500"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate font-bold text-slate-800 dark:text-slate-200" x-text="item.title"></span>
                        <span
                            :class="item.isOnline ? 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'"
                            class="flex-shrink-0 rounded px-1.5 py-0.5 text-[9px] font-bold"
                            x-text="item.modeLabel"
                        ></span>
                    </div>
                    <div class="mt-1 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                        <span x-text="item.startDate + ' (' + item.timeRange + ')'"></span>
                        <span class="truncate max-w-[120px]" x-text="item.location"></span>
                    </div>
                </a>
            </template>

            <div x-show="overlappingOtherSessions.length === 0" class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400 dark:border-slate-800">
                Tidak ada jadwal pelaksanaan lain yang beririsan dengan tanggal ini.
            </div>
        </div>
    </div>
</div>
