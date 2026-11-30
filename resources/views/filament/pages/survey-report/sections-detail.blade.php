<section class="report-detail-section">
    <div class="detail-heading">
        <div>
            <span class="panel-overline">RINCIAN LAPORAN</span>
            <h2>Hasil berdasarkan bagian pertanyaan</h2>
            <p>Bagian dan subpertanyaan mengikuti template kuesioner yang digunakan pada program.</p>
        </div>
        <span class="detail-count">{{ count($report['sections']) }} bagian</span>
    </div>
    @forelse($report['sections'] as $sectionIndex => $section)
        <details class="section-accordion" @if($sectionIndex === 0) open @endif>
            <summary>
                <span class="section-index">{{ str_pad((string) ($sectionIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span class="section-summary-copy">
                    <strong>{{ $section['title'] }}</strong>
                    <small>{{ count($section['questions']) }} pertanyaan · {{ number_format($section['answer_count'], 0, ',', '.') }} jawaban terekam</small>
                </span>
                @if($section['index'] !== null)
                    <span class="score-pill">Indeks {{ number_format($section['index'], 1, ',', '.') }}</span>
                @endif
                <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 section-chevron" />
            </summary>
            <div class="section-table-wrap">
                <table class="section-table">
                    <caption class="section-table-caption">Rincian jawaban — {{ $section['title'] }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Subpertanyaan</th>
                            <th scope="col">Tipe jawaban</th>
                            <th scope="col">Respons</th>
                            <th scope="col">Rata-rata</th>
                            <th scope="col">Indeks</th>
                            <th scope="col">Sebaran jawaban</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($section['questions'] as $questionIndex => $question)
                            <tr>
                                <td class="question-cell" data-label="Subpertanyaan" title="{{ $question['label'] }}">
                                    <span class="question-copy">
                                        <span class="question-number">{{ $sectionIndex + 1 }}.{{ $questionIndex + 1 }}</span>
                                        <span class="question-label" title="{{ $question['label'] }}">{{ $question['label'] }}</span>
                                    </span>
                                </td>
                                <td data-label="Tipe jawaban"><span class="type-tag">{{ $question['type'] }}</span></td>
                                <td data-label="Respons">{{ number_format($question['answer_count'], 0, ',', '.') }}</td>
                                <td data-label="Rata-rata">
                                    @if($question['average_score'] !== null)
                                        <strong>{{ number_format($question['average_score'], 2, ',', '.') }}</strong>
                                    @else
                                        <span class="muted-dash">—</span>
                                    @endif
                                </td>
                                <td data-label="Indeks">
                                    @if($question['index'] !== null)
                                        <strong>{{ number_format($question['index'], 1, ',', '.') }}</strong>
                                    @else
                                        <span class="muted-dash">—</span>
                                    @endif
                                </td>
                                <td data-label="Sebaran jawaban">
                                    @forelse($question['distribution'] as $dist)
                                        <span class="dist-chip" title="{{ $dist['label'] }} · {{ $dist['count'] }} ({{ number_format($dist['pct'], 0) }}%)">
                                            {{ $dist['label'] }} · {{ $dist['count'] }} ({{ number_format($dist['pct'], 0) }}%)
                                        </span>
                                    @empty
                                        <span class="muted-dash">—</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @empty
        <div class="chart-note">Belum ada rincian jawaban yang dapat ditampilkan.</div>
    @endforelse
</section>

