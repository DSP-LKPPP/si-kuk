<section class="report-hero">
    <div class="report-hero-copy">
        <span class="report-eyebrow"><span class="eyebrow-dot"></span> DASHBOARD KUESIONER · {{ strtoupper($audienceLabel) }}</span>
        <h1>Hasil Kuesioner {{ $audienceLabel }}</h1>
        <p>{{ $heroText }} Data bersumber dari hasil import dan pengisian langsung, disajikan agregat tanpa membuka jawaban individual.</p>
        <div class="report-context">
            <span title="Jenis kuesioner"><strong>Jenis:</strong> Kuesioner Uji Kompetensi</span>
            <span title="Mode: {{ $this->getModeLabel() }}"><strong>Mode:</strong> {{ $this->getModeLabel() }}</span>
            <span title="Level: {{ $this->getLevelLabel() }}"><strong>Level:</strong> {{ $this->reportLevelShortName }}</span>
            <span title="Program: {{ $this->getProgramLabel() }}"><strong>Program:</strong> {{ $this->getProgramLabel() }}</span>
            <span title="Periode: {{ $this->getPeriodLabel() }}"><strong>Periode:</strong> {{ $this->getPeriodLabel() }}</span>
        </div>
        @include('filament.pages.partials.report-freshness', ['onDark' => true])
        <div class="report-fullscreen-tools">
            <button type="button" class="report-fullscreen-button" data-report-fullscreen aria-pressed="false" hidden>
                <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
                <span>Tampilkan layar penuh</span>
            </button>
            <span class="report-fullscreen-status" data-report-fullscreen-status role="status" aria-live="polite" hidden></span>
        </div>
    </div>
    <div class="hero-mark" aria-hidden="true">
        <div class="hero-mark-ring ring-one"></div><div class="hero-mark-ring ring-two"></div>
        <div class="hero-mark-center"><x-filament::icon icon="heroicon-o-chart-pie" class="h-10 w-10" /></div>
        <span class="hero-float float-one"><x-filament::icon icon="heroicon-o-chart-bar" class="h-4 w-4" /></span>
        <span class="hero-float float-two"><x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-4 w-4" /></span>
    </div>
</section>

