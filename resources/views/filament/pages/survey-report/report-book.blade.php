{{--
    Buku Laporan (PDF) untuk pimpinan: disusun di browser dari data agregat laporan ini.
    Struktur: sampul (TW / Tahunan berbeda) · kata pengantar · daftar isi · ringkasan eksekutif ·
    Bab I Pendahuluan · Bab II Gambaran Umum · Bab III Hasil Penilaian per Kluster/Bagian ·
    Bab IV Profil Responden & Penyelenggaraan · Bab V Kendala · Bab VI Kesimpulan & Rekomendasi · Penutup.
--}}
@php
    $bookIsAnnual = $period === 'year';
    $bookPayload = [
        'meta' => [
            'audience' => $audienceLabel,
            'audienceKey' => $audience,
            'periodType' => in_array($period, ['quarter', 'year'], true) ? $period : 'other',
            'year' => $year,
            'quarter' => $quarter,
            'periodLabel' => $this->getPeriodLabel(),
            'annualRangeLabel' => $this->annualQuarterRangeLabel($year),
            'annualQuarterCount' => $this->annualQuarterCount($year),
            'mode' => $this->getModeLabel(),
            'level' => $this->getLevelLabel(),
            'program' => $this->getProgramLabel(),
            'skema' => $this->isNonLevelOneReport() ? $this->getSkemaLabel() : null,
            'isNonLevelOne' => $this->isNonLevelOneReport(),
            'generatedAt' => now()->translatedFormat('d F Y'),
            'generatedMonth' => now()->translatedFormat('F Y'),
            'groupingIsCluster' => ($report['section_grouping'] ?? null) === 'cluster',
            'groupingTitle' => $report['section_grouping_meta']['title'] ?? null,
            'heroText' => $heroText ?? null,
        ],
        'kpis' => $report['kpis'],
        'trend' => $report['trend'],
        'breakdowns' => $report['breakdowns'],
        'breakdownMeta' => $breakdownMeta ?? [],
        'executionLocations' => $report['execution_locations'] ?? [],
        'attendance' => $report['attendance'],
        'issueHandlers' => $report['issue_handlers'],
        'sections' => $report['sections'],
        'lowestQuestions' => $report['lowest_questions'],
        'clusterValues' => $report['level_one_detail']['clusters'] ?? [],
    ];
@endphp

<script type="application/json" id="report-book-data">@json($bookPayload)</script>

