{{-- Tombol aksi cepat (ikon kilat) di pojok kanan bawah dasbor admin. --}}
@php
    $quickActions = [
        ['label' => 'Impor Hasil Kuesioner', 'hint' => 'Unggah berkas spreadsheet', 'icon' => 'heroicon-o-arrow-up-tray', 'tone' => 'bg-indigo-500', 'url' => route('filament.admin.resources.survey-submissions.import')],
        ['label' => 'Buat Sesi Ujian Baru', 'hint' => 'Jadwalkan program uji kompetensi', 'icon' => 'heroicon-o-plus', 'tone' => 'bg-emerald-500', 'url' => route('filament.admin.resources.assessment-sessions.create')],
        ['label' => 'Riwayat Impor', 'hint' => 'Pantau batch impor data', 'icon' => 'heroicon-o-clock', 'tone' => 'bg-amber-500', 'url' => route('filament.admin.resources.survey-import-batches.index')],
        ['label' => 'Kelola Formulir Kuesioner', 'hint' => 'Template & versi kuesioner', 'icon' => 'heroicon-o-document-text', 'tone' => 'bg-sky-500', 'url' => route('filament.admin.resources.survey-forms.index')],
        ['label' => 'Manajemen Pengguna', 'hint' => 'Akun & verifikasi', 'icon' => 'heroicon-o-users', 'tone' => 'bg-violet-500', 'url' => route('filament.admin.resources.users.index')],
    ];
@endphp

<div
    x-data="{ quickActionsOpen: false }"
    @keydown.escape.window="quickActionsOpen = false"
    @click.outside="quickActionsOpen = false"
    class="fixed bottom-6 right-6 z-40 flex flex-col items-end gap-3"
>
    <div
        id="dashboard-quick-actions"
        x-cloak
        x-show="quickActionsOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 scale-95"
        class="w-72 origin-bottom-right overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
        role="menu"
        aria-label="Aksi cepat"
    >
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-800">
            <x-filament::icon icon="heroicon-m-bolt" class="h-4 w-4 text-amber-500" />
            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Aksi Cepat</span>
        </div>
        <div class="grid gap-1 p-2">
            @foreach($quickActions as $action)
                <a
                    href="{{ $action['url'] }}"
                    role="menuitem"
                    class="group flex items-center gap-3 rounded-xl px-2.5 py-2 transition hover:bg-slate-50 focus:bg-slate-50 focus:outline-none dark:hover:bg-slate-800/70 dark:focus:bg-slate-800/70"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white shadow-sm {{ $action['tone'] }}">
                        <x-filament::icon :icon="$action['icon']" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-xs font-bold text-slate-800 dark:text-slate-100">{{ $action['label'] }}</span>
                        <span class="block truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $action['hint'] }}</span>
                    </span>
                    <x-filament::icon icon="heroicon-m-chevron-right" class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500" />
                </a>
            @endforeach
        </div>
    </div>

    <button
        type="button"
        @click="quickActionsOpen = ! quickActionsOpen"
        :aria-expanded="quickActionsOpen"
        aria-controls="dashboard-quick-actions"
        aria-label="Buka aksi cepat"
        title="Aksi cepat"
        class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-700 text-white shadow-lg shadow-indigo-500/40 ring-4 ring-white transition hover:scale-105 hover:shadow-xl focus:outline-none focus-visible:ring-indigo-300 dark:ring-slate-900"
    >
        <x-filament::icon icon="heroicon-s-bolt" class="h-6 w-6 transition duration-200" x-bind:class="quickActionsOpen ? 'rotate-12 scale-110' : ''" />
    </button>
</div>
