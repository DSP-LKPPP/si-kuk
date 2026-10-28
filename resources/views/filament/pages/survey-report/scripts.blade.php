<script>
    (() => {
        const report = @json($report);
        const pageDefaultFilters = {
            mode: @js($mode),
            levels: @js(array_values(array_map('strval', $levelIds))),
            programs: @js(array_values(array_map('strval', $programIds))),
            period: @js($period),
            start_date: @js($startDate ?? ''),
            end_date: @js($endDate ?? ''),
            sort: 'default',
            limit: 0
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

        const formatCatLabel = (val, maxDesktop = 44, maxMobile = 20, axisCtx = null) => {
            if (val === null || val === undefined || val === '') return '';
            const text = String(val);
            const isMobile = window.innerWidth < 640;
            const activeFsElement = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
            const isChartFullscreen = Boolean(activeFsElement && activeFsElement.classList && activeFsElement.classList.contains('chart-area'));

            const chartObj = axisCtx?.chart || null;
            const containerWidth = Math.round(
                chartObj?.chartWidth
                || chartObj?.renderTo?.getBoundingClientRect?.().width
                || chartObj?.renderTo?.clientWidth
                || 0
            );

            let maxLen = maxDesktop;
            let maxW = '220px';

            if (isMobile) {
                maxLen = maxMobile;
                maxW = '120px';
            } else if (isChartFullscreen) {
                maxLen = Math.max(maxDesktop, 64);
                maxW = '420px';
            } else if (containerWidth > 0 && containerWidth < 560) {
                maxLen = containerWidth < 430 ? 22 : (containerWidth < 500 ? 26 : 30);
                maxW = Math.max(115, Math.min(185, Math.floor(containerWidth * 0.36))) + 'px';
            } else if (containerWidth >= 560) {
                maxW = Math.max(160, Math.min(240, Math.floor(containerWidth * 0.36))) + 'px';
            }

            const escapedFull = escapeHtml(text);
            const isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
            const catColor = isDark ? '#ffffff' : '#000000';
            if (text.length <= maxLen) {
                return `<span class="chart-axis-cat" style="color:${catColor};font-weight:600;display:inline-block;max-width:${maxW};overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;" title="${escapedFull}">${escapedFull}</span>`;
            }
            const disp = text.substring(0, maxLen - 1) + '…';
            return `<span class="chart-axis-cat is-cut" title="${escapedFull}" style="color:${catColor};font-weight:600;cursor:help;display:inline-block;max-width:${maxW};overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;">${escapeHtml(disp)}</span>`;
        };

        let savedReportScrollTop = 0;
        let savedWindowScrollY = 0;
        let lastExitedSingleChartId = null;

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

        const refreshRenderedDataTable = (chart, chartId = null) => {
            const table = getTableElement(chart, chartId);
            if (table && table.style.display !== 'none' && !table.hidden && typeof chart?.getTable === 'function') {
                try {
                    table.innerHTML = chart.getTable();
                } catch (e) {}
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
                    const targetWidth = Math.max(360, Math.round(renderEl.clientWidth || rect.width || window.innerWidth || 1024));
                    const targetHeight = Math.max(420, Math.round((window.innerHeight || rect.height || 760) * 0.62));
                    chart.setSize(targetWidth, targetHeight, false);
                    chart.redraw(false);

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
                    const targetWidth = Math.max(360, Math.round(renderEl.clientWidth || rect.width || window.innerWidth || 1024));
                    const targetHeight = Math.max(360, Math.round(window.innerHeight || rect.height || 760));
                    chart.setSize(targetWidth, targetHeight, false);
                    chart.redraw(false);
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
        const chartFsFilterBadge = document.getElementById('chart-fs-filter-badge');
        const chartFsFilterBtn = chartFsToolbar?.querySelector('[data-chart-fs-open-filter]');
        const chartFsModal = document.getElementById('chart-fs-filter-modal');
        const chartFsModalHome = chartFsModal?.parentElement;
        let activeFullscreenChartId = null;
        let chartCustomFilterState = {};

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

            if (chartId === 'rp-trend') {
                const { labels, values } = applySortAndLimitPairs(dataset.trend.labels, dataset.trend.values, sort, limit);
                chart.xAxis[0]?.setCategories(labels, false);
                chart.series[0]?.setData(values, false);
            } else if (chartId === 'rp-section-index') {
                const { labels, values } = applySortAndLimitPairs(dataset.section_chart.index_labels, dataset.section_chart.index_values, sort, limit);
                const sectionIndexData = values.map(val => {
                    let color = '#10b981';
                    if (val < 70) color = '#f59e0b';
                    else if (val < 80) color = '#4169e1';
                    return { y: val, color };
                });
                chart.xAxis[0]?.setCategories(labels, false);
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
                const bd = dataset.breakdowns?.[key] || { labels: [], values: [] };
                const { labels, values } = applySortAndLimitPairs(bd.labels, bd.values, sort, limit);
                if (key === 'age_group' || key === 'education') {
                    const pairs = labels.map((label, idx) => ({ name: label, y: values[idx] }));
                    chart.series[0]?.setData(pairs, false);
                } else {
                    chart.xAxis[0]?.setCategories(labels, false);
                    chart.series[0]?.setData(values, false);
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

            chart.redraw(true);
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
            const startEl = document.getElementById('cfs-start-date');
            const endEl = document.getElementById('cfs-end-date');
            const sortEl = document.getElementById('cfs-sort');
            const limitEl = document.getElementById('cfs-limit');

            if (modeEl) modeEl.value = current.mode || 'all';
            if (periodEl) periodEl.value = current.period || 'all';
            if (startEl) startEl.value = current.start_date || '';
            if (endEl) endEl.value = current.end_date || '';
            if (sortEl) sortEl.value = current.sort || 'default';
            if (limitEl) limitEl.value = String(current.limit || 0);

            const isCustomDate = (periodEl?.value === 'custom') || Boolean(current.start_date || current.end_date);
            chartFsModal.querySelectorAll('.cfs-date-wrap').forEach(el => {
                el.hidden = !isCustomDate;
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

        /* Bind Modal & Fullscreen Toolbar Events */
        const callServerChartFilter = async (filterPayload) => {
            const wireEl = document.querySelector('.kuk-report')?.closest('[wire\\:id]') || document.querySelector('[wire\\:id]');
            const wireId = wireEl?.getAttribute('wire:id');
            if (wireId && window.Livewire && typeof window.Livewire.find === 'function') {
                const component = window.Livewire.find(wireId);
                if (component && typeof component.call === 'function') {
                    return await component.call('filterFullscreenChartData', filterPayload);
                }
            }
            if (typeof @this?.filterFullscreenChartData === 'function') {
                return await @this.filterFullscreenChartData(filterPayload);
            }
            return null;
        };

        ['mousedown', 'pointerdown', 'touchstart'].forEach(evtName => {
            chartFsToolbar?.addEventListener(evtName, (e) => e.stopPropagation());
            chartFsModal?.addEventListener(evtName, (e) => e.stopPropagation());
        });

        document.getElementById('cfs-period')?.addEventListener('change', (e) => {
            const isCustom = e.target.value === 'custom';
            chartFsModal?.querySelectorAll('.cfs-date-wrap').forEach(el => {
                el.hidden = !isCustom;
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
                    chart.fullscreen.close();
                } else if (document.fullscreenElement) {
                    document.exitFullscreen();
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
                const start_date = document.getElementById('cfs-start-date')?.value || '';
                const end_date = document.getElementById('cfs-end-date')?.value || '';
                const sort = document.getElementById('cfs-sort')?.value || 'default';
                const limit = Number(document.getElementById('cfs-limit')?.value || 0);

                const filterPayload = {
                    mode,
                    levels: selectedLevels,
                    programs: selectedPrograms,
                    period,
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
                    if (period !== pageDefaultFilters.period || start_date || end_date) {
                        activeSummaryParts.push(`Periode: ${start_date || end_date ? `${start_date || '...'} s/d ${end_date || '...'}` : period}`);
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

            const dark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
            const axisText = dark ? '#ffffff' : '#000000';
            const gridLine = dark ? '#263345' : '#e2e8f0';
            const axisLine = dark ? '#334155' : '#cbd5e1';
            const dataLabelText = dark ? '#ffffff' : '#000000';
            const palette = ['#4169e1', '#10b981', '#f59e0b', '#ef4444', '#7c3aed', '#06b6d4', '#84cc16', '#ec4899', '#64748b'];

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
                    animation: false,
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
                        animation: false,
                        borderWidth: 0
                    },
                    column: {
                        animation: false,
                        borderWidth: 0
                    },
                    pie: {
                        animation: false
                    },
                    series: {
                        animation: false,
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
                        style: {
                            color: axisText,
                            fontSize: '10px',
                            fontWeight: '600',
                            textOverflow: 'ellipsis',
                            whiteSpace: 'nowrap'
                        },
                        useHTML: true,
                        step: 1,
                        allowOverlap: true,
                        reserveSpace: true,
                        overflow: 'allow',
                        autoRotation: false,
                        rotation: 0,
                        formatter: function() { return formatCatLabel(this.value, 44, 20, this); },
                        ...extraLabels,
                        step: extraLabels.step ?? 1,
                        allowOverlap: extraLabels.allowOverlap ?? true,
                        reserveSpace: true,
                        overflow: 'allow',
                        autoRotation: false,
                        rotation: 0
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

            const make = (id, options) => {
                const el = document.getElementById(id);
                if (!el) return;
                if (el.dataset.initialHeight === undefined) {
                    el.dataset.initialHeight = el.style.height || '';
                }
                if (
                    (floatingMenu && el.contains(floatingMenu)) ||
                    (chartFsToolbar && el.contains(chartFsToolbar)) ||
                    (chartFsModal && el.contains(chartFsModal))
                ) {
                    restoreFloatingControlsHome();
                }
                const existingChart = getChartById(id);
                if (existingChart && typeof existingChart.destroy === 'function') {
                    existingChart._isClosingFullscreen = true;
                    try {
                        existingChart.destroy();
                    } catch (e) {}
                }
                el.classList.remove('is-single-chart-fullscreen', 'highcharts-fullscreen-chart', 'has-fullscreen-data-table');
                el.style.width = '';
                el.style.minHeight = '';
                el.style.maxHeight = '';
                el.style.height = el.dataset.initialHeight;

                const panel = el.closest('.report-panel');
                panel?.querySelectorAll('.highcharts-data-table').forEach(tableEl => tableEl.remove());
                const headingTitle = panel?.querySelector('.panel-heading h2')?.textContent?.trim() || 'Grafik Laporan';
                const headingSubtitle = panel?.querySelector('.panel-heading p')?.textContent?.trim() || '';
                const tableCaption = 'Tabel Data: ' + headingTitle;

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
                                    spacingTop: 28,
                                    spacingRight: 32,
                                    spacingBottom: 24,
                                    spacingLeft: 24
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
                            lastExitedSingleChartId = el.id;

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

                Highcharts.chart(el, {
                    ...base,
                    ...options,
                    chart: mergedChart,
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

            /* 2. Indeks Penilaian Tiap Bagian */
            const sectionIndexData = report.section_chart.index_values.map(val => {
                let color = '#10b981';
                if (val < 70) color = '#f59e0b';
                else if (val < 80) color = '#4169e1';
                return { y: val, color: color };
            });
            make('rp-section-index', {
                chart: { type: 'bar', backgroundColor: 'transparent' },
                xAxis: xCat(report.section_chart.index_labels, {
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: true,
                        formatter: function() { return formatCatLabel(this.value, 44, 20, this); }
                    }
                }),
                yAxis: yVal({
                    max: 100,
                    labels: { format: '{value}', style: { color: axisText, fontSize: '10px' } }
                }),
                legend: { enabled: false },
                tooltip: {
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Indeks penilaian: <b style="color:' + (dark ? '#34d399' : '#059669') + '">{point.y:.1f}</b> / 100</div>'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        maxPointWidth: 38,
                        pointPadding: 0.1,
                        groupPadding: 0.15,
                        dataLabels: {
                            enabled: true,
                            format: '{y:.1f}',
                            style: { fontSize: '10px', fontWeight: '750', textOutline: 'none', color: dataLabelText }
                        }
                    }
                },
                series: [{ name: 'Indeks', data: sectionIndexData }]
            });

            /* 3. Butir dengan Indeks Terendah */
            make('rp-lowest', {
                chart: { type: 'bar', backgroundColor: 'transparent' },
                xAxis: xCat(report.lowest_questions.labels, {
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: true,
                        formatter: function() { return formatCatLabel(this.value, 46, 20, this); }
                    }
                }),
                yAxis: yVal({ max: 100 }),
                legend: { enabled: false },
                tooltip: {
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#fca5a5' : '#b91c1c') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Indeks butir: <b style="color:' + (dark ? '#f87171' : '#dc2626') + '">{point.y:.1f}</b> / 100</div>'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 5,
                        maxPointWidth: 34,
                        pointPadding: 0.1,
                        groupPadding: 0.15,
                        colorByPoint: false,
                        dataLabels: {
                            enabled: true,
                            format: '{y:.1f}',
                            style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                        }
                    }
                },
                series: [{ name: 'Indeks', data: report.lowest_questions.values, color: '#ef4444' }]
            });

            /* 4. Distribusi Jumlah Jawaban per Aspek */
            make('rp-section-counts', {
                chart: { type: 'bar', backgroundColor: 'transparent' },
                xAxis: xCat(report.section_chart.count_labels, {
                    lineColor: 'transparent',
                    labels: {
                        style: { color: axisText, fontSize: '10px', fontWeight: '600' },
                        useHTML: true,
                        formatter: function() { return formatCatLabel(this.value, 44, 20, this); }
                    }
                }),
                yAxis: yVal({ allowDecimals: false }),
                legend: { enabled: false },
                tooltip: {
                    useHTML: true,
                    headerFormat: '<div style="font-weight:750;font-size:12px;margin-bottom:5px;max-width:440px;white-space:normal;word-break:break-word;line-height:1.5;color:' + (dark ? '#ffffff' : '#000000') + '">{point.key}</div>',
                    pointFormat: '<div style="font-size:11px;color:' + (dark ? '#f8fafc' : '#0f172a') + '">Total jawaban: <b>{point.y}</b></div>'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 5,
                        maxPointWidth: 34,
                        pointPadding: 0.1,
                        groupPadding: 0.15,
                        dataLabels: {
                            enabled: true,
                            style: { fontSize: '10px', fontWeight: '700', textOutline: 'none', color: dataLabelText }
                        }
                    }
                },
                series: [{ name: 'Jawaban', data: report.section_chart.count_values, color: '#4169e1' }]
            });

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
            const bdTypes = { age_group: 'pie', education: 'pie' };
            Object.entries(report.breakdowns).forEach(([key, data]) => {
                if (!data.labels.length) return;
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
                        chart.print();
                        break;
                    case 'png':
                        chart.exportChart({ type: 'image/png' });
                        break;
                    case 'jpeg':
                        chart.exportChart({ type: 'image/jpeg' });
                        break;
                    case 'pdf':
                        chart.exportChart({ type: 'application/pdf' });
                        break;
                    case 'svg':
                        chart.exportChart({ type: 'image/svg+xml' });
                        break;
                    case 'csv':
                        chart.downloadCSV();
                        break;
                    case 'xls':
                        chart.downloadXLS();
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
            periodSelect?.addEventListener('change', () => {
                const custom = periodSelect.value === 'custom';
                dateFields.forEach(field => { field.hidden = !custom; });
                if (!custom) {
                    if (startInput) startInput.value = '';
                    if (endInput) endInput.value = '';
                }
            });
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
                });
                [50, 150, 280].forEach(delay => {
                    setTimeout(() => {
                        restoreScrollPosition();
                        performReflow(true);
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

