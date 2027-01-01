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
    summary.kb-head { cursor: pointer; list-style: none; border-radius: 16px; }
    summary.kb-head::-webkit-details-marker { display: none; }
    details:not([open]) > summary.kb-head { border-bottom: 0; }
    details[open] > summary.kb-head { border-radius: 16px 16px 0 0; }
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
    .kb-field { min-width: 0; }
    .kb-field > label, .kb-label { display: block; margin-bottom: 6px; padding: 0; color: var(--kb-text); font-size: 13px; font-weight: 600; }
    .kb-req { color: var(--kb-danger); }
    .kb-input, .kb-select, .kb-textarea { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); color: var(--kb-text); font-size: 14px; }
    .kb-input:focus, .kb-select:focus, .kb-textarea:focus, .kb-rich-wrap:focus-within { border-color: var(--kb-primary); outline: 0; box-shadow: 0 0 0 3px color-mix(in srgb, var(--kb-primary) 16%, transparent); }
    .kb-select { padding-inline-end: 34px; }
    .kb-textarea { min-height: 84px; resize: vertical; }
    .kb-help, .kb-type-help { margin-top: 6px; color: var(--kb-muted); font-size: 12.5px; font-weight: 400; line-height: 1.5; }
    .kb-field legend .kb-help, .kb-field label .kb-help { font-weight: 400; }

    /* Pengaturan template: keterangan di kiri, pilihan di kanan */
    .kb-settings { padding: 4px 22px 8px; container: kb-settings / inline-size; }
    .kb-setting { display: grid; grid-template-columns: 190px minmax(0, 1fr); grid-template-rows: auto 1fr; gap: 2px 28px; min-width: 0; margin: 0; padding: 22px 0; border: 0; }
    .kb-setting + .kb-setting { border-top: 1px solid var(--kb-line); }
    .kb-setting > h3 { margin: 0; padding: 0; font-size: 14px; font-weight: 700; }
    .kb-setting > p { grid-column: 1; margin: 0; color: var(--kb-muted); font-size: 12.5px; line-height: 1.5; }
    .kb-setting > :last-child { grid-row: 1 / span 2; grid-column: 2; }
    .kb-stack { display: grid; gap: 16px; min-width: 0; }
    .kb-stack fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
    .kb-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(104px, 1fr)); gap: 8px; }
    .kb-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .kb-pick { position: relative; display: flex; align-items: center; gap: 8px; min-height: 42px; padding: 8px 14px; border: 1px solid var(--kb-line); border-radius: 11px; background: var(--kb-card); font-weight: 600; cursor: pointer; transition: border-color .12s, background-color .12s; }
    .kb-pick small { display: block; color: var(--kb-muted); font-size: 12px; font-weight: 400; }
    .kb-pick small:empty { display: none; }
    .kb-cards .kb-pick { flex-direction: column; justify-content: center; min-height: 84px; padding: 12px 8px; font-size: 13.5px; text-align: center; }
    .kb-pick svg { width: 24px; height: 24px; color: var(--kb-muted); }
    .kb-pick input { accent-color: var(--kb-primary); }
    .kb-pick input[type="radio"], .kb-segment input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .kb-pick:hover { border-color: var(--kb-primary); }
    .kb-pick:has(:checked) { border-color: var(--kb-primary); background: var(--kb-soft); box-shadow: inset 0 0 0 1px var(--kb-primary); }
    .kb-pick:has(:checked) svg, .kb-pick:has([type="radio"]:checked) { color: var(--kb-accent); }
    .kb-pick:has(:focus-visible), .kb-segment label:has(:focus-visible) { outline: 2px solid var(--kb-primary); outline-offset: 2px; }
    .kb-segment { display: grid; grid-template-columns: repeat(2, 1fr); gap: 3px; max-width: 420px; padding: 3px; border-radius: 12px; background: var(--kb-soft); }
    .kb-segment label { position: relative; display: grid; place-items: center; min-height: 38px; padding: 4px 10px; border-radius: 9px; color: var(--kb-muted); font-size: 13.5px; font-weight: 600; text-align: center; cursor: pointer; }
    .kb-segment label:has(:checked) { background: var(--kb-card); color: var(--kb-accent); box-shadow: 0 1px 3px #0f172a33; }
    .kb-listbox { height: auto; margin-top: 8px; padding: 6px; background-image: none; }
    .kb-listbox option { padding: 8px 10px; border-radius: 8px; }
    .kb-impact { --tone: #2563eb; display: flex; gap: 11px; padding: 13px 16px; border-radius: 12px; background: color-mix(in srgb, var(--tone) 9%, var(--kb-card)); line-height: 1.5; }
    .kb-impact[data-tone="ok"] { --tone: #16a34a; }
    .kb-impact[data-tone="warn"] { --tone: #f59e0b; }
    .kb-impact[data-tone="bad"] { --tone: #ef4444; }
    .kb-impact::before { flex: none; width: 9px; height: 9px; margin-top: 6px; border-radius: 50%; background: var(--tone); content: ""; }
    .kb-impact p { margin: 2px 0 0; color: var(--kb-muted); font-size: 13px; }
    .kb-impact a { color: var(--kb-accent); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
    details[open] > summary .when-closed, details:not([open]) > summary .when-open { display: none; }
    @container kb-settings (max-width: 620px) {
        .kb-setting { grid-template-columns: minmax(0, 1fr); grid-template-rows: none; }
        .kb-setting > :last-child { grid-row: auto; grid-column: 1; margin-top: 12px; }
    }

    /* Editor teks: tombol format hanya tampil saat sedang mengetik */
    .kb-rich-wrap { overflow: hidden; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); }
    .kb-rich-toolbar { display: none; flex-wrap: wrap; gap: 2px; padding: 5px; border-bottom: 1px solid var(--kb-line); }
    .kb-rich-wrap:focus-within .kb-rich-toolbar { display: flex; }
    .kb-rich-tool { min-width: 32px; height: 32px; padding: 0 9px; border: 0; border-radius: 7px; background: transparent; color: var(--kb-text); font-size: 13px; cursor: pointer; }
    .kb-rich-tool:hover { background: var(--kb-soft); }
    .kb-rich-editor { min-height: 42px; padding: 10px 12px; outline: 0; font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }
    .kb-rich-editor:empty::before { color: var(--kb-muted); content: attr(data-placeholder); pointer-events: none; }
    .kb-rich-editor.is-question { min-height: 66px; font-size: 15px; }
    :is(.kb-rich-editor, .kb-section-desc) p { margin: 0 0 5px; }
    :is(.kb-rich-editor, .kb-section-desc) ul { padding-left: 22px; list-style: disc; }
    :is(.kb-rich-editor, .kb-section-desc) ol { padding-left: 22px; list-style: decimal; }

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
    .kb-question { position: relative; border-bottom: 1px solid var(--kb-line); }
    .kb-q-row { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto 18px; align-items: center; gap: 12px; width: 100%; min-height: 60px; padding: 11px 20px; border: 0; background: transparent; color: var(--kb-text); font-size: 14px; text-align: start; cursor: pointer; }
    .kb-question .kb-q-row { padding-inline-start: 32px; }
    .kb-question:not(.is-open) .kb-q-row { grid-template-columns: 28px minmax(0, 1fr) auto 68px 18px; }
    /* Mengubah urutan: pegangan geser di kiri, panah di samping keterangan wajib */
    .kb-grip { position: absolute; z-index: 1; top: 0; left: 4px; display: grid; place-items: center; width: 26px; height: 100%; color: var(--kb-muted); cursor: grab; opacity: .55; touch-action: none; }
    .kb-grip svg { width: 18px; height: 18px; }
    .kb-moves { position: absolute; top: 0; right: 50px; bottom: 0; align-items: center; }
    .kb-moves .kb-icon { width: 34px; height: 40px; }
    .kb-moves .kb-icon:not(:disabled) { opacity: .65; }
    .kb-question:is(:hover, :focus-within) :is(.kb-grip, .kb-moves .kb-icon:not(:disabled)) { opacity: 1; }
    .is-open > .kb-grip { left: 1px; height: 52px; }
    .kb-question.is-dragging { opacity: .4; }
    .kb-question.is-moved { animation: kb-moved 1.4s ease-out; }
    @keyframes kb-moved { from { background: color-mix(in srgb, var(--kb-primary) 22%, var(--kb-card)); } }
    .kb-drop { position: relative; z-index: 2; height: 0; }
    .kb-drop::before { position: absolute; inset: -2px 8px auto; height: 4px; border-radius: 4px; background: var(--kb-primary); content: ""; }
    .is-sorting, .is-sorting * { cursor: grabbing !important; user-select: none; }
    .is-sorting iframe { pointer-events: none; }
    .kb-drag-ghost { position: fixed; z-index: 40; top: 0; left: 0; max-width: min(360px, 70vw); padding: 9px 14px; overflow: hidden; border: 1px solid var(--kb-primary); border-radius: 10px; background: var(--kb-card); box-shadow: 0 14px 28px -12px #0f172a80; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; pointer-events: none; }
    .kb-q-row:hover { background: var(--kb-soft); }
    .kb-q-row:focus-visible { outline-offset: -2px !important; }
    .kb-q-num { color: var(--kb-muted); font-variant-numeric: tabular-nums; }
    .kb-q-text { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-height: 1.5; overflow-wrap: anywhere; }
    .kb-q-meta { margin-top: 1px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-q-required { color: var(--kb-muted); font-size: 12.5px; }
    .kb-q-row svg { width: 18px; height: 18px; color: var(--kb-muted); }
    .kb-problem { color: var(--kb-warn); font-weight: 600; }
    .kb-question.is-open { border-inline-start: 3px solid var(--kb-primary); background: color-mix(in srgb, var(--kb-primary) 3%, var(--kb-card)); }
    .kb-question.is-open .kb-q-row { min-height: 52px; padding-inline-start: 29px; }
    .kb-question.is-open .kb-q-row svg { transform: rotate(180deg); }
    .kb-question.is-open .kb-q-text { font-weight: 700; }
    .kb-q-editor { padding: 2px 14px 14px 19px; container: kb-editor / inline-size; }
    .kb-workspace { display: grid; grid-template-areas: "main rail"; grid-template-columns: minmax(0, 1fr) 44px; gap: 0 16px; }
    .kb-workspace.has-panel { grid-template-areas: "main panel rail"; grid-template-columns: minmax(0, 1fr) 320px 44px; }
    .kb-main { display: flex; grid-area: main; flex-direction: column; gap: 16px; min-width: 0; container: kb-main / inline-size; }
    .kb-qrow { display: grid; grid-template-columns: minmax(0, 1fr) 190px; align-items: start; gap: 12px; }
    .kb-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .kb-fields { display: grid; grid-template-columns: 90px minmax(0, 1fr); gap: 12px; max-width: 560px; }
    .kb-main .kb-field, .kb-panel .kb-field { display: block; }
    :is(.kb-pair, .kb-fields) .kb-field { align-self: end; }

    /* Pilihan jawaban ditulis langsung di garisnya, seperti yang dilihat pengisi */
    .kb-choices { display: grid; gap: 2px; }
    .kb-option { display: flex; align-items: center; gap: 10px; }
    .kb-glyph { flex: none; width: 18px; height: 18px; border: 1.5px solid var(--kb-muted); border-radius: 50%; opacity: .7; }
    .is-checkbox .kb-glyph { border-radius: 5px; }
    .is-select .kb-glyph { width: 22px; height: auto; border: 0; font-size: 13px; }
    .kb-line { flex: 1; min-width: 0; min-height: 40px; padding: 8px 2px; border: 0; border-bottom: 1px solid transparent; background: transparent; color: var(--kb-text); font-size: 14px; }
    .kb-option:hover .kb-line:not(.is-fixed) { border-color: var(--kb-line); }
    .kb-line:is(input):is(:focus, :focus-visible) { border-color: var(--kb-primary); outline: 0 !important; box-shadow: 0 1px 0 var(--kb-primary); }
    .kb-line small { margin-inline-start: 6px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-option .kb-icon { opacity: .55; }
    .kb-option:is(:hover, :focus-within) .kb-icon { opacity: 1; }
    .kb-option-add { display: flex; flex-wrap: wrap; gap: 4px 18px; padding-inline-start: 28px; }

    /* Ringkasan pengaturan yang sudah terisi */
    .kb-facts { display: flex; flex-wrap: wrap; gap: 6px; }
    .kb-facts:empty { display: none; }
    .kb-fact { display: inline-flex; align-items: center; gap: 6px; max-width: 100%; min-height: 32px; padding: 3px 11px; border: 1px solid var(--kb-line); border-radius: 99px; background: var(--kb-card); color: var(--kb-text); font-size: 12.5px; cursor: pointer; }
    .kb-fact:hover { border-color: var(--kb-primary); }
    .kb-fact svg { flex: none; width: 15px; height: 15px; color: var(--kb-accent); }
    .kb-fact span { overflow: hidden; max-width: 46ch; text-overflow: ellipsis; white-space: nowrap; }

    /* Ikon pengaturan lanjutan */
    .kb-rail { position: relative; display: flex; grid-area: rail; flex-direction: column; gap: 4px; align-self: start; }
    .kb-rail button { position: relative; display: grid; place-items: center; width: 44px; height: 40px; border: 0; border-radius: 11px; background: transparent; color: var(--kb-muted); cursor: pointer; }
    .kb-rail button:hover { background: var(--kb-soft); color: var(--kb-text); }
    .kb-rail button[aria-expanded="true"] { background: var(--kb-soft); color: var(--kb-accent); }
    .kb-rail svg { width: 20px; height: 20px; }
    .kb-rail .is-set::after { position: absolute; top: 6px; right: 8px; width: 8px; height: 8px; border: 2px solid var(--kb-card); border-radius: 50%; background: var(--kb-primary); box-sizing: content-box; content: ""; }
    .kb-rail span { position: absolute; z-index: 5; right: calc(100% + 6px); padding: 5px 10px; border-radius: 8px; background: var(--kb-text); color: var(--kb-card); font-size: 12.5px; font-weight: 600; white-space: nowrap; opacity: 0; pointer-events: none; transition: opacity .12s; }
    .kb-rail button:is(:hover, :focus-visible) span { opacity: 1; }
    .kb-panel { grid-area: panel; align-self: start; min-width: 0; border: 1px solid var(--kb-line); border-radius: 14px; background: var(--kb-card); outline: 0; }
    .kb-panel.is-entering { animation: kb-panel .18s ease-out; }
    @keyframes kb-panel { from { opacity: 0; transform: translateX(10px); } }
    .kb-panel-head { display: flex; align-items: center; justify-content: space-between; padding: 8px 8px 4px 16px; }
    .kb-panel-head h3 { margin: 0; font-size: 14px; font-weight: 700; }
    .kb-panel-body { display: grid; gap: 14px; padding: 4px 16px 16px; }
    .kb-panel-body .kb-type-help { margin: 0; }
    .kb-panel-body > .kb-add { justify-self: start; text-align: start; }
    .kb-presets { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-presets > span { width: 100%; }

    @container kb-editor (max-width: 780px) {
        .kb-workspace, .kb-workspace.has-panel, .kb-workspace.is-preview { grid-template-areas: "main" "rail" "panel"; grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .kb-rail { flex-flow: row wrap; align-self: auto; }
        .kb-rail button { display: inline-flex; align-items: center; gap: 7px; width: auto; padding: 0 12px; border: 1px solid var(--kb-line); font-size: 13px; }
        .kb-rail span { position: static; padding: 0; background: none; color: inherit; opacity: 1; }
        .kb-rail svg { width: 17px; height: 17px; }
        .kb-rail .is-set::after { top: -3px; right: -1px; }
        .kb-panel.is-entering { animation: none; }
    }
    @container kb-main (max-width: 480px) { .kb-qrow { grid-template-columns: minmax(0, 1fr); } }
    @media (prefers-reduced-motion: reduce) { .kb-panel.is-entering, .kb-question.is-moved { animation: none; } }
    .kb-addrow { padding: 10px 14px; }
    .kb-addrow .kb-btn { width: 100%; border-style: dashed; color: var(--kb-accent); }
    .kb-qtools { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: auto; }
    .kb-switch input { accent-color: var(--kb-primary); }
    .kb-switch { display: flex; align-items: center; gap: 8px; min-height: 36px; font-weight: 600; cursor: pointer; }

    /* Pratinjau: halaman pengisian asli di layar HP 390 x 780 */
    @container kb-editor (min-width: 780.1px) { .kb-workspace.is-preview { grid-template-columns: minmax(0, 1fr) 372px 44px; } }
    .kb-scopes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 3px; padding: 3px; border-radius: 10px; background: var(--kb-soft); }
    .kb-scopes button { min-height: 32px; padding: 0 6px; border: 0; border-radius: 8px; background: transparent; color: var(--kb-muted); font-size: 12.5px; font-weight: 600; cursor: pointer; }
    .kb-scopes button:hover { color: var(--kb-text); }
    .kb-scopes button[aria-pressed="true"] { background: var(--kb-card); color: var(--kb-accent); box-shadow: 0 1px 3px #0f172a33; }
    .kb-phone { position: relative; width: 100%; max-width: 410px; aspect-ratio: 390 / 780; margin-inline: auto; overflow: hidden; border: 9px solid #17191e; border-radius: 38px; background: #f8fafc; box-shadow: 0 0 0 1.5px #a7abb3, 0 18px 34px -20px #0f172a99; }
    .kb-phone > p { position: absolute; inset: 0; display: grid; place-content: center; margin: 0; padding: 24px; color: #475569; font-size: 13px; text-align: center; }
    .kb-phone iframe { position: absolute; top: 0; left: 0; width: 390px; height: var(--kb-phone-height, 780px); border: 0; opacity: 0; transform: scale(var(--kb-phone-scale, 1)); transform-origin: 0 0; }
    .kb-phone iframe.is-ready { opacity: 1; }
    .kb-phone, .kb-phone iframe { transition: none !important; }
    .kb-wide-preview { width: min(1366px, 94vw); max-width: none; height: min(860px, 92vh); max-height: none; margin: auto; padding: 0; overflow: hidden; border: 1px solid var(--kb-line); border-radius: 16px; background: var(--kb-card); color: var(--kb-text); }
    .kb-wide-preview[open] { display: flex; flex-direction: column; }
    .kb-wide-preview::backdrop { background: #0f172a99; }
    .kb-wide-preview iframe { flex: 1; width: 100%; border: 0; border-top: 1px solid var(--kb-line); }

    /* Daftar isi */
    .kb-side { position: sticky; top: 20px; align-self: start; max-height: calc(100vh - 120px); overflow-y: auto; }
    .kb-outline summary { margin: 0 0 8px 10px; color: var(--kb-muted); font-size: 13px; font-weight: 600; cursor: pointer; }
    .kb-outline-item { display: block; width: 100%; padding: 9px 10px; border: 0; border-radius: 10px; background: transparent; color: var(--kb-text); font-size: 13.5px; line-height: 1.4; text-align: start; cursor: pointer; }
    .kb-outline-item:hover { background: var(--kb-soft); }
    .kb-outline-item small { display: block; margin-top: 1px; color: var(--kb-muted); font-size: 12.5px; }
    .kb-empty { padding: 28px; color: var(--kb-muted); text-align: center; }

    /* Pratinjau tersemat: selalu terlihat di kanan, daftar bagian menjadi menu di atasnya */
    .kuk-builder.is-pinned { grid-template-columns: minmax(0, 1fr) 340px; }
    .is-pinned .kb-side { max-height: none; margin-bottom: -76px; overflow: visible; }
    .is-pinned .kb-outline { position: relative; z-index: 2; margin-bottom: 10px; }
    .is-pinned .kb-outline summary { margin: 0; padding: 9px 14px; border: 1px solid var(--kb-line); border-radius: 10px; background: var(--kb-card); color: var(--kb-text); }
    .is-pinned .kb-outline > div { position: absolute; top: calc(100% + 6px); right: 0; left: 0; max-height: 60vh; padding: 6px; overflow-y: auto; border: 1px solid var(--kb-line); border-radius: 12px; background: var(--kb-card); box-shadow: 0 18px 34px -16px #0f172a80; }
    .is-pinned #kbPinned .kb-panel-body { padding: 4px 12px 12px; }
    .is-pinned #kbPinned .kb-phone { height: 480px; aspect-ratio: auto; }
    .kb-icon.is-on { background: var(--kb-soft); color: var(--kb-accent); }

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
        .kb-head { padding: 16px; }
        .kb-settings { padding-inline: 16px; }
        .kb-section-head { padding: 8px 8px 14px 16px; }
        .kb-q-row, .kb-question:not(.is-open) .kb-q-row { grid-template-columns: 22px minmax(0, 1fr) 18px; gap: 8px; padding: 11px 14px 11px 34px; }
        .kb-q-required, .kb-q-row > i, .kb-moves { display: none; }
        .kb-grip { left: 0; width: 34px; }
        .kb-q-editor { padding: 4px 14px 12px 11px; }
        .kb-icon { width: 40px; height: 40px; }
        .kb-input, .kb-select, .kb-textarea, .kb-rich-editor, .kb-line { font-size: 16px; }
        .kb-sticky { flex-direction: column; align-items: stretch; gap: 8px; }
        .kb-sticky-status { display: none; }
        .kb-actions { display: grid; grid-template-columns: .7fr 1.6fr; }
    }
</style>
