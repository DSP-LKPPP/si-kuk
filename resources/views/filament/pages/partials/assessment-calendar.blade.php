@once
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@calendarjs/ce/dist/style.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/lemonadejs/dist/lemonade.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/@calendarjs/ce/dist/index.min.js" defer></script>
@endonce

<div
    x-data="kukAssessmentCalendar({
        events: @js($calendarEvents ?? []),
        questionnaireTypes: @js($questionnaireTypes ?? []),
        questionnaireLevels: @js($questionnaireLevels ?? []),
        initialDate: @js($initialCalendarDate ?? now('Asia/Jakarta')->format('Y-m-d')),
        todayDate: @js($todayDate ?? now('Asia/Jakarta')->format('Y-m-d')),
    })"
    x-init="initCalendar()"
    class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
>
    {{-- TOP GOOGLE CALENDAR STYLE TOOLBAR --}}
    <div class="border-b border-slate-200/80 bg-slate-50/70 px-4 py-3.5 dark:border-slate-800 dark:bg-slate-900/80">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            {{-- Left: Title + Today + Prev/Next + Current Period Label --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-2 pr-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm shadow-indigo-500/30">
                        <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" />
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Kalender Pelaksanaan Ujian</h2>
                            <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300" x-text="filteredEvents.length + ' jadwal'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Jadwal pelaksanaan berdasarkan Tanggal Pelaksanaan & Waktu Mulai–Selesai</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="goToToday()"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Hari Ini
                    </button>

                    <button
                        type="button"
                        x-show="events.length > 0"
                        @click="jumpToLatestEvent()"
                        title="Lompat ke jadwal pelaksanaan terbaru"
                        class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50/80 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-900/60 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-900/60"
                    >
                        <x-filament::icon icon="heroicon-m-sparkles" class="h-3.5 w-3.5" />
                        <span>Jadwal Terbaru</span>
                    </button>

                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
                        <button
                            type="button"
                            @click="navigate(-1)"
                            class="rounded-md p-1 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700"
                            title="Sebelumnya"
                        >
                            <x-filament::icon icon="heroicon-m-chevron-left" class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="navigate(1)"
                            class="rounded-md p-1 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700"
                            title="Berikutnya"
                        >
                            <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4" />
                        </button>
                    </div>

                    <h3 class="min-w-[150px] pl-1 text-sm font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-base" x-text="headerPeriodLabel"></h3>
                </div>
            </div>

            {{-- Right: View Mode Switcher (Bulan / Minggu / Hari / Agenda) --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    <button
                        type="button"
                        @click="viewMode = 'month'"
                        :class="viewMode === 'month' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                    >
                        Bulan
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'week'"
                        :class="viewMode === 'week' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                    >
                        Minggu
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'day'"
                        :class="viewMode === 'day' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                    >
                        Hari
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'agenda'"
                        :class="viewMode === 'agenda' ? 'bg-white text-indigo-600 shadow-2xs dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                    >
                        Agenda
                    </button>
                </div>
            </div>
        </div>

        {{-- FILTER BAR: PENCARIAN, MODE (DARING/LURING), JENIS KUESIONER, LEVEL KUESIONER, STATUS --}}
        <div
            class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3 dark:border-slate-800"
            @click.outside="filtersOpen = false"
        >
            {{-- Search input --}}
            <div class="relative min-w-0 flex-1 sm:min-w-[200px]">
                <x-filament::icon icon="heroicon-m-magnifying-glass" class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" />
                <input
                    type="search"
                    x-model.debounce.150ms="searchQuery"
                    placeholder="Cari pelaksana / lokasi TUK / pengawas..."
                    class="w-full rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>

            <button
                type="button"
                @click="filtersOpen = !filtersOpen"
                :aria-expanded="filtersOpen"
                :aria-label="filtersOpen ? 'Sembunyikan filter kalender' : 'Tampilkan filter kalender'"
                aria-controls="assessment-calendar-filter-options"
                class="relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border transition focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:hidden"
                :class="filtersOpen || hasActiveFilters
                    ? 'border-indigo-300 bg-indigo-50 text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300'
                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'"
            >
                <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" />
                <span
                    x-show="hasActiveFilters"
                    aria-hidden="true"
                    class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-rose-500 dark:border-slate-900"
                ></span>
            </button>

            <div
                id="assessment-calendar-filter-options"
                x-cloak
                class="w-full gap-2 sm:contents"
                :class="filtersOpen ? 'grid sm:contents' : 'hidden sm:contents'"
            >
                {{-- Filter Jenis TUK --}}
                <select
                    x-model="modeFilter"
                    aria-label="Filter Jenis TUK"
                    class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:w-auto"
                >
                    <option value="all">Semua Jenis TUK</option>
                    @foreach (\App\Enums\Assessment\TukType::optionsWithLegacy() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Filter Jenis Kuesioner --}}
                <select
                    x-model="typeFilter"
                    aria-label="Filter Jenis Kuesioner"
                    class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:w-auto"
                >
                    <option value="all">Semua Jenis Kuesioner</option>
                    <template x-for="qt in questionnaireTypes" :key="'qt-' + qt.id">
                        <option :value="String(qt.id)" x-text="qt.name"></option>
                    </template>
                </select>

                {{-- Filter Level Kuesioner --}}
                <select
                    x-model="levelFilter"
                    aria-label="Filter Level Kuesioner"
                    class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:w-auto"
                >
                    <option value="all">Semua Level Kuesioner</option>
                    <template x-for="ql in questionnaireLevels" :key="'ql-' + ql.id">
                        <option :value="String(ql.id)" x-text="ql.name"></option>
                    </template>
                </select>

                {{-- Filter Status & Kendala --}}
                <select
                    x-model="statusFilter"
                    aria-label="Filter Status Agenda"
                    class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:w-auto"
                >
                    <option value="all">Semua Status</option>
                    <option value="open">Dibuka</option>
                    <option value="scheduled">Terjadwal</option>
                    <option value="closed">Selesai / Ditutup</option>
                    <option value="has_issue">Ada Kendala</option>
                </select>

                {{-- Reset Filter Button --}}
                <button
                    type="button"
                    x-show="hasActiveFilters"
                    @click="resetFilters()"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/50 dark:text-rose-300"
                >
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-3.5 w-3.5" />
                    <span>Reset Filter</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MAIN WORKSPACE: LEFT MINI SIDEBAR + RIGHT MAIN CALENDAR VIEW --}}
    <div class="grid grid-cols-1 lg:grid-cols-12">
        {{-- LEFT SIDEBAR: MINI CALENDAR + LEGEND + SELECTED DAY SUMMARY --}}
        <div class="order-2 border-b border-slate-200/80 bg-slate-50/40 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:p-4 lg:order-1 lg:col-span-3 lg:border-b-0 lg:border-r">
            @if($isAdmin || $isSuperAdmin)
                <a
                    href="{{ route('filament.admin.resources.assessment-sessions.create') }}"
                    class="mb-4 flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2.5 text-xs font-bold text-white shadow-sm shadow-indigo-500/20 transition hover:bg-indigo-500"
                >
                    <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4" />
                    <span>Tambah Jadwal Pelaksanaan</span>
                </a>
            @endif

            {{-- MINI MONTH NAVIGATOR --}}
            <div class="rounded-xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200" x-text="miniMonthLabel"></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="changeMonth(-1)" class="rounded p-1 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <x-filament::icon icon="heroicon-m-chevron-left" class="h-3.5 w-3.5" />
                        </button>
                        <button type="button" @click="changeMonth(1)" class="rounded p-1 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <x-filament::icon icon="heroicon-m-chevron-right" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 text-center text-[10px] font-bold text-slate-400">
                    <span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span>
                </div>

                <div class="mt-1 grid grid-cols-7 gap-0.5 text-center">
                    <template x-for="cell in miniCalendarCells" :key="cell.dateStr">
                        <button
                            type="button"
                            @click="selectDate(cell.dateStr)"
                            :class="{
                                'bg-indigo-600 text-white font-bold shadow-2xs': cell.dateStr === selectedDate,
                                'ring-1 ring-indigo-500 font-bold text-indigo-600 dark:text-indigo-400': cell.dateStr === todayDate && cell.dateStr !== selectedDate,
                                'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800': cell.inMonth && cell.dateStr !== selectedDate,
                                'text-slate-300 dark:text-slate-600': !cell.inMonth && cell.dateStr !== selectedDate
                            }"
                            class="relative flex h-7 w-full flex-col items-center justify-center rounded-md text-[11px] transition"
                        >
                            <span x-text="cell.day"></span>
                            <span
                                x-show="cell.eventCount > 0"
                                :class="cell.dateStr === selectedDate ? 'bg-white' : (cell.hasIssue ? 'bg-rose-500' : 'bg-indigo-500')"
                                class="mt-0.5 h-1 w-1 rounded-full"
                            ></span>
                        </button>
                    </template>
                </div>

                {{-- Optional CalendarJS container synced with selectedDate --}}
                <div x-ref="calendarJsMount" class="hidden"></div>
            </div>

            {{-- LEGEND & STATS IN CURRENT MONTH --}}
            <div class="mt-4 space-y-2.5 rounded-xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Keterangan Warna</span>
                    <span class="text-[11px] font-semibold text-slate-500" x-text="monthEventsSummary.total + ' sesi bulan ini'"></span>
                </div>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>
                            <span>TUK Mandiri</span>
                        </span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="monthEventsSummary.mandiri"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-violet-500"></span>
                            <span>TUK Sewaktu Terpusat</span>
                        </span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="monthEventsSummary.terpusat"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-sky-500"></span>
                            <span>TUK Sewaktu Tersebar</span>
                        </span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="monthEventsSummary.tersebar"></span>
                    </div>
                    <div x-show="monthEventsSummary.legacy > 0" class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-slate-400"></span>
                            <span>Data lama</span>
                        </span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="monthEventsSummary.legacy"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span>
                            <span>Terjadwal / Akan Datang</span>
                        </span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="monthEventsSummary.scheduled"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span class="h-2.5 w-2.5 rounded-sm bg-rose-500"></span>
                            <span>Terdapat Laporan Kendala</span>
                        </span>
                        <span class="font-bold text-rose-600 dark:text-rose-400" x-text="monthEventsSummary.issues"></span>
                    </div>
                </div>
            </div>

            {{-- SELECTED DATE AGENDA PREVIEW --}}
            <div class="mt-4">
                <div class="mb-2 flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200" x-text="'Agenda ' + selectedDateFormatted"></h4>
                    <span class="rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300" x-text="selectedDateEvents.length + ' sesi'"></span>
                </div>

                <div class="max-h-64 space-y-2 overflow-y-auto pr-1">
                    <template x-for="ev in selectedDateEvents" :key="'side-' + ev.id">
                        <button
                            type="button"
                            @click="openEventModal(ev)"
                            class="group block w-full rounded-xl border border-slate-200/90 bg-white p-2.5 text-left shadow-2xs transition hover:border-indigo-400 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span class="line-clamp-1 text-xs font-bold text-slate-900 group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400" x-text="ev.title"></span>
                                <span
                                    class="h-2 w-2 flex-shrink-0 rounded-full mt-1"
                                    :class="eventDotClass(ev)"
                                ></span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                <span x-text="ev.startTime + ' – ' + ev.endTime"></span>
                                <span>·</span>
                                <span class="truncate" x-text="ev.location"></span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between text-[10px]">
                                <span class="font-semibold text-indigo-600 dark:text-indigo-400" x-text="ev.pesertaCount + ' peserta mengisi'"></span>
                                <template x-if="ev.issuesCount > 0">
                                    <span class="rounded bg-rose-50 px-1.5 py-0.5 font-bold text-rose-600 dark:bg-rose-950/60 dark:text-rose-300" x-text="ev.issuesCount + ' kendala'"></span>
                                </template>
                            </div>
                        </button>
                    </template>

                    <div x-show="selectedDateEvents.length === 0" class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400 dark:border-slate-800">
                        Tidak ada jadwal pelaksanaan pada tanggal ini.
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT MAIN CALENDAR CANVAS --}}
        <div class="order-1 min-w-0 p-2 sm:p-4 lg:order-2 lg:col-span-9">
            {{-- 1. MONTH VIEW (GOOGLE CALENDAR MULTI-DAY GRID) --}}
            <div x-show="viewMode === 'month'">
                <div class="hidden grid-cols-7 border-b border-slate-200 pb-2 text-center text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:text-slate-400 sm:grid">
                    <div>Senin</div>
                    <div>Selasa</div>
                    <div>Rabu</div>
                    <div>Kamis</div>
                    <div>Jumat</div>
                    <div>Sabtu</div>
                    <div>Minggu</div>
                </div>

                <div class="grid grid-cols-7 border-b border-slate-200 pb-2 text-center text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:text-slate-400 sm:hidden">
                    <div>Sen</div>
                    <div>Sel</div>
                    <div>Rab</div>
                    <div>Kam</div>
                    <div>Jum</div>
                    <div>Sab</div>
                    <div>Min</div>
                </div>

                <div class="grid grid-cols-7 border-l border-t border-slate-200 dark:border-slate-800">
                    <template x-for="cell in monthGridCells" :key="'month-' + cell.dateStr">
                        <div
                            @click="selectDate(cell.dateStr); if (window.matchMedia('(max-width: 639px)').matches) viewMode = 'day'"
                            :class="{
                                'bg-white dark:bg-slate-900': cell.inMonth && cell.dateStr !== selectedDate,
                                'bg-slate-50/60 dark:bg-slate-950/40': !cell.inMonth && cell.dateStr !== selectedDate,
                                'bg-indigo-50/40 dark:bg-indigo-950/25': cell.dateStr === selectedDate
                            }"
                            class="min-h-[58px] cursor-pointer border-b border-r border-slate-200 p-0.5 transition hover:bg-slate-50/80 dark:border-slate-800 dark:hover:bg-slate-800/40 sm:min-h-[116px] sm:p-1.5"
                        >
                            {{-- Day Header --}}
                            <div class="mb-1 flex items-center justify-between">
                                <span
                                    :class="{
                                        'bg-indigo-600 text-white font-bold shadow-2xs': cell.dateStr === todayDate,
                                        'font-bold text-slate-900 dark:text-white': cell.inMonth && cell.dateStr !== todayDate,
                                        'text-slate-400 dark:text-slate-600': !cell.inMonth && cell.dateStr !== todayDate
                                    }"
                                    class="inline-flex h-6 min-w-6 items-center justify-center rounded-full px-1 text-[11px] sm:px-1.5 sm:text-xs"
                                    x-text="cell.day === 1 ? cell.day + ' ' + cell.shortMonth : cell.day"
                                ></span>

                                <span
                                    x-show="cell.events.length > 0"
                                    class="hidden text-[10px] font-semibold text-slate-400 sm:inline"
                                    x-text="cell.events.length + ' sesi'"
                                ></span>
                            </div>

                            <div class="flex min-h-2 items-center gap-0.5 sm:hidden">
                                <template x-for="ev in cell.events.slice(0, 3)" :key="cell.dateStr + '-dot-' + ev.id">
                                    <span :class="eventDotClass(ev)" class="h-1.5 w-1.5 rounded-full"></span>
                                </template>
                                <span
                                    x-show="cell.eventCount > 3"
                                    class="text-[9px] font-bold leading-none text-slate-500 dark:text-slate-400"
                                    x-text="'+' + (cell.eventCount - 3)"
                                ></span>
                            </div>

                            {{-- Event Bars (Mulai - Selesai) --}}
                            <div class="hidden space-y-1 sm:block">
                                <template x-for="ev in cell.events.slice(0, 3)" :key="cell.dateStr + '-ev-' + ev.id">
                                    <button
                                        type="button"
                                        @click.stop="openEventModal(ev)"
                                        :class="[
                                            eventPillClass(ev),
                                            ev.startDate === cell.dateStr && ev.endDate === cell.dateStr ? 'rounded-md' : '',
                                            ev.startDate === cell.dateStr && ev.endDate !== cell.dateStr ? 'rounded-l-md rounded-r-none border-r-0' : '',
                                            ev.startDate !== cell.dateStr && ev.endDate === cell.dateStr ? 'rounded-r-md rounded-l-none border-l-0' : '',
                                            ev.startDate !== cell.dateStr && ev.endDate !== cell.dateStr ? 'rounded-none border-x-0' : ''
                                        ]"
                                        class="group flex w-full items-center justify-between gap-1 border px-1.5 py-0.5 text-left text-[11px] font-semibold leading-tight transition hover:brightness-95"
                                        :title="ev.title + ' (' + ev.dateRangeFormatted + ')'"
                                    >
                                        <span class="truncate">
                                            <span x-show="ev.startDate === cell.dateStr" class="mr-1 font-mono text-[10px] opacity-85" x-text="ev.startTime"></span>
                                            <span x-text="ev.title"></span>
                                        </span>
                                        <span x-show="ev.issuesCount > 0" class="ml-0.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-rose-500" title="Ada kendala"></span>
                                    </button>
                                </template>

                                <button
                                    type="button"
                                    x-show="cell.events.length > 3"
                                    @click.stop="selectDate(cell.dateStr); viewMode = 'day'"
                                    class="w-full rounded px-1.5 py-0.5 text-left text-[10px] font-bold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-950/50"
                                    x-text="'+' + (cell.events.length - 3) + ' jadwal lainnya'"
                                ></button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- 2. WEEK SCHEDULE VIEW (GOOGLE CALENDAR / CALENDARJS SCHEDULE) --}}
            <div x-show="viewMode === 'week'" x-cloak class="-mx-2 overflow-x-auto px-2 sm:mx-0 sm:px-0">
                <div class="min-w-[760px] lg:min-w-0">
                {{-- Week Days Header --}}
                <div class="grid grid-cols-8 border-b border-slate-200 pb-2 dark:border-slate-800">
                    <div class="pr-2 text-right text-[10px] font-bold uppercase text-slate-400">WIB</div>
                    <template x-for="dayCol in weekDays" :key="'wh-' + dayCol.dateStr">
                        <button
                            type="button"
                            @click="selectDate(dayCol.dateStr)"
                            class="flex flex-col items-center rounded-lg py-1 transition hover:bg-slate-50 dark:hover:bg-slate-800"
                        >
                            <span class="text-[10px] font-bold uppercase text-slate-400" x-text="dayCol.dayNameShort"></span>
                            <span
                                :class="dayCol.dateStr === todayDate ? 'bg-indigo-600 text-white' : (dayCol.dateStr === selectedDate ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-800 dark:text-slate-200')"
                                class="mt-0.5 flex h-7 w-7 items-center justify-center rounded-full text-xs font-extrabold"
                                x-text="dayCol.dayNum"
                            ></span>
                        </button>
                    </template>
                </div>

                {{-- Multi-day / All-day Row --}}
                <div class="grid grid-cols-8 border-b border-slate-200 bg-slate-50/50 py-2 dark:border-slate-800 dark:bg-slate-900/50">
                    <div class="pr-2 text-right text-[10px] font-semibold text-slate-400">Multi-hari</div>
                    <template x-for="dayCol in weekDays" :key="'wm-' + dayCol.dateStr">
                        <div class="space-y-1 border-l border-slate-200/70 px-1 dark:border-slate-800">
                            <template x-for="ev in dayCol.multiDayEvents" :key="'wme-' + dayCol.dateStr + '-' + ev.id">
                                <button
                                    type="button"
                                    @click="openEventModal(ev)"
                                    :class="eventPillClass(ev)"
                                    class="block w-full truncate rounded border px-1.5 py-0.5 text-left text-[10px] font-bold"
                                    x-text="ev.title"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Hourly Slots Grid (07:00 - 20:00) --}}
                <div class="max-h-[520px] overflow-y-auto">
                    <template x-for="hour in scheduleHours" :key="'hr-' + hour">
                        <div class="grid min-h-[54px] grid-cols-8 border-b border-slate-100 dark:border-slate-800/70">
                            <div class="pr-2 pt-1 text-right font-mono text-[10px] text-slate-400" x-text="String(hour).padStart(2, '0') + ':00'"></div>
                            <template x-for="dayCol in weekDays" :key="'wc-' + dayCol.dateStr + '-' + hour">
                                <div class="space-y-1 border-l border-slate-100 p-1 dark:border-slate-800/70">
                                    <template x-for="ev in eventsForDayAndHour(dayCol.dateStr, hour)" :key="'wev-' + dayCol.dateStr + '-' + hour + '-' + ev.id">
                                        <button
                                            type="button"
                                            @click="openEventModal(ev)"
                                            :class="eventPillClass(ev)"
                                            class="block w-full rounded-md border p-1.5 text-left text-[11px] shadow-2xs transition hover:brightness-95"
                                        >
                                            <div class="font-mono text-[10px] font-bold" x-text="ev.startTime + ' – ' + ev.endTime"></div>
                                            <div class="truncate font-bold" x-text="ev.title"></div>
                                            <div class="truncate text-[10px] opacity-80" x-text="ev.location"></div>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
                </div>
            </div>

            {{-- 3. DAY VIEW (FOCUSED DAILY TIMELINE) --}}
            <div x-show="viewMode === 'day'" x-cloak class="space-y-4">
                <div class="flex flex-col gap-2 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Jadwal Harian</span>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="selectedDateFormatted"></h3>
                    </div>
                    <span class="rounded-lg bg-white px-3 py-1 text-xs font-bold text-slate-700 shadow-2xs dark:bg-slate-900 dark:text-slate-200" x-text="selectedDateEvents.length + ' Pelaksanaan Aktif'"></span>
                </div>

                <div class="space-y-3">
                    <template x-for="ev in selectedDateEvents" :key="'day-' + ev.id">
                        <div class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span :class="eventPillClass(ev)" class="rounded-md border px-2 py-0.5 text-[10px] font-bold" x-text="ev.deliveryModeLabel"></span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300" x-text="ev.statusLabel"></span>
                                    <span class="font-mono text-xs font-semibold text-slate-500" x-text="ev.dateRangeFormatted"></span>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white" x-text="ev.title"></h4>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                    <span x-text="'Lokasi: ' + ev.location"></span>
                                    <span>·</span>
                                    <span x-text="'Respon Peserta: ' + ev.pesertaCount"></span>
                                    <template x-if="ev.issuesCount > 0">
                                        <span class="font-bold text-rose-600 dark:text-rose-400" x-text="'⚠ ' + ev.issuesCount + ' Kendala'"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="flex flex-shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    @click="openEventModal(ev)"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    Detail
                                </button>
                                <a
                                    :href="ev.editUrl"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-500"
                                >
                                    Kelola Sesi
                                </a>
                            </div>
                        </div>
                    </template>

                    <div x-show="selectedDateEvents.length === 0" class="rounded-xl border border-dashed border-slate-200 py-12 text-center text-xs text-slate-400 dark:border-slate-800">
                        Tidak ada sesi pelaksanaan ujian pada tanggal <span class="font-semibold" x-text="selectedDateFormatted"></span>.
                    </div>
                </div>
            </div>

            {{-- 4. AGENDA / TIMELINE VIEW (CALENDARJS TIMELINE STYLE) --}}
            <div x-show="viewMode === 'agenda'" x-cloak class="space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300" x-text="'Daftar Agenda Bulan ' + headerPeriodLabel"></span>
                    <span class="text-xs text-slate-500" x-text="currentMonthEventsList.length + ' jadwal ditemukan'"></span>
                </div>

                <div class="max-h-[540px] space-y-2.5 overflow-y-auto pr-1">
                    <template x-for="ev in currentMonthEventsList" :key="'ag-' + ev.id">
                        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                            <div class="flex items-start gap-3">
                                <div class="flex h-12 w-14 flex-shrink-0 flex-col items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50/70 text-indigo-700 dark:border-indigo-900/50 dark:bg-indigo-950/60 dark:text-indigo-300">
                                    <span class="text-[10px] font-bold uppercase" x-text="formatShortMonth(ev.startDate)"></span>
                                    <span class="text-base font-extrabold leading-none" x-text="ev.startDate.split('-')[2]"></span>
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span :class="eventPillClass(ev)" class="rounded border px-1.5 py-0.5 text-[10px] font-bold" x-text="ev.deliveryModeLabel"></span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="ev.statusLabel"></span>
                                        <span class="text-[11px] font-medium text-slate-500" x-text="ev.dateRangeFormatted"></span>
                                    </div>
                                    <h4 class="truncate text-sm font-bold text-slate-900 dark:text-white" x-text="ev.title"></h4>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                        <span x-text="ev.location"></span>
                                        <span>·</span>
                                        <span x-text="'Peserta: ' + ev.pesertaCount + (ev.participationRate !== null ? ' (' + ev.participationRate + '%)' : '')"></span>
                                        <template x-if="ev.deliveryMode !== 'online'">
                                            <span x-text="'Pengawas: ' + ev.pengawasCount + ' · Penyelenggara: ' + ev.pelaksanaCount"></span>
                                        </template>
                                        <template x-if="ev.issuesCount > 0">
                                            <span class="font-bold text-rose-600 dark:text-rose-400" x-text="ev.issuesCount + ' kendala'"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    @click="openEventModal(ev)"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Ringkasan Cepat
                                </button>
                                <a
                                    :href="ev.editUrl"
                                    class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-indigo-500"
                                >
                                    Buka Detail
                                </a>
                            </div>
                        </div>
                    </template>

                    <div x-show="currentMonthEventsList.length === 0" class="rounded-xl border border-dashed border-slate-200 py-12 text-center text-xs text-slate-400 dark:border-slate-800">
                        Belum ada jadwal pelaksanaan ujian pada bulan ini.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- GOOGLE CALENDAR STYLE EVENT POPOVER / MODAL --}}
    <div
        x-show="activeEvent !== null"
        x-cloak
        @keydown.escape.window="activeEvent = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs"
    >
        <div
            @click.outside="activeEvent = null"
            class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
        >
            <template x-if="activeEvent">
                <div>
                    {{-- Modal Header --}}
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span :class="eventPillClass(activeEvent)" class="rounded-md border px-2 py-0.5 text-[10px] font-bold" x-text="activeEvent.deliveryModeLabel"></span>
                                <span class="rounded-md bg-slate-200/80 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200" x-text="activeEvent.statusLabel"></span>
                                <span class="text-[11px] font-semibold text-slate-500" x-text="activeEvent.level"></span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="activeEvent.title"></h3>
                            <p class="font-mono text-[11px] text-slate-400" x-text="'Kode: ' + activeEvent.code"></p>
                        </div>
                        <button
                            type="button"
                            @click="activeEvent = null"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/60 hover:text-slate-600 dark:hover:bg-slate-800"
                        >
                            <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                        </button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="space-y-4 p-5 text-xs">
                        {{-- Waktu Mulai - Selesai --}}
                        <div class="flex items-start gap-3 rounded-xl bg-indigo-50/60 p-3 dark:bg-indigo-950/40">
                            <x-filament::icon icon="heroicon-o-clock" class="mt-0.5 h-4 w-4 flex-shrink-0 text-indigo-600 dark:text-indigo-400" />
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white">Jadwal Mulai – Selesai Pelaksanaan</div>
                                <div class="mt-0.5 text-slate-600 dark:text-slate-300" x-text="activeEvent.dateRangeFormatted"></div>
                                <div class="mt-0.5 text-[11px] text-indigo-600 dark:text-indigo-400" x-text="'Durasi: ' + activeEvent.durationDays + ' hari'"></div>
                            </div>
                        </div>

                        {{-- Lokasi & Pengawas --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200/80 p-3 dark:border-slate-800">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Lokasi Pelaksanaan / TUK</div>
                                <div class="mt-1 font-semibold text-slate-800 dark:text-slate-200" x-text="activeEvent.location"></div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 p-3 dark:border-slate-800">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Partisipasi & Kehadiran</div>
                                <div class="mt-1 font-semibold text-slate-800 dark:text-slate-200">
                                    Terdaftar: <span x-text="activeEvent.registered ?? '—'"></span> ·
                                    Hadir: <span x-text="activeEvent.present ?? '—'"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Statistik Kuesioner & Kendala --}}
                        <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
                            <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/70">
                                <div class="text-[10px] text-slate-400">Peserta</div>
                                <div class="mt-0.5 text-sm font-extrabold text-indigo-600 dark:text-indigo-400" x-text="activeEvent.pesertaCount"></div>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/70">
                                <div class="text-[10px] text-slate-400">Penyelenggara</div>
                                <div class="mt-0.5 text-sm font-extrabold text-emerald-600 dark:text-emerald-400" x-text="activeEvent.deliveryMode === 'online' ? '—' : activeEvent.pelaksanaCount"></div>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/70">
                                <div class="text-[10px] text-slate-400">Pengawas</div>
                                <div class="mt-0.5 text-sm font-extrabold text-amber-600 dark:text-amber-400" x-text="activeEvent.deliveryMode === 'online' ? '—' : activeEvent.pengawasCount"></div>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/70">
                                <div class="text-[10px] text-slate-400">Kendala</div>
                                <div class="mt-0.5 text-sm font-extrabold" :class="activeEvent.issuesCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-300'" x-text="activeEvent.issuesCount"></div>
                            </div>
                        </div>

                        {{-- Shortcut ke Tab Atas pada EditAssessmentSession --}}
                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <a
                                :href="activeEvent.pesertaUrl"
                                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                Tab Peserta
                            </a>
                            <a
                                :href="activeEvent.issuesUrl"
                                class="rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/50 dark:text-rose-300"
                            >
                                Tab Kendala & Penanganan
                            </a>
                            <a
                                :href="activeEvent.editUrl"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-indigo-500"
                            >
                                <span>Buka Ringkasan</span>
                                <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('kukAssessmentCalendar', (config) => ({
                events: Array.isArray(config.events) ? config.events : [],
                questionnaireTypes: Array.isArray(config.questionnaireTypes) ? config.questionnaireTypes : [],
                questionnaireLevels: Array.isArray(config.questionnaireLevels) ? config.questionnaireLevels : [],
                todayDate: config.todayDate,
                selectedDate: config.initialDate || config.todayDate,
                currentYear: 2026,
                currentMonth: 0, // 0-11
                viewMode: 'month',
                searchQuery: '',
                filtersOpen: false,
                modeFilter: 'all',
                typeFilter: 'all',
                levelFilter: 'all',
                statusFilter: 'all',
                activeEvent: null,
                scheduleHours: [7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20],
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                dayNamesShort: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                dayNamesFull: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],

                initCalendar() {
                    this.syncMonthFromDate(this.selectedDate);

                    if (typeof window.calendarjs !== 'undefined' && this.$refs.calendarJsMount) {
                        try {
                            window.calendarjs.Calendar(this.$refs.calendarJsMount, {
                                type: 'inline',
                                value: this.selectedDate,
                                onchange: (_, val) => {
                                    if (val) {
                                        this.selectDate(String(val).slice(0, 10));
                                    }
                                },
                            });
                        } catch (_) {}
                    }
                },

                syncMonthFromDate(dateStr) {
                    const parts = String(dateStr || this.todayDate).split('-').map(Number);
                    if (parts.length === 3 && !Number.isNaN(parts[0]) && !Number.isNaN(parts[1])) {
                        this.currentYear = parts[0];
                        this.currentMonth = parts[1] - 1;
                    }
                },

                get hasActiveFilters() {
                    return this.searchQuery.trim() !== ''
                        || this.modeFilter !== 'all'
                        || this.typeFilter !== 'all'
                        || this.levelFilter !== 'all'
                        || this.statusFilter !== 'all';
                },

                resetFilters() {
                    this.searchQuery = '';
                    this.modeFilter = 'all';
                    this.typeFilter = 'all';
                    this.levelFilter = 'all';
                    this.statusFilter = 'all';
                },

                get filteredEvents() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.events.filter((ev) => {
                        if (this.modeFilter !== 'all' && ev.deliveryMode !== this.modeFilter) {
                            return false;
                        }
                        if (this.typeFilter !== 'all' && String(ev.typeId || '') !== String(this.typeFilter)) {
                            return false;
                        }
                        if (this.levelFilter !== 'all' && String(ev.levelId || '') !== String(this.levelFilter)) {
                            return false;
                        }
                        if (this.statusFilter === 'has_issue') {
                            if ((ev.issuesCount || 0) <= 0) return false;
                        } else if (this.statusFilter !== 'all' && ev.status !== this.statusFilter) {
                            return false;
                        }
                        if (q !== '') {
                            const hay = `${ev.title} ${ev.code} ${ev.location} ${ev.type || ''} ${ev.level || ''} ${(ev.proctors || []).join(' ')}`.toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                get headerPeriodLabel() {
                    if (this.viewMode === 'day') {
                        return this.selectedDateFormatted;
                    }
                    if (this.viewMode === 'week') {
                        const days = this.weekDays;
                        if (days.length === 7) {
                            const first = days[0];
                            const last = days[6];
                            return `${first.dayNum} ${first.monthShort} – ${last.dayNum} ${last.monthShort} ${this.currentYear}`;
                        }
                    }
                    return `${this.monthNames[this.currentMonth]} ${this.currentYear}`;
                },

                get miniMonthLabel() {
                    return `${this.monthNames[this.currentMonth]} ${this.currentYear}`;
                },

                get selectedDateFormatted() {
                    const d = this.parseDate(this.selectedDate);
                    const dayName = this.dayNamesFull[d.getDay()];
                    return `${dayName}, ${d.getDate()} ${this.monthNames[d.getMonth()]} ${d.getFullYear()}`;
                },

                get selectedDateEvents() {
                    return this.eventsOnDate(this.selectedDate);
                },

                get currentMonthEventsList() {
                    const prefix = `${this.currentYear}-${String(this.currentMonth + 1).padStart(2, '0')}`;
                    const monthStart = `${prefix}-01`;
                    const lastDay = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
                    const monthEnd = `${prefix}-${String(lastDay).padStart(2, '0')}`;

                    return this.filteredEvents
                        .filter((ev) => ev.startDate <= monthEnd && ev.endDate >= monthStart)
                        .sort((a, b) => a.start.localeCompare(b.start));
                },

                get monthEventsSummary() {
                    const list = this.currentMonthEventsList;
                    return {
                        total: list.length,
                        mandiri: list.filter((e) => e.deliveryMode === 'tuk_mandiri').length,
                        terpusat: list.filter((e) => e.deliveryMode === 'tuk_sewaktu_terpusat').length,
                        tersebar: list.filter((e) => e.deliveryMode === 'tuk_sewaktu_tersebar').length,
                        legacy: list.filter((e) => ['online', 'ujian_daerah'].includes(e.deliveryMode)).length,
                        scheduled: list.filter((e) => e.status === 'scheduled').length,
                        issues: list.filter((e) => (e.issuesCount || 0) > 0).length,
                    };
                },

                get miniCalendarCells() {
                    return this.buildMonthCells(false);
                },

                get monthGridCells() {
                    return this.buildMonthCells(true);
                },

                get weekDays() {
                    const sel = this.parseDate(this.selectedDate);
                    const dayOfWeek = (sel.getDay() + 6) % 7; // Monday = 0
                    const monday = new Date(sel.getFullYear(), sel.getMonth(), sel.getDate() - dayOfWeek);
                    const cols = [];

                    for (let i = 0; i < 7; i++) {
                        const cur = new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + i);
                        const dateStr = this.formatYmd(cur);
                        const dayEvents = this.eventsOnDate(dateStr);
                        cols.push({
                            dateStr,
                            dayNum: cur.getDate(),
                            dayNameShort: this.dayNamesShort[i],
                            monthShort: this.shortMonths[cur.getMonth()],
                            multiDayEvents: dayEvents.filter((ev) => ev.startDate !== ev.endDate),
                        });
                    }

                    return cols;
                },

                buildMonthCells(withEventObjects = true) {
                    const firstOfMonth = new Date(this.currentYear, this.currentMonth, 1);
                    const startOffset = (firstOfMonth.getDay() + 6) % 7; // Monday = 0
                    const startDate = new Date(this.currentYear, this.currentMonth, 1 - startOffset);
                    const cells = [];

                    for (let i = 0; i < 42; i++) {
                        const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
                        const dateStr = this.formatYmd(d);
                        const dayEvents = this.eventsOnDate(dateStr);
                        cells.push({
                            dateStr,
                            day: d.getDate(),
                            shortMonth: this.shortMonths[d.getMonth()],
                            inMonth: d.getMonth() === this.currentMonth,
                            eventCount: dayEvents.length,
                            hasIssue: dayEvents.some((e) => (e.issuesCount || 0) > 0),
                            events: withEventObjects ? dayEvents : [],
                        });
                    }

                    return cells;
                },

                eventsOnDate(dateStr) {
                    return this.filteredEvents.filter((ev) => ev.startDate <= dateStr && ev.endDate >= dateStr);
                },

                eventsForDayAndHour(dateStr, hour) {
                    return this.filteredEvents.filter((ev) => {
                        if (ev.startDate !== dateStr) return false;
                        const h = parseInt(String(ev.startTime || '08:00').split(':')[0], 10);
                        if (Number.isNaN(h)) return hour === 8;
                        if (h < 7 && hour === 7) return true;
                        if (h > 20 && hour === 20) return true;
                        return h === hour;
                    });
                },

                selectDate(dateStr) {
                    this.selectedDate = dateStr;
                    this.syncMonthFromDate(dateStr);
                },

                goToToday() {
                    this.selectDate(this.todayDate);
                },

                jumpToLatestEvent() {
                    if (this.events.length > 0 && this.events[0].startDate) {
                        this.selectDate(this.events[0].startDate);
                    }
                },

                changeMonth(delta) {
                    const d = new Date(this.currentYear, this.currentMonth + delta, 1);
                    this.currentYear = d.getFullYear();
                    this.currentMonth = d.getMonth();
                    this.selectedDate = this.formatYmd(d);
                },

                navigate(delta) {
                    if (this.viewMode === 'day') {
                        const d = this.parseDate(this.selectedDate);
                        d.setDate(d.getDate() + delta);
                        this.selectDate(this.formatYmd(d));
                        return;
                    }
                    if (this.viewMode === 'week') {
                        const d = this.parseDate(this.selectedDate);
                        d.setDate(d.getDate() + delta * 7);
                        this.selectDate(this.formatYmd(d));
                        return;
                    }
                    this.changeMonth(delta);
                },

                openEventModal(ev) {
                    this.activeEvent = ev;
                },

                eventPillClass(ev) {
                    if (ev.status === 'scheduled') {
                        return 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200';
                    }
                    return {
                        tuk_mandiri: 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200',
                        tuk_sewaktu_terpusat: 'border-violet-300 bg-violet-50 text-violet-900 dark:border-violet-800 dark:bg-violet-950/70 dark:text-violet-200',
                        tuk_sewaktu_tersebar: 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-800 dark:bg-sky-950/70 dark:text-sky-200',
                    }[ev.deliveryMode] || 'border-slate-300 bg-slate-50 text-slate-900 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200';
                },

                eventDotClass(ev) {
                    if ((ev.issuesCount || 0) > 0) return 'bg-rose-500';
                    if (ev.status === 'scheduled') return 'bg-amber-500';
                    return {
                        tuk_mandiri: 'bg-emerald-500',
                        tuk_sewaktu_terpusat: 'bg-violet-500',
                        tuk_sewaktu_tersebar: 'bg-sky-500',
                    }[ev.deliveryMode] || 'bg-slate-400';
                },

                formatShortMonth(dateStr) {
                    const parts = String(dateStr).split('-').map(Number);
                    return this.shortMonths[(parts[1] || 1) - 1] || '';
                },

                parseDate(dateStr) {
                    const [y, m, d] = String(dateStr || this.todayDate).split('-').map(Number);
                    return new Date(y || 2026, (m || 1) - 1, d || 1);
                },

                formatYmd(d) {
                    const y = d.getFullYear();
                    const m = String(d.getMonth() + 1).padStart(2, '0');
                    const day = String(d.getDate()).padStart(2, '0');
                    return `${y}-${m}-${day}`;
                },
            }));
        });
    </script>
@endonce
