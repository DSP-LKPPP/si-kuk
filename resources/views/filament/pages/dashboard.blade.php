<x-filament-panels::page>
    <div class="space-y-6">

        {{-- ============================================================== --}}
        {{-- 1. COMPACT HERO & QUICK COMMAND BAR                            --}}
        {{-- ============================================================== --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 p-5 text-white shadow-xl dark:from-slate-900 dark:via-indigo-950 dark:to-slate-950 sm:p-6">
            <div class="absolute -right-12 -top-12 h-64 w-64 rounded-full bg-indigo-500/10 blur-3xl"></div>
            <div class="absolute -bottom-10 right-20 h-48 w-48 rounded-full bg-purple-500/15 blur-2xl"></div>

            <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-0.5 text-xs font-semibold text-indigo-100 backdrop-blur-md">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            {{ $roleBadge }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-0.5 text-xs font-medium text-slate-200 backdrop-blur-md">
                            <x-filament::icon icon="heroicon-o-calendar" class="h-3.5 w-3.5 text-indigo-300" />
                            {{ $currentDateFormatted }}
                        </span>
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-white sm:text-2xl">
                        {{ $greeting }}, {{ $user->name }}!
                    </h1>

                    <p class="max-w-2xl text-xs leading-relaxed text-indigo-100/80 sm:text-sm">
                        @if($isPimpinan && ! $isSuperAdmin)
                            Pantau indikator eksekutif, jadwal pelaksanaan ujian nasional pada kalender, partisipasi responden, serta potensi kendala secara waktu nyata.
                        @else
                            Pusat komando operasional KUK. Pantau ringkasan indikator utama, kalender pelaksanaan ujian, impor hasil survei, dan evaluasi metrik analitik.
                        @endif
                    </p>
                </div>

                {{-- Status Quick Info --}}
                <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
                    @if($isAdmin || $isSuperAdmin)
                        <a href="{{ route('filament.admin.resources.assessment-sessions.create') }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-3.5 py-2 text-xs font-bold text-white shadow-lg shadow-emerald-500/25 transition hover:bg-emerald-400 focus:outline-none sm:text-sm">
                            <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4" />
                            <span>Jadwal Baru</span>
                        </a>

                        <a href="{{ route('filament.admin.resources.survey-submissions.import') }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-3.5 py-2 text-xs font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:bg-indigo-400 focus:outline-none sm:text-sm">
                            <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-4 w-4" />
                            <span>Impor Hasil Survei</span>
                        </a>
                    @endif

                    <div
                        x-data="{ analyticsMenuOpen: false }"
                        @click.outside="analyticsMenuOpen = false"
                        @keydown.escape.window="analyticsMenuOpen = false"
                        class="w-full sm:w-auto"
                    >
                        <button
                            type="button"
                            @click="analyticsMenuOpen = !analyticsMenuOpen"
                            :aria-expanded="analyticsMenuOpen"
                            aria-controls="dashboard-analytics-options"
                            class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-md transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/70 sm:text-sm"
                        >
                            <x-filament::icon icon="heroicon-o-chart-pie" class="h-4 w-4 text-indigo-300" />
                            <span>Lihat Analitik</span>
                            <x-filament::icon
                                icon="heroicon-m-chevron-down"
                                class="h-3.5 w-3.5 transition-transform"
                                x-bind:class="analyticsMenuOpen ? 'rotate-180' : ''"
                            />
                        </button>

                        <div
                            id="dashboard-analytics-options"
                            x-cloak
                            x-show="analyticsMenuOpen"
                            x-transition
                            class="mt-2 grid gap-1.5 rounded-xl border border-white/10 bg-slate-950/90 p-2 shadow-lg backdrop-blur-md sm:min-w-64"
                        >
                            <a
                                href="{{ route('filament.admin.pages.participant-survey-report') }}"
                                @click="analyticsMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs text-white/90 transition hover:bg-white/10 focus:bg-white/10 focus:outline-none"
                            >
                                <x-filament::icon icon="heroicon-o-user-group" class="h-4 w-4 shrink-0 text-blue-300" />
                                <span>
                                    <span class="block font-semibold">Analisis Peserta</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-300">Pengalaman dan partisipasi peserta</span>
                                </span>
                            </a>
                            <a
                                href="{{ route('filament.admin.pages.supervisor-survey-report') }}"
                                @click="analyticsMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs text-white/90 transition hover:bg-white/10 focus:bg-white/10 focus:outline-none"
                            >
                                <x-filament::icon icon="heroicon-o-eye" class="h-4 w-4 shrink-0 text-emerald-300" />
                                <span>
                                    <span class="block font-semibold">Analisis Pengawas</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-300">Pengawasan dan ketertiban ujian</span>
                                </span>
                            </a>
                            <a
                                href="{{ route('filament.admin.pages.organizer-survey-report') }}"
                                @click="analyticsMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs text-white/90 transition hover:bg-white/10 focus:bg-white/10 focus:outline-none"
                            >
                                <x-filament::icon icon="heroicon-o-building-office" class="h-4 w-4 shrink-0 text-purple-300" />
                                <span>
                                    <span class="block font-semibold">Analisis Penyelenggara</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-300">Kesiapan dan pelaksanaan kegiatan</span>
                                </span>
                            </a>
                            <a
                                href="{{ route('filament.admin.pages.assessor-survey-report') }}"
                                @click="analyticsMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs text-white/90 transition hover:bg-white/10 focus:bg-white/10 focus:outline-none"
                            >
                                <x-filament::icon icon="heroicon-o-academic-cap" class="h-4 w-4 shrink-0 text-amber-300" />
                                <span>
                                    <span class="block font-semibold">Analisis Asesor</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-300">Asesmen dan self declare (Non Level 1)</span>
                                </span>
                            </a>
                            <a
                                href="{{ route('filament.admin.pages.service-team-survey-report') }}"
                                @click="analyticsMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs text-white/90 transition hover:bg-white/10 focus:bg-white/10 focus:outline-none"
                            >
                                <x-filament::icon icon="heroicon-o-lifebuoy" class="h-4 w-4 shrink-0 text-rose-300" />
                                <span>
                                    <span class="block font-semibold">Analisis Tim Layanan</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-300">Layanan LKPP (Non Level 1)</span>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================== --}}
        {{-- VIEW ROLE A: PIMPINAN & STAKEHOLDER (EXECUTIVE SURVEILLANCE)    --}}
        {{-- ============================================================== --}}
        @if($isPimpinan && ! $isSuperAdmin)
            <div class="space-y-6">

                {{-- 2. KARTU INDIKATOR UTAMA (DI ATAS KALENDER) --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- KPI 1: Responden --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Partisipan Survei</span>
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                                <x-filament::icon icon="heroicon-o-users" class="h-5 w-5" />
                            </div>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ number_format($totalSubmissions, 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Responden</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800/80 dark:text-slate-400">
                            <span>Peserta: <strong>{{ number_format($audienceCounts['peserta'], 0, ',', '.') }}</strong></span>
                            <span>Pengawas: <strong>{{ number_format($audienceCounts['pengawas'], 0, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    {{-- KPI 2: Program & Sesi --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sesi Ujian Dipantau</span>
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                                <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" />
                            </div>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ number_format($totalSessions, 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">Program</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800/80 dark:text-slate-400">
                            <span>Sesi Aktif: <strong>{{ number_format($activeSessions, 0, ',', '.') }}</strong></span>
                            <span>Nasional</span>
                        </div>
                    </div>

                    {{-- KPI 3: Lembaga Pelaksana --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pelaksana Terdaftar (PUK)</span>
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-400">
                                <x-filament::icon icon="heroicon-o-building-office-2" class="h-5 w-5" />
                            </div>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ number_format($totalPelaksana, 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-semibold text-purple-600 dark:text-purple-400">Lembaga</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800/80 dark:text-slate-400">
                            <span>Respon Pelaksana: <strong>{{ number_format($audienceCounts['pelaksana'], 0, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    {{-- KPI 4: Indeks Risiko / Kendala --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Laporan Kendala / Isu</span>
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $issueCount > 0 ? 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400' }}">
                                <x-filament::icon icon="{{ $issueCount > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-shield-check' }}" class="h-5 w-5" />
                            </div>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ $issueCount }}
                            </span>
                            <span class="text-xs font-semibold {{ $issueRate > 5 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                ({{ $issueRate }}% dari total)
                            </span>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800/80 dark:text-slate-400">
                            <span>Status: <strong>{{ $issueCount === 0 ? 'Nihil Insiden' : 'Terkendali' }}</strong></span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Monitoring 24/7</span>
                        </div>
                    </div>
                </div>

                @if($ipsPbj)
                    @include('filament.pages.partials.ips-pbj-card', ['ips' => $ipsPbj])
                @endif

                {{-- 3. KALENDER PELAKSANAAN UJIAN (DENGAN FILTER MODE, JENIS & LEVEL) --}}
                @include('filament.pages.partials.assessment-calendar')

                {{-- 4. Executive Surveillance: 3 Pilar Laporan Utama --}}
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Pusat Laporan & Evaluasi Mutu Nasional</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Pilih audiens untuk analisis mendalam</span>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                        {{-- 1. Laporan Peserta --}}
                        <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700">
                            <div>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">
                                        <x-filament::icon icon="heroicon-o-user-group" class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <span class="text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Kuesioner Peserta</span>
                                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Evaluasi Peserta Ujian</h3>
                                    </div>
                                </div>
                                <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                                    Menganalisis tingkat kepuasan terhadap materi uji, transparansi pelaksanaan, kenyamanan TUK, dan profil responden.
                                </p>
                            </div>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-slate-800">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <strong>{{ number_format($audienceCounts['peserta'], 0, ',', '.') }}</strong> Respon
                                </span>
                                <a href="{{ route('filament.admin.pages.participant-survey-report') }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 transition group-hover:translate-x-1 dark:text-indigo-400">
                                    <span>Buka Laporan</span>
                                    <x-filament::icon icon="heroicon-o-arrow-right" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </div>

                        {{-- 2. Laporan Pengawas --}}
                        <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700">
                            <div>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                        <x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Kuesioner Pengawas</span>
                                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Integritas & Ketertiban</h3>
                                    </div>
                                </div>
                                <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                                    Tinjauan kepatuhan SOP, kesiapan sarana pengawasan, tingkat kehadiran peserta, serta catatan insiden selama ujian berlangsung.
                                </p>
                            </div>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-slate-800">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <strong>{{ number_format($audienceCounts['pengawas'], 0, ',', '.') }}</strong> Respon
                                </span>
                                <a href="{{ route('filament.admin.pages.supervisor-survey-report') }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 transition group-hover:translate-x-1 dark:text-indigo-400">
                                    <span>Buka Laporan</span>
                                    <x-filament::icon icon="heroicon-o-arrow-right" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </div>

                        {{-- 3. Laporan Penyelenggara --}}
                        <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700">
                            <div>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300">
                                        <x-filament::icon icon="heroicon-o-building-office" class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <span class="text-xs font-semibold uppercase tracking-wider text-purple-600 dark:text-purple-400">Kuesioner Penyelenggara</span>
                                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Kesiapan Lembaga & TUK</h3>
                                    </div>
                                </div>
                                <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                                    Evaluasi fasilitas TUK onsite, kesiapan perangkat CAT, koordinasi panitia pelaksana, dan sebaran lokasi ujian nasional.
                                </p>
                            </div>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-slate-800">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <strong>{{ number_format($audienceCounts['pelaksana'], 0, ',', '.') }}</strong> Respon
                                </span>
                                <a href="{{ route('filament.admin.pages.organizer-survey-report') }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 transition group-hover:translate-x-1 dark:text-indigo-400">
                                    <span>Buka Laporan</span>
                                    <x-filament::icon icon="heroicon-o-arrow-right" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. Strategic Tables: Top Pelaksana & Sesi Terkini --}}
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {{-- Top Pelaksana --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pelaksana Uji Kompetensi Terbesar</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Lembaga dengan kontribusi responden terbanyak</p>
                            </div>
                            <a href="{{ route('filament.admin.pages.organizer-survey-report') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                Selengkapnya
                            </a>
                        </div>

                        <div class="mt-4 space-y-3">
                            @forelse($topPelaksana as $idx => $pelaksana)
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $idx + 1 }}
                                        </span>
                                        <span class="truncate font-semibold text-slate-800 dark:text-slate-200" title="{{ $pelaksana->execution_label }}">
                                            {{ $pelaksana->execution_label }}
                                        </span>
                                    </div>
                                    <span class="flex-shrink-0 rounded-md bg-indigo-50 px-2 py-0.5 font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                        {{ number_format($pelaksana->total, 0, ',', '.') }} respon
                                    </span>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-slate-400">Belum ada data pelaksana tercatat.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Program Ujian Terkini --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Sesi Ujian yang Baru Terjadwal</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Status pelaksanaan program uji kompetensi</p>
                            </div>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Terbaru</span>
                        </div>

                        <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($recentSessions as $session)
                                <div class="flex items-center justify-between py-2.5 text-xs">
                                    <div class="min-w-0 pr-3">
                                        <div class="truncate font-semibold text-slate-800 dark:text-slate-200" title="{{ $session->name }}">
                                            {{ $session->name }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">
                                            {{ $session->location ?? ($session->delivery_mode === 'online' ? 'Ujian Online' : 'Lokasi Terdaftar') }}
                                        </div>
                                    </div>
                                    <span class="inline-flex flex-shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $session->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                        {{ $session->status ?? 'Aktif' }}
                                    </span>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-slate-400">Belum ada sesi ujian tercatat.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

        {{-- ============================================================== --}}
        {{-- VIEW ROLE B: SUPER ADMIN & ADMIN (OPERATIONAL COMMAND CENTER)   --}}
        {{-- ============================================================== --}}
        @else
            <div class="space-y-6">

                {{-- 2. KARTU INDIKATOR OPERASIONAL UTAMA (DI ATAS KALENDER) --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- 1. Respon Masuk --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Respon Terkumpul</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400">
                                <x-filament::icon icon="heroicon-o-inbox-stack" class="h-4 w-4" />
                            </div>
                        </div>
                        <div class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ number_format($totalSubmissions, 0, ',', '.') }}
                        </div>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            <span>Peserta: <strong>{{ number_format($audienceCounts['peserta'], 0, ',', '.') }}</strong></span>
                            <span>Pengawas: <strong>{{ number_format($audienceCounts['pengawas'], 0, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    {{-- 2. Sesi Ujian --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sesi Ujian Aktif</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950 dark:text-blue-400">
                                <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4" />
                            </div>
                        </div>
                        <div class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ number_format($totalSessions, 0, ',', '.') }}
                        </div>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            <span>Total program terjadwal</span>
                            <span class="font-semibold text-rose-600 dark:text-rose-400">{{ $issueCount }} kendala</span>
                        </div>
                    </div>

                    {{-- 3. Pelaksana PUK --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Lembaga Pelaksana</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950 dark:text-purple-400">
                                <x-filament::icon icon="heroicon-o-building-library" class="h-4 w-4" />
                            </div>
                        </div>
                        <div class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ number_format($totalPelaksana, 0, ',', '.') }}
                        </div>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            <span>PUK unik tercatat</span>
                            <span>Respon: <strong>{{ number_format($audienceCounts['pelaksana'], 0, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    {{-- 4. Pengguna Aktif --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Akun Pengguna</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-user-circle" class="h-4 w-4" />
                            </div>
                        </div>
                        <div class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ $approvedUsers }} <span class="text-xs font-normal text-slate-400">/ {{ $totalUsers }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            <span>Status akun disetujui</span>
                            <a href="{{ route('filament.admin.resources.users.index') }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Kelola</a>
                        </div>
                    </div>
                </div>

                @if($ipsPbj)
                    @include('filament.pages.partials.ips-pbj-card', ['ips' => $ipsPbj])
                @endif

                {{-- 3. KALENDER PELAKSANAAN UJIAN (DENGAN FILTER MODE, JENIS & LEVEL) --}}
                @include('filament.pages.partials.assessment-calendar')

                {{-- 4. Akses 3 Laporan Survei & Pusat Aksi Cepat Operasional --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <a href="{{ route('filament.admin.pages.participant-survey-report') }}"
                       class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-blue-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                                <x-filament::icon icon="heroicon-o-academic-cap" class="h-5 w-5" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Laporan Peserta</h4>
                                <p class="text-[11px] text-slate-500">{{ number_format($audienceCounts['peserta'], 0, ',', '.') }} responden</p>
                            </div>
                        </div>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4 text-slate-400" />
                    </a>

                    <a href="{{ route('filament.admin.pages.supervisor-survey-report') }}"
                       class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-emerald-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                <x-filament::icon icon="heroicon-o-eye" class="h-5 w-5" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Laporan Pengawas</h4>
                                <p class="text-[11px] text-slate-500">{{ number_format($audienceCounts['pengawas'], 0, ',', '.') }} responden</p>
                            </div>
                        </div>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4 text-slate-400" />
                    </a>

                    <a href="{{ route('filament.admin.pages.organizer-survey-report') }}"
                       class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-purple-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100 text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                <x-filament::icon icon="heroicon-o-building-office" class="h-5 w-5" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Laporan Penyelenggara</h4>
                                <p class="text-[11px] text-slate-500">{{ number_format($audienceCounts['pelaksana'], 0, ',', '.') }} responden</p>
                            </div>
                        </div>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4 text-slate-400" />
                    </a>
                </div>

                {{-- Quick Actions Hub --}}
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/60">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-bolt" class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                            <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-200">
                                Pusat Aksi Cepat Operasional
                            </h2>
                        </div>
                        <span class="text-[11px] text-indigo-600 dark:text-indigo-400">Jalan pintas alur kerja</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <a href="{{ route('filament.admin.resources.survey-submissions.import') }}"
                           class="flex flex-col items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-white p-3 text-center shadow-sm transition hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/90 dark:hover:border-indigo-600">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500 text-white">
                                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Impor Hasil Kuesioner</span>
                        </a>

                        <a href="{{ route('filament.admin.resources.assessment-sessions.create') }}"
                           class="flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-center shadow-sm transition hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/90 dark:hover:border-indigo-600">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-500 text-white">
                                <x-filament::icon icon="heroicon-o-plus" class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Buat Sesi Ujian Baru</span>
                        </a>

                        <a href="{{ route('filament.admin.resources.survey-forms.index') }}"
                           class="flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-center shadow-sm transition hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/90 dark:hover:border-indigo-600">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-500 text-white">
                                <x-filament::icon icon="heroicon-o-document-text" class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Kelola Formulir Kuesioner</span>
                        </a>

                        <a href="{{ route('filament.admin.resources.users.index') }}"
                           class="flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-center shadow-sm transition hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/90 dark:hover:border-indigo-600">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-500 text-white">
                                <x-filament::icon icon="heroicon-o-users" class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Manajemen Pengguna</span>
                        </a>
                    </div>
                </div>

                {{-- 5. Operational Detail: Batch Impor & Sesi Ujian --}}
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {{-- Status Batch Impor Terakhir --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Impor Data Terakhir</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Sinkronisasi berkas spreadsheet kuesioner</p>
                            </div>
                            <a href="{{ route('filament.admin.resources.survey-submissions.import') }}"
                               class="text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                                Mulai Impor Baru
                            </a>
                        </div>

                        <div class="mt-4">
                            @if($latestImportBatch)
                                <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <x-filament::icon icon="heroicon-o-document-chart-bar" class="h-4 w-4 text-slate-500" />
                                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate max-w-xs" title="{{ $latestImportBatch->original_filename }}">
                                                {{ $latestImportBatch->original_filename }}
                                            </span>
                                        </div>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $latestImportBatch->status === 'completed' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $latestImportBatch->status }}
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                                        <div class="rounded-lg bg-white p-2 dark:bg-slate-900">
                                            <div class="text-[10px] text-slate-400">Total Baris</div>
                                            <div class="font-bold text-slate-700 dark:text-slate-200">{{ number_format($latestImportBatch->total_rows ?? 0) }}</div>
                                        </div>
                                        <div class="rounded-lg bg-white p-2 dark:bg-slate-900">
                                            <div class="text-[10px] text-emerald-500 font-semibold">Sukses</div>
                                            <div class="font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($latestImportBatch->success_rows ?? 0) }}</div>
                                        </div>
                                        <div class="rounded-lg bg-white p-2 dark:bg-slate-900">
                                            <div class="text-[10px] text-rose-500 font-semibold">Gagal</div>
                                            <div class="font-bold text-rose-600 dark:text-rose-400">{{ number_format($latestImportBatch->failed_rows ?? 0) }}</div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between text-[11px] text-slate-400">
                                        <span>Diunggah oleh: <strong>{{ $latestImportBatch->uploader?->name ?? 'Administrator' }}</strong></span>
                                        <span>{{ $latestImportBatch->created_at?->diffForHumans() }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="py-6 text-center text-xs text-slate-400">Belum ada riwayat berkas impor.</div>
                            @endif
                        </div>
                    </div>

                    {{-- Manajemen Sesi Terkini --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Program & Sesi Ujian Terbaru</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Daftar sesi yang baru dibuat atau diubah</p>
                            </div>
                            <a href="{{ route('filament.admin.resources.assessment-sessions.index') }}"
                               class="text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                                Kelola Sesi
                            </a>
                        </div>

                        <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($recentSessions as $session)
                                <div class="flex items-center justify-between py-2.5 text-xs">
                                    <div class="min-w-0 pr-3">
                                        <div class="truncate font-semibold text-slate-800 dark:text-slate-200" title="{{ $session->name }}">
                                            {{ $session->name }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">
                                            Kode: <span class="font-mono text-slate-500">{{ $session->code }}</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('filament.admin.resources.assessment-sessions.edit', ['record' => $session->id]) }}"
                                       class="flex-shrink-0 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                                        <x-filament::icon icon="heroicon-o-pencil-square" class="h-4 w-4" />
                                    </a>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-slate-400">Belum ada sesi ujian tercatat.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>
        @endif

    </div>
</x-filament-panels::page>
