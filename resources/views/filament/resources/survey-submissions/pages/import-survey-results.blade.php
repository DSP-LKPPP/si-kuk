<x-filament-panels::page>
    <div class="kuk-import space-y-6">
        <section class="import-hero">
            <div>
                <span class="import-eyebrow">MIGRASI DATA LAMA</span>
                <h1>Import hasil kuesioner</h1>
                <p>Unggah file Google Forms / Excel, bersihkan jawaban yang tidak konsisten, cocokkan pertanyaan, lalu tinjau hasil sebelum import. Setiap perubahan hanya diterapkan pada data yang disimpan; file sumber tetap utuh.</p>
            </div>
            <div class="import-hero-icon" aria-hidden="true">⇧</div>
        </section>

        <x-filament::section heading="Alur import" description="Ikuti urutan ini agar data lama masuk ke program dan pertanyaan yang benar.">
            <div class="import-steps">
                <div><span>01</span><strong>Unggah file</strong><small>XLSX atau CSV</small></div>
                <div><span>02</span><strong>Bersihkan data</strong><small>Samakan / kosongkan nilai</small></div>
                <div><span>03</span><strong>Persiapan data</strong><small>Cocokkan kolom dan tipe jawaban</small></div>
                <div><span>04</span><strong>Preview & import</strong><small>Tinjau sebelum diproses</small></div>
                <div><span>05</span><strong>Verifikasi</strong><small>Periksa hasil dan kegagalan</small></div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Perintah terminal untuk import lama" description="Import diproses di background supaya request web tidak menunggu sampai timeout. Jalankan worker di terminal terpisah.">
            <div class="import-command-list">
                <div><span>1</span><div><strong>Pastikan queue menggunakan database</strong><code>QUEUE_CONNECTION=database</code><small>Atur di .env: QUEUE_CONNECTION=database dan DB_QUEUE_RETRY_AFTER=3700. Jika tabel jobs belum ada, jalankan php artisan migrate.</small></div><button type="button" onclick="navigator.clipboard?.writeText('QUEUE_CONNECTION=database')" aria-label="Salin pengaturan queue">Salin</button></div>
                <div><span>2</span><div><strong>Jalankan worker</strong><code>php artisan queue:work --timeout=3600 --tries=1</code><small>Biarkan terminal ini tetap berjalan selama import. Jangan menutup terminal sebelum selesai.</small></div><button type="button" onclick="navigator.clipboard?.writeText('php artisan queue:work --timeout=3600 --tries=1')" aria-label="Salin perintah worker">Salin</button></div>
                <div><span>3</span><div><strong>Bersihkan cache setelah mengganti kode</strong><code>php artisan optimize:clear</code><small>Tidak perlu memasang package tambahan untuk preview ini.</small></div><button type="button" onclick="navigator.clipboard?.writeText('php artisan optimize:clear')" aria-label="Salin perintah cache">Salin</button></div>
            </div>
        </x-filament::section>

        {{ $this->form }}

        @if($hasPreview && ! $previewDialogOpen)
            <div class="import-reopen-preview">
                <div><strong>Preview file sudah tersedia</strong><p>Buka kembali dialog untuk melihat analisis atau isi file seperti spreadsheet.</p></div>
                <button type="button" wire:click="openPreviewDialog">Buka preview</button>
            </div>
        @endif

        @if($hasPreview && $previewDialogOpen)
            @php
                $analysis = $preview['analysis'] ?? [];
                $scoreColumns = $analysis['score_columns'] ?? [];
                $cleaningProfiles = $this->cleaningProfiles();
                $maxScore = max(1, (float) collect($scoreColumns)->max('average'));
                $excelColumnName = function (int $number): string {
                    $name = '';
                    while ($number > 0) {
                        $remainder = ($number - 1) % 26;
                        $name = chr(65 + $remainder) . $name;
                        $number = intdiv($number - 1, 26);
                    }
                    return $name;
                };
            @endphp
            <div class="import-preview-backdrop">
                <section class="import-preview-dialog {{ $previewDialogMaximized ? 'is-maximized' : '' }} {{ $previewDialogMinimized ? 'is-minimized' : '' }}" role="dialog" aria-modal="true" aria-label="Preview file import">
                    <header class="import-preview-dialog-header">
                        <div class="import-preview-dialog-title"><span class="import-preview-file-icon">▦</span><div><strong>Preview file import</strong><small>{{ $this->uploadedFileName() }} · {{ number_format((int) ($preview['total_rows'] ?? 0), 0, ',', '.') }} baris data</small></div></div>
                        <div class="import-window-controls">
                            <button type="button" wire:click="minimizePreviewDialog" title="Minimalkan" aria-label="Minimalkan dialog">−</button>
                            <button type="button" wire:click="maximizePreviewDialog" title="Maksimalkan / pulihkan" aria-label="Maksimalkan dialog">{{ $previewDialogMaximized ? '❐' : '□' }}</button>
                            <button type="button" wire:click="closePreviewDialog" title="Tutup" aria-label="Tutup dialog">×</button>
                        </div>
                    </header>

                    @if(! $previewDialogMinimized)
                        <nav class="import-preview-tabs" aria-label="Tab preview">
                            <button type="button" wire:click="setPreviewTab('analysis')" class="{{ $previewTab === 'analysis' ? 'is-active' : '' }}"><span>◔</span> Analisis awal</button>
                            <button type="button" wire:click="setPreviewTab('cleaning')" class="{{ $previewTab === 'cleaning' ? 'is-active' : '' }}"><span>✎</span> Pembersihan data <small>{{ $this->cleaningIssueCount() > 0 ? $this->cleaningIssueCount().' perlu ditinjau' : count($cleaningProfiles).' kolom' }}</small></button>
                            <button type="button" wire:click="setPreviewTab('configuration')" class="{{ $previewTab === 'configuration' ? 'is-active' : '' }}"><span>⚙</span> Persiapan data</button>
                            <button type="button" wire:click="setPreviewTab('preview')" class="{{ $previewTab === 'preview' ? 'is-active' : '' }}"><span>▦</span> Preview file <small>{{ count($preview['headers'] ?? []) }} kolom</small></button>
                            @if($importBatchId)<button type="button" wire:click="setPreviewTab('progress')" class="{{ $previewTab === 'progress' ? 'is-active' : '' }}"><span>↗</span> Progres import</button>@endif
                        </nav>
                        <div class="import-preview-dialog-body">
                            @if($cleaningReviewDialogOpen)
                                <div class="import-cleaning-alert-backdrop">
                                    <section class="import-cleaning-alert" role="alertdialog" aria-modal="true" aria-labelledby="cleaning-alert-title">
                                        <span aria-hidden="true">!</span>
                                        <h2 id="cleaning-alert-title">Data perlu diperbaiki</h2>
                                        <p>{{ number_format($this->cleaningIssueCount(), 0, ',', '.') }} nilai belum valid untuk tipe pertanyaan tujuan. Persiapan data tetap terkunci sampai setiap nilai diperbaiki atau dikosongkan.</p>
                                        <button type="button" wire:click="closeCleaningReviewDialog">Tinjau nilai sekarang</button>
                                    </section>
                                </div>
                            @endif
                            @if($previewTab === 'analysis')
                                <div class="import-analysis-tab">
                                    <div class="import-kpis">
                                        <article><span>Baris data</span><strong>{{ number_format((int) ($analysis['row_count'] ?? $preview['total_rows'] ?? 0), 0, ',', '.') }}</strong><small>Respons terdeteksi</small></article>
                                        <article><span>Kolom</span><strong>{{ number_format((int) ($analysis['column_count'] ?? count($preview['headers'] ?? [])), 0, ',', '.') }}</strong><small>Header pada file</small></article>
                                        <article><span>Kolom skala / angka</span><strong>{{ number_format((int) ($analysis['score_count'] ?? 0), 0, ',', '.') }}</strong><small>Dapat dianalisis sebagai skor</small></article>
                                        <article><span>Kolom metadata</span><strong>{{ number_format((int) ($analysis['metadata_count'] ?? 0), 0, ',', '.') }}</strong><small>Tanggal, lokasi, nama, dll.</small></article>
                                    </div>
                                    @if(!empty($analysis['audience_hint']))
                                        <div class="import-warning"><strong>Petunjuk jenis responden:</strong> sistem mendeteksi banyak kolom terkait {{ $analysis['audience_hint'] === 'pengawas' ? 'Pengawas Ujian' : 'Pelaksana Uji Kompetensi' }}. Pastikan pilihan <em>Template responden</em> sesuai sebelum import.</div>
                                    @endif
                                    @if(count($scoreColumns))
                                        <div class="import-chart-panel">
                                            <div class="import-chart-heading"><div><span>ANALISIS AWAL</span><h3>Rata-rata nilai pada file</h3><p>Grafik berdasarkan baris yang terbaca pada file ini, bukan hasil seluruh database.</p></div><span class="import-chart-note">{{ count($scoreColumns) }} kolom skor</span></div>
                                            <div id="legacy-import-score-chart" class="import-chart" wire:ignore x-init="$nextTick(() => window.renderLegacyImportCharts?.())" data-scores="{{ e(json_encode($scoreColumns, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)) }}"></div>
                                            <div class="import-score-fallback">
                                                @foreach($scoreColumns as $score)
                                                    <div class="score-row"><div class="score-label" title="{{ $score['label'] }}">{{ \Illuminate\Support\Str::limit($score['label'], 105) }}</div><div class="score-track"><span style="width: {{ min(100, max(0, ((float) $score['average'] / max(5, $maxScore)) * 100)) }}%"></span></div><strong>{{ number_format((float) $score['average'], 2, ',', '.') }}</strong></div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <div class="import-empty-analysis"><strong>Belum ada kolom numerik yang bisa digrafikkan.</strong><p>Anda tetap dapat memeriksa isi file pada tab berikutnya dan mengatur tipe input saat memilih form otomatis.</p></div>
                                    @endif
                                    @if(count($analysis['metadata_columns'] ?? []))
                                        <div class="import-detected-columns"><h3>Kolom metadata yang dikenali</h3><div class="detected-chip-list">@foreach($analysis['metadata_columns'] as $column)<span><i></i>{{ $column['label'] }} <small>→ {{ str_replace(['metadata:', 'respondent_', 'timestamp'], '', $column['target']) }}</small></span>@endforeach</div></div>
                                    @endif
                                    @if(count($analysis['empty_columns'] ?? []))
                                        <div class="import-warning"><strong>Perhatian:</strong> {{ count($analysis['empty_columns']) }} kolom tidak memiliki nilai. Periksa sebelum import.</div>
                                    @endif
                                </div>
                            @elseif($previewTab === 'cleaning')
                                <div class="import-cleaning-tab">
                                    <div class="import-cleaning-intro">
                                        <strong>Tinjau jawaban berdasarkan tipe pertanyaan tujuan</strong>
                                        <p>Pemeriksaan tidak hanya untuk jawaban Iya/Tidak. Pilihan harus cocok dengan opsi, angka dan skala harus valid, tanggal/waktu harus benar, dan jawaban kotak centang/kisi harus cocok dengan pilihannya. Nilai yang belum jelas dapat dikoreksi atau dijadikan kosong tanpa menghapus baris responden.</p>
                                        @if($this->cleaningIssueCount() > 0)
                                            <div id="cleaning-continue-help" class="import-cleaning-issue-summary" role="status"><strong>{{ number_format($this->cleaningIssueCount(), 0, ',', '.') }} nilai perlu ditinjau.</strong> Persiapan data terkunci sampai semua nilai valid, dikoreksi, atau dikosongkan.</div>
                                        @else
                                            <div id="cleaning-continue-help" class="import-cleaning-ready" role="status"><strong>Semua nilai sudah sesuai.</strong> Anda dapat melanjutkan ke Persiapan data.</div>
                                        @endif
                                    </div>
                                    @forelse($cleaningProfiles as $profileIndex => $profile)
                                        <section class="import-cleaning-question">
                                            <header><div><small>{{ strtoupper($this->cleaningTypeLabel($profile['type'])) }} · KOLOM JAWABAN</small><strong>{{ $profile['source'] }}</strong></div><span>{{ count($profile['options']) }} pilihan tujuan</span></header>
                                            @if(count($profile['options']))
                                                <div class="import-cleaning-options"><span>Pilihan yang akan dipakai:</span>@foreach($profile['options'] as $option)<strong>{{ $option }}</strong>@endforeach</div>
                                            @endif
                                            @if($profile['omitted_distinct_count'] > 0)
                                                <div class="import-warning"><strong>Perlu tindakan:</strong> {{ number_format($profile['omitted_distinct_count'], 0, ',', '.') }} nilai unik tambahan tidak dapat ditampilkan sekaligus. Persiapan data dikunci agar nilai tersebut tidak lolos tanpa pemeriksaan. Pecah file menjadi beberapa bagian dengan header yang sama, lalu unggah setiap bagian secara terpisah.</div>
                                            @endif
                                            <div class="import-cleaning-table-wrap">
                                                <table class="import-cleaning-table">
                                                    <thead><tr><th>Nilai pada file</th><th>Jumlah baris</th><th>Status</th><th>Tindakan</th></tr></thead>
                                                    <tbody>
                                                        @foreach($profile['values'] as $valueIndex => $value)
                                                            <tr>
                                                                <td><code>{{ $value['value'] }}</code></td>
                                                                <td>{{ number_format((int) $value['count'], 0, ',', '.') }}</td>
                                                                <td><span class="import-cleaning-status {{ $this->isCleaningValueResolved($profileIndex, $valueIndex) ? 'is-resolved' : 'is-review' }}">{{ $this->cleaningValueStatusLabel($profileIndex, $valueIndex) }}</span></td>
                                                                <td>
                                                                    <select wire:model.live="data.cleaning_actions.{{ $profileIndex }}.{{ $valueIndex }}" aria-label="Tindakan untuk nilai {{ $value['value'] }}">
                                                                        <option value="review">Pilih tindakan</option>
                                                                        <option value="keep" @disabled(! $value['is_valid'])>Pertahankan nilai asli</option>
                                                                        <option value="skip">Jadikan jawaban kosong</option>
                                                                        @foreach($profile['options'] as $optionIndex => $option)
                                                                            <option value="map:{{ $optionIndex }}">Samakan menjadi “{{ $option }}”</option>
                                                                        @endforeach
                                                                        <option value="replace">Koreksi dengan nilai lain</option>
                                                                    </select>
                                                                    @if(($data['cleaning_actions'][$profileIndex][$valueIndex] ?? '') === 'replace')
                                                                        <input type="text" class="import-cleaning-replacement" wire:model.live.debounce.300ms="data.cleaning_replacements.{{ $profileIndex }}.{{ $valueIndex }}" placeholder="{{ $profile['type'] === 'date' ? 'Contoh: 2026-10-20' : ($profile['type'] === 'time' ? 'Contoh: 09:30' : (in_array($profile['type'], ['number', 'linear_scale', 'rating'], true) ? 'Masukkan angka yang valid' : (in_array($profile['type'], ['checkbox', 'checkbox_grid'], true) ? 'Pisahkan setiap pilihan dengan koma' : 'Masukkan nilai yang sesuai tipe jawaban'))) }}" aria-label="Nilai koreksi untuk {{ $value['value'] }}" />
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </section>
                                    @empty
                                        <div class="import-empty-analysis"><strong>Tidak ada kolom bertipe khusus yang perlu dibersihkan</strong><p>Jawaban teks bebas tetap dipertahankan. Kolom lain akan diperiksa setelah dipetakan ke pertanyaan tujuan pada tahap Persiapan data.</p></div>
                                    @endforelse
                                </div>
                            @elseif($previewTab === 'configuration')
                                <div class="import-config-tab">
                                    <div class="import-config-intro"><strong>Persiapan data sebelum import</strong><p>Cocokkan kolom sumber dengan pertanyaan tujuan dan pastikan jenis jawabannya sesuai. Jika pemetaan atau tipe jawaban berubah, kembali ke Pembersihan data untuk memeriksa ulang nilainya.</p></div>
                                    @if(($data['mode'] ?? 'existing') === 'existing')
                                        <div class="import-config-list">
                                            @forelse(($data['mapping'] ?? []) as $index => $mapping)
                                                <div class="import-config-row"><div><small>KOLOM SUMBER {{ $index + 1 }}</small><strong>{{ $mapping['source_label'] ?? $mapping['source'] ?? 'Kolom' }}</strong></div><label>Simpan sebagai<select wire:model.live="data.mapping.{{ $index }}.target">@foreach($this->mappingOptions() as $target => $label)<option value="{{ $target }}">{{ $label }}</option>@endforeach</select></label></div>
                                            @empty<div class="import-empty-analysis"><strong>Pemetaan belum tersedia</strong><p>Lakukan preview ulang untuk membuat pemetaan.</p></div>@endforelse
                                        </div>
                                    @else
                                        <div class="import-config-list">
                                            @forelse(($data['new_questions'] ?? []) as $index => $question)
                                                <article class="import-question-config">
                                                    <div class="import-question-config-head"><span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span><div><small>PERTANYAAN DARI KOLOM</small><strong>{{ $question['source'] ?? $question['label'] ?? 'Kolom' }}</strong></div></div>
                                                    <label>Label pertanyaan<input type="text" wire:model.live="data.new_questions.{{ $index }}.label" /></label>
                                                    <label>Jenis jawaban<select wire:model.live="data.new_questions.{{ $index }}.type"><option value="text">Jawaban singkat</option><option value="textarea">Paragraf</option><option value="radio">Pilihan ganda</option><option value="checkbox">Kotak centang</option><option value="select">Drop-down</option><option value="file">Upload file</option><option value="linear_scale">Skala linear</option><option value="rating">Rating</option><option value="multiple_grid">Kisi pilihan ganda</option><option value="checkbox_grid">Petak kotak centang</option><option value="date">Tanggal</option><option value="time">Waktu</option><option value="number">Angka</option></select></label>
                                                    @if(in_array($question['type'] ?? 'text', ['radio','checkbox','select'], true))<label>Pilihan jawaban<textarea rows="3" wire:model.live="data.new_questions.{{ $index }}.options_text" placeholder="Sangat Baik&#10;Baik&#10;Cukup&#10;Kurang"></textarea><small>Satu pilihan per baris.</small></label>@endif
                                                    @if(($question['type'] ?? '') === 'linear_scale')<div class="import-config-two"><label>Skala minimum<select wire:model.live="data.new_questions.{{ $index }}.config.scale_min"><option value="0">0</option><option value="1">1</option></select></label><label>Skala maksimum<select wire:model.live="data.new_questions.{{ $index }}.config.scale_max"><option value="3">3</option><option value="4">4</option><option value="5">5</option><option value="7">7</option><option value="10">10</option></select></label><label>Label minimum<input type="text" wire:model.live="data.new_questions.{{ $index }}.config.min_label" placeholder="Sangat tidak puas" /></label><label>Label maksimum<input type="text" wire:model.live="data.new_questions.{{ $index }}.config.max_label" placeholder="Sangat puas" /></label></div>@endif
                                                    @if(($question['type'] ?? '') === 'rating')<label>Jumlah bintang / poin<select wire:model.live="data.new_questions.{{ $index }}.config.rating_max"><option value="3">3</option><option value="4">4</option><option value="5">5</option><option value="10">10</option></select></label>@endif
                                                    @if(in_array($question['type'] ?? '', ['multiple_grid','checkbox_grid'], true))<div class="import-config-two"><label>Baris / aspek kisi<textarea rows="3" wire:model.live="data.new_questions.{{ $index }}.config.grid_rows_text" placeholder="Pendaftaran ujian&#10;Pelaksanaan ujian"></textarea></label><label>Kolom / pilihan kisi<textarea rows="3" wire:model.live="data.new_questions.{{ $index }}.config.grid_columns_text" placeholder="Sangat Baik&#10;Baik&#10;Cukup"></textarea></label></div>@endif
                                                </article>
                                            @empty<div class="import-empty-analysis"><strong>Tidak ada pertanyaan terdeteksi</strong><p>Periksa kembali header file sumber.</p></div>@endforelse
                                        </div>
                                    @endif
                                </div>
                            @elseif($previewTab === 'progress')
                                <div wire:poll.2s="refreshImportProgress" class="import-progress-tab">
                                    @if($importBatchId)
                                        <div class="import-progress-heading"><div><span>IMPORT BATCH #{{ $importBatchId }}</span><h3>{{ $this->uploadedFileName() }}</h3><p>{{ ucfirst(str_replace('_', ' ', $importProgress['status'] ?? 'queued')) }} · pembaruan otomatis</p></div><strong>{{ (int) ($importProgress['percent'] ?? 0) }}%</strong></div>
                                        <div class="import-progress-track"><span style="width: {{ (int) ($importProgress['percent'] ?? 0) }}%"></span></div>
                                        <p class="import-progress-caption">{{ number_format((int) ($importProgress['processed'] ?? 0), 0, ',', '.') }} dari {{ number_format((int) ($importProgress['total'] ?? 0), 0, ',', '.') }} baris diproses</p>
                                        <div class="import-progress-kpis"><article><small>Berhasil</small><strong>{{ number_format((int) ($importProgress['success'] ?? 0), 0, ',', '.') }}</strong></article><article><small>Gagal</small><strong>{{ number_format((int) ($importProgress['failed'] ?? 0), 0, ',', '.') }}</strong></article><article><small>Belum diproses</small><strong>{{ number_format(max(0, (int) ($importProgress['total'] ?? 0) - (int) ($importProgress['processed'] ?? 0)), 0, ',', '.') }}</strong></article></div>
                                        @if(($importProgress['status'] ?? '') === 'queued')<div class="import-warning">Import sedang menunggu worker. Pastikan <code>php artisan queue:work --timeout=3600 --tries=1</code> berjalan.</div>@endif
                                        @if($importFinished && count($importFailedRows))<div class="import-errors"><h3>Contoh baris gagal (maksimal 12)</h3><div class="overflow-x-auto"><table><thead><tr><th>Baris Excel</th><th>Pesan error</th><th>Data sumber</th></tr></thead><tbody>@foreach($importFailedRows as $failedRow)<tr><td>{{ $failedRow['row_number'] }}</td><td>{{ $failedRow['error_message'] ?: 'Gagal diproses' }}</td><td>{{ \Illuminate\Support\Str::limit(json_encode($failedRow['source_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 220) }}</td></tr>@endforeach</tbody></table></div></div>@endif
                                        @if($importFinished)<div class="import-progress-finished"><strong>{{ ($importProgress['failed'] ?? 0) > 0 ? 'Import selesai dengan catatan' : 'Import berhasil selesai' }}</strong><p>Riwayat batch tersimpan pada menu Riwayat Import.</p><a href="{{ \App\Filament\Resources\SurveySubmissions\SurveySubmissionResource::getUrl('index') }}">Lihat hasil kuesioner →</a></div>@endif
                                    @else<div class="import-empty-analysis"><strong>Import belum dimulai</strong><p>Setelah konfigurasi selesai, jalankan import untuk memantau progresnya di sini.</p></div>@endif
                                </div>
                            @else
                                <div class="import-sheet-tab">
                                    <div class="import-sheet-toolbar"><div class="import-sheet-name"><span class="import-sheet-green">X</span><div><strong>{{ $this->uploadedFileName() }}</strong><small>Mode hanya baca · belum disimpan ke database</small></div></div><div class="import-table-meta"><span>{{ count($preview['headers'] ?? []) }} kolom</span><span>{{ number_format((int) ($preview['total_rows'] ?? 0), 0, ',', '.') }} baris</span><span>Preview {{ min(12, count($preview['sample_rows'] ?? [])) }} baris pertama</span></div></div>
                                    <div class="import-sheet-scroll" role="region" aria-label="Tabel preview Excel" tabindex="0">
                                        <table class="import-excel-table">
                                            <thead>
                                                <tr class="import-excel-letters"><th class="import-excel-corner">⌗</th>@foreach($preview['headers'] ?? [] as $index => $header)<th>{{ $excelColumnName($index + 1) }}</th>@endforeach</tr>
                                                <tr class="import-excel-headers"><th class="import-excel-row-number">1</th>@foreach($preview['headers'] ?? [] as $header)<th title="{{ $header }}">{{ $header !== '' ? $header : '(Kolom kosong)' }}</th>@endforeach</tr>
                                            </thead>
                                            <tbody>
                                                @forelse(array_slice($preview['sample_rows'] ?? [], 0, 12) as $rowIndex => $row)
                                                    <tr><th class="import-excel-row-number">{{ $rowIndex + 2 }}</th>@foreach($preview['headers'] ?? [] as $index => $header)<td title="{{ (string) ($row[$index] ?? '') }}">{{ (string) ($row[$index] ?? '') }}</td>@endforeach</tr>
                                                @empty
                                                    <tr><th class="import-excel-row-number">2</th><td colspan="{{ max(1, count($preview['headers'] ?? [])) }}">Tidak ada baris yang bisa dipreview.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="import-sheet-footer"><span><i></i> Preview tidak mengubah file asli</span><span>Gunakan scrollbar bawah untuk melihat kolom lainnya →</span></div>
                                </div>
                            @endif
                        </div>
                        <footer class="import-preview-dialog-footer">
                            <div><span class="import-status-dot"></span> @if($previewTab === 'progress') Batch #{{ $importBatchId }} · {{ $importFinished ? 'proses selesai' : 'proses berjalan' }} @else {{ ['analysis' => 'Tahap 1 · Analisis', 'cleaning' => 'Tahap 2 · Pembersihan data', 'configuration' => 'Tahap 3 · Persiapan data', 'preview' => 'Tahap 4 · Preview'][$previewTab] ?? 'Preview file' }} @endif</div>
                            <div>
                                @if($previewTab === 'analysis')<button type="button" class="import-secondary-btn" wire:click="closePreviewDialog">Tutup</button><button type="button" class="import-primary-btn" wire:click="setPreviewTab('cleaning')">Bersihkan data →</button>
                                @elseif($previewTab === 'cleaning')<button type="button" class="import-secondary-btn" wire:click="setPreviewTab('analysis')">← Analisis awal</button><button type="button" class="import-primary-btn" wire:click="setPreviewTab('configuration')" aria-disabled="{{ $this->hasCleaningIssues() ? 'true' : 'false' }}" aria-describedby="cleaning-continue-help">Lanjut Persiapan data →</button>
                                @elseif($previewTab === 'configuration')<button type="button" class="import-secondary-btn" wire:click="setPreviewTab('cleaning')">← Pembersihan data</button><button type="button" class="import-primary-btn" wire:click="setPreviewTab('preview')">Periksa preview →</button>
                                @elseif($previewTab === 'preview')<button type="button" class="import-secondary-btn" wire:click="setPreviewTab('configuration')">← Persiapan data</button><button type="button" class="import-primary-btn" wire:click="importResults">Mulai import</button>
                                @else<button type="button" class="import-secondary-btn" wire:click="closePreviewDialog">Tutup dialog</button><button type="button" class="import-primary-btn" wire:click="setPreviewTab('preview')">Kembali ke preview</button>@endif
                            </div>
                        </footer>
                    @else
                        <div class="import-minimized-bar"><span>Preview siap — {{ number_format((int) ($preview['total_rows'] ?? 0), 0, ',', '.') }} baris, {{ count($preview['headers'] ?? []) }} kolom</span><button type="button" wire:click="minimizePreviewDialog">Pulihkan</button><button type="button" wire:click="closePreviewDialog">Tutup</button></div>
                    @endif
                </section>
            </div>
        @endif


    </div>

    <style>
        .import-cleaning-tab{display:grid;gap:14px}.import-cleaning-intro{padding:14px 16px;border:1px solid color-mix(in srgb,var(--enc-brand-primary,#4169e1) 22%,#dce7fa);border-radius:12px;background:color-mix(in srgb,var(--enc-brand-primary,#4169e1) 5%,#fff)}.import-cleaning-intro strong{font-size:13px}.import-cleaning-intro p{margin:5px 0 0;font-size:11px;line-height:1.7;color:#6f8098}.import-cleaning-question{overflow:hidden;border:1px solid #e2e8f1;border-radius:12px;background:#fff}.import-cleaning-question>header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 15px;border-bottom:1px solid #e8edf4}.import-cleaning-question>header>div{display:grid;gap:4px;min-width:0}.import-cleaning-question>header small{font-size:9px;letter-spacing:.08em;color:#8090a5;font-weight:800}.import-cleaning-question>header strong{font-size:12px;overflow-wrap:anywhere}.import-cleaning-question>header>span{flex:none;padding:5px 8px;border-radius:999px;background:color-mix(in srgb,var(--enc-brand-primary,#4169e1) 10%,#fff);color:var(--enc-brand-primary,#315fe8);font-size:9px;font-weight:800}.import-cleaning-options{display:flex;flex-wrap:wrap;align-items:center;gap:7px;padding:11px 15px;border-bottom:1px solid #e8edf4;font-size:10px;color:#708099}.import-cleaning-options strong{padding:5px 8px;border:1px solid #dfe8f5;border-radius:7px;background:#f8faff;color:#31506f;font-size:10px}.import-cleaning-table-wrap{overflow:auto}.import-cleaning-table{width:100%;border-collapse:collapse;font-size:11px}.import-cleaning-table th,.import-cleaning-table td{padding:10px 15px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:middle}.import-cleaning-table th{background:#f8faff;color:#71819a;font-size:9px;letter-spacing:.04em;text-transform:uppercase}.import-cleaning-table code{display:inline-block;max-width:320px;padding:4px 7px;border-radius:6px;background:#f1f4f9;color:#29466d;font-size:10px;overflow-wrap:anywhere;white-space:pre-wrap}.import-cleaning-table td:nth-child(2){width:110px;color:#60718a}.import-cleaning-table td:last-child{min-width:250px;width:42%}.import-cleaning-table select{width:100%;min-width:0;padding:8px 9px;border:1px solid #d7e0ec;border-radius:8px;background:#fff;color:#273b57;font-size:10px}.import-cleaning-footnote{display:block;padding:9px 15px;color:#8090a5;font-size:10px}.dark .import-cleaning-intro,.dark .import-cleaning-question{background:#172235;border-color:#344258}.dark .import-cleaning-intro p,.dark .import-cleaning-question>header small,.dark .import-cleaning-options,.dark .import-cleaning-table td:nth-child(2),.dark .import-cleaning-footnote{color:#a1b0c4}.dark .import-cleaning-question>header,.dark .import-cleaning-options,.dark .import-cleaning-table th,.dark .import-cleaning-table td{border-color:#344258}.dark .import-cleaning-options strong,.dark .import-cleaning-table code{background:#111b2b;border-color:#344258;color:#d7e3f4}.dark .import-cleaning-table th{background:#111b2b;color:#a1b0c4}.dark .import-cleaning-table select{background:#111b2b;border-color:#344258;color:#e6edf8}
        .import-cleaning-issue-summary,.import-cleaning-ready{margin-top:10px;padding:10px 12px;border-radius:9px;font-size:11px;line-height:1.6}.import-cleaning-issue-summary{border:1px solid #f1d7a0;background:#fffbeb;color:#8a5a0a}.import-cleaning-ready{border:1px solid #bfe8d3;background:#effcf5;color:#187044}.import-cleaning-status{display:inline-block;padding:4px 7px;border-radius:999px;font-size:9px;font-weight:800;white-space:nowrap}.import-cleaning-status.is-resolved{background:#e8f8ef;color:#187044}.import-cleaning-status.is-review{background:#fff4dc;color:#8a5a0a}.import-cleaning-replacement{display:block;width:100%;min-width:0;margin-top:7px;padding:8px 9px;border:1px solid #d7e0ec;border-radius:8px;background:#fff;color:#273b57;font-size:10px}.import-cleaning-alert-backdrop{position:fixed;inset:0;z-index:10001;display:grid;place-items:center;padding:20px;background:rgba(15,23,42,.58)}.import-cleaning-alert{width:min(100%,410px);padding:24px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;color:#1c2e49;box-shadow:0 24px 70px rgba(15,23,42,.3);text-align:center}.import-cleaning-alert>span{display:grid;place-items:center;width:38px;height:38px;margin:0 auto 12px;border-radius:50%;background:#fff2d7;color:#a16207;font-size:22px;font-weight:800}.import-cleaning-alert h2{margin:0;font-size:17px;font-weight:800}.import-cleaning-alert p{margin:8px 0 18px;color:#61738d;font-size:12px;line-height:1.7}.import-cleaning-alert button{padding:9px 14px;border:0;border-radius:8px;background:var(--enc-brand-primary,#4169e1);color:#fff;font-size:11px;font-weight:800}.import-primary-btn[aria-disabled="true"]{cursor:not-allowed;opacity:.48;filter:grayscale(.25)}.dark .import-cleaning-issue-summary{border-color:#765927;background:#332b1b;color:#f5d68a}.dark .import-cleaning-ready{border-color:#285a43;background:#162e25;color:#a4e5bf}.dark .import-cleaning-status.is-resolved{background:#163326;color:#a4e5bf}.dark .import-cleaning-status.is-review{background:#3b301c;color:#f5d68a}.dark .import-cleaning-replacement,.dark .import-cleaning-alert{border-color:#344258;background:#172235;color:#e6edf8}.dark .import-cleaning-alert p{color:#a1b0c4}
        .kuk-import{--ki-ink:#1c2e49;--ki-muted:#708099;--ki-line:#e3eaf3;color:var(--ki-ink)}
        .import-hero{position:relative;display:flex;justify-content:space-between;gap:24px;align-items:center;padding:28px 30px;border:1px solid #dce7fa;border-radius:22px;background:radial-gradient(circle at 95% 0%,rgba(100,137,244,.16),transparent 33%),linear-gradient(135deg,#fff,#f4f8ff)}
        .import-eyebrow,.import-chart-heading>div>span,.import-outcome-chart-wrap>div:first-child>span{font-size:10px;letter-spacing:.13em;font-weight:850;color:#4268d5}
        .import-hero h1{font-size:clamp(24px,3vw,34px);font-weight:800;letter-spacing:-.04em;margin:8px 0;color:#172b49}
        .import-hero p{max-width:850px;font-size:13px;line-height:1.8;color:#61738d;margin:0}
        .import-hero-icon{display:grid;place-items:center;flex:none;width:74px;height:74px;border-radius:22px;background:#e9efff;color:#4169e1;font-size:42px;font-weight:300}
        .import-steps{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
        .import-steps>div{display:flex;flex-direction:column;gap:5px;padding:15px;border:1px solid #e4ebf5;border-radius:13px;background:#fbfcff}
        .import-steps span{font-size:10px;font-weight:850;color:#4268d5}.import-steps strong{font-size:12px}.import-steps small{font-size:10px;color:#7b8ba1}
        .import-command-list{display:grid;gap:10px}.import-command-list>div{display:flex;align-items:flex-start;gap:12px;padding:13px;border:1px solid #e5ebf4;border-radius:12px}.import-command-list>div>span{display:grid;place-items:center;width:26px;height:26px;flex:none;border-radius:8px;background:#eef3ff;color:#4169e1;font-size:11px;font-weight:800}.import-command-list>div>div{display:grid;gap:5px;flex:1;min-width:0}.import-command-list strong{font-size:12px}.import-command-list code{width:fit-content;max-width:100%;padding:5px 8px;border-radius:6px;background:#f1f4f9;color:#29466d;font-size:11px;overflow-wrap:anywhere}.import-command-list small{font-size:10px;line-height:1.6;color:#77869b}.import-command-list button{padding:6px 9px;border:1px solid #dfe7f2;border-radius:7px;font-size:10px;font-weight:700;color:#49607e}
        .import-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.import-kpis article{display:flex;flex-direction:column;gap:5px;padding:16px;border:1px solid #e4eaf3;border-radius:13px;background:#fbfcff}.import-kpis span{font-size:11px;color:#71819a}.import-kpis strong{font-size:26px;line-height:1.15;font-weight:800;color:#1d3151}.import-kpis small{font-size:10px;color:#8592a6}
        .import-chart-panel{margin-top:22px;padding:18px;border:1px solid #e4eaf3;border-radius:15px;background:#fff}.import-chart-heading{display:flex;justify-content:space-between;gap:14px;align-items:flex-start}.import-chart-heading h3,.import-outcome-chart-wrap h3{font-size:15px;font-weight:800;margin:5px 0;color:#203653}.import-chart-heading p{font-size:11px;color:#7c8ba0;margin:0;line-height:1.6}.import-chart-note{padding:6px 9px;border-radius:8px;background:#eff4ff;color:#4169e1;font-size:10px;font-weight:800;white-space:nowrap}.import-chart{height:400px;margin-top:8px}.import-score-fallback{display:grid;gap:10px;margin-top:8px}.score-row{display:grid;grid-template-columns:minmax(0,2fr) minmax(70px,1fr) 40px;gap:12px;align-items:center}.score-label{font-size:10px;color:#596c85;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.score-track{height:8px;border-radius:20px;background:#edf1f7;overflow:hidden}.score-track span{display:block;height:100%;border-radius:20px;background:linear-gradient(90deg,#7d9bfa,#19a58b)}.score-row>strong{text-align:right;font-size:11px;color:#2d496b}
        .import-detected-columns{margin-top:20px}.import-detected-columns h3{font-size:12px;font-weight:800;margin-bottom:10px}.detected-chip-list{display:flex;flex-wrap:wrap;gap:8px}.detected-chip-list>span{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border:1px solid #dfe8f5;border-radius:9px;background:#f8faff;font-size:10px;color:#526680}.detected-chip-list i{width:6px;height:6px;border-radius:50%;background:#19a58b}.detected-chip-list small{color:#8190a5}.import-warning{padding:12px 14px;border:1px solid #f1d7a0;border-radius:10px;background:#fffbeb;color:#8a5a0a;font-size:11px;line-height:1.7;margin-top:12px}
        .import-outcome-chart-wrap{display:grid;grid-template-columns:1fr minmax(220px,300px);gap:12px 20px;align-items:center;padding:14px;border:1px solid #e5ebf4;border-radius:13px}.import-outcome-chart-wrap>div:first-child{grid-column:1/-1}.import-outcome-chart{height:210px}.import-outcome-legend{display:grid;gap:8px;font-size:11px;color:#63748b}.import-outcome-legend span{display:flex;align-items:center;gap:8px}.import-outcome-legend i{width:8px;height:8px;border-radius:50%;display:inline-block}.success-dot{background:#18a875}.danger-dot{background:#e45a65}.pending-dot{background:#b8c3d2}
        .import-errors{padding:14px;border:1px solid #f3c9cc;border-radius:12px;background:#fffafa}.import-errors h3{font-size:13px;font-weight:800;color:#a52e39}.import-errors p{font-size:11px;color:#7d6570;margin:4px 0 12px}.import-errors table{width:100%;font-size:11px}.import-errors th,.import-errors td{padding:9px;text-align:left;border-bottom:1px solid #f2dfe1;vertical-align:top}.import-errors th{font-size:9px;text-transform:uppercase;color:#8d6970}.import-table-meta{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px}.import-table-meta span{padding:6px 9px;border:1px solid #dfe7f2;border-radius:8px;font-size:10px;color:#63748b}.import-preview-table{min-width:950px}.import-preview-table th,.import-preview-table td{max-width:260px;white-space:normal;overflow-wrap:anywhere}
        html.dark .kuk-import,.dark .kuk-import{--ki-ink:#e6edf8;--ki-muted:#a1b0c4;--ki-line:#344258;color:var(--ki-ink)}html.dark .import-hero,.dark .import-hero{background:radial-gradient(circle at 95% 0%,rgba(100,137,244,.13),transparent 33%),#172235;border-color:#344258}html.dark .import-hero h1,html.dark .import-chart-heading h3,html.dark .import-outcome-chart-wrap h3,html.dark .import-kpis strong,.dark .import-hero h1,.dark .import-chart-heading h3,.dark .import-outcome-chart-wrap h3,.dark .import-kpis strong{color:#e6edf8}html.dark .import-hero p,html.dark .import-command-list small,.dark .import-hero p,.dark .import-command-list small{color:#a1b0c4}html.dark .import-hero-icon,.dark .import-hero-icon{background:#243453;color:#9db6ff}html.dark .import-steps>div,html.dark .import-kpis article,html.dark .import-chart-panel,html.dark .import-outcome-chart-wrap,.dark .import-steps>div,.dark .import-kpis article,.dark .import-chart-panel,.dark .import-outcome-chart-wrap{background:#172235;border-color:#344258}html.dark .import-command-list>div,html.dark .import-command-list code,html.dark .import-command-list button,.dark .import-command-list>div,.dark .import-command-list code,.dark .import-command-list button{background:#172235;border-color:#344258;color:#c7d3e4}html.dark .import-steps strong,html.dark .import-kpis span,html.dark .import-kpis small,html.dark .score-label,.dark .import-steps strong,.dark .import-kpis span,.dark .import-kpis small,.dark .score-label{color:#c0ccdc}html.dark .score-track,.dark .score-track{background:#29374c}html.dark .detected-chip-list>span,.dark .detected-chip-list>span{background:#172235;border-color:#344258;color:#c7d3e4}html.dark .import-warning,.dark .import-warning{background:#302718;border-color:#5d4720;color:#f0ce87}html.dark .import-errors,.dark .import-errors{background:#2a1d25;border-color:#5a303b}html.dark .import-errors h3,.dark .import-errors h3{color:#ffb7bd}html.dark .import-errors th,.html.dark .import-errors td,.dark .import-errors th,.dark .import-errors td{border-color:#50303b;color:#d8c5ca}
        @media(max-width:850px){.import-steps{grid-template-columns:repeat(2,minmax(0,1fr))}.import-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.import-chart{height:450px}}
        @media(max-width:560px){.import-hero{padding:20px;border-radius:16px}.import-hero-icon{width:50px;height:50px;border-radius:15px;font-size:30px}.import-hero p{font-size:12px}.import-steps{gap:8px}.import-steps>div{padding:11px}.import-steps strong{font-size:11px}.import-kpis{gap:8px}.import-kpis article{padding:12px}.import-kpis strong{font-size:22px}.import-chart-panel{padding:12px}.import-chart{height:500px}.import-chart-heading{display:block}.import-chart-note{display:inline-flex;margin-top:9px}.score-row{grid-template-columns:minmax(0,1.4fr) minmax(45px,.8fr) 34px;gap:7px}.score-label{font-size:9px}.import-outcome-chart-wrap{grid-template-columns:1fr}.import-outcome-chart-wrap>div:first-child{grid-column:auto}.import-outcome-chart{height:190px}.import-command-list>div{flex-wrap:wrap}.import-command-list>div>div{min-width:calc(100% - 45px)}.import-command-list button{margin-left:38px}}

        .import-reopen-preview{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 18px;border:1px solid #d9e4f4;border-radius:14px;background:#f8faff}.import-reopen-preview strong{font-size:13px}.import-reopen-preview p{margin:4px 0 0;font-size:11px;color:#708099}.import-reopen-preview button,.import-primary-btn{border:1px solid #315fe8;border-radius:9px;background:#315fe8;color:#fff;padding:9px 13px;font-size:11px;font-weight:800;white-space:nowrap}
        .import-preview-backdrop{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:3vh 3vw;background:rgba(12,22,39,.62);backdrop-filter:blur(5px)}.import-preview-backdrop:has(.import-preview-dialog.is-minimized){background:transparent;backdrop-filter:none;pointer-events:none}.import-preview-dialog.is-minimized{pointer-events:auto}.import-preview-dialog{display:flex;flex-direction:column;width:min(1180px,96vw);height:min(88vh,900px);max-height:94vh;overflow:hidden;background:#fff;color:#24344d;border:1px solid #dce4ef;border-radius:17px;box-shadow:0 28px 90px rgba(0,0,0,.3);transition:width .18s,height .18s,border-radius .18s}.import-preview-dialog.is-maximized{width:100vw;height:100vh;max-height:none;border-radius:0}.import-preview-dialog.is-minimized{height:auto;max-height:none;align-self:flex-end;margin-left:auto;width:min(480px,95vw);border-radius:13px}.import-preview-dialog-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 17px;border-bottom:1px solid #e4eaf3;background:#fbfcfe;flex:none}.import-preview-dialog-title{display:flex;align-items:center;gap:11px;min-width:0}.import-preview-file-icon{display:grid;place-items:center;width:38px;height:38px;flex:none;border-radius:10px;background:#eaf0ff;color:#315fe8;font-size:23px}.import-preview-dialog-title strong{display:block;font-size:13px;font-weight:850;color:#20324d}.import-preview-dialog-title small{display:block;margin-top:3px;font-size:10px;color:#8190a5;overflow-wrap:anywhere}.import-window-controls{display:flex;gap:6px;flex:none}.import-window-controls button{display:grid;place-items:center;width:30px;height:30px;border:1px solid #dfe6ef;border-radius:7px;background:#fff;color:#52627a;font-size:17px;line-height:1}.import-window-controls button:last-child:hover{background:#fff0f0;border-color:#f1c5c5;color:#bd3434}.import-preview-tabs{display:flex;gap:4px;align-items:center;padding:0 17px;border-bottom:1px solid #e4eaf3;background:#fff;flex:none}.import-preview-tabs button{display:flex;align-items:center;gap:8px;padding:13px 12px 11px;border-bottom:2px solid transparent;color:#6c7d95;font-size:11px;font-weight:750;white-space:nowrap}.import-preview-tabs button.is-active{border-bottom-color:#315fe8;color:#315fe8}.import-preview-tabs button>span{font-size:15px}.import-preview-tabs small{padding:3px 6px;border-radius:5px;background:#eef2f8;color:#77869b;font-size:9px}.import-preview-dialog-body{flex:1;min-height:0;overflow:auto;padding:18px;background:#f7f9fc}.import-analysis-tab{max-width:1120px;margin:0 auto}.import-analysis-tab .import-chart-panel{margin-top:14px}.import-analysis-tab .import-chart{height:360px}.import-empty-analysis{padding:20px;border:1px dashed #cdd8e8;border-radius:12px;background:#fff}.import-empty-analysis strong{font-size:12px}.import-empty-analysis p{font-size:11px;color:#71819a;margin:6px 0 0}.import-preview-dialog-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 17px;border-top:1px solid #e4eaf3;background:#fff;flex:none}.import-preview-dialog-footer>div:first-child{display:flex;align-items:center;gap:7px;font-size:10px;color:#7a8aa0}.import-status-dot,.import-sheet-footer i{width:7px;height:7px;border-radius:50%;background:#e3a43b;display:inline-block}.import-preview-dialog-footer>div:last-child{display:flex;gap:8px}.import-secondary-btn{border:1px solid #dce4ef;border-radius:9px;background:#fff;color:#4d5f78;padding:9px 13px;font-size:11px;font-weight:750}.import-minimized-bar{display:flex;align-items:center;gap:8px;padding:11px 14px;font-size:10px;color:#71819a}.import-minimized-bar span{flex:1}.import-minimized-bar button{padding:6px 8px;border:1px solid #dce4ef;border-radius:7px;font-size:10px;font-weight:750}.import-sheet-tab{display:flex;flex-direction:column;gap:10px;min-height:100%}.import-sheet-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.import-sheet-name{display:flex;align-items:center;gap:9px}.import-sheet-name strong{display:block;font-size:12px}.import-sheet-name small{display:block;margin-top:3px;font-size:10px;color:#8090a5}.import-sheet-green{display:grid;place-items:center;width:31px;height:31px;border-radius:7px;background:#18864b;color:white;font-weight:900;font-size:16px}.import-sheet-scroll{flex:1;min-height:280px;max-height:calc(88vh - 245px);overflow:auto;border:1px solid #d4dce8;border-radius:8px;background:#fff;overscroll-behavior:contain}.import-excel-table{border-collapse:separate;border-spacing:0;width:max-content;min-width:100%;font-family:Calibri,Arial,sans-serif;font-size:12px;color:#263448}.import-excel-table th,.import-excel-table td{height:29px;min-width:145px;max-width:320px;padding:5px 9px;border-right:1px solid #e0e5ec;border-bottom:1px solid #e0e5ec;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:left;font-weight:400}.import-excel-table thead{position:sticky;top:0;z-index:5}.import-excel-table .import-excel-letters th{height:24px;min-width:75px;text-align:center;background:#edf1f5;color:#6e7b8d;font-size:10px;font-weight:700}.import-excel-table .import-excel-corner{position:sticky;left:0;z-index:8;min-width:42px;width:42px;background:#e4e9ef}.import-excel-table .import-excel-row-number{position:sticky;left:0;z-index:4;min-width:42px;width:42px;max-width:42px;text-align:center;background:#f0f3f7;color:#7b8797;font-size:10px;border-right:1px solid #cbd4df}.import-excel-table .import-excel-headers th:not(.import-excel-row-number){background:#eaf3ec;font-weight:700;color:#244c35;max-width:320px}.import-excel-table tbody tr:nth-child(even) td{background:#fafbfd}.import-excel-table tbody tr:hover td{background:#f0f6ff}.import-excel-table td:focus{outline:2px solid #315fe8;outline-offset:-2px}.import-sheet-footer{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:10px;color:#7c8ba0}.import-sheet-footer span:first-child{display:flex;align-items:center;gap:6px}
        .dark .import-preview-dialog,.dark .import-preview-dialog-header,.dark .import-preview-tabs,.dark .import-preview-dialog-footer,.dark .import-sheet-scroll,.dark .import-excel-table{background:#172235;color:#dbe5f3;border-color:#344258}.dark .import-preview-dialog-title strong,.dark .import-sheet-name strong{color:#e6edf8}.dark .import-preview-dialog-title small,.dark .import-sheet-name small,.dark .import-sheet-footer{color:#9eacc0}.dark .import-preview-dialog-body{background:#101a2b}.dark .import-window-controls button,.dark .import-secondary-btn,.dark .import-minimized-bar button{background:#202e43;color:#cbd7e8;border-color:#3b4a60}.dark .import-preview-tabs{border-color:#344258}.dark .import-preview-tabs button{color:#a5b4ca}.dark .import-preview-tabs button.is-active{color:#9bb4ff;border-color:#7c9aff}.dark .import-excel-table th,.dark .import-excel-table td{border-color:#344258;color:#d4deed}.dark .import-excel-table .import-excel-letters th,.dark .import-excel-table .import-excel-row-number{background:#243247;color:#aab8cc}.dark .import-excel-table .import-excel-headers th:not(.import-excel-row-number){background:#203a31;color:#b9e5c7}.dark .import-excel-table tbody tr:nth-child(even) td{background:#1a293d}.dark .import-excel-table tbody tr:hover td{background:#223854}.dark .import-empty-analysis{background:#172235;border-color:#344258}.dark .import-empty-analysis strong{color:#e6edf8}.dark .import-empty-analysis p{color:#a1b0c4}.dark .import-reopen-preview{background:#172235;border-color:#344258}.dark .import-reopen-preview strong{color:#e6edf8}.dark .import-reopen-preview p{color:#a1b0c4}
        @media(max-width:700px){.import-preview-backdrop{padding:0;align-items:stretch}.import-preview-dialog,.import-preview-dialog.is-maximized{width:100vw;height:100dvh;max-height:100dvh;border-radius:0}.import-preview-dialog.is-minimized{align-self:flex-end;height:auto;width:100vw;border-radius:12px 12px 0 0}.import-preview-dialog-body{padding:10px}.import-preview-dialog-footer{align-items:flex-start;flex-direction:column}.import-preview-dialog-footer>div:last-child{width:100%}.import-preview-dialog-footer button{flex:1}.import-sheet-scroll{max-height:calc(100dvh - 260px)}.import-sheet-toolbar{align-items:flex-start}.import-sheet-toolbar .import-table-meta{margin:0}.import-excel-table th,.import-excel-table td{min-width:130px;max-width:230px}.import-reopen-preview{align-items:flex-start;flex-direction:column}}


        .import-config-tab{display:grid;gap:14px}.import-config-intro{padding:14px 16px;border:1px solid #dce7fa;border-radius:12px;background:#f5f8ff}.import-config-intro strong{font-size:13px}.import-config-intro p{margin:5px 0 0;font-size:11px;line-height:1.65;color:#6f8098}.import-config-list{display:grid;gap:10px}.import-config-row,.import-question-config{display:grid;gap:12px;padding:14px;border:1px solid #e2e8f1;border-radius:12px;background:#fff}.import-config-row{grid-template-columns:minmax(0,1fr) minmax(230px,.9fr);align-items:center}.import-config-row>div{display:grid;gap:5px;min-width:0}.import-config-row small,.import-question-config-head small{font-size:9px;letter-spacing:.07em;color:#8090a5;font-weight:800}.import-config-row strong,.import-question-config-head strong{font-size:11px;line-height:1.6;overflow-wrap:anywhere}.import-config-row label,.import-question-config label{display:grid;gap:6px;font-size:10px;font-weight:750;color:#526680}.import-config-row select,.import-question-config select,.import-question-config input,.import-question-config textarea{width:100%;min-width:0;border:1px solid #d7e0ec;border-radius:8px;padding:9px 10px;background:#fff;color:#273b57;font-size:11px;font-weight:500}.import-question-config-head{display:flex;align-items:center;gap:10px}.import-question-config-head>span{display:grid;place-items:center;flex:none;width:32px;height:32px;border-radius:9px;background:#edf3ff;color:#315fe8;font-size:10px;font-weight:850}.import-config-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.import-progress-tab{display:grid;gap:15px}.import-progress-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.import-progress-heading span{font-size:9px;letter-spacing:.1em;font-weight:850;color:#4169e1}.import-progress-heading h3{margin:5px 0;font-size:16px;font-weight:800}.import-progress-heading p,.import-progress-caption{font-size:11px;color:#71819a}.import-progress-heading>strong{font-size:26px;font-weight:850;color:#315fe8}.import-progress-track{height:11px;border-radius:20px;overflow:hidden;background:#e9eef6}.import-progress-track span{display:block;height:100%;border-radius:20px;background:linear-gradient(90deg,#4169e1,#19a58b);transition:width .4s}.import-progress-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.import-progress-kpis article{display:grid;gap:7px;padding:15px;border:1px solid #e2e8f1;border-radius:12px;background:#fbfcff}.import-progress-kpis small{font-size:10px;color:#71819a}.import-progress-kpis strong{font-size:24px;font-weight:850;color:#203653}.import-progress-kpis article:nth-child(1) strong{color:#139365}.import-progress-kpis article:nth-child(2) strong{color:#d94856}.import-progress-finished{padding:14px;border:1px solid #ccebdc;border-radius:12px;background:#f0fbf5}.import-progress-finished strong{font-size:12px;color:#087443}.import-progress-finished p{font-size:11px;color:#5d7c6e;margin:5px 0}.import-progress-finished a{font-size:11px;color:#087443;font-weight:800}.dark .import-config-intro,.dark .import-config-row,.dark .import-question-config,.dark .import-progress-kpis article{background:#172235;border-color:#344258}.dark .import-config-intro strong,.dark .import-config-row strong,.dark .import-question-config-head strong,.dark .import-question-config label,.dark .import-progress-heading h3,.dark .import-progress-kpis strong{color:#e6edf8}.dark .import-config-intro p,.dark .import-config-row label,.dark .import-question-config-head small,.dark .import-progress-kpis small{color:#a1b0c4}.dark .import-config-row select,.dark .import-question-config select,.dark .import-question-config input,.dark .import-question-config textarea{background:#111b2b;border-color:#344258;color:#e6edf8}.dark .import-progress-track{background:#29374c}.dark .import-progress-finished{background:#122c25;border-color:#285a48}.dark .import-progress-finished strong,.dark .import-progress-finished a{color:#8fe0bd}.dark .import-progress-finished p{color:#aacabb}
        @media(max-width:700px){.import-config-row{grid-template-columns:1fr}.import-config-two{grid-template-columns:1fr}.import-progress-kpis{gap:7px}.import-progress-kpis article{padding:10px}.import-progress-kpis strong{font-size:20px}}

    </style>

    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/accessibility.js"></script>
    <script>
        (() => {
            const renderImportCharts = () => {
                if (!window.Highcharts) return;
                Highcharts.setOptions({lang:{thousandsSep:'.',decimalPoint:','},credits:{enabled:false},chart:{style:{fontFamily:'Inter,ui-sans-serif,system-ui,sans-serif'}},tooltip:{borderRadius:8,shadow:false,style:{fontSize:'11px'}}});
                const scoreEl = document.getElementById('legacy-import-score-chart');
                if (scoreEl) {
                    const existingScoreChart = Highcharts.charts.find(item => item && item.renderTo === scoreEl);
                    if (existingScoreChart) existingScoreChart.destroy();
                    const scores = JSON.parse(scoreEl.dataset.scores || '[]');
                    const dark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                    Highcharts.chart(scoreEl, {
                        chart:{type:'bar',backgroundColor:'transparent',spacing:[8,8,8,0],height:Math.max(330, scores.length * 30)},
                        title:{text:null},
                        xAxis:{categories:scores.map(item => item.label.length > 75 ? item.label.slice(0,72)+'…' : item.label),lineColor:dark?'#344258':'#e7edf5',tickLength:0,labels:{style:{color:dark?'#c0ccdc':'#596c85',fontSize:'10px'}}},
                        yAxis:{min:0,max:Math.max(5,...scores.map(item => Number(item.max || 0))),title:{text:'Rata-rata skor'},gridLineColor:dark?'#344258':'#edf1f7',labels:{style:{color:dark?'#a1b0c4':'#8090a5',fontSize:'9px'}}},
                        legend:{enabled:false},
                        tooltip:{useHTML:true,formatter:function(){const label=String(this.point.category).replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));return '<b>'+label+'</b><br>Rata-rata: <b>'+Highcharts.numberFormat(this.y,2,',','.')+'</b><br>Terisi: '+this.point.count+' baris';}},
                        plotOptions:{bar:{borderRadius:4,pointWidth:15,groupPadding:.12,dataLabels:{enabled:true,format:'{y:.2f}',style:{fontSize:'10px',textOutline:'none',color:dark?'#e6edf8':'#344b68'}}}},
                        series:[{name:'Rata-rata skor',data:scores.map(item=>({y:item.average,count:item.count,color:item.average>=4?'#18a875':(item.average>=3?'#e5a33b':'#e45a65')}))}]
                    });
                }
                const outcomeEl = document.getElementById('legacy-import-outcome-chart');
                if (outcomeEl) {
                    const existingOutcomeChart = Highcharts.charts.find(item => item && item.renderTo === outcomeEl);
                    if (existingOutcomeChart) existingOutcomeChart.destroy();
                    const success = Number(outcomeEl.dataset.success || 0);
                    const failed = Number(outcomeEl.dataset.failed || 0);
                    const pending = Math.max(0, Number(outcomeEl.dataset.total || 0) - Number(outcomeEl.dataset.processed || 0));
                    Highcharts.chart(outcomeEl,{chart:{type:'pie',backgroundColor:'transparent',spacing:[0,0,0,0]},title:{text:null},tooltip:{pointFormat:'<b>{point.y}</b> baris ({point.percentage:.1f}%)'},plotOptions:{pie:{innerSize:'68%',borderWidth:0,dataLabels:{enabled:true,format:'{point.percentage:.0f}%',distance:-25,style:{textOutline:'none',fontSize:'10px',color:'#fff'}}}},series:[{name:'Baris',data:[{name:'Berhasil',y:success,color:'#18a875'},{name:'Gagal',y:failed,color:'#e45a65'},{name:'Belum diproses',y:pending,color:'#b8c3d2'}].filter(item=>item.y>0)}]});
                }
            };
            window.renderLegacyImportCharts = renderImportCharts;
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',renderImportCharts,{once:true}); else renderImportCharts();
            document.addEventListener('livewire:navigated',renderImportCharts);
            window.addEventListener('import-preview-tab-changed', () => setTimeout(renderImportCharts, 80));
            window.addEventListener('import-progress-updated', event => {
                if (!window.Highcharts) return;
                const detail = event.detail || {};
                const chartEl = document.getElementById('legacy-import-outcome-chart');
                if (!chartEl) return;
                const chart = Highcharts.charts.find(item => item && item.renderTo === chartEl);
                if (!chart) { renderImportCharts(); return; }
                const pending = Math.max(0, Number(detail.total || 0) - Number(detail.processed || 0));
                chart.series[0].setData([
                    {name:'Berhasil',y:Number(detail.success || 0),color:'#18a875'},
                    {name:'Gagal',y:Number(detail.failed || 0),color:'#e45a65'},
                    {name:'Belum diproses',y:pending,color:'#b8c3d2'}
                ].filter(item => item.y > 0), true);
            });
        })();
    </script>
</x-filament-panels::page>
