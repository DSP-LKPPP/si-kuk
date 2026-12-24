{{-- Gaya khusus halaman IPS PBJ; melengkapi design system laporan survei (survey-report.styles). --}}
<style>
    .ips-filter-fields {
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    }
    .ips-filter-fields input[type=date] {
        cursor: pointer;
    }
    .ips-quarter-presets, .ips-filter-status {
        grid-column: 1 / -1;
    }
    .ips-quarter-presets {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .ips-quarter-presets > div {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .ips-preset {
        min-height: 34px;
        padding: 0 13px;
        border: 1px solid #dce4f0;
        border-radius: 999px;
        background: #fff;
        color: #405372;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
    }
    .ips-preset:hover {
        border-color: #7195f4;
        color: #315ee7;
    }
    .ips-preset.is-active {
        border-color: #315ee7;
        background: #315ee7;
        color: #fff;
    }
    .ips-status-hint {
        flex: none;
        color: #b76b0c;
    }
    .ips-filter-fields select:disabled {
        background: #f6f8fc;
        color: #596b84;
        cursor: not-allowed;
    }
    .ips-filter-status {
        display: flex;
        align-items: center;
        min-height: 42px;
        min-width: 0;
        padding: 0 12px;
        border: 1px dashed #dce4f0;
        border-radius: 11px;
        color: #596b84;
        font-size: 11px;
        font-weight: 650;
    }
    .ips-filter-status-idle, .ips-filter-status-loading {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
    }
    .ips-filter-status-idle > span, .ips-filter-status-loading > span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ips-filter-status-idle svg {
        flex: none;
        color: #0a8a4b;
    }
    .ips-filter-status-loading {
        color: #315ee7;
    }
    .ips-content {
        transition: opacity .2s ease;
    }
    .ips-content.ips-is-loading {
        opacity: .55;
        pointer-events: none;
    }

    .ips-summary-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }
    @media (min-width: 1024px) {
        .ips-summary-grid.has-two {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .ips-score-card {
        display: flex;
        flex-direction: column;
        gap: 16px;
        border-top: 3px solid #315ee7;
    }
    .ips-score-card + .ips-score-card {
        border-top-color: #7954d8;
    }
    .ips-score-head {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .ips-score-head h2 {
        margin: 3px 0 0;
        font-size: 15px;
        font-weight: 760;
        letter-spacing: -.02em;
        color: var(--kr-ink);
    }
    .ips-score-value {
        display: flex;
        align-items: baseline;
        gap: 8px;
    }
    .ips-score-value strong {
        font-size: clamp(34px, 4vw, 44px);
        line-height: 1;
        font-weight: 800;
        letter-spacing: -.05em;
        color: var(--kr-ink);
        font-variant-numeric: tabular-nums;
    }
    .ips-score-value span {
        color: var(--kr-muted);
        font-size: 12px;
        font-weight: 700;
    }
    .ips-meter {
        height: 8px;
        overflow: hidden;
        border-radius: 999px;
        background: #edf1f7;
    }
    .ips-meter > span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #4169e1, #7367f0);
        transition: width .5s cubic-bezier(.16, 1, .3, 1);
    }
    .ips-meter.is-small {
        height: 5px;
        margin-top: 7px;
    }
    .ips-party-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        padding-top: 16px;
        border-top: 1px solid var(--kr-line);
    }
    .ips-party {
        min-width: 0;
        padding: 11px 12px;
        border: 1px solid var(--kr-line);
        border-radius: 12px;
        background: #f8faff;
    }
    .ips-party-label {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        overflow: hidden;
        color: var(--kr-muted);
        font-size: 11px;
        font-weight: 650;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ips-party-dot {
        width: 8px;
        height: 8px;
        flex: none;
        border-radius: 999px;
        background: currentColor;
    }
    .ips-party-dot.kpi-blue { background: #315ee7; }
    .ips-party-dot.kpi-violet { background: #7954d8; }
    .ips-party-dot.kpi-teal { background: #078776; }
    .ips-party-dot.kpi-amber { background: #d68a1a; }
    .ips-party-dot.kpi-green { background: #0a8a4b; }
    .ips-party-dot.kpi-red { background: #c53030; }
    .ips-party strong {
        display: block;
        margin-top: 5px;
        color: var(--kr-ink);
        font-size: 18px;
        font-weight: 780;
        letter-spacing: -.03em;
        font-variant-numeric: tabular-nums;
    }
    .ips-score-card .is-empty, .ips-party strong.is-empty {
        color: #9aa6b8;
        font-size: 13px;
        font-weight: 650;
        letter-spacing: 0;
    }
    .ips-score-value strong.is-empty {
        font-size: clamp(34px, 4vw, 44px);
    }
    .ips-score-card > .mt-3 {
        margin-top: 0;
    }

    .ips-table {
        min-width: 560px;
    }
    .ips-table th.ips-party-cell {
        min-width: 180px;
        background: transparent;
        color: var(--kr-ink);
        text-transform: none;
        letter-spacing: 0;
        font-size: 12px;
    }
    .ips-table .ips-party-cell .ips-party-label {
        color: var(--kr-ink);
        font-size: 12px;
        font-weight: 760;
        white-space: normal;
    }
    .ips-table .ips-party-cell small {
        display: block;
        margin-top: 4px;
        color: #8a97aa;
        font-size: 10px;
        font-weight: 600;
    }
    .ips-table td.num {
        color: #263b59;
        font-weight: 700;
    }
    .ips-table td.is-empty {
        color: #9aa6b8;
        font-weight: 600;
    }
    .ips-table .ips-grand-total th, .ips-table .ips-grand-total td {
        padding: 13px 12px;
        border-color: #d9e2ff;
        background: #eef3ff;
        color: #1e3a8a;
        font-size: 13px;
        font-weight: 800;
        text-transform: none;
        letter-spacing: -.01em;
    }

    .ips-method-body {
        display: grid;
        gap: 16px;
        padding: 4px 18px 18px;
    }
    .ips-method .section-summary-copy .panel-overline {
        font-size: 9px;
    }
    .ips-method summary:hover .section-chevron {
        color: #315ee7;
    }
    .ips-steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 12px;
        margin: 0;
        padding: 0;
        list-style: none;
        counter-reset: ips-step;
    }
    .ips-steps li {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 5px;
        padding: 14px 14px 14px 52px;
        border: 1px solid var(--kr-line);
        border-radius: 14px;
        background: #f8faff;
        counter-increment: ips-step;
    }
    .ips-steps li::before {
        content: counter(ips-step, decimal-leading-zero);
        position: absolute;
        top: 14px;
        left: 14px;
        width: 28px;
        height: 28px;
        display: grid;
        place-items: center;
        border-radius: 9px;
        background: #edf3ff;
        color: #315ee7;
        font-size: 10px;
        font-weight: 800;
    }
    .ips-steps strong {
        color: var(--kr-ink);
        font-size: 12px;
        font-weight: 760;
    }
    .ips-steps span {
        color: #52647d;
        font-size: 11px;
        line-height: 1.6;
    }
    .ips-notes {
        display: grid;
        gap: 6px;
        margin: 0;
        padding: 12px 14px 12px 30px;
        border-radius: 12px;
        background: #f6f8fc;
        color: #60728b;
        font-size: 11px;
        line-height: 1.6;
        list-style: disc;
    }

    @media (max-width: 768px) {
        .ips-score-card {
            padding: 16px;
        }
        .ips-party-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .ips-steps li {
            padding: 12px 12px 12px 48px;
        }
        .ips-method-body {
            padding: 4px 14px 14px;
        }
    }

    html.dark .ips-filter-status, .dark .ips-filter-status {
        border-color: #334155;
        color: #94a3b8;
    }
    html.dark .ips-filter-fields select:disabled, .dark .ips-filter-fields select:disabled {
        background: #1e293b;
        color: #94a3b8;
    }
    html.dark .ips-score-head h2, html.dark .ips-score-value strong, html.dark .ips-party strong,
    html.dark .ips-steps strong, html.dark .ips-table .ips-party-cell .ips-party-label, html.dark .ips-table td.num,
    .dark .ips-score-head h2, .dark .ips-score-value strong, .dark .ips-party strong,
    .dark .ips-steps strong, .dark .ips-table .ips-party-cell .ips-party-label, .dark .ips-table td.num {
        color: #e6edf7;
    }
    html.dark .ips-score-card .is-empty, html.dark .ips-table td.is-empty,
    .dark .ips-score-card .is-empty, .dark .ips-table td.is-empty {
        color: #64748b;
    }
    html.dark .ips-meter, .dark .ips-meter {
        background: #1e293b;
    }
    html.dark .ips-party, html.dark .ips-steps li, html.dark .ips-notes,
    .dark .ips-party, .dark .ips-steps li, .dark .ips-notes {
        border-color: #334155;
        background: #111c33;
    }
    html.dark .ips-score-card, .dark .ips-score-card {
        border-top-color: #4169e1;
    }
    html.dark .ips-score-card + .ips-score-card, .dark .ips-score-card + .ips-score-card {
        border-top-color: #7954d8;
    }
    html.dark .ips-steps span, html.dark .ips-notes, .dark .ips-steps span, .dark .ips-notes {
        color: #94a3b8;
    }
    html.dark .ips-steps li::before, .dark .ips-steps li::before {
        background: #1e2b4d;
        color: #93b4ff;
    }
    html.dark .ips-table .ips-grand-total th, html.dark .ips-table .ips-grand-total td,
    .dark .ips-table .ips-grand-total th, .dark .ips-table .ips-grand-total td {
        border-color: rgba(129, 140, 248, .25);
        background: rgba(99, 102, 241, .16);
        color: #c7d2fe;
    }
    html.dark .ips-preset, .dark .ips-preset {
        border-color: #334155;
        background: #0f172a;
        color: #cbd5e1;
    }
    html.dark .ips-preset.is-active, .dark .ips-preset.is-active {
        border-color: #4169e1;
        background: #4169e1;
        color: #fff;
    }

    .ips-drivers-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .ips-drivers-head h2 {
        margin: 4px 0 0;
        color: var(--kr-ink);
        font-size: 17px;
        font-weight: 760;
        letter-spacing: -.02em;
    }
    .ips-drivers-head p, .ips-drivers-foot {
        margin: 5px 0 0;
        color: #5b6b82;
        font-size: 12px;
        line-height: 1.6;
    }
    .ips-drivers-foot {
        margin-top: 14px;
        font-size: 11px;
    }
    .ips-drivers-note {
        margin: 12px 0 0;
        font-size: 12px;
        line-height: 1.6;
    }
    .ips-driver-legend, .ips-driver > summary {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 3fr) 76px 16px;
        align-items: center;
        gap: 14px;
    }
    .ips-driver-legend {
        margin-top: 16px;
        padding-bottom: 8px;
        color: #5b6b82;
        font-size: 11px;
        font-weight: 650;
    }
    .ips-driver {
        --ips-bar: #5b6b82;
        border-top: 1px solid var(--kr-line);
    }
    .ips-driver.is-up { --ips-bar: #0a8a4b; }
    .ips-driver.is-down { --ips-bar: #d03b3b; }
    .ips-driver > summary {
        padding: 12px 0;
        cursor: pointer;
        list-style: none;
    }
    .ips-driver > summary::-webkit-details-marker {
        display: none;
    }
    .ips-driver > summary:hover strong {
        color: #315ee7;
    }
    .ips-driver > summary:focus-visible {
        outline: 2px solid #315ee7;
        outline-offset: 2px;
        border-radius: 8px;
    }
    .ips-driver > summary .ips-delta {
        justify-self: end;
    }
    .ips-driver-name strong {
        display: block;
        color: var(--kr-ink);
        font-size: 13px;
        font-weight: 700;
    }
    .ips-driver-name small {
        display: block;
        margin-top: 2px;
        color: #5b6b82;
        font-size: 11px;
        font-variant-numeric: tabular-nums;
    }
    .ips-driver-track {
        position: relative;
        height: 16px;
    }
    .ips-driver-bar {
        position: absolute;
        inset-block: 1px;
        border-radius: 0 4px 4px 0;
        background: var(--ips-bar);
    }
    .ips-driver.is-down .ips-driver-bar {
        border-radius: 4px 0 0 4px;
    }
    .ips-driver-zero {
        position: absolute;
        inset-block: -4px;
        width: 1px;
        background: #94a3b8;
    }
    .ips-driver-chevron {
        color: #6b7b91;
        transition: transform .2s ease;
    }
    .ips-driver[open] .ips-driver-chevron {
        transform: rotate(180deg);
    }
    .ips-driver-items {
        overflow-x: auto;
        margin-bottom: 14px;
        padding: 4px 14px;
        border-radius: 12px;
        background: #f6f8fc;
        font-size: 12px;
    }
    .ips-driver-items table {
        width: 100%;
        min-width: 520px;
        border-collapse: collapse;
    }
    .ips-driver-items th, .ips-driver-items td {
        padding: 9px 0 9px 14px;
        color: #405372;
        line-height: 1.5;
        text-align: left;
        vertical-align: top;
    }
    .ips-driver-items th {
        color: #5b6b82;
        font-size: 11px;
        font-weight: 650;
    }
    .ips-driver-items th:first-child, .ips-driver-items td:first-child {
        padding-left: 0;
    }
    .ips-driver-items tbody tr {
        border-top: 1px solid var(--kr-line);
    }
    .ips-driver-items .num {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .ips-driver-item-values {
        display: none;
        margin-top: 3px;
        color: #5b6b82;
        font-size: 11px;
    }
    .ips-driver-items p {
        margin: 8px 0;
    }
    @media (max-width: 768px) {
        .ips-driver-items table {
            min-width: 0;
        }
        .ips-driver-items :is(th, td):is(:nth-child(2), :nth-child(3)) {
            display: none;
        }
        .ips-driver-item-values {
            display: block;
        }
        .ips-driver-legend span:first-child {
            display: none;
        }
        .ips-driver-legend {
            grid-template-columns: 1fr;
        }
        .ips-driver > summary {
            grid-template-columns: minmax(0, 1fr) auto 16px;
            gap: 8px 10px;
        }
        .ips-driver-track {
            grid-row: 2;
            grid-column: 1 / -1;
        }
    }
    .dark .ips-driver { --ips-bar: #94a3b8; }
    .dark .ips-driver.is-up { --ips-bar: #22b868; }
    .dark .ips-driver.is-down { --ips-bar: #ef6060; }
    .dark .ips-drivers-head h2, .dark .ips-driver-name strong {
        color: #e6edf7;
    }
    .dark .ips-drivers-head p, .dark .ips-drivers-foot, .dark .ips-driver-legend, .dark .ips-driver-name small, .dark .ips-driver-item-values, .dark .ips-driver-items th {
        color: #a9b6c9;
    }
    .dark .ips-driver-items {
        background: #111c33;
    }
    .dark .ips-driver-items td {
        color: #cbd5e1;
    }
</style>
