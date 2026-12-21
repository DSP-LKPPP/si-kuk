{{-- Gaya lencana perubahan dan grafik tren IPS PBJ; dipakai dasbor dan halaman IPS PBJ. --}}
<style>
    .ips-delta, .ips-spark { --ips-trend: #5b6b82; --ips-trend-text: #52627a; --ips-trend-bg: #eef2f7; }
    .ips-delta.is-up, .ips-spark.is-up { --ips-trend: #0a8a4b; --ips-trend-text: #08703d; --ips-trend-bg: #e3f6eb; }
    .ips-delta.is-down, .ips-spark.is-down { --ips-trend: #d03b3b; --ips-trend-text: #b42828; --ips-trend-bg: #fdecec; }
    .dark .ips-delta, .dark .ips-spark { --ips-trend: #94a3b8; --ips-trend-text: #cbd5e1; --ips-trend-bg: rgba(148, 163, 184, .16); }
    .dark .ips-delta.is-up, .dark .ips-spark.is-up { --ips-trend: #22b868; --ips-trend-text: #6ee7a8; --ips-trend-bg: rgba(34, 184, 104, .16); }
    .dark .ips-delta.is-down, .dark .ips-spark.is-down { --ips-trend: #ef6060; --ips-trend-text: #fca5a5; --ips-trend-bg: rgba(239, 96, 96, .16); }

    .ips-delta, .ips-score-value .ips-delta {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex: none;
        padding: 3px 8px;
        border-radius: 999px;
        background: var(--ips-trend-bg);
        color: var(--ips-trend-text);
        font-size: 11px;
        font-weight: 750;
        line-height: 1.3;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .ips-delta > span, .ips-score-value .ips-delta > span {
        color: inherit;
        font-size: inherit;
        font-weight: inherit;
    }
    .ips-score-value .ips-delta {
        align-self: center;
        font-size: 12px;
    }
    .ips-delta svg {
        flex: none;
        width: 14px;
        height: 14px;
    }
    .ips-delta-empty {
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
    }

    .ips-party-value {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 4px 8px;
        margin-top: 5px;
    }
    .ips-party .ips-party-value strong {
        margin-top: 0;
    }
    .ips-party-value .ips-delta {
        padding: 2px 6px;
        font-size: 10px;
    }

    .ips-comparison-note {
        margin: 6px 0 0;
        color: #5b6b82;
        font-size: 11px;
        line-height: 1.6;
    }
    .ips-score-card .ips-comparison-note {
        margin-top: -8px;
    }
    .ips-comparison-note strong {
        font-weight: 750;
    }
    .ips-comparison-warning {
        display: block;
        color: #92560a;
    }

    .ips-spark {
        margin: 12px 0 0;
    }
    .ips-score-card .ips-spark {
        margin-top: 0;
    }
    .ips-spark-plot {
        position: relative;
        height: 64px;
    }
    .ips-spark-plot svg {
        display: block;
        width: 100%;
        height: 100%;
    }
    .ips-spark-line {
        fill: none;
        stroke: var(--ips-trend);
        stroke-width: 2px;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
    .ips-spark-area {
        fill: var(--ips-trend);
        opacity: .1;
    }
    .ips-spark-hit {
        position: absolute;
        inset-block: 0;
    }
    .ips-spark-hit::before {
        content: '';
        position: absolute;
        inset-block: 0;
        left: 50%;
        width: 1px;
        background: #94a3b8;
        opacity: 0;
    }
    .ips-spark-dot {
        position: absolute;
        left: 50%;
        box-sizing: content-box;
        width: 8px;
        height: 8px;
        border: 2px solid #fff;
        border-radius: 999px;
        background: var(--ips-trend);
        opacity: 0;
        transform: translate(-50%, -50%);
    }
    .ips-spark-dot.is-visible, .ips-spark-hit:hover .ips-spark-dot {
        opacity: 1;
    }
    .ips-spark-hit:hover::before {
        opacity: .6;
    }
    .ips-spark-tip {
        position: absolute;
        bottom: calc(100% + 4px);
        left: 50%;
        z-index: 20;
        padding: 6px 10px;
        border-radius: 8px;
        background: #172b4d;
        color: #dbe4f2;
        font-size: 11px;
        line-height: 1.4;
        white-space: nowrap;
        pointer-events: none;
        transform: translateX(-50%);
        visibility: hidden;
    }
    .ips-spark-tip strong {
        display: block;
        color: #fff;
        font-size: 13px;
    }
    .ips-spark-hit.is-start .ips-spark-tip {
        left: 0;
        transform: none;
    }
    .ips-spark-hit.is-end .ips-spark-tip {
        right: 0;
        left: auto;
        transform: none;
    }
    .ips-spark-hit:hover .ips-spark-tip {
        visibility: visible;
    }
    .ips-spark figcaption {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 4px;
        color: #64748b;
        font-size: 10px;
        font-weight: 600;
    }

    .ips-latest {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 10px;
        margin: 14px 0 0;
        padding: 10px 12px;
        border: 1px solid #e5ebf4;
        border-radius: 10px;
        background: #fff;
    }
    .ips-latest dt {
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
    }
    .ips-latest dd {
        margin: 4px 0 0;
        color: #172b4d;
        font-size: 15px;
    }
    .ips-latest dd strong {
        font-weight: 800;
    }
    .ips-latest dd small {
        color: #64748b;
        font-size: 11px;
        white-space: nowrap;
    }

    .dark .ips-delta-empty, .dark .ips-comparison-note, .dark .ips-spark figcaption, .dark .ips-latest dt, .dark .ips-latest dd small {
        color: #a9b6c9;
    }
    .dark .ips-comparison-warning {
        color: #fcd34d;
    }
    .dark .ips-spark-dot {
        border-color: #0f172a;
    }
    .dark .ips-spark-tip {
        background: #334155;
    }
    .dark .ips-latest {
        border-color: #1e293b;
        background: #0f172a;
    }
    .dark .ips-latest dd {
        color: #fff;
    }
</style>
