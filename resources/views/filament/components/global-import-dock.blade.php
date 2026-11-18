@php
    $isImportPage = request()->routeIs('filament.admin.resources.survey-submissions.import');
    $activeBatch = null;

    if (! $isImportPage && auth()->check()) {
        try {
            $dismissedBatchId = (int) session('dismissed_import_batch_id', 0);
            $candidate = \App\Models\SurveyImportBatch::query()
                ->where('uploaded_by', auth()->id())
                ->where(function ($q): void {
                    $q->whereIn('status', ['queued', 'processing'])
                        ->orWhere('finished_at', '>=', now()->subMinutes(5));
                })
                ->latest('id')
                ->first();

            if ($candidate && ($candidate->id !== $dismissedBatchId || in_array($candidate->status, ['queued', 'processing'], true))) {
                $activeBatch = $candidate;
            }
        } catch (\Throwable) {
            $activeBatch = null;
        }
    }
@endphp

@if($activeBatch)
    @php
        $total = max(1, (int) $activeBatch->total_rows);
        $processed = min($total, (int) $activeBatch->processed_rows);
        $isFinished = in_array($activeBatch->status, ['completed', 'completed_with_errors', 'failed'], true);
        $percent = $isFinished ? 100 : (int) round(($processed / $total) * 100);
        $importPageUrl = \App\Filament\Resources\SurveySubmissions\SurveySubmissionResource::getUrl('import');
        $batchDetailUrl = \App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource::getUrl('view', ['record' => $activeBatch->id]);
        $fileSummary = \App\Services\SurveyResultImportService::formatBatchFileSummary($activeBatch);
        $progressUrl = route('admin.import-batches.progress', ['batch' => $activeBatch->id]);
        $dismissUrl = route('admin.import-batches.dismiss', ['batch' => $activeBatch->id]);
    @endphp

    <div
        x-data="{
            visible: true,
            collapsed: false,
            batchId: @js($activeBatch->id),
            filename: @js($fileSummary['display_name'] ?: 'hasil.xlsx'),
            status: @js($activeBatch->status),
            total: @js((int) $activeBatch->total_rows),
            processed: @js($processed),
            success: @js((int) $activeBatch->success_rows),
            failed: @js((int) $activeBatch->failed_rows),
            percent: @js($percent),
            isFinished: @js($isFinished),
            progressUrl: @js($progressUrl),
            dismissUrl: @js($dismissUrl),
            importPageUrl: @js($importPageUrl),
            batchDetailUrl: @js($batchDetailUrl),
            timer: null,

            init() {
                if (!this.isFinished) {
                    this.startPolling();
                }
            },

            startPolling() {
                this.pollOnce();
                this.timer = setInterval(() => {
                    if (this.isFinished || !this.visible) {
                        clearInterval(this.timer);
                        return;
                    }
                    this.pollOnce();
                }, 2500);
            },

            async pollOnce() {
                try {
                    const res = await fetch(this.progressUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.status = data.status;
                    this.total = data.total;
                    this.processed = data.processed;
                    this.success = data.success;
                    this.failed = data.failed;
                    this.percent = data.percent;
                    this.isFinished = Boolean(data.is_finished);
                    if (this.isFinished && this.timer) {
                        clearInterval(this.timer);
                    }
                } catch (e) {}
            },

            async dismiss() {
                this.visible = false;
                if (this.timer) clearInterval(this.timer);
                try {
                    await fetch(this.dismissUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        credentials: 'same-origin'
                    });
                } catch (e) {}
            }
        }"
        x-show="visible"
        x-transition
        class="fixed bottom-5 right-5 z-[9995] w-[min(460px,94vw)] overflow-hidden rounded-2xl bg-white shadow-2xl transition dark:bg-slate-900"
        :class="{
            'border-2 border-emerald-500': isFinished && status !== 'failed' && failed === 0,
            'border-2 border-amber-500': isFinished && status !== 'failed' && failed > 0,
            'border-2 border-rose-500': isFinished && status === 'failed',
            'border-2 border-blue-500': !isFinished
        }"
        role="status"
        aria-live="polite"
    >
        {{-- Top Header --}}
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/70">
            <div class="flex min-w-0 items-center gap-2.5">
                <div
                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg text-sm font-extrabold"
                    :class="{
                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300': isFinished && status !== 'failed' && failed === 0,
                        'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300': isFinished && status !== 'failed' && failed > 0,
                        'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300': isFinished && status === 'failed',
                        'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300 animate-spin': !isFinished
                    }"
                    x-text="isFinished ? (status === 'failed' ? '✕' : (failed > 0 ? '!' : '✓')) : '↻'"
                ></div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                            x-text="isFinished ? (status === 'failed' ? 'Import Gagal' : (failed > 0 ? 'Import Selesai (Catatan)' : 'Import Selesai 100%!')) : ('Memproses Import #' + batchId)"
                        ></span>
                        <span
                            class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                            :class="{
                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300': isFinished && status !== 'failed' && failed === 0,
                                'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300': isFinished && status !== 'failed' && failed > 0,
                                'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300': isFinished && status === 'failed',
                                'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300': !isFinished
                            }"
                            x-text="isFinished ? (success + ' berhasil' + (failed > 0 ? ' · ' + failed + ' gagal' : '')) : (percent + '%')"
                        ></span>
                    </div>
                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400" x-text="filename"></p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    @click="collapsed = !collapsed"
                    class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    :title="collapsed ? ' Tampilkan rincian' : 'Sembunyikan rincian'"
                    x-text="collapsed ? '▲' : '−'"
                ></button>
                <button
                    type="button"
                    @click="dismiss()"
                    class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm font-bold text-slate-600 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    title="Tutup panel"
                >×</button>
            </div>
        </div>

        {{-- Progress Bar --}}
        <div class="h-1.5 w-full overflow-hidden bg-slate-200 dark:bg-slate-800">
            <div
                class="h-full transition-all duration-300"
                :class="{
                    'bg-emerald-500': isFinished && status !== 'failed' && failed === 0,
                    'bg-amber-500': isFinished && status !== 'failed' && failed > 0,
                    'bg-rose-500': isFinished && status === 'failed',
                    'bg-blue-600': !isFinished
                }"
                :style="'width: ' + (isFinished ? 100 : Math.max(4, percent)) + '%'"
            ></div>
        </div>

        {{-- Body --}}
        <div x-show="!collapsed" class="flex items-center justify-between gap-3 px-4 py-2.5 text-xs">
            <span class="text-slate-600 dark:text-slate-300">
                <template x-if="!isFinished">
                    <span>Memproses <b x-text="processed"></b> dari <b x-text="total"></b> baris di latar belakang...</span>
                </template>
                <template x-if="isFinished">
                    <span>Total <b x-text="success"></b> baris berhasil disimpan ke database.</span>
                </template>
            </span>

            <a
                :href="isFinished ? batchDetailUrl : importPageUrl"
                class="flex-shrink-0 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-indigo-500"
            >
                Lihat Detail →
            </a>
        </div>
    </div>
@endif
