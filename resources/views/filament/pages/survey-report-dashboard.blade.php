<x-filament-panels::page>
    @php
        $kpi = $report['kpis'];
        $att = $report['attendance'];
        $breakdownMeta = match ($audience) {
            'peserta' => [
                'age_group' => ['Kelompok usia', 'Profil responden', 'pie'],
                'occupation' => ['Pekerjaan / jabatan', 'Profil responden', 'bar'],
                'education' => ['Pendidikan terakhir', 'Profil responden', 'pie'],
                'institution' => ['Instansi asal peserta', 'Asal peserta', 'bar'],
                'execution_label' => ['Pelaksana uji kompetensi', 'Penyelenggaraan', 'bar'],
                'main_proctor_name' => ['Pengawas / breakout room', 'Penyelenggaraan', 'bar'],
                'location' => ['Lokasi pelaksanaan / TUK', 'Penyelenggaraan', 'bar'],
            ],
            default => [
                'institution' => ['Instansi / asal responden', 'Asal responden', 'bar'],
                'execution_label' => ['Pelaksana uji kompetensi', 'Penyelenggaraan', 'bar'],
                'location' => ['Lokasi pelaksanaan / TUK', 'Penyelenggaraan', 'bar'],
            ],
        };
        $heroText = match ($audience) {
            'pengawas' => 'Ringkasan penilaian pengawas atas kesiapan TUK, ketertiban ujian, dan kehadiran peserta. Bandingkan antar mode, level, program, dan periode.',
            'pelaksana' => 'Ringkasan evaluasi penyelenggara / pelaksana uji kompetensi onsite, termasuk kesiapan sarana, koordinasi, dan kendala yang dilaporkan.',
            'asesor' => 'Ringkasan penilaian asesor kompetensi atas pelaksanaan ujian, sarana & prasarana, Materi Uji Kompetensi, serta self declare asesor.',
            'tim_layanan' => 'Ringkasan penilaian Tim Layanan LKPP atas pendaftaran, pelaksanaan ujian, Materi Uji Kompetensi, asesor, dan pengawas ujian.',
            default => 'Ringkasan hasil evaluasi peserta Uji Kompetensi PBJP: kepuasan per aspek, profil responden, asal instansi, dan kendala yang dialami.',
        };
    @endphp

    <div class="kuk-report space-y-6">
        @include('filament.pages.survey-report.tabs')

        @include('filament.pages.survey-report.hero')

        @include('filament.pages.survey-report.download')

        @include('filament.pages.survey-report.filters')

        @include('filament.pages.survey-report.kpis')

        @if($kpi['responses'] === 0)
            <section class="report-empty">
                <span class="empty-chart-icon"><x-filament::icon icon="heroicon-o-chart-bar-square" class="h-7 w-7" /></span>
                @if($tabResponses > 0)
                    <h2>Belum ada hasil untuk filter ini</h2>
                    <p>Ada {{ number_format($tabResponses, 0, ',', '.') }} respons {{ $audienceLabel }} {{ $this->reportLevelShortName }}, tetapi tidak ada yang cocok dengan filter yang dipilih.</p>
                    <a href="{{ $this->tabUrl($this->reportLevel, $this->reportAudience, keepPeriod: false) }}" class="empty-reset">Tampilkan semua data</a>
                @else
                    <h2>Belum ada respons {{ $audienceLabel }} {{ $this->reportLevelShortName }}</h2>
                    <p>Grafik terisi otomatis setelah ada kuesioner yang dikirim atau hasil yang diimpor.</p>
                @endif
            </section>
        @else
            @include('filament.pages.survey-report.charts')

            @if(! empty($report['level_one_detail']))
                @include('filament.pages.survey-report.level-one-detail')
            @else
                @include('filament.pages.survey-report.sections-detail')
            @endif
        @endif

        @include('filament.pages.survey-report.floating-menus')
    </div>

    @include('filament.pages.survey-report.report-book')

    @once
        <script src="https://code.highcharts.com/highcharts.js"></script>
        <script src="https://code.highcharts.com/modules/exporting.js"></script>
        <script src="https://code.highcharts.com/modules/export-data.js"></script>
        <script src="https://code.highcharts.com/modules/full-screen.js"></script>
        <script src="https://code.highcharts.com/modules/offline-exporting.js"></script>
        <script src="https://code.highcharts.com/modules/accessibility.js"></script>
        <script src="{{ asset('vendor/xlsx.full.min.js') }}"></script>
        <script src="{{ asset('vendor/html2pdf.bundle.min.js') }}"></script>
        <script>
            (function() {
                if (typeof window.XLSX === 'undefined' && typeof XLSX !== 'undefined') {
                    window.XLSX = XLSX;
                }
                if (typeof window.XLSX === 'undefined') {
                    const s = document.createElement('script');
                    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
                    s.onload = function() {
                        if (typeof window.XLSX === 'undefined' && typeof XLSX !== 'undefined') {
                            window.XLSX = XLSX;
                        }
                    };
                    document.head.appendChild(s);
                }
                if (typeof window.html2pdf === 'undefined' && typeof html2pdf !== 'undefined') {
                    window.html2pdf = html2pdf;
                }
                if (typeof window.html2pdf === 'undefined') {
                    const s2 = document.createElement('script');
                    s2.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
                    s2.onload = function() {
                        if (typeof window.html2pdf === 'undefined' && typeof html2pdf !== 'undefined') {
                            window.html2pdf = html2pdf;
                        }
                    };
                    document.head.appendChild(s2);
                }
            })();
        </script>
    @endonce

    @include('filament.pages.survey-report.styles')
    @include('filament.pages.survey-report.scripts')
</x-filament-panels::page>
