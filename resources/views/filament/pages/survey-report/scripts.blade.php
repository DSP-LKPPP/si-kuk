<script>
    (() => {
        const report = @json($report);
        const pageDefaultFilters = {
            mode: @js($mode),
            levels: @js(array_values(array_map('strval', $levelIds))),
            programs: @js(array_values(array_map('strval', $programIds))),
            period: @js($period),
            year: @js($year),
            quarter: @js($quarter),
            start_date: @js($startDate ?? ''),
            end_date: @js($endDate ?? ''),
            sort: 'default',
            limit: 0
        };

        const deferredChartRenderers = new Map();
        const chartSeriesEntranceAnimationDuration = 650;
        const chartSeriesEntranceAnimationDelay = 180;
        const chartSeriesEntranceOpacities = new WeakMap();
        let chartVisibilityObserver = null;

        const deferChartUntilVisible = (element, render) => {
            if (typeof window.IntersectionObserver !== 'function') {
                render('eager');
                return;
            }

            if (!chartVisibilityObserver) {
                chartVisibilityObserver = new window.IntersectionObserver(entries => {
                    entries.forEach(entry => {
                        if (!entry.isIntersecting) return;

                        chartVisibilityObserver.unobserve(entry.target);
                        const renderChart = deferredChartRenderers.get(entry.target);
                        deferredChartRenderers.delete(entry.target);

                        if (entry.target.isConnected && typeof renderChart === 'function') {
                            renderChart('visible');
                        }
                    });
                }, {
                    rootMargin: '0px',
                    threshold: 0.1
                });
            }

            deferredChartRenderers.set(element, render);
            chartVisibilityObserver.observe(element);
        };

        const discardDetachedChartRenders = () => {
            deferredChartRenderers.forEach((render, element) => {
                if (element.isConnected) return;

                chartVisibilityObserver?.unobserve(element);
                deferredChartRenderers.delete(element);
            });
        };

        const renderDeferredChartsImmediately = () => {
            Array.from(deferredChartRenderers.entries()).forEach(([element, render]) => {
                chartVisibilityObserver?.unobserve(element);
                deferredChartRenderers.delete(element);

                if (element.isConnected) {
                    render('eager');
                }
            });
        };

        const escapeHtml = (str) => {
            if (typeof str !== 'string') return str ?? '';
            return str
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        };

        /* Local Storage Eager Preloading & Instant Memory Cache */
        const DRILLDOWN_SESSION_KEY = 'kuk_exec_drilldown_cache_v1';
        const drilldownMemoryCache = new Map();

        const eagerIndexExecutionData = (rep) => {
            if (!rep) return;
            try {
                // 1. Index Pelaksana (PUK)
                const execData = rep.breakdowns?.execution_label || { labels: [], values: [] };
                const totalPelaksana = execData.labels?.length || 0;

                drilldownMemoryCache.set('pelaksana:all', {
                    labels: [...(execData.labels || [])],
                    values: [...(execData.values || [])],
                    total: totalPelaksana
                });

                drilldownMemoryCache.set('pelaksana:10', {
                    labels: (execData.labels || []).slice(0, 10),
                    values: (execData.values || []).slice(0, 10),
                    total: totalPelaksana
                });

                // 2. Index TUKs for all Pelaksana
                const locations = rep.execution_locations || {};
                Object.keys(locations).forEach(pelaksana => {
                    const tData = locations[pelaksana] || { labels: [], values: [], total: 0 };
                    const totalTuk = tData.labels?.length || 0;

                    drilldownMemoryCache.set(`tuk:${pelaksana}:all`, {
                        labels: [...(tData.labels || [])],
                        values: [...(tData.values || [])],
                        total: totalTuk,
                        totalRespondents: tData.total || 0
                    });

                    drilldownMemoryCache.set(`tuk:${pelaksana}:10`, {
                        labels: (tData.labels || []).slice(0, 10),
                        values: (tData.values || []).slice(0, 10),
                        total: totalTuk,
                        totalRespondents: (tData.values || []).slice(0, 10).reduce((a, b) => a + b, 0)
                    });
                });

                // 3. Persist manifest to sessionStorage for instant reload
                try {
                    sessionStorage.setItem(DRILLDOWN_SESSION_KEY, JSON.stringify({
                        totalPelaksana,
                        pelaksanaKeys: Object.keys(locations).slice(0, 50),
                        timestamp: Date.now()
                    }));
                } catch (e) {}
            } catch (e) {
                console.warn('Gagal melakukan eager indexing drilldown data:', e);
            }
        };

        // Eagerly pre-load & index datasets on script initialization
        eagerIndexExecutionData(report);

        /* Loading Progress & Eager Status Indicator */
        let progressTimeout = null;
        let progressFinishTimeout = null;
        const showEagerLoadingProgress = (label, targetPercent = 100, onDone = null) => {
            const normalProgress = document.getElementById('rp-bd-exec-progress');
            const normalFill = document.getElementById('rp-bd-exec-progress-fill');
            const normalLabel = document.getElementById('rp-bd-exec-progress-label');
            const normalSpinner = document.getElementById('rp-bd-exec-progress-spinner');

            const fsProgress = document.getElementById('chart-fs-progress-banner');
            const fsFill = document.getElementById('chart-fs-progress-fill');
            const fsLabel = document.getElementById('chart-fs-progress-label');
            const fsSpinner = document.getElementById('chart-fs-progress-spinner');

            if (normalProgress) {
                normalProgress.style.display = 'flex';
                normalProgress.style.opacity = '1';
            }
            if (normalFill) normalFill.style.width = Math.min(targetPercent, 85) + '%';
            if (normalLabel && label) normalLabel.textContent = label;
            if (normalSpinner) normalSpinner.style.display = 'inline-block';

            const activeChart = activeFullscreenChartId ? getChartById(activeFullscreenChartId) : getChartById('rp-bd-execution_label');
            const isFs = Boolean(
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.querySelector('.is-single-chart-fullscreen') ||
                (activeChart && isSingleChartInFullscreen(activeChart))
            );

            if (fsProgress && isFs) {
                fsProgress.hidden = false;
                fsProgress.style.display = 'flex';
                fsProgress.style.opacity = '1';
                if (fsFill) fsFill.style.width = Math.min(targetPercent, 85) + '%';
                if (fsLabel && label) fsLabel.textContent = label;
                if (fsSpinner) fsSpinner.style.display = 'inline-block';
            }

            if (progressTimeout) clearTimeout(progressTimeout);
            if (progressFinishTimeout) clearTimeout(progressFinishTimeout);

            if (targetPercent >= 100) {
                if (normalFill) normalFill.style.width = '100%';
                if (fsFill) fsFill.style.width = '100%';
                if (normalSpinner) normalSpinner.style.display = 'none';
                if (fsSpinner) fsSpinner.style.display = 'none';

                progressTimeout = setTimeout(() => {
                    if (normalProgress) normalProgress.style.opacity = '0';
                    if (fsProgress) fsProgress.style.opacity = '0';
                    progressFinishTimeout = setTimeout(() => {
                        if (normalProgress) normalProgress.style.display = 'none';
                        if (fsProgress) {
                            fsProgress.hidden = true;
                            fsProgress.style.display = 'none';
                        }
                        if (typeof onDone === 'function') onDone();
                    }, 250);
                }, 400);
            }
        };

        // Warm View State Tracker & Instant Cache Badge
        const visitedViews = new Set();
        visitedViews.add('pelaksana:10');

        let instantBadgeTimeout = null;
        const flashInstantCacheBadge = (text = '⚡ 0ms · Instan dari cache') => {
            const normalBadge = document.getElementById('rp-bd-exec-instant-badge');
            const fsBadge = document.getElementById('chart-fs-instant-badge');

            if (normalBadge) {
                normalBadge.textContent = text;
                normalBadge.style.display = 'inline-flex';
                normalBadge.style.opacity = '1';
            }

            const activeChart = activeFullscreenChartId ? getChartById(activeFullscreenChartId) : getChartById('rp-bd-execution_label');
            const isFs = Boolean(
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.querySelector('.is-single-chart-fullscreen') ||
                (activeChart && isSingleChartInFullscreen(activeChart))
            );
            if (fsBadge && isFs) {
                fsBadge.textContent = text;
                fsBadge.hidden = false;
                fsBadge.style.opacity = '1';
            }

            if (instantBadgeTimeout) clearTimeout(instantBadgeTimeout);
            instantBadgeTimeout = setTimeout(() => {
                if (normalBadge) normalBadge.style.opacity = '0';
                if (fsBadge) fsBadge.style.opacity = '0';
                setTimeout(() => {
                    if (normalBadge) normalBadge.style.display = 'none';
                    if (fsBadge) fsBadge.hidden = true;
                }, 250);
            }, 1200);
        };

        // Brief eager loading status on startup
        setTimeout(() => {
            showEagerLoadingProgress('⚡ Eager loading selesai: Seluruh data siap diakses instan', 100);
        }, 150);

        const wrapCatLabel = (text, maxCharsPerLine = 28, maxLines = 2) => {
            if (text === null || text === undefined || text === '') return '';
            const clean = String(text).trim();
            if (clean.length <= maxCharsPerLine) {
                return escapeHtml(clean);
            }
            const words = clean.split(/\s+/);
            const lines = [];
            let currentLine = '';

            for (let i = 0; i < words.length; i++) {
                const word = words[i];
                if (!currentLine) {
                    currentLine = word;
                } else if ((currentLine + ' ' + word).length <= maxCharsPerLine) {
                    currentLine += ' ' + word;
                } else {
                    lines.push(currentLine);
                    currentLine = word;
                    if (lines.length === maxLines - 1) {
                        const remainingWords = [word, ...words.slice(i + 1)].join(' ');
                        if (remainingWords.length > maxCharsPerLine) {
                            currentLine = remainingWords.substring(0, maxCharsPerLine - 1).trim() + '…';
                        } else {
                            currentLine = remainingWords;
                        }
                        break;
                    }
                }
            }
            if (currentLine && lines.length < maxLines) {
                lines.push(currentLine);
            }
            return lines.map(l => escapeHtml(l)).join('<br/>');
        };

        const formatCatLabel = (val, maxDesktop = 28, maxMobile = 18, axisCtx = null) => {
            if (val === null || val === undefined || val === '') return '';
            const text = String(val);
            const isMobile = window.innerWidth < 640;
            const activeFsElement = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
            const isChartFullscreen = Boolean(activeFsElement && activeFsElement.classList && activeFsElement.classList.contains('chart-area'));

            const chartObj = axisCtx?.chart || null;
            const isExporting = Boolean(chartObj?.options?.chart?.forExport || chartObj?.renderer?.forExport);

            let maxChars = maxDesktop;
            let maxLines = 2;

            if (isMobile && !isExporting) {
                maxChars = maxMobile;
            } else if (isChartFullscreen) {
                maxChars = 40;
            } else if (maxDesktop > 30) {
                maxChars = 28;
            }

            const totalCats = chartObj?.xAxis?.[0]?.categories?.length || chartObj?.series?.[0]?.data?.length || 10;
            if (totalCats <= 4) {
                maxLines = 3;
            }

            const escapedFull = escapeHtml(text);
            const isDark = !isExporting && (document.documentElement.classList.contains('dark') || document.body.classList.contains('dark'));
            const catColor = isExporting ? '#000000' : (isDark ? '#ffffff' : '#000000');

            const wrapped = wrapCatLabel(text, maxChars, maxLines);

            return `<span class="chart-axis-cat" title="${escapedFull}" style="color:${catColor};font-weight:600;">${wrapped}</span>`;
        };

        let savedReportScrollTop = 0;
        let savedWindowScrollY = 0;
        let pendingExitedFullscreenChartId = null;

        const isSingleChartInFullscreen = (chart) => {
            if (!chart || !chart.renderTo || chart._isClosingFullscreen) return false;
            const activeFsElement = (
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.mozFullScreenElement ||
                document.msFullscreenElement
            );
            return Boolean(chart.fullscreen?.isOpen || activeFsElement === chart.renderTo);
        };

        const getTableElement = (chart, chartId) => {
            if (chart && chart.dataTableDiv && chart.dataTableDiv.parentNode) {
                return chart.dataTableDiv;
            }
            const renderEl = chart?.renderTo || (chartId ? document.getElementById(chartId) : null);
            if (!renderEl) return null;
            if (renderEl.querySelector('.highcharts-data-table')) {
                return renderEl.querySelector('.highcharts-data-table');
            }
            const panel = renderEl.closest('.report-panel') || renderEl.parentNode;
            return panel ? panel.querySelector('.highcharts-data-table') : null;
        };

        const isTableShowing = (chart, chartId) => {
            const table = getTableElement(chart, chartId);
            if (!table) {
                if (chart) chart.isDataTableVisible = false;
                return false;
            }
            const isVisible = table.style.display !== 'none' && !table.hidden && (table.offsetHeight > 0 || table.isConnected);
            if (chart) {
                chart.isDataTableVisible = isVisible;
            }
            return isVisible;
        };

        /* Helper Metadata Laporan Bersih & Terstruktur */
        const getReportMetadata = (chart, targetId) => {
            const renderEl = chart?.renderTo || (targetId ? document.getElementById(targetId) : null);
            const panel = renderEl?.closest('.report-panel') || renderEl?.parentNode;
            const chartTitle = panel?.querySelector('.panel-heading h2')?.textContent?.trim()
                || chart?.options?.title?.text
                || 'Laporan Grafik Kuesioner';
            const chartSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim()
                || panel?.querySelector('.panel-overline')?.textContent?.trim()
                || '';

            const filterForm = document.querySelector('.report-filters');
            const modeVal = filterForm?.querySelector('select[name="mode"] option:checked')?.textContent?.trim() || 'Semua mode';
            const periodVal = filterForm?.querySelector('select[name="period"] option:checked')?.textContent?.trim() || 'Semua periode';
            const startDate = filterForm?.querySelector('input[name="start_date"]')?.value;
            const endDate = filterForm?.querySelector('input[name="end_date"]')?.value;

            let periodDisplay = periodVal;
            if (periodVal.toLowerCase().includes('khusus') || startDate || endDate) {
                periodDisplay = `${startDate || '...'} s/d ${endDate || '...'}`;
            }

            const now = new Date();
            const exportTime = now.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }) + ', ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';

            return {
                chartTitle,
                chartSubtitle,
                mode: modeVal,
                period: periodDisplay,
                exportTime,
                safeFileName: (chartTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'laporan-grafik')
                    + '-' + now.toISOString().slice(0, 10)
            };
        };

        /* Helper Informasi Variabel, Dimensi & Indikator Grafik (Dinamis: Pie/Donut, Batang Horizontal, Tren Area) */
        const getAxisAndVariableDetails = (chart, targetId) => {
            const xAxis = chart?.xAxis?.[0];
            const yAxis = chart?.yAxis?.[0];
            const series = chart?.series || [];
            const firstSeries = series[0];
            const chartType = firstSeries?.type || chart?.options?.chart?.type || 'bar';
            const isPie = chartType === 'pie';
            const isInverted = Boolean(!isPie && (chart?.inverted || chartType === 'bar'));

            if (isPie) {
                const points = firstSeries?.data || [];
                const totalY = points.reduce((acc, pt) => acc + (Number(pt?.y) || 0), 0);

                let items = [];
                if (targetId === 'rp-section-index') {
                    items = [
                        { label: 'Bentuk Visualisasi', value: 'Grafik Proporsi Lingkaran (Donut Chart Indeks & Rasio)' },
                        { label: 'Segmen Bagian', value: `Bagian / Aspek Evaluasi Kuesioner (${points.length} aspek)` },
                        { label: 'Indikator Utama', value: 'Skor Indeks Penilaian Bagian (Skala 0–100)' },
                        { label: 'Proporsi & Volume', value: 'Jumlah Jawaban Masuk & Persentase Rasio Respons per Bagian (%)' }
                    ];
                } else if (targetId === 'rp-issue-ratio') {
                    items = [
                        { label: 'Bentuk Visualisasi', value: 'Grafik Proporsi Lingkaran (Donut Chart Kendala)' },
                        { label: 'Segmen Kategori', value: 'Status Kendala Pelaksanaan Ujian (Ada Kendala vs Tanpa Kendala)' },
                        { label: 'Indikator Volume', value: 'Jumlah Responden (Orang)' },
                        { label: 'Indikator Proporsi', value: 'Persentase terhadap Total Responden (%)' }
                    ];
                } else {
                    items = [
                        { label: 'Bentuk Visualisasi', value: 'Grafik Proporsi Demografi (Donut / Pie Chart)' },
                        { label: 'Segmen Kategori', value: 'Kelompok Profil Responden' },
                        { label: 'Indikator Volume', value: 'Jumlah Responden per Kelompok (Orang)' },
                        { label: 'Indikator Proporsi', value: 'Persentase Distribusi Responden (%)' }
                    ];
                }

                const seriesDetails = points.map(pt => {
                    const yVal = Number(pt?.y) || 0;
                    const pct = typeof pt?.percentage === 'number'
                        ? pt.percentage
                        : (pt?.options?.answerRatio ?? (totalY > 0 ? ((yVal / totalY) * 100) : 0));
                    const idxScore = pt?.options?.indexScore ?? pt?.indexScore;
                    const ansCount = pt?.options?.answerCount ?? pt?.answerCount;

                    let summaryText = `${escapeHtml(String(pt?.name || 'Segmen'))}`;
                    if (idxScore !== null && idxScore !== undefined && ansCount !== undefined) {
                        summaryText += `: Indeks ${Number(idxScore).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} · ${Number(ansCount).toLocaleString('id-ID')} resp (${Number(pct).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%)`;
                    } else {
                        summaryText += `: ${yVal.toLocaleString('id-ID')} (${Number(pct).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%)`;
                    }

                    return {
                        name: summaryText,
                        color: pt?.color || '#2563eb'
                    };
                });

                return {
                    isPie: true,
                    isInverted: false,
                    legendTitle: 'Rincian Segmen, Proporsi & Respons:',
                    items,
                    seriesDetails
                };
            }

            let catLabel = xAxis?.options?.title?.text;
            if (!catLabel) {
                if (targetId === 'rp-trend') {
                    catLabel = 'Waktu / Tanggal Pelaksanaan Ujian PBJP';
                } else if (targetId === 'rp-section-index') {
                    const secMode = window.sectionIndexState?.viewMode || 'bar';
                    if (secMode === 'section_drilldown') {
                        catLabel = `Butir Pertanyaan pada Bagian "${window.sectionIndexState?.activeSectionTitle || 'Evaluasi'}"`;
                    } else if (secMode === 'lowest') {
                        catLabel = '10 Butir Pertanyaan dengan Indeks Evaluasi Terendah Lintas Bagian';
                    } else {
                        catLabel = 'Bagian / Aspek Evaluasi Kuesioner';
                    }
                } else if (targetId === 'rp-scale-stack') {
                    catLabel = 'Butir Pertanyaan Skala Penilaian (Likert)';
                } else if (targetId === 'rp-choice-stack') {
                    catLabel = 'Butir Pertanyaan Pilihan Jawaban (Ya / Tidak / Opsi)';
                } else if (targetId === 'rp-bd-execution_label') {
                    catLabel = (window.execDrilldownState?.currentMode === 'tuk')
                        ? `Lokasi Tempat Uji Kompetensi (TUK) · ${window.execDrilldownState?.activePelaksana || 'Pelaksana'}`
                        : 'Instansi Pelaksana Uji Kompetensi';
                } else if (targetId === 'rp-attendance') {
                    catLabel = 'Data Pelaksana / Sesi Uji Kompetensi';
                } else if (targetId === 'rp-issue-handlers') {
                    catLabel = 'Nama Pengawas / Petugas Penanganan Kendala';
                } else if (xAxis?.categories && xAxis.categories.length > 0) {
                    catLabel = 'Kategori / Kelompok Responden';
                } else {
                    catLabel = 'Variabel Analisis Kuesioner';
                }
            }

            let valLabel = yAxis?.options?.title?.text;
            if (!valLabel) {
                if (targetId === 'rp-trend') {
                    valLabel = 'Jumlah Kuesioner Masuk / Responden (Orang)';
                } else if (targetId === 'rp-section-index') {
                    const secMode = window.sectionIndexState?.viewMode || 'bar';
                    valLabel = secMode === 'bar'
                        ? 'Indeks Penilaian (Skala 0–100) · Volume & Rasio Respons (%)'
                        : 'Indeks Butir Pertanyaan (Skala 0–100) & Total Jawaban Responden';
                } else if (targetId === 'rp-scale-stack' || targetId === 'rp-choice-stack') {
                    valLabel = 'Proporsi Distribusi Pilihan Jawaban Responden (0% – 100%)';
                } else if (targetId === 'rp-attendance') {
                    valLabel = 'Perbandingan Jumlah Peserta Terdaftar, Hadir & Mengisi Kuesioner (Orang)';
                } else if (targetId === 'rp-issue-handlers' || (targetId && targetId.startsWith('rp-bd-'))) {
                    valLabel = 'Jumlah Responden / Kasus Tercatat (Orang)';
                } else {
                    valLabel = 'Indeks Rerata Penilaian (Skala 0–100)';
                }
            }

            const items = isInverted
                ? [
                    { label: 'Sumbu Vertikal (Kiri · Kategori)', value: catLabel },
                    { label: 'Sumbu Horizontal (Bawah · Indikator)', value: valLabel }
                ]
                : [
                    { label: 'Sumbu Horizontal (X)', value: catLabel },
                    { label: 'Sumbu Vertikal (Y)', value: valLabel }
                ];

            const seriesDetails = series.map(s => ({
                name: s.name || 'Nilai',
                color: s.color || '#2563eb'
            }));

            return {
                isPie: false,
                isInverted,
                legendTitle: 'Seri Data & Indikator:',
                items,
                seriesDetails
            };
        };

        /* Ekstraksi Data Tabel dari Grafik */
        const extractChartTableData = (chart, targetId) => {
            let table = getTableElement(chart, targetId);
            let tempCreatedTable = null;
            if (!table || !table.querySelector('table')) {
                if (typeof chart?.getTable === 'function') {
                    try {
                        tempCreatedTable = document.createElement('div');
                        tempCreatedTable.innerHTML = chart.getTable();
                        table = tempCreatedTable;
                    } catch (e) {}
                }
            }

            const rawTable = table?.querySelector('table');
            let tableData = { headers: [], rows: [] };

            if (rawTable) {
                const headerRows = Array.from(rawTable.querySelectorAll('thead tr'));
                const bodyRows = Array.from(rawTable.querySelectorAll('tbody tr'));

                let colHeaders = [];
                if (headerRows.length > 0) {
                    colHeaders = Array.from(headerRows[headerRows.length - 1].children).map((th, idx) => {
                        const txt = th.textContent.trim();
                        if (idx === 0 && (txt.toLowerCase() === 'category' || !txt)) {
                            return 'Kategori / Aspek Penilaian';
                        }
                        return txt || `Kolom ${idx + 1}`;
                    });
                } else {
                    colHeaders = ['Kategori / Aspek Penilaian', 'Nilai'];
                }

                const rows = bodyRows.map(tr => {
                    return Array.from(tr.children).map((cell, cellIdx) => {
                        const raw = cell.textContent.trim();
                        if (cellIdx === 0) return raw;

                        let cleanNum = raw.replace(/%/g, '').trim();
                        if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(cleanNum)) {
                            cleanNum = cleanNum.replace(/\./g, '').replace(',', '.');
                        } else if (/^-?\d+,\d+$/.test(cleanNum)) {
                            cleanNum = cleanNum.replace(',', '.');
                        }

                        if (cleanNum !== '' && !isNaN(cleanNum) && !isNaN(parseFloat(cleanNum))) {
                            return Number(cleanNum);
                        }
                        return raw;
                    });
                });

                tableData = { headers: colHeaders, rows: rows };
            } else {
                const series = chart.series || [];
                const categories = chart.xAxis?.[0]?.categories || [];

                if (series[0]?.type === 'pie' || (!categories.length && series[0]?.data?.[0]?.name)) {
                    const headers = ['Kategori / Aspek', series[0]?.name || 'Jumlah Responden'];
                    const rows = (series[0]?.data || []).map(pt => [
                        String(pt.name || 'Data'),
                        typeof pt.y === 'number' ? pt.y : Number(pt.y || 0)
                    ]);
                    tableData = { headers, rows };
                } else {
                    const headers = ['Kategori / Aspek Penilaian', ...series.map(s => s.name || 'Nilai')];
                    const rows = [];
                    const maxLen = categories.length || (series[0]?.data?.length ?? 0);
                    for (let i = 0; i < maxLen; i++) {
                        const row = [categories[i] !== undefined ? String(categories[i]) : `Data ${i + 1}`];
                        series.forEach(s => {
                            const pt = s.data?.[i];
                            const val = pt ? (typeof pt.y === 'number' ? pt.y : (pt.value ?? '')) : '';
                            row.push(typeof val === 'number' ? val : (val !== '' && !isNaN(val) ? Number(val) : val));
                        });
                        rows.push(row);
                    }
                    tableData = { headers, rows };
                }
            }

            if (tempCreatedTable) tempCreatedTable.remove();
            return tableData;
        };

        /* Export Data Canggih & Rapi untuk Excel (.xlsx) dan CSV */
        const exportChartDataWithStyle = (chart, format = 'xlsx', chartId = null) => {
            if (!chart) return;
            const targetId = chartId || chart.renderTo?.id;
            const meta = getReportMetadata(chart, targetId);
            const tableData = extractChartTableData(chart, targetId);

            // Fungsi escape standar CSV (RFC 4180)
            const escapeCsvCell = (val) => {
                if (val === null || val === undefined) return '';
                const str = String(val);
                if (str.includes(',') || str.includes('"') || str.includes('\n') || str.includes('\r')) {
                    return '"' + str.replace(/"/g, '""') + '"';
                }
                return str;
            };

            const xlsxLib = window.XLSX || (typeof XLSX !== 'undefined' ? XLSX : null);

            // 1. Ekspor Format CSV (.csv) Rapi dan Kompatibel Excel
            if (format === 'csv') {
                const csvDataLines = [
                    ['PORTAL EVALUASI & KUESIONER UJI KOMPETENSI LKPP'],
                    [meta.chartTitle.toUpperCase()],
                    meta.chartSubtitle ? ['Keterangan: ' + meta.chartSubtitle] : null,
                    [],
                    ['PARAMETER LAPORAN', 'NILAI FILTER'],
                    ['Mode Ujian', meta.mode],
                    ['Periode Data', meta.period],
                    ['Waktu Unduh Laporan', meta.exportTime],
                    [],
                    ['TABEL DATA HASIL PENILAIAN'],
                    tableData.headers,
                    ...tableData.rows
                ].filter(Boolean);

                const csvContent = "\uFEFF" + csvDataLines.map(row => row.map(escapeCsvCell).join(',')).join("\r\n");
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = `${meta.safeFileName}.csv`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                return;
            }

            // 2. Ekspor Format Excel (.xlsx) dengan SheetJS Biner Resmi, Autofilter, dan Number Format
            if (xlsxLib && xlsxLib.utils && typeof xlsxLib.utils.book_new === 'function') {
                try {
                    const wb = xlsxLib.utils.book_new();

                    const aoa = [
                        ['PORTAL EVALUASI & KUESIONER UJI KOMPETENSI LKPP'],
                        [meta.chartTitle.toUpperCase()],
                        meta.chartSubtitle ? ['Keterangan: ' + meta.chartSubtitle] : [''],
                        [], // Baris 4 kosong
                        ['PARAMETER LAPORAN', 'NILAI PENGATURAN'],
                        ['Mode Ujian', meta.mode],
                        ['Periode Data', meta.period],
                        ['Waktu Unduh Laporan', meta.exportTime],
                        [], // Baris 9 kosong
                        ['TABEL DATA HASIL KUESIONER'],
                        tableData.headers, // Baris Header Kolom (index 10 / baris ke-11)
                        ...tableData.rows   // Baris-baris Data (mulai index 11)
                    ];

                    const ws = xlsxLib.utils.aoa_to_sheet(aoa);

                    // Auto-Fit Column Widths agar teks kategori panjang tidak terpotong
                    const colWidths = tableData.headers.map((h, colIdx) => {
                        let maxChars = h.length;
                        tableData.rows.forEach(r => {
                            const val = r[colIdx];
                            const len = val !== null && val !== undefined ? String(val).length : 0;
                            if (len > maxChars) maxChars = len;
                        });
                        return {
                            wch: colIdx === 0
                                ? Math.min(75, Math.max(maxChars + 6, 36))
                                : Math.max(maxChars + 6, 18)
                        };
                    });
                    ws['!cols'] = colWidths;

                    // Menggabungkan Baris Judul Laporan Agar Tampil Dominan & Terpusat
                    const maxColIdx = Math.max(1, tableData.headers.length - 1);
                    ws['!merges'] = [
                        { s: { r: 0, c: 0 }, e: { r: 0, c: maxColIdx } },
                        { s: { r: 1, c: 0 }, e: { r: 1, c: maxColIdx } },
                        { s: { r: 2, c: 0 }, e: { r: 2, c: maxColIdx } },
                        { s: { r: 9, c: 0 }, e: { r: 9, c: maxColIdx } }
                    ];

                    // Ketinggian Baris yang Proporsional & Menonjolkan Judul
                    ws['!rows'] = [
                        { hpt: 28 }, // Baris 1: Judul Utama Portal
                        { hpt: 24 }, // Baris 2: Nama Grafik Laporan
                        { hpt: 18 }, // Baris 3: Keterangan
                        { hpt: 10 }, // Baris 4: Pemisah
                        { hpt: 20 }, // Baris 5: Header Parameter
                        { hpt: 18 }, // Baris 6: Mode Ujian
                        { hpt: 18 }, // Baris 7: Periode Data
                        { hpt: 18 }, // Baris 8: Waktu Ekspor
                        { hpt: 10 }, // Baris 9: Pemisah
                        { hpt: 22 }, // Baris 10: Judul Tabel Data
                        { hpt: 24 }  // Baris 11: Header Kolom Data
                    ];

                    // Aktifkan Auto-Filter pada Baris Header Kolom (Baris ke-11 / index 10)
                    const startRow = 10;
                    const endRow = 10 + tableData.rows.length;
                    const endCol = Math.max(0, tableData.headers.length - 1);
                    ws['!autofilter'] = {
                        ref: xlsxLib.utils.encode_range({
                            s: { r: startRow, c: 0 },
                            e: { r: endRow, c: endCol }
                        })
                    };

                    // Format Tipe Data Sel (Number asli dengan format angka rapi)
                    for (let r = 0; r < tableData.rows.length; r++) {
                        const rowIdx = 11 + r;
                        for (let c = 1; c < tableData.headers.length; c++) {
                            const cellRef = xlsxLib.utils.encode_cell({ r: rowIdx, c: c });
                            const cell = ws[cellRef];
                            if (cell && cell.t === 'n') {
                                cell.z = Number.isInteger(cell.v) ? '#,##0' : '0.0';
                            }
                        }
                    }

                    const sheetName = (meta.chartTitle.slice(0, 28) || 'Data Laporan').replace(/[\\/?*[\]:]/g, ' ');
                    xlsxLib.utils.book_append_sheet(wb, ws, sheetName);

                    // Buat file biner XLSX murni via ArrayBuffer dan Blob
                    const wbout = xlsxLib.write(wb, { bookType: 'xlsx', type: 'array' });
                    const blob = new Blob([wbout], {
                        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    });
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = `${meta.safeFileName}.xlsx`;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                    return;
                } catch (err) {
                    console.error('Gagal mengekspor file Excel via SheetJS:', err);
                }
            }

            // Fallback Highcharts jika diperlukan
            if (format === 'csv') {
                chart.downloadCSV();
            } else {
                chart.downloadXLS();
            }
        };

        /* Konversi SVG Highcharts ke PNG Data-URI untuk PDF Tajam & Pasti Tampil dengan Teks Hitam Pekat */
        const getChartImageDataUrl = (chart) => {
            return new Promise((resolve) => {
                if (!chart) {
                    resolve({ dataUrl: '', width: 680, height: 350 });
                    return;
                }
                try {
                    const chartEl = chart.renderTo;
                    const renderedWidth = chart.chartWidth || chartEl?.offsetWidth || 680;
                    const renderedHeight = chart.chartHeight || chartEl?.offsetHeight || 380;

                    const targetWidth = 680; // Safe width optimal untuk halaman A4 (186mm printable area)

                    // Hitung tinggi proporsional dan ramah UX dengan whitespace lega antar butir kategori
                    const numCats = chart.xAxis?.[0]?.categories?.length || chart.series?.[0]?.data?.length || 0;
                    let targetHeight;
                    if (chart.inverted) {
                        // Untuk grafik horizontal bar: berikan jarak vertikal lega (42px per butir pertanyaan)
                        targetHeight = Math.max(260, Math.min(520, (numCats > 0 ? numCats : 8) * 42 + 70));
                    } else {
                        targetHeight = Math.max(280, Math.min(380, Math.round(renderedHeight * (targetWidth / renderedWidth))));
                    }

                    let svgStr = '';
                    if (typeof chart.getSVG === 'function') {
                        svgStr = chart.getSVG({
                            chart: {
                                width: targetWidth,
                                height: targetHeight,
                                backgroundColor: '#ffffff',
                                spacingRight: chart.inverted ? 36 : 20,
                                spacingLeft: 12
                            },
                            title: { style: { color: '#000000', fontWeight: '800' } },
                            subtitle: { style: { color: '#1e293b' } },
                            xAxis: {
                                labels: {
                                    useHTML: false,
                                    align: 'right',
                                    x: -14,
                                    reserveSpace: true,
                                    style: {
                                        color: '#000000',
                                        fontSize: '9px',
                                        fontWeight: '600',
                                        textAlign: 'right',
                                        lineHeight: '12px'
                                    }
                                }
                            },
                            yAxis: {
                                labels: {
                                    style: {
                                        color: '#000000',
                                        fontSize: '8.5px',
                                        fontWeight: '600'
                                    }
                                }
                            },
                            legend: { itemStyle: { color: '#000000', fontWeight: '700' } },
                            plotOptions: {
                                series: {
                                    dataLabels: {
                                        color: '#000000',
                                        style: { color: '#000000', textOutline: 'none', fontWeight: '700', fontSize: '9px' }
                                    }
                                },
                                bar: {
                                    maxPointWidth: 20,
                                    pointPadding: 0.18,
                                    groupPadding: 0.15
                                }
                            },
                            exporting: {
                                sourceWidth: targetWidth,
                                sourceHeight: targetHeight
                            }
                        });
                    }
                    if (!svgStr) {
                        resolve({ dataUrl: '', width: targetWidth, height: targetHeight });
                        return;
                    }

                    // Sanitasi teks SVG: Ubah semua warna teks putih/terang ke hitam pekat (#000000) tanpa merusak struktur XML/HTML
                    svgStr = svgStr.replace(/color\s*:\s*(#ffffff|#fff|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\)|white)/gi, 'color:#000000');
                    svgStr = svgStr.replace(/(<(?:text|tspan)[^>]*?\sfill=)(["'])(?:#ffffff|#fff|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\)|white)\2/gi, '$1$2#000000$2');
                    svgStr = svgStr.replace(/(<(?:text|tspan)[^>]*?style="[^"]*?fill\s*:\s*)(?:#ffffff|#fff|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\)|white)/gi, '$1#000000');
                    svgStr = svgStr.replace(/(<(?:text|tspan)[^>]*?style="[^"]*?stroke\s*:\s*)(?:#ffffff|#fff|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\)|white)/gi, '$1none');
                    svgStr = svgStr.replace(/stroke="(?:\#ffffff|\#fff|white|rgb\(255,\s*255,\s*255\))"/gi, 'stroke="none"');
                    svgStr = svgStr.replace(/text-shadow\s*:[^;"]+/gi, 'text-shadow:none');

                    const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const img = new Image();
                    img.crossOrigin = 'anonymous';

                    const fallbackDataUri = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgStr);
                    const timer = setTimeout(() => {
                        URL.revokeObjectURL(url);
                        resolve({ dataUrl: fallbackDataUri, width: targetWidth, height: targetHeight });
                    }, 1200);

                    img.onload = () => {
                        clearTimeout(timer);
                        try {
                            const canvas = document.createElement('canvas');
                            canvas.width = targetWidth * 2; // 2x Retina scale untuk ketajaman tinggi di kertas A4
                            canvas.height = targetHeight * 2;
                            const ctx = canvas.getContext('2d');
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, canvas.width, canvas.height);
                            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                            URL.revokeObjectURL(url);
                            resolve({ dataUrl: canvas.toDataURL('image/png', 0.96), width: targetWidth, height: targetHeight });
                        } catch (err) {
                            URL.revokeObjectURL(url);
                            resolve({ dataUrl: fallbackDataUri, width: targetWidth, height: targetHeight });
                        }
                    };

                    img.onerror = () => {
                        clearTimeout(timer);
                        URL.revokeObjectURL(url);
                        resolve({ dataUrl: fallbackDataUri, width: targetWidth, height: targetHeight });
                    };

                    img.src = url;
                } catch (e) {
                    resolve({ dataUrl: '', width: 680, height: 350 });
                }
            });
        };

        /* Ekspor Dokumen PDF & Cetak Ber-Template Lengkap Ukuran Standar A4 */
        const exportChartAsPdfTemplate = async (chart, chartId = null, isPrintOnly = false) => {
            if (!chart) return;
            const targetId = chartId || chart.renderTo?.id;
            const meta = getReportMetadata(chart, targetId);
            const axisInfo = getAxisAndVariableDetails(chart, targetId);
            const tableData = extractChartTableData(chart, targetId);
            const isTableActive = isTableShowing(chart, targetId);

            // Dapatkan Data-URI gambar grafik PNG beserta dimensi eksplisit yang presisi
            const chartImage = await getChartImageDataUrl(chart);

            // Bangun Template Dokumen Resmi Standar A4 Proporsional (Safe width 680px) - Bebas Pemotongan di Margin Kiri & Kanan
            const templateHtml = `
                <div class="pdf-document" style="font-family:'Inter',system-ui,-apple-system,BlinkMacSystemFont,sans-serif;color:#000000;background:#ffffff;padding:0 6px;margin:0 auto;box-sizing:border-box;width:100%;max-width:680px;">
                    <!-- Kop Instansi Resmi LKPP -->
                    <div class="pdf-card" style="border-bottom:2px solid #1e3a8a;padding-bottom:5px;margin-bottom:8px;display:flex;align-items:center;gap:10px;width:100%;box-sizing:border-box;page-break-inside:avoid;break-inside:avoid;">
                        <div style="width:34px;height:34px;background:#1e3a8a;color:#ffffff;border-radius:6px;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:12px;flex-shrink:0;">LKPP</div>
                        <div style="flex:1;">
                            <div style="font-size:8.5px;font-weight:700;color:#1e3a8a;letter-spacing:0.02em;text-transform:uppercase;">Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah (LKPP)</div>
                            <div style="font-size:7.5px;font-weight:600;color:#334155;">Direktorat Sertifikasi Profesi · Portal Evaluasi & Kuesioner Terintegrasi</div>
                            <div style="font-size:10px;font-weight:800;color:#000000;margin-top:1px;">LAPORAN HASIL EVALUASI UJI KOMPETENSI PBJP</div>
                        </div>
                    </div>

                    <!-- Judul Laporan Grafik -->
                    <div class="pdf-card" style="text-align:center;margin-bottom:6px;width:100%;box-sizing:border-box;page-break-inside:avoid;break-inside:avoid;">
                        <h2 style="font-size:12px;font-weight:800;color:#000000;margin:0 0 2px 0;letter-spacing:-0.01em;text-transform:uppercase;">${meta.chartTitle}</h2>
                        ${meta.chartSubtitle ? `<div style="font-size:8.5px;color:#1e293b;font-weight:600;margin:0;">${meta.chartSubtitle}</div>` : ''}
                    </div>

                    <!-- Kotak Parameter & Konteks Filter -->
                    <table class="pdf-card" style="width:100%;border-collapse:collapse;margin-bottom:8px;font-size:8px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:4px;overflow:hidden;box-sizing:border-box;color:#000000;page-break-inside:avoid;break-inside:avoid;">
                        <tr>
                            <td style="padding:4px 8px;border-bottom:1px solid #e2e8f0;font-weight:700;color:#000000;width:18%;">Mode Ujian</td>
                            <td style="padding:4px 8px;border-bottom:1px solid #e2e8f0;color:#000000;font-weight:500;width:32%;">${meta.mode}</td>
                            <td style="padding:4px 8px;border-bottom:1px solid #e2e8f0;font-weight:700;color:#000000;width:20%;">Periode Data</td>
                            <td style="padding:4px 8px;border-bottom:1px solid #e2e8f0;color:#000000;font-weight:500;width:30%;">${meta.period}</td>
                        </tr>
                        <tr>
                            <td style="padding:4px 8px;font-weight:700;color:#000000;">Waktu Unduh</td>
                            <td style="padding:4px 8px;color:#000000;font-weight:500;">${meta.exportTime}</td>
                            <td style="padding:4px 8px;font-weight:700;color:#000000;">Status Data</td>
                            <td style="padding:4px 8px;color:#047857;font-weight:700;">Data Agregat Terverifikasi</td>
                        </tr>
                    </table>

                    <!-- Visualisasi Grafik Gambar Tajam -->
                    <div class="pdf-card" style="text-align:center;margin-bottom:8px;border:1px solid #cbd5e1;border-radius:6px;padding:6px;background:#ffffff;box-sizing:border-box;width:100%;page-break-inside:avoid;break-inside:avoid;">
                        ${chartImage.dataUrl ? `
                            <img src="${chartImage.dataUrl}"
                                 width="${chartImage.width}"
                                 height="${chartImage.height}"
                                 style="width:100%;max-width:100%;height:${chartImage.height}px;display:block;margin:0 auto;object-fit:contain;"
                                 alt="${meta.chartTitle}" />
                        ` : '<div style="padding:20px;color:#475569;font-size:9px;">Visualisasi grafik kuesioner</div>'}
                    </div>

                    <!-- Keterangan Variabel & Indikator (Dinamis: Pie/Donut, Batang Horizontal, atau Tren) -->
                    <div class="pdf-card" style="background:#f1f5f9;border-left:3px solid #1e3a8a;padding:6px 10px;margin-bottom:8px;border-radius:0 4px 4px 0;font-size:8px;box-sizing:border-box;width:100%;color:#000000;page-break-inside:avoid;break-inside:avoid;">
                        <div style="font-weight:800;color:#000000;text-transform:uppercase;margin-bottom:4px;font-size:8.5px;">Keterangan Variabel & Indikator:</div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px 12px;color:#000000;">
                            ${(axisInfo.items || []).map(item => `
                                <div><strong style="color:#000000;">${item.label}:</strong> <span style="color:#000000;font-weight:500;">${item.value}</span></div>
                            `).join('')}
                        </div>
                        ${axisInfo.seriesDetails.length > 0 ? `
                            <div style="margin-top:4px;padding-top:4px;border-top:1px dashed #94a3b8;color:#000000;">
                                <strong style="color:#000000;">${axisInfo.legendTitle || 'Seri Data:'}</strong>
                                <div style="display:flex;flex-wrap:wrap;gap:4px 10px;margin-top:2px;">
                                    ${axisInfo.seriesDetails.map(s => `
                                        <span style="display:inline-flex;align-items:center;color:#000000;">
                                            <span style="display:inline-block;width:7px;height:7px;border-radius:2px;background:${s.color};margin-right:4px;border:1px solid #94a3b8;flex-shrink:0;"></span>
                                            <span style="color:#000000;font-weight:600;">${s.name}</span>
                                        </span>
                                    `).join('')}
                                </div>
                            </div>
                        ` : ''}
                    </div>

                    <!-- Tabel Data (Ditampilkan hanya saat Mode Show Tables Aktif) -->
                    ${isTableActive && tableData.rows.length > 0 ? `
                        <div class="pdf-table-container" style="margin-top:14px;margin-bottom:12px;box-sizing:border-box;width:100%;color:#000000;">
                            <div class="pdf-card pdf-table-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;padding:0 2px;page-break-inside:avoid;break-inside:avoid;page-break-after:avoid;break-after:avoid;">
                                <h3 style="font-size:10px;font-weight:800;color:#000000;margin:0;text-transform:uppercase;letter-spacing:0.02em;">Tabel Data Hasil Kuesioner</h3>
                                <span style="font-size:8px;color:#334155;font-weight:600;">${tableData.rows.length} baris data</span>
                            </div>
                            <div style="border:1px solid #cbd5e1;border-radius:5px;overflow:hidden;box-sizing:border-box;width:100%;">
                                <table style="width:100%;border-collapse:collapse;font-size:8px;box-sizing:border-box;color:#000000;table-layout:fixed;">
                                    <thead style="display:table-header-group;">
                                        <tr style="page-break-inside:avoid;break-inside:avoid;">
                                            ${tableData.headers.map((h, hIdx) => `
                                                <th style="background:#1e3a8a;color:#ffffff;font-weight:700;padding:6px 10px;text-align:${hIdx === 0 ? 'left' : 'right'};border-bottom:1px solid #1e3a8a;${hIdx === 0 ? 'width:82%;' : 'width:18%;'}">${h}</th>
                                            `).join('')}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${tableData.rows.map((r, rIdx) => `
                                            <tr style="background:${rIdx % 2 === 0 ? '#ffffff' : '#f8fafc'};page-break-inside:avoid;break-inside:avoid;">
                                                ${r.map((cell, cIdx) => `
                                                    <td style="padding:6px 10px;border-top:1px solid #e2e8f0;color:#000000;text-align:${cIdx === 0 ? 'left' : 'right'};font-weight:${cIdx === 0 ? '500' : '700'};line-height:1.4;word-break:break-word;">
                                                        ${typeof cell === 'number' ? (Number.isInteger(cell) ? cell.toLocaleString('id-ID') : cell.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })) : cell}
                                                    </td>
                                                `).join('')}
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    ` : ''}

                    <!-- Catatan Kaki / Footer Dokumen -->
                    <div class="pdf-card" style="border-top:1px solid #cbd5e1;padding-top:6px;margin-top:10px;display:flex;justify-content:space-between;align-items:center;font-size:7px;color:#334155;box-sizing:border-box;width:100%;page-break-inside:avoid;break-inside:avoid;">
                        <div>
                            <strong style="color:#000000;">Perlindungan Data:</strong> Data kuesioner disajikan secara agregat untuk monitoring mutu uji kompetensi PBJP LKPP.
                        </div>
                        <div style="text-align:right;flex-shrink:0;margin-left:10px;color:#334155;font-weight:500;">
                            ${meta.safeFileName}
                        </div>
                    </div>
                </div>
            `;

            // Eksekusi Cetak Pop-up Berukuran A4 Presisi
            if (isPrintOnly) {
                const printWin = window.open('', '_blank', 'width=900,height=800');
                if (printWin) {
                    printWin.document.title = meta.chartTitle;
                    printWin.document.body.style.margin = '0';
                    printWin.document.body.style.padding = '0';
                    printWin.document.body.style.background = '#ffffff';
                    printWin.document.body.innerHTML = `
                        <style>
                            @page { size: A4 portrait; margin: 10mm; }
                            html, body { margin: 0; padding: 0; background: #ffffff; width: 100%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                            .print-wrapper { width: 100%; max-width: 190mm; margin: 0 auto; box-sizing: border-box; }
                            .pdf-card, tr { page-break-inside: avoid; break-inside: avoid; }
                            .pdf-table-header { page-break-after: avoid; break-after: avoid; }
                        </style>
                        <div class="print-wrapper">
                            ${templateHtml}
                        </div>
                    `;
                    printWin.focus();
                    setTimeout(() => {
                        try {
                            printWin.print();
                        } catch (e) {}
                    }, 350);
                }
                return;
            }

            // Ekspor File PDF Biner via html2pdf dengan Ukuran Kertas A4 Simetris & Full-Height
            const pdfLib = window.html2pdf || (typeof html2pdf !== 'undefined' ? html2pdf : null);
            if (pdfLib) {
                const opt = {
                    margin: [10, 12, 10, 12], // Margin simetris di sekeliling halaman kertas A4
                    filename: `${meta.safeFileName}.pdf`,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        logging: false,
                        scrollY: 0
                    },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                    pagebreak: {
                        mode: ['avoid-all', 'css', 'legacy'],
                        avoid: ['.pdf-card', 'tr', '.pdf-table-container']
                    }
                };

                const container = document.createElement('div');
                container.style.position = 'absolute';
                container.style.top = '-9999px';
                container.style.left = '0';
                container.style.width = '680px';
                container.style.background = '#ffffff';
                container.style.zIndex = '-9999';

                const element = document.createElement('div');
                element.innerHTML = templateHtml;
                container.appendChild(element);
                document.body.appendChild(container);

                // Pastikan decoding gambar selesai 100% sebelum kanvas di-render oleh html2canvas
                const imgEl = element.querySelector('img');
                if (imgEl && !imgEl.complete) {
                    await new Promise((resolve) => {
                        imgEl.onload = resolve;
                        imgEl.onerror = resolve;
                        setTimeout(resolve, 300);
                    });
                }

                try {
                    await pdfLib().set(opt).from(element).save();
                } catch (err) {
                    console.error('Gagal men-generate PDF via html2pdf:', err);
                    chart.exportChart({ type: 'application/pdf' }, {
                        chart: { backgroundColor: '#ffffff' },
                        title: { style: { color: '#000000' } },
                        xAxis: { labels: { style: { color: '#000000' } }, title: { style: { color: '#000000' } } },
                        yAxis: { labels: { style: { color: '#000000' } }, title: { style: { color: '#000000' } } },
                        legend: { itemStyle: { color: '#000000' } }
                    });
                } finally {
                    if (container.parentNode) {
                        container.parentNode.removeChild(container);
                    }
                }
                return;
            }

            // Fallback Ekspor Standar jika html2pdf belum siap
            chart.exportChart({ type: 'application/pdf' }, {
                chart: { backgroundColor: '#ffffff' },
                title: { style: { color: '#000000' } },
                xAxis: { labels: { style: { color: '#000000' } }, title: { style: { color: '#000000' } } },
                yAxis: { labels: { style: { color: '#000000' } }, title: { style: { color: '#000000' } } },
                legend: { itemStyle: { color: '#000000' } }
            });
        };

        const exportFullReportPdf = async () => {
            const button = document.querySelector('[data-report-full-export]');
            const status = document.querySelector('[data-report-full-status]');
            const template = document.getElementById('full-report-template');
            const pdfLibrary = window.html2pdf || (typeof html2pdf !== 'undefined' ? html2pdf : null);
            const buttonLabel = button?.querySelector('span');
            const originalLabel = buttonLabel?.textContent || 'Unduh Data Laporan PDF';
            const setStatus = message => {
                if (!status) return;
                status.textContent = message;
                status.classList.toggle('is-error', /gagal|belum siap/i.test(message));
            };
            let container = null;

            if (!button || !template || typeof pdfLibrary !== 'function') {
                setStatus('Fitur PDF belum siap. Muat ulang halaman lalu coba kembali.');
                return;
            }

            button.disabled = true;
            if (buttonLabel) buttonLabel.textContent = 'Menyiapkan Data Laporan...';
            setStatus('Menggabungkan grafik, tabel, dan rincian data.');

            try {
                renderDeferredChartsImmediately();
                await new Promise(resolve => {
                    window.requestAnimationFrame(() => window.requestAnimationFrame(resolve));
                });

                const reportDocument = template.content.firstElementChild?.cloneNode(true);
                const chartList = reportDocument?.querySelector('[data-formal-chart-list]');
                const chartElements = Array.from(document.querySelectorAll('.kuk-report .chart-area'));
                const chartMap = new Map(
                    (window.Highcharts?.charts || [])
                        .filter(chart => chart?.renderTo)
                        .map(chart => [chart.renderTo, chart])
                );
                const charts = chartElements.map(element => chartMap.get(element)).filter(Boolean);
                const responseCount = Number(
                    document.querySelector('.report-kpis .report-kpi strong')?.textContent?.replace(/[^\d]/g, '') || 0
                );

                if (!reportDocument || !chartList) {
                    throw new Error('Template Data Laporan tidak tersedia.');
                }

                if (responseCount > 0 && charts.length === 0) {
                    throw new Error('Grafik belum selesai dimuat. Tunggu sebentar lalu coba kembali.');
                }

                const chartImages = [];
                let chartNumber = 0;
                for (const chart of charts) {
                    chartNumber += 1;
                    const panel = chart.renderTo.closest('.report-panel');
                    const title = panel?.querySelector('.panel-heading h2')?.textContent?.trim() || 'Grafik hasil kuesioner';
                    const subtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
                    const imageData = await getChartImageDataUrl(chart);

                    if (!imageData.dataUrl) {
                        throw new Error(`Grafik "${title}" tidak dapat disiapkan untuk PDF.`);
                    }

                    const figure = document.createElement('figure');
                    const heading = document.createElement('h2');
                    const image = document.createElement('img');
                    const tableData = extractChartTableData(chart, chart.renderTo.id || null);
                    const table = document.createElement('table');
                    const caption = document.createElement('caption');
                    const tableHead = document.createElement('thead');
                    const headerRow = document.createElement('tr');
                    const tableBody = document.createElement('tbody');

                    figure.className = 'formal-chart';
                    heading.textContent = `Grafik ${chartNumber}. ${title}`;
                    image.src = imageData.dataUrl;
                    image.alt = title;
                    image.width = imageData.width;
                    image.height = imageData.height;
                    table.className = 'formal-chart-table';
                    caption.textContent = `Tabel ${chartNumber}. Data grafik: ${title}`;

                    figure.appendChild(heading);
                    if (subtitle) {
                        const description = document.createElement('p');
                        description.textContent = subtitle;
                        figure.appendChild(description);
                    }
                    figure.appendChild(image);

                    (tableData.headers || []).forEach(header => {
                        const cell = document.createElement('th');
                        cell.scope = 'col';
                        cell.textContent = String(header);
                        headerRow.appendChild(cell);
                    });
                    tableHead.appendChild(headerRow);
                    table.appendChild(caption);
                    table.appendChild(tableHead);

                    if (tableData.rows?.length) {
                        tableData.rows.forEach(row => {
                            const tableRow = document.createElement('tr');
                            (tableData.headers || []).forEach((_, columnIndex) => {
                                const cell = document.createElement('td');
                                const value = row[columnIndex] ?? '';
                                cell.textContent = typeof value === 'number'
                                    ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value)
                                    : String(value);
                                tableRow.appendChild(cell);
                            });
                            tableBody.appendChild(tableRow);
                        });
                    } else {
                        const emptyRow = document.createElement('tr');
                        const emptyCell = document.createElement('td');
                        emptyCell.colSpan = Math.max((tableData.headers || []).length, 1);
                        emptyCell.textContent = 'Data tabel tidak tersedia.';
                        emptyRow.appendChild(emptyCell);
                        tableBody.appendChild(emptyRow);
                    }

                    table.appendChild(tableBody);
                    figure.appendChild(table);
                    chartList.appendChild(figure);
                    chartImages.push(image);
                }

                container = document.createElement('div');
                container.style.position = 'fixed';
                container.style.top = '0';
                container.style.left = '-10000px';
                container.style.width = '680px';
                container.style.background = '#ffffff';
                container.style.zIndex = '1';
                container.appendChild(reportDocument);
                document.body.appendChild(container);

                await Promise.all(chartImages.map(image => new Promise((resolve, reject) => {
                    if (image.complete) {
                        if (image.naturalWidth > 0) {
                            resolve();
                        } else {
                            reject(new Error(`Gambar grafik "${image.alt}" gagal dimuat.`));
                        }

                        return;
                    }

                    image.onload = resolve;
                    image.onerror = () => reject(new Error(`Gambar grafik "${image.alt}" gagal dimuat.`));
                })));

                await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));

                const audience = template.dataset.audience || 'kuesioner';
                const period = template.dataset.period || 'laporan';
                const filename = `data-laporan-${audience}-${period}`
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-|-$/g, '') + '.pdf';

                const worker = pdfLibrary().set({
                    margin: [10, 12, 16, 12],
                    filename,
                    image: { type: 'jpeg', quality: 0.96 },
                    html2canvas: {
                        scale: 1.7,
                        useCORS: true,
                        logging: false,
                        backgroundColor: '#ffffff',
                        scrollY: 0
                    },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                    pagebreak: {
                        mode: ['css', 'legacy'],
                        avoid: ['.formal-chart img', '.formal-chart-table tr', '.formal-question-table tr']
                    }
                }).from(reportDocument).toPdf();
                const pdfDocument = await worker.get('pdf');
                const totalPages = pdfDocument.internal.getNumberOfPages();

                for (let pageNumber = 1; pageNumber <= totalPages; pageNumber += 1) {
                    pdfDocument.setPage(pageNumber);
                    pdfDocument.setFont('helvetica', 'normal');
                    pdfDocument.setFontSize(8);
                    pdfDocument.setTextColor(100);
                    pdfDocument.text(
                        `Halaman ${pageNumber} dari ${totalPages}`,
                        pdfDocument.internal.pageSize.getWidth() / 2,
                        pdfDocument.internal.pageSize.getHeight() - 7,
                        { align: 'center' }
                    );
                }

                await pdfDocument.save(filename);

                setStatus('Data laporan berhasil diunduh.');
            } catch (error) {
                console.error('Gagal mengunduh data laporan:', error);
                setStatus('Data laporan gagal diunduh. Muat ulang halaman lalu coba kembali.');
            } finally {
                if (container?.parentNode) {
                    container.parentNode.removeChild(container);
                }
                button.disabled = false;
                if (buttonLabel) buttonLabel.textContent = originalLabel;
            }
        };

        document.querySelector('[data-report-full-export]')?.addEventListener('click', exportFullReportPdf);

        const reportDownloadCard = document.querySelector('[data-report-download-card]');
        if (reportDownloadCard) {
            const periodSelect = reportDownloadCard.querySelector('[data-report-download-period]');
            const yearInput = reportDownloadCard.querySelector('[data-report-download-year]');
            const periodInput = reportDownloadCard.querySelector('[data-report-period-value]');
            const quarterInput = reportDownloadCard.querySelector('[data-report-quarter-value]');
            const title = reportDownloadCard.querySelector('[data-report-download-title]');
            const hint = reportDownloadCard.querySelector('[data-report-download-hint]');
            const applyButton = reportDownloadCard.querySelector('[data-report-apply-period]');
            const exportButton = reportDownloadCard.querySelector('[data-report-full-export]');
            const status = reportDownloadCard.querySelector('[data-report-full-status]');

            const syncReportDownloadPeriod = () => {
                if (!periodSelect || !yearInput || !periodInput || !quarterInput || !title || !applyButton || !exportButton) {
                    return;
                }

                const isYear = periodSelect.value === 'year';
                const period = isYear ? 'year' : 'quarter';
                const quarter = isYear ? reportDownloadCard.dataset.activeQuarter : periodSelect.value.split('-')[1];
                const year = yearInput.value;
                const isYearValid = yearInput.validity.valid && year !== '';
                const isCurrentSelection = reportDownloadCard.dataset.activePeriod === period
                    && reportDownloadCard.dataset.activeYear === year
                    && (isYear || reportDownloadCard.dataset.activeQuarter === quarter);

                periodInput.value = period;
                quarterInput.value = quarter || '1';
                title.textContent = !isYear
                    ? `Data Laporan TW ${quarter} ${year}`
                    : `Data Laporan Tahunan ${year}`;
                if (hint) {
                    hint.textContent = isCurrentSelection
                        ? 'Periode ini sudah diterapkan. Pilih periode lain dan tekan Terapkan pilihan untuk memperbarui dashboard. Unduh Data Laporan yang aktif melalui tombol di sini.'
                        : 'Pilih Terapkan pilihan untuk memuat data periode ini. Setelah halaman diperbarui, tombol unduh tersedia di card ini.';
                }
                applyButton.hidden = isCurrentSelection;
                applyButton.disabled = !isYearValid;
                exportButton.hidden = !isCurrentSelection;

                const label = exportButton.querySelector('span');
                if (label) {
                    label.textContent = !isYear
                        ? `Unduh Data Laporan TW ${quarter} ${year} (PDF)`
                        : `Unduh Data Laporan Tahunan ${year} (PDF)`;
                }
                if (!isCurrentSelection && status) {
                    status.textContent = '';
                    status.classList.remove('is-error');
                }
            };

            [periodSelect, yearInput].forEach(input => {
                input?.addEventListener('change', syncReportDownloadPeriod);
                input?.addEventListener('input', syncReportDownloadPeriod);
            });
            syncReportDownloadPeriod();
        }

        const refreshRenderedDataTable = (chart, chartId = null) => {
            const table = getTableElement(chart, chartId);
            if (table && table.style.display !== 'none' && !table.hidden && typeof chart?.getTable === 'function') {
                try {
                    table.innerHTML = chart.getTable();
                } catch (e) {}
            }
        };

        const syncFullscreenChartSize = (chart, width, height) => {
            const chartSizeChanged = Math.abs((chart.chartWidth || 0) - width) > 1
                || Math.abs((chart.chartHeight || 0) - height) > 1;

            if (chartSizeChanged) {
                chart.setSize(width, height, false);
            }

            const container = chart.container;
            const containerRect = container?.getBoundingClientRect();
            const containerSizeChanged = container && containerRect
                && (Math.abs(containerRect.width - width) > 1 || Math.abs(containerRect.height - height) > 1);

            if (containerSizeChanged) {
                // Highcharts may resize its SVG before updating the overflow-hidden container.
                container.style.width = `${width}px`;
                container.style.height = `${height}px`;
            }

            if (!chartSizeChanged || containerSizeChanged) {
                chart.redraw(false);
            }
        };

        const animateChartSeriesEntrance = (chart) => {
            const prefersReducedMotion = window.matchMedia
                ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
                : false;

            if (!chart || prefersReducedMotion || !Array.isArray(chart.series)) return;

            const lineSeries = [];
            const originalAnimations = new Map();

            try {
                // Replay Highcharts' native first-draw animation after fullscreen resizing.
                chart.series.forEach(series => {
                    if (!series.visible || typeof series.animate !== 'function' || !series.options) return;

                    originalAnimations.set(series, series.options.animation);
                    series.options.animation = { duration: chartSeriesEntranceAnimationDuration };

                    if (series.type === 'pie') {
                        series.animate();
                        return;
                    }

                    if (series.type === 'bar' || series.type === 'column') {
                        series.animate(true);
                        series.animate();
                        return;
                    }

                    series.animate(true);
                    lineSeries.push(series);
                });

                const resetClipKeys = new Set();

                lineSeries.forEach(series => {
                    if (typeof series.getSharedClipKey !== 'function') return;

                    const animation = series.options.animation || {};
                    const clipKey = [
                        series.getSharedClipKey(),
                        animation.duration ?? 500,
                        animation.easing,
                        animation.defer ?? 0
                    ].join(',');

                    if (resetClipKeys.has(clipKey)) return;
                    resetClipKeys.add(clipKey);

                    const clip = chart.sharedClips?.[clipKey];
                    const markerClip = chart.sharedClips?.[`${clipKey}m`];
                    if (!clip) return;

                    // Existing line and area clips are already expanded from their initial draw.
                    clip.stop?.();
                    clip.removeClass?.('highcharts-animating');
                    clip.attr({ width: 0 });

                    if (markerClip) {
                        markerClip.attr({
                            x: -99,
                            y: -99,
                            width: chart.inverted ? chart.plotHeight + 199 : 99,
                            height: chart.inverted ? 99 : chart.plotHeight + 199
                        });
                    }
                });

                lineSeries.forEach(series => {
                    series.animate();
                });
            } finally {
                originalAnimations.forEach((animation, series) => {
                    series.options.animation = animation;
                });
            }
        };

        const setChartSeriesEntranceVisibility = (chart, isVisible) => {
            const prefersReducedMotion = window.matchMedia
                ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
                : false;

            if (!Array.isArray(chart?.series) || (!isVisible && prefersReducedMotion)) return;

            chart.series.forEach(series => {
                [series.group, series.markerGroup].forEach(group => {
                    if (!group?.element) return;

                    if (!isVisible) {
                        if (!chartSeriesEntranceOpacities.has(group)) {
                            chartSeriesEntranceOpacities.set(group, group.attr('opacity') ?? 1);
                        }
                        group.attr({ opacity: 0 });
                        return;
                    }

                    if (chartSeriesEntranceOpacities.has(group)) {
                        group.attr({ opacity: chartSeriesEntranceOpacities.get(group) });
                        chartSeriesEntranceOpacities.delete(group);
                    }
                });
            });
        };

        const scheduleChartSeriesEntranceAnimation = (chart, fullscreenState) => {
            if (!chart) return;

            setChartSeriesEntranceVisibility(chart, false);
            clearTimeout(chart._seriesEntranceAnimationTimer);
            chart._seriesEntranceAnimationTimer = setTimeout(() => {
                if (!chart.renderTo?.isConnected || chart._isClosingFullscreen) {
                    setChartSeriesEntranceVisibility(chart, true);
                    return;
                }
                if (isSingleChartInFullscreen(chart) !== fullscreenState) {
                    if (fullscreenState) {
                        chart._fullscreenAnimationPending = false;
                        setChartSeriesEntranceVisibility(chart, true);
                    }
                    return;
                }

                const activeChart = window.Highcharts?.charts?.find(candidate => candidate === chart);
                if (!activeChart) {
                    setChartSeriesEntranceVisibility(chart, true);
                    return;
                }

                chart._fullscreenAnimationPending = false;
                animateChartSeriesEntrance(chart);
                setChartSeriesEntranceVisibility(chart, true);

                if (!fullscreenState && pendingExitedFullscreenChartId === chart.renderTo.id) {
                    pendingExitedFullscreenChartId = null;
                }
            }, chartSeriesEntranceAnimationDelay);
        };

        const schedulePendingExitedChartAnimation = () => {
            if (!pendingExitedFullscreenChartId) return;

            const chart = window.Highcharts?.charts?.find(
                candidate => candidate?.renderTo?.id === pendingExitedFullscreenChartId
            );

            if (chart) {
                scheduleChartSeriesEntranceAnimation(chart, false);
            }
        };

        const syncChartFullscreenLayout = (chart, chartId = null, shouldScrollToTable = false, forceExit = false) => {
            if (!chart || !chart.renderTo || !chart.renderTo.isConnected) return;
            const renderEl = chart.renderTo;
            const panel = renderEl.closest('.report-panel') || renderEl.parentNode;
            const inSingleFs = !forceExit && isSingleChartInFullscreen(chart);
            const table = getTableElement(chart, chartId || renderEl.id);
            const tableVisible = Boolean(table && table.style.display !== 'none' && !table.hidden);

            renderEl.classList.toggle('is-single-chart-fullscreen', inSingleFs);

            if (inSingleFs) {
                if (table && tableVisible) {
                    if (table.parentElement !== renderEl) {
                        renderEl.appendChild(table);
                    }
                    renderEl.classList.add('has-fullscreen-data-table');
                    const rect = renderEl.getBoundingClientRect();
                    const targetWidth = Math.max(200, Math.round(renderEl.clientWidth || rect.width || window.innerWidth || 1024));
                    const categoryCount = chart.xAxis?.[0]?.categories?.length || 0;
                    const isBar = chart.options?.chart?.type === 'bar';
                    const barRowH = categoryCount > 100 ? 24 : (categoryCount > 40 ? 28 : 36);
                    const minBarH = isBar ? Math.max(420, barRowH * categoryCount + 120) : 420;
                    const targetHeight = Math.max(minBarH, Math.round((window.innerHeight || rect.height || 760) * 0.62));
                    syncFullscreenChartSize(chart, targetWidth, targetHeight);

                    if (shouldScrollToTable) {
                        setTimeout(() => {
                            try {
                                table.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } catch (e) {}
                        }, 60);
                    }
                } else {
                    renderEl.classList.remove('has-fullscreen-data-table');
                    const rect = renderEl.getBoundingClientRect();
                    const targetWidth = Math.max(200, Math.round(renderEl.clientWidth || rect.width || window.innerWidth || 1024));
                    const categoryCount = chart.xAxis?.[0]?.categories?.length || 0;
                    const isBar = chart.options?.chart?.type === 'bar';
                    const barRowH = categoryCount > 100 ? 26 : (categoryCount > 40 ? 32 : 42);
                    const minBarH = isBar ? Math.max(360, barRowH * categoryCount + 130) : 360;
                    const targetHeight = Math.max(minBarH, Math.round(window.innerHeight || rect.height || 760));
                    syncFullscreenChartSize(chart, targetWidth, targetHeight);
                    if (typeof syncFullscreenLimitToggle === 'function') {
                        syncFullscreenLimitToggle(chart, chartId || renderEl.id);
                    }
                }
            } else {
                renderEl.classList.remove('is-single-chart-fullscreen', 'highcharts-fullscreen-chart', 'has-fullscreen-data-table');
                renderEl.style.width = '';
                renderEl.style.minHeight = '';
                renderEl.style.maxHeight = '';
                if (renderEl.dataset.initialHeight !== undefined) {
                    renderEl.style.height = renderEl.dataset.initialHeight;
                }
                if (chart.options?.chart) {
                    chart.options.chart.width = null;
                    chart.options.chart.height = null;
                }
                if (table && panel && table.parentElement === renderEl) {
                    panel.insertBefore(table, renderEl.nextSibling);
                }
                const rect = renderEl.getBoundingClientRect();
                const fallbackW = chart._savedNormalWidth || 0;
                const fallbackH = chart._savedNormalHeight || 0;
                const targetW = rect.width > 0 && rect.width < window.innerWidth ? Math.round(rect.width) : (fallbackW || Math.round(rect.width));
                const targetH = rect.height > 0 && rect.height < window.innerHeight * 0.9 ? Math.round(rect.height) : (fallbackH || Math.round(rect.height));

                if (targetW > 0 && targetH > 0) {
                    if (chart.inverted && chart.xAxis?.[0]) {
                        chart.xAxis[0].isDirty = true;
                    }
                    chart.setSize(Math.max(200, targetW), Math.max(180, targetH), false);
                } else {
                    chart.setSize(null, null, false);
                }
            }

            if (inSingleFs && chart._fullscreenAnimationPending) {
                setChartSeriesEntranceVisibility(chart, false);
                scheduleChartSeriesEntranceAnimation(chart, true);
            }
        };

        const ensureTableElement = (chart, chartId) => {
            let table = getTableElement(chart, chartId);
            if (!table && chart) {
                if (typeof chart.getTable === 'function') {
                    try {
                        const div = document.createElement('div');
                        div.className = 'highcharts-data-table';
                        div.innerHTML = chart.getTable();
                        const renderEl = chart.renderTo || (chartId ? document.getElementById(chartId) : null);
                        if (renderEl) {
                            if (isSingleChartInFullscreen(chart)) {
                                renderEl.appendChild(div);
                            } else if (renderEl.parentNode) {
                                renderEl.parentNode.insertBefore(div, renderEl.nextSibling);
                            }
                        }
                        chart.dataTableDiv = div;
                        table = div;
                    } catch (e) {}
                }
                if (!table && typeof chart.viewData === 'function') {
                    try {
                        if (chart.options?.exporting) {
                            chart.options.exporting.showTable = false;
                        }
                        chart.isDataTableVisible = false;
                        chart.viewData();
                        table = getTableElement(chart, chartId);
                    } catch (e) {}
                }
            }
            if (table && typeof chart?.getTable === 'function' && !table.querySelector('table')) {
                try {
                    table.innerHTML = chart.getTable();
                } catch (e) {}
            }
            return table;
        };

        const toggleTable = (chart, chartId) => {
            if (!chart) return;
            const isShowing = isTableShowing(chart, chartId);
            const table = getTableElement(chart, chartId);

            if (isShowing) {
                if (typeof chart.hideData === 'function') {
                    try { chart.hideData(); } catch (e) {}
                }
                if (chart.options?.exporting) {
                    chart.options.exporting.showTable = false;
                }
                if (chart.dataTableDiv) {
                    chart.dataTableDiv.style.display = 'none';
                    chart.dataTableDiv.hidden = true;
                }
                if (table) {
                    table.style.display = 'none';
                    table.hidden = true;
                }
                chart.isDataTableVisible = false;
                syncChartFullscreenLayout(chart, chartId, false);
            } else {
                if (typeof chart.viewData === 'function') {
                    try { chart.viewData(); } catch (e) {}
                }
                const newTable = ensureTableElement(chart, chartId);
                if (newTable) {
                    if (typeof chart.getTable === 'function') {
                        try { newTable.innerHTML = chart.getTable(); } catch (e) {}
                    }
                    newTable.style.display = '';
                    newTable.hidden = false;
                }
                if (chart.options?.exporting) {
                    chart.options.exporting.showTable = true;
                }
                chart.isDataTableVisible = true;
                syncChartFullscreenLayout(chart, chartId, true);
            }
        };

        /* Advanced Fullscreen Chart Filter & Floating Menu Controllers */
        let currentActiveChartId = null;
        const floatingMenu = document.getElementById('chart-floating-menu');
        const floatingMenuHome = floatingMenu?.parentElement;
        const floatingMenuHomeNextSibling = floatingMenu?.nextSibling;
        const chartFsToolbar = document.getElementById('chart-fs-toolbar');
        const chartFsToolbarHome = chartFsToolbar?.parentElement;
        const chartFsProgressBanner = document.getElementById('chart-fs-progress-banner');
        const chartFsProgressBannerHome = chartFsProgressBanner?.parentElement;
        const chartFsFilterBadge = document.getElementById('chart-fs-filter-badge');
        const chartFsFilterBtn = chartFsToolbar?.querySelector('[data-chart-fs-open-filter]');
        const chartFsModal = document.getElementById('chart-fs-filter-modal');
        const chartFsModalHome = chartFsModal?.parentElement;
        let activeFullscreenChartId = null;
        let chartCustomFilterState = {};

        const getFullscreenChartSpacing = () => {
            const isMobile = window.matchMedia('(max-width: 768px)').matches;
            const toolbarHeight = chartFsToolbar && !chartFsToolbar.hidden
                ? chartFsToolbar.getBoundingClientRect().height
                : 0;

            return {
                spacingTop: isMobile ? Math.max(88, Math.ceil(toolbarHeight + 16)) : 28,
                spacingRight: isMobile ? 12 : 32,
                spacingBottom: isMobile ? 16 : 24,
                spacingLeft: isMobile ? 12 : 24,
            };
        };

        const syncFullscreenLimitToggle = (chart, chartId) => {
            const fsLimitToggle = document.getElementById('chart-fs-limit-toggle');
            const fsPillTop10 = document.getElementById('chart-fs-pill-top10');
            const fsPillAll = document.getElementById('chart-fs-pill-all');
            const fsSectionModeToggle = document.getElementById('chart-fs-section-mode-toggle');
            const fsDrilldownBack = document.getElementById('chart-fs-drilldown-back');
            const fsDrilldownBackLabel = document.getElementById('chart-fs-drilldown-back-label');
            if (!fsLimitToggle || !chart) return;

            if (chartId === 'rp-section-index') {
                const secMode = window.sectionIndexState?.viewMode || 'pie';
                if (fsDrilldownBackLabel) {
                    fsDrilldownBackLabel.textContent = 'Semua Bagian';
                }
                if (fsDrilldownBack) {
                    fsDrilldownBack.hidden = (secMode !== 'section_drilldown');
                }
                if (fsSectionModeToggle) {
                    fsSectionModeToggle.hidden = (secMode === 'section_drilldown');
                    fsSectionModeToggle.querySelectorAll('[data-fs-section-mode]').forEach(btn => {
                        btn.classList.toggle('is-active', btn.dataset.fsSectionMode === secMode);
                    });
                }
                fsLimitToggle.hidden = true;
                return;
            }

            if (fsSectionModeToggle) {
                fsSectionModeToggle.hidden = true;
            }

            if (chartId === 'rp-bd-execution_label') {
                const mode = window.execDrilldownState?.currentMode || 'pelaksana';
                if (fsDrilldownBackLabel) {
                    fsDrilldownBackLabel.textContent = 'Kembali ke Pelaksana';
                }
                if (fsDrilldownBack) {
                    fsDrilldownBack.hidden = (mode !== 'tuk');
                }
                let total = 0;
                let lim = 10;
                if (mode === 'tuk') {
                    const pelaksana = window.execDrilldownState?.activePelaksana;
                    const tukData = report.execution_locations?.[pelaksana] || { labels: [] };
                    total = tukData.labels?.length || 0;
                    lim = window.execDrilldownState?.tukLimit ?? (total > 10 ? 10 : 0);
                } else {
                    const execData = report.breakdowns?.execution_label || { labels: [] };
                    total = execData.labels?.length || 0;
                    lim = window.execDrilldownState?.pelaksanaLimit ?? (total > 10 ? 10 : 0);
                }

                if (total > 10) {
                    fsLimitToggle.hidden = false;
                    if (fsPillAll) fsPillAll.textContent = 'Semua (' + total + ')';
                    if (fsPillTop10) fsPillTop10.classList.toggle('is-active', lim > 0);
                    if (fsPillAll) fsPillAll.classList.toggle('is-active', lim === 0);
                } else {
                    fsLimitToggle.hidden = true;
                }
            } else {
                if (fsDrilldownBack) {
                    fsDrilldownBack.hidden = true;
                }
                const currentCustomLimit = chartCustomFilterState[chartId]?.limit;
                const totalCats = chart.xAxis?.[0]?.categories?.length || 0;
                if (totalCats > 10 || currentCustomLimit !== undefined) {
                    fsLimitToggle.hidden = false;
                    if (fsPillAll) fsPillAll.textContent = 'Semua' + (totalCats > 0 ? ' (' + totalCats + ')' : '');
                    const isTop10 = currentCustomLimit === 10;
                    if (fsPillTop10) fsPillTop10.classList.toggle('is-active', isTop10);
                    if (fsPillAll) fsPillAll.classList.toggle('is-active', !isTop10);
                } else {
                    fsLimitToggle.hidden = true;
                }
            }
        };

        const hideFloatingMenu = () => {
            if (floatingMenu) {
                floatingMenu.hidden = true;
            }
            currentActiveChartId = null;
        };

        const getChartById = (id) => {
            if (!id || !window.Highcharts || !window.Highcharts.charts) return null;
            return window.Highcharts.charts.find(c => c && c.renderTo && c.renderTo.id === id);
        };

        const applySortAndLimitPairs = (labels, values, sort = 'default', limit = 0) => {
            let pairs = (labels || []).map((label, idx) => ({
                label,
                value: values?.[idx] ?? 0
            }));

            if (sort === 'desc') {
                pairs.sort((a, b) => Number(b.value) - Number(a.value));
            } else if (sort === 'asc') {
                pairs.sort((a, b) => Number(a.value) - Number(b.value));
            } else if (sort === 'alpha') {
                pairs.sort((a, b) => String(a.label).localeCompare(String(b.label), 'id'));
            }

            const maxItems = Number(limit) || 0;
            if (maxItems > 0 && pairs.length > maxItems) {
                pairs = pairs.slice(0, maxItems);
            }

            return {
                labels: pairs.map(p => p.label),
                values: pairs.map(p => p.value)
            };
        };

        const applyReportDatasetToChart = (chart, chartId, dataset, sort = 'default', limit = 0) => {
            if (!chart || !dataset) return;
            eagerIndexExecutionData(dataset);

            if (chartId === 'rp-trend') {
                const { labels, values } = applySortAndLimitPairs(dataset.trend.labels, dataset.trend.values, sort, limit);
                chart.xAxis[0]?.setCategories(labels, false);
                chart.series[0]?.setData(values, false);
            } else if (chartId === 'rp-section-index') {
                const { labels, values } = applySortAndLimitPairs(dataset.section_chart.index_labels, dataset.section_chart.index_values, sort, limit);
                const sectionPalette = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#06b6d4', '#ec4899', '#84cc16'];
                const isPieMode = (window.sectionIndexChartType || 'pie') === 'pie';
                const sectionIndexData = values.map((val, idx) => {
                    let color = isPieMode ? sectionPalette[idx % sectionPalette.length] : '#10b981';
                    if (!isPieMode) {
                        if (val < 70) color = '#f59e0b';
                        else if (val < 80) color = '#4169e1';
                    }
                    return { name: String(labels[idx] || ''), y: val, color };
                });
                if (!isPieMode) {
                    chart.xAxis[0]?.setCategories(labels, false);
                }
                chart.series[0]?.setData(sectionIndexData, false);
            } else if (chartId === 'rp-lowest') {
                const { labels, values } = applySortAndLimitPairs(dataset.lowest_questions.labels, dataset.lowest_questions.values, sort, limit);
                chart.xAxis[0]?.setCategories(labels, false);
                chart.series[0]?.setData(values, false);
            } else if (chartId === 'rp-section-counts') {
                const { labels, values } = applySortAndLimitPairs(dataset.section_chart.count_labels, dataset.section_chart.count_values, sort, limit);
                chart.xAxis[0]?.setCategories(labels, false);
                chart.series[0]?.setData(values, false);
            } else if (chartId === 'rp-scale-stack' || chartId === 'rp-choice-stack') {
                const stackSource = chartId === 'rp-scale-stack' ? dataset.scale_stack : dataset.choice_stack;
                let indices = (stackSource.categories || []).map((_, idx) => idx);
                if (sort === 'alpha') {
                    indices.sort((a, b) => String(stackSource.categories[a]).localeCompare(String(stackSource.categories[b]), 'id'));
                } else if (sort === 'desc' || sort === 'asc') {
                    const lastSeries = stackSource.series?.[stackSource.series.length - 1]?.data || [];
                    indices.sort((a, b) => sort === 'desc'
                        ? (Number(lastSeries[b] ?? 0) - Number(lastSeries[a] ?? 0))
                        : (Number(lastSeries[a] ?? 0) - Number(lastSeries[b] ?? 0))
                    );
                }
                const maxItems = Number(limit) || 0;
                if (maxItems > 0 && indices.length > maxItems) {
                    indices = indices.slice(0, maxItems);
                }
                const categories = indices.map(i => stackSource.categories[i]);
                chart.xAxis[0]?.setCategories(categories, false);
                (stackSource.series || []).forEach((s, sIdx) => {
                    const dataSlice = indices.map(i => s.data?.[i] ?? 0);
                    if (chart.series[sIdx]) {
                        chart.series[sIdx].setData(dataSlice, false);
                    }
                });
            } else if (chartId.startsWith('rp-bd-')) {
                const key = chartId.replace('rp-bd-', '');
                let bd = dataset.breakdowns?.[key] || { labels: [], values: [] };
                let pointColor = '#4169e1';
                if (key === 'execution_label' && typeof execDrilldownState !== 'undefined') {
                    if (execDrilldownState.currentMode === 'tuk' && execDrilldownState.activePelaksana) {
                        bd = dataset.execution_locations?.[execDrilldownState.activePelaksana] || { labels: [], values: [] };
                        pointColor = '#059669';
                    }
                }
                const { labels, values } = applySortAndLimitPairs(bd.labels, bd.values, sort, limit);
                if (key === 'age_group' || key === 'education') {
                    const pairs = labels.map((label, idx) => ({ name: label, y: values[idx] }));
                    chart.series[0]?.setData(pairs, false);
                } else {
                    chart.xAxis[0]?.setCategories(labels, false);
                    if (key === 'execution_label') {
                        chart.series[0]?.setData(values.map(v => ({ y: v, color: pointColor })), false, labels.length <= 25 ? { duration: 180 } : false);
                        const titleEl = document.getElementById('rp-bd-exec-title');
                        const subtitleEl = document.getElementById('rp-bd-exec-subtitle');
                        const activeLim = Number(limit) || 0;
                        if (typeof execDrilldownState !== 'undefined' && execDrilldownState.currentMode === 'tuk') {
                            const total = bd.labels?.length || 0;
                            if (activeLim > 0 && activeLim < total) {
                                if (titleEl) titleEl.textContent = 'Lokasi Pelaksanaan / TUK (' + activeLim + ' Terbesar)';
                                if (subtitleEl) subtitleEl.innerHTML = '<span class="text-slate-600 dark:text-slate-300">Menampilkan ' + activeLim + ' dari total ' + total + ' lokasi TUK untuk <strong>' + escapeHtml(execDrilldownState.activePelaksana) + '</strong></span>';
                            } else {
                                if (titleEl) titleEl.textContent = total > 10 ? 'Lokasi Pelaksanaan / TUK (Semua ' + total + ' Lokasi)' : 'Lokasi Pelaksanaan / TUK';
                                if (subtitleEl) subtitleEl.innerHTML = '<span class="text-slate-600 dark:text-slate-300">Menampilkan seluruh ' + total + ' lokasi TUK untuk <strong>' + escapeHtml(execDrilldownState.activePelaksana) + '</strong></span>';
                            }
                        } else {
                            const totalPelaksana = dataset.breakdowns?.execution_label?.labels?.length || 0;
                            if (activeLim > 0 && activeLim < totalPelaksana) {
                                if (titleEl) titleEl.textContent = 'Pelaksana uji kompetensi (' + activeLim + ' Terbesar)';
                                if (subtitleEl) subtitleEl.textContent = 'Menampilkan ' + activeLim + ' dari total ' + totalPelaksana + ' pelaksana dengan responden terbanyak. Klik batang untuk rincian TUK.';
                            } else {
                                if (titleEl) titleEl.textContent = totalPelaksana > 10 ? 'Pelaksana uji kompetensi (Semua ' + totalPelaksana + ' Pelaksana)' : 'Pelaksana uji kompetensi';
                                if (subtitleEl) subtitleEl.textContent = 'Menampilkan seluruh ' + totalPelaksana + ' pelaksana. Klik batang untuk rincian TUK.';
                            }
                        }
                    } else {
                        chart.series[0]?.setData(values, false);
                    }
                }
            } else if (chartId === 'rp-attendance') {
                let rows = [...(dataset.attendance?.rows || [])];
                if (sort === 'desc') {
                    rows.sort((a, b) => Number(b.participant_responses ?? 0) - Number(a.participant_responses ?? 0));
                } else if (sort === 'asc') {
                    rows.sort((a, b) => Number(a.participant_responses ?? 0) - Number(b.participant_responses ?? 0));
                } else if (sort === 'alpha') {
                    rows.sort((a, b) => String(a.name).localeCompare(String(b.name), 'id'));
                }
                const maxItems = Number(limit) || 0;
                if (maxItems > 0 && rows.length > maxItems) {
                    rows = rows.slice(0, maxItems);
                }
                chart.xAxis[0]?.setCategories(rows.map(r => r.name), false);
                chart.series[0]?.setData(rows.map(r => r.registered), false);
                chart.series[1]?.setData(rows.map(r => r.present), false);
                chart.series[2]?.setData(rows.map(r => r.participant_responses), false);
            } else if (chartId === 'rp-issue-ratio') {
                chart.series[0]?.setData([
                    { name: 'Ada kendala', y: dataset.kpis.issues, color: '#ef4444' },
                    { name: 'Tanpa kendala', y: Math.max(0, dataset.kpis.responses - dataset.kpis.issues), color: '#10b981' }
                ], false);
            } else if (chartId === 'rp-issue-handlers') {
                const { labels, values } = applySortAndLimitPairs(dataset.issue_handlers.labels, dataset.issue_handlers.values, sort, limit);
                chart.xAxis[0]?.setCategories(labels, false);
                chart.series[0]?.setData(values, false);
            }

            chart.redraw(false);
            scheduleChartSeriesEntranceAnimation(chart, isSingleChartInFullscreen(chart));
            refreshRenderedDataTable(chart, chartId);
            syncChartFullscreenLayout(chart, chartId, false);
        };

        const updateChartFsFilterBadge = (isCustom) => {
            if (chartFsFilterBadge) {
                chartFsFilterBadge.hidden = !isCustom;
            }
            if (chartFsFilterBtn) {
                chartFsFilterBtn.classList.toggle('is-active', Boolean(isCustom));
            }
        };

        const populateChartFilterModal = (state) => {
            if (!chartFsModal) return;
            const current = state || pageDefaultFilters;
            const modeEl = document.getElementById('cfs-mode');
            const periodEl = document.getElementById('cfs-period');
            const yearEl = document.getElementById('cfs-year');
            const quarterEl = document.getElementById('cfs-quarter');
            const startEl = document.getElementById('cfs-start-date');
            const endEl = document.getElementById('cfs-end-date');
            const sortEl = document.getElementById('cfs-sort');
            const limitEl = document.getElementById('cfs-limit');

            if (modeEl) modeEl.value = current.mode || 'all';
            if (periodEl) periodEl.value = current.period || 'all';
            if (yearEl) yearEl.value = current.year || pageDefaultFilters.year;
            if (quarterEl) quarterEl.value = String(current.quarter || pageDefaultFilters.quarter);
            if (startEl) startEl.value = current.start_date || '';
            if (endEl) endEl.value = current.end_date || '';
            if (sortEl) sortEl.value = current.sort || 'default';
            if (limitEl) limitEl.value = String(current.limit || 0);

            const isCustomDate = (periodEl?.value === 'custom') || Boolean(current.start_date || current.end_date);
            chartFsModal.querySelectorAll('.cfs-date-wrap').forEach(el => {
                el.hidden = !isCustomDate;
            });
            const isCalendarPeriod = ['quarter', 'year'].includes(periodEl?.value);
            chartFsModal.querySelectorAll('.cfs-calendar-year-wrap').forEach(el => {
                el.hidden = !isCalendarPeriod;
            });
            chartFsModal.querySelectorAll('.cfs-calendar-quarter-wrap').forEach(el => {
                el.hidden = periodEl?.value !== 'quarter';
            });

            const levelSet = new Set((current.levels || []).map(String));
            chartFsModal.querySelectorAll('[data-cfs-check="levels"]').forEach(cb => {
                cb.checked = levelSet.has(String(cb.value));
            });

            const programSet = new Set((current.programs || []).map(String));
            chartFsModal.querySelectorAll('[data-cfs-check="programs"]').forEach(cb => {
                cb.checked = programSet.has(String(cb.value));
            });
        };

        const openChartFilterModal = (chartId) => {
            const chart = getChartById(chartId || activeFullscreenChartId);
            if (!chart || !chartFsModal) return;
            activeFullscreenChartId = chart.renderTo.id;

            if (chart.renderTo && chartFsModal.parentElement !== chart.renderTo) {
                chart.renderTo.appendChild(chartFsModal);
            }

            const panel = chart.renderTo.closest('.report-panel');
            const title = panel?.querySelector('.panel-heading h2')?.textContent?.trim() || 'Grafik Laporan';
            const modalTitle = document.getElementById('chart-fs-modal-title');
            if (modalTitle) {
                modalTitle.textContent = 'Filter Lanjutan: ' + title;
            }

            populateChartFilterModal(chartCustomFilterState[activeFullscreenChartId] || pageDefaultFilters);
            chartFsModal.hidden = false;
        };

        const closeChartFilterModal = () => {
            if (chartFsModal) {
                chartFsModal.hidden = true;
            }
        };

        const restoreFloatingControlsHome = () => {
            hideFloatingMenu();
            closeChartFilterModal();
            const fsDrilldownBack = document.getElementById('chart-fs-drilldown-back');
            if (fsDrilldownBack) fsDrilldownBack.hidden = true;
            const fsSectionModeToggle = document.getElementById('chart-fs-section-mode-toggle');
            if (fsSectionModeToggle) fsSectionModeToggle.hidden = true;
            const fsLimitToggle = document.getElementById('chart-fs-limit-toggle');
            if (fsLimitToggle) fsLimitToggle.hidden = true;
            if (chartFsProgressBanner) {
                chartFsProgressBanner.hidden = true;
                if (chartFsProgressBannerHome && chartFsProgressBanner.parentElement !== chartFsProgressBannerHome) {
                    chartFsProgressBannerHome.appendChild(chartFsProgressBanner);
                }
            }
            if (chartFsToolbar) {
                chartFsToolbar.hidden = true;
                if (chartFsToolbarHome && chartFsToolbar.parentElement !== chartFsToolbarHome) {
                    chartFsToolbarHome.appendChild(chartFsToolbar);
                }
            }
            if (chartFsModal && chartFsModalHome && chartFsModal.parentElement !== chartFsModalHome) {
                chartFsModalHome.appendChild(chartFsModal);
            }
            if (floatingMenu && floatingMenuHome && floatingMenu.parentElement !== floatingMenuHome) {
                floatingMenuHome.insertBefore(
                    floatingMenu,
                    floatingMenuHomeNextSibling?.parentElement === floatingMenuHome
                        ? floatingMenuHomeNextSibling
                        : null
                );
            }
        };

        const resetChartToPageFilter = (chartId) => {
            const targetId = chartId || activeFullscreenChartId;
            const chart = getChartById(targetId);
            if (!chart) return;
            delete chartCustomFilterState[targetId];
            updateChartFsFilterBadge(false);

            const panel = chart.renderTo.closest('.report-panel');
            const headingSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
            if (isSingleChartInFullscreen(chart)) {
                chart.setTitle(null, { text: headingSubtitle }, false);
            }

            applyReportDatasetToChart(chart, targetId, report, 'default', 0);
        };

        /* Bind Modal & Fullscreen Toolbar Events & Local Storage Cache */
        const chartFilterMemoryCache = new Map();
        const callServerChartFilter = async (filterPayload) => {
            const cacheKey = 'kuk_cfs_' + JSON.stringify(filterPayload);
            if (chartFilterMemoryCache.has(cacheKey)) {
                return chartFilterMemoryCache.get(cacheKey);
            }
            try {
                const stored = sessionStorage.getItem(cacheKey);
                if (stored) {
                    const parsed = JSON.parse(stored);
                    chartFilterMemoryCache.set(cacheKey, parsed);
                    return parsed;
                }
            } catch (e) {}

            const wireEl = document.querySelector('.kuk-report')?.closest('[wire\\:id]') || document.querySelector('[wire\\:id]');
            const wireId = wireEl?.getAttribute('wire:id');
            let result = null;
            if (wireId && window.Livewire && typeof window.Livewire.find === 'function') {
                const component = window.Livewire.find(wireId);
                if (component && typeof component.call === 'function') {
                    result = await component.call('filterFullscreenChartData', filterPayload);
                }
            } else if (typeof @this?.filterFullscreenChartData === 'function') {
                result = await @this.filterFullscreenChartData(filterPayload);
            }

            if (result && typeof result === 'object') {
                chartFilterMemoryCache.set(cacheKey, result);
                try {
                    sessionStorage.setItem(cacheKey, JSON.stringify(result));
                } catch (e) {}
            }
            return result;
        };

        ['mousedown', 'pointerdown', 'touchstart'].forEach(evtName => {
            chartFsToolbar?.addEventListener(evtName, (e) => e.stopPropagation());
            chartFsModal?.addEventListener(evtName, (e) => e.stopPropagation());
        });

        document.getElementById('cfs-period')?.addEventListener('change', (e) => {
            const period = e.target.value;
            const isCustom = period === 'custom';
            const isCalendarPeriod = ['quarter', 'year'].includes(period);
            chartFsModal?.querySelectorAll('.cfs-date-wrap').forEach(el => {
                el.hidden = !isCustom;
            });
            chartFsModal?.querySelectorAll('.cfs-calendar-year-wrap').forEach(el => {
                el.hidden = !isCalendarPeriod;
            });
            chartFsModal?.querySelectorAll('.cfs-calendar-quarter-wrap').forEach(el => {
                el.hidden = period !== 'quarter';
            });
            if (!isCustom) {
                const startEl = document.getElementById('cfs-start-date');
                const endEl = document.getElementById('cfs-end-date');
                if (startEl) startEl.value = '';
                if (endEl) endEl.value = '';
            }
        });

        document.getElementById('cfs-program-search')?.addEventListener('input', (e) => {
            const q = String(e.target.value || '').toLowerCase().trim();
            chartFsModal?.querySelectorAll('[data-cfs-program-item]').forEach(item => {
                const text = item.getAttribute('data-cfs-program-item') || '';
                item.style.display = (!q || text.includes(q)) ? '' : 'none';
            });
        });

        const handleChartFsFilterAction = async (event) => {
            const openFilterBtn = event.target.closest('[data-chart-fs-open-filter]');
            if (openFilterBtn) {
                event.preventDefault();
                event.stopPropagation();
                hideFloatingMenu();
                openChartFilterModal(activeFullscreenChartId);
                return true;
            }

            const openMenuBtn = event.target.closest('[data-chart-fs-open-menu]');
            if (openMenuBtn) {
                event.preventDefault();
                event.stopPropagation();
                if (activeFullscreenChartId) {
                    openFloatingMenu(activeFullscreenChartId, openMenuBtn);
                }
                return true;
            }

            const exitFsBtn = event.target.closest('[data-chart-fs-exit]');
            if (exitFsBtn) {
                event.preventDefault();
                event.stopPropagation();
                const chart = getChartById(activeFullscreenChartId);
                if (chart?.fullscreen) {
                    try {
                        chart.fullscreen.close();
                    } catch (e) {}
                }
                const activeFsEl = document.fullscreenElement || document.webkitFullscreenElement;
                if (activeFsEl) {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    }
                }
                return true;
            }

            const closeFilterBtn = event.target.closest('[data-chart-fs-close-filter]');
            if (closeFilterBtn || (event.target === chartFsModal)) {
                event.preventDefault();
                event.stopPropagation();
                closeChartFilterModal();
                return true;
            }

            const selectAllBtn = event.target.closest('[data-cfs-select-all]');
            if (selectAllBtn && chartFsModal) {
                event.preventDefault();
                event.stopPropagation();
                const group = selectAllBtn.getAttribute('data-cfs-select-all');
                chartFsModal.querySelectorAll(`[data-cfs-check="${group}"]`).forEach(cb => {
                    if (cb.closest('label')?.style.display !== 'none') {
                        cb.checked = true;
                    }
                });
                return true;
            }

            const clearAllBtn = event.target.closest('[data-cfs-clear-all]');
            if (clearAllBtn && chartFsModal) {
                event.preventDefault();
                event.stopPropagation();
                const group = clearAllBtn.getAttribute('data-cfs-clear-all');
                chartFsModal.querySelectorAll(`[data-cfs-check="${group}"]`).forEach(cb => {
                    cb.checked = false;
                });
                return true;
            }

            const resetFilterBtn = event.target.closest('[data-chart-fs-reset-filter]');
            if (resetFilterBtn) {
                event.preventDefault();
                event.stopPropagation();
                resetChartToPageFilter(activeFullscreenChartId);
                populateChartFilterModal(pageDefaultFilters);
                closeChartFilterModal();
                return true;
            }

            const applyFilterBtn = event.target.closest('[data-chart-fs-apply-filter]');
            if (applyFilterBtn) {
                event.preventDefault();
                event.stopPropagation();
                const targetChartId = activeFullscreenChartId || (document.fullscreenElement?.classList?.contains('chart-area') ? document.fullscreenElement.id : null);
                const chart = getChartById(targetChartId);
                if (!chart || !targetChartId) {
                    closeChartFilterModal();
                    return true;
                }

                const selectedLevels = Array.from(chartFsModal.querySelectorAll('[data-cfs-check="levels"]:checked')).map(cb => String(cb.value));
                const selectedPrograms = Array.from(chartFsModal.querySelectorAll('[data-cfs-check="programs"]:checked')).map(cb => String(cb.value));
                const mode = document.getElementById('cfs-mode')?.value || 'all';
                const period = document.getElementById('cfs-period')?.value || 'all';
                const year = Number(document.getElementById('cfs-year')?.value || pageDefaultFilters.year);
                const quarter = Number(document.getElementById('cfs-quarter')?.value || pageDefaultFilters.quarter);
                const start_date = document.getElementById('cfs-start-date')?.value || '';
                const end_date = document.getElementById('cfs-end-date')?.value || '';
                const sort = document.getElementById('cfs-sort')?.value || 'default';
                const limit = Number(document.getElementById('cfs-limit')?.value || 0);

                const filterPayload = {
                    mode,
                    levels: selectedLevels,
                    programs: selectedPrograms,
                    period,
                    year,
                    quarter,
                    start_date,
                    end_date,
                    sort,
                    limit
                };

                const labelSpan = applyFilterBtn.querySelector('[data-chart-fs-apply-label]');
                const prevText = labelSpan ? labelSpan.textContent : 'Terapkan pada grafik';
                if (labelSpan) labelSpan.textContent = 'Memuat data...';
                applyFilterBtn.disabled = true;

                try {
                    let filteredReport = report;
                    const normArr = (arr) => [...(arr || [])].map(String).sort().join(',');
                    const serverFilterChanged = (
                        mode !== pageDefaultFilters.mode ||
                        period !== pageDefaultFilters.period ||
                        year !== pageDefaultFilters.year ||
                        quarter !== pageDefaultFilters.quarter ||
                        start_date !== pageDefaultFilters.start_date ||
                        end_date !== pageDefaultFilters.end_date ||
                        normArr(selectedLevels) !== normArr(pageDefaultFilters.levels) ||
                        normArr(selectedPrograms) !== normArr(pageDefaultFilters.programs)
                    );

                    if (serverFilterChanged) {
                        const remoteData = await callServerChartFilter(filterPayload);
                        if (remoteData && typeof remoteData === 'object') {
                            filteredReport = remoteData;
                        }
                    }

                    chartCustomFilterState[targetChartId] = filterPayload;
                    updateChartFsFilterBadge(serverFilterChanged || sort !== 'default' || limit > 0);

                    const panel = chart.renderTo.closest('.report-panel');
                    const baseSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
                    const activeSummaryParts = [];
                    if (mode !== 'all') activeSummaryParts.push(`Mode: ${mode === 'online' ? 'Online' : 'Onsite'}`);
                    if (period !== pageDefaultFilters.period || year !== pageDefaultFilters.year || quarter !== pageDefaultFilters.quarter || start_date || end_date) {
                        const quarterLabel = ['I', 'II', 'III', 'IV'][quarter - 1] || 'I';
                        const periodLabel = period === 'quarter'
                            ? `Triwulan ${quarterLabel} ${year}`
                            : (period === 'year' ? `Tahun ${year}` : period);
                        activeSummaryParts.push(`Periode: ${start_date || end_date ? `${start_date || '...'} s/d ${end_date || '...'}` : periodLabel}`);
                    }
                    if (selectedLevels.length > 0) activeSummaryParts.push(`${selectedLevels.length} level`);
                    if (selectedPrograms.length > 0) activeSummaryParts.push(`${selectedPrograms.length} program`);
                    if (sort !== 'default') activeSummaryParts.push(`Urutan: ${sort === 'desc' ? 'Tertinggi' : (sort === 'asc' ? 'Terendah' : 'A-Z')}`);
                    if (limit > 0) activeSummaryParts.push(`Top ${limit}`);

                    const nextSubtitle = activeSummaryParts.length > 0
                        ? `${baseSubtitle} · [Filter Grafik: ${activeSummaryParts.join(', ')}]`
                        : baseSubtitle;

                    chart.setTitle(null, { text: nextSubtitle }, false);
                    applyReportDatasetToChart(chart, targetChartId, filteredReport, sort, limit);
                    closeChartFilterModal();
                } catch (err) {
                    console.error('Gagal menerapkan filter grafik layar penuh:', err);
                } finally {
                    if (labelSpan) labelSpan.textContent = prevText;
                    applyFilterBtn.disabled = false;
                }
                return true;
            }

            return false;
        };

        chartFsToolbar?.addEventListener('click', (event) => {
            handleChartFsFilterAction(event);
        });

        chartFsModal?.addEventListener('click', (event) => {
            event.stopPropagation();
            handleChartFsFilterAction(event);
        });

        document.addEventListener('click', (event) => {
            handleChartFsFilterAction(event);
        });

        const renderCharts = () => {
            if (!window.Highcharts) return;

            discardDetachedChartRenders();

            const dark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
            const axisText = dark ? '#ffffff' : '#000000';
            const gridLine = dark ? '#263345' : '#e2e8f0';
            const axisLine = dark ? '#334155' : '#cbd5e1';
            const dataLabelText = dark ? '#ffffff' : '#000000';
            const palette = ['#4169e1', '#10b981', '#f59e0b', '#ef4444', '#7c3aed', '#06b6d4', '#84cc16', '#ec4899', '#64748b'];
            const prefersReducedMotion = window.matchMedia
                ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
                : false;
            const initialChartAnimation = prefersReducedMotion
                ? false
                : { duration: chartSeriesEntranceAnimationDuration };

            Highcharts.setOptions({
                lang: {
                    thousandsSep: '.',
                    decimalPoint: ',',
                    noData: 'Belum ada data',
                    viewFullscreen: 'Tampilkan layar penuh',
                    exitFullscreen: 'Sembunyikan layar penuh',
                    viewData:'Lihat data tabel',
                    hideData: 'Sembunyikan data tabel',
                    downloadCSV: 'Unduh CSV',
                    downloadXLS: 'Unduh Excel',
                    downloadPNG: 'Unduh gambar PNG',
                    downloadJPEG: 'Unduh gambar JPEG',
                    downloadPDF: 'Unduh dokumen PDF',
                    downloadSVG: 'Unduh vektor SVG',
                    printChart: 'Cetak grafik'
                },
                navigation: {
                    menuStyle: {
                        background: dark ? '#0b0f19' : '#ffffff',
                        border: dark ? '1px solid #334155' : '1px solid #cbd5e1',
                        padding: '6px',
                        borderRadius: '12px',
                        boxShadow: dark ? '0 16px 42px rgba(0, 0, 0, 0.75)' : '0 14px 34px rgba(15, 23, 42, 0.16)'
                    },
                    menuItemStyle: {
                        padding: '8px 12px',
                        color: dark ? '#ffffff' : '#000000',
                        background: 'transparent',
                        fontSize: '11.5px',
                        fontWeight: '600',
                        borderRadius: '8px',
                        cursor: 'pointer',
                        transition: 'background .12s ease'
                    },
                    menuItemHoverStyle: {
                        background: dark ? '#1e293b' : '#f1f5f9',
                        color: dark ? '#ffffff' : '#000000'
                    }
                },
                credits: { enabled: false },
                colors: palette,
                chart: {
                    animation: initialChartAnimation,
                    style: { fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif' }
                },
                title: { style: { fontSize: '14px', fontWeight: '800', color: dark ? '#ffffff' : '#000000' } },
                xAxis: {
                    labels: {
                        autoRotation: false,
                        rotation: 0
                    }
                },
                yAxis: {
                    labels: {
                        autoRotation: false,
                        rotation: 0
                    }
                },
                tooltip: {
                    useHTML: true,
                    borderRadius: 10,
                    shadow: false,
                    backgroundColor: dark ? '#0b0f19' : '#ffffff',
                    borderColor: dark ? '#334155' : '#cbd5e1',
                    borderWidth: 1,
                    style: {
                        fontSize: '11px',
                        color: dark ? '#ffffff' : '#000000'
                    }
                },
                plotOptions: {
                    bar: {
                        animation: initialChartAnimation,
                        borderWidth: 0
                    },
                    column: {
                        animation: initialChartAnimation,
                        borderWidth: 0
                    },
                    pie: {
                        animation: initialChartAnimation
                    },
                    series: {
                        animation: initialChartAnimation,
                        borderWidth: 0
                    }
                }
            });

            const menuItemsList = [
                'viewFullscreen',
                'printChart',
                'separator',
                'downloadPNG',
                'downloadJPEG',
                'downloadSVG',
                'downloadPDF',
                'separator',
                'downloadCSV',
                'downloadXLS',
                'viewData'
            ];

            const exp = {
                enabled: true,
                local: true,
                libURL: 'https://code.highcharts.com/{version}/lib/',
                filename: 'laporan-kuesioner-{{ $audience }}',
                menuItemDefinitions: {
                    viewFullscreen: {
                        textKey: 'viewFullscreen',
                        onclick: function() {
                            if (this.fullscreen) {
                                this.fullscreen.toggle();
                            }
                        }
                    },
                    viewData: {
                        textKey: 'viewData',
                        onclick: function() {
                            toggleTable(this, this.renderTo?.id);
                        }
                    },
                    downloadCSV: {
                        textKey: 'downloadCSV',
                        onclick: function() {
                            exportChartDataWithStyle(this, 'csv');
                        }
                    },
                    downloadXLS: {
                        textKey: 'downloadXLS',
                        onclick: function() {
                            exportChartDataWithStyle(this, 'xlsx');
                        }
                    },
                    downloadPDF: {
                        textKey: 'downloadPDF',
                        onclick: function() {
                            exportChartAsPdfTemplate(this, this.renderTo?.id, false);
                        }
                    },
                    printChart: {
                        textKey: 'printChart',
                        onclick: function() {
                            exportChartAsPdfTemplate(this, this.renderTo?.id, true);
                        }
                    }
                },
                buttons: {
                    contextButton: {
                        enabled: false,
                        align: 'right',
                        verticalAlign: 'top',
                        x: 0,
                        y: 0,
                        symbolStroke: axisText,
                        symbolSize: 13,
                        theme: {
                            fill: 'transparent',
                            stroke: 'none',
                            'stroke-width': 0,
                            r: 6
                        },
                        menuItems: menuItemsList
                    }
                }
            };

            const base = {
                exporting: exp,
                title: { text: null },
                credits: { enabled: false }
            };

            const xCat = (cats, extra = {}) => {
                const extraLabels = extra.labels || {};
                const mergedExtra = { ...extra };
                delete mergedExtra.labels;

                return {
                    categories: cats,
                    lineColor: axisLine,
                    tickLength: 0,
                    reserveSpace: true,
                    labels: {
                        align: 'right',
                        x: -14,
                        style: {
                            color: axisText,
                            fontSize: '9.5px',
                            fontWeight: '600',
                            textAlign: 'right',
                            lineHeight: '1.25'
                        },
                        useHTML: false,
                        step: 1,
                        allowOverlap: true,
                        reserveSpace: true,
                        overflow: 'allow',
                        autoRotation: false,
                        rotation: 0,
                        formatter: function() { return formatCatLabel(this.value, 28, 18, this); },
                        ...extraLabels,
                        useHTML: false,
                        align: extraLabels.align || 'right',
                        x: extraLabels.x ?? -14,
                        step: extraLabels.step ?? 1,
                        allowOverlap: extraLabels.allowOverlap ?? true,
                        reserveSpace: true,
                        overflow: 'allow',
                        autoRotation: false,
                        rotation: extraLabels.rotation ?? 0
                    },
                    ...mergedExtra
                };
            };

            const yVal = (extra = {}) => ({
                title: { text: null },
                min: 0,
                gridLineColor: gridLine,
                labels: { style: { color: axisText, fontSize: '10px', fontWeight: '600' } },
                ...extra
            });

            const legend = {
                itemStyle: { color: dark ? '#ffffff' : '#000000', fontSize: '10.5px', fontWeight: '700' },
                itemHoverStyle: { color: dark ? '#93c5fd' : '#2563eb' }
            };

            const make = (id, options, renderMode = null) => {
                const el = document.getElementById(id);
                if (!el) return;
                if (el.dataset.initialHeight === undefined) {
                    el.dataset.initialHeight = el.style.height || '';
                }
                const activeFsElement = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
                const wasAlreadyInFullscreen = Boolean(
                    activeFsElement === el ||
                    el.classList.contains('is-single-chart-fullscreen') ||
                    activeFullscreenChartId === id
                );
                if (renderMode === null && !wasAlreadyInFullscreen) {
                    deferChartUntilVisible(el, nextRenderMode => make(id, options, nextRenderMode));
                    return;
                }

                const existingChart = getChartById(id);
                const savedNormalWidth = existingChart?._savedNormalWidth || Math.round(el.getBoundingClientRect().width) || 0;
                const savedNormalHeight = existingChart?._savedNormalHeight || Math.round(el.getBoundingClientRect().height) || 0;

                if (
                    (floatingMenu && el.contains(floatingMenu)) ||
                    (chartFsToolbar && el.contains(chartFsToolbar)) ||
                    (chartFsModal && el.contains(chartFsModal))
                ) {
                    restoreFloatingControlsHome();
                }
                if (existingChart && typeof existingChart.destroy === 'function') {
                    existingChart._isClosingFullscreen = true;
                    try {
                        existingChart.destroy();
                    } catch (e) {}
                }
                if (!wasAlreadyInFullscreen) {
                    el.classList.remove('is-single-chart-fullscreen', 'highcharts-fullscreen-chart', 'has-fullscreen-data-table');
                    el.style.width = '';
                    el.style.minHeight = '';
                    el.style.maxHeight = '';
                    el.style.height = el.dataset.initialHeight;
                }

                const panel = el.closest('.report-panel');
                panel?.querySelectorAll('.highcharts-data-table').forEach(tableEl => tableEl.remove());
                const headingTitle = panel?.querySelector('.panel-heading h2')?.textContent?.trim() || 'Grafik Laporan';
                const headingSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
                const tableCaption = 'Tabel Data: ' + headingTitle;
                const hasHandledInitialAnimation = el.dataset.initialChartAnimationHandled === 'true';
                const seriesAnimation = renderMode === 'visible' && !hasHandledInitialAnimation && !prefersReducedMotion
                    ? initialChartAnimation
                    : false;

                const mergedChart = {
                    spacingTop: 12,
                    spacingRight: 14,
                    spacingBottom: 12,
                    spacingLeft: 8,
                    ...(options.chart || {}),
                    events: {
                        fullscreenOpen: function() {
                            const chart = this;
                            chart._isClosingFullscreen = false;
                            chart._fullscreenAnimationPending = true;
                            setChartSeriesEntranceVisibility(chart, false);
                            clearTimeout(chart._seriesEntranceAnimationTimer);
                            if (pendingExitedFullscreenChartId === el.id) {
                                pendingExitedFullscreenChartId = null;
                            }
                            chart._savedNormalWidth = chart.chartWidth || Math.round(el.getBoundingClientRect().width) || 0;
                            chart._savedNormalHeight = chart.chartHeight || Math.round(el.getBoundingClientRect().height) || 0;

                            const reportRoot = document.querySelector('.kuk-report');
                            if (reportRoot) {
                                savedReportScrollTop = reportRoot.scrollTop;
                            }
                            savedWindowScrollY = window.scrollY || 0;

                            activeFullscreenChartId = el.id;
                            if (floatingMenu && chart.renderTo && floatingMenu.parentElement !== chart.renderTo) {
                                chart.renderTo.append(floatingMenu);
                            }
                            if (chartFsToolbar && chart.renderTo) {
                                chart.renderTo.append(chartFsToolbar);
                                chartFsToolbar.hidden = false;
                                updateChartFsFilterBadge(Boolean(chartCustomFilterState[el.id]));
                                const fsDrilldownBack = document.getElementById('chart-fs-drilldown-back');
                                if (fsDrilldownBack) {
                                    fsDrilldownBack.hidden = (el.id !== 'rp-bd-execution_label' || window.execDrilldownState?.currentMode !== 'tuk');
                                }
                                if (typeof syncFullscreenLimitToggle === 'function') {
                                    syncFullscreenLimitToggle(chart, el.id);
                                }
                            }
                            if (chartFsProgressBanner && chart.renderTo && chartFsProgressBanner.parentElement !== chart.renderTo) {
                                chart.renderTo.append(chartFsProgressBanner);
                            }
                            if (chartFsModal && chart.renderTo) {
                                chart.renderTo.append(chartFsModal);
                            }
                            chart.reportAxisLabels = chart.xAxis.map(axis => ({ ...axis.options.labels }));
                            chart.xAxis.forEach(axis => {
                                axis.update({
                                    labels: {
                                        useHTML: false,
                                        step: axis.horiz && axis.categories
                                            ? Math.max(1, Math.ceil(axis.categories.length / Math.max(2, Math.floor(chart.chartWidth / 110))))
                                            : 1,
                                        style: {
                                            ...axis.options.labels.style,
                                            ...(!axis.horiz ? {
                                                width: chart.chartWidth < 900 ? '180px' : '280px',
                                                textOverflow: 'ellipsis'
                                            } : {})
                                        },
                                        formatter: function() {
                                            const value = String(this.value ?? '');
                                            const maxLength = this.axis.horiz ? 18 : (chart.chartWidth < 900 ? 28 : 44);

                                            return value.length > maxLength
                                                ? value.substring(0, maxLength - 1) + '…'
                                                : value;
                                        }
                                    }
                                }, false);
                            });

                            chart.update({
                                chart: {
                                    backgroundColor: dark ? '#070b12' : '#ffffff',
                                    ...getFullscreenChartSpacing()
                                },
                                title: {
                                    text: headingTitle,
                                    align: 'left',
                                    style: {
                                        fontSize: '18px',
                                        fontWeight: '800',
                                        color: dark ? '#ffffff' : '#000000',
                                        letterSpacing: '-0.02em',
                                        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                                    },
                                    margin: 16
                                },
                                subtitle: {
                                    text: headingSubtitle,
                                    align: 'left',
                                    style: {
                                        fontSize: '12px',
                                        color: dark ? '#ffffff' : '#000000',
                                        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                                    },
                                    margin: 24
                                },
                                exporting: {
                                    buttons: {
                                        contextButton: {
                                            enabled: false
                                        }
                                    },
                                    menuItemDefinitions: {
                                        viewFullscreen: {
                                            text: 'Sembunyikan layar penuh',
                                            onclick: function() {
                                                if (this.fullscreen) {
                                                    this.fullscreen.close();
                                                } else if (document.fullscreenElement) {
                                                    document.exitFullscreen();
                                                }
                                            }
                                        }
                                    }
                                }
                            }, false);

                            window.requestAnimationFrame(() => {
                                if (chart && chart.renderTo && chart.renderTo.isConnected) {
                                    syncChartFullscreenLayout(chart, el.id, false, false);
                                }
                            });

                            [50, 140].forEach(delay => {
                                setTimeout(() => {
                                    if (chart && chart.renderTo && chart.renderTo.isConnected && !chart._isClosingFullscreen) {
                                        syncChartFullscreenLayout(chart, el.id, false, false);
                                    }
                                }, delay);
                            });
                        },
                        fullscreenClose: function() {
                            const chart = this;
                            chart._isClosingFullscreen = true;
                            chart._fullscreenAnimationPending = false;
                            setChartSeriesEntranceVisibility(chart, false);
                            clearTimeout(chart._seriesEntranceAnimationTimer);
                            pendingExitedFullscreenChartId = el.id;

                            if (chart.fullscreen) {
                                chart.fullscreen.origWidth = chart._savedNormalWidth || undefined;
                                chart.fullscreen.origHeight = chart._savedNormalHeight || undefined;
                                chart.fullscreen.origWidthOption = undefined;
                                chart.fullscreen.origHeightOption = undefined;
                            }

                            restoreFloatingControlsHome();
                            if (activeFullscreenChartId === el.id) {
                                activeFullscreenChartId = null;
                            }

                            chart.update({
                                chart: {
                                    backgroundColor: 'transparent',
                                    width: null,
                                    height: null,
                                    spacingTop: 12,
                                    spacingRight: 14,
                                    spacingBottom: 12,
                                    spacingLeft: 8
                                },
                                title: { text: null },
                                subtitle: { text: null },
                                exporting: {
                                    buttons: {
                                        contextButton: {
                                            enabled: false
                                        }
                                    },
                                    menuItemDefinitions: {
                                        viewFullscreen: {
                                            text: 'Tampilkan layar penuh',
                                            onclick: function() {
                                                if (this.fullscreen) {
                                                    this.fullscreen.open();
                                                }
                                            }
                                        }
                                    }
                                }
                            }, false);

                            chart.xAxis.forEach((axis, index) => {
                                if (chart.reportAxisLabels?.[index]) {
                                    axis.update({ labels: chart.reportAxisLabels[index] }, false);
                                }
                            });

                            if (chartCustomFilterState[el.id]) {
                                delete chartCustomFilterState[el.id];
                                updateChartFsFilterBadge(false);
                                applyReportDatasetToChart(chart, el.id, report, 'default', 0);
                            }

                            syncChartFullscreenLayout(chart, el.id, false, true);
                            chart.redraw(false);

                            const restoreAfterExit = () => {
                                if (!chart || !chart.renderTo || !chart.renderTo.isConnected) return;
                                chart._isClosingFullscreen = false;
                                syncChartFullscreenLayout(chart, el.id, false, true);
                                const reportRoot = document.querySelector('.kuk-report');
                                const activeFs = document.fullscreenElement || document.webkitFullscreenElement;
                                if (reportRoot && activeFs === reportRoot) {
                                    reportRoot.scrollTop = savedReportScrollTop;
                                }
                            };

                            window.requestAnimationFrame(restoreAfterExit);
                            [40, 120, 240].forEach(delay => {
                                setTimeout(restoreAfterExit, delay);
                            });
                        },
                        ...(options.chart?.events || {})
                    }
                };

                const createdChart = Highcharts.chart(el, {
                    ...base,
                    ...options,
                    chart: mergedChart,
                    plotOptions: {
                        ...(options.plotOptions || {}),
                        series: {
                            ...(options.plotOptions?.series || {}),
                            animation: seriesAnimation
                        },
                        bar: {
                            ...(options.plotOptions?.bar || {}),
                            animation: seriesAnimation
                        },
                        column: {
                            ...(options.plotOptions?.column || {}),
                            animation: seriesAnimation
                        },
                        pie: {
                            ...(options.plotOptions?.pie || {}),
                            animation: seriesAnimation
                        }
                    },
                    exporting: {
                        ...exp,
                        tableCaption: tableCaption,
                        chartOptions: {
                            title: {
                                text: headingTitle,
                                align: 'left',
                                style: {
                                    fontSize: '16px',
                                    fontWeight: '750',
                                    color: dark ? '#ffffff' : '#000000'
                                }
                            },
                            subtitle: {
                                text: headingSubtitle,
                                align: 'left',
                                style: {
                                    fontSize: '11px',
                                    color: dark ? '#ffffff' : '#000000'
                                }
                            }
                        }
                    }
                });

                if (createdChart && !hasHandledInitialAnimation) {
                    el.dataset.initialChartAnimationHandled = 'true';
                }

                if (createdChart && pendingExitedFullscreenChartId === id) {
                    scheduleChartSeriesEntranceAnimation(createdChart, false);
                }

                if (wasAlreadyInFullscreen && createdChart) {
                    createdChart._isClosingFullscreen = false;
                    createdChart._fullscreenAnimationPending = true;
                    setChartSeriesEntranceVisibility(createdChart, false);
                    createdChart._savedNormalWidth = savedNormalWidth;
                    createdChart._savedNormalHeight = savedNormalHeight;
                    if (createdChart.fullscreen) {
                        createdChart.fullscreen.isOpen = true;
                    }
                    activeFullscreenChartId = el.id;

                    if (floatingMenu && createdChart.renderTo && floatingMenu.parentElement !== createdChart.renderTo) {
                        createdChart.renderTo.append(floatingMenu);
                    }
                    if (chartFsToolbar && createdChart.renderTo) {
                        createdChart.renderTo.append(chartFsToolbar);
                        chartFsToolbar.hidden = false;
                        updateChartFsFilterBadge(Boolean(chartCustomFilterState[el.id]));
                        if (typeof syncFullscreenLimitToggle === 'function') {
                            syncFullscreenLimitToggle(createdChart, el.id);
                        }
                    }
                    if (chartFsProgressBanner && createdChart.renderTo && chartFsProgressBanner.parentElement !== createdChart.renderTo) {
                        createdChart.renderTo.append(chartFsProgressBanner);
                    }
                    if (chartFsModal && createdChart.renderTo) {
                        createdChart.renderTo.append(chartFsModal);
                    }

                    createdChart.update({
                        chart: {
                            backgroundColor: dark ? '#070b12' : '#ffffff',
                            ...getFullscreenChartSpacing()
                        },
                        title: {
                            text: headingTitle,
                            align: 'left',
                            style: {
                                fontSize: '18px',
                                fontWeight: '800',
                                color: dark ? '#ffffff' : '#000000',
                                letterSpacing: '-0.02em',
                                fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                            },
                            margin: 16
                        },
                        subtitle: {
                            text: headingSubtitle,
                            align: 'left',
                            style: {
                                fontSize: '12px',
                                color: dark ? '#ffffff' : '#000000',
                                fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
                            },
                            margin: 24
                        }
                    }, false);

                    window.requestAnimationFrame(() => {
                        if (createdChart && createdChart.renderTo && createdChart.renderTo.isConnected) {
                            syncChartFullscreenLayout(createdChart, el.id, false, false);
                        }
                    });
                }
            };

            /* 1. Tren Perkembangan Pengisian */
            const trendLabelStep = Math.max(
                1,
                Math.ceil(report.trend.labels.length / Math.max(2, Math.floor((document.getElementById('rp-trend')?.clientWidth || 800) / 88)))
            );
            make('rp-trend', {
                chart: { type: 'areaspline', backgroundColor: 'transparent' },
                xAxis: xCat(report.trend.labels, {
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: false,
                        step: trendLabelStep,
                        autoRotation: false,
                        rotation: 0,
                        formatter: function() { return String(this.value || ''); }
                    }
                }),
                yAxis: yVal({ allowDecimals: false }),
                legend: { enabled: false },
                tooltip: {
                    shared: true,
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Respons masuk: <b>{point.y}</b> kuesioner</div>'
                },
                plotOptions: {
                    series: {
                        lineWidth: 3,
                        marker: { enabled: false, states: { hover: { enabled: true, radius: 5 } } },
                        fillOpacity: .12
                    }
                },
                series: [{
                    name: 'Respons',
                    data: report.trend.values,
                    color: '#4169e1',
                    fillColor: {
                        linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
                        stops: [[0, 'rgba(65,105,225,.25)'], [1, 'rgba(65,105,225,0.01)']]
                    }
                }]
            });

            /* 2. Panel Terpadu (3-in-1): Indeks & Rasio Respons per Bagian + Drilldown ke Butir & Indeks Terendah */
            window.sectionIndexState = window.sectionIndexState || {
                viewMode: 'pie', // 'pie' | 'bar' | 'lowest' | 'section_drilldown'
                lastSummaryMode: 'pie',
                activeSectionTitle: null
            };
            const sectionPiePalette = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#06b6d4', '#ec4899', '#84cc16'];
            const clusterMeta = report.section_grouping_meta || null;
            const isClusterGrouping = clusterMeta !== null;
            const sectionGroupNoun = isClusterGrouping ? 'kluster' : 'bagian';
            const formatClusterDistribution = (question) => (Array.isArray(question?.distribution) ? question.distribution : [])
                .map(d => question.kind === 'yes_no'
                    ? `${escapeHtml(String(d.label))}: <b>${Number(d.count) || 0}</b> (${Highcharts.numberFormat(Number(d.pct) || 0, 1, ',', '.')}%)`
                    : `${escapeHtml(String(d.label))}: <b>${Number(d.count) || 0}</b>`)
                .join(' · ');

            const buildUnifiedSectionItems = () => {
                const rawSections = Array.isArray(report.sections) ? report.sections : [];
                const totalAnswers = rawSections.reduce((sum, s) => sum + (Number(s.answer_count) || 0), 0);

                if (rawSections.length > 0) {
                    return rawSections.map((sec, idx) => {
                        const ansCount = Number(sec.answer_count) || 0;
                        const ansRatio = totalAnswers > 0 ? Math.round((ansCount / totalAnswers) * 1000) / 10 : 0;
                        const idxVal = sec.index !== null && sec.index !== undefined ? Number(sec.index) : null;
                        return {
                            title: String(sec.title || `Bagian ${idx + 1}`),
                            index: idxVal,
                            averageScore: sec.average_score ?? null,
                            yVal: idxVal !== null ? idxVal : ansCount,
                            answerCount: ansCount,
                            answerRatio: ansRatio,
                            questions: Array.isArray(sec.questions) ? sec.questions : [],
                            color: sectionPiePalette[idx % sectionPiePalette.length]
                        };
                    });
                }

                const labels = report.section_chart?.index_labels || [];
                const vals = report.section_chart?.index_values || [];
                const counts = report.section_chart?.count_values || [];
                const sumCounts = counts.reduce((a, b) => a + (Number(b) || 0), 0);

                return labels.map((lbl, idx) => {
                    const ansCount = Number(counts[idx]) || 0;
                    const ansRatio = sumCounts > 0 ? Math.round((ansCount / sumCounts) * 1000) / 10 : 0;
                    return {
                        title: String(lbl || `Bagian ${idx + 1}`),
                        index: Number(vals[idx]) || 0,
                        yVal: Number(vals[idx]) || 0,
                        answerCount: ansCount,
                        answerRatio: ansRatio,
                        questions: [],
                        color: sectionPiePalette[idx % sectionPiePalette.length]
                    };
                });
            };

            const renderUnifiedSectionPanel = (mode = 'pie', targetSectionTitle = null) => {
                const sectionItems = buildUnifiedSectionItems();
                if (!sectionItems.length) return;

                if (mode === 'pie' || mode === 'bar') {
                    window.sectionIndexState.lastSummaryMode = mode;
                }
                window.sectionIndexState.viewMode = mode;
                window.sectionIndexState.activeSectionTitle = targetSectionTitle;
                window.sectionIndexChartType = mode === 'pie' ? 'pie' : 'bar';

                const titleEl = document.getElementById('rp-sec-title');
                const subtitleEl = document.getElementById('rp-sec-subtitle');
                const crumbEl = document.getElementById('rp-sec-crumb');
                const crumbTextEl = document.getElementById('rp-sec-crumb-text');
                const backBtn = document.getElementById('rp-sec-back-btn');
                const toggleWrap = document.getElementById('rp-section-index-type-toggle');

                document.querySelectorAll('[data-section-view-mode]').forEach(btn => {
                    btn.classList.toggle('is-active', btn.dataset.sectionViewMode === mode);
                });

                // A. DRILLDOWN KE BUTIR PERTANYAAN DALAM SATU BAGIAN (DIURUTKAN DARI INDEKS TERENDAH)
                if (mode === 'section_drilldown' && targetSectionTitle) {
                    const secObj = sectionItems.find(s => s.title === targetSectionTitle) || sectionItems[0];
                    const questions = [...(secObj.questions || [])].sort((a, b) => {
                        if (isClusterGrouping) {
                            return (Number(a.number) || 0) - (Number(b.number) || 0);
                        }
                        const ia = a.index !== null && a.index !== undefined ? Number(a.index) : 999;
                        const ib = b.index !== null && b.index !== undefined ? Number(b.index) : 999;
                        return ia - ib;
                    });

                    if (titleEl) titleEl.textContent = secObj.title;
                    if (subtitleEl) {
                        subtitleEl.innerHTML = isClusterGrouping
                            ? `Rincian <strong>${questions.length} butir</strong> pada kluster ini sesuai urutan sheet ${escapeHtml(clusterMeta.sheet)} · ${escapeHtml(clusterMeta.cluster_metric.toLowerCase())} <strong>${Highcharts.numberFormat(Number(secObj.index) || 0, 1, ',', '.')}</strong> (${escapeHtml(clusterMeta.cluster_formula)}${secObj.averageScore !== null && secObj.averageScore !== undefined ? ` · rata-rata ${Highcharts.numberFormat(Number(secObj.averageScore) || 0, 2, ',', '.')}` : ''}) · <strong>${secObj.answerCount}</strong> jawaban`
                            : `Rincian <strong>${questions.length} butir</strong> pada aspek ini (diurutkan dari indeks terendah · total <strong>${secObj.answerCount}</strong> jawaban / <strong>${secObj.answerRatio}%</strong>)`;
                    }
                    if (crumbEl && crumbTextEl) {
                        crumbTextEl.textContent = secObj.title;
                        crumbEl.style.display = 'inline-flex';
                    }
                    if (backBtn) backBtn.style.display = 'inline-flex';
                    if (toggleWrap) toggleWrap.style.display = 'none';

                    const qLabels = questions.map(q => String(q.label || 'Pertanyaan'));
                    const qData = questions.map(q => {
                        const hasIdx = q.index !== null && q.index !== undefined;
                        const y = hasIdx ? Number(q.index) : (Number(q.answer_count) || 0);
                        let color = '#10b981';
                        if (hasIdx) {
                            if (y < 75) color = '#ef4444';
                            else if (y < 85) color = '#f59e0b';
                        } else {
                            color = '#4169e1';
                        }
                        return {
                            name: String(q.label || ''),
                            y,
                            hasIdx,
                            answerCount: Number(q.answer_count) || 0,
                            avgScore: q.average_score,
                            totalScore: q.total_score ?? null,
                            expectedAnswer: q.expected_answer ?? null,
                            kind: q.kind ?? null,
                            aspect: q.aspect ?? null,
                            distributionHtml: isClusterGrouping ? formatClusterDistribution(q) : '',
                            qType: q.type || 'Butir',
                            color
                        };
                    });

                    make('rp-section-index', {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(qLabels, {
                            labels: {
                                style: { color: axisText, fontSize: '9.5px', fontWeight: '600' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 32, 18, this); }
                            }
                        }),
                        yAxis: yVal({
                            max: qData.some(d => d.hasIdx) ? 100 : undefined,
                            labels: { style: { color: axisText, fontSize: '10px' } }
                        }),
                        legend: { enabled: false },
                        tooltip: {
                            useHTML: true,
                            formatter: function() {
                                const pt = this.point;
                                const metricLine = pt.hasIdx
                                    ? (pt.kind === 'yes_no'
                                        ? `Simpulan (% ${escapeHtml(String(pt.expectedAnswer || ''))}): <b style="color:#10b981">${Highcharts.numberFormat(pt.y, 1, ',', '.')}%</b>`
                                        : `Indeks butir: <b style="color:#10b981">${Highcharts.numberFormat(pt.y, 1, ',', '.')}</b> / 100`)
                                    : `Total jawaban: <b>${pt.answerCount}</b>`;
                                const excelLineStyle = `font-size:10.5px;color:${dark ? '#cbd5e1' : '#334155'}`;
                                let excelLines = '';
                                if (pt.kind === 'scale' && pt.distributionHtml) {
                                    excelLines = `<div style="margin-top:4px;${excelLineStyle}">Kuantitas per bobot · ${pt.distributionHtml}</div>` +
                                        `<div style="${excelLineStyle}">Total: <b>${Highcharts.numberFormat(Number(pt.totalScore) || 0, 0, ',', '.')}</b> · Rata-rata: <b>${Highcharts.numberFormat(Number(pt.avgScore) || 0, 2, ',', '.')}</b></div>`;
                                } else if (pt.kind === 'yes_no' && pt.distributionHtml) {
                                    excelLines = `<div style="margin-top:4px;${excelLineStyle}">Jumlah respon · ${pt.distributionHtml}</div>`;
                                }
                                const headerText = pt.aspect ? `${secObj.title} · ${pt.aspect}` : secObj.title;
                                return `<div style="font-size:10px;font-weight:700;color:#2563eb;text-transform:uppercase;margin-bottom:2px;">${escapeHtml(headerText)}</div>` +
                                    `<div style="font-weight:750;font-size:11.5px;margin-bottom:5px;max-width:360px;white-space:normal;line-height:1.4;color:${dark ? '#ffffff' : '#000000'}">${escapeHtml(pt.name)}</div>` +
                                    `<div style="font-size:11px;color:${dark ? '#f8fafc' : '#0f172a'}">${metricLine} · <b>${pt.answerCount}</b> respons</div>` +
                                    excelLines;
                            }
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 5,
                                maxPointWidth: 26,
                                dataLabels: {
                                    enabled: true,
                                    formatter: function() {
                                        return this.point.hasIdx
                                            ? `${Highcharts.numberFormat(this.y, 1, ',', '.')} (${this.point.answerCount} resp)`
                                            : `${this.y} resp`;
                                    },
                                    style: { fontSize: '9.5px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Indeks Butir', data: qData }]
                    });
                    return;
                }

                if (crumbEl) crumbEl.style.display = 'none';
                if (backBtn) backBtn.style.display = 'none';
                if (toggleWrap) toggleWrap.style.display = 'inline-flex';

                // B. MODE 10 BUTIR DENGAN INDEKS TERENDAH LINTAS BAGIAN
                if (mode === 'lowest') {
                    if (titleEl) titleEl.textContent = '10 Butir dengan indeks terendah';
                    if (subtitleEl) subtitleEl.textContent = 'Prioritas evaluasi lintas bagian (skala 0–100 · bukan nilai kelulusan)';

                    const lowLabels = report.lowest_questions?.labels || [];
                    const lowValues = report.lowest_questions?.values || [];

                    make('rp-section-index', {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(lowLabels, {
                            labels: {
                                style: { color: axisText, fontSize: '9.5px', fontWeight: '600' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 32, 18, this); }
                            }
                        }),
                        yAxis: yVal({ max: 100 }),
                        legend: { enabled: false },
                        tooltip: {
                            useHTML: true,
                            headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:380px;white-space:normal;word-break:break-word;line-height:1.45;color:' + (dark ? '#fca5a5' : '#b91c1c') + '">{point.key}</div>',
                            pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Indeks butir: <b style="color:' + (dark ? '#f87171' : '#dc2626') + '">{point.y:.1f}</b> / 100</div>'
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 5,
                                maxPointWidth: 24,
                                dataLabels: {
                                    enabled: true,
                                    format: '{y:.1f}',
                                    style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Indeks Terendah', data: lowValues, color: '#ef4444' }]
                    });
                    return;
                }

                // C. MODE UTAMA (PIE + RASIO ATAU BATANG): MENAMPILKAN INDEKS SEKALIGUS RASIO RESPONS PER ASPEK
                if (titleEl) titleEl.textContent = isClusterGrouping ? clusterMeta.title : 'Indeks & rasio respons tiap bagian';
                if (subtitleEl) subtitleEl.textContent = isClusterGrouping
                    ? clusterMeta.subtitle
                    : 'Klik bagian untuk drilldown ke rincian butir pertanyaan & indeks terendah pada aspek tersebut.';

                if (mode === 'pie') {
                    const pieData = sectionItems.map(item => ({
                        name: item.title,
                        y: item.yVal,
                        indexScore: item.index,
                        answerCount: item.answerCount,
                        answerRatio: item.answerRatio,
                        color: item.color
                    }));

                    make('rp-section-index', {
                        chart: { type: 'pie', backgroundColor: 'transparent' },
                        legend: {
                            enabled: true,
                            align: 'center',
                            verticalAlign: 'bottom',
                            layout: 'horizontal',
                            itemStyle: { color: dark ? '#e2e8f0' : '#1e293b', fontSize: '10px', fontWeight: '600' }
                        },
                        tooltip: {
                            useHTML: true,
                            formatter: function() {
                                const pt = this.point;
                                const idxLine = pt.indexScore !== null && pt.indexScore !== undefined
                                    ? `<div>${isClusterGrouping ? escapeHtml(clusterMeta.cluster_metric) : 'Indeks penilaian'}: <b style="color:#10b981">${Highcharts.numberFormat(pt.indexScore, 1, ',', '.')}</b> / 100</div>`
                                    : '';
                                return `<div style="font-weight:750;font-size:12px;margin-bottom:4px;max-width:320px;white-space:normal;color:${dark ? '#ffffff' : '#000000'}">${escapeHtml(pt.name)}</div>` +
                                    `<div style="font-size:11px;line-height:1.5;color:${dark ? '#f8fafc' : '#0f172a'}">` +
                                    idxLine +
                                    `<div>Volume & rasio aspek: <b>${pt.answerCount} jawaban</b> (${pt.answerRatio}%)</div>` +
                                    `<div style="margin-top:5px;padding-top:4px;border-top:1px dashed ${dark ? 'rgba(255,255,255,0.15)' : '#cbd5e1'};font-size:10px;font-weight:700;color:#2563eb;">👉 Klik untuk drilldown butir ${sectionGroupNoun} ini</div>` +
                                    `</div>`;
                            }
                        },
                        plotOptions: {
                            pie: {
                                cursor: 'pointer',
                                innerSize: '55%',
                                borderWidth: 2,
                                borderColor: dark ? '#0f172a' : '#ffffff',
                                showInLegend: true,
                                point: {
                                    events: {
                                        click: function() {
                                            if (this.name) {
                                                performSectionDrilldown(String(this.name));
                                            }
                                        }
                                    }
                                },
                                dataLabels: {
                                    enabled: true,
                                    distance: 14,
                                    formatter: function() {
                                        const pt = this.point;
                                        const shortName = String(pt.name || '').length > 18
                                            ? String(pt.name).substring(0, 17) + '…'
                                            : String(pt.name || '');
                                        const idxTxt = pt.indexScore !== null && pt.indexScore !== undefined
                                            ? Highcharts.numberFormat(pt.indexScore, 1, ',', '.')
                                            : `${pt.answerCount}`;
                                        return `<span style="font-weight:700">${escapeHtml(shortName)}</span>: <b>${idxTxt}</b> <span style="opacity:.75">(${pt.answerRatio}%)</span>`;
                                    },
                                    style: { fontSize: '9.5px', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Indeks & Rasio', data: pieData }]
                    });
                } else {
                    const barLabels = sectionItems.map(i => i.title);
                    const barData = sectionItems.map(item => ({
                        name: item.title,
                        y: item.yVal,
                        indexScore: item.index,
                        answerCount: item.answerCount,
                        answerRatio: item.answerRatio,
                        color: item.color
                    }));

                    make('rp-section-index', {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(barLabels, {
                            labels: {
                                style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 44, 20, this); }
                            }
                        }),
                        yAxis: yVal({
                            max: sectionItems.some(i => i.index !== null) ? 100 : undefined,
                            labels: { format: '{value}', style: { color: axisText, fontSize: '10px' } }
                        }),
                        legend: { enabled: false },
                        tooltip: {
                            useHTML: true,
                            formatter: function() {
                                const pt = this.point;
                                return `<div style="font-weight:750;font-size:12px;margin-bottom:4px;max-width:340px;white-space:normal;color:${dark ? '#ffffff' : '#000000'}">${escapeHtml(pt.name)}</div>` +
                                    `<div style="font-size:11px;line-height:1.5;color:${dark ? '#f8fafc' : '#0f172a'}">` +
                                    `<div>${isClusterGrouping ? escapeHtml(clusterMeta.cluster_metric) : 'Indeks penilaian'}: <b style="color:#10b981">${Highcharts.numberFormat(pt.y, 1, ',', '.')}</b> / 100</div>` +
                                    `<div>Volume & rasio aspek: <b>${pt.answerCount} jawaban</b> (${pt.answerRatio}%)</div>` +
                                    `<div style="margin-top:5px;padding-top:4px;border-top:1px dashed ${dark ? 'rgba(255,255,255,0.15)' : '#cbd5e1'};font-size:10px;font-weight:700;color:#2563eb;">👉 Klik untuk drilldown butir ${sectionGroupNoun} ini</div>` +
                                    `</div>`;
                            }
                        },
                        plotOptions: {
                            bar: {
                                cursor: 'pointer',
                                borderRadius: 6,
                                maxPointWidth: 32,
                                point: {
                                    events: {
                                        click: function() {
                                            if (this.name || this.category) {
                                                performSectionDrilldown(String(this.name || this.category));
                                            }
                                        }
                                    }
                                },
                                dataLabels: {
                                    enabled: true,
                                    formatter: function() {
                                        return `${Highcharts.numberFormat(this.y, 1, ',', '.')} (${this.point.answerCount} resp · ${this.point.answerRatio}%)`;
                                    },
                                    style: { fontSize: '9.5px', fontWeight: '750', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Indeks', data: barData }]
                    });
                }
            };

            const performSectionDrilldown = (targetSecTitle) => {
                const viewKey = `sec_drilldown:${targetSecTitle}`;
                const isWarm = visitedViews.has(viewKey);
                visitedViews.add(viewKey);

                showEagerLoadingProgress(
                    isWarm ? `⚡ Membuka rincian "${targetSecTitle}" (dari cache)...` : `Memuat rincian bagian "${targetSecTitle}"...`,
                    75
                );

                setTimeout(() => {
                    renderUnifiedSectionPanel('section_drilldown', targetSecTitle);
                    if (isWarm) {
                        flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                    }
                    showEagerLoadingProgress(isWarm ? '⚡ Rincian bagian siap' : '✓ Rincian bagian ditampilkan', 100);
                }, isWarm ? 20 : 45);
            };

            const performSectionBack = () => {
                const targetMode = window.sectionIndexState.lastSummaryMode || 'pie';
                const viewKey = `sec_summary:${targetMode}`;
                const isWarm = visitedViews.has(viewKey);
                visitedViews.add(viewKey);

                showEagerLoadingProgress(
                    isWarm ? '⚡ Kembali ke Semua Bagian (dari cache)...' : 'Kembali ke Semua Bagian...',
                    75
                );

                setTimeout(() => {
                    renderUnifiedSectionPanel(targetMode, null);
                    if (isWarm) {
                        flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                    }
                    showEagerLoadingProgress(isWarm ? '⚡ Semua Bagian siap' : '✓ Selesai ditampilkan', 100);
                }, isWarm ? 20 : 45);
            };

            const performSectionModeChange = (targetMode) => {
                const viewKey = `sec_summary:${targetMode}`;
                const isWarm = visitedViews.has(viewKey);
                visitedViews.add(viewKey);

                showEagerLoadingProgress(
                    isWarm ? '⚡ Menyiapkan tampilan bagian (dari cache)...' : 'Mengubah tampilan bagian...',
                    75
                );

                setTimeout(() => {
                    renderUnifiedSectionPanel(targetMode || 'pie', null);
                    if (isWarm) {
                        flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                    }
                    showEagerLoadingProgress('✓ Tampilan diperbarui', 100);
                }, isWarm ? 20 : 45);
            };

            window._performSectionBack = performSectionBack;
            window._performSectionModeChange = performSectionModeChange;

            visitedViews.add(`sec_summary:${window.sectionIndexState.viewMode || 'pie'}`);
            renderUnifiedSectionPanel(window.sectionIndexState.viewMode || 'pie', window.sectionIndexState.activeSectionTitle);

            document.querySelectorAll('[data-section-view-mode]').forEach(btn => {
                if (!btn._bound) {
                    btn._bound = true;
                    btn.addEventListener('click', () => {
                        if (typeof window._performSectionModeChange === 'function') {
                            window._performSectionModeChange(btn.dataset.sectionViewMode || 'pie');
                        }
                    });
                }
            });

            document.querySelectorAll('[data-fs-section-mode]').forEach(btn => {
                if (!btn._bound) {
                    btn._bound = true;
                    btn.addEventListener('click', () => {
                        if (typeof window._performSectionModeChange === 'function') {
                            window._performSectionModeChange(btn.dataset.fsSectionMode || 'pie');
                        }
                    });
                }
            });

            const secBackBtn = document.getElementById('rp-sec-back-btn');
            if (secBackBtn && !secBackBtn._bound) {
                secBackBtn._bound = true;
                secBackBtn.addEventListener('click', () => {
                    if (typeof window._performSectionBack === 'function') {
                        window._performSectionBack();
                    }
                });
            }

            /* 5. Stacked Percent Bars: Skala & Pilihan */
            const stacked = (id, data, colors) => make(id, {
                chart: { type: 'bar', backgroundColor: 'transparent' },
                xAxis: xCat(data.categories, {
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: true,
                        formatter: function() { return formatCatLabel(this.value, 46, 20, this); }
                    }
                }),
                yAxis: yVal({
                    max: 100,
                    labels: { format: '{value}%', style: { color: axisText, fontSize: '10px' } }
                }),
                legend: { ...legend },
                tooltip: {
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:6px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">{series.name}: <b>{point.y}</b> ({point.percentage:.1f}%)</div>'
                },
                plotOptions: {
                    bar: {
                        stacking: 'percent',
                        borderWidth: 0,
                        maxPointWidth: 26
                    }
                },
                colors: colors,
                series: data.series
            });

            const scaleLikertColors = ['#ef4444', '#f97316', '#eab308', '#3b82f6', '#10b981', '#7c3aed', '#06b6d4', '#ec4899', '#64748b'];
            stacked('rp-scale-stack', report.scale_stack, scaleLikertColors);
            stacked('rp-choice-stack', report.choice_stack, palette);

            /* 6. Breakdowns (Profil & Asal Responden) */
            window.execDrilldownState = {
                currentMode: 'pelaksana',
                activePelaksana: null,
                pelaksanaLimit: (report.breakdowns?.execution_label?.labels?.length ?? 0) > 10 ? 10 : 0,
                tukLimit: 10
            };

            const switchToExecutionDrilldown = (mode, targetPelaksana, isInstant = false) => {
                window.execDrilldownState.currentMode = mode;
                window.execDrilldownState.activePelaksana = targetPelaksana;

                const chart = getChartById('rp-bd-execution_label');
                const container = document.getElementById('rp-bd-execution_label');
                if (!chart) return;

                const titleEl = document.getElementById('rp-bd-exec-title');
                const subtitleEl = document.getElementById('rp-bd-exec-subtitle');
                const crumbEl = document.getElementById('rp-bd-exec-crumb');
                const crumbTextEl = document.getElementById('rp-bd-exec-crumb-text');
                const backBtn = document.getElementById('rp-bd-exec-back-btn');
                const limitPills = document.getElementById('rp-bd-exec-limit-pills');
                const pillAll = document.getElementById('rp-bd-exec-pill-all');
                const fsDrilldownBack = document.getElementById('chart-fs-drilldown-back');

                let labels = [];
                let values = [];
                let seriesColor = '#4169e1';
                let seriesName = 'Responden';

                if (mode === 'tuk') {
                    const lim = window.execDrilldownState.tukLimit ?? 10;
                    const cacheKey = `tuk:${targetPelaksana}:${lim === 10 ? '10' : 'all'}`;

                    let data = drilldownMemoryCache.get(cacheKey);
                    if (!data) {
                        const raw = report.execution_locations?.[targetPelaksana] || { labels: [], values: [], total: 0 };
                        const totalTuk = raw.labels?.length || 0;
                        data = {
                            labels: (lim > 0 && lim < totalTuk) ? raw.labels.slice(0, lim) : [...(raw.labels || [])],
                            values: (lim > 0 && lim < totalTuk) ? raw.values.slice(0, lim) : [...(raw.values || [])],
                            total: totalTuk,
                            totalRespondents: raw.total || 0
                        };
                        drilldownMemoryCache.set(cacheKey, data);
                    }

                    labels = data.labels || [];
                    values = data.values || [];
                    const totalTuk = data.total ?? labels.length;

                    if (lim > 0 && lim < totalTuk) {
                        if (titleEl) titleEl.textContent = 'Lokasi Pelaksanaan / TUK (' + lim + ' Terbesar)';
                        if (subtitleEl) {
                            subtitleEl.innerHTML = '<span class="text-slate-600 dark:text-slate-300">Menampilkan ' + lim + ' dari total ' + totalTuk + ' lokasi TUK untuk <strong>' + escapeHtml(targetPelaksana) + '</strong> (' + (data.totalRespondents || 0) + ' responden)</span>';
                        }
                    } else {
                        if (titleEl) titleEl.textContent = totalTuk > 10 ? 'Lokasi Pelaksanaan / TUK (Semua ' + totalTuk + ' Lokasi)' : 'Lokasi Pelaksanaan / TUK';
                        if (subtitleEl) {
                            subtitleEl.innerHTML = '<span class="text-slate-600 dark:text-slate-300">Menampilkan seluruh ' + totalTuk + ' lokasi TUK untuk <strong>' + escapeHtml(targetPelaksana) + '</strong> (' + (data.totalRespondents || 0) + ' responden)</span>';
                        }
                    }

                    seriesColor = '#059669';
                    seriesName = 'Responden TUK';

                    if (crumbEl && crumbTextEl) {
                        crumbTextEl.textContent = targetPelaksana;
                        crumbEl.style.display = 'inline-flex';
                    }
                    if (backBtn) backBtn.style.display = 'inline-flex';

                    if (limitPills) {
                        if (totalTuk > 10) {
                            limitPills.style.display = 'inline-flex';
                            if (pillAll) pillAll.textContent = 'Semua (' + totalTuk + ')';
                            document.querySelectorAll('[data-exec-limit]').forEach(b => {
                                const bLim = parseInt(b.dataset.execLimit, 10);
                                b.classList.toggle('is-active', (lim > 0 && bLim === 10) || (lim === 0 && bLim === 0));
                            });
                        } else {
                            limitPills.style.display = 'none';
                        }
                    }

                    if (fsDrilldownBack && isSingleChartInFullscreen(chart)) {
                        fsDrilldownBack.hidden = false;
                    }
                } else {
                    const total = (report.breakdowns?.execution_label?.labels?.length) || 0;
                    const lim = window.execDrilldownState.pelaksanaLimit ?? (total > 10 ? 10 : 0);
                    const cacheKey = `pelaksana:${lim === 10 ? '10' : 'all'}`;

                    let data = drilldownMemoryCache.get(cacheKey);
                    if (!data) {
                        const raw = report.breakdowns?.execution_label || { labels: [], values: [] };
                        data = {
                            labels: (lim > 0 && lim < total) ? raw.labels.slice(0, lim) : [...(raw.labels || [])],
                            values: (lim > 0 && lim < total) ? raw.values.slice(0, lim) : [...(raw.values || [])],
                            total: total
                        };
                        drilldownMemoryCache.set(cacheKey, data);
                    }

                    labels = data.labels || [];
                    values = data.values || [];

                    if (lim > 0 && lim < total) {
                        if (titleEl) titleEl.textContent = 'Pelaksana uji kompetensi (' + lim + ' Terbesar)';
                        if (subtitleEl) {
                            subtitleEl.textContent = 'Menampilkan ' + lim + ' dari total ' + total + ' pelaksana dengan responden terbanyak. Klik batang untuk rincian TUK.';
                        }
                    } else {
                        if (titleEl) titleEl.textContent = total > 10 ? 'Pelaksana uji kompetensi (Semua ' + total + ' Pelaksana)' : 'Pelaksana uji kompetensi';
                        if (subtitleEl) {
                            subtitleEl.textContent = 'Menampilkan seluruh ' + total + ' pelaksana. Klik batang untuk rincian TUK.';
                        }
                    }
                    seriesColor = '#4169e1';
                    seriesName = 'Responden';

                    if (crumbEl) crumbEl.style.display = 'none';
                    if (backBtn) backBtn.style.display = 'none';

                    if (limitPills) {
                        if (total > 10) {
                            limitPills.style.display = 'inline-flex';
                            if (pillAll) pillAll.textContent = 'Semua (' + total + ')';
                            document.querySelectorAll('[data-exec-limit]').forEach(b => {
                                const bLim = parseInt(b.dataset.execLimit, 10);
                                b.classList.toggle('is-active', (lim > 0 && bLim === 10) || (lim === 0 && bLim === 0));
                            });
                        } else {
                            limitPills.style.display = 'none';
                        }
                    }

                    if (fsDrilldownBack) fsDrilldownBack.hidden = true;
                }

                // High-performance rendering: optimize animation and height for thousands of items
                const isLargeDataset = labels.length > 25;
                const animOption = (isInstant || isLargeDataset) ? false : { duration: 180 };

                const formattedCategories = labels.length === 0
                    ? ['(Belum ada data lokasi tercatat)']
                    : labels;

                const seriesData = labels.length === 0
                    ? [{ y: 0, color: seriesColor }]
                    : values.map((v, i) => ({
                        name: String(labels[i] || ''),
                        y: typeof v === 'number' ? v : (Number(v) || 0),
                        color: seriesColor
                    }));

                // 1. Reset axis extremes from the drilldown view
                [chart.xAxis?.[0], chart.yAxis?.[0]].forEach(axis => {
                    if (axis) {
                        axis.userMin = undefined;
                        axis.userMax = undefined;
                        axis.setExtremes(null, null, false, false);
                    }
                });

                // 2. Replace categories and data, then redraw once as one transaction
                chart.xAxis[0]?.setCategories(formattedCategories, false);
                if (chart.series && chart.series[0]) {
                    chart.series[0].update({ name: seriesName, color: seriesColor }, false);
                    chart.series[0].setData(seriesData, false, false, true);
                } else {
                    chart.addSeries({ name: seriesName, color: seriesColor, data: seriesData }, false);
                }

                // 3. Restore a stable chart size; reflow measures the container's actual width
                const inFs = isSingleChartInFullscreen(chart);
                if (inFs) {
                    syncChartFullscreenLayout(chart, 'rp-bd-execution_label', false);
                } else {
                    const rowHeight = labels.length > 100 ? 26 : (labels.length > 40 ? 32 : 42);
                    const newHeight = Math.max(290, rowHeight * Math.max(labels.length, 1) + 80);
                    if (container) {
                        container.style.height = newHeight + 'px';
                    }
                    chart.setSize(undefined, newHeight, false);
                }
                chart.redraw(false);
                scheduleChartSeriesEntranceAnimation(chart, isSingleChartInFullscreen(chart));

                // 4. Reflow after the DOM has applied the restored height
                window.requestAnimationFrame(() => {
                    chart.reflow();
                    if (typeof syncFullscreenLimitToggle === 'function') {
                        syncFullscreenLimitToggle(chart, 'rp-bd-execution_label');
                    }
                    refreshRenderedDataTable(chart, 'rp-bd-execution_label');
                });
            };

            const performExecutionBack = () => {
                const lim = window.execDrilldownState.pelaksanaLimit ?? 10;
                const viewKey = `pelaksana:${lim === 10 ? '10' : 'all'}`;
                const isWarm = visitedViews.has(viewKey);
                visitedViews.add(viewKey);

                showEagerLoadingProgress(isWarm ? '⚡ Menyiapkan grafik Pelaksana (dari cache)...' : 'Kembali ke grafik Pelaksana...', 75);

                setTimeout(() => {
                    switchToExecutionDrilldown('pelaksana', null, isWarm);
                    if (isWarm) {
                        flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                    }
                    showEagerLoadingProgress(isWarm ? '⚡ Grafik Pelaksana siap' : '✓ Selesai ditampilkan', 100);
                }, isWarm ? 20 : 50);
            };

            window._performExecutionBack = performExecutionBack;

            const execBackBtn = document.getElementById('rp-bd-exec-back-btn');
            if (execBackBtn && !execBackBtn._bound) {
                execBackBtn._bound = true;
                execBackBtn.addEventListener('click', () => {
                    if (typeof window._performExecutionBack === 'function') {
                        window._performExecutionBack();
                    }
                });
            }

            const fsDrilldownBack = document.getElementById('chart-fs-drilldown-back');
            if (fsDrilldownBack && !fsDrilldownBack._bound) {
                fsDrilldownBack._bound = true;
                fsDrilldownBack.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const secCard = document.getElementById('rp-section-index')?.closest('.rp-card');
                    const isSecFs = activeFullscreenChartId === 'rp-section-index'
                        || Boolean(secCard && secCard.classList.contains('is-single-chart-fullscreen'));

                    if (isSecFs) {
                        if (typeof window._performSectionBack === 'function') {
                            window._performSectionBack();
                        }
                    } else if (typeof window._performExecutionBack === 'function') {
                        window._performExecutionBack();
                    }
                });
            }

            const handleExecLimitChange = (lim) => {
                const mode = window.execDrilldownState.currentMode;
                const target = window.execDrilldownState.activePelaksana;
                const viewKey = mode === 'tuk'
                    ? `tuk:${target}:${lim === 10 ? '10' : 'all'}`
                    : `pelaksana:${lim === 10 ? '10' : 'all'}`;

                const isWarm = visitedViews.has(viewKey);
                visitedViews.add(viewKey);

                const msg = isWarm
                    ? (lim === 0 ? '⚡ Menampilkan seluruh data (dari cache)...' : '⚡ Menampilkan Top 10 data (dari cache)...')
                    : (lim === 0 ? 'Memuat seluruh data (Eager Loading)...' : 'Menyiapkan Top 10 data...');

                showEagerLoadingProgress(msg, 75);

                setTimeout(() => {
                    if (mode === 'tuk') {
                        window.execDrilldownState.tukLimit = lim;
                        switchToExecutionDrilldown('tuk', target, isWarm);
                    } else {
                        window.execDrilldownState.pelaksanaLimit = lim;
                        switchToExecutionDrilldown('pelaksana', null, isWarm);
                    }
                    if (isWarm) {
                        flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                    }
                    showEagerLoadingProgress(lim === 0 ? '⚡ Seluruh data berhasil disajikan' : '✓ Top 10 data siap', 100);
                }, isWarm ? 20 : 50);
            };

            document.querySelectorAll('[data-exec-limit]').forEach(btn => {
                if (!btn._bound) {
                    btn._bound = true;
                    btn.addEventListener('click', () => {
                        const lim = parseInt(btn.dataset.execLimit, 10);
                        handleExecLimitChange(lim);
                    });
                }
            });

            document.querySelectorAll('[data-fs-limit]').forEach(btn => {
                if (!btn._bound) {
                    btn._bound = true;
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const lim = parseInt(btn.dataset.fsLimit, 10);
                        const activeId = activeFullscreenChartId || 'rp-bd-execution_label';
                        const chart = getChartById(activeId);

                        if (activeId === 'rp-bd-execution_label') {
                            handleExecLimitChange(lim);
                        } else if (chart) {
                            const viewKey = `${activeId}:${lim}`;
                            const isWarm = visitedViews.has(viewKey);
                            const currentSort = chartCustomFilterState[activeId]?.sort || 'default';
                            chartCustomFilterState[activeId] = {
                                ...(chartCustomFilterState[activeId] || {}),
                                limit: lim
                            };
                            visitedViews.add(viewKey);

                            const msg = isWarm
                                ? (lim === 0 ? '⚡ Menampilkan seluruh data (dari cache)...' : '⚡ Menampilkan Top 10 data (dari cache)...')
                                : (lim === 0 ? 'Memuat seluruh data grafik...' : 'Menampilkan Top 10 data...');

                            showEagerLoadingProgress(msg, 75);

                            setTimeout(() => {
                                applyReportDatasetToChart(chart, activeId, report, currentSort, lim);
                                syncChartFullscreenLayout(chart, activeId, false);
                                if (typeof syncFullscreenLimitToggle === 'function') {
                                    syncFullscreenLimitToggle(chart, activeId);
                                }
                                if (isWarm) {
                                    flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                                }
                                showEagerLoadingProgress(lim === 0 ? '⚡ Seluruh data berhasil dimuat' : '✓ Top 10 data siap', 100);
                            }, isWarm ? 20 : 50);
                        }
                    });
                }
            });

            const bdTypes = { age_group: 'pie', education: 'pie' };
            Object.entries(report.breakdowns).forEach(([key, data]) => {
                if (!data.labels.length) return;
                if (key === 'location' && (report.breakdowns.execution_label?.labels?.length ?? 0) > 0) return;

                const pairs = data.labels.map((label, i) => ({ name: label, y: data.values[i] }));
                if (bdTypes[key] === 'pie') {
                    make('rp-bd-' + key, {
                        chart: { type: 'pie', backgroundColor: 'transparent' },
                        tooltip: {
                            useHTML: true,
                            headerFormat: '',
                            pointFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:4px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.name}</div><div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden ({point.percentage:.1f}%)</div>'
                        },
                        plotOptions: {
                            pie: {
                                innerSize: '58%',
                                borderWidth: 0,
                                dataLabels: {
                                    enabled: true,
                                    format: '{point.name}: {point.percentage:.0f}%',
                                    style: { fontSize: '10px', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Responden', data: pairs }]
                    });
                } else if (key === 'execution_label') {
                    const total = data.labels.length;
                    const lim = window.execDrilldownState.pelaksanaLimit ?? (total > 10 ? 10 : 0);
                    const cachedPelaksana = drilldownMemoryCache.get('pelaksana:' + (lim === 10 ? '10' : 'all'));
                    const initLabels = cachedPelaksana ? cachedPelaksana.labels : (lim > 0 && lim < total ? data.labels.slice(0, lim) : data.labels);
                    const initValues = cachedPelaksana ? cachedPelaksana.values : (lim > 0 && lim < total ? data.values.slice(0, lim) : data.values);

                    make('rp-bd-' + key, {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(initLabels, {
                            lineColor: 'transparent',
                            labels: {
                                style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 40, 18, this); }
                            }
                        }),
                        yAxis: yVal({ allowDecimals: false }),
                        legend: { enabled: false },
                        tooltip: {
                            useHTML: true,
                            formatter: function() {
                                const mode = window.execDrilldownState?.currentMode || 'pelaksana';
                                const pt = this.point;
                                if (mode === 'pelaksana') {
                                    return '<div style="font-weight:750;font-size:12px;margin-bottom:4px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.4;color:' + (dark ? '#ffffff' : '#000000') + '">' + escapeHtml(pt.category || pt.name) + '</div>' +
                                        '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>' + pt.y + '</b> responden</div>' +
                                        '<div style="margin-top:7px;padding-top:5px;border-top:1px dashed ' + (dark ? 'rgba(255,255,255,0.15)' : '#e2e8f0') + ';font-size:10.5px;color:#2563eb;font-weight:700;display:flex;align-items:center;gap:4px;">' +
                                        '<span>👉 Klik batang untuk rincian TUK / lokasi</span></div>';
                                } else {
                                    return '<div style="font-size:10px;text-transform:uppercase;letter-spacing:.04em;font-weight:700;color:#059669;margin-bottom:2px;">TUK · ' + escapeHtml(window.execDrilldownState?.activePelaksana || '') + '</div>' +
                                        '<div style="font-weight:750;font-size:12px;margin-bottom:4px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.4;color:' + (dark ? '#ffffff' : '#000000') + '">' + escapeHtml(pt.category || pt.name) + '</div>' +
                                        '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>' + pt.y + '</b> responden</div>';
                                }
                            }
                        },
                        plotOptions: {
                            bar: {
                                cursor: 'pointer',
                                borderRadius: 5,
                                maxPointWidth: 30,
                                turboThreshold: 0,
                                cropThreshold: 1000,
                                dataLabels: {
                                    enabled: true,
                                    style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                                },
                                point: {
                                    events: {
                                        click: function() {
                                            if ((window.execDrilldownState?.currentMode || 'pelaksana') === 'pelaksana') {
                                                const clickedPelaksana = this.category;
                                                if (clickedPelaksana) {
                                                    const lim = window.execDrilldownState.tukLimit ?? 10;
                                                    const viewKey = `tuk:${clickedPelaksana}:${lim === 10 ? '10' : 'all'}`;
                                                    const isWarm = visitedViews.has(viewKey);
                                                    visitedViews.add(viewKey);

                                                    const msg = isWarm
                                                        ? '⚡ Menyiapkan detail TUK ' + clickedPelaksana + ' (dari cache)...'
                                                        : 'Memuat rincian TUK untuk ' + clickedPelaksana + ' (Eager Loading)...';

                                                    showEagerLoadingProgress(msg, 75);

                                                    setTimeout(() => {
                                                        switchToExecutionDrilldown('tuk', clickedPelaksana, isWarm);
                                                        if (isWarm) {
                                                            flashInstantCacheBadge('⚡ 0ms · Instan dari cache');
                                                        }
                                                        showEagerLoadingProgress('⚡ Detail lokasi TUK berhasil dimuat', 100);
                                                    }, isWarm ? 20 : 50);
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        },
                        series: [{ name: 'Responden', data: initValues, color: '#4169e1' }]
                    });
                } else {
                    make('rp-bd-' + key, {
                        chart: { type: 'bar', backgroundColor: 'transparent' },
                        xAxis: xCat(data.labels, {
                            lineColor: 'transparent',
                            labels: {
                                style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                                useHTML: true,
                                formatter: function() { return formatCatLabel(this.value, 40, 18, this); }
                            }
                        }),
                        yAxis: yVal({ allowDecimals: false }),
                        legend: { enabled: false },
                        tooltip: {
                            useHTML: true,
                            headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                            pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden</div>'
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 5,
                                maxPointWidth: 30,
                                dataLabels: {
                                    enabled: true,
                                    style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                                }
                            }
                        },
                        series: [{ name: 'Responden', data: data.values, color: '#4169e1' }]
                    });
                }
            });

            /* 7. Kehadiran vs Pengisian Kuesioner */
            const att = report.attendance;
            if (att.rows.length) {
                make('rp-attendance', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    xAxis: xCat(att.rows.map(r => r.name), {
                        labels: {
                            style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                            useHTML: true,
                            formatter: function() { return formatCatLabel(this.value, 42, 18, this); }
                        }
                    }),
                    yAxis: yVal({ allowDecimals: false }),
                    legend: { ...legend },
                    tooltip: {
                        shared: true,
                        useHTML: true,
                        headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:6px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                        pointFormat: '<div style="font-size:11px;padding:2px 0;color:' + (dark ? '#f8fafc' : '#0f172a') + ';"><span style="color:{series.color};font-weight:bold;">●</span> {series.name}: <b>{point.y}</b></div>'
                    },
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            maxPointWidth: 28,
                            pointPadding: .05,
                            groupPadding: .12,
                            dataLabels: {
                                enabled: true,
                                style: { fontSize: '9px', textOutline: 'none', color: dataLabelText }
                            }
                        }
                    },
                    series: [
                        { name: 'Terdaftar', data: att.rows.map(r => r.registered), color: '#94a3b8' },
                        { name: 'Hadir (lapor pengawas)', data: att.rows.map(r => r.present), color: '#4169e1' },
                        { name: 'Mengisi kuesioner peserta', data: att.rows.map(r => r.participant_responses), color: '#10b981' }
                    ]
                });
            }

            /* 8. Proporsi Kendala & Petugas Penanganan */
            make('rp-issue-ratio', {
                chart: { type: 'pie', backgroundColor: 'transparent' },
                tooltip: {
                    useHTML: true,
                    headerFormat: '',
                    pointFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:4px;color:' + (dark ? '#ffffff' : '#000000') + '">{point.name}</div><div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Jumlah: <b>{point.y}</b> responden ({point.percentage:.1f}%)</div>'
                },
                plotOptions: {
                    pie: {
                        innerSize: '60%',
                        borderWidth: 0,
                        dataLabels: {
                            enabled: true,
                            format: '{point.name}: {point.percentage:.1f}%',
                            style: { fontSize: '10px', textOutline: 'none', color: dataLabelText }
                        }
                    }
                },
                series: [{
                    name: 'Responden',
                    data: [
                        { name: 'Ada kendala', y: report.kpis.issues, color: '#ef4444' },
                        { name: 'Tanpa kendala', y: Math.max(0, report.kpis.responses - report.kpis.issues), color: '#10b981' }
                    ]
                }]
            });

            make('rp-issue-handlers', {
                chart: { type: 'bar', backgroundColor: 'transparent' },
                xAxis: xCat(report.issue_handlers.labels, {
                    lineColor: 'transparent',
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: true,
                        formatter: function() { return formatCatLabel(this.value, 40, 18, this); }
                    }
                }),
                yAxis: yVal({ allowDecimals: false }),
                legend: { enabled: false },
                tooltip: {
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Kendala ditangani: <b>{point.y}</b> kasus</div>'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 5,
                        maxPointWidth: 30,
                        dataLabels: {
                            enabled: true,
                            style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                        }
                    }
                },
                series: [{ name: 'Kendala', data: report.issue_handlers.values, color: '#f59e0b' }]
            });
        };

        /* Floating Dropdown Menu Controller for Chart Headers */
        ['mousedown', 'pointerdown', 'touchstart'].forEach(evtName => {
            floatingMenu?.addEventListener(evtName, (e) => e.stopPropagation());
        });

        const openFloatingMenu = (chartId, anchor = null) => {
            const chart = getChartById(chartId);
            if (!chart || !floatingMenu) return;

            if (!floatingMenu.hidden && currentActiveChartId === chartId) {
                hideFloatingMenu();
                return;
            }

            currentActiveChartId = chartId;

            const isFullscreen = isSingleChartInFullscreen(chart);
            const fullscreenText = floatingMenu.querySelector('[data-menu-text="fullscreen"]');
            if (fullscreenText) {
                fullscreenText.textContent = isFullscreen ? 'Sembunyikan layar penuh' : 'Tampilkan layar penuh';
            }
            const advFilterBtn = floatingMenu.querySelector('[data-menu-fullscreen-only]');
            if (advFilterBtn) {
                advFilterBtn.hidden = !isFullscreen;
            }
            const viewDataText = floatingMenu.querySelector('[data-menu-text="viewData"]');
            if (viewDataText) {
                viewDataText.textContent = isTableShowing(chart, chartId) ? 'Sembunyikan data tabel' : 'Lihat data tabel';
            }

            floatingMenu.hidden = false;
            const trigger = anchor
                || (isFullscreen ? chartFsToolbar?.querySelector('[data-chart-fs-open-menu]') : null)
                || chart.container.querySelector('.highcharts-contextbutton');
            const triggerRect = trigger?.getBoundingClientRect();
            if (!triggerRect) {
                hideFloatingMenu();
                return;
            }

            const menuWidth = floatingMenu.offsetWidth || 220;
            const menuHeight = floatingMenu.offsetHeight || 320;
            let top = triggerRect.bottom + 6;
            let left = triggerRect.right - menuWidth;

            if (left < 10) left = 10;
            if (left + menuWidth > window.innerWidth - 10) {
                left = window.innerWidth - menuWidth - 10;
            }
            if (top + menuHeight > window.innerHeight - 10) {
                top = Math.max(10, triggerRect.top - menuHeight - 6);
            }

            floatingMenu.style.top = `${top}px`;
            floatingMenu.style.left = `${left}px`;
        };

        document.addEventListener('click', event => {
            const btn = event.target.closest('[data-chart-menu]');
            if (btn) {
                event.stopPropagation();
                event.preventDefault();
                const chartId = btn.getAttribute('data-chart-menu');
                const chart = getChartById(chartId);
                if (!chart || !floatingMenu) return;

                openFloatingMenu(chartId, btn);
                return;
            }

            const actionBtn = event.target.closest('.chart-menu-item');
            if (actionBtn && floatingMenu && floatingMenu.contains(actionBtn)) {
                event.stopPropagation();
                event.preventDefault();
                const action = actionBtn.getAttribute('data-menu-action');
                const targetChartId = currentActiveChartId;
                const chart = getChartById(targetChartId);
                hideFloatingMenu();
                if (!chart) return;

                switch (action) {
                    case 'fullscreen':
                        if (chart.fullscreen) {
                            if (chart.fullscreen.isOpen || document.fullscreenElement === chart.renderTo) {
                                chart.fullscreen.close();
                            } else {
                                chart.fullscreen.open();
                            }
                        } else if (document.fullscreenElement) {
                            document.exitFullscreen();
                        }
                        break;
                    case 'advancedFilter':
                        openChartFilterModal(targetChartId);
                        break;
                    case 'print':
                        exportChartAsPdfTemplate(chart, targetChartId, true);
                        break;
                    case 'png':
                        chart.exportChart({ type: 'image/png' });
                        break;
                    case 'jpeg':
                        chart.exportChart({ type: 'image/jpeg' });
                        break;
                    case 'pdf':
                        exportChartAsPdfTemplate(chart, targetChartId, false);
                        break;
                    case 'svg':
                        chart.exportChart({ type: 'image/svg+xml' });
                        break;
                    case 'csv':
                        exportChartDataWithStyle(chart, 'csv', targetChartId);
                        break;
                    case 'xls':
                        exportChartDataWithStyle(chart, 'xlsx', targetChartId);
                        break;
                    case 'viewData':
                        toggleTable(chart, targetChartId);
                        break;
                }
                return;
            }

            if (floatingMenu && !floatingMenu.hidden) {
                hideFloatingMenu();
            }
        });

        window.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                hideFloatingMenu();
                closeChartFilterModal();
            }
        });
        window.addEventListener('scroll', () => {
            if (floatingMenu && !floatingMenu.hidden) hideFloatingMenu();
        }, { passive: true });

        /* Date Filter Interaction */
        const filterForm = document.querySelector('.report-filters');
        if (filterForm && !filterForm.dataset.dateBehaviorBound) {
            filterForm.dataset.dateBehaviorBound = '1';
            const periodSelect = filterForm.querySelector('select[name=period]');
            const startInput = filterForm.querySelector('input[name=start_date]');
            const endInput = filterForm.querySelector('input[name=end_date]');
            const dateFields = filterForm.querySelectorAll('.date-field');
            const yearField = filterForm.querySelector('.calendar-year-field');
            const quarterField = filterForm.querySelector('.calendar-quarter-field');
            const yearInput = filterForm.querySelector('input[name=year]');
            const quarterSelect = filterForm.querySelector('select[name=quarter]');
            const updatePeriodFields = () => {
                const selectedPeriod = periodSelect?.value || 'all';
                const custom = selectedPeriod === 'custom';
                const calendarPeriod = ['quarter', 'year'].includes(selectedPeriod);

                dateFields.forEach(field => { field.hidden = !custom; });
                if (yearField) yearField.hidden = !calendarPeriod;
                if (quarterField) quarterField.hidden = selectedPeriod !== 'quarter';
                if (yearInput) yearInput.disabled = !calendarPeriod;
                if (quarterSelect) quarterSelect.disabled = selectedPeriod !== 'quarter';

                if (!custom) {
                    if (startInput) startInput.value = '';
                    if (endInput) endInput.value = '';
                }
            };

            periodSelect?.addEventListener('change', updatePeriodFields);
            updatePeriodFields();
        }

        /* Chart Reflow & Layout Helpers */
        let reflowTimer = null;

        const getWidthBucket = (w) => {
            if (w < 430) return 'xs';
            if (w < 500) return 'sm';
            if (w < 560) return 'md';
            return 'lg';
        };

        const reflowSingleChart = (chart, rect, forceRedraw = false) => {
            if (!chart || !chart.renderTo || !chart.renderTo.isConnected || typeof chart.reflow !== 'function') {
                return;
            }
            if (isSingleChartInFullscreen(chart)) {
                syncChartFullscreenLayout(chart, chart.renderTo.id, false);
                return;
            }

            const box = rect || chart.renderTo.getBoundingClientRect();
            if (box.width <= 0 || box.height <= 0) return;

            const chartWidth = Math.round(box.width);
            const chartHeight = Math.round(box.height);
            const sizeChanged = Math.abs((chart.chartWidth || 0) - chartWidth) >= 2
                || Math.abs((chart.chartHeight || 0) - chartHeight) >= 2;
            const bucket = getWidthBucket(chartWidth);
            const bucketChanged = chart._lastLabelBucket !== bucket;
            chart._lastLabelBucket = bucket;

            if (!sizeChanged && !bucketChanged && !forceRedraw) {
                return;
            }

            if (sizeChanged) {
                chart.setSize(chartWidth, chartHeight, false);
            } else if (forceRedraw) {
                chart.reflow();
            }

            if (chart.renderTo.id === 'rp-trend' && chart.xAxis?.[0]) {
                const step = Math.max(1, Math.ceil(
                    report.trend.labels.length / Math.max(2, Math.floor(chartWidth / 88))
                ));
                if (chart.xAxis[0].options.labels.step !== step) {
                    chart.xAxis[0].update({ labels: { step } }, false);
                }
            }

            if (chart.inverted && chart.xAxis?.[0] && (sizeChanged || bucketChanged || forceRedraw)) {
                chart.xAxis[0].isDirty = true;
                chart.redraw(false);
            } else if (forceRedraw) {
                chart.redraw(false);
            }
        };

        const performReflow = (forceRedraw = false) => {
            window.requestAnimationFrame(() => {
                if (!window.Highcharts || !window.Highcharts.charts) return;

                const measuredQueue = [];
                window.Highcharts.charts.forEach(chart => {
                    if (!chart || !chart.renderTo || !chart.renderTo.isConnected) return;
                    const rect = chart.renderTo.getBoundingClientRect();
                    if (rect.width <= 0 || rect.height <= 0) return;
                    measuredQueue.push({ chart, rect });
                });

                measuredQueue.forEach(({ chart, rect }) => {
                    reflowSingleChart(chart, rect, forceRedraw);
                });

                schedulePendingExitedChartAnimation();
            });
        };

        const scheduleReflow = (delay = 32, forceRedraw = false) => {
            clearTimeout(reflowTimer);
            reflowTimer = setTimeout(() => {
                performReflow(forceRedraw);
            }, delay);
        };

        /* Report Page Fullscreen Handlers */
        let reportResizeObserver = null;
        let lastObservedReportWidth = 0;

        const setupReportFullscreen = () => {
            const button = document.querySelector('[data-report-fullscreen]');
            if (button) button.hidden = !document.fullscreenEnabled;

            const reportRoot = document.querySelector('.kuk-report');
            if (window.ResizeObserver && reportRoot) {
                if (reportResizeObserver) {
                    reportResizeObserver.disconnect();
                }
                lastObservedReportWidth = Math.round(reportRoot.getBoundingClientRect().width);
                reportResizeObserver = new ResizeObserver(entries => {
                    for (const entry of entries) {
                        const newWidth = Math.round(entry.contentRect.width);
                        if (newWidth > 0 && Math.abs(newWidth - lastObservedReportWidth) >= 3) {
                            lastObservedReportWidth = newWidth;
                            scheduleReflow(24, false);
                            break;
                        }
                    }
                });
                reportResizeObserver.observe(reportRoot);
            }
        };
        setupReportFullscreen();

        document.addEventListener('click', async event => {
            const button = event.target.closest('[data-report-fullscreen]');
            if (!button) return;
            const reportRoot = button.closest('.kuk-report');
            const status = reportRoot?.querySelector('[data-report-fullscreen-status]');
            if (!reportRoot) return;
            if (status) {
                status.hidden = true;
                status.textContent = '';
            }
            try {
                const isFullscreenActive = Boolean(
                    document.fullscreenElement ||
                    document.webkitFullscreenElement ||
                    document.mozFullScreenElement ||
                    document.msFullscreenElement
                );
                if (isFullscreenActive) {
                    if (document.exitFullscreen) {
                        await document.exitFullscreen();
                    } else if (document.webkitExitFullscreen) {
                        await document.webkitExitFullscreen();
                    } else if (document.mozCancelFullScreen) {
                        await document.mozCancelFullScreen();
                    } else if (document.msExitFullscreen) {
                        await document.msExitFullscreen();
                    }
                } else {
                    if (reportRoot.requestFullscreen) {
                        await reportRoot.requestFullscreen();
                    } else if (reportRoot.webkitRequestFullscreen) {
                        await reportRoot.webkitRequestFullscreen();
                    } else if (reportRoot.mozRequestFullScreen) {
                        await reportRoot.mozRequestFullScreen();
                    } else if (reportRoot.msRequestFullscreen) {
                        await reportRoot.msRequestFullscreen();
                    }
                }
            } catch (error) {
                if (status) {
                    status.hidden = false;
                    status.textContent = 'Mode layar penuh tidak dapat dibuka. Coba gunakan browser lain.';
                }
                console.error('Tidak dapat membuka laporan dalam mode layar penuh.', error);
            }
        });

        let wasSingleChartFullscreen = false;

        const handleFullscreenChange = () => {
            const activeFsElement = (
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.mozFullScreenElement ||
                document.msFullscreenElement
            );
            const isFullscreen = Boolean(activeFsElement);
            const isSingleChartFullscreen = Boolean(activeFsElement && activeFsElement.classList && activeFsElement.classList.contains('chart-area'));
            const exitedSingleChartFullscreen = !isSingleChartFullscreen && wasSingleChartFullscreen;
            wasSingleChartFullscreen = isSingleChartFullscreen;

            document.querySelectorAll('[data-report-fullscreen]').forEach(btn => {
                btn.setAttribute('aria-pressed', String(isFullscreen && !isSingleChartFullscreen));
                const textSpan = btn.querySelector('span');
                if (textSpan) {
                    textSpan.textContent = (isFullscreen && !isSingleChartFullscreen) ? 'Sembunyikan layar penuh' : 'Tampilkan layar penuh';
                }
                if (isFullscreen && !isSingleChartFullscreen) {
                    btn.classList.add('is-fullscreen');
                } else {
                    btn.classList.remove('is-fullscreen');
                }
            });

            if (exitedSingleChartFullscreen) {
                const reportRoot = document.querySelector('.kuk-report');
                restoreFloatingControlsHome();
                chartCustomFilterState = {};
                updateChartFsFilterBadge(false);

                const restoreScrollPosition = () => {
                    if (reportRoot && activeFsElement === reportRoot) {
                        reportRoot.scrollTop = savedReportScrollTop;
                    } else if (!activeFsElement && savedWindowScrollY > 0) {
                        window.scrollTo(0, savedWindowScrollY);
                    }
                };

                window.requestAnimationFrame(() => {
                    renderCharts();
                    restoreScrollPosition();
                    performReflow(true);
                    schedulePendingExitedChartAnimation();
                });
                [50, 150, 280].forEach(delay => {
                    setTimeout(() => {
                        restoreScrollPosition();
                        performReflow(true);
                        schedulePendingExitedChartAnimation();
                    }, delay);
                });
            } else if (!isSingleChartFullscreen) {
                restoreFloatingControlsHome();
                window.requestAnimationFrame(() => {
                    renderCharts();
                    performReflow(true);
                });
                [60, 180, 340].forEach(delay => {
                    setTimeout(() => {
                        performReflow(true);
                    }, delay);
                });
            }

            if (isSingleChartFullscreen) {
                const activeChart = window.Highcharts?.charts?.find(chart => chart?.renderTo === activeFsElement);
                if (activeChart) {
                    const syncActiveFullscreenChart = () => {
                        if (isSingleChartInFullscreen(activeChart)) {
                            syncChartFullscreenLayout(activeChart, activeChart.renderTo.id, false);
                        }
                    };

                    window.requestAnimationFrame(syncActiveFullscreenChart);
                    setTimeout(syncActiveFullscreenChart, 80);
                }
            }
        };

        ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(evt => {
            document.addEventListener(evt, handleFullscreenChange);
        });

        /* Reflow after the native sidebar finishes its width transition. */
        const sidebarEl = document.querySelector('.fi-sidebar');
        sidebarEl?.addEventListener('transitionend', event => {
            if (event.target === sidebarEl && event.propertyName === 'width') {
                scheduleReflow(24, false);
            }
        });

        if (window.MutationObserver) {
            const rootLayoutObserver = new MutationObserver(() => {
                scheduleReflow(24, false);
            });
            rootLayoutObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-enc-layout', 'data-enc-content']
            });
        }

        window.addEventListener('resize', () => {
            scheduleReflow(80, false);
        }, { passive: true });

        window.addEventListener('enc-sidebar-toggled', () => {
            scheduleReflow(16, false);
        });

        window.addEventListener('enc-preference-updated', () => {
            scheduleReflow(24, false);
        });

        const startChartsAndReflow = () => {
            renderCharts();
            scheduleReflow(40, false);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startChartsAndReflow, { once: true });
        } else {
            startChartsAndReflow();
        }

        window.addEventListener('load', () => {
            scheduleReflow(40, false);
        }, { once: true });

        document.addEventListener('livewire:navigated', () => {
            setupReportFullscreen();
            startChartsAndReflow();
        });
    })();
</script>

