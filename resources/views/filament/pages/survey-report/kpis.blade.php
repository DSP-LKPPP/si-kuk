<section class="report-kpis" aria-label="Ringkasan hasil">
    <article class="report-kpi" title="Total kuesioner terkirim">
        <span class="kpi-icon kpi-blue"><x-filament::icon icon="heroicon-o-inbox-stack" class="h-5 w-5" /></span>
        <div>
            <span>Total respons masuk</span>
            <strong>{{ number_format($kpi['responses'], 0, ',', '.') }}</strong>
            <small>Kuesioner {{ strtolower($audienceLabel) }} terkirim</small>
        </div>
    </article>
    <article class="report-kpi" title="Program / kegiatan yang memiliki respons">
        <span class="kpi-icon kpi-violet"><x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" /></span>
        <div>
            <span>Program dengan respons</span>
            <strong>{{ number_format($kpi['programs'], 0, ',', '.') }}</strong>
            <small>Pelaksana / kegiatan</small>
        </div>
    </article>
    <article class="report-kpi" title="Jumlah isian pertanyaan terekam">
        <span class="kpi-icon kpi-teal"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" /></span>
        <div>
            <span>Jawaban terekam</span>
            <strong>{{ number_format($kpi['answers'], 0, ',', '.') }}</strong>
            <small>Isian pertanyaan</small>
        </div>
    </article>
    <article class="report-kpi" title="Rerata kelengkapan isian saat dikirim">
        <span class="kpi-icon kpi-amber"><x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" /></span>
        <div>
            <span>Kelengkapan rata-rata</span>
            <strong>{{ number_format($kpi['completion'], 1, ',', '.') }}<small class="kpi-percent">%</small></strong>
            <small>Persentase terisi saat dikirim</small>
        </div>
    </article>
    <article class="report-kpi" title="Indeks rata-rata butir skala terhadap nilai maksimum (0-100)">
        <span class="kpi-icon kpi-green"><x-filament::icon icon="heroicon-o-face-smile" class="h-5 w-5" /></span>
        <div>
            <span>Indeks penilaian</span>
            <strong>@if($kpi['index'] !== null){{ number_format($kpi['index'], 1, ',', '.') }}<small class="kpi-percent">/100</small>@else<span class="muted-dash">—</span>@endif</strong>
            <small>Rerata butir skala terhadap skala maks.</small>
        </div>
    </article>
    <article class="report-kpi" title="Responden yang mencatat kendala pelaksanaan">
        <span class="kpi-icon kpi-red"><x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" /></span>
        <div>
            <span>Melaporkan kendala</span>
            <strong>{{ number_format($kpi['issues'], 0, ',', '.') }}<small class="kpi-percent">({{ number_format($kpi['issue_rate'], 1, ',', '.') }}%)</small></strong>
            <small>Responden dengan catatan kendala</small>
        </div>
    </article>
</section>

