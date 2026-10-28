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
            default => 'Ringkasan hasil evaluasi peserta Uji Kompetensi PBJP: kepuasan per aspek, profil responden, asal instansi, dan kendala yang dialami.',
        };
    @endphp

    <div class="kuk-report space-y-6">
        @include('filament.pages.survey-report.hero')

        @include('filament.pages.survey-report.filters')

        @include('filament.pages.survey-report.kpis')

        @if($kpi['responses'] === 0)
            <section class="report-empty">
                <span class="empty-chart-icon"><x-filament::icon icon="heroicon-o-chart-bar-square" class="h-7 w-7" /></span>
                <h2>Belum ada hasil untuk filter ini</h2>
                <p>Coba pilih mode, level, program, atau periode yang berbeda. Grafik akan terisi otomatis ketika ada hasil kuesioner {{ strtolower($audienceLabel) }} berstatus terkirim (termasuk hasil import).</p>
                <a href="{{ url()->current() }}" class="empty-reset">Tampilkan semua data</a>
            </section>
        @else
            @include('filament.pages.survey-report.charts')

            @include('filament.pages.survey-report.sections-detail')
        @endif

        @include('filament.pages.survey-report.floating-menus')
    </div>

    @once
        <script src="https://code.highcharts.com/highcharts.js"></script>
        <script src="https://code.highcharts.com/modules/exporting.js"></script>
        <script src="https://code.highcharts.com/modules/export-data.js"></script>
        <script src="https://code.highcharts.com/modules/full-screen.js"></script>
        <script src="https://code.highcharts.com/modules/offline-exporting.js"></script>
        <script src="https://code.highcharts.com/modules/accessibility.js"></script>
    @endonce

    @include('filament.pages.survey-report.styles')
    @include('filament.pages.survey-report.scripts')
</x-filament-panels::page>
