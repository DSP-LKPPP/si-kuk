@php
    $calendarPeriodIsApplied = in_array($period, ['quarter', 'year'], true);
    $downloadPeriodOption = $period === 'year' ? 'year' : 'quarter-'.$quarter;
    $annualRangeLabel = $this->annualQuarterRangeLabel($year);
    $downloadTitle = match ($period) {
        'quarter' => 'Buku Laporan TW '.$quarter.' '.$year,
        'year' => 'Buku Laporan Tahunan '.$year,
        default => 'Pilih periode buku laporan',
    };
    $quarterChoices = [
        'quarter-1' => ['TW 1', 'Jan–Mar'],
        'quarter-2' => ['TW 2', 'Apr–Jun'],
        'quarter-3' => ['TW 3', 'Jul–Sep'],
        'quarter-4' => ['TW 4', 'Okt–Des'],
        'year' => ['Tahunan', 'Kumulatif'],
    ];
@endphp

<section
    class="report-download-card"
    aria-labelledby="report-download-title"
    data-report-download-card
    data-active-period="{{ $calendarPeriodIsApplied ? $period : '' }}"
    data-active-year="{{ $year }}"
    data-active-quarter="{{ $quarter }}"
    data-current-year="{{ now()->year }}"
    data-current-quarter="{{ now()->quarter }}"
>
    <div class="report-download-head">
        <span class="report-download-icon" aria-hidden="true">
            <x-filament::icon icon="heroicon-o-book-open" class="h-6 w-6" />
        </span>
        <div class="report-download-copy">
            <span class="report-download-eyebrow">UNDUH BUKU LAPORAN · {{ strtoupper($audienceLabel) }}</span>
            <h2 id="report-download-title" data-report-download-title>{{ $downloadTitle }}</h2>
            <p>Dokumen PDF siap disampaikan kepada pimpinan: sampul, kata pengantar, daftar isi, ringkasan eksekutif, pendahuluan, analisis setiap grafik beserta tabel dan interpretasinya, rincian per kluster/bagian, serta kesimpulan dan rekomendasi.</p>
        </div>
    </div>

    <form method="GET" action="{{ $this::getUrl() }}" class="report-download-form" data-report-download-form>
        <input type="hidden" name="kuesioner" value="{{ $this->reportLevel }}" />
        <input type="hidden" name="pengisi" value="{{ $this->reportAudience }}" />
        <input type="hidden" name="mode" value="{{ $mode }}" />
        @foreach($skemas as $skema)
            <input type="hidden" name="skema[]" value="{{ $skema }}" />
        @endforeach
        @foreach($programIds as $programId)
            <input type="hidden" name="programs[]" value="{{ $programId }}" />
        @endforeach
        <input type="hidden" name="period" value="{{ $period === 'year' ? 'year' : 'quarter' }}" data-report-period-value />
        <input type="hidden" name="quarter" value="{{ $quarter }}" data-report-quarter-value />
        <input type="hidden" name="unduh" value="1" />

        <div class="report-download-fields">
            <fieldset class="report-period-choices">
                <legend>Periode laporan</legend>
                <div class="report-period-pills">
                    @foreach($quarterChoices as $value => [$choiceLabel, $choiceHint])
                        <label class="report-period-pill">
                            <input type="radio" name="report_download_period" value="{{ $value }}" @checked($downloadPeriodOption === $value) data-report-download-period />
                            <span>
                                <strong>{{ $choiceLabel }}</strong>
                                <small data-report-period-hint="{{ $value }}">{{ $value === 'year' ? $annualRangeLabel : $choiceHint }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="report-year-field">
                <span>Tahun</span>
                <input type="number" name="year" min="1900" max="{{ now()->year + 1 }}" value="{{ $year }}" inputmode="numeric" required data-report-download-year />
            </label>
        </div>

        <p class="report-download-hint" data-report-download-hint>
            @if($calendarPeriodIsApplied)
                Data periode ini sudah dimuat. Tekan tombol unduh untuk menyusun buku laporan.
            @else
                Pilih periode, lalu tekan <strong>Siapkan &amp; unduh</strong>. Data periode akan dimuat dan buku laporan langsung disusun.
            @endif
        </p>

        <div class="report-download-actions">
            <button type="submit" class="report-period-apply-button" data-report-apply-period @if($calendarPeriodIsApplied) hidden @endif>
                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" data-report-apply-icon />
                <span class="report-button-spinner" aria-hidden="true" hidden data-report-apply-spinner></span>
                <span data-report-apply-label>Siapkan &amp; unduh</span>
            </button>
            <button type="button" class="report-document-button" data-report-full-export @if(! $calendarPeriodIsApplied) hidden @endif>
                <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-4 w-4" />
                <span data-report-export-label>Unduh {{ $downloadTitle }} (PDF)</span>
            </button>
        </div>

        <div class="report-book-progress" data-report-book-progress hidden>
            <div class="report-book-progress-head">
                <span class="report-book-progress-step" data-report-book-step role="status" aria-live="polite">Menyiapkan…</span>
                <strong data-report-book-percent>0%</strong>
            </div>
            <div class="report-book-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-report-book-bar>
                <span data-report-book-fill></span>
            </div>
            <ol class="report-book-progress-stages" data-report-book-stages>
                <li data-stage="data">Data</li>
                <li data-stage="charts">Grafik</li>
                <li data-stage="layout">Tata letak</li>
                <li data-stage="pdf">PDF</li>
                <li data-stage="done">Selesai</li>
            </ol>
        </div>
        <span class="report-document-status" data-report-full-status role="status" aria-live="polite"></span>
    </form>
</section>
