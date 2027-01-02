{{-- Kapan data laporan diambil dan tombol untuk mengambil yang terbaru. Membutuhkan $takenAt (Carbon|null); $onDark untuk latar gelap. --}}
@if($takenAt)
    @php($freshMinutes = \App\Support\ReportCache::FRESH_MINUTES)
    <div
        @class(['report-freshness', 'is-on-dark' => $onDark ?? false])
        wire:key="report-freshness-{{ $takenAt->getTimestampMs() }}"
        x-data="{
            busy: false,
            failed: false,
            openedAt: Date.now(),
            ageAtOpen: {{ max(0, (int) $takenAt->diffInSeconds(now())) }},
            minutes: 0,
            timer: null,
            init() {
                this.tick();
                this.timer = setInterval(() => this.tick(), 15000);
            },
            destroy() {
                clearInterval(this.timer);
            },
            tick() {
                this.minutes = Math.floor((this.ageAtOpen + (Date.now() - this.openedAt) / 1000) / 60);
            },
            get age() {
                if (this.minutes < 1) return 'baru saja';
                if (this.minutes < 60) return this.minutes + ' menit lalu';
                return Math.floor(this.minutes / 60) + ' jam lalu';
            },
            async refresh() {
                this.busy = true;
                this.failed = false;
                try {
                    await $wire.refreshReportData();
                } catch (error) {
                    this.busy = false;
                    this.failed = true;
                }
            },
        }"
    >
        <div class="report-freshness-text" role="status">
            <span>
                Data diambil <strong><time datetime="{{ $takenAt->toIso8601String() }}">{{ $takenAt->isToday() ? 'pukul' : $takenAt->translatedFormat('d M Y').' pukul' }} {{ $takenAt->format('H.i') }} WIB</time></strong>
                <span aria-live="off" x-text="'· ' + age"></span>
            </span>
            <small x-show="failed" x-cloak>Data terbaru gagal diambil. Coba lagi.</small>
            <small x-show="! failed && minutes >= {{ $freshMinutes }}" x-cloak>Mungkin sudah ada kiriman yang lebih baru.</small>
        </div>
        <button type="button" x-on:click="refresh()" x-bind:disabled="busy" x-bind:aria-busy="busy">
            <span class="report-freshness-icon" x-bind:class="busy && 'is-spinning'"><x-filament::icon icon="heroicon-m-arrow-path" class="h-4 w-4" /></span>
            <span x-text="busy ? 'Mengambil data…' : 'Perbarui data'">Perbarui data</span>
        </button>
    </div>

    @once
        <style>
            .report-freshness { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; color: #52627a; font-size: 12px; line-height: 1.4; }
            .report-freshness-text { display: flex; flex-direction: column; }
            .report-freshness strong { color: #172b4d; font-weight: 700; font-variant-numeric: tabular-nums; }
            .report-freshness small { font-size: 11px; }
            .report-freshness button { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: #334155; font-weight: 650; transition: background-color .15s; }
            .report-freshness button:hover { background: #f1f5f9; }
            .report-freshness button:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
            .report-freshness button:disabled { cursor: wait; opacity: .75; }
            .dark .report-freshness { color: #94a3b8; }
            .dark .report-freshness strong { color: #f1f5f9; }
            .dark .report-freshness button { border-color: #334155; background: #1e293b; color: #e2e8f0; }
            .dark .report-freshness button:hover { background: #334155; }
            .report-freshness.is-on-dark { margin-top: 16px; color: #e0eaff; }
            .report-freshness.is-on-dark strong { color: #fff; }
            .report-freshness.is-on-dark button { border-color: #ffffff4d; background: #ffffff1f; color: #fff; }
            .report-freshness.is-on-dark button:hover { background: #ffffff33; }
            .report-freshness-icon.is-spinning { animation: report-freshness-spin 1s linear infinite; }
            @keyframes report-freshness-spin { to { transform: rotate(360deg); } }
            @media (prefers-reduced-motion: reduce) { .report-freshness-icon.is-spinning { animation: none; } }
            @media print { .report-freshness button { display: none; } }
        </style>
    @endonce
@endif
