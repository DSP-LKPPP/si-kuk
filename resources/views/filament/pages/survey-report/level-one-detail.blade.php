@php
    $detail = $report['level_one_detail'];
    $scopeNote = $report['section_grouping_meta']['scope_note'] ?? null;
    $formatNumber = static fn ($value, int $decimals = 0): string => number_format((float) $value, $decimals, ',', '.');
@endphp
<section class="report-detail-section" id="rp-level-one-detail">
    <div class="detail-heading">
        <div>
            <span class="panel-overline">RINCIAN LAPORAN · FORMAT REKAP EXCEL {{ $detail['sheet'] }}</span>
            <h2>Hasil berdasarkan bagian pertanyaan</h2>
            <p>Butir skala: Bobot, Kuantitas, Total (bobot × kuantitas), dan Rata-rata. Butir Ya/Tidak: Respon, Jumlah, %, dan Simpulan (% jawaban sesuai harapan). Setiap butir disertai Kluster.</p>
            @if($scopeNote)
                <p class="excel-scope-note">{{ $scopeNote }}</p>
            @endif
            @if(filled($report['section_grouping_meta']['unclustered_note'] ?? null))
                <p class="excel-scope-note">{{ $report['section_grouping_meta']['unclustered_note'] }}</p>
            @endif
        </div>
        <span class="detail-count">{{ count($detail['tables']) }} bagian</span>
    </div>

    @foreach($detail['tables'] as $tableIndex => $table)
        @php
            $hasScale = $table['has_scale'];
            $columns = $hasScale ? ['Bobot', 'Kuantitas', 'Total', 'Rata-rata'] : ['Respon', 'Jumlah', '%', 'Simpulan'];
        @endphp
        <details class="section-accordion" @if($tableIndex === 0) open @endif>
            <summary>
                <span class="section-index">{{ str_pad((string) ($tableIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span class="section-summary-copy">
                    <strong>{{ $table['title'] }}</strong>
                    <small>{{ count($table['rows']) }} butir</small>
                </span>
                <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 section-chevron" />
            </summary>
            <div class="excel-table-wrap">
                <table class="excel-table">
                    <caption class="section-table-caption">{{ $table['title'] }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">{{ $hasScale ? 'Pertanyaan' : 'Aspek Penilaian' }}</th>
                            @foreach($columns as $column)
                                <th scope="col" class="num">{{ $column }}</th>
                            @endforeach
                            <th scope="col">Kluster</th>
                        </tr>
                    </thead>
                    @foreach($table['rows'] as $row)
                        @php
                            if ($row['kind'] === 'scale') {
                                $lines = array_map(fn (array $weight): array => [$weight['label'], $formatNumber($weight['quantity']), $formatNumber($weight['total'])], $row['weights']);
                                $footer = ['Jumlah', $formatNumber($row['answer_count']), $formatNumber($row['score_total'])];
                                $summary = $row['average'] !== null ? $formatNumber($row['average'], 2) : '—';
                            } else {
                                $lines = array_map(fn (array $response): array => [$response['label'], $formatNumber($response['count']), $formatNumber($response['pct'], 1).'%'], $row['responses']);
                                $footer = ['Total', $formatNumber($row['answer_count']), $row['kind'] === 'yes_no' ? '100%' : ''];
                                $summary = $row['kind'] === 'yes_no' ? $formatNumber($row['conclusion'], 1).'%' : '—';
                            }
                            $rowSpan = count($lines) + 1;
                        @endphp
                        <tbody class="excel-item">
                            @foreach($lines as $lineIndex => [$lineLabel, $lineCount, $lineValue])
                                <tr>
                                    @if($lineIndex === 0)
                                        <td rowspan="{{ $rowSpan }}" class="excel-no">{{ $row['number'] }}</td>
                                        <td rowspan="{{ $rowSpan }}" class="excel-question">{{ $row['label'] }}</td>
                                    @endif
                                    <td>{{ $lineLabel }}</td>
                                    <td class="num">{{ $lineCount }}</td>
                                    <td class="num">{{ $lineValue }}</td>
                                    @if($lineIndex === 0)
                                        <td rowspan="{{ $rowSpan }}" class="num excel-summary">
                                            <strong>{{ $summary }}</strong>
                                            @if($row['kind'] === 'yes_no')
                                                <small>harapan: {{ $row['expected_answer'] }}</small>
                                            @endif
                                        </td>
                                        <td rowspan="{{ $rowSpan }}" class="excel-cluster">{{ $row['cluster'] }}</td>
                                    @endif
                                </tr>
                            @endforeach
                            <tr class="excel-total">
                                <td>{{ $footer[0] }}</td>
                                <td class="num">{{ $footer[1] }}</td>
                                <td class="num">{{ $footer[2] }}</td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            </div>
        </details>
    @endforeach

    <div class="excel-cluster-summary">
        <h3>Ringkasan nilai kluster</h3>
        <div class="excel-table-wrap">
            <table class="excel-table">
                <caption class="section-table-caption">Ringkasan nilai kluster</caption>
                <thead>
                    <tr>
                        <th scope="col">Kluster</th>
                        <th scope="col" class="num">Jumlah butir</th>
                        <th scope="col" class="num">Rata-rata</th>
                        <th scope="col" class="num">Nilai (0–100)</th>
                        <th scope="col">Perhitungan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detail['clusters'] as $cluster)
                        <tr>
                            <td><strong>{{ $cluster['title'] }}</strong></td>
                            <td class="num">{{ $formatNumber($cluster['question_count']) }}</td>
                            <td class="num">{{ $cluster['average_score'] !== null ? $formatNumber($cluster['average_score'], 2) : '—' }}</td>
                            <td class="num"><strong>{{ $cluster['value'] !== null ? $formatNumber($cluster['value'], 1) : '—' }}</strong></td>
                            <td>{{ $cluster['metric'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
