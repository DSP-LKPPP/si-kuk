@php
    $record = $getRecord();
    $isView = ($operation ?? '') === 'view';
    $pesertaCount = $record ? $record->submissions()->where('respondent_type', 'peserta')->count() : 0;
    $pelaksanaCount = $record ? $record->submissions()->where('respondent_type', 'pelaksana')->count() : 0;
    $pengawasCount = $record ? $record->submissions()->where('respondent_type', 'pengawas')->count() : 0;
    $issuesCount = $record ? $record->issues()->where('has_issue', true)->count() : 0;
    $participationRate = $record ? $record->participationRate($pesertaCount) : null;
@endphp

<div
    x-data="{
        get title() {
            return $wire.get('data.name') || 'Agenda Pelaksanaan Ujian Baru';
        },
        get code() {
            return $wire.get('data.code') || 'terbentuk-otomatis';
        },
        get mode() {
            return $wire.get('data.delivery_mode') || '';
        },
        get isOnline() {
            return @js(\App\Enums\Assessment\TukType::onlineValues()).includes(this.mode);
        },
        get modeLabel() {
            return @js(\App\Enums\Assessment\TukType::optionsWithLegacy())[this.mode] || 'Jenis TUK belum dipilih';
        },
        get status() {
            return $wire.get('data.status') || 'open';
        },
        get location() {
            if (this.mode === 'online') return 'Ruang Ujian Daring (Online) & BreakoutRoom';
            return $wire.get('data.location') || 'Lokasi TUK belum ditentukan';
        },
        get startsAt() {
            return $wire.get('data.starts_at') || '';
        },
        get endsAt() {
            return $wire.get('data.ends_at') || '';
        },
        get assessmentDate() {
            return $wire.get('data.metadata.assessment_date') || '';
        },
        get scheduleSummary() {
            if (!this.startsAt) {
                if (this.assessmentDate) {
                    const ad = new Date(String(this.assessmentDate).slice(0, 10) + 'T00:00:00');
                    const label = Number.isNaN(ad.getTime())
                        ? String(this.assessmentDate)
                        : ad.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    return `Tanggal Pelaksanaan: ${label} (Waktu mulai/selesai belum diatur)`;
                }
                return 'Tanggal pelaksanaan & waktu mulai–selesai belum diatur (Nullable)';
            }
            const s = new Date(String(this.startsAt).replace(' ', 'T'));
            const e = this.endsAt ? new Date(String(this.endsAt).replace(' ', 'T')) : null;
            if (Number.isNaN(s.getTime())) return String(this.startsAt);
            const fmtDate = (d) => d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
            const fmtTime = (d) => d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });
            if (!e || Number.isNaN(e.getTime())) {
                return `${fmtDate(s)} · ${fmtTime(s)} WIB`;
            }
            const sameDay = s.toDateString() === e.toDateString();
            return sameDay
                ? `${fmtDate(s)} · ${fmtTime(s)} – ${fmtTime(e)} WIB`
                : `${fmtDate(s)} (${fmtTime(s)}) → ${fmtDate(e)} (${fmtTime(e)})`;
        },
        get durationLabel() {
            if (!this.startsAt || !this.endsAt) {
                return this.assessmentDate ? 'Seharian (Dari Tanggal Pelaksanaan)' : 'Waktu mulai/selesai kosong';
            }
            const s = new Date(String(this.startsAt).replace(' ', 'T'));
            const e = new Date(String(this.endsAt).replace(' ', 'T'));
            if (Number.isNaN(s.getTime()) || Number.isNaN(e.getTime()) || e < s) return '—';
            const diffHours = Math.max(1, Math.round((e - s) / 3600000));
            const sDay = new Date(s.getFullYear(), s.getMonth(), s.getDate());
            const eDay = new Date(e.getFullYear(), e.getMonth(), e.getDate());
            const days = Math.round((eDay - sDay) / 86400000) + 1;
            return days === 1 ? `1 Hari (${diffHours} jam)` : `${days} Hari Pelaksanaan`;
        },
        applyQuickSchedule(offsetStartDays, durationDays, startHour = 8, endHour = 16) {
            const now = new Date();
            const s = new Date(now.getFullYear(), now.getMonth(), now.getDate() + offsetStartDays, startHour, 0, 0);
            const e = new Date(now.getFullYear(), now.getMonth(), now.getDate() + offsetStartDays + (durationDays - 1), endHour, 0, 0);
            const fmt = (d) => {
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                const h = String(d.getHours()).padStart(2, '0');
                const min = String(d.getMinutes()).padStart(2, '0');
                return `${y}-${m}-${day} ${h}:${min}:00`;
            };
            $wire.set('data.starts_at', fmt(s));
            $wire.set('data.ends_at', fmt(e));
        }
    }"
    class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