<style>
    /* ---------- Kartu unduh ---------- */
    .report-download-card{display:grid;gap:18px;padding:22px 24px;border:1px solid var(--kr-line,#e5ebf4);border-radius:20px;background:linear-gradient(135deg,#fff 0%,#f6f9ff 100%);box-shadow:0 6px 22px #172b4d08}
    .report-download-head{display:flex;align-items:flex-start;gap:14px}
    .report-download-icon{display:grid;place-items:center;flex:none;width:48px;height:48px;border-radius:15px;background:linear-gradient(135deg,#315ee7,#7367f0);color:#fff;box-shadow:0 8px 18px #315ee733}
    .report-download-copy{min-width:0}
    .report-download-copy h2{margin:4px 0 6px;font-size:18px;font-weight:780;letter-spacing:-.02em;color:var(--kr-ink,#172b4d)}
    .report-download-copy p{margin:0;max-width:880px;color:var(--kr-muted,#6b7b91);font-size:12px;line-height:1.65}
    .report-download-eyebrow{color:#315ee7;font-size:10px;font-weight:800;letter-spacing:.12em}
    .report-download-form{display:grid;gap:14px;padding:0;margin:0;border:0;background:transparent}
    .report-download-fields{display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px}
    .report-period-choices{flex:1 1 520px;min-width:0;margin:0;padding:0;border:0}
    .report-period-choices legend,.report-year-field>span{display:block;margin-bottom:7px;color:#596b84;font-size:10px;font-weight:750}
    .report-period-pills{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
    .report-period-pill{position:relative;cursor:pointer}
    .report-period-pill input{position:absolute;opacity:0;pointer-events:none}
    .report-period-pill>span{display:flex;flex-direction:column;gap:2px;height:100%;padding:10px 12px;border:1px solid #dce4f0;border-radius:12px;background:#fff;transition:border-color .15s,background .15s,box-shadow .15s}
    .report-period-pill strong{color:#273c5c;font-size:13px;font-weight:780}
    .report-period-pill small{color:#7b8ba1;font-size:10px}
    .report-period-pill:hover>span{border-color:#9bb3f5}
    .report-period-pill input:checked+span{border-color:#315ee7;background:#eef3ff;box-shadow:0 0 0 3px #315ee71f}
    .report-period-pill input:checked+span strong{color:#244fc9}
    .report-period-pill input:focus-visible+span{outline:2px solid #315ee7;outline-offset:2px}
    .report-year-field{flex:0 0 130px}
    .report-year-field input{width:100%;min-height:52px;padding:0 12px;border:1px solid #dce4f0;border-radius:12px;background:#fff;color:#273c5c;font-size:14px;font-weight:700}
    .report-download-hint{margin:0;color:#60728b;font-size:11px;line-height:1.6}
    .report-download-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
    .report-period-apply-button,.report-document-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 18px;border:0;border-radius:12px;color:#fff;font-size:12px;font-weight:780;cursor:pointer;transition:background .15s,transform .15s,box-shadow .15s}
    .report-period-apply-button{background:#315ee7;box-shadow:0 8px 18px #315ee72e}
    .report-period-apply-button:hover{background:#244fc9}
    .report-document-button{background:linear-gradient(135deg,#0f9d6b,#0a8a4b);box-shadow:0 8px 18px #0a8a4b2e}
    .report-document-button:hover{transform:translateY(-1px)}
    .report-period-apply-button:disabled,.report-document-button:disabled{opacity:.6;cursor:progress;transform:none}
    .report-period-apply-button[hidden],.report-document-button[hidden]{display:none}
    .report-button-spinner{width:15px;height:15px;border:2px solid #ffffff66;border-top-color:#fff;border-radius:50%;animation:report-book-spin .7s linear infinite}
    .report-button-spinner[hidden]{display:none}
    @keyframes report-book-spin{to{transform:rotate(360deg)}}
    .report-book-progress{display:grid;gap:9px;padding:14px 16px;border:1px solid #dbe5fb;border-radius:14px;background:#fff}
    .report-book-progress[hidden]{display:none}
    .report-book-progress-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .report-book-progress-step{min-width:0;color:#3a4f6f;font-size:12px;font-weight:650}
    .report-book-progress-head strong{color:#244fc9;font-size:16px;font-weight:800;font-variant-numeric:tabular-nums}
    .report-book-progress-track{height:10px;overflow:hidden;border-radius:999px;background:#e8eef9}
    .report-book-progress-track>span{display:block;width:0;height:100%;border-radius:inherit;background:linear-gradient(90deg,#315ee7,#7367f0,#0f9d8a);background-size:200% 100%;transition:width .35s ease;animation:report-book-shimmer 2s linear infinite}
    .report-book-progress.is-indeterminate .report-book-progress-track>span{width:35%!important;animation:report-book-slide 1.2s ease-in-out infinite}
    @keyframes report-book-shimmer{to{background-position:-200% 0}}
    @keyframes report-book-slide{0%{transform:translateX(-100%)}100%{transform:translateX(300%)}}
    .report-book-progress-stages{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;margin:0;padding:0;list-style:none}
    .report-book-progress-stages li{position:relative;padding-top:12px;color:#9aa6b8;font-size:10px;font-weight:700;text-align:center}
    .report-book-progress-stages li:before{content:"";position:absolute;top:0;left:50%;width:8px;height:8px;border-radius:50%;background:#d5deec;transform:translateX(-50%)}
    .report-book-progress-stages li.is-active{color:#244fc9}
    .report-book-progress-stages li.is-active:before{background:#315ee7;box-shadow:0 0 0 4px #315ee722}
    .report-book-progress-stages li.is-done{color:#0a8a4b}
    .report-book-progress-stages li.is-done:before{background:#0a8a4b}
    .report-book-progress.is-success{border-color:#bfe8d3;background:#f2fcf6}
    .report-book-progress.is-error{border-color:#f5c2c7;background:#fff6f6}
    .report-book-progress.is-error .report-book-progress-head strong{color:#c53030}
    .report-document-status{color:#0a8a4b;font-size:11px;font-weight:650}
    .report-document-status.is-error{color:#c53030}
    .report-document-status:empty{display:none}
    @media(max-width:900px){.report-period-pills{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:640px){
        .report-download-card{padding:16px;border-radius:16px}
        .report-download-head{gap:11px}.report-download-icon{width:40px;height:40px;border-radius:12px}
        .report-download-copy h2{font-size:16px}
        .report-period-pills{grid-template-columns:repeat(2,minmax(0,1fr))}
        .report-period-pill:last-child{grid-column:1/-1}
        .report-year-field{flex:1 1 100%}
        .report-period-apply-button,.report-document-button{width:100%}
        .report-book-progress-stages li{font-size:9px}
    }
    html.dark .report-download-card,.dark .report-download-card{background:linear-gradient(135deg,#0f172a,#111c33);border-color:#334155}
    html.dark .report-download-copy h2,.dark .report-download-copy h2{color:#e6edf7}
    html.dark .report-period-pill>span,html.dark .report-year-field input,html.dark .report-book-progress,.dark .report-period-pill>span,.dark .report-year-field input,.dark .report-book-progress{background:#0f172a;border-color:#334155}
    html.dark .report-period-pill strong,html.dark .report-year-field input,html.dark .report-book-progress-step,.dark .report-period-pill strong,.dark .report-year-field input,.dark .report-book-progress-step{color:#e2e8f0}
    html.dark .report-period-pill input:checked+span,.dark .report-period-pill input:checked+span{background:#1e2b4d;border-color:#4169e1}
    html.dark .report-book-progress-track,.dark .report-book-progress-track{background:#1e293b}

    /* ---------- Buku laporan (hanya dirender untuk PDF) ---------- */
    .rb-book{width:100%;color:#1f2a3d;font-family:"Segoe UI",Arial,Helvetica,sans-serif;font-size:11.5px;line-height:1.7;background:#fff}
    .rb-book *{box-sizing:border-box}
    .rb-staging{position:fixed;left:-12000px;top:0;width:794px;background:#fff}
    .rb-sheet{position:relative;width:794px;height:1123px;margin:0 0 24px;overflow:hidden;background:#fff}
    .rb-sheet-head{position:absolute;left:64px;right:64px;top:30px;display:flex;justify-content:space-between;gap:24px;padding-bottom:6px;border-bottom:1px solid #c9d5e8;color:#6e7b91;font-size:9px;line-height:1.3}
    .rb-sheet-head span{min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
    .rb-sheet-head span:last-child{flex:none}
    .rb-sheet-flow{position:absolute;left:64px;right:64px;top:68px;display:flow-root}
    .rb-sheet-foot{position:absolute;left:64px;right:64px;bottom:30px;color:#3c4f6d;font-size:10px;font-weight:600;text-align:center}
    .rb-sheet.is-cover .rb-sheet-flow{inset:0;height:1123px}
    .rb-mark{display:block;height:0;margin:0;padding:0}
    .rb-cover{position:relative;display:flex;flex-direction:column;height:100%;overflow:hidden}
    .rb-cover-tw{background:#fff}
    .rb-cover-tw .rb-cover-band{position:absolute;inset:0 auto 0 0;width:34%;background:linear-gradient(170deg,#122e68 0%,#244fbd 70%,#4978ef 100%)}
    .rb-cover-tw .rb-cover-quarter{position:absolute;left:0;width:34%;top:36%;padding:0 6%;box-sizing:border-box;color:#fff;font-weight:800;line-height:.85;letter-spacing:-.04em}
    .rb-cover-tw .rb-cover-quarter span{display:block;font-size:64px;opacity:.9}
    .rb-cover-tw .rb-cover-quarter strong{display:block;font-size:170px;letter-spacing:-.06em}
    .rb-cover-tw .rb-cover-quarter small{display:block;margin-bottom:12px;font-size:16px;font-weight:700;letter-spacing:.28em;opacity:.85}
    .rb-cover-tw .rb-cover-body{position:relative;margin-left:40%;padding:72px 64px 64px 0;display:flex;flex-direction:column;height:100%}
    .rb-cover-annual{background:linear-gradient(160deg,#081833 0%,#0f2a5c 55%,#163a7c 100%);color:#fff}
    .rb-cover-annual:before{content:"";position:absolute;right:-120px;top:-120px;width:420px;height:420px;border:1px solid #d4af3755;border-radius:50%;box-shadow:0 0 0 40px #d4af3712,0 0 0 90px #d4af370a}
    .rb-cover-annual:after{content:"";position:absolute;left:64px;right:64px;bottom:150px;height:2px;background:linear-gradient(90deg,#d4af37,#f3d98b,#d4af37)}
    .rb-cover-annual .rb-cover-body{position:relative;padding:80px 64px 64px;display:flex;flex-direction:column;height:100%}
    .rb-cover-brand{display:flex;align-items:center;gap:12px}
    .rb-cover-brand b{display:grid;place-items:center;width:46px;height:46px;border-radius:12px;font-size:12px;font-weight:800;letter-spacing:.06em}
    .rb-cover-tw .rb-cover-brand b{background:#eef3ff;color:#244fbd}
    .rb-cover-annual .rb-cover-brand b{background:#d4af37;color:#0b1d40}
    .rb-cover-brand span{font-size:10.5px;line-height:1.5}
    .rb-cover-brand strong{display:block;font-size:11.5px}
    .rb-cover-tw .rb-cover-brand span{color:#56677f}.rb-cover-tw .rb-cover-brand strong{color:#172b4d}
    .rb-cover-annual .rb-cover-brand span{color:#c9d6ee}
    .rb-cover-kicker{margin-top:auto;font-size:11px;font-weight:800;letter-spacing:.22em}
    .rb-cover-tw .rb-cover-kicker{color:#315ee7}
    .rb-cover-annual .rb-cover-kicker{color:#f3d98b}
    .rb-cover-title{margin:12px 0 10px;font-size:34px;line-height:1.12;font-weight:800;letter-spacing:-.03em}
    .rb-cover-tw .rb-cover-title{color:#122e68}
    .rb-cover-annual .rb-cover-title{font-size:44px;color:#fff}
    .rb-cover-subtitle{font-size:14px;font-weight:600}
    .rb-cover-tw .rb-cover-subtitle{color:#3c5070}.rb-cover-annual .rb-cover-subtitle{color:#dbe6fb}
    .rb-cover-year{margin-top:18px;font-size:64px;font-weight:800;letter-spacing:-.04em;line-height:1}
    .rb-cover-annual .rb-cover-year{color:#f3d98b}
    .rb-cover-meta{display:grid;gap:5px;margin-top:28px;font-size:10.5px}
    .rb-cover-tw .rb-cover-meta{color:#4a5d7a}.rb-cover-annual .rb-cover-meta{color:#c9d6ee}
    .rb-cover-foot{margin-top:auto;padding-top:26px;font-size:10px;letter-spacing:.04em}
    .rb-cover-tw .rb-cover-foot{color:#6b7b91;border-top:1px solid #e2e8f2}
    .rb-cover-annual .rb-cover-foot{color:#c9d6ee}
    .rb-front-title,.rb-chapter-title{margin:0 0 4px;color:#122e68;font-size:22px;font-weight:800;letter-spacing:-.02em;text-align:center}
    .rb-chapter-kicker{display:block;margin-bottom:4px;color:#315ee7;font-size:11px;font-weight:800;letter-spacing:.2em;text-align:center}
    .rb-title-rule{width:64px;height:3px;margin:12px auto 22px;border-radius:3px;background:linear-gradient(90deg,#315ee7,#7367f0)}
    .rb-book h3{margin:20px 0 8px;color:#172b4d;font-size:14px;font-weight:800}
    .rb-book h4{margin:16px 0 6px;color:#244fbd;font-size:12.5px;font-weight:800}
    .rb-book p{margin:0 0 9px;text-align:justify}
    .rb-book ul,.rb-book ol{margin:0 0 10px;padding-left:20px}
    .rb-book li{margin-bottom:4px}
    .rb-signature{margin-top:36px;margin-left:auto;width:250px;text-align:center}
    .rb-signature span{display:block;margin-top:56px;font-weight:700}
    .rb-toc{width:100%;margin:0 0 6px;border-collapse:collapse;table-layout:fixed}
    .rb-toc td{padding:2px 0;vertical-align:bottom;line-height:1.55}
    .rb-toc .rb-toc-label{padding-right:6px}
    .rb-toc .rb-toc-line{display:flex;align-items:flex-end;gap:6px}
    .rb-toc .rb-toc-text{min-width:0;overflow-wrap:anywhere}
    .rb-toc .rb-toc-dots{flex:1 1 24px;min-width:24px;height:1px;margin-bottom:5px;border-bottom:1.5px dotted #9aa6b8}
    .rb-toc .rb-toc-page{width:40px;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
    .rb-toc tr.is-chapter td{padding-top:7px;font-weight:800;color:#122e68}
    .rb-toc tr.is-sub .rb-toc-label{padding-left:18px;color:#3c4f6d}
    .rb-toc tr.is-list td{color:#2b3b55}
    .rb-toc-list-title{margin-top:18px}
    .rb-figure{margin:12px 0 16px}
    .rb-figure img{display:block;width:100%;height:auto;border:1px solid #e3e9f2;border-radius:6px}
    .rb-figcaption{margin-top:6px;color:#3c4f6d;font-size:10.5px;font-weight:700;text-align:center}
    .rb-figcaption small{display:block;font-weight:500;color:#6b7b91}
    .rb-table{width:100%;margin:8px 0 6px;border-collapse:collapse;font-size:10.5px}
    .rb-table caption{caption-side:top;padding-bottom:6px;color:#3c4f6d;font-size:10.5px;font-weight:700;text-align:center}
    .rb-table th{padding:6px 8px;border:1px solid #c9d5e8;background:#eaf0fb;color:#122e68;font-weight:800;text-align:left}
    .rb-table td{padding:5px 8px;border:1px solid #dbe3ef;vertical-align:top;overflow-wrap:anywhere}
    .rb-table th{overflow-wrap:anywhere}
    .rb-table tbody tr:nth-child(even) td{background:#f8faff}
    .rb-table .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
    .rb-table tfoot td{background:#eef3ff;font-weight:800}
    .rb-table-note{margin:0 0 12px;color:#6b7b91;font-size:9.5px}
    .rb-callout{margin:10px 0 14px;padding:11px 14px;border-left:4px solid #315ee7;border-radius:4px;background:#f2f6ff}
    .rb-callout strong{display:block;margin-bottom:3px;color:#122e68;font-size:11px;letter-spacing:.04em}
    .rb-callout p:last-child,.rb-callout ul:last-child{margin-bottom:0}
    .rb-callout.is-green{border-color:#0a8a4b;background:#effaf4}
    .rb-callout.is-amber{border-color:#d68a1a;background:#fff8ec}
    .rb-kpi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:10px 0 14px}
    .rb-kpi{padding:10px 12px;border:1px solid #dbe3ef;border-radius:8px;background:#fbfcff}
    .rb-kpi span{display:block;color:#6b7b91;font-size:9.5px;font-weight:700;letter-spacing:.04em}
    .rb-kpi strong{display:block;margin-top:2px;color:#122e68;font-size:18px;font-weight:800}
    .rb-badge{display:inline-block;padding:1px 7px;border-radius:999px;font-size:9.5px;font-weight:800;white-space:nowrap}
    .rb-badge.is-excellent{background:#dcfce7;color:#166534}.rb-badge.is-good{background:#dbeafe;color:#1e40af}
    .rb-badge.is-fair{background:#fef3c7;color:#92400e}.rb-badge.is-poor{background:#fee2e2;color:#991b1b}.rb-badge.is-none{background:#eef1f5;color:#64748b}
    .rb-closing{margin-top:24px;padding:14px;border:1px dashed #c9d5e8;border-radius:8px;color:#56677f;font-size:10px}
</style>

<script>
    (() => {
        const payloadElement = document.getElementById('report-book-data');
        const card = document.querySelector('[data-report-download-card]');
        if (!payloadElement || !card) {
            return;
        }

        const book = JSON.parse(payloadElement.textContent || '{}');
        const meta = book.meta || {};
        const numberFormat = new Intl.NumberFormat('id-ID');
        const decimalFormat = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        const fmt = value => numberFormat.format(Number(value || 0));
        const fmt1 = value => (value === null || value === undefined || Number.isNaN(Number(value))) ? '—' : decimalFormat.format(Number(value));
        const pct = (part, total) => total > 0 ? (part / total) * 100 : 0;
        const palette = ['#315ee7', '#7954d8', '#0f9d8a', '#e0a106', '#e5484d', '#0ea5e9', '#a855f7', '#16a34a', '#f97316', '#64748b'];

        /* ---------- Elemen kartu ---------- */
        const form = card.querySelector('[data-report-download-form]');
        const periodRadios = Array.from(card.querySelectorAll('[data-report-download-period]'));
        const yearInput = card.querySelector('[data-report-download-year]');
        const periodInput = card.querySelector('[data-report-period-value]');
        const quarterInput = card.querySelector('[data-report-quarter-value]');
        const titleElement = card.querySelector('[data-report-download-title]');
        const hintElement = card.querySelector('[data-report-download-hint]');
        const applyButton = card.querySelector('[data-report-apply-period]');
        const applyLabel = card.querySelector('[data-report-apply-label]');
        const applyIcon = card.querySelector('[data-report-apply-icon]');
        const applySpinner = card.querySelector('[data-report-apply-spinner]');
        const exportButton = card.querySelector('[data-report-full-export]');
        const exportLabel = card.querySelector('[data-report-export-label]');
        const statusElement = card.querySelector('[data-report-full-status]');
        const progressPanel = card.querySelector('[data-report-book-progress]');
        const progressStep = card.querySelector('[data-report-book-step]');
        const progressPercent = card.querySelector('[data-report-book-percent]');
        const progressBar = card.querySelector('[data-report-book-bar]');
        const progressFill = card.querySelector('[data-report-book-fill]');
        const progressStages = Array.from(card.querySelectorAll('[data-report-book-stages] li'));

        const annualRangeFor = year => {
            const lastQuarter = Number(year) === Number(card.dataset.currentYear) ? Number(card.dataset.currentQuarter) : 4;
            return lastQuarter === 1 ? 'TW 1' : `TW 1–TW ${lastQuarter}`;
        };

        const selectedPeriod = () => periodRadios.find(radio => radio.checked)?.value || 'quarter-1';

        const syncCard = () => {
            const choice = selectedPeriod();
            const isYear = choice === 'year';
            const quarter = isYear ? card.dataset.activeQuarter : choice.split('-')[1];
            const year = yearInput?.value || '';
            const isYearValid = Boolean(yearInput?.validity.valid && year !== '');
            const isCurrent = card.dataset.activePeriod === (isYear ? 'year' : 'quarter')
                && card.dataset.activeYear === year
                && (isYear || card.dataset.activeQuarter === quarter);
            const label = isYear ? `Buku Laporan Tahunan ${year}` : `Buku Laporan TW ${quarter} ${year}`;

            periodInput.value = isYear ? 'year' : 'quarter';
            quarterInput.value = quarter || '1';
            titleElement.textContent = label;
            const annualHint = card.querySelector('[data-report-period-hint="year"]');
            if (annualHint) annualHint.textContent = annualRangeFor(year);
            hintElement.innerHTML = '';
            hintElement.append(isCurrent
                ? (isYear
                    ? `Data ${annualRangeFor(year)} ${year} (kumulatif) sudah dimuat. Tekan tombol unduh untuk menyusun buku laporan tahunan.`
                    : 'Data periode ini sudah dimuat. Tekan tombol unduh untuk menyusun buku laporan.')
                : 'Pilih periode, lalu tekan "Siapkan & unduh". Data periode akan dimuat dan buku laporan langsung disusun.');
            applyButton.hidden = isCurrent;
            applyButton.disabled = !isYearValid;
            exportButton.hidden = !isCurrent;
            if (exportLabel) exportLabel.textContent = `Unduh ${label} (PDF)`;
        };

        periodRadios.forEach(radio => radio.addEventListener('change', syncCard));
        yearInput?.addEventListener('input', syncCard);
        syncCard();

        /* ---------- Progres ---------- */
        const stageOrder = ['data', 'charts', 'layout', 'pdf', 'done'];
        let creepTimer = null;
        let currentProgress = 0;

        const setProgress = (value, message, stage, options = {}) => {
            currentProgress = Math.max(0, Math.min(100, Math.round(value)));
            progressPanel.hidden = false;
            progressPanel.classList.toggle('is-indeterminate', Boolean(options.indeterminate));
            progressPanel.classList.remove('is-error', 'is-success');
            progressFill.style.width = `${currentProgress}%`;
            progressBar.setAttribute('aria-valuenow', String(currentProgress));
            progressPercent.textContent = options.indeterminate ? '…' : `${currentProgress}%`;
            if (message) progressStep.textContent = message;
            if (stage) {
                const stageIndex = stageOrder.indexOf(stage);
                progressStages.forEach((item, index) => {
                    item.classList.toggle('is-done', index < stageIndex || stage === 'done');
                    item.classList.toggle('is-active', index === stageIndex && stage !== 'done');
                });
            }
        };


        const stopCreep = () => window.clearInterval(creepTimer);

        const setStatus = (message, isError = false) => {
            statusElement.textContent = message;
            statusElement.classList.toggle('is-error', isError);
        };

        form?.addEventListener('submit', () => {
            applyButton.disabled = true;
            applyIcon?.setAttribute('hidden', '');
            applySpinner?.removeAttribute('hidden');
            if (applyLabel) applyLabel.textContent = 'Memuat data periode…';
            setProgress(4, 'Memuat data periode terpilih dari server…', 'data', { indeterminate: true });
        });

        /* ---------- Utilitas DOM ---------- */
        const el = (tag, attributes = {}, children = []) => {
            const node = document.createElement(tag);
            Object.entries(attributes).forEach(([key, value]) => {
                if (value === null || value === undefined || value === false) return;
                if (key === 'class') node.className = value;
                else if (key === 'text') node.textContent = value;
                else if (key === 'style') node.setAttribute('style', value);
                else node.setAttribute(key, value === true ? '' : value);
            });
            (Array.isArray(children) ? children : [children]).forEach(child => {
                if (child === null || child === undefined || child === false) return;
                node.append(child instanceof Node ? child : document.createTextNode(String(child)));
            });
            return node;
        };
        const paragraph = text => el('p', { text });

        /* ---------- Interpretasi ---------- */
        const category = index => {
            if (index === null || index === undefined) return { label: 'Belum dinilai', tone: 'none' };
            if (index >= 85) return { label: 'Sangat Baik', tone: 'excellent' };
            if (index >= 70) return { label: 'Baik', tone: 'good' };
            if (index >= 55) return { label: 'Cukup', tone: 'fair' };
            return { label: 'Perlu Perbaikan', tone: 'poor' };
        };
        const badge = index => {
            const item = category(index);
            return el('span', { class: `rb-badge is-${item.tone}`, text: item.label });
        };
        const groupingNoun = meta.groupingIsCluster ? 'kluster' : 'bagian';
        const GroupingNoun = meta.groupingIsCluster ? 'Kluster' : 'Bagian';
        const titleHasNoun = title => new RegExp(`^\\s*${GroupingNoun}\\b`, 'i').test(String(title || ''));
        const groupLabel = title => (titleHasNoun(title) ? String(title) : `${GroupingNoun} ${title}`);
        const quotedGroup = (title, noun = groupingNoun) => (titleHasNoun(title) ? `"${title}"` : `${noun} "${title}"`);
        const periodPhrase = meta.periodType === 'year'
            ? `tahun ${meta.year} secara kumulatif (${meta.annualRangeLabel})`
            : (meta.periodType === 'quarter' ? `triwulan ${meta.quarter} (TW ${meta.quarter}) tahun ${meta.year}` : (meta.periodLabel || 'periode terpilih'));
        const bookTitle = meta.periodType === 'year' ? `Laporan Tahunan ${meta.year}` : `Laporan Triwulan ${meta.quarter} Tahun ${meta.year}`;

        const describeRanking = (labels, values, unit = 'respons') => {
            const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
            if (!labels.length || total === 0) return 'Belum terdapat data pada periode ini.';
            const topShare = pct(values[0], total);
            const topThree = values.slice(0, 3).reduce((sum, value) => sum + value, 0);
            let sentence = `Kategori terbesar adalah "${labels[0]}" dengan ${fmt(values[0])} ${unit} (${fmt1(topShare)}%).`;
            if (labels.length > 1) sentence += ` Urutan berikutnya "${labels[1]}" (${fmt1(pct(values[1], total))}%)`;
            if (labels.length > 2) sentence += ` dan "${labels[2]}" (${fmt1(pct(values[2], total))}%)`;
            if (labels.length > 1) sentence += '.';
            if (labels.length > 3) {
                sentence += ` Tiga kategori teratas menghimpun ${fmt1(pct(topThree, total))}% dari total, sehingga sebaran data ${pct(topThree, total) >= 70 ? 'cenderung terkonsentrasi pada sedikit kategori' : 'relatif merata di antara kategori'}.`;
            }
            return sentence;
        };

        /* ---------- Grafik → gambar ---------- */
        const chartToImage = async (options, width = 680, height = 340) => {
            const holder = el('div', { style: `position:fixed;left:-12000px;top:0;width:${width}px;height:${height}px;` });
            document.body.append(holder);
            const chart = window.Highcharts.chart(holder, window.Highcharts.merge({
                chart: { width, height, backgroundColor: '#ffffff', animation: false, style: { fontFamily: 'Segoe UI, Arial, sans-serif' } },
                title: { text: null },
                credits: { enabled: false },
                exporting: { enabled: false },
                accessibility: { enabled: false },
                colors: palette,
                legend: { itemStyle: { color: '#1f2a3d', fontSize: '11px', fontWeight: '600' } },
                plotOptions: { series: { animation: false, dataLabels: { style: { color: '#1f2a3d', textOutline: 'none', fontSize: '10px' } } } },
                xAxis: { labels: { style: { color: '#1f2a3d', fontSize: '10px' } } },
                yAxis: { labels: { style: { color: '#1f2a3d', fontSize: '10px' } }, title: { style: { color: '#3c4f6d' } }, gridLineColor: '#e8edf5' },
            }, options));
            try {
                const svg = chart.getSVG();
                const svgUrl = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
                const image = await new Promise((resolve, reject) => {
                    const img = new Image();
                    img.onload = () => resolve(img);
                    img.onerror = () => reject(new Error('Grafik tidak dapat diubah menjadi gambar.'));
                    img.src = svgUrl;
                });
                const canvas = document.createElement('canvas');
                canvas.width = width * 2;
                canvas.height = height * 2;
                const context = canvas.getContext('2d');
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                return canvas.toDataURL('image/png');
            } finally {
                chart.destroy();
                holder.remove();
            }
        };

        const truncate = (text, length = 48) => (String(text).length > length ? `${String(text).slice(0, length - 1)}…` : String(text));
        const barOptions = (labels, values, seriesName, { max = null, suffix = '', color = palette[0] } = {}) => ({
            chart: { type: 'bar' },
            xAxis: { categories: labels.map(label => truncate(label, 52)), title: { text: null } },
            yAxis: { min: 0, max, title: { text: null } },
            legend: { enabled: false },
            series: [{ name: seriesName, data: values, color, dataLabels: { enabled: true, format: `{y}${suffix}` } }],
        });
        const barHeight = count => Math.max(220, Math.min(560, count * 34 + 70));

        /* ---------- Penyusun buku ---------- */
        const buildBook = async (onChartProgress) => {
            const sections = (book.sections || []).filter(section => (section.questions || []).length);
            const kpis = book.kpis || {};
            const trend = book.trend || { labels: [], values: [] };
            const breakdowns = book.breakdowns || {};
            const breakdownMeta = book.breakdownMeta || {};
            const quarterSummaries = book.quarterSummaries || [];
            const scoredSections = sections.filter(section => section.index !== null && section.index !== undefined);
            const sortedSections = [...scoredSections].sort((a, b) => b.index - a.index);
            const allScoredQuestions = sections.flatMap(section => (section.questions || []).filter(q => q.index !== null && q.index !== undefined).map(q => ({ ...q, section: section.title })));
            const breakdownEntries = Object.entries(breakdownMeta).filter(([key]) => (breakdowns[key]?.labels || []).length);
            const handlers = book.issueHandlers || { labels: [], values: [] };
            const attendance = book.attendance || {};

            const chartJobs = [];
            const figure = (options, width, height, caption, note, id = null) => {
                const image = el('img', { alt: caption, width, height });
                chartJobs.push({ image, options, width, height });
                return el('figure', { class: 'rb-figure', id }, [image, el('figcaption', { class: 'rb-figcaption' }, [caption, note ? el('small', { text: note }) : null])]);
            };

            const figureNumber = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0, 6: 0 };
            const tableNumber = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0, 6: 0 };
            const figureLabel = (chapter, title) => `Gambar ${chapter}.${++figureNumber[chapter]} ${title}`;
            const tableLabel = (chapter, title) => `Tabel ${chapter}.${++tableNumber[chapter]} ${title}`;
            const figureList = [];
            const tableList = [];
            const table = (chapter, title, headers, rows, { numeric = [], foot = null } = {}) => {
                const caption = tableLabel(chapter, title);
                const id = `rb-table-${tableList.length + 1}`;
                tableList.push({ id, caption });
                return el('table', { class: 'rb-table', id }, [
                    el('caption', { text: caption }),
                    el('thead', {}, el('tr', {}, headers.map(header => el('th', { text: header })))),
                    el('tbody', {}, rows.map(row => el('tr', {}, row.map((cell, index) => el('td', { class: numeric.includes(index) ? 'num' : null }, cell instanceof Node ? cell : String(cell ?? '—')))))),
                    foot ? el('tfoot', {}, el('tr', {}, foot.map((cell, index) => el('td', { class: numeric.includes(index) ? 'num' : null, text: String(cell ?? '') })))) : null,
                ]);
            };
            const addFigure = (chapter, options, width, height, title, note) => {
                const caption = figureLabel(chapter, title);
                const id = `rb-figure-${figureList.length + 1}`;
                figureList.push({ id, caption });
                return figure(options, width, height, caption, note, id);
            };

            const tocEntries = [];
            let anchorCounter = 0;
            const anchor = (label, level) => {
                const id = `rb-anchor-${++anchorCounter}`;
                tocEntries.push({ id, label, level });
                return id;
            };
            const chapter = (kicker, title, children) => el('section', { class: 'rb-chapter', 'data-rb-part': 'body', id: anchor(kicker ? `${kicker} ${title}` : title, 'chapter') }, [
                kicker ? el('span', { class: 'rb-chapter-kicker', text: kicker }) : null,
                el('h2', { class: 'rb-chapter-title', text: title }),
                el('div', { class: 'rb-title-rule' }),
                ...children,
            ]);
            const subheading = (number, title) => el('h3', { id: anchor(`${number} ${title}`, 'sub'), text: `${number} ${title}` });

            /* Sampul */
            const isAnnual = meta.periodType === 'year';
            const cover = el('section', { class: `rb-cover ${isAnnual ? 'rb-cover-annual' : 'rb-cover-tw'}`, 'data-rb-part': 'cover' }, isAnnual ? [
                el('div', { class: 'rb-cover-body' }, [
                    el('div', { class: 'rb-cover-brand' }, [el('b', { text: 'LKPP' }), el('span', {}, [el('strong', { text: 'Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah' }), 'Sistem Informasi Kuesioner Uji Kompetensi PBJP'])]),
                    el('span', { class: 'rb-cover-kicker', text: 'LAPORAN TAHUNAN' }),
                    el('h1', { class: 'rb-cover-title', text: `Hasil Kuesioner ${meta.audience}` }),
                    el('div', { class: 'rb-cover-subtitle', text: `Evaluasi Pelaksanaan Uji Kompetensi · ${meta.level}` }),
                    el('div', { class: 'rb-cover-year', text: String(meta.year) }),
                    el('div', { class: 'rb-cover-meta' }, [
                        el('span', { text: `Cakupan: kumulatif ${meta.annualRangeLabel} ${meta.year}` }),
                        el('span', { text: `Mode: ${meta.mode} · Program: ${meta.program}` }),
                        meta.skema ? el('span', { text: `Skema: ${meta.skema}` }) : null,
                    ]),
                    el('div', { class: 'rb-cover-foot', text: `Disusun ${meta.generatedAt} · Dokumen untuk pimpinan · Data agregat` }),
                ]),
            ] : [
                el('div', { class: 'rb-cover-band' }),
                el('div', { class: 'rb-cover-quarter' }, [el('small', { text: 'TRIWULAN' }), el('span', { text: 'TW' }), el('strong', { text: String(meta.quarter) })]),
                el('div', { class: 'rb-cover-body' }, [
                    el('div', { class: 'rb-cover-brand' }, [el('b', { text: 'LKPP' }), el('span', {}, [el('strong', { text: 'Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah' }), 'Sistem Informasi Kuesioner Uji Kompetensi PBJP'])]),
                    el('span', { class: 'rb-cover-kicker', text: 'LAPORAN TRIWULAN' }),
                    el('h1', { class: 'rb-cover-title', text: `Hasil Kuesioner ${meta.audience}` }),
                    el('div', { class: 'rb-cover-subtitle', text: `Triwulan ${meta.quarter} Tahun ${meta.year} · ${meta.level}` }),
                    el('div', { class: 'rb-cover-meta' }, [
                        el('span', { text: `Periode: ${meta.periodLabel}` }),
                        el('span', { text: `Mode: ${meta.mode}` }),
                        el('span', { text: `Program: ${meta.program}` }),
                        meta.skema ? el('span', { text: `Skema: ${meta.skema}` }) : null,
                    ]),
                    el('div', { class: 'rb-cover-foot', text: `Disusun ${meta.generatedAt} · Dokumen untuk pimpinan · Data agregat` }),
                ]),
            ]);

            /* Kata pengantar */
            const foreword = el('section', { 'data-rb-part': 'front', id: 'rb-front-foreword' }, [
                el('h2', { class: 'rb-front-title', text: 'KATA PENGANTAR' }),
                el('div', { class: 'rb-title-rule' }),
                paragraph(`Puji syukur kami panjatkan ke hadirat Tuhan Yang Maha Esa atas tersusunnya ${bookTitle} Hasil Kuesioner ${meta.audience} pada pelaksanaan Uji Kompetensi Pengadaan Barang/Jasa Pemerintah (${meta.level}).`),
                paragraph(`Laporan ini menyajikan hasil pengolahan kuesioner ${meta.audience.toLowerCase()} untuk ${periodPhrase}. Data diolah secara agregat dari ${fmt(kpis.responses)} respons yang masuk melalui pengisian langsung maupun hasil import, tanpa menampilkan identitas dan jawaban individual responden.`),
                paragraph('Laporan disusun untuk memberikan gambaran yang utuh kepada pimpinan mengenai kualitas penyelenggaraan uji kompetensi, meliputi indeks penilaian setiap aspek, profil responden, sebaran penyelenggaraan, serta kendala yang dihadapi di lapangan. Setiap grafik dilengkapi tabel data dan uraian interpretasi agar temuan dapat dibaca dan ditindaklanjuti dengan mudah.'),
                paragraph('Kami menyampaikan terima kasih kepada seluruh responden, pelaksana uji kompetensi, pengawas, dan pihak terkait yang telah berpartisipasi. Semoga laporan ini bermanfaat sebagai bahan evaluasi dan pengambilan keputusan dalam peningkatan mutu penyelenggaraan uji kompetensi.'),
                el('div', { class: 'rb-signature' }, [`Jakarta, ${meta.generatedMonth}`, el('span', { text: 'Tim Pengelola Kuesioner Uji Kompetensi' })]),
            ]);

            /* Ringkasan eksekutif */
            const strongest = sortedSections[0];
            const weakest = sortedSections[sortedSections.length - 1];
            const belowGood = scoredSections.filter(section => section.index < 70);
            const executive = el('section', { class: 'rb-chapter', 'data-rb-part': 'body', id: anchor('RINGKASAN EKSEKUTIF', 'chapter') }, [
                el('h2', { class: 'rb-chapter-title', text: 'RINGKASAN EKSEKUTIF' }),
                el('div', { class: 'rb-title-rule' }),
                paragraph(`Laporan ini merangkum hasil kuesioner ${meta.audience.toLowerCase()} untuk ${periodPhrase} dengan cakupan mode ${meta.mode.toLowerCase()} dan program ${meta.program.toLowerCase()}.`),
                el('div', { class: 'rb-kpi-grid rb-avoid' }, [
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'TOTAL RESPONS' }), el('strong', { text: fmt(kpis.responses) })]),
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'INDEKS PENILAIAN' }), el('strong', { text: kpis.index === null ? '—' : `${fmt1(kpis.index)} / 100` })]),
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'KATEGORI' }), el('strong', { text: category(kpis.index).label })]),
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'PROGRAM DENGAN RESPONS' }), el('strong', { text: fmt(kpis.programs) })]),
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'KELENGKAPAN PENGISIAN' }), el('strong', { text: `${fmt1(kpis.completion)}%` })]),
                    el('div', { class: 'rb-kpi' }, [el('span', { text: 'MELAPORKAN KENDALA' }), el('strong', { text: `${fmt(kpis.issues)} (${fmt1(kpis.issue_rate)}%)` })]),
                ]),
                el('div', { class: 'rb-callout' }, [el('strong', { text: 'TEMUAN UTAMA' }), el('ul', {}, [
                    el('li', { text: kpis.index === null
                        ? 'Indeks penilaian belum dapat dihitung karena belum ada butir skala yang terisi.'
                        : `Indeks penilaian keseluruhan sebesar ${fmt1(kpis.index)} dari 100 dan berada pada kategori "${category(kpis.index).label}".` }),
                    strongest ? el('li', { text: `${GroupingNoun} dengan nilai tertinggi adalah "${strongest.title}" (${fmt1(strongest.index)}), sedangkan nilai terendah pada "${weakest.title}" (${fmt1(weakest.index)}).` }) : null,
                    el('li', { text: belowGood.length
                        ? `${belowGood.length} dari ${scoredSections.length} ${groupingNoun} memiliki nilai di bawah 70 sehingga perlu menjadi prioritas perbaikan.`
                        : (scoredSections.length ? `Seluruh ${scoredSections.length} ${groupingNoun} memperoleh nilai minimal kategori "Baik".` : `Belum ada ${groupingNoun} yang dapat dinilai.`) }),
                    el('li', { text: `Sebanyak ${fmt(kpis.issues)} responden (${fmt1(kpis.issue_rate)}%) melaporkan kendala pelaksanaan${Number(kpis.issue_rate) > 5 ? ', melebihi ambang perhatian 5%' : ''}.` }),
                    isAnnual && quarterSummaries.length > 1 ? el('li', { text: (() => {
                        const scored = quarterSummaries.filter(item => item.index !== null);
                        if (scored.length < 2) return `Data tahunan merupakan gabungan ${meta.annualRangeLabel}.`;
                        const first = scored[0]; const last = scored[scored.length - 1];
                        const delta = last.index - first.index;
                        return `Indeks bergerak dari ${fmt1(first.index)} pada ${first.label} menjadi ${fmt1(last.index)} pada ${last.label} (${delta >= 0 ? 'naik' : 'turun'} ${fmt1(Math.abs(delta))} poin).`;
                    })() }) : null,
                ])]),
            ]);

            /* Bab I */
            const chapterOne = chapter('BAB I', 'PENDAHULUAN', [
                subheading('1.1', 'Latar Belakang'),
                paragraph('Uji Kompetensi Pengadaan Barang/Jasa Pemerintah merupakan instrumen untuk memastikan bahwa pengelola pengadaan memiliki kompetensi sesuai standar. Mutu penyelenggaraannya perlu dipantau secara berkala melalui umpan balik dari pihak yang terlibat langsung, baik peserta, pengawas, penyelenggara, maupun pihak terkait lainnya.'),
                paragraph(`Kuesioner ${meta.audience.toLowerCase()} dihimpun sebagai salah satu sumber umpan balik tersebut. ${meta.heroText ? meta.heroText : ''}`.trim()),
                subheading('1.2', 'Tujuan'),
                el('ol', {}, [
                    el('li', { text: `Menyajikan tingkat penilaian ${meta.audience.toLowerCase()} terhadap penyelenggaraan uji kompetensi untuk ${periodPhrase}.` }),
                    el('li', { text: `Mengidentifikasi ${groupingNoun} dan butir pertanyaan yang sudah baik maupun yang memerlukan perbaikan.` }),
                    el('li', { text: 'Menggambarkan profil responden, sebaran penyelenggaraan, dan kendala pelaksanaan.' }),
                    el('li', { text: 'Memberikan kesimpulan dan rekomendasi sebagai bahan pengambilan keputusan pimpinan.' }),
                ]),
                subheading('1.3', 'Ruang Lingkup'),
                table(1, 'Ruang lingkup laporan', ['Aspek', 'Keterangan'], [
                    ['Jenis responden', meta.audience],
                    ['Periode', isAnnual ? `${meta.periodLabel} — gabungan ${meta.annualRangeLabel}` : meta.periodLabel],
                    ['Level kuesioner', meta.level],
                    ['Mode / lokasi ujian', meta.mode],
                    ['Program / pelaksana', meta.program],
                    ...(meta.skema ? [['Skema uji kompetensi', meta.skema]] : []),
                ]),
                subheading('1.4', 'Sumber Data dan Metodologi'),
                paragraph('Sumber data adalah respons kuesioner berstatus terkirim atau selesai, baik dari pengisian langsung maupun hasil import. Tanggal pelaksanaan ujian digunakan sebagai acuan periode; apabila tidak tersedia, tanggal pengiriman kuesioner digunakan. Seluruh data disajikan secara agregat.'),
                paragraph(`Indeks butir skala dihitung dari rata-rata skor terhadap rentang skala (0–100). Butir Ya/Tidak dinilai dari persentase jawaban yang sesuai harapan. Nilai ${groupingNoun} merupakan rata-rata nilai butir di dalamnya, dan indeks keseluruhan merupakan rata-rata seluruh butir yang dinilai.${isAnnual ? ` Untuk laporan tahunan, data ${meta.annualRangeLabel} digabungkan menjadi satu kesatuan (kumulatif), kemudian dihitung ulang.` : ''}`),
                table(1, 'Kategori interpretasi indeks', ['Rentang indeks', 'Kategori', 'Makna'], [
                    ['85,0 – 100', badge(90), 'Penyelenggaraan dinilai sangat baik dan perlu dipertahankan.'],
                    ['70,0 – 84,9', badge(75), 'Penyelenggaraan baik dengan ruang peningkatan.'],
                    ['55,0 – 69,9', badge(60), 'Cukup; perlu perhatian dan perbaikan terarah.'],
                    ['< 55,0', badge(40), 'Perlu perbaikan prioritas.'],
                ]),
            ]);

            /* Bab II */
            const chapterTwoChildren = [
                subheading('2.1', 'Indikator Utama'),
                table(2, 'Indikator utama', ['Indikator', 'Nilai', 'Keterangan'], [
                    ['Total respons', fmt(kpis.responses), 'Kuesioner terkirim / selesai'],
                    ['Program dengan respons', fmt(kpis.programs), 'Pelaksana / kegiatan'],
                    ['Jawaban terekam', fmt(kpis.answers), 'Total isian pertanyaan'],
                    ['Kelengkapan rata-rata', `${fmt1(kpis.completion)}%`, 'Persentase terisi saat dikirim'],
                    ['Indeks penilaian', kpis.index === null ? '—' : `${fmt1(kpis.index)} / 100`, category(kpis.index).label],
                    ['Melaporkan kendala', `${fmt(kpis.issues)} (${fmt1(kpis.issue_rate)}%)`, 'Responden dengan catatan kendala'],
                ], { numeric: [1] }),
                paragraph(`Kelengkapan pengisian rata-rata ${fmt1(kpis.completion)}% ${Number(kpis.completion) >= 90 ? 'menunjukkan kualitas data yang sangat memadai untuk dianalisis' : 'menunjukkan masih terdapat isian yang belum lengkap sehingga interpretasi perlu dilakukan dengan cermat'}.`),
            ];
            if (trend.labels?.length) {
                const peakIndex = trend.values.indexOf(Math.max(...trend.values));
                chapterTwoChildren.push(
                    subheading('2.2', 'Perkembangan Pengisian'),
                    addFigure(2, { chart: { type: 'column' }, xAxis: { categories: trend.labels }, yAxis: { title: { text: 'Respons' } }, legend: { enabled: false }, series: [{ name: 'Respons', data: trend.values, dataLabels: { enabled: true } }] }, 680, 300, 'Perkembangan jumlah respons per periode'),
                    table(2, 'Jumlah respons per periode', ['Periode', 'Respons', 'Porsi'], trend.labels.map((label, index) => [label, fmt(trend.values[index]), `${fmt1(pct(trend.values[index], trend.values.reduce((a, b) => a + b, 0)))}%`]), { numeric: [1, 2] }),
                    el('div', { class: 'rb-callout' }, [el('strong', { text: 'INTERPRETASI' }), paragraph(`Pengisian tercatat pada ${trend.labels.length} periode dengan puncak pada ${trend.labels[peakIndex]} sebanyak ${fmt(trend.values[peakIndex])} respons. Pola ini mencerminkan jadwal pelaksanaan uji kompetensi pada periode tersebut.`)]),
                );
            }
            if (isAnnual && quarterSummaries.length) {
                const scored = quarterSummaries.filter(item => item.index !== null);
                chapterTwoChildren.push(
                    subheading('2.3', 'Perbandingan Antar Triwulan'),
                    paragraph(`Laporan tahunan ini merupakan gabungan ${meta.annualRangeLabel} ${meta.year}. Tabel berikut menunjukkan kontribusi dan capaian setiap triwulan sebelum digabungkan.`),
                    addFigure(2, {
                        chart: { type: 'column' },
                        xAxis: { categories: quarterSummaries.map(item => item.label) },
                        yAxis: [{ title: { text: 'Respons' } }, { title: { text: 'Indeks' }, max: 100, min: 0, opposite: true }],
                        series: [
                            { name: 'Respons', data: quarterSummaries.map(item => item.responses), dataLabels: { enabled: true } },
                            { name: 'Indeks', type: 'line', yAxis: 1, data: quarterSummaries.map(item => item.index), color: palette[4], dataLabels: { enabled: true, format: '{y:.1f}' } },
                        ],
                    }, 680, 300, 'Respons dan indeks per triwulan'),
                    table(2, 'Capaian per triwulan', ['Triwulan', 'Respons', 'Program', 'Indeks', 'Kategori', 'Kendala'], [
                        ...quarterSummaries.map(item => [item.label, fmt(item.responses), fmt(item.programs), fmt1(item.index), badge(item.index), `${fmt(item.issues)} (${fmt1(item.issue_rate)}%)`]),
                    ], { numeric: [1, 2, 3], foot: ['Kumulatif', fmt(kpis.responses), fmt(kpis.programs), fmt1(kpis.index), category(kpis.index).label, `${fmt(kpis.issues)} (${fmt1(kpis.issue_rate)}%)`] }),
                    el('div', { class: 'rb-callout' }, [el('strong', { text: 'INTERPRETASI' }), paragraph(scored.length >= 2
                        ? (() => {
                            const best = [...scored].sort((a, b) => b.index - a.index)[0];
                            const worst = [...scored].sort((a, b) => a.index - b.index)[0];
                            const busiest = [...quarterSummaries].sort((a, b) => b.responses - a.responses)[0];
                            return `Capaian indeks tertinggi terjadi pada ${best.label} (${fmt1(best.index)}) dan terendah pada ${worst.label} (${fmt1(worst.index)}). Volume respons terbanyak berasal dari ${busiest.label} (${fmt(busiest.responses)} respons), sehingga triwulan tersebut paling berpengaruh terhadap nilai kumulatif.`;
                        })()
                        : 'Data per triwulan belum cukup untuk dibandingkan; nilai kumulatif mengikuti triwulan yang memiliki data.')]),
                );
            }
            if (Number(attendance.registered) > 0) {
                chapterTwoChildren.push(
                    subheading(isAnnual && quarterSummaries.length ? '2.4' : '2.3', 'Kehadiran dan Partisipasi'),
                    table(2, 'Rekapitulasi kehadiran dan partisipasi', ['Indikator', 'Jumlah'], [
                        ['Peserta terdaftar', fmt(attendance.registered)],
                        ['Peserta hadir', fmt(attendance.present)],
                        ['Peserta mengisi kuesioner', fmt(attendance.participant_responses)],
                    ], { numeric: [1] }),
                    paragraph(`Tingkat kehadiran ${fmt1(pct(attendance.present, attendance.registered))}% dari peserta terdaftar, dengan tingkat pengisian kuesioner ${fmt1(pct(attendance.participant_responses, attendance.present || attendance.registered))}% dari peserta hadir.`),
                );
            }
            const chapterTwo = chapter('BAB II', 'GAMBARAN UMUM', chapterTwoChildren);

            /* Bab III */
            const chapterThreeChildren = [];
            if (scoredSections.length) {
                chapterThreeChildren.push(
                    subheading('3.1', `Ringkasan Nilai per ${GroupingNoun}`),
                    paragraph(`Penilaian dikelompokkan ke dalam ${sections.length} ${groupingNoun}${meta.groupingTitle ? ` (${meta.groupingTitle})` : ''}. Grafik berikut mengurutkan nilai setiap ${groupingNoun} dari yang tertinggi.`),
                    addFigure(3, barOptions(sortedSections.map(item => item.title), sortedSections.map(item => item.index), 'Indeks', { max: 100 }), 680, barHeight(sortedSections.length), `Nilai indeks per ${groupingNoun}`),
                    table(3, `Nilai indeks per ${groupingNoun}`, ['No', GroupingNoun, 'Butir', 'Jawaban', 'Indeks', 'Kategori'], sortedSections.map((item, index) => [index + 1, item.title, fmt(item.questions.length), fmt(item.answer_count), fmt1(item.index), badge(item.index)]), { numeric: [0, 2, 3, 4] }),
                );
                if ((book.clusterValues || []).length) {
                    chapterThreeChildren.push(table(3, 'Nilai kluster sesuai format rekap Excel', ['Kluster', 'Jumlah butir', 'Rata-rata', 'Nilai (0–100)', 'Perhitungan'], book.clusterValues.map(item => [item.title, fmt(item.question_count), item.average_score === null ? '—' : fmt1(item.average_score), fmt1(item.value), item.metric]), { numeric: [1, 2, 3] }));
                }
                chapterThreeChildren.push(el('div', { class: 'rb-callout' }, [el('strong', { text: 'INTERPRETASI' }), paragraph(`${quotedGroup(strongest.title, GroupingNoun)} memperoleh nilai tertinggi (${fmt1(strongest.index)}, ${category(strongest.index).label}), sedangkan "${weakest.title}" memperoleh nilai terendah (${fmt1(weakest.index)}, ${category(weakest.index).label}) dengan selisih ${fmt1(strongest.index - weakest.index)} poin. ${belowGood.length ? `${GroupingNoun} di bawah 70 yang perlu diprioritaskan: ${belowGood.map(item => `"${item.title}"`).join(', ')}.` : `Seluruh ${groupingNoun} berada pada kategori minimal "Baik".`}`)]));
            }

            sections.forEach((section, sectionIndex) => {
                const number = `3.${sectionIndex + 2}`;
                const questions = section.questions || [];
                const scored = questions.filter(q => q.index !== null && q.index !== undefined);
                const sorted = [...scored].sort((a, b) => b.index - a.index);
                const children = [
                    subheading(number, groupLabel(section.title)),
                    paragraph(`${GroupingNoun} ini terdiri atas ${questions.length} butir pertanyaan dengan ${fmt(section.answer_count)} jawaban terekam${section.index !== null && section.index !== undefined ? ` dan nilai ${groupingNoun} ${fmt1(section.index)} (${category(section.index).label})` : ''}.`),
                ];
                if (scored.length) {
                    children.push(addFigure(3, barOptions(scored.map(q => q.label), scored.map(q => q.index), 'Indeks', { max: 100, color: palette[(sectionIndex + 1) % palette.length] }), 680, barHeight(scored.length), `Indeks butir pada ${groupLabel(section.title)}`));
                }
                children.push(table(3, `Rincian butir ${groupLabel(section.title)}`, ['No', 'Pertanyaan', 'Respons', 'Rata-rata', 'Indeks', 'Kategori', 'Sebaran jawaban'], questions.map((q, index) => [
                    index + 1,
                    q.label,
                    fmt(q.answer_count),
                    q.average_score === null || q.average_score === undefined ? '—' : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(q.average_score),
                    fmt1(q.index),
                    badge(q.index),
                    (q.distribution || []).map(item => `${item.label}: ${fmt(item.count)} (${fmt1(item.pct)}%)`).join('; ') || '—',
                ]), { numeric: [0, 2, 3, 4] }));
                if (sorted.length) {
                    const best = sorted[0];
                    const worst = sorted[sorted.length - 1];
                    const lowItems = sorted.filter(q => q.index < 70);
                    children.push(el('div', { class: `rb-callout ${lowItems.length ? 'is-amber' : 'is-green'}` }, [el('strong', { text: 'KESIMPULAN' }), paragraph(sorted.length > 1
                        ? `Butir terkuat adalah "${best.label}" (${fmt1(best.index)}), sedangkan butir terlemah adalah "${worst.label}" (${fmt1(worst.index)}). ${lowItems.length ? `${lowItems.length} butir berada di bawah 70 dan perlu ditindaklanjuti.` : 'Seluruh butir pada kelompok ini sudah berada pada kategori minimal "Baik".'}`
                        : `Butir "${best.label}" memperoleh nilai ${fmt1(best.index)} (${category(best.index).label}).`)]));
                } else {
                    children.push(el('div', { class: 'rb-callout' }, [el('strong', { text: 'KESIMPULAN' }), paragraph(`Butir pada ${groupingNoun} ini bersifat informatif (tidak dinilai dengan indeks); sebaran jawaban ditampilkan pada tabel di atas.`)]));
                }
                chapterThreeChildren.push(...children);
            });

            const lowest = book.lowestQuestions || { labels: [], values: [] };
            if (lowest.labels?.length) {
                const totalScale = allScoredQuestions.length;
                const lowestTitle = totalScale > lowest.labels.length ? `${lowest.labels.length} Butir dengan Indeks Terendah (dari ${totalScale} butir dinilai)` : 'Butir dengan Indeks Terendah';
                chapterThreeChildren.push(
                    subheading(`3.${sections.length + 2}`, lowestTitle),
                    addFigure(3, barOptions(lowest.labels, lowest.values, 'Indeks', { max: 100, color: palette[4] }), 680, barHeight(lowest.labels.length), lowestTitle),
                    el('div', { class: 'rb-callout is-amber' }, [el('strong', { text: 'KESIMPULAN' }), paragraph(`Butir-butir ini merupakan titik terlemah dari ${totalScale} butir yang dinilai dan menjadi kandidat utama perbaikan. Butir terendah adalah "${lowest.labels[0]}" dengan indeks ${fmt1(lowest.values[0])}.`)]),
                );
            }
            if (!chapterThreeChildren.length) {
                chapterThreeChildren.push(paragraph('Belum terdapat butir penilaian pada periode dan filter yang dipilih.'));
            }
            const chapterThree = chapter('BAB III', `HASIL PENILAIAN PER ${GroupingNoun.toUpperCase()}`, chapterThreeChildren);

            /* Bab IV */
            const chapterFourChildren = [];
            breakdownEntries.forEach(([key, [title, group, kind]], entryIndex) => {
                const data = breakdowns[key];
                const labels = data.labels || [];
                const values = data.values || [];
                const categoryTotal = Number(data.category_total || labels.length);
                const responseTotal = Number(data.response_total || values.reduce((a, b) => a + b, 0));
                const shownLabels = labels.slice(0, 10);
                const shownValues = values.slice(0, 10);
                const isTop = categoryTotal > shownLabels.length;
                const heading = isTop ? `${title} — 10 Teratas dari ${fmt(categoryTotal)} Kategori` : title;
                const shownTotal = shownValues.reduce((a, b) => a + b, 0);
                const restCount = categoryTotal - shownLabels.length;
                const restValue = Math.max(0, responseTotal - shownTotal);
                const children = [
                    subheading(`4.${entryIndex + 1}`, heading),
                    paragraph(`Kelompok data: ${group}. Terdapat ${fmt(categoryTotal)} kategori ${title.toLowerCase()} dengan total ${fmt(responseTotal)} respons.${isTop ? ` Grafik menampilkan 10 kategori teratas yang mencakup ${fmt1(pct(shownTotal, responseTotal))}% dari seluruh respons.` : ''}`),
                    addFigure(4, kind === 'pie' && shownLabels.length <= 8
                        ? { chart: { type: 'pie' }, series: [{ name: 'Respons', data: shownLabels.map((label, index) => ({ name: truncate(label, 40), y: shownValues[index] })), dataLabels: { enabled: true, format: '{point.name}: {point.percentage:.1f}%' } }] }
                        : barOptions(shownLabels, shownValues, 'Respons', { color: palette[entryIndex % palette.length] }),
                        680, kind === 'pie' && shownLabels.length <= 8 ? 300 : barHeight(shownLabels.length), heading, isTop ? `Ditampilkan 10 dari ${fmt(categoryTotal)} kategori; ${fmt(restCount)} kategori lainnya menghimpun ${fmt(restValue)} respons.` : null),
                    table(4, heading, ['No', title, 'Respons', 'Porsi'], [
                        ...shownLabels.map((label, index) => [index + 1, label, fmt(shownValues[index]), `${fmt1(pct(shownValues[index], responseTotal))}%`]),
                        ...(isTop ? [['—', `Lainnya (${fmt(restCount)} kategori)`, fmt(restValue), `${fmt1(pct(restValue, responseTotal))}%`]] : []),
                    ], { numeric: [0, 2, 3], foot: ['', 'Total', fmt(responseTotal), '100%'] }),
                    el('div', { class: 'rb-callout' }, [el('strong', { text: 'INTERPRETASI' }), paragraph(describeRanking(shownLabels, shownValues))]),
                ];
                if (key === 'execution_label') {
                    const locations = book.executionLocations || {};
                    const topExecutions = shownLabels.slice(0, 5).filter(label => (locations[label]?.labels || []).length);
                    if (topExecutions.length) {
                        children.push(
                            el('h4', { text: 'Rincian lokasi pelaksanaan pada 5 pelaksana terbesar' }),
                            table(4, 'Rincian lokasi per pelaksana', ['Pelaksana', 'Lokasi / TUK', 'Respons'], topExecutions.flatMap(label => (locations[label].labels || []).slice(0, 5).map((location, index) => [index === 0 ? label : '', location, fmt(locations[label].values[index])])), { numeric: [2] }),
                            el('p', { class: 'rb-table-note', text: 'Setiap pelaksana ditampilkan maksimal 5 lokasi dengan respons terbanyak.' }),
                        );
                    }
                }
                chapterFourChildren.push(...children);
            });
            if (!chapterFourChildren.length) {
                chapterFourChildren.push(paragraph('Belum terdapat data profil responden pada periode ini.'));
            }
            const chapterFour = chapter('BAB IV', 'PROFIL RESPONDEN DAN PENYELENGGARAAN', chapterFourChildren);

            /* Bab V */
            const chapterFiveChildren = [
                subheading('5.1', 'Proporsi Kendala'),
                paragraph(`Dari ${fmt(kpis.responses)} responden, ${fmt(kpis.issues)} responden (${fmt1(kpis.issue_rate)}%) melaporkan kendala pelaksanaan, sedangkan ${fmt(Math.max(0, kpis.responses - kpis.issues))} responden (${fmt1(100 - Number(kpis.issue_rate || 0))}%) tidak melaporkan kendala.`),
            ];
            if (Number(kpis.responses) > 0) {
                chapterFiveChildren.push(addFigure(5, { chart: { type: 'pie' }, series: [{ name: 'Responden', data: [{ name: 'Tanpa kendala', y: Math.max(0, kpis.responses - kpis.issues), color: palette[7] }, { name: 'Melaporkan kendala', y: kpis.issues, color: palette[4] }], dataLabels: { enabled: true, format: '{point.name}: {point.percentage:.1f}%' } }] }, 680, 280, 'Proporsi responden yang melaporkan kendala'));
            }
            if (handlers.labels?.length) {
                chapterFiveChildren.push(
                    subheading('5.2', 'Petugas Penanganan Kendala'),
                    addFigure(5, barOptions(handlers.labels, handlers.values, 'Kendala', { color: palette[3] }), 680, barHeight(handlers.labels.length), 'Petugas penanganan kendala'),
                    table(5, 'Petugas penanganan kendala', ['No', 'Petugas', 'Kendala ditangani'], handlers.labels.map((label, index) => [index + 1, label, fmt(handlers.values[index])]), { numeric: [0, 2] }),
                );
            }
            chapterFiveChildren.push(el('div', { class: `rb-callout ${Number(kpis.issue_rate) > 5 ? 'is-amber' : 'is-green'}` }, [el('strong', { text: 'KESIMPULAN' }), paragraph(Number(kpis.issue_rate) > 5
                ? `Tingkat kendala ${fmt1(kpis.issue_rate)}% melebihi ambang perhatian 5%. Diperlukan penelusuran penyebab kendala pada program dengan laporan terbanyak dan penguatan kesiapan teknis sebelum pelaksanaan.`
                : `Tingkat kendala ${fmt1(kpis.issue_rate)}% masih berada dalam batas wajar (≤ 5%). Penanganan kendala tetap perlu didokumentasikan untuk pencegahan berulang.`)]));
            const chapterFive = chapter('BAB V', 'KENDALA PELAKSANAAN', chapterFiveChildren);

            /* Bab VI */
            const conclusions = [];
            conclusions.push(kpis.index === null
                ? 'Indeks penilaian belum dapat dihitung pada periode ini karena belum ada butir skala yang terisi.'
                : `Secara umum penyelenggaraan uji kompetensi dinilai "${category(kpis.index).label}" dengan indeks ${fmt1(kpis.index)} dari 100 berdasarkan ${fmt(kpis.responses)} respons ${meta.audience.toLowerCase()}.`);
            if (strongest) conclusions.push(`Aspek paling kuat adalah ${quotedGroup(strongest.title)} (${fmt1(strongest.index)}), sedangkan aspek paling lemah adalah "${weakest.title}" (${fmt1(weakest.index)}).`);
            conclusions.push(`Tingkat kendala pelaksanaan sebesar ${fmt1(kpis.issue_rate)}% ${Number(kpis.issue_rate) > 5 ? 'memerlukan perhatian khusus' : 'masih terkendali'}.`);
            if (isAnnual && quarterSummaries.length) conclusions.push(`Nilai tahunan merupakan hasil gabungan ${meta.annualRangeLabel} ${meta.year} dan mencerminkan capaian kumulatif sepanjang tahun berjalan.`);

            const recommendations = [];
            belowGood.forEach(section => recommendations.push(`Menyusun rencana perbaikan untuk ${quotedGroup(section.title)} (indeks ${fmt1(section.index)}), dimulai dari butir dengan nilai terendah.`));
            if (lowest.labels?.length) recommendations.push(`Menindaklanjuti butir terendah "${lowest.labels[0]}" (${fmt1(lowest.values[0])}) melalui koordinasi dengan pelaksana terkait.`);
            if (Number(kpis.issue_rate) > 5) recommendations.push('Memperkuat kesiapan teknis dan prosedur penanganan kendala sebelum pelaksanaan ujian.');
            if (Number(kpis.completion) < 90) recommendations.push('Mendorong kelengkapan pengisian kuesioner agar data evaluasi lebih representatif.');
            if (!recommendations.length) recommendations.push('Mempertahankan kualitas penyelenggaraan yang sudah baik dan menjadikan praktik pada aspek dengan nilai tertinggi sebagai acuan.');
            recommendations.push('Melakukan pemantauan berkala setiap triwulan untuk melihat dampak tindak lanjut perbaikan.');

            const chapterSix = chapter('BAB VI', 'KESIMPULAN DAN REKOMENDASI', [
                subheading('6.1', 'Kesimpulan'),
                el('ol', {}, conclusions.map(text => el('li', { text }))),
                subheading('6.2', 'Rekomendasi'),
                el('ol', {}, recommendations.map(text => el('li', { text }))),
                subheading('6.3', 'Penutup'),
                paragraph(`Demikian ${bookTitle} Hasil Kuesioner ${meta.audience} ini disusun. Laporan diharapkan menjadi dasar evaluasi dan pengambilan kebijakan untuk meningkatkan mutu penyelenggaraan uji kompetensi pada periode berikutnya.`),
                el('div', { class: 'rb-closing', text: 'Catatan: laporan ini disusun otomatis dari data agregat sistem. Identitas dan jawaban individual responden tidak disertakan. Kategori interpretasi digunakan sebagai panduan membaca nilai indeks.' }),
            ]);

            /* Daftar isi, daftar gambar, dan daftar tabel (nomor halaman diisi setelah paginasi) */
            const tocRow = (label, target, rowClass) => el('tr', { class: rowClass, 'data-toc-target': target }, [
                el('td', { class: 'rb-toc-label' }, el('div', { class: 'rb-toc-line' }, [el('span', { class: 'rb-toc-text', text: label }), el('span', { class: 'rb-toc-dots' })])),
                el('td', { class: 'rb-toc-page' }),
            ]);
            const tocTable = rows => el('table', { class: 'rb-toc' }, el('tbody', {}, rows));
            const frontSection = (id, title, children) => el('section', { 'data-rb-part': 'front', id }, [
                el('h2', { class: 'rb-front-title', text: title }),
                el('div', { class: 'rb-title-rule' }),
                ...children,
            ]);
            const figureIndex = figureList.length ? frontSection('rb-front-figures', 'DAFTAR GAMBAR', [tocTable(figureList.map(item => tocRow(item.caption, item.id, 'is-list')))]) : null;
            const tableIndex = tableList.length ? frontSection('rb-front-tables', 'DAFTAR TABEL', [tocTable(tableList.map(item => tocRow(item.caption, item.id, 'is-list')))]) : null;
            const bodySections = [executive, chapterOne, chapterTwo, chapterThree, chapterFour, chapterFive, chapterSix];
            const entriesById = new Map(tocEntries.map(entry => [entry.id, entry]));
            const orderedEntries = bodySections.flatMap(section => [section, ...section.querySelectorAll('[id^="rb-anchor-"]')])
                .map(node => entriesById.get(node.id))
                .filter(Boolean);
            const toc = frontSection('rb-front-toc', 'DAFTAR ISI', [tocTable([
                tocRow('KATA PENGANTAR', 'rb-front-foreword', 'is-chapter'),
                tocRow('DAFTAR ISI', 'rb-front-toc', 'is-chapter'),
                figureIndex ? tocRow('DAFTAR GAMBAR', 'rb-front-figures', 'is-chapter') : null,
                tableIndex ? tocRow('DAFTAR TABEL', 'rb-front-tables', 'is-chapter') : null,
                ...orderedEntries.map(entry => tocRow(entry.label, entry.id, entry.level === 'chapter' ? 'is-chapter' : 'is-sub')),
            ])]);

            for (let index = 0; index < chartJobs.length; index += 1) {
                const job = chartJobs[index];
                job.image.src = await chartToImage(job.options, job.width, job.height);
                await new Promise(resolve => {
                    if (job.image.complete) { resolve(); return; }
                    job.image.addEventListener('load', resolve, { once: true });
                    job.image.addEventListener('error', resolve, { once: true });
                    window.setTimeout(resolve, 3000);
                });
                onChartProgress(index + 1, chartJobs.length);
            }

            return { sections: [cover, foreword, toc, figureIndex, tableIndex, ...bodySections].filter(Boolean), runningTitle: `${bookTitle} · Hasil Kuesioner ${meta.audience}` };
        };

        /* ---------- Paginasi A4 ---------- */
        const SHEET_WIDTH = 794;
        const SHEET_HEIGHT = 1123;
        const FLOW_HEIGHT = SHEET_HEIGHT - 68 - 78;
        const toRoman = number => [[1000, 'm'], [900, 'cm'], [500, 'd'], [400, 'cd'], [100, 'c'], [90, 'xc'], [50, 'l'], [40, 'xl'], [10, 'x'], [9, 'ix'], [5, 'v'], [4, 'iv'], [1, 'i']]
            .reduce(([rest, output], [value, symbol]) => {
                while (rest >= value) { rest -= value; output += symbol; }
                return [rest, output];
            }, [number, ''])[1];
        const keepsWithNext = node => node.matches('h2, h3, h4, .rb-title-rule, .rb-chapter-kicker, .rb-mark');

        /**
         * Menyusun setiap bagian buku ke dalam lembar A4 berukuran tetap. Tabel dan daftar panjang
         * dipecah per baris (dengan judul "lanjutan"), judul selalu ikut ke halaman berikutnya
         * bersama isinya, sehingga nomor halaman daftar isi sama persis dengan hasil PDF.
         */
        const paginateBook = (sections, staging) => {
            const sheets = [];
            let flow = null;
            let currentPart = 'body';

            const newSheet = () => {
                const sheet = el('div', { class: `rb-book rb-sheet${currentPart === 'cover' ? ' is-cover' : ''}` });
                flow = el('div', { class: 'rb-sheet-flow' });
                sheet.append(flow);
                staging.append(sheet);
                sheets.push({ sheet, part: currentPart });
            };
            const fits = () => flow.offsetHeight <= FLOW_HEIGHT;
            const breakPage = () => {
                const children = Array.from(flow.children);
                const carries = index => keepsWithNext(children[index])
                    || (children[index].matches('p') && index > 0 && children[index - 1].matches('h3, h4'));
                let keep = children.length;
                while (keep > 0 && carries(keep - 1)) keep -= 1;
                if (keep === 0) return false;
                const carried = children.slice(keep);
                newSheet();
                carried.forEach(node => flow.append(node));
                return true;
            };
            const placeAtomic = node => {
                flow.append(node);
                if (fits() || flow.children.length === 1) return;
                node.remove();
                breakPage();
                flow.append(node);
                if (!fits() && node.matches('figure')) {
                    const image = node.querySelector('img');
                    const room = FLOW_HEIGHT - (flow.offsetHeight - image.offsetHeight) - 4;
                    if (image && room > 160) {
                        image.style.width = 'auto';
                        image.style.maxWidth = '100%';
                        image.style.height = `${room}px`;
                        image.style.margin = '0 auto';
                    }
                }
            };
            const placeTable = table => {
                const body = table.tBodies[0];
                const rows = body ? Array.from(body.rows) : [];
                if (rows.length < 2) { placeAtomic(table); return; }
                const foot = table.tFoot;
                const captionText = table.caption?.textContent || '';
                rows.forEach(row => row.remove());
                foot?.remove();
                const continuation = () => {
                    const next = table.cloneNode(false);
                    next.removeAttribute('id');
                    if (captionText) next.append(el('caption', { text: `${captionText} (lanjutan)` }));
                    if (table.tHead) next.append(table.tHead.cloneNode(true));
                    next.append(el('tbody'));
                    return next;
                };
                let current = table;
                flow.append(current);
                const moveCurrentToNextPage = () => {
                    current.remove();
                    if (!breakPage()) newSheet();
                    flow.append(current);
                };
                rows.forEach(row => {
                    current.tBodies[0].append(row);
                    if (fits()) return;
                    row.remove();
                    if (!current.tBodies[0].rows.length) {
                        moveCurrentToNextPage();
                        current.tBodies[0].append(row);
                        return;
                    }
                    newSheet();
                    current = continuation();
                    flow.append(current);
                    current.tBodies[0].append(row);
                });
                if (foot) {
                    current.append(foot);
                    if (!fits()) {
                        foot.remove();
                        const bodyRows = current.tBodies[0].rows;
                        if (bodyRows.length > 1) {
                            const lastRow = bodyRows[bodyRows.length - 1];
                            lastRow.remove();
                            newSheet();
                            current = continuation();
                            flow.append(current);
                            current.tBodies[0].append(lastRow);
                        } else {
                            moveCurrentToNextPage();
                        }
                        current.append(foot);
                    }
                }
            };
            const placeList = list => {
                const items = Array.from(list.children);
                if (items.length < 2) { placeAtomic(list); return; }
                items.forEach(item => item.remove());
                let current = list;
                let placed = 0;
                flow.append(current);
                items.forEach(item => {
                    current.append(item);
                    if (!fits()) {
                        item.remove();
                        if (!current.children.length) {
                            current.remove();
                            if (!breakPage()) newSheet();
                            flow.append(current);
                        } else {
                            newSheet();
                            current = list.cloneNode(false);
                            current.removeAttribute('id');
                            if (list.tagName === 'OL') current.setAttribute('start', String(placed + 1));
                            flow.append(current);
                        }
                        current.append(item);
                    }
                    placed += 1;
                });
            };

            sections.forEach(section => {
                currentPart = section.dataset.rbPart || 'body';
                newSheet();
                if (currentPart === 'cover') {
                    flow.append(section);
                    return;
                }
                const blocks = Array.from(section.children);
                if (section.id) flow.append(el('span', { class: 'rb-mark', id: section.id }));
                blocks.forEach(block => {
                    if (block.matches('table')) placeTable(block);
                    else if (block.matches('ol, ul')) placeList(block);
                    else placeAtomic(block);
                });
            });

            return sheets;
        };

        /** Memberi nomor halaman (romawi untuk bagian awal, angka mulai dari Ringkasan Eksekutif), kepala halaman, dan mengisi daftar isi. */
        const numberSheets = (sheets, staging, runningTitle) => {
            let frontNumber = 0;
            let bodyNumber = 0;
            const pageById = new Map();
            sheets.forEach(info => {
                if (info.part === 'cover') return;
                info.label = info.part === 'front' ? toRoman(++frontNumber) : String(++bodyNumber);
                info.sheet.querySelectorAll('[id]').forEach(node => {
                    if (!pageById.has(node.id)) pageById.set(node.id, info.label);
                });
                if (info.part === 'body') {
                    info.sheet.prepend(el('div', { class: 'rb-sheet-head' }, [el('span', { text: runningTitle }), el('span', { text: meta.level || '' })]));
                }
                info.sheet.append(el('div', { class: 'rb-sheet-foot', text: info.label }));
            });
            staging.querySelectorAll('[data-toc-target]').forEach(row => {
                const cell = row.querySelector('.rb-toc-page');
                if (cell) cell.textContent = pageById.get(row.dataset.tocTarget) || '';
            });
            return pageById;
        };

        /* ---------- Ekspor PDF ---------- */
        let isExporting = false;

        const exportBook = async () => {
            if (isExporting) return;
            const pdfLibrary = window.html2pdf || (typeof html2pdf !== 'undefined' ? html2pdf : null);
            if (typeof pdfLibrary !== 'function' || !window.Highcharts) {
                setStatus('Komponen PDF belum siap. Muat ulang halaman lalu coba kembali.', true);
                return;
            }
            isExporting = true;
            exportButton.disabled = true;
            setStatus('');
            let staging = null;

            try {
                setProgress(3, 'Menyiapkan data laporan…', 'data');
                book.quarterSummaries = [];
                if (meta.periodType === 'year') {
                    setProgress(5, 'Mengambil ringkasan setiap triwulan…', 'data');
                    const wireId = card.closest('[wire\\:id]')?.getAttribute('wire:id');
                    const component = wireId && window.Livewire?.find ? window.Livewire.find(wireId) : null;
                    if (component?.call) {
                        book.quarterSummaries = await component.call('annualQuarterSummaries') || [];
                    }
                }
                setProgress(10, 'Membuat grafik laporan…', 'charts');

                const { sections, runningTitle } = await buildBook((done, total) => {
                    setProgress(10 + (done / Math.max(total, 1)) * 40, `Membuat grafik ${done} dari ${total}…`, 'charts');
                });

                setProgress(52, 'Menyusun halaman dan nomor halaman…', 'layout');
                staging = el('div', { class: 'rb-staging', 'aria-hidden': 'true' });
                document.body.append(staging);
                if (document.fonts?.ready) await document.fonts.ready;
                const sheets = paginateBook(sections, staging);
                numberSheets(sheets, staging, runningTitle);
                await new Promise(resolve => window.setTimeout(resolve, 50));

                const kind = meta.periodType === 'year' ? `tahunan-${meta.year}` : `tw${meta.quarter}-${meta.year}`;
                const filename = `buku-laporan-${meta.audience}-${kind}`.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.pdf';
                const jsPdfOptions = { unit: 'mm', format: 'a4', orientation: 'portrait', compress: true };
                const pdfWorker = pdfLibrary().set({ margin: 0, jsPDF: jsPdfOptions, html2canvas: { scale: 1, logging: false } })
                    .from(el('div', { style: 'width:8px;height:8px;background:#fff' }));
                await pdfWorker.toPdf();
                const pdf = await pdfWorker.get('pdf');
                while (pdf.internal.getNumberOfPages() > 1) pdf.deletePage(pdf.internal.getNumberOfPages());
                const pageWidth = pdf.internal.pageSize.getWidth();
                const pageHeight = pdf.internal.pageSize.getHeight();

                for (let index = 0; index < sheets.length; index += 1) {
                    setProgress(55 + (index / sheets.length) * 40, `Merender halaman ${index + 1} dari ${sheets.length}…`, 'pdf');
                    const worker = pdfLibrary().set({
                        margin: 0,
                        jsPDF: jsPdfOptions,
                        html2canvas: { scale: 2, useCORS: true, logging: false, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0, width: SHEET_WIDTH, height: SHEET_HEIGHT },
                    }).from(sheets[index].sheet);
                    await worker.toCanvas();
                    const canvas = await worker.get('canvas');
                    if (index > 0) pdf.addPage();
                    pdf.setPage(index + 1);
                    pdf.addImage(canvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, pageWidth, pageHeight, undefined, 'FAST');
                    document.querySelectorAll('.html2pdf__overlay').forEach(node => node.remove());
                }

                setProgress(97, 'Menyimpan berkas PDF…', 'pdf');
                pdf.save(filename);
                setProgress(100, `Buku laporan berhasil diunduh (${sheets.length} halaman).`, 'done');
                progressPanel.classList.add('is-success');
                setStatus(`Berkas ${filename} tersimpan di folder unduhan Anda.`);
            } catch (error) {
                console.error('Gagal menyusun buku laporan:', error);
                stopCreep();
                progressPanel.hidden = false;
                progressPanel.classList.add('is-error');
                progressStep.textContent = 'Buku laporan gagal disusun.';
                setStatus('Buku laporan gagal disusun. Muat ulang halaman lalu coba kembali.', true);
            } finally {
                staging?.remove();
                document.querySelectorAll('.html2pdf__overlay').forEach(node => node.remove());
                exportButton.disabled = false;
                isExporting = false;
            }
        };

        exportButton?.addEventListener('click', exportBook);

        const url = new URL(window.location.href);
        if (url.searchParams.get('unduh') === '1') {
            url.searchParams.delete('unduh');
            url.searchParams.delete('report_download_period');
            window.history.replaceState(window.history.state, '', url.toString());
            if (!exportButton.hidden) {
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                const start = () => window.setTimeout(exportBook, 300);
                if (document.readyState === 'complete') start(); else window.addEventListener('load', start, { once: true });
            }
        }
    })();
</script>
