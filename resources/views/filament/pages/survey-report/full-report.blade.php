@php
    $reportKpis = $report['kpis'];
    $reportPeriodTitle = match ($period) {
        'quarter' => 'DATA LAPORAN TW '.$quarter.' '.$year,
        'year' => 'DATA LAPORAN TAHUNAN '.$year,
        default => 'DATA LAPORAN KUESIONER',
    };
@endphp

<template id="full-report-template" data-audience="{{ $audienceLabel }}" data-period="{{ $this->getPeriodLabel() }}">
    <main class="formal-report">
        <section class="formal-cover">
            <header class="formal-brand">
                <span class="formal-brand-mark">LKPP</span>
                <span>
                    <strong>Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah</strong>
                    <small>Sistem Informasi Kuesioner Uji Kompetensi</small>
                </span>
            </header>

            <div class="formal-cover-title">
                <span class="formal-cover-eyebrow">DATA AGREGAT KUESIONER</span>
                <h1>DATA LAPORAN</h1>
                <h2>{{ strtoupper($audienceLabel) }}</h2>
                <p class="formal-period">{{ $this->getPeriodLabel() }}</p>
            </div>

            <div class="formal-cover-context">
                <span><strong>Mode ujian:</strong> {{ $this->getModeLabel() }}</span>
                <span><strong>Level:</strong> {{ $this->getLevelLabel() }}</span>
                <span><strong>Program:</strong> {{ $this->getProgramLabel() }}</span>
                <span><strong>Total respons:</strong> {{ number_format($reportKpis['responses'], 0, ',', '.') }}</span>
            </div>

            <footer class="formal-cover-footer">
                <strong>{{ $reportPeriodTitle }}</strong>
                <span>Data ringkasan, grafik beserta tabelnya, dan rincian jawaban agregat.</span>
                <span>Dicetak {{ now()->translatedFormat('d F Y') }}</span>
            </footer>
        </section>

        <section class="formal-page">
            <span class="formal-overline">DATA RINGKAS</span>
            <h1>Ringkasan Data</h1>
            <table class="formal-summary-table">
                <tbody>
                    <tr>
                        <th>Total respons</th>
                        <td>{{ number_format($reportKpis['responses'], 0, ',', '.') }}</td>
                        <th>Program dengan respons</th>
                        <td>{{ number_format($reportKpis['programs'], 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Jawaban terekam</th>
                        <td>{{ number_format($reportKpis['answers'], 0, ',', '.') }}</td>
                        <th>Kelengkapan rata-rata</th>
                        <td>{{ number_format($reportKpis['completion'], 1, ',', '.') }}%</td>
                    </tr>
                    <tr>
                        <th>Indeks penilaian</th>
                        <td>{{ $reportKpis['index'] !== null ? number_format($reportKpis['index'], 1, ',', '.').'/100' : '—' }}</td>
                        <th>Responden melaporkan kendala</th>
                        <td>{{ number_format($reportKpis['issues'], 0, ',', '.') }} ({{ number_format($reportKpis['issue_rate'], 1, ',', '.') }}%)</td>
                    </tr>
                    <tr>
                        <th>Periode</th>
                        <td>{{ $this->getPeriodLabel() }}</td>
                        <th>Mode ujian</th>
                        <td>{{ $this->getModeLabel() }}</td>
                    </tr>
                    <tr>
                        <th>Level</th>
                        <td>{{ $this->getLevelLabel() }}</td>
                        <th>Program</th>
                        <td>{{ $this->getProgramLabel() }}</td>
                    </tr>
                </tbody>
            </table>
            <p class="formal-data-note">
                Sumber data: respons kuesioner berstatus terkirim atau selesai. Tanggal pelaksanaan digunakan
                jika tersedia; jika tidak, tanggal pengiriman menjadi acuan. Data ditampilkan secara agregat.
            </p>
        </section>

        <section class="formal-page formal-analysis">
            <span class="formal-overline">VISUALISASI DATA</span>
            <h1>Grafik dan Tabel Data</h1>
            <div class="formal-chart-list" data-formal-chart-list>
                @if($reportKpis['responses'] === 0)
                    <p class="formal-empty">Belum ada data pada periode dan filter yang dipilih.</p>
                @endif
            </div>
        </section>

        <section class="formal-page formal-details">
            <span class="formal-overline">DATA PER BAGIAN</span>
            <h1>Rincian Jawaban</h1>
            @forelse($report['sections'] as $section)
                <article class="formal-section-detail">
                    <h2>{{ $loop->iteration }}. {{ $section['title'] }}</h2>
                    <p class="formal-section-meta">
                        {{ count($section['questions']) }} pertanyaan ·
                        {{ number_format($section['answer_count'], 0, ',', '.') }} jawaban
                        @if($section['index'] !== null)
                            · Indeks {{ number_format($section['index'], 1, ',', '.') }}
                        @endif
                    </p>
                    <table class="formal-question-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Pertanyaan</th>
                                <th>Respons</th>
                                <th>Rata-rata</th>
                                <th>Indeks</th>
                                <th>Sebaran jawaban</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['questions'] as $question)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <strong>{{ $question['label'] }}</strong>
                                        <small>{{ $question['type'] }}</small>
                                    </td>
                                    <td>{{ number_format($question['answer_count'], 0, ',', '.') }}</td>
                                    <td>{{ $question['average_score'] !== null ? number_format($question['average_score'], 2, ',', '.') : '—' }}</td>
                                    <td>{{ $question['index'] !== null ? number_format($question['index'], 1, ',', '.') : '—' }}</td>
                                    <td>
                                        @forelse($question['distribution'] as $distribution)
                                            <span>
                                                {{ $distribution['label'] }}:
                                                {{ number_format($distribution['count'], 0, ',', '.') }}
                                                ({{ number_format($distribution['pct'], 1, ',', '.') }}%)
                                            </span>@unless($loop->last)<br>@endunless
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </article>
            @empty
                <p class="formal-empty">Belum ada rincian jawaban pada periode dan filter yang dipilih.</p>
            @endforelse
            <p class="formal-privacy-note">
                Identitas dan jawaban individual tidak disertakan dalam data laporan ini.
            </p>
        </section>
    </main>
</template>