>
    {{-- Top Google Calendar Color Bar --}}
    <div
        :class="{
            'bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-600': status === 'open' && !isOnline,
            'bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-600': status === 'open' && isOnline,
            'bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600': status === 'scheduled',
            'bg-gradient-to-r from-slate-500 via-slate-600 to-slate-700': status === 'closed' || status === 'draft',
            'bg-gradient-to-r from-rose-500 via-red-500 to-rose-600': status === 'cancelled'
        }"
        class="h-2 w-full"
    ></div>

    <div class="p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            {{-- Left: Event Title & Calendar Metadata Chips --}}
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        :class="{
                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300': status === 'open',
                            'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300': status === 'scheduled',
                            'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300': status === 'closed' || status === 'draft',
                            'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300': status === 'cancelled'
                        }"
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold"
                    >
                        <span
                            :class="{
                                'bg-emerald-500': status === 'open',
                                'bg-amber-500': status === 'scheduled',
                                'bg-slate-400': status === 'closed' || status === 'draft',
                                'bg-rose-500': status === 'cancelled'
                            }"
                            class="h-2 w-2 rounded-full"
                        ></span>
                        <span x-text="status === 'open' ? 'Dibuka' : (status === 'scheduled' ? 'Terjadwal' : (status === 'closed' ? 'Ditutup' : (status === 'cancelled' ? 'Dibatalkan' : 'Draft')))"></span>
                    </span>

                    <span
                        :class="isOnline
                            ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300'
                            : 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300'"
                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold"
                    >
                        <x-filament::icon icon="heroicon-m-video-camera" x-show="isOnline" class="h-3.5 w-3.5" />
                        <x-filament::icon icon="heroicon-m-building-office-2" x-show="!isOnline" class="h-3.5 w-3.5" />
                        <span x-text="modeLabel"></span>
                    </span>

                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="'#' + code"></span>
                </div>

                <h2 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-2xl" x-text="title"></h2>

                {{-- Google Calendar Time & Location Strip --}}
                <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-slate-600 dark:text-slate-300">
                    <div class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-100 bg-indigo-50/70 px-3 py-1.5 font-semibold text-indigo-900 dark:border-indigo-900/50 dark:bg-indigo-950/50 dark:text-indigo-200">
                        <x-filament::icon icon="heroicon-o-calendar" class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                        <span x-text="scheduleSummary"></span>
                    </div>

                    <div class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 font-semibold text-slate-700 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-200">
                        <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4 text-slate-500" />
                        <span x-text="durationLabel"></span>
                    </div>

                    <div class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 font-medium text-slate-700 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-300">
                        <x-filament::icon icon="heroicon-o-map-pin" class="h-4 w-4 text-rose-500" />
                        <span x-text="location"></span>
                    </div>
                </div>
            </div>

            {{-- Right: Quick Preset Buttons (on Create/Edit) --}}
            @if(! $isView && ! $record?->isManagedByMetabase())
                <div class="flex flex-col items-start gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40 lg:items-end">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pintasan Waktu (Google Calendar Style)</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            @click="applyQuickSchedule(0, 1, 8, 16)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Hari Ini (08:00–16:00)
                        </button>
                        <button
                            type="button"
                            @click="applyQuickSchedule(1, 1, 8, 16)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Besok (1 Hari)
                        </button>
                        <button
                            type="button"
                            @click="applyQuickSchedule(0, 2, 8, 16)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Rentang 2 Hari
                        </button>
                        <button
                            type="button"
                            @click="applyQuickSchedule(0, 3, 8, 16)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-indigo-400 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Rentang 3 Hari
                        </button>
                    </div>
                </div>
            @endif
        </div>

        {{-- When Record Exists (Edit / View): Quick Summary & Tab Switcher Strip --}}
        @if($record)
            <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:grid-cols-4">
                <button
                    type="button"
                    @click="$wire.set('activeRelationManager', '0')"
                    class="group flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 text-left transition hover:border-indigo-400 hover:bg-indigo-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-indigo-500"
                >
                    <div>
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Respon Peserta</div>
                        <div class="mt-0.5 flex items-baseline gap-1.5">
                            <span class="text-lg font-extrabold text-slate-900 dark:text-white">{{ number_format($pesertaCount, 0, ',', '.') }}</span>
                            @if($participationRate !== null)
                                <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">({{ $participationRate }}%)</span>
                            @endif
                        </div>
                    </div>
                    <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-indigo-600" />
                </button>

                <button
                    type="button"
                    x-show="mode !== 'online'"
                    @click="$wire.set('activeRelationManager', '1')"
                    class="group flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 text-left transition hover:border-emerald-400 hover:bg-emerald-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-emerald-500"
                >
                    <div>
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Respon Penyelenggara</div>
                        <div class="mt-0.5 text-lg font-extrabold text-slate-900 dark:text-white">{{ number_format($pelaksanaCount, 0, ',', '.') }}</div>
                    </div>
                    <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-emerald-600" />
                </button>

                <button
                    type="button"
                    x-show="mode !== 'online'"
                    @click="$wire.set('activeRelationManager', '2')"
                    class="group flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 text-left transition hover:border-amber-400 hover:bg-amber-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-amber-500"
                >
                    <div>
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Respon Pengawas</div>
                        <div class="mt-0.5 text-lg font-extrabold text-slate-900 dark:text-white">{{ number_format($pengawasCount, 0, ',', '.') }}</div>
                    </div>
                    <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-amber-600" />
                </button>

                <button
                    type="button"
                    @click="$wire.set('activeRelationManager', mode === 'online' ? '1' : '3')"
                    class="group flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 text-left transition hover:border-rose-400 hover:bg-rose-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-rose-500"
                >
                    <div>
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Kendala & Penanganan</div>
                        <div class="mt-0.5 text-lg font-extrabold {{ $issuesCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                            {{ number_format($issuesCount, 0, ',', '.') }}
                        </div>
                    </div>
                    <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-rose-600" />
                </button>
            </div>
        @endif
    </div>
</div>
