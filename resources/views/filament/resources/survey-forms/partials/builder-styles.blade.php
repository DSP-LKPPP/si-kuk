<style>
    .kuk-builder, .kb-sticky {
        --kb-card: #fff; --kb-line: #e2e6ee; --kb-text: #0f172a; --kb-muted: #5b6779; --kb-warn: #b45309; --kb-danger: #dc2626;
        --kb-primary: var(--primary-500, #2563eb); --kb-accent: var(--primary-700, #1d4ed8);
        --kb-soft: color-mix(in srgb, var(--kb-primary) 7%, var(--kb-card));
    }
    .dark .kuk-builder, .dark .kb-sticky {
        --kb-card: #111827; --kb-line: #2a3649; --kb-text: #f8fafc; --kb-muted: #9aa8bc; --kb-warn: #fbbf24; --kb-danger: #f87171;
        --kb-accent: var(--primary-400, #93c5fd);
        --kb-soft: color-mix(in srgb, var(--kb-primary) 10%, var(--kb-card));
    }
    .kuk-builder { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 20px; padding-bottom: max(90px, var(--kb-sticky-space, 0px)); color: var(--kb-text); font-size: 14px; }
    .kuk-builder [hidden], .kb-sticky [hidden] { display: none !important; }
    .kuk-builder :is(button, summary, a, input, select):focus-visible, .kb-sticky :is(button, a):focus-visible { outline: 2px solid var(--kb-primary); outline-offset: 2px; }

    /* Kartu */
    .kb-card { border: 1px solid var(--kb-line); border-radius: 16px; background: var(--kb-card); }
    .kb-card + .kb-card, .kb-questions { margin-top: 20px; }
    .kb-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 22px; border-bottom: 1px solid var(--kb-line); }
    .kb-head h2, .kb-questions-head h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .kb-head p { margin: 3px 0 0; color: var(--kb-muted); font-size: 13px; }
    .kb-body { padding: 20px 22px; }
    summary.kb-head { cursor: pointer; list-style: none; border-radius: 16px; }
    summary.kb-head::-webkit-details-marker { display: none; }
    details:not([open]) > summary.kb-head { border-bottom: 0; }
    .kb-chip { display: inline-flex; flex: none; padding: 4px 10px; border-radius: 999px; background: var(--kb-soft); color: var(--kb-accent); font-size: 12px; font-weight: 600; }

    /* Status versi */
    .kb-status { display: flex; align-items: baseline; gap: 10px; margin-bottom: 20px; padding: 14px 18px; border-radius: 14px; background: color-mix(in srgb, #16a34a 10%, var(--kb-card)); line-height: 1.55; }
    .kb-status::before { flex: none; width: 9px; height: 9px; border-radius: 50%; background: #16a34a; content: ""; }
    .kb-status.is-draft { background: color-mix(in srgb, #f59e0b 12%, var(--kb-card)); }
    .kb-status.is-draft::before { background: #f59e0b; }
    .kb-status p { margin: 0; }
    .kb-status p + p { margin-top: 2px; color: var(--kb-muted); font-size: 13px; }
    .kb-error { margin-bottom: 20px; padding: 14px 18px; border-radius: 14px; background: color-mix(in srgb, #ef4444 10%, var(--kb-card)); color: var(--kb-danger); }
    .kb-error ul { margin: 4px 0 0 18px; list-style: disc; }

    /* Isian */
    .kb-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .kb-grid .full { grid-column: 1 / -1; }
    .kb-field { min-width: 0; }
    .kb-field > label, .kb-label, .kb-usage legend { display: block; margin-bottom: 6px; padding: 0; color: var(--kb-text); font-size: 13px; font-weight: 600; }
    .kb-req { color: var(--kb-danger); }
    .kb-input, .kb-select, .kb-textarea { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); color: var(--kb-text); font-size: 14px; }
    .kb-input:focus, .kb-select:focus, .kb-textarea:focus, .kb-rich-wrap:focus-within { border-color: var(--kb-primary); outline: 0; box-shadow: 0 0 0 3px color-mix(in srgb, var(--kb-primary) 16%, transparent); }
    .kb-select { padding-inline-end: 34px; }
    .kb-textarea { min-height: 84px; resize: vertical; }
    .kb-help, .kb-type-help { margin-top: 6px; color: var(--kb-muted); font-size: 12.5px; font-weight: 400; line-height: 1.5; }
    .kb-usage { display: grid; grid-template-columns: minmax(0, .4fr) minmax(0, 1.6fr); gap: 16px; }
    .kb-usage fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
    .kb-tuk { display: flex; flex-wrap: wrap; gap: 8px; }
    .kb-tuk label { display: flex; align-items: center; gap: 8px; min-height: 42px; padding: 8px 12px; border: 1px solid var(--kb-line); border-radius: 10px; cursor: pointer; }
    .kb-tuk label:has(:checked) { border-color: var(--kb-primary); background: var(--kb-soft); }
    .kb-tuk input, .kb-switch input { accent-color: var(--kb-primary); }
    .kb-usage-hint { color: var(--kb-muted); font-size: 13px; line-height: 1.55; }
    .kb-usage-hint p { margin: 0; }
    .kb-advanced { padding-top: 14px; border-top: 1px solid var(--kb-line); }
    .kb-advanced summary { cursor: pointer; font-weight: 600; }
    .kb-advanced .kb-field { margin-top: 14px; }

    /* Editor teks: tombol format hanya tampil saat sedang mengetik */
    .kb-rich-wrap { overflow: hidden; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); }
    .kb-rich-toolbar { display: none; flex-wrap: wrap; gap: 2px; padding: 5px; border-bottom: 1px solid var(--kb-line); }
    .kb-rich-wrap:focus-within .kb-rich-toolbar { display: flex; }
    .kb-rich-tool { min-width: 32px; height: 32px; padding: 0 9px; border: 0; border-radius: 7px; background: transparent; color: var(--kb-text); font-size: 13px; cursor: pointer; }
    .kb-rich-tool:hover { background: var(--kb-soft); }
    .kb-rich-editor { min-height: 42px; padding: 10px 12px; outline: 0; font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }
    .kb-rich-editor:empty::before { color: var(--kb-muted); content: attr(data-placeholder); pointer-events: none; }
    .kb-rich-editor.is-question { min-height: 66px; font-size: 15px; }
    :is(.kb-rich-editor, .kb-preview-rich, .kb-section-desc) p { margin: 0 0 5px; }
    :is(.kb-rich-editor, .kb-preview-rich, .kb-section-desc) ul { padding-left: 22px; list-style: disc; }
    :is(.kb-rich-editor, .kb-preview-rich, .kb-section-desc) ol { padding-left: 22px; list-style: decimal; }

    /* Tombol */
    .kb-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 16px; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); color: var(--kb-text); font-size: 14px; font-weight: 600; cursor: pointer; }
    .kb-btn:hover { border-color: var(--kb-primary); }
    .kb-btn-primary { border-color: transparent; background: var(--primary-600, #2563eb); color: #fff; }
    .kb-btn-primary:hover { background: var(--primary-700, #1d4ed8); }
    .kb-add { padding: 4px 0; border: 0; background: transparent; color: var(--kb-accent); font-size: 13px; font-weight: 600; cursor: pointer; }
    .kb-add:hover { text-decoration: underline; }
    .kb-tools { display: flex; flex: none; gap: 2px; }
    .kb-icon { display: grid; flex: none; place-items: center; width: 36px; height: 36px; border: 0; border-radius: 9px; background: transparent; color: var(--kb-muted); cursor: pointer; }
    .kb-icon:hover:not(:disabled) { background: var(--kb-soft); color: var(--kb-text); }
    .kb-icon.is-danger:hover { color: var(--kb-danger); }
    .kb-icon:disabled { opacity: .3; cursor: default; }
    .kb-icon svg { width: 18px; height: 18px; }

    /* Bagian dan daftar pertanyaan */
    .kb-questions-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .kb-section { margin-bottom: 20px; border: 1px solid var(--kb-line); border-radius: 16px; background: var(--kb-card); scroll-margin-top: 20px; }
    .kb-section-head { padding: 12px 14px 16px 22px; border-bottom: 1px solid var(--kb-line); }
    .kb-section-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; color: var(--kb-muted); font-size: 13px; }
    .kb-section-title-input { display: block; width: calc(100% + 10px); margin: 0 0 4px -10px; padding: 6px 10px; border: 1px solid transparent; border-radius: 9px; background: transparent; color: var(--kb-text); font-size: 18px; font-weight: 700; }
    .kb-section-title-input:hover { border-color: var(--kb-line); }
    .kb-section-title-input:focus { border-color: var(--kb-primary); outline: 0; }
    .kb-section-desc { max-width: 75ch; color: var(--kb-muted); line-height: 1.6; }
    .kb-section-head .kb-rich-wrap { margin-inline-end: 8px; }
    .kb-question { border-bottom: 1px solid var(--kb-line); }
    .kb-q-row { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto 18px; align-items: center; gap: 12px; width: 100%; min-height: 60px; padding: 11px 20px; border: 0; background: transparent; color: var(--kb-text); font-size: 14px; text-align: start; cursor: pointer; }
    .kb-q-row:hover { background: var(--kb-soft); }
    .kb-q-row:focus-visible { outline-offset: -2px !important; }
    .kb-q-num { color: var(--kb-muted); font-variant-numeric: tabular-nums; }
    .kb-q-text { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-height: 1.5; overflow-wrap: anywhere; }
    .kb-q-meta { margin-top: 1px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-q-required { color: var(--kb-muted); font-size: 12.5px; }
    .kb-q-row svg { width: 18px; height: 18px; color: var(--kb-muted); }
    .kb-problem { color: var(--kb-warn); font-weight: 600; }
    .kb-question.is-open { border-inline-start: 3px solid var(--kb-primary); background: color-mix(in srgb, var(--kb-primary) 3%, var(--kb-card)); }
    .kb-question.is-open .kb-q-row { min-height: 52px; padding-inline-start: 17px; }
    .kb-question.is-open .kb-q-row svg { transform: rotate(180deg); }
    .kb-question.is-open .kb-q-text { font-weight: 700; }
    .kb-q-editor { display: grid; gap: 18px; padding: 4px 22px 14px 19px; }
    .kb-qrow { display: grid; grid-template-columns: minmax(0, 1fr) 210px; gap: 16px; }
    .kb-options { display: grid; gap: 10px; }
    .kb-options .kb-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 160px), 1fr)); }
    .kb-option { display: flex; gap: 6px; }
    .kb-addrow { padding: 10px 14px; }
    .kb-addrow .kb-btn { width: 100%; border-style: dashed; color: var(--kb-accent); }
    .kb-more { border-top: 1px solid var(--kb-line); }
    .kb-more > summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 0; font-size: 13px; font-weight: 600; cursor: pointer; list-style: none; }
    .kb-more > summary::-webkit-details-marker { display: none; }
    .kb-more > summary span { color: var(--kb-muted); font-weight: 400; }
    .kb-more > summary::after { flex: none; color: var(--kb-accent); content: "Buka"; }
    .kb-more[open] > summary::after { content: "Tutup"; }
    .kb-more > summary span { margin-inline-start: auto; }
    .kb-more[open] { padding-bottom: 12px; }
    .kb-more + .kb-more { margin-top: -18px; }
    .kb-qtools { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: -18px; padding-top: 10px; border-top: 1px solid var(--kb-line); }
    .kb-switch { display: flex; align-items: center; gap: 8px; min-height: 36px; font-weight: 600; cursor: pointer; }

    /* Pratinjau */
    .kb-preview { padding: 16px; border: 1px solid var(--kb-line); border-radius: 12px; background: var(--kb-card); }
    .kb-preview :is(input, textarea, select) { pointer-events: none; }
    .kb-preview-rich { line-height: 1.6; overflow-wrap: anywhere; }
    .kb-preview-instruction { color: var(--kb-muted); font-size: 13px; }
    .kb-preview-answer { max-width: 680px; margin-top: 12px; }
    .kb-answer-choice { display: flex; align-items: center; gap: 9px; margin: 8px 0; }
    .kb-scale-preview { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; color: var(--kb-muted); font-size: 13px; }
    .kb-scale-preview > div { display: flex; flex-wrap: wrap; gap: 6px; }
    .kb-num { display: grid; flex: none; place-items: center; width: 26px; height: 26px; border-radius: 7px; background: var(--kb-soft); color: var(--kb-text); font-size: 12px; }
    .kb-rating-preview { color: var(--kb-accent); font-size: 26px; letter-spacing: 4px; }
    .kb-grid-preview { width: 100%; border-collapse: collapse; font-size: 13px; }
    .kb-grid-preview :is(th, td) { padding: 8px; border: 1px solid var(--kb-line); text-align: center; }
    .kb-grid-preview td:first-child { min-width: 110px; text-align: left; }
    .kb-file-preview { display: flex; align-items: center; gap: 14px; padding: 12px; border: 1px dashed var(--kb-line); border-radius: 9px; }
    .kb-file-preview small { color: var(--kb-muted); }

    /* Daftar isi */
    .kb-side { position: sticky; top: 20px; align-self: start; max-height: calc(100vh - 120px); overflow-y: auto; }
    .kb-side h2 { margin: 0 0 8px 10px; font-size: 13px; font-weight: 600; color: var(--kb-muted); }
    .kb-outline-item { display: block; width: 100%; padding: 9px 10px; border: 0; border-radius: 10px; background: transparent; color: var(--kb-text); font-size: 13.5px; line-height: 1.4; text-align: start; cursor: pointer; }
    .kb-outline-item:hover { background: var(--kb-soft); }
    .kb-outline-item small { display: block; margin-top: 1px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-empty { padding: 28px; color: var(--kb-muted); text-align: center; }

    /* Bilah simpan */
    .kb-sticky { position: fixed; z-index: 19; right: 0; bottom: 0; left: var(--kb-sticky-left, 0px); display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px clamp(14px, 2.2vw, 32px) calc(12px + env(safe-area-inset-bottom, 0px)); border-top: 1px solid var(--kb-line); background: var(--kb-card); }
    .kb-sticky .meta { min-width: 0; color: var(--kb-muted); font-size: 13px; line-height: 1.5; }
    .kb-sticky .meta b { color: var(--kb-text); }
    .kb-actions { display: flex; flex: none; gap: 8px; }

    @media (max-width: 1050px) {
        .kuk-builder { grid-template-columns: minmax(0, 1fr); }
        .kb-side { display: none; }
    }
    @media (max-width: 700px) {
        .kb-grid, .kb-usage, .kb-qrow { grid-template-columns: minmax(0, 1fr); }
        .kb-head, .kb-body { padding: 16px; }
        .kb-section-head { padding: 8px 8px 14px 16px; }
        .kb-q-row { grid-template-columns: 22px minmax(0, 1fr) 18px; gap: 8px; padding: 11px 14px; }
        .kb-q-required { display: none; }
        .kb-q-editor { padding: 4px 14px 12px 11px; }
        .kb-icon { width: 40px; height: 40px; }
        .kb-input, .kb-select, .kb-textarea, .kb-rich-editor { font-size: 16px; }
        .kb-sticky { flex-direction: column; align-items: stretch; gap: 8px; }
        .kb-sticky-status { display: none; }
        .kb-actions { display: grid; grid-template-columns: .7fr 1.6fr; }
    }
</style>
