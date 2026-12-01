@php
    $calendarPeriodIsApplied = in_array($period, ['quarter', 'year'], true);
    $downloadPeriodOption = $period === 'year' ? 'year' : 'quarter-'.$quarter;
    $downloadTitle = match ($period) {
        'quarter' => 'Data Laporan TW '.$quarter.' '.$year,
        'year' => 'Data Laporan Tahunan '.$year,
        default => 'Pilih Periode Data Laporan',
    };
    $downloadButtonLabel = match ($period) {
        'quarter' => 'Unduh Data Laporan TW '.$quarter.' '.$year.' (PDF)',
        'year' => 'Unduh Data Laporan Tahunan '.$year.' (PDF)',
        default => 'Unduh Data Laporan PDF',
    };
@endphp

<section
    class="report-download-card"
    aria-labelledby="report-download-title"
    data-report-download-card
    data-active-period="{{ $calendarPeriodIsApplied ? $period : '' }}"
    data-active-year="{{ $year }}"
    data-active-quarter="{{ $quarter }}"
>
    <div class="report-download-copy">
        <span class="report-download-eyebrow">UNDUH DATA LAPORAN</span>
        <h2 id="report-download-title" data-report-download-title>{{ $downloadTitle }}</h2>
        <p>PDF memuat ringkasan, setiap grafik beserta tabel datanya, dan rincian jawaban sesuai periode terpilih.</p>
        <p class="report-download-hint" data-report-download-hint>
            @if($calendarPeriodIsApplied)
                Periode ini sudah diterapkan. Pilih periode lain dan tekan Terapkan pilihan untuk memperbarui dashboard.
                Unduh Data Laporan yang aktif melalui tombol di sini.
            @else
                Pilih TW atau Tahunan, lalu tekan Terapkan pilihan. Setelah data dimuat, tombol unduh tersedia di card ini.
            @endif
        </p>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="report-download-form">
        <input type="hidden" name="mode" value="{{ $mode }}" />
        @foreach($levelIds as $levelId)
            <input type="hidden" name="levels[]" value="{{ $levelId }}" />
        @endforeach
        @foreach($programIds as $programId)
            <input type="hidden" name="programs[]" value="{{ $programId }}" />
        @endforeach

        <div class="report-download-fields">
            <label>
                <span>Pilih periode data</span>
                <select data-report-download-period>
                    <option value="quarter-1" @selected($downloadPeriodOption === 'quarter-1')>TW 1 · Jan–Mar</option>
                    <option value="quarter-2" @selected($downloadPeriodOption === 'quarter-2')>TW 2 · Apr–Jun</option>
                    <option value="quarter-3" @selected($downloadPeriodOption === 'quarter-3')>TW 3 · Jul–Sep</option>
                    <option value="quarter-4" @selected($downloadPeriodOption === 'quarter-4')>TW 4 · Okt–Des</option>
                    <option value="year" @selected($downloadPeriodOption === 'year')>Tahunan</option>
                </select>
            </label>
            <label>
                <span>Tahun</span>
                <input type="number" name="year" min="1900" max="{{ now()->year + 1 }}" value="{{ $year }}" inputmode="numeric" required data-report-download-year />
            </label>
        </div>
        <input type="hidden" name="period" value="{{ $period === 'year' ? 'year' : 'quarter' }}" data-report-period-value />
        <input type="hidden" name="quarter" value="{{ $quarter }}" data-report-quarter-value />

        <div class="report-download-actions">
            <button type="submit" class="report-period-apply-button" data-report-apply-period @if($calendarPeriodIsApplied) hidden @endif>
                <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4" />
                <span>Terapkan pilihan</span>
            </button>
            <button type="button" class="report-document-button" data-report-full-export @if(! $calendarPeriodIsApplied) hidden @endif>
                <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-4 w-4" />
                <span>{{ $downloadButtonLabel }}</span>
            </button>
            <span class="report-document-status" data-report-full-status role="status" aria-live="polite"></span>
        </div>
    </form>
</section>
