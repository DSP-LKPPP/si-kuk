<x-filament-panels::page>
    <div class="kuk-import space-y-6">
        <section class="import-hero">
            <div class="import-hero-copy">
                <span class="import-eyebrow"><span class="import-eyebrow-dot"></span> IMPORT DATA KUESIONER</span>
                <h1>Import hasil kuesioner</h1>
                <p>Unggah file Google Form / Excel, bersihkan jawaban yang tidak konsisten, cocokkan pertanyaan, lalu tinjau hasil sebelum import. Perubahan hanya diterapkan pada data yang disimpan; file sumber tetap utuh.</p>
                <div class="import-hero-chips">
                    <span><x-filament::icon icon="heroicon-o-document-arrow-up" class="h-3.5 w-3.5" /> XLSX / CSV · maks. 20 MB</span>
                    <span><x-filament::icon icon="heroicon-o-link" class="h-3.5 w-3.5" /> Peserta, Pengawas &amp; Penyelenggara tertaut otomatis</span>
                    <span><x-filament::icon icon="heroicon-o-cpu-chip" class="h-3.5 w-3.5" /> Diproses di latar belakang</span>
                </div>
            </div>
            <div class="import-hero-side">
                <div class="import-hero-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-9 w-9" />
                </div>
                <a href="{{ route('filament.admin.resources.survey-import-batches.index') }}" class="import-hero-link">
                    <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4" />
                    <span>Riwayat import</span>
                </a>
            </div>
        </section>

        <ol class="import-steps" aria-label="Alur import">
            @foreach([
                ['heroicon-o-adjustments-horizontal', 'Atur import', 'Template & sesi ujian'],
                ['heroicon-o-arrow-up-tray', 'Unggah file', 'XLSX atau CSV'],
                ['heroicon-o-sparkles', 'Bersihkan data', 'Samakan / kosongkan nilai'],
                ['heroicon-o-eye', 'Preview & cocokkan', 'Kolom dan tipe jawaban'],
                ['heroicon-o-check-badge', 'Import & verifikasi', 'Periksa hasil dan kegagalan'],
            ] as $stepIndex => [$stepIcon, $stepTitle, $stepHint])
                <li>
                    <span class="import-step-icon"><x-filament::icon :icon="$stepIcon" class="h-4 w-4" /></span>
                    <div>
                        <small>LANGKAH {{ str_pad((string) ($stepIndex + 1), 2, '0', STR_PAD_LEFT) }}</small>
                        <strong>{{ $stepTitle }}</strong>
                        <span>{{ $stepHint }}</span>
                    </div>
                </li>
            @endforeach
        </ol>

        @if($importBatchId && ! $importFinished)
            <div wire:poll.2s="refreshImportProgress" aria-hidden="true" style="display:none"></div>
        @endif

        {{ $this->form }}

        @if(($hasPreview || $importBatchId) && ! $previewDialogOpen)
            <div class="import-reopen-preview {{ $importBatchId && $importFinished ? 'is-finished-banner' : ($importBatchId ? 'is-running-banner' : '') }}">
                @if($importBatchId && ! $importFinished)
                    <div>
                        <strong>⏳ Import Batch #{{ $importBatchId }} sedang berjalan di latar belakang ({{ (int) ($importProgress['percent'] ?? 0) }}%)</strong>
                        <p>{{ number_format((int) ($importProgress['processed'] ?? 0), 0, ',', '.') }} dari {{ number_format((int) ($importProgress['total'] ?? 0), 0, ',', '.') }} baris telah diproses ({{ number_format((int) ($importProgress['success'] ?? 0), 0, ',', '.') }} berhasil, {{ number_format((int) ($importProgress['failed'] ?? 0), 0, ',', '.') }} gagal).</p>
                    </div>
                    <button type="button" wire:click="openImportProgressDetail">Lihat progres</button>
                @elseif($importBatchId && $importFinished)
                    <div>
                        <strong>
                            @if(($importProgress['status'] ?? '') === 'failed')
                                ✕ Import Batch #{{ $importBatchId }} Gagal Diproses
                            @elseif((int) ($importProgress['failed'] ?? 0) > 0)
                                ⚠️ Import Batch #{{ $importBatchId }} Selesai dengan Catatan
                            @else
                                ✓ Import Batch #{{ $importBatchId }} Selesai 100%!
                            @endif
                        </strong>
                        <p>{{ number_format((int) ($importProgress['success'] ?? 0), 0, ',', '.') }} baris berhasil masuk ke database, {{ number_format((int) ($importProgress['failed'] ?? 0), 0, ',', '.') }} baris gagal.</p>
                    </div>
                    <button type="button" wire:click="openImportProgressDetail">Buka hasil import</button>
                @else
                    <div><strong>Preview file sudah tersedia</strong><p>Buka kembali dialog untuk melihat analisis atau isi file seperti spreadsheet.</p></div>
                    <button type="button" wire:click="openPreviewDialog">Buka preview</button>
                @endif
            </div>
        @endif

        @if(($hasPreview || $importBatchId) && $previewDialogOpen)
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
                $isBatchRunning = (bool) ($importBatchId && ! $importFinished);
                $isBatchDone = (bool) ($importBatchId && $importFinished);
                $batchStatus = (string) ($importProgress['status'] ?? '');
                $batchFailedCount = (int) ($importProgress['failed'] ?? 0);
                $batchSuccessCount = (int) ($importProgress['success'] ?? 0);
                $batchPercent = (int) ($importProgress['percent'] ?? 0);
            @endphp
            <div class="import-preview-backdrop">
                <section class="import-preview-dialog {{ $previewDialogMaximized ? 'is-maximized' : '' }} {{ $previewDialogMinimized ? 'is-minimized' : '' }} {{ $isBatchDone ? ($batchStatus === 'failed' ? 'is-batch-failed' : ($batchFailedCount > 0 ? 'is-batch-warning' : 'is-batch-completed')) : ($isBatchRunning ? 'is-batch-running' : '') }}" role="dialog" aria-modal="true" aria-label="Preview file import">
                    <header class="import-preview-dialog-header">
                        <div class="import-preview-dialog-title">
                            @if($isBatchDone)
                                @if($batchStatus === 'failed')
                                    <span class="import-preview-file-icon" style="background:#fee2e2;color:#dc2626;">✕</span>
                                @elseif($batchFailedCount > 0)
                                    <span class="import-preview-file-icon" style="background:#fef3c7;color:#d97706;">!</span>
                                @else
                                    <span class="import-preview-file-icon" style="background:#dcfce7;color:#15803d;">✓</span>
                                @endif
                                <div>
                                    <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                                        <strong>{{ $batchStatus === 'failed' ? 'Import Gagal' : ($batchFailedCount > 0 ? 'Import Selesai dengan Catatan' : 'Import Selesai!') }}</strong>
                                        <span class="import-header-status-pill {{ $batchStatus === 'failed' ? 'is-danger' : ($batchFailedCount > 0 ? 'is-warning' : 'is-success') }}">
                                            {{ $batchStatus === 'failed' ? '✕ Gagal' : ($batchFailedCount > 0 ? "⚠️ {$batchSuccessCount} Berhasil · {$batchFailedCount} Gagal" : "✓ {$batchSuccessCount} Baris Berhasil") }}
                                        </span>
                                    </div>
                                    <small>{{ $this->uploadedFileName() }} · Batch #{{ $importBatchId }}</small>
                                </div>
                            @elseif($isBatchRunning)
                                <span class="import-preview-file-icon is-pulsing-icon" style="background:#dbeafe;color:#2563eb;">↻</span>
                                <div>
                                    <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                                        <strong>Memproses Import Batch #{{ $importBatchId }}</strong>
                                        <span class="import-header-status-pill is-running">{{ $batchPercent }}% berjalan</span>
                                    </div>
                                    <small>{{ $this->uploadedFileName() }} · {{ number_format((int) ($importProgress['processed'] ?? 0), 0, ',', '.') }} / {{ number_format((int) ($importProgress['total'] ?? 0), 0, ',', '.') }} baris</small>
                                </div>
                            @else
                                <span class="import-preview-file-icon">▦</span>
                                <div>
                                    <strong>Preview file import</strong>
                                    <small>{{ $this->uploadedFileName() }} · {{ number_format((int) ($preview['total_rows'] ?? 0), 0, ',', '.') }} baris data</small>
                                </div>
                            @endif
                        </div>
                        <div class="import-window-controls">
                            <button type="button" wire:click="minimizePreviewDialog" title="{{ $previewDialogMinimized ? 'Pulihkan dialog' : 'Minimalkan ke pojok layar' }}" aria-label="Minimalkan dialog">{{ $previewDialogMinimized ? '▲' : '−' }}</button>
                            <button type="button" wire:click="maximizePreviewDialog" title="Maksimalkan / pulihkan" aria-label="Maksimalkan dialog">{{ $previewDialogMaximized ? '❐' : '□' }}</button>
                            <button type="button" wire:click="closePreviewDialog" title="Tutup" aria-label="Tutup dialog">×</button>
                        </div>
                    </header>

                    @if(! $previewDialogMinimized)
                        <nav class="import-preview-tabs" aria-label="Tab preview">
                            @if($hasPreview)
                                <button type="button" wire:click="setPreviewTab('analysis')" class="{{ $previewTab === 'analysis' ? 'is-active' : '' }}"><span>◔</span> Analisis awal</button>
                                <button type="button" wire:click="setPreviewTab('cleaning')" class="{{ $previewTab === 'cleaning' ? 'is-active' : '' }}"><span>✎</span> Pembersihan data <small>{{ $this->cleaningIssueCount() > 0 ? $this->cleaningIssueCount().' perlu ditinjau' : count($cleaningProfiles).' kolom' }}</small></button>
                                <button type="button" wire:click="setPreviewTab('configuration')" class="{{ $previewTab === 'configuration' ? 'is-active' : '' }}"><span>⚙</span> Persiapan data</button>
                                <button type="button" wire:click="setPreviewTab('preview')" class="{{ $previewTab === 'preview' ? 'is-active' : '' }}"><span>▦</span> Preview file <small>{{ count($preview['headers'] ?? []) }} kolom</small></button>
                            @endif
                            @if($importBatchId)
                                <button type="button" wire:click="setPreviewTab('progress')" class="{{ $previewTab === 'progress' ? 'is-active' : '' }}">
                                    <span>↗</span> Progres import
                                    @if($isBatchRunning)
                                        <small style="background:#dbeafe;color:#1d4ed8;font-weight:800;">⏳ {{ $batchPercent }}%</small>
                                    @elseif($isBatchDone)
                                        <small style="background:{{ $batchStatus === 'failed' ? '#fee2e2' : ($batchFailedCount > 0 ? '#fef3c7' : '#dcfce7') }};color:{{ $batchStatus === 'failed' ? '#b91c1c' : ($batchFailedCount > 0 ? '#b45309' : '#15803d') }};font-weight:800;">
                                            {{ $batchStatus === 'failed' ? '✕ Gagal' : ($batchFailedCount > 0 ? '⚠️ Catatan' : '✓ Selesai') }}
                                        </small>
                                    @endif
                                </button>
                            @endif
                        </nav>
                        <div class="import-preview-dialog-body">
                            @if($cleaningReviewDialogOpen)
                                <div class="import-cleaning-alert-backdrop">
                                    <section class="import-cleaning-alert" role="alertdialog" aria-modal="true" aria-labelledby="cleaning-alert-title">
                                        <span aria-hidden="true">!</span>
                                        <h2 id="cleaning-alert-title">Masih ada nilai yang perlu ditinjau</h2>
                                        <p>{{ number_format($this->cleaningIssueCount(), 0, ',', '.') }} nilai terdeteksi berbeda dari format standar. Anda dapat langsung menerapkan sesuai data asli dari file, atau meninjaunya secara manual.</p>
                                        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:8px;">
                                            <button type="button" style="background:#15803d" wire:click="applyOriginalDataAndContinue">✓ Terapkan sesuai data asli saja</button>
                                            <button type="button" style="background:#eef2f7;color:#1c2e49" wire:click="closeCleaningReviewDialog">Tinjau manual</button>
                                        </div>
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
                                        <div class="import-warning"><strong>Petunjuk jenis responden:</strong> sistem mendeteksi banyak kolom terkait {{ $analysis['audience_hint'] === 'pengawas' ? 'Pengawas Ujian' : ($analysis['audience_hint'] === 'pelaksana' ? 'Penyelenggara / Pelaksana Uji Kompetensi' : 'Peserta Ujian') }}. Pastikan pilihan <em>Template responden</em> sesuai sebelum import.</div>
                                    @endif

                                    @if(!empty($analysis['exam_events_preview']))
                                        <div class="import-detected-columns" style="margin-bottom:14px;">
                                            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                                                <h3 style="margin:0;">🔗 Kunci Penghubung Sesi Ujian Terdeteksi ({{ number_format((int) ($analysis['exam_events_count'] ?? count($analysis['exam_events_preview'])), 0, ',', '.') }} kombinasi Pelaksana + Tanggal)</h3>
                                                <span style="font-size:11px;font-weight:700;color:#059669;background:#ecfdf5;padding:3px 9px;border-radius:999px;border:1px solid #a7f3d0;">
                                                    ✓ Siap digabungkan otomatis lintas file Peserta · Pengawas · Penyelenggara
                                                </span>
                                            </div>
                                            <div style="overflow-x:auto;border:1px solid #e2e8f0;border-radius:10px;">
                                                <table style="width:100%;border-collapse:collapse;font-size:12px;">
                                                    <thead>
                                                        <tr style="background:#f8fafc;text-align:left;border-bottom:1px solid #e2e8f0;color:#475569;">
                                                            <th style="padding:8px 12px;">Pelaksana Uji Kompetensi</th>
                                                            <th style="padding:8px 12px;">Tanggal Pelaksanaan</th>
                                                            <th style="padding:8px 12px;">Pengawas Ujian Terdeteksi</th>
                                                            <th style="padding:8px 12px;">Lokasi Pelaksanaan (TUK)</th>
                                                            <th style="padding:8px 12px;text-align:right;">Baris</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach(array_slice($analysis['exam_events_preview'], 0, 8) as $evt)
                                                            <tr style="border-bottom:1px solid #f1f5f9;">
                                                                <td style="padding:7px 12px;font-weight:700;color:#0f172a;">{{ $evt['organizer'] }}</td>
                                                                <td style="padding:7px 12px;font-family:monospace;color:#2563eb;font-weight:700;">{{ $evt['date'] ?: '—' }}</td>
                                                                <td style="padding:7px 12px;color:#334155;">{{ !empty($evt['proctors']) ? implode(', ', array_slice($evt['proctors'], 0, 3)) : '—' }}</td>
                                                                <td style="padding:7px 12px;color:#475569;">{{ !empty($evt['locations']) ? implode(' · ', array_slice($evt['locations'], 0, 2)) : '—' }}</td>
                                                                <td style="padding:7px 12px;text-align:right;font-weight:700;">{{ $evt['row_count'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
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
                                @php
                                    $cleaningStats = $this->cleaningStats();
                                    $metaProfiles = $this->metadataCleaningProfiles();
                                    $sheetSlice = $this->interactiveSpreadsheetSlice();
                                    $activeMetaIndex = isset($metaProfiles[$selectedMetadataTab]) ? $selectedMetadataTab : 0;
                                    $activeMetaProfile = $metaProfiles[$activeMetaIndex] ?? null;
                                    $totalMetaVariations = array_sum(array_map(static fn (array $mp): int => (int) ($mp['variation_row_count'] ?? 0), $metaProfiles));
                                    $totalMetaModified = array_sum(array_map(static fn (array $mp): int => (int) ($mp['modified_count'] ?? 0), $metaProfiles));
                                    $totalMetaModifiedRows = array_sum(array_map(static fn (array $mp): int => (int) ($mp['modified_row_count'] ?? 0), $metaProfiles));
                                    $totalSmartClusters = array_sum(array_map(static fn (array $mp): int => count($mp['smart_groups'] ?? []), $metaProfiles));
                                    $hasAutoFixable = false;
                                    foreach ($cleaningProfiles as $p) {
                                        if (!empty($p['can_autofix_date']) || !empty($p['can_automatch_choices']) || !empty($p['has_dash_values'])) {
                                            $hasAutoFixable = true;
                                            break;
                                        }
                                    }
                                @endphp
                                <div class="import-cleaning-tab">
                                    {{-- TOP BANNER & QUICK ACTIONS --}}
                                    <div class="import-cleaning-intro" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;">
                                        <div style="flex:1;min-width:260px;">
                                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                                <strong>Auto-Correct Cerdas & Spreadsheet Pembersihan Data</strong>
                                                <span style="padding:2px 8px;border-radius:999px;background:#dcfce7;color:#166534;font-size:10px;font-weight:800;">
                                                    ✨ Otomatis Digenerate — Tinggal Tinjau yang Dimodifikasi
                                                </span>
                                            </div>
                                            <p>
                                                Sistem telah men-generate standarisasi otomatis untuk <strong>Tanggal</strong> (termasuk format singkat/tanpa spasi seperti <code>22Jan</code> → <code>YYYY-MM-DD</code>), <strong>Singkatan Resmi</strong> (<code>IAPI</code>, <code>LKPP</code>, <code>TNI AU</code>), <strong>Nama & Singkatan Gelar</strong> (<code>Dr.</code>, <code>S.E.</code>, <code>S.Kom.</code>, huruf awal besar), serta <strong>Kelompok Nama Pelaksana/Pengawas yang Sama</strong>. Anda cukup meninjau item yang telah dimodifikasi di bawah!
                                            </p>
                                            @if($this->cleaningIssueCount() > 0)
                                                <div id="cleaning-continue-help" class="import-cleaning-issue-summary" role="status">
                                                    <strong>⚠️ {{ number_format($this->cleaningIssueCount(), 0, ',', '.') }} nilai jawaban pertanyaan perlu ditinjau.</strong> Klik <em>✓ Terapkan sesuai data asli saja</em> di kanan atau periksa sel yang ditandai.
                                                </div>
                                            @else
                                                <div id="cleaning-continue-help" class="import-cleaning-ready" role="status">
                                                    <strong>✓ Seluruh data siap diimpor</strong>
                                                    @if($totalMetaModified > 0 || $sheetSlice['edited_cells_count'] > 0)
                                                        · <b>{{ number_format($totalMetaModified, 0, ',', '.') }} variasi nilai</b> ({{ number_format(max($totalMetaModifiedRows, $sheetSlice['edited_cells_count']), 0, ',', '.') }} sel/baris) telah di-auto-correct & siap Anda tinjau.
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                            @if(count($metaProfiles) > 0)
                                                <button type="button" class="import-autofix-all-btn" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)" wire:click="autoStandardizeAllMetadata">
                                                    ✨ Generate Ulang Auto-Correct Semua
                                                </button>
                                            @endif
                                            @if(count($cleaningProfiles) > 0 && $this->cleaningIssueCount() > 0)
                                                <button type="button" class="import-autofix-all-btn" style="background:linear-gradient(135deg,#15803d,#166534)" wire:click="applyOriginalDataAll">
                                                    ✓ Terapkan sesuai data asli saja
                                                </button>
                                            @endif
                                            @if($hasAutoFixable && $this->cleaningIssueCount() > 0)
                                                <button type="button" class="import-autofix-all-btn" wire:click="autoFixAllQuestions">
                                                    ⚡ Perbaiki format otomatis
                                                </button>
                                            @endif
                                            @if($sheetSlice['edited_cells_count'] > 0 || $totalMetaModified > 0)
                                                <button type="button" class="import-inspect-btn" style="color:#be123c;border-color:#fecdd3;background:#fff1f2;" wire:click="resetSpreadsheetEdits">
                                                    ↺ Kembalikan Semua ke Data Asli
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- MODE SWITCHER: SPREADSHEET INTERAKTIF VS DAFTAR ATURAN KOLOM --}}
                                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                                        <div class="import-cleaning-tabs-pill" role="tablist">
                                            <button type="button" class="import-pill-tab {{ $cleaningViewMode === 'spreadsheet' ? 'is-active' : '' }}" wire:click="setCleaningViewMode('spreadsheet')">
                                                <span>📊 Mode Tinjau Auto-Correct & Spreadsheet</span>
                                                <span class="import-pill-badge">{{ number_format($sheetSlice['total_rows'], 0, ',', '.') }} baris</span>
                                            </button>
                                            <button type="button" class="import-pill-tab {{ $cleaningViewMode === 'columns' ? 'is-active' : '' }}" wire:click="setCleaningViewMode('columns')">
                                                <span>🗂️ Mode Aturan Pilihan per Kolom</span>
                                                <span class="import-pill-badge">{{ $cleaningStats['all'] }} kolom</span>
                                            </button>
                                        </div>

                                        <label style="display:inline-flex;align-items:center;gap:7px;font-size:11px;font-weight:700;color:#334155;background:#f8fafc;padding:6px 12px;border:1px solid #cbd5e1;border-radius:9px;cursor:pointer;">
                                            <input type="checkbox" wire:model.live="spreadsheetSyncAllIdentical" style="width:14px;height:14px;accent-color:#2563eb;" />
                                            <span>⇄ Saat edit 1 sel di spreadsheet, otomatis seragamkan semua nilai yang sama di kolom tersebut</span>
                                        </label>
                                    </div>

                                    @if($cleaningViewMode === 'spreadsheet')
                                        {{-- 1. PANEL PENYERAGAMAN SATU KESATUAN METADATA UTAMA (PELAKSANA, PENGAWAS, RESPONDEN, LOKASI, TANGGAL, INSTANSI) --}}
                                        @if(count($metaProfiles) > 0)
                                            <section class="import-cleaning-question" style="border-color:#c7d2fe;background:#fcfdff;">
                                                <header style="background:linear-gradient(135deg,#eef2ff,#f8fafc);border-bottom:1px solid #e0e7ff;flex-wrap:wrap;">
                                                    <div>
                                                        <div class="import-compact-meta">
                                                            <small style="color:#4338ca;">TINJAU HASIL AUTO-CORRECT & KELOMPOK NAMA YANG SAMA ({{ $totalSmartClusters }} KELOMPOK · {{ $totalMetaModified }} MODIFIKASI)</small>
                                                        </div>
                                                        <strong style="font-size:13px;color:#1e1b4b;">Fokus ke Nama yang Sama Dulu (Pilih Nama Pelaksana/Pengawas yang Dipakai) & Tinjau Nilai yang Dimodifikasi</strong>
                                                    </div>
                                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                                        @foreach($metaProfiles as $mIdx => $mProf)
                                                            @php
                                                                $mModCount = (int) ($mProf['modified_count'] ?? 0);
                                                                $mGrpCount = count($mProf['smart_groups'] ?? []);
                                                            @endphp
                                                            <button
                                                                type="button"
                                                                wire:click="selectMetadataTab({{ $mIdx }})"
                                                                style="padding:6px 11px;border-radius:8px;font-size:11px;font-weight:800;cursor:pointer;border:1px solid {{ $activeMetaIndex === $mIdx ? '#4f46e5' : '#cbd5e1' }};background:{{ $activeMetaIndex === $mIdx ? '#4f46e5' : '#fff' }};color:{{ $activeMetaIndex === $mIdx ? '#fff' : '#334155' }};display:inline-flex;align-items:center;gap:5px;"
                                                            >
                                                                <span>{{ $mProf['icon'] }} {{ $mProf['label'] }}</span>
                                                                @if($mModCount > 0)
                                                                    <span style="padding:1px 6px;border-radius:999px;font-size:9px;background:{{ $activeMetaIndex === $mIdx ? '#dcfce7' : '#dcfce7' }};color:#166534;">
                                                                        ✨ {{ $mModCount }} diubah
                                                                    </span>
                                                                @else
                                                                    <span style="padding:1px 6px;border-radius:999px;font-size:9px;background:{{ $activeMetaIndex === $mIdx ? 'rgba(255,255,255,.22)' : '#f1f5f9' }};color:{{ $activeMetaIndex === $mIdx ? '#fff' : '#475569' }};">
                                                                        {{ $mProf['distinct_count'] }} unik
                                                                    </span>
                                                                @endif
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </header>

                                                {{-- BAR PENYERAGAMAN KATA KUNCI MANUAL ("SATU KESATUAN", MISAL: DIPONEGORO) --}}
                                                <div style="padding:10px 15px;border-bottom:1px solid #e2e8f0;background:#f8fafc;display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;">
                                                    <div style="min-width:180px;flex:1;">
                                                        <label style="display:block;font-size:10px;font-weight:800;color:#475569;margin-bottom:4px;">KOLOM TARGET</label>
                                                        <select wire:model="bulkUnifyColumn" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:11px;background:#fff;">
                                                            <option value="">Semua Kolom Metadata Utama</option>
                                                            @foreach($metaProfiles as $mProf)
                                                                <option value="{{ $mProf['source'] }}">{{ $mProf['icon'] }} {{ $mProf['label'] }} ({{ $mProf['source'] }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div style="min-width:190px;flex:1.2;">
                                                        <label style="display:block;font-size:10px;font-weight:800;color:#475569;margin-bottom:4px;">CARI KATA KUNCI (CONTOH: Diponegoro / IAPI / TNI)</label>
                                                        <input type="text" wire:model="bulkUnifyKeyword" placeholder="Ketik kata yang sama, misal: Diponegoro / LPKN" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:11px;background:#fff;" />
                                                    </div>
                                                    <div style="min-width:190px;flex:1.2;">
                                                        <label style="display:block;font-size:10px;font-weight:800;color:#475569;margin-bottom:4px;">NAMA STANDAR YANG DIGUNAKAN</label>
                                                        <input type="text" wire:model="bulkUnifyTarget" placeholder="Contoh: Universitas Diponegoro" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:11px;background:#fff;" />
                                                    </div>
                                                    <button type="button" wire:click="applyBulkKeywordUnify" style="padding:7px 14px;border-radius:8px;border:0;background:#4f46e5;color:#fff;font-size:11px;font-weight:800;cursor:pointer;white-space:nowrap;">
                                                        🔗 Satukan Semua yang Cocok
                                                    </button>
                                                </div>

                                                @if($activeMetaProfile)
                                                    <div style="padding:13px 15px;display:grid;gap:14px;">
                                                        {{-- LANGKAH 1: FOKUS KE BAGIAN NAMA YANG SAMA DULU (PILIH NAMA PELAKSANA / PENGAWAS MANA YANG DIPAKAI) --}}
                                                        @if(!empty($activeMetaProfile['smart_groups']))
                                                            <div style="display:grid;gap:8px;padding:11px 13px;border-radius:11px;border:1px solid #c7d2fe;background:#f5f7ff;">
                                                                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;">
                                                                    <span style="font-size:10.5px;font-weight:800;color:#3730a3;letter-spacing:.03em;text-transform:uppercase;">
                                                                        🎯 1. Kelompok Nama yang Sama / Beririsan pada "{{ $activeMetaProfile['source'] }}" — Pilih Nama Standar Mana yang Dipakai:
                                                                    </span>
                                                                    <span style="font-size:10px;color:#4f46e5;font-weight:700;">
                                                                        Klik salah satu kandidat di bawah untuk mengganti nama kesatuan kelompok
                                                                    </span>
                                                                </div>
                                                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:9px;">
                                                                    @foreach(array_slice($activeMetaProfile['smart_groups'], 0, 12) as $grp)
                                                                        @php
                                                                            $variantKeys = array_keys($grp['variants'] ?? []);
                                                                            $variantSummary = implode(' · ', array_map(fn ($v, $c) => '"'.$v.'" ('.$c.')', array_slice($variantKeys, 0, 4), array_slice(array_values($grp['variants'] ?? []), 0, 4)));
                                                                            $candidates = $grp['candidates'] ?? [$grp['recommended']];
                                                                            $currentUnified = $grp['current_unified'] ?? null;
                                                                        @endphp
                                                                        <div style="padding:9px 11px;border-radius:10px;border:1px solid {{ !empty($grp['is_unified']) ? '#86efac' : '#fde68a' }};background:{{ !empty($grp['is_unified']) ? '#f0fdf4' : '#fffbeb' }};display:grid;gap:6px;">
                                                                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:6px;font-size:10.5px;">
                                                                                <div style="color:#475569;line-height:1.4;">
                                                                                    <span style="font-weight:700;color:#1e293b;">Ditemukan {{ count($variantKeys) }} variasi ({{ $grp['total_rows'] }} baris):</span>
                                                                                    <span style="color:#64748b;">{{ $variantSummary }}</span>
                                                                                </div>
                                                                                @if(!empty($grp['is_unified']))
                                                                                    <span style="flex-shrink:0;padding:2px 7px;border-radius:999px;background:#16a34a;color:#fff;font-size:9px;font-weight:800;">
                                                                                        ✓ Disatukan
                                                                                    </span>
                                                                                @endif
                                                                            </div>
                                                                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:5px;">
                                                                                <span style="font-size:9.5px;font-weight:800;color:#475569;">Gunakan nama:</span>
                                                                                @foreach($candidates as $cand)
                                                                                    @php
                                                                                        $isSelectedCand = ($currentUnified !== null && $currentUnified === $cand);
                                                                                    @endphp
                                                                                    <button
                                                                                        type="button"
                                                                                        wire:click="applySmartMetadataCluster(@js($activeMetaProfile['source']), @js($grp['variants']), @js($cand))"
                                                                                        style="padding:3px 9px;border-radius:6px;border:1px solid {{ $isSelectedCand ? '#15803d' : '#94a3b8' }};background:{{ $isSelectedCand ? '#16a34a' : '#ffffff' }};color:{{ $isSelectedCand ? '#ffffff' : '#1e293b' }};font-size:10px;font-weight:800;cursor:pointer;"
                                                                                    >
                                                                                        {{ $isSelectedCand ? '✓ ' : '' }}{{ $cand }}
                                                                                    </button>
                                                                                @endforeach
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif

                                                        {{-- LANGKAH 2: TINJAU ITEM YANG TELAH DIMODIFIKASI (ATAU SEMUA NILAI UNIK) --}}
                                                        @php
                                                            $modValuesList = $activeMetaProfile['modified_values'] ?? [];
                                                            $allValuesList = $activeMetaProfile['values'] ?? [];
                                                            $effectiveFilter = ($metadataValueFilter === 'modified' && count($modValuesList) > 0) ? 'modified' : ($metadataValueFilter === 'modified' ? 'modified_empty' : 'all');
                                                            $displayedMetaValues = $metadataValueFilter === 'modified' ? $modValuesList : $allValuesList;
                                                        @endphp
                                                        <div>
                                                            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                                                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                                                    <span style="font-size:10.5px;font-weight:800;color:#1e293b;text-transform:uppercase;letter-spacing:.03em;">
                                                                        🔍 2. Daftar Nilai pada Kolom "{{ $activeMetaProfile['source'] }}":
                                                                    </span>
                                                                    <div class="import-cleaning-tabs-pill">
                                                                        <button
                                                                            type="button"
                                                                            class="import-pill-tab {{ $metadataValueFilter === 'modified' ? 'is-active' : '' }}"
                                                                            wire:click="setMetadataValueFilter('modified')"
                                                                        >
                                                                            ✨ Telah Dimodifikasi ({{ count($modValuesList) }})
                                                                        </button>
                                                                        <button
                                                                            type="button"
                                                                            class="import-pill-tab {{ $metadataValueFilter === 'all' ? 'is-active' : '' }}"
                                                                            wire:click="setMetadataValueFilter('all')"
                                                                        >
                                                                            📋 Semua Nilai Unik ({{ count($allValuesList) }})
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                                <span style="font-size:10px;color:#64748b;">
                                                                    Dimodifikasi: <b style="color:#16a34a;">{{ number_format((int) ($activeMetaProfile['modified_row_count'] ?? 0), 0, ',', '.') }} baris</b> · Terisi: <b>{{ number_format($activeMetaProfile['filled_rows'], 0, ',', '.') }}</b> · Kosong: <b>{{ number_format($activeMetaProfile['empty_rows'], 0, ',', '.') }}</b>
                                                                </span>
                                                            </div>

                                                            @if($metadataValueFilter === 'modified' && count($modValuesList) === 0)
                                                                <div style="padding:14px 16px;border-radius:10px;border:1px dashed #cbd5e1;background:#f8fafc;display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:11px;color:#475569;">
                                                                    <span>✓ Tidak ada nilai yang perlu dimodifikasi pada kolom <strong>{{ $activeMetaProfile['source'] }}</strong> (semua format sudah seragam).</span>
                                                                    <button type="button" wire:click="setMetadataValueFilter('all')" style="padding:5px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;font-size:10px;font-weight:800;cursor:pointer;">
                                                                        Lihat Semua {{ count($allValuesList) }} Nilai Unik →
                                                                    </button>
                                                                </div>
                                                            @else
                                                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:8px;max-height:240px;overflow-y:auto;padding-right:4px;">
                                                                    @foreach($displayedMetaValues as $mVal)
                                                                        <div style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;border:1px solid {{ $mVal['is_modified'] ? '#86efac' : ($mVal['needs_standardization'] ? '#fde68a' : '#e2e8f0') }};background:{{ $mVal['is_modified'] ? '#f0fdf4' : ($mVal['needs_standardization'] ? '#fffdf5' : '#fff') }};">
                                                                            <div style="min-width:0;flex:1;">
                                                                                <div style="font-size:10px;color:#64748b;display:flex;align-items:center;justify-content:space-between;gap:4px;">
                                                                                    <span class="truncate" title="Nilai asli di Excel: {{ $mVal['raw'] }}">
                                                                                        Asli: <code style="background:#e2e8f0;color:#1e293b;padding:1px 5px;border-radius:4px;">{{ \Illuminate\Support\Str::limit($mVal['raw'], 30) }}</code>
                                                                                    </span>
                                                                                    <strong style="color:#15803d;flex-shrink:0;">{{ $mVal['count'] }} baris</strong>
                                                                                </div>
                                                                                <div style="display:flex;align-items:center;gap:5px;margin-top:4px;">
                                                                                    <span style="font-size:10px;color:#16a34a;font-weight:800;" title="Hasil modifikasi / penyeragaman">→</span>
                                                                                    <input
                                                                                        type="text"
                                                                                        value="{{ $mVal['current_target'] }}"
                                                                                        wire:change="updateMetadataDistinctValue(@js($activeMetaProfile['source']), @js($mVal['raw']), $event.target.value)"
                                                                                        style="width:100%;padding:5px 8px;border:1px solid {{ $mVal['is_modified'] ? '#86efac' : '#cbd5e1' }};border-radius:6px;font-size:11px;font-weight:700;color:#0f172a;background:#fff;"
                                                                                    />
                                                                                </div>
                                                                            </div>
                                                                            @if($mVal['is_modified'])
                                                                                <button
                                                                                    type="button"
                                                                                    title="Batalkan koreksi & gunakan nilai asli: {{ $mVal['raw'] }}"
                                                                                    wire:click="revertMetadataDistinctValue(@js($activeMetaProfile['source']), @js($mVal['raw']))"
                                                                                    style="padding:5px 7px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#475569;font-size:9.5px;font-weight:800;cursor:pointer;flex-shrink:0;"
                                                                                >
                                                                                    ↩ Asli
                                                                                </button>
                                                                            @elseif($mVal['needs_standardization'])
                                                                                <button
                                                                                    type="button"
                                                                                    title="Standarisasi ke {{ $mVal['suggested'] }}"
                                                                                    wire:click="updateMetadataDistinctValue(@js($activeMetaProfile['source']), @js($mVal['raw']), @js($mVal['suggested']))"
                                                                                    style="padding:5px 7px;border-radius:6px;border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:800;cursor:pointer;flex-shrink:0;"
                                                                                >
                                                                                    ⚡ Standar
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                            </section>
                                        @endif

                                        {{-- 2. TABEL SPREADSHEET INTERAKTIF (LIVE PREVIEW & EDIT SEL LANGSUNG) --}}
                                        <div class="import-sheet-tab" style="background:#fff;border:1px solid #dce4ef;border-radius:14px;padding:14px;">
                                            <div class="import-sheet-toolbar" style="gap:10px;">
                                                <div class="import-sheet-name">
                                                    <span class="import-sheet-green">X</span>
                                                    <div>
                                                        <strong>Spreadsheet Pembersihan & Preview Interaktif · {{ $this->uploadedFileName() }}</strong>
                                                        <small>Klik pada sel mana pun untuk mengedit nilainya secara langsung. Kolom kosong tetap terjaga pada posisinya tanpa bergeser.</small>
                                                    </div>
                                                </div>

                                                {{-- FILTER KOLOM & BARIS SPREADSHEET --}}
                                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                                    <div class="import-cleaning-tabs-pill">
                                                        <button type="button" class="import-pill-tab {{ $sheetColumnScope === 'priority' ? 'is-active' : '' }}" wire:click="setSheetColumnScope('priority')">
                                                            🎯 Kolom Metadata & Anomali
                                                        </button>
                                                        <button type="button" class="import-pill-tab {{ $sheetColumnScope === 'metadata' ? 'is-active' : '' }}" wire:click="setSheetColumnScope('metadata')">
                                                            🏛️ Khusus Metadata
                                                        </button>
                                                        <button type="button" class="import-pill-tab {{ $sheetColumnScope === 'all' ? 'is-active' : '' }}" wire:click="setSheetColumnScope('all')">
                                                            📊 Semua Kolom ({{ $sheetSlice['all_columns_count'] }})
                                                        </button>
                                                    </div>

                                                    <div class="import-cleaning-tabs-pill">
                                                        <button type="button" class="import-pill-tab {{ $sheetRowScope === 'all' ? 'is-active' : '' }}" wire:click="setSheetRowScope('all')">
                                                            📋 Semua Baris ({{ $sheetSlice['total_rows'] }})
                                                        </button>
                                                        <button type="button" class="import-pill-tab {{ $sheetRowScope === 'variations' ? 'is-active' : '' }}" wire:click="setSheetRowScope('variations')">
                                                            ⚠️ Perlu Standarisasi ({{ $sheetSlice['variation_rows_count'] }})
                                                        </button>
                                                        <button type="button" class="import-pill-tab {{ $sheetRowScope === 'edited' ? 'is-active' : '' }}" wire:click="setSheetRowScope('edited')">
                                                            ✏️ Telah Diedit ({{ $sheetSlice['edited_rows_count'] }})
                                                        </button>
                                                    </div>

                                                    <input
                                                        type="search"
                                                        wire:model.live.debounce.300ms="sheetSearch"
                                                        placeholder="🔍 Cari Diponegoro, pengawas, #baris..."
                                                        style="min-width:220px;padding:6px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:11px;background:#fff;"
                                                    />
                                                </div>
                                            </div>

                                            <div class="import-sheet-scroll" role="region" aria-label="Spreadsheet Pembersihan Data Interaktif" tabindex="0">
                                                <table class="import-excel-table">
                                                    <thead>
                                                        <tr class="import-excel-letters">
                                                            <th class="import-excel-corner">Baris</th>
                                                            @foreach($sheetSlice['columns'] as $col)
                                                                <th>
                                                                    <div style="display:flex;align-items:center;justify-content:center;gap:5px;">
                                                                        <span>Kolom {{ $col['letter'] }}</span>
                                                                        <span style="padding:1px 6px;border-radius:4px;font-size:9px;background:{{ $col['is_metadata'] ? '#e0e7ff' : ($col['is_identity'] ? '#dcfce7' : '#f1f5f9') }};color:{{ $col['is_metadata'] ? '#3730a3' : ($col['is_identity'] ? '#166534' : '#475569') }};">
                                                                            {{ $col['badge'] }}
                                                                        </span>
                                                                    </div>
                                                                </th>
                                                            @endforeach
                                                        </tr>
                                                        <tr class="import-excel-headers">
                                                            <th class="import-excel-row-number">1</th>
                                                            @foreach($sheetSlice['columns'] as $col)
                                                                <th title="{{ $col['header'] }}" style="{{ $col['is_metadata'] ? 'background:#eef2ff;color:#1e1b4b;' : '' }}">
                                                                    {{ $col['header'] !== '' ? $col['header'] : '(Kolom kosong)' }}
                                                                </th>
                                                            @endforeach
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($sheetSlice['rows'] as $rowItem)
                                                            <tr>
                                                                <th class="import-excel-row-number" style="font-weight:800;">
                                                                    #{{ $rowItem['row_number'] }}
                                                                </th>
                                                                @foreach($sheetSlice['columns'] as $col)
                                                                    @php
                                                                        $cIdx = $col['index'];
                                                                        $cell = $rowItem['cells'][$cIdx] ?? ['raw' => '', 'value' => '', 'suggested' => '', 'is_edited' => false, 'has_variation' => false];
                                                                        $cellBg = $cell['is_edited']
                                                                            ? 'background:#ecfdf5;'
                                                                            : ($cell['has_variation'] ? 'background:#fffbeb;' : '');
                                                                    @endphp
                                                                    <td style="padding:3px 5px;vertical-align:middle;{{ $cellBg }}">
                                                                        <div style="display:flex;align-items:center;gap:4px;">
                                                                            <input
                                                                                type="text"
                                                                                value="{{ $cell['value'] }}"
                                                                                placeholder="(kosong)"
                                                                                title="{{ $cell['is_edited'] ? 'Nilai asli: '.$cell['raw'].' → Diseragamkan: '.$cell['value'] : ($cell['value'] !== '' ? $cell['value'] : 'Kolom kosong / nullable') }}"
                                                                                wire:change="updateSpreadsheetCell({{ $rowItem['row_number'] }}, {{ $cIdx }}, @js($cell['raw']), $event.target.value)"
                                                                                style="width:100%;min-width:130px;padding:4px 7px;border:1px solid {{ $cell['is_edited'] ? '#86efac' : ($cell['has_variation'] ? '#fcd34d' : 'transparent') }};border-radius:6px;background:{{ $cell['is_edited'] ? '#ffffff' : 'transparent' }};font-size:11.5px;font-weight:{{ $col['is_metadata'] ? '700' : '400' }};color:{{ $cell['value'] === '' ? '#94a3b8' : '#0f172a' }};"
                                                                            />
                                                                            @if($cell['is_edited'])
                                                                                <span title="Telah diseragamkan dari: {{ $cell['raw'] }}" style="flex-shrink:0;padding:1px 5px;border-radius:4px;background:#16a34a;color:#fff;font-size:9px;font-weight:800;">
                                                                                    ✓
                                                                                </span>
                                                                            @elseif($cell['has_variation'] && $cell['suggested'] !== '' && $cell['suggested'] !== $cell['value'])
                                                                                <button
                                                                                    type="button"
                                                                                    title="Klik untuk menyeragamkan menjadi: {{ $cell['suggested'] }}"
                                                                                    wire:click="updateSpreadsheetCell({{ $rowItem['row_number'] }}, {{ $cIdx }}, @js($cell['raw']), @js($cell['suggested']))"
                                                                                    style="flex-shrink:0;padding:2px 6px;border-radius:5px;border:1px solid #f59e0b;background:#fef3c7;color:#92400e;font-size:9px;font-weight:800;cursor:pointer;white-space:nowrap;"
                                                                                >
                                                                                    ⚡ {{ \Illuminate\Support\Str::limit($cell['suggested'], 16) }}
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <th class="import-excel-row-number">—</th>
                                                                <td colspan="{{ max(1, count($sheetSlice['columns'])) }}" style="padding:20px;text-align:center;color:#64748b;">
                                                                    Tidak ada baris yang cocok dengan filter / pencarian saat ini.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>

                                            {{-- PAGINATION BAR SPREADSHEET --}}
                                            <div class="import-sheet-footer" style="margin-top:8px;align-items:center;">
                                                <span>
                                                    <i></i> Menampilkan halaman <strong>{{ $sheetSlice['page'] }}</strong> dari <strong>{{ $sheetSlice['last_page'] }}</strong>
                                                    ({{ number_format($sheetSlice['total_matches'], 0, ',', '.') }} baris cocok · {{ number_format($sheetSlice['edited_cells_count'], 0, ',', '.') }} sel diseragamkan)
                                                </span>
                                                <div style="display:flex;align-items:center;gap:6px;">
                                                    <select wire:model.live="sheetPerPage" style="padding:4px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:10px;font-weight:700;">
                                                        <option value="15">15 baris / hal</option>
                                                        <option value="30">30 baris / hal</option>
                                                        <option value="50">50 baris / hal</option>
                                                    </select>
                                                    <button type="button" class="import-page-btn" wire:click="gotoSheetPage(1)" @disabled($sheetSlice['page'] <= 1)>« Awal</button>
                                                    <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $sheetSlice['page'] - 1 }})" @disabled($sheetSlice['page'] <= 1)>← Sebelumnya</button>
                                                    <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $sheetSlice['page'] + 1 }})" @disabled($sheetSlice['page'] >= $sheetSlice['last_page'])>Berikutnya →</button>
                                                    <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $sheetSlice['last_page'] }})" @disabled($sheetSlice['page'] >= $sheetSlice['last_page'])>Akhir »</button>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        {{-- MODE DAFTAR ATURAN KOLOM PERTANYAAN --}}
                                        <div class="import-cleaning-nav-bar">
                                            <div class="import-cleaning-tabs-pill" role="tablist" aria-label="Filter status pertanyaan">
                                                <button type="button" role="tab" aria-selected="{{ $cleaningFilterTab === 'review' ? 'true' : 'false' }}" class="import-pill-tab {{ $cleaningFilterTab === 'review' ? 'is-active is-review' : '' }}" wire:click="$set('cleaningFilterTab', 'review')">
                                                    <span>⚠️ Perlu Ditinjau</span>
                                                    <span class="import-pill-badge">{{ $cleaningStats['review'] }}</span>
                                                </button>
                                                <button type="button" role="tab" aria-selected="{{ $cleaningFilterTab === 'fixed' ? 'true' : 'false' }}" class="import-pill-tab {{ $cleaningFilterTab === 'fixed' ? 'is-active is-fixed' : '' }}" wire:click="$set('cleaningFilterTab', 'fixed')">
                                                    <span>✏️ Diperbaiki / Data Asli</span>
                                                    <span class="import-pill-badge">{{ $cleaningStats['fixed'] }}</span>
                                                </button>
                                                <button type="button" role="tab" aria-selected="{{ $cleaningFilterTab === 'valid' ? 'true' : 'false' }}" class="import-pill-tab {{ $cleaningFilterTab === 'valid' ? 'is-active is-valid' : '' }}" wire:click="$set('cleaningFilterTab', 'valid')">
                                                    <span>✓ Sesuai</span>
                                                    <span class="import-pill-badge">{{ $cleaningStats['valid'] }}</span>
                                                </button>
                                                <button type="button" role="tab" aria-selected="{{ $cleaningFilterTab === 'all' ? 'true' : 'false' }}" class="import-pill-tab {{ $cleaningFilterTab === 'all' ? 'is-active' : '' }}" wire:click="$set('cleaningFilterTab', 'all')">
                                                    <span>📋 Semua Kolom</span>
                                                    <span class="import-pill-badge">{{ $cleaningStats['all'] }}</span>
                                                </button>
                                            </div>
                                            @if($cleaningStats['applied_fixes'] > 0)
                                                <div class="import-cleaning-summary-chip">
                                                    <span>✓ {{ $cleaningStats['applied_fixes'] }} nilai disesuaikan</span>
                                                </div>
                                            @endif
                                        </div>

                                        @php $renderedCount = 0; @endphp
                                        @forelse($cleaningProfiles as $profileIndex => $profile)
                                            @php
                                                $hasIssues = $this->profileHasIssues($profileIndex);
                                                $isFixed = $this->profileIsFixed($profileIndex);
                                                $isValid = $this->profileIsValid($profileIndex);
                                                $isKeptOriginal = !empty($data['cleaning_keep_original'][$profile['source'] ?? '']);

                                                if ($cleaningFilterTab === 'review' && ! $hasIssues) continue;
                                                if ($cleaningFilterTab === 'fixed' && ! $isFixed) continue;
                                                if ($cleaningFilterTab === 'valid' && ! $isValid) continue;

                                                $renderedCount++;
                                            @endphp

                                            @if((($profile['is_all_valid'] ?? false) && empty($profile['values'])) || $isKeptOriginal)
                                                <article class="import-cleaning-question is-compact-valid">
                                                    <div class="import-compact-valid-inner">
                                                        <div class="import-compact-valid-left">
                                                            <span class="import-valid-check-icon">✓</span>
                                                            <div>
                                                                <div class="import-compact-meta">
                                                                    <small>{{ strtoupper($this->cleaningTypeLabel($profile['type'])) }} · {{ $isKeptOriginal ? 'SESUAI DATA ASLI' : 'KOLOM VALID' }}</small>
                                                                    @if(!empty($profile['detected_format']))
                                                                        <span class="import-format-tag">Format: {{ $profile['detected_format'] }}</span>
                                                                    @endif
                                                                </div>
                                                                <strong>{{ $profile['source'] }}</strong>
                                                                <div class="import-compact-count">
                                                                    @if($isKeptOriginal)
                                                                        Diterapkan sesuai data asli ({{ number_format((int) ($profile['total_answers'] ?? 0), 0, ',', '.') }} baris jawaban dipertahankan)
                                                                    @else
                                                                        {{ number_format((int) ($profile['valid_answers'] ?? $profile['total_answers'] ?? 0), 0, ',', '.') }} baris jawaban (100%) valid & konsisten
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="import-compact-valid-right">
                                                            <button type="button" class="import-inspect-btn" wire:click="inspectRawRowsByProfile({{ $profileIndex }})">
                                                                👁 Lihat Data Asli
                                                            </button>
                                                            <span class="import-cleaning-status is-resolved">✓ {{ $isKeptOriginal ? 'Sesuai data asli' : 'Sesuai' }}</span>
                                                        </div>
                                                    </div>
                                                </article>
                                            @else
                                                <section class="import-cleaning-question {{ $hasIssues ? 'has-issues' : 'is-resolved' }}">
                                                    <header>
                                                        <div>
                                                            <div class="import-compact-meta">
                                                                <small>{{ strtoupper($this->cleaningTypeLabel($profile['type'])) }} · KOLOM JAWABAN</small>
                                                                @if(!empty($profile['detected_format']))
                                                                    <span class="import-format-tag">Format Terdeteksi: {{ $profile['detected_format'] }}</span>
                                                                @endif
                                                            </div>
                                                            <strong>{{ $profile['source'] }}</strong>
                                                        </div>
                                                        <div class="import-cleaning-header-actions">
                                                            <button type="button" class="import-autofix-btn" style="background:#f0fdf4;color:#15803d;border-color:#bbf7d0" wire:click="applyOriginalDataForColumn({{ $profileIndex }})">
                                                                ✓ Terapkan sesuai data asli
                                                            </button>
                                                            @if(!empty($profile['can_autofix_date']))
                                                                <button type="button" class="import-autofix-btn" wire:click="autoFixDateColumn({{ $profileIndex }})" title="Normalisasi semua variasi format tanggal pada kolom ini (termasuk yang ada jam/pukul/WIB, tanda kurung, atau pemisah spasi) ke format standar YYYY-MM-DD">
                                                                    🧹 Normalisasi Tanggal → YYYY-MM-DD
                                                                </button>
                                                            @endif
                                                            @if(!empty($profile['can_automatch_choices']))
                                                                <button type="button" class="import-autofix-btn" wire:click="autoMatchChoices({{ $profileIndex }})">
                                                                    ⚡ Cocokkan Otomatis
                                                                </button>
                                                            @endif
                                                            @if(!empty($profile['has_dash_values']))
                                                                <button type="button" class="import-autofix-btn" style="background: #eef2ff; color: #4338ca; border-color: #c7d2fe" wire:click="autoSkipDashValues({{ $profileIndex }})">
                                                                    ⚡ Kosongkan Simbol (-)
                                                                </button>
                                                            @endif
                                                            <button type="button" class="import-inspect-btn" wire:click="inspectRawRowsByProfile({{ $profileIndex }})">
                                                                👁 Lihat Data Asli
                                                            </button>
                                                            @if(count($profile['options']))
                                                                <span class="import-options-count-badge">{{ count($profile['options']) }} pilihan</span>
                                                            @endif
                                                        </div>
                                                    </header>

                                                    @if(count($profile['options']))
                                                        <div class="import-cleaning-options">
                                                            <span>Pilihan yang akan dipakai:</span>
                                                            @foreach($profile['options'] as $option)
                                                                <strong>{{ $option }}</strong>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    @if($profile['omitted_distinct_count'] > 0)
                                                        <div class="import-warning">
                                                            <strong>Perhatian:</strong> {{ number_format($profile['omitted_distinct_count'], 0, ',', '.') }} nilai unik lainnya tidak ditampilkan semua. Klik <strong>✓ Terapkan sesuai data asli</strong> di atas jika ingin mempertahankan seluruh jawaban asli pada kolom ini.
                                                        </div>
                                                    @endif

                                                    <div class="import-cleaning-table-wrap">
                                                        <table class="import-cleaning-table">
                                                            <thead>
                                                                <tr>
                                                                    <th>Nilai pada file sumber</th>
                                                                    <th>Jumlah baris</th>
                                                                    <th>Status</th>
                                                                    <th>Tindakan perbaikan</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($profile['values'] as $valueIndex => $value)
                                                                    <tr>
                                                                        <td>
                                                                            <div class="import-val-cell">
                                                                                <code>{{ $value['value'] }}</code>
                                                                                <button type="button" class="import-val-inspect-btn" title="Cari baris responden dengan nilai ini" wire:click="inspectRawRowsByProfileValue({{ $profileIndex }}, {{ $valueIndex }})">
                                                                                    👁 Responden
                                                                                </button>
                                                                            </div>
                                                                        </td>
                                                                        <td><strong>{{ number_format((int) $value['count'], 0, ',', '.') }}</strong> baris</td>
                                                                        <td>
                                                                            <span class="import-cleaning-status {{ $this->isCleaningValueResolved($profileIndex, $valueIndex) ? 'is-resolved' : 'is-review' }}">
                                                                                {{ $this->cleaningValueStatusLabel($profileIndex, $valueIndex) }}
                                                                            </span>
                                                                        </td>
                                                                        <td>
                                                                            <div class="import-action-cell">
                                                                                <select wire:model.live="data.cleaning_actions.{{ $profileIndex }}.{{ $valueIndex }}" aria-label="Tindakan untuk nilai {{ $value['value'] }}">
                                                                                    <option value="review">Pilih tindakan</option>
                                                                                    <option value="keep">Terapkan sesuai data asli</option>
                                                                                    <option value="skip">Jadikan jawaban kosong</option>
                                                                                    @foreach($profile['options'] as $optionIndex => $option)
                                                                                        <option value="map:{{ $optionIndex }}">Samakan menjadi “{{ $option }}”</option>
                                                                                    @endforeach
                                                                                    <option value="replace">Koreksi dengan nilai lain</option>
                                                                                </select>
                                                                                @if(($data['cleaning_actions'][$profileIndex][$valueIndex] ?? '') === 'replace')
                                                                                    <input type="text" class="import-cleaning-replacement" wire:model.live.debounce.300ms="data.cleaning_replacements.{{ $profileIndex }}.{{ $valueIndex }}" placeholder="{{ $profile['type'] === 'date' ? 'Contoh: 2026-10-20' : ($profile['type'] === 'time' ? 'Contoh: 09:30' : (in_array($profile['type'], ['number', 'linear_scale', 'rating'], true) ? 'Masukkan angka yang valid' : (in_array($profile['type'], ['checkbox', 'checkbox_grid'], true) ? 'Pisahkan setiap pilihan dengan koma' : 'Masukkan nilai yang sesuai tipe jawaban'))) }}" aria-label="Nilai koreksi untuk {{ $value['value'] }}" />
                                                                                @endif
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </section>
                                            @endif
                                        @empty
                                            <div class="import-empty-analysis">
                                                <strong>Tidak ada kolom bertipe khusus yang perlu dibersihkan</strong>
                                                <p>Jawaban teks bebas tetap dipertahankan. Anda dapat langsung melanjutkan ke tahap Persiapan data.</p>
                                            </div>
                                        @endforelse

                                        @if(count($cleaningProfiles) > 0 && $renderedCount === 0)
                                            <div class="import-empty-analysis" style="padding: 30px; text-align: center;">
                                                <strong>✓ Tidak ada lagi kolom yang perlu ditinjau pada tab ini.</strong>
                                                <p>Semua kolom sudah sesuai atau telah diterapkan sesuai data asli.</p>
                                            </div>
                                        @endif
                                    @endif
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
                                        @if($importFinished)<div class="import-progress-finished" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;"><div><strong>{{ ($importProgress['status'] ?? '') === 'rolled_back' ? '↩ Import telah ditarik kembali (Undo)' : (($importProgress['failed'] ?? 0) > 0 ? 'Import selesai dengan catatan' : 'Import berhasil selesai') }}</strong><p>Periksa rincian baris berhasil & gagal lengkap dengan paginasi pada halaman Detail Riwayat Import.</p></div><div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;"><a href="{{ \App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource::getUrl('view', ['record' => $importBatchId]) }}" style="padding:7px 12px;border-radius:8px;background:#2563eb;color:#fff;text-decoration:none;font-size:11px;font-weight:800;">🔍 Detail Baris Berhasil & Gagal (Paginasi) →</a>@if(($importProgress['status'] ?? '') !== 'rolled_back' && ((int) ($importProgress['success'] ?? 0) > 0))<button type="button" wire:click="undoActiveImportBatch" wire:confirm="Yakin ingin menarik kembali (Undo) seluruh data hasil import dari Batch #{{ $importBatchId }}? Data pada grafik laporan & kalender dasbor juga akan ditarik kembali." style="padding:7px 12px;border-radius:8px;border:1px solid #fecdd3;background:#fff1f2;color:#be123c;font-size:11px;font-weight:800;cursor:pointer;">↩ Undo / Tarik Kembali Import</button>@endif</div></div>@endif
                                    @else<div class="import-empty-analysis"><strong>Import belum dimulai</strong><p>Setelah konfigurasi selesai, jalankan import untuk memantau progresnya di sini.</p></div>@endif
                                </div>
                            @else
                                @php
                                    $finalSlice = \App\Services\SurveyResultImportService::getInteractiveSpreadsheetSlice(
                                        $this->getImportFilePath(),
                                        'local',
                                        $sheetPage,
                                        $sheetPerPage,
                                        'all',
                                        'all',
                                        $sheetSearch,
                                        (string) ($data['audience'] ?? 'peserta'),
                                        $this->buildEffectivePreviewRules(),
                                        $preview['cleaning_profiles'] ?? [],
                                    );
                                @endphp
                                <div class="import-sheet-tab">
                                    <div class="import-sheet-toolbar">
                                        <div class="import-sheet-name">
                                            <span class="import-sheet-green">X</span>
                                            <div>
                                                <strong>{{ $this->uploadedFileName() }} · Preview Hasil Akhir Siap Import</strong>
                                                <small>Menampilkan data yang telah dibersihkan & diseragamkan · Anda masih dapat mengedit sel sebelum klik Mulai import</small>
                                            </div>
                                        </div>
                                        <div class="import-table-meta" style="align-items:center;">
                                            <span>{{ $finalSlice['all_columns_count'] }} kolom</span>
                                            <span>{{ number_format((int) $finalSlice['total_rows'], 0, ',', '.') }} baris</span>
                                            @if($finalSlice['edited_cells_count'] > 0)
                                                <span style="background:#ecfdf5;border-color:#86efac;color:#15803d;font-weight:800;">
                                                    ✓ {{ number_format((int) $finalSlice['edited_cells_count'], 0, ',', '.') }} sel diseragamkan
                                                </span>
                                            @endif
                                            <input
                                                type="search"
                                                wire:model.live.debounce.300ms="sheetSearch"
                                                placeholder="🔍 Cari data di preview..."
                                                style="padding:5px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:11px;background:#fff;"
                                            />
                                        </div>
                                    </div>
                                    <div class="import-sheet-scroll" role="region" aria-label="Tabel preview Excel" tabindex="0">
                                        <table class="import-excel-table">
                                            <thead>
                                                <tr class="import-excel-letters">
                                                    <th class="import-excel-corner">⌗</th>
                                                    @foreach($finalSlice['columns'] as $col)
                                                        <th>{{ $col['letter'] }} · {{ $col['badge'] }}</th>
                                                    @endforeach
                                                </tr>
                                                <tr class="import-excel-headers">
                                                    <th class="import-excel-row-number">1</th>
                                                    @foreach($finalSlice['columns'] as $col)
                                                        <th title="{{ $col['header'] }}">{{ $col['header'] !== '' ? $col['header'] : '(Kolom kosong)' }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($finalSlice['rows'] as $rowItem)
                                                    <tr>
                                                        <th class="import-excel-row-number">#{{ $rowItem['row_number'] }}</th>
                                                        @foreach($finalSlice['columns'] as $col)
                                                            @php
                                                                $cIdx = $col['index'];
                                                                $cell = $rowItem['cells'][$cIdx] ?? ['raw' => '', 'value' => '', 'is_edited' => false];
                                                            @endphp
                                                            <td title="{{ $cell['is_edited'] ? 'Asli: '.$cell['raw'].' → '.$cell['value'] : $cell['value'] }}" style="{{ $cell['is_edited'] ? 'background:#ecfdf5;font-weight:700;color:#065f46;' : '' }}">
                                                                {{ $cell['value'] }}
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <th class="import-excel-row-number">2</th>
                                                        <td colspan="{{ max(1, count($finalSlice['columns'])) }}">Tidak ada baris yang bisa dipreview.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="import-sheet-footer" style="align-items:center;">
                                        <span><i></i> Halaman <strong>{{ $finalSlice['page'] }}</strong> dari <strong>{{ $finalSlice['last_page'] }}</strong> ({{ number_format($finalSlice['total_matches'], 0, ',', '.') }} baris)</span>
                                        <div style="display:flex;align-items:center;gap:6px;">
                                            <button type="button" class="import-page-btn" wire:click="gotoSheetPage(1)" @disabled($finalSlice['page'] <= 1)>« Awal</button>
                                            <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $finalSlice['page'] - 1 }})" @disabled($finalSlice['page'] <= 1)>← Sebelumnya</button>
                                            <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $finalSlice['page'] + 1 }})" @disabled($finalSlice['page'] >= $finalSlice['last_page'])>Berikutnya →</button>
                                            <button type="button" class="import-page-btn" wire:click="gotoSheetPage({{ $finalSlice['last_page'] }})" @disabled($finalSlice['page'] >= $finalSlice['last_page'])>Akhir »</button>
                                        </div>
                                    </div>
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
                                @else
                                    <button type="button" class="import-secondary-btn" wire:click="minimizePreviewDialog">Minimalkan ke pojok</button>
                                    @if($hasPreview)
                                        <button type="button" class="import-primary-btn" wire:click="setPreviewTab('preview')">Kembali ke preview</button>
                                    @else
                                        <button type="button" class="import-primary-btn" wire:click="closePreviewDialog">Selesai & Tutup</button>
                                    @endif
                                @endif
                            </div>
                        </footer>
                    @else
                        @if($importBatchId)
                            <div class="import-minimized-dock">
                                <div class="import-minimized-progress-track">
                                    <span
                                        class="{{ $isBatchDone ? ($batchStatus === 'failed' ? 'is-danger' : ($batchFailedCount > 0 ? 'is-warning' : 'is-success')) : 'is-running' }}"
                                        style="width: {{ $isBatchDone ? 100 : max(4, $batchPercent) }}%"
                                    ></span>
                                </div>
                                <div class="import-minimized-bar">
                                    <span>
                                        @if($isBatchDone)
                                            @if($batchStatus === 'failed')
                                                <strong style="color:#dc2626;">✕ Import gagal diproses</strong> — klik <em>Lihat Detail</em> untuk memeriksa pesan error.
                                            @elseif($batchFailedCount > 0)
                                                <strong style="color:#d97706;">⚠️ Selesai dengan catatan</strong> — <b>{{ number_format($batchSuccessCount, 0, ',', '.') }}</b> berhasil, <b style="color:#dc2626;">{{ number_format($batchFailedCount, 0, ',', '.') }}</b> gagal.
                                            @else
                                                <strong style="color:#15803d;">✓ Import Selesai 100%!</strong> — seluruh <b>{{ number_format($batchSuccessCount, 0, ',', '.') }}</b> baris berhasil masuk.
                                            @endif
                                        @else
                                            <strong style="color:#2563eb;">⏳ Sedang mengimport ({{ $batchPercent }}%)</strong> — {{ number_format((int) ($importProgress['processed'] ?? 0), 0, ',', '.') }} dari {{ number_format((int) ($importProgress['total'] ?? 0), 0, ',', '.') }} baris.
                                        @endif
                                    </span>
                                    <button type="button" class="import-min-primary-btn" wire:click="openImportProgressDetail">Lihat Detail</button>
                                    <button type="button" wire:click="closePreviewDialog">Tutup</button>
                                </div>
                            </div>
                        @else
                            <div class="import-minimized-bar"><span>Preview siap — {{ number_format((int) ($preview['total_rows'] ?? 0), 0, ',', '.') }} baris, {{ count($preview['headers'] ?? []) }} kolom</span><button type="button" wire:click="minimizePreviewDialog">Pulihkan</button><button type="button" wire:click="closePreviewDialog">Tutup</button></div>
                        @endif
                    @endif
                </section>
            </div>
        @endif

        {{-- MODAL INSPEKSI DATA ASLI RESPONDEN (HANYA DATA ANOMALI / INKONSISTEN & BERPAGINASI) --}}
        @if($rawDataModalOpen)
            <div class="import-cleaning-alert-backdrop" style="z-index: 10002" wire:click.self="closeRawDataModal">
                <section class="import-raw-data-modal" role="dialog" aria-modal="true">
                    <header class="import-raw-modal-header">
                        <div>
                            <span class="import-eyebrow">INSPEKSI DATA ASLI</span>
                            <h3>Data Responden pada File Sumber</h3>
                            <p>
                                Kolom: <strong>{{ $rawRowsData['target_header'] ?? '-' }}</strong>
                                @if(!empty($rawRowsData['target_value']))
                                    · Nilai Spesifik: <code>{{ $rawRowsData['target_value'] }}</code>
                                @else
                                    · <span class="import-inconsistent-tag">Menampilkan data inkonsisten saja</span>
                                @endif
                                (Ditemukan {{ number_format($rawRowsData['total_matches'] ?? 0, 0, ',', '.') }} baris)
                            </p>
                        </div>
                        <button type="button" class="import-modal-close" wire:click="closeRawDataModal" aria-label="Tutup dialog">×</button>
                    </header>
                    <div class="import-raw-modal-body">
                        @if(empty($rawRowsData['rows']))
                            <div class="import-empty-analysis">
                                <strong>Tidak ada baris anomali pada kolom ini</strong>
                                <p>Semua baris responden telah terisi dengan format valid atau nilai yang konsisten.</p>
                            </div>
                        @else
                            <div class="import-raw-table-wrap">
                                <table class="import-raw-table">
                                    <thead>
                                        <tr>
                                            <th>Baris</th>
                                            <th>Nama Responden</th>
                                            <th>Email</th>
                                            <th>Waktu Pengisian</th>
                                            <th>Nilai Kolom Ini</th>
                                            <th style="text-align: right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rawRowsData['rows'] as $r)
                                            <tr class="{{ !empty($r['has_inconsistency']) ? 'is-row-flagged' : '' }}">
                                                <td><span class="import-row-badge">#{{ $r['row_number'] }}</span></td>
                                                <td><strong>{{ $r['name'] }}</strong></td>
                                                <td><span class="import-email-text">{{ $r['email'] }}</span></td>
                                                <td><small class="import-time-text">{{ $r['timestamp'] }}</small></td>
                                                <td>
                                                    <code class="{{ !empty($r['has_inconsistency']) ? 'is-invalid-code' : '' }}">
                                                        {{ $r['cell_value'] !== '' ? $r['cell_value'] : '(kosong / simbol -)' }}
                                                    </code>
                                                </td>
                                                <td style="text-align: right">
                                                    <button type="button" class="import-inspect-row-btn" wire:click="inspectFullRowDetail({{ $r['row_number'] }})">
                                                        Lihat Semua Kolom →
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                    <footer class="import-raw-modal-footer">
                        <div class="import-pagination-controls">
                            <span class="import-page-indicator">
                                Halaman <strong>{{ $rawRowsData['page'] ?? 1 }}</strong> dari <strong>{{ max(1, $rawRowsData['last_page'] ?? 1) }}</strong>
                                ({{ number_format($rawRowsData['total_matches'] ?? 0, 0, ',', '.') }} baris)
                            </span>
                            <div class="import-page-buttons">
                                <button type="button" class="import-page-btn" wire:click="previousRawDataPage" @if(($rawRowsData['page'] ?? 1) <= 1) disabled @endif>
                                    ← Sebelumnya
                                </button>
                                <button type="button" class="import-page-btn" wire:click="nextRawDataPage" @if(($rawRowsData['page'] ?? 1) >= ($rawRowsData['last_page'] ?? 1)) disabled @endif>
                                    Berikutnya →
                                </button>
                            </div>
                        </div>
                        <button type="button" class="import-secondary-btn" wire:click="closeRawDataModal">Tutup</button>
                    </footer>
                </section>
            </div>
        @endif

        {{-- MODAL DETAIL LENGKAP SEMUA KOLOM (DENGAN PENANDAAN MERAH UNTUK KOLOM TIDAK SESUAI) --}}
        @if($rowDetailModalOpen)
            <div class="import-cleaning-alert-backdrop" style="z-index: 10005" wire:click.self="closeRowDetailModal">
                <section class="import-raw-data-modal" style="width: min(100%, 820px)" role="dialog" aria-modal="true">
                    <header class="import-raw-modal-header">
                        <div>
                            <span class="import-eyebrow">DETAIL BARIS LENGKAP RESPONDEN</span>
                            <h3>Baris #{{ $selectedRowDetail['row_number'] ?? '-' }} · {{ $selectedRowDetail['name'] ?? '-' }}</h3>
                            <p>
                                Email: <strong>{{ $selectedRowDetail['email'] ?? '-' }}</strong>
                                @if(!empty($selectedRowDetail['email_has_typo']))
                                    <span class="import-typo-warning">⚠️ Typo Domain (Asli: {{ $selectedRowDetail['raw_email'] }})</span>
                                @endif
                                · Waktu: {{ $selectedRowDetail['timestamp'] ?? '-' }}
                            </p>
                            @if(($selectedRowDetail['invalid_count'] ?? 0) > 0)
                                <div class="import-row-error-summary">
                                    ⚠️ Ditemukan <strong>{{ $selectedRowDetail['invalid_count'] }} kolom</strong> tidak sesuai / inkonsisten (ditandai merah).
                                </div>
                            @else
                                <div class="import-row-valid-summary">
                                    ✓ Semua data pada baris responden ini konsisten dan valid.
                                </div>
                            @endif
                        </div>
                        <button type="button" class="import-modal-close" wire:click="closeRowDetailModal" aria-label="Tutup">×</button>
                    </header>
                    <div class="import-raw-modal-body" style="max-height: 55vh; overflow-y: auto;">
                        <div class="import-raw-table-wrap">
                            <table class="import-raw-table import-detail-table">
                                <thead>
                                    <tr>
                                        <th style="width: 38%">Nama Kolom / Header</th>
                                        <th style="width: 14%">Tipe Kolom</th>
                                        <th>Nilai Sumber</th>
                                        <th style="width: 18%">Status Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($selectedRowDetail['cells'] ?? [] as $cell)
                                        <tr class="import-detail-row status-{{ $cell['status'] ?? 'valid' }}">
                                            <td><strong>{{ $cell['header'] }}</strong></td>
                                            <td><span class="import-type-badge">{{ $this->cleaningTypeLabel($cell['type'] ?? 'text') }}</span></td>
                                            <td>
                                                @if(($cell['status'] ?? '') === 'invalid')
                                                    <code class="import-invalid-value">{{ $cell['value'] !== '' ? $cell['value'] : '(kosong / tidak sesuai)' }}</code>
                                                @elseif(($cell['status'] ?? '') === 'warning')
                                                    <code class="import-warning-value">{{ $cell['value'] }}</code>
                                                @else
                                                    <code>{{ $cell['value'] !== '' ? $cell['value'] : '-' }}</code>
                                                @endif
                                            </td>
                                            <td>
                                                @if(($cell['status'] ?? '') === 'invalid')
                                                    <span class="import-badge-invalid">⚠️ Tidak Sesuai</span>
                                                @elseif(($cell['status'] ?? '') === 'warning')
                                                    <span class="import-badge-warning">⚠️ Typo Email</span>
                                                @elseif(($cell['status'] ?? '') === 'empty')
                                                    <span class="import-badge-empty">Dikosongkan (-)</span>
                                                @else
                                                    <span class="import-badge-valid">✓ Sesuai</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <footer class="import-raw-modal-footer">
                        <button type="button" class="import-secondary-btn" wire:click="closeRowDetailModal">← Kembali</button>
                    </footer>
                </section>
            </div>
        @endif


    </div>

    <style>
        .import-cleaning-tab{display:grid;gap:14px}.import-cleaning-intro{padding:14px 16px;border:1px solid color-mix(in srgb,var(--enc-brand-primary,#4169e1) 22%,#dce7fa);border-radius:12px;background:color-mix(in srgb,var(--enc-brand-primary,#4169e1) 5%,#fff)}.import-cleaning-intro strong{font-size:13px}.import-cleaning-intro p{margin:5px 0 0;font-size:11px;line-height:1.7;color:#6f8098}.import-cleaning-question{overflow:hidden;border:1px solid #e2e8f1;border-radius:12px;background:#fff}.import-cleaning-question>header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 15px;border-bottom:1px solid #e8edf4}.import-cleaning-question>header>div{display:grid;gap:4px;min-width:0}.import-cleaning-question>header small{font-size:9px;letter-spacing:.08em;color:#8090a5;font-weight:800}.import-cleaning-question>header strong{font-size:12px;overflow-wrap:anywhere}.import-cleaning-question>header>span{flex:none;padding:5px 8px;border-radius:999px;background:color-mix(in srgb,var(--enc-brand-primary,#4169e1) 10%,#fff);color:var(--enc-brand-primary,#315fe8);font-size:9px;font-weight:800}.import-cleaning-options{display:flex;flex-wrap:wrap;align-items:center;gap:7px;padding:11px 15px;border-bottom:1px solid #e8edf4;font-size:10px;color:#708099}.import-cleaning-options strong{padding:5px 8px;border:1px solid #dfe8f5;border-radius:7px;background:#f8faff;color:#31506f;font-size:10px}.import-cleaning-table-wrap{overflow:auto}.import-cleaning-table{width:100%;border-collapse:collapse;font-size:11px}.import-cleaning-table th,.import-cleaning-table td{padding:10px 15px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:middle}.import-cleaning-table th{background:#f8faff;color:#71819a;font-size:9px;letter-spacing:.04em;text-transform:uppercase}.import-cleaning-table code{display:inline-block;max-width:320px;padding:4px 7px;border-radius:6px;background:#f1f4f9;color:#29466d;font-size:10px;overflow-wrap:anywhere;white-space:pre-wrap}.import-cleaning-table td:nth-child(2){width:110px;color:#60718a}.import-cleaning-table td:last-child{min-width:250px;width:42%}.import-cleaning-table select{width:100%;min-width:0;padding:8px 9px;border:1px solid #d7e0ec;border-radius:8px;background:#fff;color:#273b57;font-size:10px}.import-cleaning-footnote{display:block;padding:9px 15px;color:#8090a5;font-size:10px}.dark .import-cleaning-intro,.dark .import-cleaning-question{background:#172235;border-color:#344258}.dark .import-cleaning-intro p,.dark .import-cleaning-question>header small,.dark .import-cleaning-options,.dark .import-cleaning-table td:nth-child(2),.dark .import-cleaning-footnote{color:#a1b0c4}.dark .import-cleaning-question>header,.dark .import-cleaning-options,.dark .import-cleaning-table th,.dark .import-cleaning-table td{border-color:#344258}.dark .import-cleaning-options strong,.dark .import-cleaning-table code{background:#111b2b;border-color:#344258;color:#d7e3f4}.dark .import-cleaning-table th{background:#111b2b;color:#a1b0c4}.dark .import-cleaning-table select{background:#111b2b;border-color:#344258;color:#e6edf8}
        .import-cleaning-issue-summary,.import-cleaning-ready{margin-top:10px;padding:10px 12px;border-radius:9px;font-size:11px;line-height:1.6}.import-cleaning-issue-summary{border:1px solid #f1d7a0;background:#fffbeb;color:#8a5a0a}.import-cleaning-ready{border:1px solid #bfe8d3;background:#effcf5;color:#187044}.import-cleaning-status{display:inline-block;padding:4px 7px;border-radius:999px;font-size:9px;font-weight:800;white-space:nowrap}.import-cleaning-status.is-resolved{background:#e8f8ef;color:#187044}.import-cleaning-status.is-review{background:#fff4dc;color:#8a5a0a}.import-cleaning-replacement{display:block;width:100%;min-width:0;margin-top:7px;padding:8px 9px;border:1px solid #d7e0ec;border-radius:8px;background:#fff;color:#273b57;font-size:10px}.import-cleaning-alert-backdrop{position:fixed;inset:0;z-index:10001;display:grid;place-items:center;padding:20px;background:rgba(15,23,42,.58)}.import-cleaning-alert{width:min(100%,410px);padding:24px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;color:#1c2e49;box-shadow:0 24px 70px rgba(15,23,42,.3);text-align:center}.import-cleaning-alert>span{display:grid;place-items:center;width:38px;height:38px;margin:0 auto 12px;border-radius:50%;background:#fff2d7;color:#a16207;font-size:22px;font-weight:800}.import-cleaning-alert h2{margin:0;font-size:17px;font-weight:800}.import-cleaning-alert p{margin:8px 0 18px;color:#61738d;font-size:12px;line-height:1.7}.import-cleaning-alert button{padding:9px 14px;border:0;border-radius:8px;background:var(--enc-brand-primary,#4169e1);color:#fff;font-size:11px;font-weight:800}.import-primary-btn[aria-disabled="true"]{cursor:not-allowed;opacity:.48;filter:grayscale(.25)}.dark .import-cleaning-issue-summary{border-color:#765927;background:#332b1b;color:#f5d68a}.dark .import-cleaning-ready{border-color:#285a43;background:#162e25;color:#a4e5bf}.dark .import-cleaning-status.is-resolved{background:#163326;color:#a4e5bf}.dark .import-cleaning-status.is-review{background:#3b301c;color:#f5d68a}.dark .import-cleaning-replacement,.dark .import-cleaning-alert{border-color:#344258;background:#172235;color:#e6edf8}.dark .import-cleaning-alert p{color:#a1b0c4}
        .import-cleaning-suggestions{border:1px solid #dce7fa;border-radius:14px;background:#fbfdff;overflow:hidden}
        .import-suggestions-header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;background:#f3f7fd;border-bottom:1px solid #e3ecf8}
        .import-suggestions-title{display:flex;align-items:center;gap:10px}
        .import-suggestions-icon{display:grid;place-items:center;width:24px;height:24px;border-radius:6px;background:var(--enc-brand-primary,#4169e1);color:#fff;font-size:12px}
        .import-suggestions-title strong{font-size:12px;color:#1c2e49}
        .import-suggestions-title small{display:block;font-size:10px;color:#718299}
        .import-autofix-all-btn{padding:7px 12px;border:0;border-radius:8px;background:linear-gradient(135deg,var(--enc-brand-primary,#4169e1),#3054c4);color:#fff;font-size:10px;font-weight:800;cursor:pointer;box-shadow:0 2px 6px rgba(49,95,232,.25)}
        .import-suggestions-list{display:grid;gap:8px;padding:12px 16px}
        .import-suggestion-item{display:flex;align-items:flex-start;gap:12px;padding:10px 12px;border:1px solid #e7edf6;border-radius:10px;background:#fff}
        .import-suggestion-item.is-amber{border-color:#faecc8;background:#fffdf7}
        .import-suggestion-item.is-blue{border-color:#d7e5fa;background:#f8fbff}
        .import-suggestion-item.is-rose{border-color:#fbd4d8;background:#fffafa}
        .import-suggestion-item.is-emerald{border-color:#c8ebd8;background:#f7fdfa}
        .import-suggestion-num{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#eaf0f9;color:#334d6e;font-size:10px;font-weight:850;flex:none}
        .import-suggestion-body{flex:1;min-width:0}
        .import-suggestion-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:3px}
        .import-suggestion-head strong{font-size:11px;color:#1c2e49}
        .import-suggestion-badge{padding:3px 7px;border-radius:6px;font-size:9px;font-weight:800}
        .import-suggestion-badge.is-amber{background:#fef3c7;color:#92400e}
        .import-suggestion-badge.is-blue{background:#e0edff;color:#1d4ed8}
        .import-suggestion-badge.is-rose{background:#ffe4e6;color:#be123c}
        .import-suggestion-badge.is-emerald{background:#dcfce7;color:#15803d}
        .import-suggestion-body p{margin:0;font-size:10px;line-height:1.6;color:#61738d}
        .import-suggestion-action{flex:none;align-self:center}
        .import-action-btn{padding:6px 11px;border:1px solid #dfe7f2;border-radius:7px;background:#fff;font-size:10px;font-weight:750;cursor:pointer}
        .import-action-btn.is-amber{background:#fffbeb;border-color:#fde68a;color:#92400e}
        .import-action-btn.is-blue{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}
        .import-action-btn.is-rose{background:#fff1f2;border-color:#fecdd3;color:#be123c}
        .import-action-btn.is-emerald{background:#f0fdf4;border-color:#bbf7d0;color:#15803d}
        .import-cleaning-nav-bar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin:2px 0}
        .import-cleaning-tabs-pill{display:inline-flex;gap:4px;padding:4px;border:1px solid #e1e8f2;border-radius:11px;background:#f4f7fb}
        .import-pill-tab{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border:0;border-radius:8px;background:transparent;color:#5a6e87;font-size:11px;font-weight:700;cursor:pointer}
        .import-pill-tab.is-active{background:#fff;color:#172b49;box-shadow:0 1px 3px rgba(15,23,42,.08)}
        .import-pill-badge{padding:2px 6px;border-radius:999px;background:#e7edf5;color:#475b74;font-size:9px;font-weight:800}
        .import-pill-tab.is-active .import-pill-badge{background:#e9f0fc;color:var(--enc-brand-primary,#315fe8)}
        .import-cleaning-summary-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:8px;background:#ecfdf5;border:1px solid #bbf7d0;color:#15803d;font-size:10px;font-weight:750}
        .import-cleaning-question.is-compact-valid{background:#fcfefd;border-color:#d4eedd}
        .import-compact-valid-inner{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:12px 16px}
        .import-compact-valid-left{display:flex;align-items:center;gap:12px;min-width:0}
        .import-valid-check-icon{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:#dcfce7;color:#15803d;font-size:14px;font-weight:850;flex:none}
        .import-compact-valid-left strong{font-size:12px;color:#1c2e49}
        .import-compact-meta{display:flex;align-items:center;gap:8px;margin-bottom:2px}
        .import-compact-meta small{font-size:9px;font-weight:800;color:#6d839c;letter-spacing:.05em}
        .import-format-tag{display:inline-block;padding:2px 6px;border-radius:5px;background:#edf3fc;color:#2851a3;font-size:9px;font-weight:750}
        .import-compact-count{font-size:10px;color:#166534;font-weight:600;margin-top:2px}
        .import-compact-valid-right{display:flex;align-items:center;gap:8px;flex:none}
        .import-cleaning-header-actions{display:flex;flex-wrap:wrap;align-items:center;gap:7px}
        .import-autofix-btn{padding:6px 10px;border:1px solid #bfdbfe;border-radius:7px;background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:800;cursor:pointer}
        .import-inspect-btn{padding:6px 10px;border:1px solid #dce4ef;border-radius:7px;background:#fff;color:#3b4f6b;font-size:10px;font-weight:700;cursor:pointer}
        .import-inspect-btn:hover{background:#f3f7fd;color:#1c2e49}
        .import-options-count-badge{padding:4px 8px;border-radius:999px;background:#f0f4f9;color:#5a6d85;font-size:9px;font-weight:800}
        .import-val-cell{display:flex;align-items:center;gap:8px}
        .import-val-inspect-btn{padding:3px 7px;border:1px solid #e0e7f1;border-radius:5px;background:#fff;color:#516580;font-size:9px;font-weight:700;cursor:pointer;white-space:nowrap}
        .import-val-inspect-btn:hover{background:#edf3fc;color:#24447a}
        .import-action-cell{display:flex;flex-direction:column;gap:6px}
        .import-raw-data-modal{width:min(100%,880px);border:1px solid #e2e8f0;border-radius:18px;background:#fff;box-shadow:0 24px 70px rgba(15,23,42,.35);overflow:hidden}
        .import-raw-modal-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:18px 22px;border-bottom:1px solid #e8edf4;background:linear-gradient(135deg,#fff,#f8faff)}
        .import-raw-modal-header h3{margin:4px 0 2px;font-size:16px;font-weight:800;color:#172b49}
        .import-raw-modal-header p{margin:0;font-size:11px;color:#61738d}
        .import-modal-close{display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:8px;background:#eef3f9;color:#4b5e78;font-size:18px;cursor:pointer}
        .import-raw-modal-body{max-height:60vh;overflow-y:auto;padding:16px 20px}
        .import-raw-table-wrap{overflow-x:auto}
        .import-raw-table{width:100%;border-collapse:collapse;font-size:11px}
        .import-raw-table th,.import-raw-table td{padding:10px 12px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:middle}
        .import-raw-table th{background:#f8faff;color:#6d7f98;font-size:9px;letter-spacing:.04em;text-transform:uppercase}
        .import-raw-table code{display:inline-block;padding:3px 6px;border-radius:5px;background:#f1f4f9;color:#29466d;font-size:10px}
        .import-row-badge{padding:3px 7px;border-radius:6px;background:#e9effa;color:#264e8a;font-size:9px;font-weight:800;white-space:nowrap}
        .import-inspect-row-btn{padding:5px 9px;border:1px solid #dce4ef;border-radius:6px;background:#fff;color:#35527a;font-size:9px;font-weight:750;cursor:pointer}
        .import-inspect-row-btn:hover{background:#edf3fc;color:#1c2e49}
        .import-raw-modal-footer{display:flex;justify-content:flex-end;align-items:center;gap:10px;padding:12px 20px;border-top:1px solid #e8edf4;background:#fbfcfe}
        .import-inconsistent-tag{display:inline-block;padding:2px 7px;border-radius:5px;background:#fee2e2;color:#991b1b;font-size:10px;font-weight:700}
        .is-row-flagged{background:#fff8f8}
        .is-invalid-code{background:#fee2e2 !important;color:#991b1b !important;border:1px solid #fca5a5}
        .import-email-text{font-size:11px;color:#475569}
        .import-time-text{font-size:10px;color:#64748b}
        .import-pagination-controls{display:flex;align-items:center;justify-content:space-between;flex:1;gap:12px;margin-right:12px}
        .import-page-indicator{font-size:11px;color:#64748b}
        .import-page-indicator strong{color:#1e293b}
        .import-page-buttons{display:flex;gap:6px}
        .import-page-btn{padding:5px 10px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;font-size:10px;font-weight:700;color:#334155;cursor:pointer}
        .import-page-btn:hover:not(:disabled){background:#f8fafc;color:#0f172a}
        .import-page-btn:disabled{opacity:.4;cursor:not-allowed}
        .import-typo-warning{display:inline-block;margin-left:6px;padding:2px 7px;border-radius:5px;background:#fef3c7;color:#b45309;font-size:10px;font-weight:700}
        .import-row-error-summary{margin-top:6px;padding:7px 11px;border-radius:7px;background:#fee2e2;color:#991b1b;font-size:11px;line-height:1.6}
        .import-row-valid-summary{margin-top:6px;padding:7px 11px;border-radius:7px;background:#dcfce7;color:#166534;font-size:11px}
        .import-detail-row.status-invalid{background:#fff1f2 !important}
        .import-detail-row.status-invalid td{border-bottom-color:#fecdd3 !important}
        .import-detail-row.status-warning{background:#fffbeb !important}
        .import-detail-row.status-warning td{border-bottom-color:#fde68a !important}
        .import-detail-row.status-empty{background:#f8fafc}
        .import-type-badge{display:inline-block;padding:2px 6px;border-radius:5px;background:#f1f5f9;color:#475569;font-size:9px;font-weight:700}
        .import-invalid-value{background:#fee2e2 !important;color:#991b1b !important;border:1px solid #fca5a5 !important;font-weight:700}
        .import-warning-value{background:#fef3c7 !important;color:#92400e !important;border:1px solid #fde68a !important}
        .import-badge-invalid{display:inline-block;padding:3px 8px;border-radius:6px;background:#fee2e2;color:#991b1b;font-size:10px;font-weight:800;white-space:nowrap}
        .import-badge-warning{display:inline-block;padding:3px 8px;border-radius:6px;background:#fef3c7;color:#92400e;font-size:10px;font-weight:800;white-space:nowrap}
        .import-badge-empty{display:inline-block;padding:3px 8px;border-radius:6px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:700;white-space:nowrap}
        .import-badge-valid{display:inline-block;padding:3px 8px;border-radius:6px;background:#dcfce7;color:#166534;font-size:10px;font-weight:800;white-space:nowrap}
        .dark .import-inconsistent-tag{background:#4c0519;color:#fecdd3}
        .dark .is-row-flagged{background:#221316}
        .dark .is-invalid-code{background:#4c0519 !important;color:#fecdd3 !important;border-color:#881337}
        .dark .import-email-text{color:#94a3b8}
        .dark .import-time-text{color:#64748b}
        .dark .import-page-indicator{color:#94a3b8}
        .dark .import-page-indicator strong{color:#e2e8f0}
        .dark .import-page-btn{background:#1e293b;border-color:#334155;color:#cbd5e1}
        .dark .import-page-btn:hover:not(:disabled){background:#334155;color:#f8fafc}
        .dark .import-typo-warning{background:#451a03;color:#fde68a}
        .dark .import-row-error-summary{background:#4c0519;color:#fecdd3}
        .dark .import-row-valid-summary{background:#052e16;color:#86efac}
        .dark .import-detail-row.status-invalid{background:#261317 !important}
        .dark .import-detail-row.status-invalid td{border-bottom-color:#4c0519 !important}
        .dark .import-detail-row.status-warning{background:#261d10 !important}
        .dark .import-detail-row.status-warning td{border-bottom-color:#451a03 !important}
        .dark .import-detail-row.status-empty{background:#111b2b}
        .dark .import-type-badge{background:#1e293b;color:#94a3b8}
        .dark .import-invalid-value{background:#4c0519 !important;color:#fecdd3 !important;border-color:#881337 !important}
        .dark .import-warning-value{background:#451a03 !important;color:#fde68a !important;border-color:#78350f !important}
        .dark .import-badge-invalid{background:#4c0519;color:#fecdd3}
        .dark .import-badge-warning{background:#451a03;color:#fde68a}
        .dark .import-badge-empty{background:#1e293b;color:#94a3b8}
        .dark .import-badge-valid{background:#052e16;color:#86efac}
        .dark .import-cleaning-suggestions{border-color:#344258;background:#172235}
        .dark .import-suggestions-header{background:#131c2d;border-color:#2a374b}
        .dark .import-suggestions-title strong{color:#e6edf8}
        .dark .import-suggestions-title small{color:#94a3b8}
        .dark .import-suggestion-item{background:#141e30;border-color:#29374c}
        .dark .import-suggestion-item.is-amber{background:#231d13;border-color:#533e1a}
        .dark .import-suggestion-item.is-blue{background:#131c2d;border-color:#1e3a64}
        .dark .import-suggestion-item.is-rose{background:#261317;border-color:#5c1d27}
        .dark .import-suggestion-item.is-emerald{background:#11241a;border-color:#1b4a30}
        .dark .import-suggestion-num{background:#223147;color:#c3d3eb}
        .dark .import-suggestion-head strong{color:#e6edf8}
        .dark .import-suggestion-badge.is-amber{background:#451a03;color:#fde68a}
        .dark .import-suggestion-badge.is-blue{background:#172554;color:#93c5fd}
        .dark .import-suggestion-badge.is-rose{background:#4c0519;color:#fecdd3}
        .dark .import-suggestion-badge.is-emerald{background:#052e16;color:#86efac}
        .dark .import-suggestion-body p{color:#94a3b8}
        .dark .import-action-btn{background:#172235;border-color:#344258;color:#cbd5e1}
        .dark .import-action-btn.is-amber{background:#302312;border-color:#5a431c;color:#fde68a}
        .dark .import-action-btn.is-blue{background:#13233f;border-color:#234475;color:#93c5fd}
        .dark .import-action-btn.is-rose{background:#351319;border-color:#65222d;color:#fecdd3}
        .dark .import-action-btn.is-emerald{background:#112c1d;border-color:#1f5536;color:#86efac}
        .dark .import-cleaning-tabs-pill{background:#131c2d;border-color:#2d3a4d}
        .dark .import-pill-tab{color:#94a3b8}
        .dark .import-pill-tab.is-active{background:#1d293d;color:#e6edf8}
        .dark .import-pill-badge{background:#233145;color:#cbd5e1}
        .dark .import-cleaning-question.is-compact-valid{background:#122019;border-color:#1e432b}
        .dark .import-valid-check-icon{background:#143e24;color:#86efac}
        .dark .import-compact-valid-left strong{color:#e6edf8}
        .dark .import-compact-count{color:#86efac}
        .dark .import-format-tag{background:#1b2d49;color:#93c5fd}
        .dark .import-autofix-btn{background:#13233f;border-color:#234475;color:#93c5fd}
        .dark .import-inspect-btn{background:#172235;border-color:#344258;color:#cbd5e1}
        .dark .import-options-count-badge{background:#223147;color:#94a3b8}
        .dark .import-val-inspect-btn{background:#172235;border-color:#344258;color:#94a3b8}
        .dark .import-raw-data-modal{background:#172235;border-color:#344258}
        .dark .import-raw-modal-header{background:#131c2d;border-color:#2d3a4d}
        .dark .import-raw-modal-header h3{color:#e6edf8}
        .dark .import-raw-modal-header p{color:#94a3b8}
        .dark .import-modal-close{background:#223147;color:#cbd5e1}
        .dark .import-raw-table th{background:#131c2d;color:#94a3b8}
        .dark .import-raw-table th,.dark .import-raw-table td{border-color:#2d3a4d}
        .dark .import-row-badge{background:#1e3150;color:#93c5fd}
        .dark .import-inspect-row-btn{background:#172235;border-color:#344258;color:#cbd5e1}
        .dark .import-raw-modal-footer{background:#131c2d;border-color:#2d3a4d}
        .kuk-import{--ki-ink:#1c2e49;--ki-muted:#708099;--ki-line:#e3eaf3;color:var(--ki-ink)}
        .import-eyebrow,.import-chart-heading>div>span,.import-outcome-chart-wrap>div:first-child>span{font-size:10px;letter-spacing:.13em;font-weight:850;color:#4268d5}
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
        .import-header-status-pill{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:800;letter-spacing:.01em}
        .import-header-status-pill.is-running{background:#dbeafe;color:#1d4ed8}
        .import-header-status-pill.is-success{background:#dcfce7;color:#15803d;border:1px solid #86efac}
        .import-header-status-pill.is-warning{background:#fef3c7;color:#b45309;border:1px solid #fcd34d}
        .import-header-status-pill.is-danger{background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5}
        .import-preview-dialog.is-minimized.is-batch-completed{border:2px solid #22c55e;box-shadow:0 20px 50px rgba(22,163,74,.25)}
        .import-preview-dialog.is-minimized.is-batch-warning{border:2px solid #f59e0b;box-shadow:0 20px 50px rgba(245,158,11,.22)}
        .import-preview-dialog.is-minimized.is-batch-failed{border:2px solid #ef4444;box-shadow:0 20px 50px rgba(239,68,68,.22)}
        .import-preview-dialog.is-minimized.is-batch-running{border:2px solid #3b82f6;box-shadow:0 20px 50px rgba(59,130,246,.22)}
        .import-minimized-dock{display:flex;flex-direction:column}
        .import-minimized-progress-track{height:5px;width:100%;background:#e2e8f0;overflow:hidden}
        .import-minimized-progress-track>span{display:block;height:100%;transition:width .35s ease}
        .import-minimized-progress-track>span.is-running{background:linear-gradient(90deg,#2563eb,#06b6d4)}
        .import-minimized-progress-track>span.is-success{background:linear-gradient(90deg,#16a34a,#10b981)}
        .import-minimized-progress-track>span.is-warning{background:linear-gradient(90deg,#f59e0b,#eab308)}
        .import-minimized-progress-track>span.is-danger{background:linear-gradient(90deg,#dc2626,#ef4444)}
        .import-min-primary-btn{background:#2563eb !important;color:#fff !important;border-color:#2563eb !important}
        .import-reopen-preview.is-finished-banner{background:#f0fdf4;border-color:#86efac}
        .import-reopen-preview.is-running-banner{background:#eff6ff;border-color:#93c5fd}
        @keyframes importSpinPulse{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
        .is-pulsing-icon{animation:importSpinPulse 2.2s linear infinite}

        /* Hero & alur import (desain selaras dengan halaman laporan) */
        .kuk-import .import-hero{position:relative;display:flex;align-items:center;justify-content:space-between;gap:24px;overflow:hidden;padding:28px 32px;border:0;border-radius:24px;background:linear-gradient(118deg,#122e68 0%,#244fbd 58%,#4978ef 100%);color:#fff;box-shadow:0 16px 40px #214dbb20}
        .kuk-import .import-hero:after{content:"";position:absolute;width:380px;height:380px;right:6%;top:-265px;border:1px solid #ffffff20;border-radius:50%;box-shadow:0 0 0 34px #ffffff08,0 0 0 68px #ffffff06;pointer-events:none}
        .kuk-import .import-hero-copy{position:relative;z-index:1;max-width:760px}
        .kuk-import .import-hero .import-eyebrow{display:inline-flex;align-items:center;gap:8px;color:#dce8ff}
        .kuk-import .import-eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#86efac;box-shadow:0 0 0 4px #86efac22}
        .kuk-import .import-hero h1{margin:9px 0;font-size:clamp(23px,3vw,34px);line-height:1.15;font-weight:750;letter-spacing:-.045em;color:#fff}
        .kuk-import .import-hero p{max-width:720px;margin:0;color:#e0eaff;font-size:13px;line-height:1.75}
        .kuk-import .import-hero-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:17px}
        .kuk-import .import-hero-chips span{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #ffffff2b;border-radius:999px;background:#ffffff0e;color:#eff5ff;font-size:10px;font-weight:600}
        .kuk-import .import-hero-side{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:14px;flex:none}
        .kuk-import .import-hero-icon{display:grid;place-items:center;width:76px;height:76px;border:1px solid #ffffff45;border-radius:24px;background:#ffffff1c;color:#fff;backdrop-filter:blur(6px)}
        .kuk-import .import-hero-link{display:inline-flex;align-items:center;gap:7px;padding:9px 14px;border-radius:11px;background:#fff;color:#244fbd;font-size:11px;font-weight:800;box-shadow:0 8px 18px #09245a35;transition:transform .15s ease}
        .kuk-import .import-hero-link:hover{transform:translateY(-1px)}
        .kuk-import .import-steps{position:relative;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin:0 0 28px;padding:0;list-style:none}
        .kuk-import .import-steps li{position:relative;display:flex;align-items:flex-start;gap:11px;min-width:0;padding:14px;border:1px solid var(--ki-line);border-radius:16px;background:var(--filament-card-bg,#fff);box-shadow:0 3px 12px #172b4d05}
        .kuk-import .import-steps li:not(:last-child):after{content:"";position:absolute;top:50%;right:-9px;z-index:1;width:6px;height:6px;border-top:2px solid #b8c7e6;border-right:2px solid #b8c7e6;transform:translateY(-50%) rotate(45deg)}
        .kuk-import .import-step-icon{display:grid;place-items:center;flex:none;width:34px;height:34px;border-radius:11px;background:#edf3ff;color:#315ee7}
        .kuk-import .import-steps li>div{display:flex;flex-direction:column;gap:2px;min-width:0}
        .kuk-import .import-steps small{color:#6580ba;font-size:9px;font-weight:800;letter-spacing:.1em}
        .kuk-import .import-steps strong{color:var(--ki-ink);font-size:12px;font-weight:760}
        .kuk-import .import-steps li>div>span{color:var(--ki-muted);font-size:10px;line-height:1.45}
        .kuk-import .fi-section{border-radius:18px}
        .kuk-import .fi-section-header-icon{color:#315ee7}
        html.dark .kuk-import .import-steps li,.dark .kuk-import .import-steps li{background:#0f172a;border-color:#334155;box-shadow:none}
        html.dark .kuk-import .import-step-icon,.dark .kuk-import .import-step-icon{background:#1e2b4d;color:#93b4ff}
        html.dark .kuk-import .import-steps small,.dark .kuk-import .import-steps small{color:#93a8d8}
        html.dark .kuk-import .import-hero,.dark .kuk-import .import-hero{background:linear-gradient(118deg,#0b1d44 0%,#1b3a8f 58%,#3158c4 100%);border:0}
        html.dark .kuk-import .import-hero-icon,.dark .kuk-import .import-hero-icon{background:#ffffff14;color:#fff}
        html.dark .kuk-import .import-hero-link,.dark .kuk-import .import-hero-link{background:#0f172a;color:#bcd0ff}
        @media(max-width:1100px){.kuk-import .import-steps{grid-template-columns:repeat(3,minmax(0,1fr))}.kuk-import .import-steps li:nth-child(3):after{display:none}}
        @media(max-width:700px){.kuk-import .import-hero{flex-direction:column;align-items:flex-start;padding:22px 20px;border-radius:18px}.kuk-import .import-hero-side{flex-direction:row;width:100%}.kuk-import .import-hero-icon{display:none}.kuk-import .import-hero p{font-size:12px}.kuk-import .import-steps{grid-template-columns:1fr;gap:8px;margin-bottom:20px}.kuk-import .import-steps li:after{display:none}.kuk-import .import-steps li{padding:11px 12px}}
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
