<style>
    .kuk-report {
        --kr-ink: #172b4d;
        --kr-muted: #6b7b91;
        --kr-line: #e5ebf4;
        --kr-blue: #4169e1;
        --kr-bg: #f8faff;
        color: var(--kr-ink);
    }
    .report-hero {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        overflow: hidden;
        padding: 28px 32px;
        border-radius: 24px;
        background: linear-gradient(118deg, #122e68 0%, #244fbd 58%, #4978ef 100%);
        color: white;
        box-shadow: 0 16px 40px #214dbb20;
    }
    .report-hero:after {
        content: "";
        position: absolute;
        width: 380px;
        height: 380px;
        right: 9%;
        top: -265px;
        border: 1px solid #ffffff20;
        border-radius: 50%;
        box-shadow: 0 0 0 34px #ffffff08, 0 0 0 68px #ffffff06;
        pointer-events: none;
    }
    .report-hero-copy {
        position: relative;
        z-index: 1;
        max-width: 740px;
    }
    .report-eyebrow, .panel-overline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .13em;
    }
    .report-eyebrow {
        color: #dce8ff;
    }
    .eyebrow-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #86efac;
        box-shadow: 0 0 0 4px #86efac22;
    }
    .report-hero h1 {
        margin: 9px 0 9px;
        font-size: clamp(23px, 3vw, 34px);
        line-height: 1.15;
        font-weight: 750;
        letter-spacing: -.045em;
        color: white;
    }
    .report-hero p {
        max-width: 720px;
        margin: 0;
        color: #e0eaff;
        font-size: 13px;
        line-height: 1.75;
    }
    .report-context {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 17px;
    }
    .report-context span {
        padding: 7px 11px;
        border: 1px solid #ffffff2b;
        border-radius: 999px;
        background: #ffffff0e;
        color: #eff5ff;
        font-size: 10px;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .hero-mark {
        position: relative;
        z-index: 1;
        width: 152px;
        height: 142px;
        flex: none;
        display: grid;
        place-items: center;
        margin-right: 16px;
    }
    .hero-mark-ring {
        position: absolute;
        border: 1px solid #ffffff30;
        border-radius: 50%;
    }
    .ring-one {
        width: 140px;
        height: 140px;
    }
    .ring-two {
        width: 100px;
        height: 100px;
        border-style: dashed;
    }
    .hero-mark-center {
        width: 64px;
        height: 64px;
        border-radius: 22px;
        display: grid;
        place-items: center;
        background: #ffffff1c;
        border: 1px solid #ffffff45;
        color: white;
        backdrop-filter: blur(6px);
    }
    .hero-float {
        position: absolute;
        width: 32px;
        height: 32px;
        display: grid;
        place-items: center;
        background: #fff;
        color: #2756c7;
        border-radius: 11px;
        box-shadow: 0 8px 18px #09245a35;
    }
    .float-one {
        top: 9px;
        right: 5px;
    }
    .float-two {
        left: 2px;
        bottom: 7px;
    }

    .report-filters, .report-panel, .report-kpi, .report-empty, .section-accordion {
        background: var(--filament-card-bg, #fff);
        border: 1px solid var(--kr-line);
        border-radius: 18px;
        box-shadow: 0 3px 12px #172b4d04;
    }
    .report-filters {
        padding: 18px 20px;
    }
    .filter-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
    }
    .filter-heading div {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .filter-heading strong {
        font-size: 13px;
    }
    .filter-heading span {
        font-size: 11px;
        color: var(--kr-muted);
    }
    .reset-filter {
        font-size: 11px;
        font-weight: 700;
        color: var(--kr-blue);
    }
    .filter-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        align-items: end;
    }
    .filter-fields label {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 6px;
    }
    .filter-fields label span {
        font-size: 10px;
        font-weight: 750;
        color: #596b84;
    }
    .filter-fields select, .filter-fields input[type=date], .filter-fields input[type=number] {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 0 11px;
        border: 1px solid #dce4f0;
        border-radius: 11px;
        background: #fff;
        color: #273c5c;
        font-size: 12px;
        outline: none;
    }
    .filter-fields select:focus, .filter-fields input[type=date]:focus {
        border-color: #7195f4;
        box-shadow: 0 0 0 3px #4169e118;
    }
    .filter-fields .date-field[hidden], .filter-fields .calendar-field[hidden] {
        display: none;
    }

    .filter-dropdown-wrap {
        position: relative;
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 6px;
    }
    .filter-field-label {
        font-size: 10px;
        font-weight: 750;
        color: #596b84;
    }
    .filter-fixed-level {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .filter-fixed-value {
        display: flex;
        align-items: center;
        min-height: 42px;
        padding: 0 11px;
        border: 1px dashed #dce4f0;
        border-radius: 11px;
        background: #f6f8fc;
        color: #273c5c;
        font-size: 12px;
        font-weight: 700;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .filter-dropdown-trigger {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 0 11px;
        border: 1px solid #dce4f0;
        border-radius: 11px;
        background: #fff;
        color: #273c5c;
        font-size: 12px;
        outline: none;
        cursor: pointer;
        text-align: left;
    }
    .filter-dropdown-trigger:focus {
        border-color: #7195f4;
        box-shadow: 0 0 0 3px #4169e118;
    }
    .filter-trigger-text {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .filter-count-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 7px;
        border-radius: 999px;
        background: #edf3ff;
        color: #315ee7;
        font-size: 10px;
        font-weight: 800;
        flex: none;
    }
    .filter-chevron {
        color: #8090a5;
        transition: transform .2s;
        flex: none;
    }
    .filter-dropdown-panel {
        position: absolute;
        top: calc(100% + 5px);
        left: 0;
        right: 0;
        z-index: 50;
        max-height: 280px;
        display: flex;
        flex-direction: column;
        border: 1px solid #dce4f0;
        border-radius: 13px;
        background: #fff;
        box-shadow: 0 12px 30px #091e421a;
        overflow: hidden;
    }
    .filter-panel-search {
        padding: 8px;
        border-bottom: 1px solid #eef2f7;
    }
    .filter-search-input {
        width: 100%;
        height: 32px;
        padding: 0 10px;
        border: 1px solid #dce4f0;
        border-radius: 8px;
        font-size: 11px;
        outline: none;
    }
    .filter-search-input:focus {
        border-color: #7195f4;
    }
    .filter-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px;
        border-bottom: 1px solid #eef2f7;
        background: #f8faff;
        font-size: 11px;
    }
    .panel-counter {
        color: #6b7b91;
        font-weight: 600;
        font-size: 10px;
    }
    .panel-quick-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .panel-quick-actions .divider {
        color: #cbd5e1;
        font-size: 10px;
    }
    .quick-btn {
        border: 0;
        background: transparent;
        padding: 0;
        color: #315ee7;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
    }
    .quick-btn:hover {
        text-decoration: underline;
    }
    .filter-options-list {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 6px;
        overflow-y: auto;
        max-height: 190px;
    }
    .filter-option-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 8px;
        border-radius: 7px;
        cursor: pointer;
        font-size: 11px;
        color: #273c5c;
    }
    .filter-option-item:hover {
        background: #f1f5fd;
    }
    .filter-checkbox {
        width: 15px;
        height: 15px;
        border-radius: 4px;
        accent-color: #315ee7;
        cursor: pointer;
    }
    .filter-option-name {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .filter-option-empty {
        padding: 12px;
        text-align: center;
        color: #8996a9;
        font-size: 11px;
    }

    .apply-filter {
        display: inline-flex;
        grid-column: 1/-1;
        justify-self: start;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 42px;
        padding: 0 15px;
        border: 0;
        border-radius: 11px;
        background: #315ee7;
        color: white;
        font-size: 11px;
        font-weight: 750;
        white-space: nowrap;
        cursor: pointer;
    }
    .apply-filter:hover {
        background: #244fc9;
    }

    /* KPI Cards Grid */
    .report-kpis {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 13px;
    }
    @media (min-width: 1280px) {
        .report-kpis {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }
    }
    .report-kpi {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 18px 16px;
        min-width: 0;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .report-kpi:hover {
        box-shadow: 0 6px 18px #172b4d08;
    }
    .kpi-icon {
        width: 40px;
        height: 40px;
        display: grid;
        place-items: center;
        border-radius: 13px;
        flex: none;
    }
    .kpi-blue { background: #edf3ff; color: #315ee7; }
    .kpi-violet { background: #f2edff; color: #7954d8; }
    .kpi-teal { background: #e8faf7; color: #078776; }
    .kpi-amber { background: #fff5e6; color: #b76b0c; }
    .kpi-green { background: #e7f8ee; color: #0a8a4b; }
    .kpi-red { background: #fdecec; color: #c53030; }

    .report-kpi > div {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .report-kpi > div > span {
        font-size: 11px;
        color: var(--kr-muted);
        line-height: 1.4;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .report-kpi strong {
        margin-top: 5px;
        font-size: 26px;
        line-height: 1.1;
        letter-spacing: -.045em;
        font-weight: 780;
    }
    .report-kpi small {
        margin-top: 5px;
        color: #8996a9;
        font-size: 10px;
        line-height: 1.4;
    }
    .report-kpi .kpi-percent {
        display: inline;
        margin: 0;
        font-size: 13px;
        color: var(--kr-muted);
        letter-spacing: 0;
    }

    /* Charts & Panels — Asymmetric 12-Column Bento Hierarchy */
    .report-chart-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 460px), 1fr));
        gap: 16px;
    }
    .report-bento-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 16px;
        align-items: stretch;
    }
    .bento-span-12 { grid-column: span 12 / span 12; }
    .bento-span-8 { grid-column: span 12 / span 12; }
    .bento-span-7 { grid-column: span 12 / span 12; }
    .bento-span-6 { grid-column: span 12 / span 12; }
    .bento-span-5 { grid-column: span 12 / span 12; }
    .bento-span-4 { grid-column: span 12 / span 12; }

    @media (min-width: 1024px) {
        .bento-span-8 { grid-column: span 8 / span 8; }
        .bento-span-7 { grid-column: span 7 / span 7; }
        .bento-span-6 { grid-column: span 6 / span 6; }
        .bento-span-5 { grid-column: span 5 / span 5; }
        .bento-span-4 { grid-column: span 4 / span 4; }
    }

    .report-panel {
        position: relative;
        padding: 20px;
        min-width: 0;
        overflow: hidden;
    }
    .panel-accent-primary {
        border-top: 3px solid #315ee7;
        box-shadow: 0 8px 24px rgba(49, 94, 231, 0.06);
    }
    .panel-accent-emerald {
        border-top: 3px solid #10b981;
        box-shadow: 0 8px 24px rgba(16, 185, 129, 0.06);
    }
    .panel-accent-amber {
        border-top: 3px solid #f59e0b;
        box-shadow: 0 8px 24px rgba(245, 158, 11, 0.06);
    }
    .panel-full-matrix {
        border-left: 4px solid #4169e1;
    }
    .overline-dot {
        display: inline-block;
        width: 6px;
        height: 6px;
        border-radius: 999px;
    }
    .overline-dot.blue { background: #315ee7; }
    .overline-dot.green { background: #10b981; }
    .overline-dot.red { background: #ef4444; }
    .overline-dot.violet { background: #7c3aed; }
    .panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
    }
    .panel-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .chart-header-menu-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid var(--kr-line);
        border-radius: 9px;
        background: #ffffff;
        color: #64748b;
        cursor: pointer;
        transition: all .15s ease;
    }
    .chart-header-menu-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
        border-color: #cbd5e1;
    }
    .chart-header-menu-btn:focus-visible {
        outline: 2px solid #3b82f6;
        outline-offset: 2px;
    }
    .panel-overline {
        color: #6580ba;
        font-size: 9px;
    }
    .panel-heading h2, .detail-heading h2 {
        margin: 5px 0 4px;
        font-size: 16px;
        font-weight: 760;
        letter-spacing: -.025em;
        color: var(--kr-ink);
    }
    .panel-heading p, .detail-heading p {
        margin: 0;
        color: var(--kr-muted);
        font-size: 11px;
        line-height: 1.55;
    }
    .panel-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 9px;
        border-radius: 9px;
        background: #eef4ff;
        color: #315ee7;
        font-size: 10px;
        font-weight: 750;
        white-space: nowrap;
    }
    .panel-badge.neutral {
        background: #f1f4f8;
        color: #68788e;
    }
    .chart-area {
        position: relative;
        width: 100%;
        min-width: 0;
    }
    .chart-trend {
        height: 290px;
        margin-top: 8px;
    }
    .chart-trend-hero {
        height: 330px;
        margin-top: 10px;
    }
    .chart-pie-featured {
        height: 330px;
        margin-top: 10px;
    }
    .chart-bars {
        height: 290px;
        margin-top: 8px;
    }
    .chart-score {
        height: 280px;
        margin-top: 8px;
    }
    .chart-wide {
        height: 330px;
        margin-top: 8px;
    }
    .chart-stack {
        margin-top: 8px;
    }
    .chart-bd {
        height: 290px;
        margin-top: 8px;
    }
    .report-bd-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }
    .report-drilldown-panel.col-span-full {
        grid-column: 1 / -1;
    }
    .drilldown-heading-wrap {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .drilldown-trail {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .drilldown-crumb {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #2563eb;
        font-weight: 700;
        font-size: 10px;
        letter-spacing: .02em;
        text-transform: uppercase;
    }
    .drilldown-crumb-text {
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .drilldown-subtitle {
        margin: 0;
        font-size: 11.5px;
        color: var(--kr-mute);
    }
    .drilldown-hint {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: 600;
        color: #4b6cb7;
    }
    .drilldown-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 650;
        cursor: pointer;
        transition: all .15s ease;
        line-height: 1.3;
        white-space: nowrap;
    }
    .drilldown-back-btn {
        background: #eef4ff;
        border: 1px solid #c7d9fe;
        color: #2563eb;
    }
    .drilldown-back-btn:hover {
        background: #dbeafe;
        color: #1d4ed8;
        border-color: #93c5fd;
    }
    .drilldown-limit-toggle {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid var(--kr-line);
        border-radius: 8px;
        padding: 2px;
        gap: 2px;
    }
    .drilldown-pill {
        padding: 3px 8px;
        font-size: 11px;
        font-weight: 650;
        border-radius: 6px;
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        transition: all .15s ease;
        line-height: 1.2;
    }
    .drilldown-pill:hover {
        color: #0f172a;
    }
    .drilldown-pill.is-active {
        background: #ffffff;
        color: #2563eb;
        font-weight: 750;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }
    #rp-section-unified-panel,
    .report-drilldown-panel {
        container-type: inline-size;
    }
    @container (max-width: 560px) {
        #rp-section-unified-panel .panel-heading,
        .report-drilldown-panel .panel-heading {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }
        #rp-section-unified-panel .drilldown-heading-wrap,
        .report-drilldown-panel .drilldown-heading-wrap,
        #rp-section-unified-panel .panel-header-actions,
        .report-drilldown-panel .panel-header-actions {
            width: 100%;
            min-width: 0;
        }
        #rp-section-unified-panel .drilldown-trail,
        .report-drilldown-panel .drilldown-trail {
            flex-wrap: wrap;
        }
        #rp-section-unified-panel .panel-header-actions,
        .report-drilldown-panel .panel-header-actions {
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        #rp-section-unified-panel .drilldown-limit-toggle,
        .report-drilldown-panel .drilldown-limit-toggle {
            max-width: 100%;
            flex-wrap: wrap;
        }
        #rp-section-unified-panel .chart-header-menu-btn,
        .report-drilldown-panel .chart-header-menu-btn {
            margin-left: auto;
        }
    }
    .chart-fs-drilldown-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 9px;
        background: #2563eb;
        border: 1px solid #1d4ed8;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all .15s ease;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
    }
    .chart-fs-drilldown-btn:hover {
        background: #1d4ed8;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.45);
    }
    .chart-fs-limit-toggle {
        display: inline-flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        padding: 2px;
        gap: 2px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        height: 34px;
        box-sizing: border-box;
    }
    .chart-fs-limit-toggle .drilldown-pill {
        height: 28px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        font-size: 11px;
    }
    .chart-instant-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        font-size: 10.5px;
        font-weight: 750;
        color: #059669;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 9999px;
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.15);
        animation: kukBadgePopIn .18s cubic-bezier(0.16, 1, 0.3, 1);
        transition: opacity .25s ease;
        line-height: 1.2;
    }
    .chart-instant-badge[hidden] {
        display: none !important;
    }
    @keyframes kukBadgePopIn {
        from { transform: scale(0.92); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .drilldown-progress-container {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 8px 14px;
        margin: 0 0 10px 0;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        transition: opacity .25s ease;
    }
    .drilldown-progress-line {
        position: relative;
        width: 100%;
        height: 4px;
        background: #e2e8f0;
        border-radius: 9999px;
        overflow: hidden;
    }
    .drilldown-progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #3b82f6, #10b981);
        border-radius: 9999px;
        transition: width .2s ease-out;
    }
    .drilldown-progress-text-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 11px;
        font-weight: 650;
        color: #475569;
    }
    .chart-inline-spinner {
        display: inline-block;
        width: 13px;
        height: 13px;
        border: 2px solid #3b82f6;
        border-right-color: transparent;
        border-radius: 50%;
        animation: chartSpinnerRot .6s linear infinite;
        flex-shrink: 0;
    }
    @keyframes chartSpinnerRot {
        to { transform: rotate(360deg); }
    }
    .chart-fs-progress-banner {
        position: fixed;
        top: 72px;
        right: 28px;
        z-index: 999995;
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 250px;
        padding: 10px 14px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
        pointer-events: auto;
        animation: kukFullscreenFadeIn .15s ease-out;
    }
    .chart-fs-progress-banner[hidden] {
        display: none !important;
    }
    .chart-fs-progress-bar-line {
        width: 100%;
        height: 4px;
        background: #e2e8f0;
        border-radius: 9999px;
        overflow: hidden;
    }
    .chart-fs-progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #2563eb, #10b981);
        border-radius: 9999px;
        transition: width .2s ease;
    }
    .chart-fs-progress-text-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 650;
        color: #1e293b;
    }
    .chart-note {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 16px;
        margin-top: 14px;
        border: 1px solid #e2eafa;
        border-radius: 13px;
        background: #f7faff;
        color: #687a94;
        font-size: 12px;
        line-height: 1.65;
    }
    .chart-note svg {
        color: #5178d9;
        flex: none;
    }
    .report-empty {
        text-align: center;
        padding: 44px 22px;
    }
    .empty-chart-icon {
        display: grid;
        place-items: center;
        width: 54px;
        height: 54px;
        margin: 0 auto 14px;
        border-radius: 17px;
        background: #edf3ff;
        color: #315ee7;
    }
    .report-empty h2 {
        margin: 0 0 6px;
        font-size: 17px;
        font-weight: 750;
    }
    .report-empty p {
        max-width: 510px;
        margin: 0 auto 15px;
        color: var(--kr-muted);
        font-size: 12px;
        line-height: 1.7;
    }
    .empty-reset {
        font-size: 12px;
        color: #315ee7;
        font-weight: 750;
    }

    /* Detail Accordion & Tables */
    .report-detail-section {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 11px;
        min-width: 0;
    }
    .report-detail-section > *,
    .section-accordion,
    .excel-cluster-summary {
        min-width: 0;
        max-width: 100%;
    }
    .detail-heading {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 2px;
    }
    .detail-count {
        padding: 7px 10px;
        border: 1px solid var(--kr-line);
        border-radius: 9px;
        color: #60728b;
        font-size: 10px;
        font-weight: 750;
        white-space: nowrap;
    }
    .section-accordion {
        overflow: hidden;
    }
    .section-accordion summary {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 16px 18px;
        list-style: none;
        cursor: pointer;
    }
    .section-accordion summary::-webkit-details-marker {
        display: none;
    }
    .section-index {
        display: grid;
        place-items: center;
        width: 35px;
        height: 35px;
        flex: none;
        border-radius: 11px;
        background: #edf3ff;
        color: #315ee7;
        font-size: 11px;
        font-weight: 800;
    }
    .section-summary-copy {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .section-summary-copy strong {
        font-size: 12px;
        font-weight: 750;
        line-height: 1.5;
    }
    .section-summary-copy small {
        color: var(--kr-muted);
        font-size: 10px;
    }
    .score-pill {
        padding: 6px 9px;
        border-radius: 9px;
        background: #eaf8f1;
        color: #087443;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }
    .section-chevron {
        color: #8090a5;
        transition: transform .18s;
    }
    .section-accordion[open] .section-chevron {
        transform: rotate(180deg);
    }

    .section-table-wrap {
        overflow-x: auto;
        border: 1px solid #e5ebf4;
        border-radius: 12px;
        background: var(--filament-card-bg, #fff);
    }
    .section-table {
        width: 100%;
        min-width: 760px;
        border-collapse: separate;
        border-spacing: 0;
    }
    .section-table-caption {
        padding: 13px 16px;
        text-align: left;
        color: #263b59;
        font-size: 12px;
        font-weight: 750;
    }
    .section-table th, .section-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #e9eef5;
        font-size: 11px;
    }
    .section-table th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #f6f8fc;
        color: #7c8ba0;
        text-transform: uppercase;
        letter-spacing: .06em;
        font-size: 9px;
        font-weight: 800;
        text-align: left;
    }
    .section-table td {
        color: #52647d;
        vertical-align: top;
    }
    .section-table tbody tr:nth-child(even) {
        background: #f9fbfe;
    }
    .section-table tbody tr:hover {
        background: #f0f5ff;
    }
    .section-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .section-table td:first-child {
        min-width: 240px;
    }
    .section-table td:last-child {
        min-width: 210px;
    }
    .question-number {
        display: inline-flex;
        min-width: 30px;
        margin-right: 8px;
        color: #7185a8;
        font-weight: 800;
        font-size: 10px;
    }
    .question-label {
        display: inline;
        line-height: 1.65;
        color: #263b59;
    }
    .type-tag {
        display: inline-flex;
        padding: 4px 7px;
        border-radius: 7px;
        background: #f0f4f9;
        color: #687991;
        font-size: 9px;
        white-space: nowrap;
    }
    /* Rincian Level 1 format rekap Excel (sel gabung; tetap tabel & bisa digeser di layar kecil) */
    .excel-scope-note {
        margin-top: 6px;
        color: #8a5a00;
        font-size: 11px;
    }
    .excel-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-x: contain;
        border: 1px solid #e5ebf4;
        border-radius: 12px;
        background: var(--filament-card-bg, #fff);
        -webkit-overflow-scrolling: touch;
    }
    .excel-table {
        width: 100%;
        min-width: 780px;
        border-collapse: collapse;
    }
    .excel-table caption {
        padding: 13px 16px;
        text-align: left;
        color: #263b59;
        font-size: 12px;
        font-weight: 750;
    }
    .excel-table th, .excel-table td {
        padding: 8px 12px;
        border: 1px solid #e9eef5;
        font-size: 11px;
        color: #52647d;
        vertical-align: top;
        text-align: left;
    }
    .excel-table th {
        background: #f6f8fc;
        color: #7c8ba0;
        text-transform: uppercase;
        letter-spacing: .06em;
        font-size: 9px;
        font-weight: 800;
    }
    .excel-table .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .excel-table .excel-no {
        width: 48px;
        color: #7185a8;
        font-weight: 800;
    }
    .excel-table .excel-question {
        min-width: 260px;
        max-width: 420px;
        color: #263b59;
        line-height: 1.6;
    }
    .excel-table .excel-summary strong {
        display: block;
        color: #263b59;
        font-size: 12px;
    }
    .excel-table .excel-summary small {
        color: #8a97aa;
        font-size: 9px;
    }
    .excel-table .excel-cluster {
        min-width: 150px;
        color: #263b59;
        font-weight: 650;
    }
    .excel-table .excel-total td {
        background: #f6f8fc;
        font-weight: 750;
        color: #263b59;
    }
    .excel-table tbody.excel-item:hover td {
        background: #f0f5ff;
    }
    @media (max-width: 768px) {
        .excel-table {
            min-width: 680px;
        }
        .excel-table th, .excel-table td {
            padding: 7px 9px;
        }
        .excel-table .excel-no {
            width: 36px;
        }
        .excel-table .excel-question {
            min-width: 200px;
            max-width: 260px;
            overflow-wrap: anywhere;
        }
        .excel-table .excel-cluster {
            min-width: 120px;
        }
        .excel-table-wrap::after {
            content: "Geser tabel ke samping →";
            position: sticky;
            left: 0;
            display: block;
            padding: 8px 12px;
            color: #8a97aa;
            font-size: 10px;
            font-weight: 700;
        }
    }
    .excel-cluster-summary {
        margin-top: 18px;
    }
    .excel-cluster-summary h3 {
        margin-bottom: 10px;
        color: #263b59;
        font-size: 13px;
        font-weight: 750;
    }
    .dark .excel-table-wrap {
        border-color: rgba(255, 255, 255, .1);
        background: transparent;
    }
    .dark .excel-table th, .dark .excel-table .excel-total td {
        background: rgba(255, 255, 255, .04);
    }
    .dark .excel-table th, .dark .excel-table td {
        border-color: rgba(255, 255, 255, .08);
        color: #b6c2d3;
    }
    .dark .excel-table .excel-question, .dark .excel-table .excel-summary strong, .dark .excel-table .excel-cluster, .dark .excel-cluster-summary h3 {
        color: #e6edf7;
    }

    .dist-chip {
        display: inline-flex;
        margin: 0 4px 4px 0;
        padding: 3px 7px;
        border-radius: 7px;
        background: #f0f4f9;
        color: #52647d;
        font-size: 9px;
        white-space: nowrap;
    }
    .att-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }
    .att-pill {
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 750;
    }
    .att-pill.ok { background: #e7f8ee; color: #0a8a4b; }
    .att-pill.bad { background: #fdecec; color: #c53030; }
    .att-pill.neutral { background: #f1f4f8; color: #68788e; }
    .muted-dash {
        color: #a3adbb;
    }
    .report-disclaimer {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px 17px;
        border: 1px solid #dce8fb;
        border-radius: 15px;
        background: #f4f8ff;
        color: #4f6689;
    }
    .report-disclaimer svg {
        color: #3565d9;
        flex: none;
        margin-top: 1px;
    }
    .report-disclaimer p {
        margin: 0;
        font-size: 11px;
        line-height: 1.7;
    }
    .report-disclaimer strong {
        color: #284878;
    }

    /* Fullscreen Controls & Container */
    .report-fullscreen-tools {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 16px;
    }
    .report-download-card {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px 20px;
        border: 1px solid var(--kr-line);
        border-radius: 18px;
        background: var(--filament-card-bg, #fff);
        box-shadow: 0 8px 24px #1720330b;
    }
    .report-download-copy {
        flex: 1 1 250px;
        min-width: 0;
    }
    .report-download-eyebrow {
        color: #3565d9;
        font-size: 9px;
        font-weight: 850;
        letter-spacing: .12em;
    }
    .report-download-copy h2 {
        margin: 4px 0;
        color: var(--kr-ink);
        font-size: 16px;
        font-weight: 850;
    }
    .report-download-copy p {
        margin: 0;
        color: var(--kr-muted);
        font-size: 11px;
        line-height: 1.55;
    }
    .report-download-copy .report-download-hint {
        margin-top: 4px;
        color: #64748b;
    }
    .report-download-form {
        display: flex;
        flex: 1 1 560px;
        align-items: flex-end;
        gap: 12px;
        min-width: 0;
    }
    .report-download-fields {
        display: grid;
        flex: 1;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        min-width: 0;
    }
    .report-download-fields label {
        display: grid;
        gap: 5px;
        min-width: 0;
    }
    .report-download-fields label span {
        color: var(--kr-muted);
        font-size: 10px;
        font-weight: 750;
    }
    .report-download-fields select,
    .report-download-fields input {
        width: 100%;
        min-width: 0;
        min-height: 38px;
        padding: 0 9px;
        border: 1px solid var(--kr-line);
        border-radius: 9px;
        background: var(--filament-card-bg, #fff);
        color: var(--kr-ink);
        font-size: 11px;
        font-weight: 650;
    }
    .report-download-actions {
        display: flex;
        flex: none;
        flex-direction: column;
        align-items: flex-end;
        gap: 7px;
    }
    .report-period-apply-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 38px;
        padding: 0 12px;
        border: 1px solid #d5e0f2;
        border-radius: 10px;
        background: #f4f8ff;
        color: #173a86;
        font-size: 11px;
        font-weight: 800;
        cursor: pointer;
    }
    .report-period-apply-button:disabled {
        cursor: not-allowed;
        opacity: .55;
    }
    .report-period-apply-button[hidden],
    .report-document-button[hidden] {
        display: none;
    }
    .report-document-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 38px;
        padding: 0 14px;
        border: 1px solid #ffffff;
        border-radius: 10px;
        background: #ffffff;
        color: #173a86;
        font-size: 11px;
        font-weight: 800;
        cursor: pointer;
        transition: background-color .18s ease, box-shadow .18s ease;
    }
    .report-document-button:hover {
        background: #eaf1ff;
        box-shadow: 0 4px 14px #06194640;
    }
    .report-document-button:focus-visible {
        outline: 3px solid #bfdbfe;
        outline-offset: 2px;
    }
    .report-document-button:disabled {
        cursor: wait;
        opacity: .75;
    }
    .report-document-status {
        color: #15803d;
        font-size: 11px;
        line-height: 1.4;
        text-align: right;
    }
    .report-document-status.is-error {
        color: #b91c1c;
    }
    .report-document-status:empty {
        display: none;
    }
    .report-fullscreen-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 38px;
        padding: 0 14px;
        border: 1px solid #ffffff45;
        border-radius: 10px;
        background: #ffffff16;
        color: #fff;
        font-size: 11px;
        font-weight: 750;
        cursor: pointer;
        transition: background-color .18s ease, border-color .18s ease;
    }
    .report-fullscreen-button[hidden], .report-fullscreen-status[hidden] {
        display: none;
    }
    .report-fullscreen-button:hover {
        border-color: #ffffff80;
        background: #ffffff26;
    }
    .report-fullscreen-button:focus-visible {
        outline: 3px solid #bfdbfe;
        outline-offset: 2px;
    }
    .report-fullscreen-status {
        color: #fee2e2;
        font-size: 11px;
    }
    /* Whole Report Fullscreen */
    .kuk-report {
        transition: background-color .24s ease;
    }
    .kuk-report:fullscreen {
        box-sizing: border-box;
        width: 100%;
        height: 100%;
        overflow-y: auto;
        padding: clamp(16px, 2.5vw, 36px);
        background-color: #f1f5f9 !important;
        scrollbar-gutter: stable;
        animation: kukFullscreenFadeIn .16s ease-out;
    }
    .kuk-report:fullscreen > *:not(.report-fullscreen-floating):not(.chart-dropdown-menu):not(.chart-fs-toolbar):not(.chart-fs-modal-backdrop) {
        width: 100%;
        max-width: 1560px;
        margin-left: auto;
        margin-right: auto;
        box-sizing: border-box;
    }
    .kuk-report:fullscreen .report-hero {
        flex-shrink: 0;
    }
    .dark .kuk-report:fullscreen,
    html.dark .kuk-report:fullscreen,
    .kuk-report.dark:fullscreen {
        background-color: #070b12 !important;
    }

    @keyframes kukFullscreenFadeIn {
        from {
            opacity: 0.96;
        }
        to {
            opacity: 1;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .kuk-report:fullscreen {
            animation: none;
        }
    }

    /* Floating Exit Fullscreen Button in Report Fullscreen */
    .report-fullscreen-floating {
        display: none;
        position: fixed;
        top: 20px;
        right: 28px;
        left: auto;
        width: auto;
        max-width: none;
        margin: 0 !important;
        z-index: 9999999;
        pointer-events: none;
    }
    .kuk-report:fullscreen .report-fullscreen-floating,
    .kuk-report:-webkit-full-screen .report-fullscreen-floating {
        display: flex;
        justify-content: flex-end;
        align-items: center;
    }
    .report-fullscreen-floating-btn {
        pointer-events: auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 0 18px;
        background: rgba(15, 23, 42, 0.92);
        color: #ffffff;
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 750;
        line-height: 1;
        white-space: nowrap;
        box-shadow: 0 12px 32px rgba(2, 6, 23, 0.42), 0 2px 8px rgba(2, 6, 23, 0.24);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        cursor: pointer;
        transition: all .18s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .report-fullscreen-floating-btn:hover {
        background: #ef4444;
        border-color: #f87171;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 14px 34px rgba(239, 68, 68, 0.45);
    }
    .report-fullscreen-floating-btn:focus-visible {
        outline: 3px solid #93c5fd;
        outline-offset: 2px;
    }
    .report-fullscreen-floating-btn svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: #fca5a5;
        transition: color .16s ease, transform .16s ease;
    }
    .report-fullscreen-floating-btn:hover svg {
        color: #ffffff;
        transform: scale(1.06);
    }
    @media (max-width: 768px) {
        .report-fullscreen-floating {
            top: 14px;
            right: 14px;
        }
        .report-fullscreen-floating-btn {
            min-height: 38px;
            padding: 0 14px;
            font-size: 11px;
        }
    }

    /* Individual Chart Fullscreen */
    .highcharts-fullscreen-chart:fullscreen,
    .highcharts-fullscreen-chart:-webkit-full-screen,
    .chart-area.is-single-chart-fullscreen,
    .chart-area.is-single-chart-fullscreen:fullscreen,
    .chart-area:fullscreen,
    .chart-area:-webkit-full-screen {
        box-sizing: border-box !important;
        width: 100% !important;
        height: 100% !important;
        min-height: 100vh !important;
        background-color: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        scrollbar-gutter: stable;
        animation: kukFullscreenFadeIn .28s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .chart-area.is-single-chart-fullscreen:not(.has-fullscreen-data-table) > .highcharts-container,
    .chart-area:fullscreen:not(.has-fullscreen-data-table) > .highcharts-container,
    .chart-area:-webkit-full-screen:not(.has-fullscreen-data-table) > .highcharts-container {
        width: 100% !important;
        height: 100% !important;
    }
    .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table > .highcharts-container,
    .chart-area:fullscreen.has-fullscreen-data-table > .highcharts-container,
    .chart-area:-webkit-full-screen.has-fullscreen-data-table > .highcharts-container {
        width: 100% !important;
        height: auto !important;
    }
    .dark .highcharts-fullscreen-chart:fullscreen,
    html.dark .highcharts-fullscreen-chart:fullscreen,
    .dark .highcharts-fullscreen-chart:-webkit-full-screen,
    html.dark .highcharts-fullscreen-chart:-webkit-full-screen,
    .dark .chart-area.is-single-chart-fullscreen,
    html.dark .chart-area.is-single-chart-fullscreen,
    .dark .chart-area.is-single-chart-fullscreen:fullscreen,
    html.dark .chart-area.is-single-chart-fullscreen:fullscreen,
    .dark .chart-area:fullscreen,
    html.dark .chart-area:fullscreen,
    .dark .chart-area:-webkit-full-screen,
    html.dark .chart-area:-webkit-full-screen {
        background-color: #070b12 !important;
    }
    .highcharts-fullscreen-chart.has-fullscreen-data-table:fullscreen,
    .highcharts-fullscreen-chart.has-fullscreen-data-table:-webkit-full-screen,
    .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table,
    .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table:fullscreen {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
        padding-bottom: 36px !important;
    }
    .highcharts-fullscreen-chart.has-fullscreen-data-table:fullscreen > .highcharts-container,
    .chart-area.is-single-chart-fullscreen.has-fullscreen-data-table > .highcharts-container {
        flex: 0 0 auto !important;
        margin: 0 auto !important;
    }
    .highcharts-fullscreen-chart:fullscreen > .highcharts-data-table,
    .chart-area.is-single-chart-fullscreen > .highcharts-data-table {
        flex: 0 0 auto;
        width: calc(100% - clamp(32px, 5vw, 64px));
        max-width: 1480px;
        margin: 8px auto 28px !important;
        box-sizing: border-box;
    }

    /* Single Chart Fullscreen Advanced Filter Toolbar & Modal */
    .chart-fs-toolbar {
        position: fixed;
        top: 24px;
        right: 28px;
        z-index: 999990;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        pointer-events: auto;
    }
    .chart-fs-toolbar[hidden],
    .chart-fs-filter-badge[hidden],
    .chart-fs-modal-backdrop[hidden] {
        display: none !important;
    }
    .chart-fs-filter-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 32px;
        padding: 0 11px;
        border-radius: 9999px;
        background: #dbeafe;
        color: #1d4ed8;
        border: 1px solid #93c5fd;
        font-size: 11px;
        font-weight: 750;
        letter-spacing: -0.01em;
    }
    .dark .chart-fs-filter-badge,
    html.dark .chart-fs-filter-badge {
        background: #1e3a8a80;
        color: #93c5fd;
        border-color: #3b82f680;
    }
    .chart-fs-filter-btn,
    .chart-fs-icon-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 36px;
        padding: 0 13px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 11.5px;
        font-weight: 750;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        transition: all .15s ease;
    }
    .chart-fs-icon-btn {
        width: 36px;
        padding: 0;
    }
    .chart-fs-filter-btn:hover,
    .chart-fs-icon-btn:hover {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d4ed8;
    }
    .chart-fs-icon-btn.is-danger:hover {
        background: #fef2f2;
        border-color: #f87171;
        color: #dc2626;
    }
    .chart-fs-filter-btn.is-active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .dark .chart-fs-filter-btn,
    html.dark .chart-fs-filter-btn,
    .dark .chart-fs-icon-btn,
    html.dark .chart-fs-icon-btn {
        background: #0f172a;
        border-color: #334155;
        color: #f8fafc;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
    }
    .dark .chart-fs-filter-btn:hover,
    html.dark .chart-fs-filter-btn:hover,
    .dark .chart-fs-icon-btn:hover,
    html.dark .chart-fs-icon-btn:hover {
        background: #1e293b;
        border-color: #60a5fa;
        color: #93c5fd;
    }
    .dark .chart-fs-icon-btn.is-danger:hover,
    html.dark .chart-fs-icon-btn.is-danger:hover {
        background: #450a0a;
        border-color: #ef4444;
        color: #fca5a5;
    }
    .dark .chart-fs-filter-btn.is-active,
    html.dark .chart-fs-filter-btn.is-active {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff;
    }

    .chart-fs-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 9999998;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(2, 6, 23, 0.62);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        animation: kukFullscreenFadeIn .16s ease-out;
    }
    .chart-fs-modal-dialog {
        width: 100%;
        max-width: 720px;
        max-height: min(88vh, 740px);
        display: flex;
        flex-direction: column;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        box-shadow: 0 24px 64px rgba(2, 6, 23, 0.36);
        overflow: hidden;
    }
    .dark .chart-fs-modal-dialog,
    html.dark .chart-fs-modal-dialog {
        background: #0f172a;
        color: #f8fafc;
        border-color: #334155;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.75);
    }
    .chart-fs-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 24px 16px;
        border-bottom: 1px solid #e2e8f0;
    }
    .dark .chart-fs-modal-header,
    html.dark .chart-fs-modal-header {
        border-bottom-color: #1e293b;
    }
    .chart-fs-modal-eyebrow {
        display: inline-block;
        font-size: 9.5px;
        font-weight: 800;
        letter-spacing: 0.12em;
        color: #2563eb;
    }
    .dark .chart-fs-modal-eyebrow,
    html.dark .chart-fs-modal-eyebrow {
        color: #60a5fa;
    }
    .chart-fs-modal-header h3 {
        margin: 4px 0 4px;
        font-size: 17px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: inherit;
    }
    .chart-fs-modal-header p {
        margin: 0;
        font-size: 11.5px;
        line-height: 1.5;
        color: #64748b;
    }
    .dark .chart-fs-modal-header p,
    html.dark .chart-fs-modal-header p {
        color: #94a3b8;
    }
    .chart-fs-modal-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        flex-shrink: 0;
        transition: all .15s ease;
    }
    .chart-fs-modal-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .dark .chart-fs-modal-close,
    html.dark .chart-fs-modal-close {
        border-color: #334155;
        color: #94a3b8;
    }
    .dark .chart-fs-modal-close:hover,
    html.dark .chart-fs-modal-close:hover {
        background: #1e293b;
        color: #ffffff;
    }
    .chart-fs-modal-body {
        padding: 20px 24px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .chart-fs-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .chart-fs-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .chart-fs-field[hidden] {
        display: none !important;
    }
    .chart-fs-field span {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
    }
    .dark .chart-fs-field span,
    html.dark .chart-fs-field span {
        color: #cbd5e1;
    }
    .chart-fs-field select,
    .chart-fs-field input[type="date"] {
        height: 40px;
        padding: 0 11px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 12px;
        font-weight: 600;
        outline: none;
    }
    .dark .chart-fs-field select,
    html.dark .chart-fs-field select,
    .dark .chart-fs-field input[type="date"],
    html.dark .chart-fs-field input[type="date"] {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
    }
    .chart-fs-multi-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .chart-fs-multi-box {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .dark .chart-fs-multi-box,
    html.dark .chart-fs-multi-box {
        border-color: #334155;
        background: #0b0f19;
    }
    .chart-fs-multi-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 11px;
        font-weight: 750;
    }
    .dark .chart-fs-multi-head,
    html.dark .chart-fs-multi-head {
        border-bottom-color: #1e293b;
    }
    .chart-fs-multi-actions {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .chart-fs-multi-actions button {
        border: 0;
        background: transparent;
        padding: 0;
        color: #2563eb;
        font-size: 10.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .dark .chart-fs-multi-actions button,
    html.dark .chart-fs-multi-actions button {
        color: #60a5fa;
    }
    .chart-fs-multi-search {
        padding: 6px 8px;
        border-bottom: 1px solid #e2e8f0;
    }
    .dark .chart-fs-multi-search,
    html.dark .chart-fs-multi-search {
        border-bottom-color: #1e293b;
    }
    .chart-fs-multi-search input {
        width: 100%;
        height: 30px;
        padding: 0 9px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 11px;
        outline: none;
    }
    .dark .chart-fs-multi-search input,
    html.dark .chart-fs-multi-search input {
        background: #0f172a;
        border-color: #334155;
        color: #ffffff;
    }
    .chart-fs-multi-list {
        max-height: 150px;
        overflow-y: auto;
        padding: 6px;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .chart-fs-check-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 8px;
        border-radius: 7px;
        font-size: 11px;
        cursor: pointer;
    }
    .chart-fs-check-item:hover {
        background: #e2e8f070;
    }
    .dark .chart-fs-check-item:hover,
    html.dark .chart-fs-check-item:hover {
        background: #1e293b;
    }
    .chart-fs-check-item input {
        width: 14px;
        height: 14px;
        accent-color: #2563eb;
        flex-shrink: 0;
    }
    .chart-fs-check-item span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .chart-fs-divider {
        height: 1px;
        background: #e2e8f0;
    }
    .dark .chart-fs-divider,
    html.dark .chart-fs-divider {
        background: #1e293b;
    }
    .chart-fs-section-title {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
    }
    .dark .chart-fs-section-title,
    html.dark .chart-fs-section-title {
        color: #94a3b8;
    }
    .chart-fs-modal-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 24px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .dark .chart-fs-modal-footer,
    html.dark .chart-fs-modal-footer {
        border-top-color: #1e293b;
        background: #0b0f19;
    }
    .chart-fs-footer-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .chart-fs-btn-primary,
    .chart-fs-btn-secondary,
    .chart-fs-btn-ghost {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 750;
        cursor: pointer;
        transition: all .15s ease;
    }
    .chart-fs-btn-primary {
        border: 0;
        background: #2563eb;
        color: #ffffff;
    }
    .chart-fs-btn-primary:hover {
        background: #1d4ed8;
    }
    .chart-fs-btn-secondary {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
    }
    .chart-fs-btn-secondary:hover {
        background: #f1f5f9;
    }
    .dark .chart-fs-btn-secondary,
    html.dark .chart-fs-btn-secondary {
        border-color: #334155;
        background: #0f172a;
        color: #e2e8f0;
    }
    .chart-fs-btn-ghost {
        border: 0;
        background: transparent;
        color: #64748b;
    }
    .chart-fs-btn-ghost:hover {
        color: #0f172a;
    }
    .dark .chart-fs-btn-ghost:hover,
    html.dark .chart-fs-btn-ghost:hover {
        color: #ffffff;
    }

    /* Chart Header Floating Dropdown Menu */
    .chart-dropdown-menu {
        position: fixed;
        z-index: 999999;
        min-width: 220px;
        padding: 6px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08);
        transform-origin: top right;
        animation: chartDropdownIn .14s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes chartDropdownIn {
        from {
            opacity: 0;
            transform: scale(0.96) translateY(-4px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
    .chart-dropdown-menu[hidden] {
        display: none !important;
    }
    .chart-menu-item {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 8px 12px;
        border: none;
        background: transparent;
        color: #000000;
        font-size: 11.5px;
        font-weight: 600;
        text-align: left;
        border-radius: 8px;
        cursor: pointer;
        transition: background .12s ease, color .12s ease;
    }
    .chart-menu-item[hidden] {
        display: none !important;
    }
    .chart-menu-item:hover {
        background: #f1f5f9;
        color: #000000;
    }
    .chart-menu-item svg {
        flex-shrink: 0;
        color: #1e293b;
        transition: color .12s ease;
    }
    .chart-menu-item:hover svg {
        color: #2563eb;
    }
    .chart-menu-divider {
        height: 1px;
        margin: 4px 6px;
        background: #e2e8f0;
    }
    .dark .chart-dropdown-menu,
    html.dark .chart-dropdown-menu {
        background: #0b0f19;
        border-color: #334155;
        box-shadow: 0 16px 42px rgba(0, 0, 0, 0.75), 0 2px 8px rgba(0, 0, 0, 0.5);
    }
    .dark .chart-menu-item,
    html.dark .chart-menu-item {
        color: #ffffff;
        font-weight: 600;
    }
    .dark .chart-menu-item:hover,
    html.dark .chart-menu-item:hover {
        background: #1e293b;
        color: #ffffff;
    }
    .dark .chart-menu-item svg,
    html.dark .chart-menu-item svg {
        color: #93c5fd;
    }
    .dark .chart-menu-item:hover svg,
    html.dark .chart-menu-item:hover svg {
        color: #60a5fa;
    }
    .dark .chart-menu-divider,
    html.dark .chart-menu-divider {
        background: #334155;
    }

    /* Highcharts Context Menu Styling - Strict Theme Matching */
    .highcharts-contextmenu {
        z-index: 999999 !important;
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px !important;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08) !important;
        padding: 6px !important;
        overflow: hidden !important;
    }
    .highcharts-contextmenu ul,
    .highcharts-contextmenu .highcharts-menu {
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        list-style: none !important;
        border: none !important;
    }
    .highcharts-contextmenu li,
    .highcharts-contextmenu .highcharts-menu-item {
        padding: 8px 12px !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        color: #000000 !important;
        background: transparent !important;
        border-radius: 8px !important;
        cursor: pointer !important;
        transition: background .12s ease, color .12s ease !important;
    }
    .highcharts-contextmenu li:hover,
    .highcharts-contextmenu .highcharts-menu-item:hover {
        background: #f1f5f9 !important;
        color: #000000 !important;
    }
    .highcharts-contextmenu hr {
        border: none !important;
        border-top: 1px solid #e2e8f0 !important;
        margin: 4px 0 !important;
    }

    /* Dark Mode Context Menu */
    .dark .highcharts-contextmenu,
    html.dark .highcharts-contextmenu,
    .highcharts-fullscreen-chart.dark .highcharts-contextmenu,
    .dark .highcharts-fullscreen-chart .highcharts-contextmenu,
    html.dark .highcharts-fullscreen-chart .highcharts-contextmenu {
        background: #0b0f19 !important;
        border-color: #334155 !important;
        box-shadow: 0 16px 42px rgba(0, 0, 0, 0.75), 0 2px 8px rgba(0, 0, 0, 0.5) !important;
    }
    .dark .highcharts-contextmenu ul,
    html.dark .highcharts-contextmenu ul,
    .dark .highcharts-contextmenu .highcharts-menu,
    html.dark .highcharts-contextmenu .highcharts-menu {
        background: #0b0f19 !important;
    }
    .dark .highcharts-contextmenu li,
    html.dark .highcharts-contextmenu li,
    .dark .highcharts-contextmenu .highcharts-menu-item,
    html.dark .highcharts-contextmenu .highcharts-menu-item {
        color: #ffffff !important;
        background: transparent !important;
    }
    .dark .highcharts-contextmenu li:hover,
    html.dark .highcharts-contextmenu li:hover,
    .dark .highcharts-contextmenu .highcharts-menu-item:hover,
    html.dark .highcharts-contextmenu .highcharts-menu-item:hover {
        background: #1e293b !important;
        color: #ffffff !important;
    }
    .dark .highcharts-contextmenu hr,
    html.dark .highcharts-contextmenu hr {
        border-top-color: #334155 !important;
    }

    /* Highcharts Export "View Data Table" Styling */
    .kuk-report .highcharts-data-table,
    .highcharts-fullscreen-chart .highcharts-data-table {
        margin: 16px 0 8px;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #dce4f0;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .kuk-report .highcharts-data-table table,
    .highcharts-fullscreen-chart .highcharts-data-table table {
        width: 100%;
        min-width: 440px;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 11px;
    }
    .kuk-report .highcharts-data-table caption,
    .highcharts-fullscreen-chart .highcharts-data-table caption {
        padding: 12px 16px;
        text-align: left;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 750;
        letter-spacing: -0.01em;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        caption-side: top;
        display: table-caption;
    }
    .kuk-report .highcharts-data-table thead th,
    .highcharts-fullscreen-chart .highcharts-data-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        padding: 10px 14px;
        background: #f1f5f9;
        color: #475569;
        font-size: 10px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        border-bottom: 2px solid #cbd5e1;
        white-space: nowrap;
        text-align: left;
    }
    .kuk-report .highcharts-data-table tbody th,
    .kuk-report .highcharts-data-table tbody td,
    .highcharts-fullscreen-chart .highcharts-data-table tbody th,
    .highcharts-fullscreen-chart .highcharts-data-table tbody td {
        padding: 10px 14px;
        border-bottom: 1px solid #eef2f6;
        color: #334155;
        vertical-align: middle;
        line-height: 1.45;
    }
    .kuk-report .highcharts-data-table tbody th,
    .highcharts-fullscreen-chart .highcharts-data-table tbody th {
        font-weight: 600;
        text-align: left;
        max-width: 320px;
        word-break: break-word;
    }
    .kuk-report .highcharts-data-table tbody td,
    .highcharts-fullscreen-chart .highcharts-data-table tbody td {
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 600;
        white-space: nowrap;
    }
    .kuk-report .highcharts-data-table tbody tr:nth-child(even),
    .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    .kuk-report .highcharts-data-table tbody tr:hover,
    .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover {
        background: #eff6ff;
    }
    .kuk-report .highcharts-data-table tbody tr:last-child th,
    .kuk-report .highcharts-data-table tbody tr:last-child td,
    .highcharts-fullscreen-chart .highcharts-data-table tbody tr:last-child th,
    .highcharts-fullscreen-chart .highcharts-data-table tbody tr:last-child td {
        border-bottom: 0;
    }

    /* Hover Feedback on Axis & Truncated Labels */
    .kuk-report .highcharts-xaxis-labels,
    .kuk-report .highcharts-xaxis-labels > span,
    .kuk-report .highcharts-axis-labels > span {
        visibility: visible !important;
        opacity: 1 !important;
    }
    .chart-axis-cat {
        display: inline-block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
        visibility: visible !important;
        opacity: 1 !important;
        transition: color .15s ease;
        cursor: help;
    }
    .chart-axis-cat.is-cut {
        border-bottom: 1px dashed currentColor;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1024px) {
        .report-chart-grid {
            grid-template-columns: 1fr;
        }
        .report-bd-grid {
            grid-template-columns: 1fr;
        }
        .filter-fields {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .apply-filter {
            grid-column: 1 / -1;
        }
        .report-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /* STRICT 1 SINGLE COLUMN ON MOBILE (<= 768px) */
    @media (max-width: 768px) {
        .kuk-report {
            padding: 0;
        }
        .report-hero {
            flex-direction: column;
            align-items: flex-start;
            padding: 22px 20px;
            border-radius: 20px;
            gap: 16px;
        }
        .hero-mark {
            display: none;
        }
        .report-hero h1 {
            font-size: 22px;
        }
        .report-hero p {
            font-size: 12px;
        }
        .report-context {
            gap: 6px;
            margin-top: 14px;
        }
        .report-context span {
            font-size: 9.5px;
            padding: 6px 10px;
        }
        .report-fullscreen-tools {
            margin-top: 14px;
            width: 100%;
        }
        .report-download-card {
            align-items: stretch;
            flex-direction: column;
            gap: 14px;
            padding: 16px;
            border-radius: 16px;
        }
        .report-download-copy h2 {
            font-size: 15px;
        }
        .report-download-form {
            flex: initial;
            flex-direction: column;
            align-items: stretch;
            width: 100%;
        }
        .report-download-fields {
            grid-template-columns: 1fr;
            width: 100%;
        }
        .report-download-actions {
            align-items: stretch;
            width: 100%;
        }
        .report-download-actions .report-document-button,
        .report-download-actions .report-period-apply-button {
            width: 100%;
            min-height: 44px;
        }
        .report-document-status {
            text-align: left;
        }
        .report-fullscreen-button {
            width: 100%;
            min-height: 40px;
        }
        .report-filters {
            padding: 16px;
            border-radius: 16px;
        }
        .filter-heading {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }
        .filter-fields {
            grid-template-columns: 1fr !important;
            gap: 12px;
        }
        .apply-filter {
            grid-column: 1 / -1;
            width: 100%;
            min-height: 44px;
        }

        /* STRICT 1 COLUMN FOR KPIS */
        .report-kpis {
            grid-template-columns: 1fr !important;
            gap: 10px;
        }
        .report-kpi {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 14px;
        }
        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            flex: none;
        }
        .report-kpi strong {
            font-size: 22px;
            margin-top: 2px;
        }
        .report-kpi small {
            font-size: 9.5px;
            margin-top: 2px;
        }

        /* STRICT 1 COLUMN FOR ALL CHARTS */
        .report-chart-grid {
            grid-template-columns: 1fr !important;
            gap: 14px;
        }
        .report-bd-grid {
            grid-template-columns: 1fr !important;
            gap: 14px;
        }
        .report-panel {
            padding: 16px;
            border-radius: 16px;
        }
        .panel-heading {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        .panel-heading > :first-child {
            width: 100%;
            min-width: 0;
        }
        .panel-header-actions {
            width: 100%;
            min-width: 0;
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        .panel-header-actions > .chart-header-menu-btn {
            flex: 0 0 32px;
            margin-left: auto;
        }
        .panel-header-actions .drilldown-limit-toggle {
            max-width: 100%;
            flex-wrap: wrap;
        }
        .panel-heading h2, .detail-heading h2 {
            font-size: 14.5px;
        }
        .panel-heading p, .detail-heading p {
            font-size: 10.5px;
        }
        .chart-trend, .chart-bars, .chart-score {
            height: 280px;
        }
        .chart-bd {
            height: 280px;
        }
        .chart-wide {
            height: 310px;
        }

        /* Accordion & Details */
        .section-accordion summary {
            padding: 13px 14px;
            gap: 10px;
        }
        .section-index {
            width: 30px;
            height: 30px;
            font-size: 10px;
        }
        .section-summary-copy strong {
            font-size: 11.5px;
        }
        .section-summary-copy small {
            font-size: 9.5px;
        }
        .score-pill {
            font-size: 9px;
            padding: 5px 7px;
        }

        /* Table transformation on mobile */
        .section-table-wrap {
            overflow: visible;
            border: 0;
            background: transparent;
        }
        .section-table {
            display: block;
            min-width: 0;
        }
        .section-table caption {
            display: block;
        }
        .section-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .section-table tbody {
            display: grid;
            gap: 10px;
        }
        .section-table tbody tr {
            display: grid;
            gap: 0;
            padding: 6px 14px;
            border: 1px solid #e5ebf4;
            border-radius: 12px;
            background: var(--filament-card-bg, #fff);
            box-shadow: 0 2px 8px #172b4d08;
        }
        .section-table tbody tr:nth-child(even) {
            background: var(--filament-card-bg, #fff);
        }
        .section-table tbody tr:hover {
            background: var(--filament-card-bg, #fff);
        }
        .section-table td, .section-table td:first-child, .section-table td:last-child {
            display: grid;
            grid-template-columns: minmax(95px, 36%) minmax(0, 1fr);
            gap: 10px;
            min-width: 0;
            padding: 9px 0;
            border-bottom: 1px solid #edf1f7;
        }
        .section-table td::before {
            content: attr(data-label);
            color: #75849a;
            font-size: 9px;
            font-weight: 750;
        }
        .section-table td:first-child {
            align-items: start;
        }
        .section-table td.question-cell {
            grid-template-columns: minmax(0, 1fr);
        }
        .section-table .question-copy {
            display: flex;
            grid-column: 1;
            align-items: flex-start;
            min-width: 0;
        }
        .section-table .question-label {
            flex: 1;
            min-width: 0;
        }
        .section-table td:last-child {
            border-bottom: 0;
        }
        .section-table .question-number {
            min-width: 0;
            margin-right: 5px;
        }
        .section-table .question-label {
            overflow-wrap: anywhere;
        }
        .section-table .dist-chip {
            white-space: normal;
        }

        .report-disclaimer {
            padding: 13px;
            border-radius: 14px;
        }
        .report-disclaimer p {
            font-size: 10.5px;
        }
        .kuk-report:fullscreen {
            padding: 12px;
        }
        .chart-fs-grid,
        .chart-fs-multi-grid {
            grid-template-columns: 1fr;
        }
        .chart-fs-toolbar {
            top: max(8px, env(safe-area-inset-top));
            right: 8px;
            left: 8px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 36px 36px;
            align-items: center;
            gap: 6px;
            padding: 6px;
            border: 1px solid rgba(148, 163, 184, 0.3);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .chart-fs-toolbar #chart-fs-drilldown-back,
        .chart-fs-toolbar #chart-fs-section-mode-toggle,
        .chart-fs-toolbar #chart-fs-limit-toggle,
        .chart-fs-toolbar #chart-fs-progress-item,
        .chart-fs-toolbar #chart-fs-filter-badge {
            grid-column: 1 / -1;
            max-width: 100%;
        }
        .chart-fs-toolbar #chart-fs-section-mode-toggle,
        .chart-fs-toolbar #chart-fs-limit-toggle {
            justify-self: start;
            width: max-content;
            overflow-x: auto;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }
        .chart-fs-toolbar #chart-fs-section-mode-toggle::-webkit-scrollbar,
        .chart-fs-toolbar #chart-fs-limit-toggle::-webkit-scrollbar {
            display: none;
        }
        .chart-fs-toolbar .chart-fs-filter-btn {
            grid-column: 1;
            width: 100%;
            min-width: 0;
            justify-content: center;
            padding: 0 8px;
        }
        .chart-fs-toolbar [data-chart-fs-open-menu] {
            grid-column: 2;
        }
        .chart-fs-toolbar [data-chart-fs-exit] {
            grid-column: 3;
        }
        .dark .chart-fs-toolbar,
        html.dark .chart-fs-toolbar {
            border-color: #334155;
            background: rgba(15, 23, 42, 0.96);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
        }
    }

    /* DARK MODE SUPPORT */
    html.dark .kuk-report, .dark .kuk-report {
        --kr-ink: #ffffff;
        --kr-muted: #e2e8f0;
        --kr-line: #334155;
        --kr-bg: #0b0f19;
        color: #ffffff;
    }
    html.dark .kuk-report:fullscreen, .dark .kuk-report:fullscreen {
        background-color: #070b12 !important;
    }
    html.dark .report-filters, html.dark .report-panel, html.dark .report-kpi, html.dark .report-download-card,
    html.dark .report-empty, html.dark .section-accordion,
    .dark .report-filters, .dark .report-panel, .dark .report-kpi, .dark .report-download-card,
    .dark .report-empty, .dark .section-accordion {
        background: #0f172a;
        border-color: #334155;
        box-shadow: none;
    }
    html.dark .report-download-copy h2, .dark .report-download-copy h2 {
        color: #f8fafc;
    }
    html.dark .report-download-copy p, .dark .report-download-copy p {
        color: #cbd5e1;
    }
    html.dark .report-download-copy .report-download-hint, .dark .report-download-copy .report-download-hint {
        color: #94a3b8;
    }
    html.dark .report-download-fields select, html.dark .report-download-fields input,
    .dark .report-download-fields select, .dark .report-download-fields input {
        border-color: #334155;
        background: #0b0f19;
        color: #f8fafc;
    }
    html.dark .report-period-apply-button, .dark .report-period-apply-button {
        border-color: #334155;
        background: #1e2d48;
        color: #bfdbfe;
    }
    html.dark .report-document-status, .dark .report-document-status {
        color: #86efac;
    }
    html.dark .report-document-status.is-error, .dark .report-document-status.is-error {
        color: #fca5a5;
    }
    html.dark .filter-fields select, html.dark .filter-fields input[type=date],
    .dark .filter-fields select, .dark .filter-fields input[type=date] {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
        font-weight: 600;
    }
    html.dark .filter-fields label span, .dark .filter-fields label span,
    html.dark .filter-fixed-value, .dark .filter-fixed-value {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
    }
    html.dark .filter-field-label, .dark .filter-field-label {
        color: #ffffff;
        font-weight: 700;
    }
    html.dark .filter-dropdown-trigger, .dark .filter-dropdown-trigger {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
        font-weight: 600;
    }
    html.dark .filter-count-badge, .dark .filter-count-badge {
        background: #1e2d48;
        color: #93c5fd;
    }
    html.dark .filter-dropdown-panel, .dark .filter-dropdown-panel {
        background: #0f172a;
        border-color: #334155;
        box-shadow: 0 14px 36px #00000080;
    }
    html.dark .filter-panel-search, .dark .filter-panel-search {
        border-color: #2a3b53;
    }
    html.dark .filter-search-input, .dark .filter-search-input {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
    }
    html.dark .filter-panel-header, .dark .filter-panel-header {
        background: #0b0f19;
        border-color: #2a3b53;
    }
    html.dark .panel-counter, .dark .panel-counter {
        color: #ffffff;
        font-weight: 700;
    }
    html.dark .filter-option-item, .dark .filter-option-item {
        color: #ffffff;
    }
    html.dark .filter-option-item:hover, .dark .filter-option-item:hover {
        background: #1e293b;
    }
    html.dark .filter-option-empty, .dark .filter-option-empty {
        color: #94a3b8;
    }
    html.dark .panel-heading h2, html.dark .detail-heading h2, html.dark .report-kpi strong,
    html.dark .section-summary-copy strong, html.dark .question-label,
    .dark .panel-heading h2, .dark .detail-heading h2, .dark .report-kpi strong,
    .dark .section-summary-copy strong, .dark .question-label {
        color: #ffffff !important;
    }
    html.dark .panel-heading p, html.dark .detail-heading p,
    .dark .panel-heading p, .dark .detail-heading p {
        color: #ffffff !important;
    }
    html.dark .panel-overline, .dark .panel-overline {
        color: #93c5fd !important;
        font-weight: 750;
    }

    /* Highcharts Universal Axis Labels & Description Styling */
    .dark .highcharts-axis-labels text,
    html.dark .highcharts-axis-labels text,
    .dark .highcharts-yaxis-labels text,
    html.dark .highcharts-yaxis-labels text,
    .dark .highcharts-xaxis-labels text,
    html.dark .highcharts-xaxis-labels text,
    .dark .highcharts-axis-title,
    html.dark .highcharts-axis-title,
    .dark .highcharts-data-labels text,
    html.dark .highcharts-data-labels text,
    .dark .highcharts-legend-item text,
    html.dark .highcharts-legend-item text,
    .dark .highcharts-title,
    html.dark .highcharts-title,
    .dark .highcharts-subtitle,
    html.dark .highcharts-subtitle,
    .dark .chart-axis-cat,
    html.dark .chart-axis-cat,
    .dark .highcharts-label text,
    html.dark .highcharts-label text {
        fill: #ffffff !important;
        color: #ffffff !important;
    }

    :root:not(.dark) .highcharts-axis-labels text,
    html:not(.dark) .highcharts-axis-labels text,
    :root:not(.dark) .highcharts-yaxis-labels text,
    html:not(.dark) .highcharts-yaxis-labels text,
    :root:not(.dark) .highcharts-xaxis-labels text,
    html:not(.dark) .highcharts-xaxis-labels text,
    :root:not(.dark) .highcharts-axis-title,
    html:not(.dark) .highcharts-axis-title,
    :root:not(.dark) .highcharts-data-labels text,
    html:not(.dark) .highcharts-data-labels text,
    :root:not(.dark) .highcharts-legend-item text,
    html:not(.dark) .highcharts-legend-item text,
    :root:not(.dark) .highcharts-title,
    html:not(.dark) .highcharts-title,
    :root:not(.dark) .chart-axis-cat,
    html:not(.dark) .chart-axis-cat,
    :root:not(.dark) .highcharts-label text,
    html:not(.dark) .highcharts-label text {
        fill: #000000 !important;
        color: #000000 !important;
    }
    html.dark .chart-header-menu-btn {
        background: #0b0f19;
        border-color: #334155;
        color: #ffffff;
    }
    html.dark .chart-header-menu-btn:hover {
        background: #1e293b;
        color: #ffffff;
        border-color: #64748b;
    }
    html.dark .section-table th, .dark .section-table th {
        background: #0b0f19;
        color: #ffffff !important;
        font-weight: 800;
        border-color: #334155;
    }
    html.dark .section-table td, html.dark .filter-heading span, html.dark .report-kpi > div > span,
    .dark .section-table td, .dark .filter-heading span, .dark .report-kpi > div > span {
        color: #ffffff !important;
        border-color: #1e293b;
    }
    html.dark .section-table tbody tr:nth-child(even),
    .dark .section-table tbody tr:nth-child(even) {
        background: #0d1527;
    }
    html.dark .section-table tbody tr:hover,
    .dark .section-table tbody tr:hover {
        background: #16243d;
    }
    html.dark .chart-note, html.dark .report-disclaimer,
    .dark .chart-note, .dark .report-disclaimer {
        background: #0f1c30;
        border-color: #223759;
        color: #ffffff;
    }
    html.dark .report-disclaimer strong, .dark .report-disclaimer strong {
        color: #ffffff;
    }
    html.dark .dist-chip, .dark .dist-chip,
    html.dark .att-pill.neutral, .dark .att-pill.neutral {
        background: #0b0f19;
        color: #ffffff;
        border: 1px solid #334155;
    }
    html.dark .section-table-wrap, .dark .section-table-wrap {
        border-color: #334155;
        background: #0f172a;
    }
    html.dark .section-table-caption, .dark .section-table-caption {
        color: #ffffff;
        font-weight: 800;
    }
    @media (max-width: 768px) {
        .dark .section-table tbody tr {
            border-color: #334155;
            background: #0f172a;
            box-shadow: none;
        }
        .dark .section-table td {
            border-color: #1e293b;
        }
        .dark .section-table td::before {
            color: #cbd5e1;
        }
    }
    /* Dark mode data table */
    .dark .kuk-report .highcharts-data-table,
    html.dark .kuk-report .highcharts-data-table,
    .dark .highcharts-fullscreen-chart .highcharts-data-table,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table {
        border-color: #334155;
        background: #0f172a;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
    }
    .dark .kuk-report .highcharts-data-table caption,
    html.dark .kuk-report .highcharts-data-table caption,
    .dark .highcharts-fullscreen-chart .highcharts-data-table caption,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table caption {
        background: #0b0f19;
        color: #ffffff !important;
        font-weight: 800;
        border-bottom-color: #334155;
    }
    .dark .kuk-report .highcharts-data-table thead th,
    html.dark .kuk-report .highcharts-data-table thead th,
    .dark .highcharts-fullscreen-chart .highcharts-data-table thead th,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table thead th {
        background: #070b12;
        color: #ffffff !important;
        font-weight: 800;
        border-bottom-color: #334155;
    }
    .dark .kuk-report .highcharts-data-table tbody th,
    .dark .kuk-report .highcharts-data-table tbody td,
    html.dark .kuk-report .highcharts-data-table tbody th,
    html.dark .kuk-report .highcharts-data-table tbody td,
    .dark .highcharts-fullscreen-chart .highcharts-data-table tbody th,
    .dark .highcharts-fullscreen-chart .highcharts-data-table tbody td,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody th,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody td {
        border-bottom-color: #1e293b;
        color: #ffffff !important;
    }
    .dark .kuk-report .highcharts-data-table tbody tr:nth-child(even),
    html.dark .kuk-report .highcharts-data-table tbody tr:nth-child(even),
    .dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even),
    html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:nth-child(even) {
        background: #0d1527;
    }
    .dark .kuk-report .highcharts-data-table tbody tr:hover,
    html.dark .kuk-report .highcharts-data-table tbody tr:hover,
    .dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover,
    html.dark .highcharts-fullscreen-chart .highcharts-data-table tbody tr:hover {
        background: #16243d;
    }
    .dark .drilldown-back-btn, html.dark .drilldown-back-btn {
        background: rgba(37, 99, 235, 0.16);
        border-color: rgba(96, 165, 250, 0.35);
        color: #93c5fd;
    }
    .dark .drilldown-back-btn:hover, html.dark .drilldown-back-btn:hover {
        background: rgba(37, 99, 235, 0.28);
        color: #bfdbfe;
    }
    .dark .drilldown-limit-toggle, html.dark .drilldown-limit-toggle {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.12);
    }
    .dark .drilldown-pill, html.dark .drilldown-pill {
        color: #94a3b8;
    }
    .dark .drilldown-pill:hover, html.dark .drilldown-pill:hover {
        color: #f8fafc;
    }
    .dark .drilldown-pill.is-active, html.dark .drilldown-pill.is-active {
        background: #1e293b;
        color: #60a5fa;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.4);
    }
    .dark .chart-fs-drilldown-btn, html.dark .chart-fs-drilldown-btn {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff !important;
    }
    .dark .drilldown-hint, html.dark .drilldown-hint {
        color: #93c5fd;
    }
    .dark .drilldown-crumb, html.dark .drilldown-crumb {
        color: #60a5fa;
    }
    .dark .chart-fs-limit-toggle, html.dark .chart-fs-limit-toggle {
        background: #1e293b;
        border-color: #334155;
    }
    .dark .drilldown-progress-container, html.dark .drilldown-progress-container {
        background: #1e293b;
        border-color: #334155;
    }
    .dark .drilldown-progress-line, html.dark .drilldown-progress-line,
    .dark .chart-fs-progress-bar-line, html.dark .chart-fs-progress-bar-line {
        background: #334155;
    }
    .dark .drilldown-progress-text-row, html.dark .drilldown-progress-text-row {
        color: #94a3b8;
    }
    .dark .chart-fs-progress-banner, html.dark .chart-fs-progress-banner {
        background: #0f172a;
        border-color: #334155;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
    }
    .dark .chart-fs-progress-text-row, html.dark .chart-fs-progress-text-row {
        color: #f1f5f9;
    }
    .dark .chart-instant-badge, html.dark .chart-instant-badge {
        color: #34d399;
        background: rgba(6, 78, 59, 0.5);
        border-color: rgba(16, 185, 129, 0.3);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    }

    .formal-report, .formal-report * {
        box-sizing: border-box;
    }
    .formal-report {
        width: 680px;
        margin: 0 auto;
        background: #ffffff;
        color: #172033;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 13px;
        line-height: 1.65;
    }
    .formal-cover, .formal-page {
        position: relative;
        width: 100%;
        padding: 38px 42px;
        background: #ffffff;
        color: #172033;
        break-after: page;
        page-break-after: always;
    }
    .formal-page:last-child {
        break-after: auto;
        page-break-after: auto;
    }
    .formal-cover {
        display: flex;
        min-height: 980px;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
        border: 1px solid #e4e9f1;
    }
    .formal-cover::after {
        position: absolute;
        right: -180px;
        bottom: 150px;
        width: 620px;
        height: 260px;
        border: 1px solid #d5e6e2;
        border-radius: 50%;
        box-shadow: 0 0 0 18px #f4f8f6, 0 0 0 36px #e8f1ee, 0 0 0 54px #f7faf9;
        content: "";
        pointer-events: none;
    }
    .formal-brand {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 16px;
        border-bottom: 2px solid #1e3a8a;
        color: #1e3a8a;
    }
    .formal-brand-mark {
        display: grid;
        width: 48px;
        height: 48px;
        flex: none;
        place-items: center;
        border-radius: 12px;
        background: #1e3a8a;
        color: #ffffff;
        font-size: 14px;
        font-weight: 900;
        letter-spacing: .04em;
    }
    .formal-brand strong, .formal-brand small {
        display: block;
    }
    .formal-brand strong {
        font-size: 11px;
        line-height: 1.45;
    }
    .formal-brand small {
        margin-top: 3px;
        color: #53627a;
        font-size: 10px;
    }
    .formal-cover-title {
        position: relative;
        z-index: 1;
        margin: 0 0 80px;
    }
    .formal-cover-eyebrow, .formal-overline {
        color: #35735e;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: .16em;
    }
    .formal-cover-title h1 {
        margin: 14px 0 5px;
        color: #39815f;
        font-size: 34px;
        font-weight: 900;
        line-height: 1.15;
    }
    .formal-cover-title h2 {
        margin: 0;
        color: #111827;
        font-size: 19px;
        font-weight: 900;
        line-height: 1.35;
    }
    .formal-period {
        display: inline-block;
        margin: 20px 0 0;
        padding: 7px 12px;
        border-radius: 999px;
        background: #eaf4ef;
        color: #1e5b40;
        font-size: 14px;
        font-weight: 800;
    }
    .formal-cover-context {
        position: relative;
        z-index: 1;
        display: grid;
        gap: 7px;
        max-width: 440px;
        color: #334155;
        font-size: 10px;
    }
    .formal-cover-footer {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding-top: 12px;
        border-top: 1px solid #d9e1eb;
        color: #334155;
        font-size: 10px;
    }
    .formal-cover-footer strong {
        color: #1e3a8a;
        font-size: 11px;
    }
    .formal-page h1 {
        margin: 6px 0 22px;
        padding-bottom: 10px;
        border-bottom: 2px solid #1e3a8a;
        color: #172b4d;
        font-size: 24px;
        font-weight: 800;
        line-height: 1.25;
    }
    .formal-page h2 {
        margin: 20px 0 7px;
        color: #1e3a8a;
        font-size: 14px;
        font-weight: 800;
    }
    .formal-page p {
        margin: 0 0 12px;
        color: #334155;
        text-align: justify;
    }
    .formal-privacy-note {
        margin-top: 24px !important;
        padding: 10px 12px;
        border-left: 3px solid #39815f;
        background: #f2f7f4;
        color: #475569 !important;
        font-size: 10px;
    }
    .formal-data-note {
        margin: 18px 0 0;
        padding: 10px 12px;
        border-left: 3px solid #39815f;
        background: #f2f7f4;
        color: #475569;
        font-size: 10px;
    }
    .formal-summary-table, .formal-question-table {
        width: 100%;
        border-collapse: collapse;
        color: #172033;
        font-size: 9px;
    }
    .formal-summary-table {
        margin-top: 18px;
    }
    .formal-summary-table th, .formal-summary-table td,
    .formal-question-table th, .formal-question-table td {
        padding: 8px;
        border: 1px solid #dbe2ea;
        text-align: left;
        vertical-align: top;
        overflow-wrap: anywhere;
    }
    .formal-summary-table th, .formal-question-table th {
        background: #eef3f8;
        color: #1e3a8a;
        font-weight: 800;
    }
    .formal-summary-table td {
        width: 25%;
        font-weight: 700;
    }
    .formal-chart-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-top: 18px;
    }
    .formal-chart {
        margin: 0;
        padding: 12px 0;
        border-bottom: 1px solid #dbe2ea;
        break-inside: auto;
        page-break-inside: auto;
    }
    .formal-chart h2 {
        margin: 0 0 3px;
        color: #172b4d;
        font-size: 13px;
    }
    .formal-chart p {
        margin: 0 0 8px;
        color: #64748b;
        font-size: 9px;
        text-align: left;
    }
    .formal-chart img {
        display: block;
        width: 100%;
        max-height: 430px;
        margin: 0 auto;
        object-fit: contain;
    }
    .formal-chart-table {
        width: 100%;
        margin-top: 8px;
        border-collapse: collapse;
        color: #172033;
        font-size: 8px;
        table-layout: auto;
    }
    .formal-chart-table caption {
        padding: 5px 0;
        color: #1e3a8a;
        font-weight: 800;
        text-align: left;
    }
    .formal-chart-table th, .formal-chart-table td {
        padding: 5px 6px;
        border: 1px solid #dbe2ea;
        overflow-wrap: anywhere;
        text-align: left;
        vertical-align: top;
    }
    .formal-chart-table th {
        background: #eef3f8;
        color: #1e3a8a;
        font-weight: 800;
    }
    .formal-chart-table thead {
        display: table-header-group;
    }
    .formal-chart-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .formal-section-detail {
        margin: 0 0 18px;
        break-inside: auto;
        page-break-inside: auto;
    }
    .formal-section-detail h2 {
        margin-bottom: 3px;
        font-size: 12px;
        break-after: avoid;
        page-break-after: avoid;
    }
    .formal-section-meta {
        margin-bottom: 8px !important;
        color: #64748b !important;
        font-size: 9px;
        text-align: left !important;
    }
    .formal-question-table {
        table-layout: fixed;
        font-size: 8px;
    }
    .formal-question-table thead {
        display: table-header-group;
    }
    .formal-question-table th:nth-child(1) { width: 5%; }
    .formal-question-table th:nth-child(2) { width: 27%; }
    .formal-question-table th:nth-child(3) { width: 8%; }
    .formal-question-table th:nth-child(4) { width: 11%; }
    .formal-question-table th:nth-child(5) { width: 10%; }
    .formal-question-table th:nth-child(6) { width: 39%; }
    .formal-question-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .formal-question-table td small {
        display: block;
        margin-top: 3px;
        color: #64748b;
    }
    .formal-empty {
        padding: 14px;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        color: #64748b !important;
        text-align: center !important;
    }
</style>

