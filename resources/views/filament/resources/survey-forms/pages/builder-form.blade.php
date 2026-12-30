@php
    $isEdit = $mode === 'edit';
    $action = $isEdit ? route('admin.survey-forms.update', ['surveyForm' => $form]) : route('admin.survey-forms.store');
    $initial = old('sections') ? json_decode(old('sections'), true) : $initialSections;
    if (! is_array($initial) || count($initial) === 0) $initial = $initialSections;
    $latestVersion = $latestVersion ?? null;
    $publishedVersion = $publishedVersion ?? null;
    $draftDiff = $draftDiff ?? null;
    $versionHistory = $versionHistory ?? [];
    $clusterSchemes = $clusterSchemes ?? [];
    $selectedSchemeId = (string) old('survey_cluster_scheme_id', $form?->survey_cluster_scheme_id ?? '');
    $audienceLabels = \App\Models\SurveyClusterScheme::AUDIENCES;
    $tukOptions = \App\Enums\Assessment\TukType::options();
    $selectedLevelId = (string) old('questionnaire_level_id', collect($usage['levels'])->firstWhere('code', $form?->levelCode() ?? \App\Support\LevelOneClusterCatalog::LEVEL_CODE)['id'] ?? '');
    $selectedTukTypes = array_filter((array) old('tuk_types', $form?->tuk_types ?? array_keys($tukOptions)));
@endphp

<style>
    .kuk-builder,.kb-sticky{--kb-bg:var(--fi-bg, #f8fafc);--kb-card:var(--fi-bg, #fff);--kb-line:color-mix(in srgb,var(--fi-border,#e5e7eb) 90%,transparent);--kb-muted:var(--fi-text-muted-color,#64748b);--kb-text:var(--fi-text-color,#0f172a);--kb-primary:var(--enc-brand-primary,var(--fi-primary-color,#2563eb));--kb-soft:color-mix(in srgb,var(--kb-primary) 7%,var(--kb-card));}
    .dark .kuk-builder,.dark .kb-sticky{--kb-bg:#0b0f17;--kb-card:#111827;--kb-line:#263244;--kb-text:#f8fafc;--kb-muted:#94a3b8;}
    .kuk-builder{display:grid;grid-template-columns:minmax(0,1fr) 295px;gap:18px;padding-bottom:max(90px,var(--kb-sticky-space,0px))}
    .kb-card{background:var(--kb-card);border:1px solid var(--kb-line);border-radius:16px;box-shadow:0 8px 30px rgba(15,23,42,.045);overflow:hidden}
    .kb-head{padding:22px 24px;border-bottom:1px solid var(--kb-line);display:flex;align-items:center;justify-content:space-between;gap:16px}.kb-head h2{margin:0;font-size:16px;font-weight:750;color:var(--kb-text)}.kb-head p{margin:5px 0 0;color:var(--kb-muted);font-size:12px}
    .kb-body{padding:22px 24px}.kb-grid{display:grid;grid-template-columns:1.4fr .8fr;gap:15px}.kb-grid .full{grid-column:1/-1}
    .kb-field label{display:block;font-size:12px;font-weight:700;color:var(--kb-text);margin-bottom:7px}.kb-input,.kb-select,.kb-textarea{width:100%;border:1px solid var(--kb-line);border-radius:10px;background:var(--kb-card);color:var(--kb-text);padding:10px 12px;font-size:13px;outline:none}.kb-input:focus,.kb-select:focus,.kb-textarea:focus{border-color:var(--kb-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--kb-primary) 13%,transparent)}.kb-textarea{min-height:82px;resize:vertical}.kb-help{font-size:11px;color:var(--kb-muted);margin-top:6px}
    .kb-builder-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.kb-title{font-size:18px;font-weight:800;color:var(--kb-text)}.kb-sub{font-size:12px;color:var(--kb-muted);margin-top:3px}
    .kb-section{border:1px solid var(--kb-line);border-radius:14px;margin-bottom:14px;background:color-mix(in srgb,var(--kb-card) 98%,var(--kb-primary));overflow:hidden}.kb-section-head{padding:18px 18px 16px;background:var(--kb-soft);border-bottom:1px solid var(--kb-line);display:flex;align-items:flex-start;gap:14px}.kb-section-fields{flex:1;min-width:0}.kb-section-kicker{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--kb-primary);margin-bottom:7px}.kb-section-title-input{display:block;width:100%;font-weight:800;font-size:17px;line-height:1.4;background:var(--kb-card);border:1px solid var(--kb-line);border-radius:9px;color:var(--kb-text);outline:0;padding:10px 12px;margin-bottom:12px}.kb-section-title-input:focus{border-color:var(--kb-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--kb-primary) 12%,transparent)}.kb-section-description-label{display:flex;justify-content:space-between;gap:8px;align-items:center;color:var(--kb-text);font-size:11px;font-weight:750;margin-bottom:6px}.kb-section-description-label span{font-weight:500;color:var(--kb-muted)}.kb-section-rich .kb-rich-editor{min-height:76px}.kb-section-rich .kb-rich-toolbar{padding:5px}.kb-section-tools{display:flex;gap:5px;flex:0 0 auto}.kb-section-description-help{font-size:11px;color:var(--kb-muted);line-height:1.5;margin-top:6px}.kb-section-preview{margin:12px 0 0;padding:10px 12px;border-left:3px solid var(--kb-primary);background:color-mix(in srgb,var(--kb-card) 82%,var(--kb-primary));border-radius:0 8px 8px 0;color:var(--kb-muted);font-size:12px;line-height:1.65}.kb-section-preview:empty{display:none}.kb-section-preview p{margin:0 0 5px}.kb-section-preview ul,.kb-section-preview ol{padding-left:20px}.kb-icon{width:31px;height:31px;border:1px solid var(--kb-line);background:var(--kb-card);color:var(--kb-muted);border-radius:8px;cursor:pointer}.kb-icon:hover{color:var(--kb-text);border-color:color-mix(in srgb,var(--kb-primary) 45%,var(--kb-line))}.kb-question{margin:14px;border:1px solid var(--kb-line);border-radius:13px;background:var(--kb-card);padding:16px;box-shadow:0 4px 16px rgba(15,23,42,.025)}.kb-qrow{display:grid;grid-template-columns:minmax(0,1fr) 180px;gap:12px}.kb-qtools{display:flex;align-items:center;justify-content:space-between;margin-top:12px;padding-top:11px;border-top:1px solid var(--kb-line)}.kb-switch{display:flex;align-items:center;gap:8px;font-size:11px;color:var(--kb-muted)}.kb-switch input{accent-color:var(--kb-primary)}
    .kb-advanced{border-top:1px solid var(--kb-line);padding-top:14px}.kb-advanced summary{cursor:pointer;font-size:13px;font-weight:700;color:var(--kb-text)}.kb-advanced .kb-field{margin-top:14px}
    .kb-usage{display:grid;grid-template-columns:minmax(0,.7fr) minmax(0,1.5fr);gap:15px}.kb-usage fieldset{border:0;margin:0;padding:0;min-width:0}.kb-usage legend{font-size:12px;font-weight:700;color:var(--kb-text);margin-bottom:7px;padding:0}.kb-tuk{display:flex;flex-wrap:wrap;gap:8px}.kb-field .kb-tuk label{display:flex;align-items:center;gap:8px;margin:0;min-height:40px;padding:8px 12px;border:1px solid var(--kb-line);border-radius:10px;font-weight:600;cursor:pointer}.kb-tuk input{accent-color:var(--kb-primary)}.kb-tuk label:has(:checked){border-color:var(--kb-primary)}.kb-usage-hint{font-size:12px;line-height:1.6;color:var(--kb-text)}.kb-usage-hint p{margin:0}.kb-usage-hint p+p{margin-top:4px;color:var(--kb-muted)}@media(max-width:700px){.kb-usage{grid-template-columns:minmax(0,1fr)}}
    .kb-options{margin-top:12px;padding:12px;border-radius:10px;background:color-mix(in srgb,var(--kb-primary) 4%,var(--kb-card));border:1px dashed var(--kb-line)}.kb-option{display:flex;gap:7px;margin-bottom:7px}.kb-option input{flex:1}.kb-add{border:0;background:transparent;color:var(--kb-primary);font-size:11px;font-weight:750;cursor:pointer}.kb-empty{padding:24px;text-align:center;color:var(--kb-muted);font-size:12px}.kb-addrow{display:flex;gap:8px;padding:0 14px 14px}.kb-btn{border:1px solid var(--kb-line);background:var(--kb-card);color:var(--kb-text);padding:9px 12px;border-radius:9px;font-size:11px;font-weight:750;cursor:pointer}.kb-btn-primary{background:var(--kb-primary);color:#111827;border-color:transparent}.kb-btn-soft{background:var(--kb-soft);color:var(--kb-primary);border-color:color-mix(in srgb,var(--kb-primary) 20%,var(--kb-line))}.kb-sticky{position:fixed;z-index:40;bottom:0;left:var(--fi-sidebar-width,0px);right:0;background:color-mix(in srgb,var(--kb-card) 92%,transparent);backdrop-filter:blur(14px);border-top:1px solid var(--kb-line);padding:10px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px}.kb-sticky .meta{font-size:11px;color:var(--kb-muted)}.kb-actions{display:flex;gap:8px}
    .kb-side{position:sticky;top:20px;align-self:start}.kb-outline{padding:14px}.kb-outline-item{display:flex;gap:8px;padding:9px;border-radius:9px;color:var(--kb-muted);font-size:11px}.kb-outline-item:hover{background:var(--kb-soft);color:var(--kb-text)}.kb-num{width:21px;height:21px;border-radius:6px;background:var(--kb-soft);display:grid;place-items:center;font-size:10px;flex:0 0 auto}.kb-tip{margin:14px;padding:12px;border-radius:10px;background:var(--kb-soft);font-size:11px;line-height:1.55;color:var(--kb-muted)}.kb-error{margin-bottom:14px;border:1px solid #ef444455;background:#ef44440d;color:#dc2626;padding:12px 14px;border-radius:12px;font-size:12px}.kb-chip{display:inline-flex;padding:5px 8px;border-radius:999px;background:var(--kb-soft);color:var(--kb-primary);font-size:10px;font-weight:750}.kb-preview{margin-top:10px;padding:12px;border:1px solid var(--kb-line);border-radius:10px;background:var(--kb-card)}.kb-preview-title{font-size:10px;font-weight:800;color:var(--kb-muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px}.kb-preview input,.kb-preview textarea,.kb-preview select{pointer-events:none;opacity:.9}.kb-preview textarea{min-height:64px}.kb-preview-short{height:44px!important;min-height:44px!important}.kb-preview-long{height:126px!important;min-height:126px!important;resize:vertical}.kb-rich-wrap{border:1px solid var(--kb-line);border-radius:10px;overflow:hidden;background:var(--kb-card)}.kb-rich-toolbar{display:flex;flex-wrap:wrap;gap:4px;padding:6px;border-bottom:1px solid var(--kb-line);background:var(--kb-soft)}.kb-rich-tool{min-width:29px;height:28px;padding:0 8px;border:1px solid var(--kb-line);border-radius:6px;background:var(--kb-card);color:var(--kb-text);font-size:12px;font-weight:700;cursor:pointer}.kb-rich-tool:hover{border-color:var(--kb-primary);color:var(--kb-primary)}.kb-rich-editor{min-height:48px;padding:10px 12px;outline:none;color:var(--kb-text);font-size:13px;line-height:1.6;overflow-wrap:anywhere}.kb-rich-editor:empty:before{content:attr(data-placeholder);color:var(--kb-muted);pointer-events:none}.kb-rich-editor:focus{box-shadow:inset 0 0 0 1px var(--kb-primary)}.kb-rich-editor p{margin:0 0 5px}.kb-rich-editor ul,.kb-rich-editor ol{padding-left:22px}.kb-rich-editor-instruction{min-height:42px}.kb-preview-rich{font-size:13px;line-height:1.65;overflow-wrap:anywhere}.kb-preview-rich p{margin:0 0 6px}.kb-preview-rich ul,.kb-preview-rich ol{padding-left:22px}.kb-preview-instruction{color:var(--kb-muted);font-size:12px;margin-top:6px}.kb-preview-answer{margin-top:13px;max-width:680px}.kb-answer-choice{display:flex;align-items:center;gap:9px;margin:9px 0;font-size:12px;color:var(--kb-text)}.kb-scale-preview{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:10px;color:var(--kb-muted)}.kb-scale-preview>div{display:flex;gap:6px;flex-wrap:wrap}.kb-rating-preview{font-size:27px;letter-spacing:4px;color:var(--kb-primary)}.kb-grid-preview{width:100%;border-collapse:collapse;font-size:11px;color:var(--kb-text)}.kb-grid-preview th,.kb-grid-preview td{border:1px solid var(--kb-line);padding:8px 9px;text-align:center}.kb-grid-preview th:first-child,.kb-grid-preview td:first-child{text-align:left;min-width:110px}.kb-grid-preview thead th{background:var(--kb-soft);font-weight:750}.kb-grid-preview input{accent-color:var(--kb-primary)}.kb-preview-answer .kb-type-help{margin:0}.kb-file-preview{display:flex;align-items:center;gap:14px;border:1px dashed var(--kb-line);border-radius:9px;padding:12px;color:var(--kb-primary);font-size:12px}.kb-file-preview small{color:var(--kb-muted)}.kb-type-help{font-size:11px;color:var(--kb-muted);line-height:1.5;margin-top:6px}
    @media(max-width:1050px){.kuk-builder{grid-template-columns:1fr}.kb-side{position:static}.kb-grid{grid-template-columns:1fr}.kb-grid .full{grid-column:auto}.kb-sticky{left:0}}
    @media(max-width:650px){.kb-body{padding:16px}.kb-head{padding:17px}.kb-qrow{grid-template-columns:1fr}.kb-sticky{padding:10px 12px}.kb-sticky .meta{display:none}.kb-actions{margin-left:auto}.kb-section-head{padding:13px;gap:8px}.kb-section-title-input{font-size:15px}.kb-section-tools{flex:0 0 auto;flex-wrap:wrap;max-width:70px}.kb-section-tools .kb-icon{width:29px;height:29px}.kb-section-description-label{align-items:flex-start;flex-direction:column;gap:2px}}
    .kb-sticky{padding:10px clamp(12px,2vw,24px) calc(10px + env(safe-area-inset-bottom,0px));box-shadow:0 -8px 24px rgba(15,23,42,.06)}
    .kb-sticky .meta{flex:1;min-width:0;line-height:1.45;overflow-wrap:anywhere}
    .kb-sticky .meta b{color:var(--kb-text)}
    .kb-sticky-status{min-width:0}
    .kb-actions{flex:0 0 auto;align-items:center}
    .kb-actions .kb-btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;text-align:center}
    .kb-actions .kb-btn:focus-visible{outline:3px solid color-mix(in srgb,var(--kb-primary) 38%,transparent);outline-offset:2px}
    .kb-sticky{left:var(--kb-sticky-left,0px);z-index:19}
    @media(max-width:650px){
        .kb-sticky{display:grid;grid-template-columns:minmax(0,1fr);align-items:stretch;gap:8px}
        .kb-sticky .meta{display:grid;gap:2px;font-size:10px}
        .kb-actions{display:grid;grid-template-columns:minmax(76px,.7fr) minmax(0,1.6fr);margin-left:0}
        .kb-actions .kb-btn{width:100%;min-width:0;min-height:44px;padding-inline:8px;white-space:normal;line-height:1.25}
    }
</style>

<div class="kuk-builder" id="kukBuilder">
    <div>
        @if (session('success'))
            <div style="margin-bottom:14px;border:1px solid #16a34a55;background:#16a34a12;color:#15803d;padding:12px 14px;border-radius:12px;font-size:12px;font-weight:600">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="kb-error"><strong>Belum bisa disimpan.</strong><ul style="margin:5px 0 0 18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if ($isEdit && $latestVersion)
            @if ($latestVersion->status === 'draft')
                <div style="margin-bottom:14px;border:1px solid #f59e0b55;background:#f59e0b12;padding:14px 16px;border-radius:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span style="padding:3px 9px;border-radius:999px;font-size:10px;font-weight:800;background:#f59e0b24;color:#b45309;border:1px solid #f59e0b55">
                                DRAF VERSI #{{ $latestVersion->version }} · BELUM DIPUBLIKASIKAN
                            </span>
                            @if($publishedVersion)
                                <span style="padding:3px 9px;border-radius:999px;font-size:10px;font-weight:700;background:#16a34a18;color:#15803d;border:1px solid #16a34a40">
                                    Versi Tayang Saat Ini: Versi #{{ $publishedVersion->version }}
                                </span>
                            @endif
                        </div>
                        <div style="font-size:12px;color:var(--kb-text);margin-top:6px;line-height:1.5">
                            @if($publishedVersion)
                                Anda sedang mengedit <b>Draf Versi #{{ $latestVersion->version }}</b>. Selama belum dipublikasikan, responden tetap melihat <b>Versi #{{ $publishedVersion->version }}</b> sehingga perubahan draf Anda aman.
                            @else
                                Template ini masih berstatus <b>Draf Versi #{{ $latestVersion->version }}</b>. Klik tombol <b>Publikasikan Versi #{{ $latestVersion->version }}</b> di kanan atas untuk menayangkannya.
                            @endif
                        </div>
                        @if($draftDiff && !empty($draftDiff['summary_line']))
                            <div style="font-size:11px;color:#b45309;font-weight:700;margin-top:4px">
                                Ringkasan perubahan draf: {{ $draftDiff['summary_line'] }}
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div style="margin-bottom:14px;border:1px solid #16a34a45;background:#16a34a0f;padding:14px 16px;border-radius:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span style="padding:3px 9px;border-radius:999px;font-size:10px;font-weight:800;background:#16a34a20;color:#15803d;border:1px solid #16a34a45">
                                VERSI #{{ $latestVersion->version }} · SUDAH DIPUBLIKASIKAN (TAYANG AKTIF)
                            </span>
                            @if($latestVersion->published_at)
                                <span style="font-size:11px;color:var(--kb-muted)">
                                    Dipublikasikan {{ $latestVersion->published_at->translatedFormat('d M Y, H:i') }}
                                    @if($latestVersion->publisher) oleh {{ $latestVersion->publisher->name }} @endif
                                </span>
                            @endif
                        </div>
                        <div style="font-size:12px;color:var(--kb-text);margin-top:6px;line-height:1.5">
                            Versi ini sudah dipublikasikan sehingga tombol <b>Publikasikan</b> disembunyikan otomatis. Apabila Anda melakukan edit dan menekan <b>Simpan perubahan</b>, sistem akan membuat <b>Draf Versi #{{ $latestVersion->version + 1 }}</b> terlebih dahulu tanpa mengganggu versi yang sedang tayang.
                        </div>
                    </div>
                </div>
            @endif
        @endif

        <section class="kb-card">
            <div class="kb-head">
                <div>
                    <h2>{{ $isEdit ? 'Pengaturan template' : 'Informasi template' }}</h2>
                    <p>Identitas template dan konteks penggunaannya.</p>
                </div>
                <span class="kb-chip">
                    @if($isEdit && $latestVersion)
                        Versi #{{ $latestVersion->version }} · {{ $latestVersion->status === 'published' ? 'Dipublikasikan' : 'Draf' }}
                    @else
                        Draf baru
                    @endif
                </span>
            </div>
            <div class="kb-body">
                <div class="kb-grid">
                    <div class="kb-field"><label>Nama template <b style="color:#ef4444">*</b></label><input class="kb-input" id="kbName" name="name" form="kbForm" value="{{ old('name', $form?->name) }}" placeholder="Contoh: Kuesioner Peserta Level 1" required></div>
                    <div class="kb-field"><label>Diisi oleh <b style="color:#ef4444">*</b></label><select class="kb-select" id="kbAudience" name="audience" form="kbForm" required>@foreach(\App\Support\RespondentType::LABELS as $audienceValue => $audienceLabel)<option value="{{ $audienceValue }}" @selected(old('audience', $form?->audience ?? 'peserta') === $audienceValue)>{{ $audienceLabel }}</option>@endforeach</select></div>
                    <div class="kb-field full" id="kbUsage">
                        <div class="kb-usage">
                            <div class="kb-field">
                                <label for="kbLevel">Level ujian <b style="color:#ef4444">*</b></label>
                                <select class="kb-select" id="kbLevel" name="questionnaire_level_id" form="kbForm">
                                    @foreach($usage['levels'] as $level)
                                        <option value="{{ $level['id'] }}" @selected($selectedLevelId === (string) $level['id'])>{{ $level['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <fieldset class="kb-field" id="kbTuk">
                                <legend>Jenis TUK <b style="color:#ef4444">*</b></legend>
                                <input type="hidden" name="tuk_types[]" value="" form="kbForm">
                                <div class="kb-tuk">
                                    @foreach($tukOptions as $tukValue => $tukLabel)
                                        <label><input type="checkbox" name="tuk_types[]" value="{{ $tukValue }}" form="kbForm" @checked(in_array($tukValue, $selectedTukTypes, true))> {{ $tukLabel }}</label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                    </div>
                    <div class="kb-field full kb-usage-hint" id="kbUsageHint" role="status"></div>
                    <div class="kb-field full"><label>Deskripsi</label><textarea class="kb-textarea" name="description" form="kbForm" placeholder="Tujuan, konteks, atau catatan internal template.">{{ old('description',$form?->description) }}</textarea></div>
                    <details class="full kb-advanced" @if(old('assessment_session_id', $form?->assessment_session_id) || $errors->hasAny(['assessment_session_id', 'survey_cluster_scheme_id'])) open @endif>
                        <summary>Pengaturan lanjutan <span class="kb-help" style="display:inline">biasanya tidak perlu diubah</span></summary>
                        <div class="kb-field full"><label for="kbProgram">Khusus satu kegiatan <span class="kb-help" style="display:inline">opsional</span></label><select class="kb-select" id="kbProgram" name="assessment_session_id" form="kbForm"><option value="">Tidak, pakai level dan jenis TUK</option>@foreach($programs as $program)<option value="{{ $program['id'] }}" @selected((string)old('assessment_session_id',$form?->assessment_session_id)===(string)$program['id'])>{{ $program['name'] }} · {{ $program['code'] }}{{ $program['scheme'] ? ' · '.$program['scheme'] : '' }}</option>@endforeach</select></div>
                        <div class="kb-field full">
                            <label for="kbScheme">Kluster pertanyaan</label>
                            <select class="kb-select" id="kbScheme" name="survey_cluster_scheme_id" form="kbForm" data-touched="{{ $isEdit ? '1' : '0' }}">
                                <option value="">Tanpa kluster — laporan dikelompokkan per bagian pertanyaan</option>
                                @foreach($clusterSchemes as $scheme)
                                    <option value="{{ $scheme['id'] }}" data-audience="{{ $scheme['audience'] }}" data-level="{{ $scheme['level_id'] }}" @selected($selectedSchemeId === (string) $scheme['id'])>{{ $scheme['name'] }} · {{ $audienceLabels[$scheme['audience']] ?? $scheme['audience'] }}{{ $scheme['level'] ? ' · '.$scheme['level'] : ' · semua level' }}</option>
                                @endforeach
                            </select>
                            <div class="kb-help">Mengelompokkan nilai di laporan. Terpilih otomatis sesuai pengisi dan level. Kalau diganti, kluster yang sudah dipilih di tiap pertanyaan dikosongkan saat disimpan.</div>
                        </div>
                    </details>
                </div>
            </div>
        </section>

        <section class="kb-card" style="margin-top:16px">
            <div class="kb-body">
                <div class="kb-builder-top"><div><div class="kb-title">Pembuat pertanyaan</div><div class="kb-sub">Susun bagian dan pertanyaan tanpa schema Form Filament.</div></div><div style="display:flex;gap:8px;flex-wrap:wrap"><button class="kb-btn kb-btn-soft" type="button" id="kbUseAllSuggestions" onclick="kbUseAllSuggestions()" style="display:none">Pakai semua saran kluster</button><button class="kb-btn kb-btn-primary" type="button" onclick="kbAddSection()">＋ Tambah bagian</button></div></div>
                <div class="kb-help" id="kbClusterSummary" style="margin:-4px 0 12px"></div>
                <div id="kbSections"></div>
            </div>
        </section>

        @if ($isEdit)
            @include('filament.resources.survey-forms.partials.version-history-panel', ['versionHistory' => $versionHistory])
        @endif
    </div>

    <aside class="kb-side">
        <div class="kb-card">
            <div class="kb-head"><div><h2>Struktur</h2><p>Ringkasan isi template.</p></div></div>
            <div class="kb-outline" id="kbOutline"></div>
            <div class="kb-tip">
                Gunakan bagian untuk memisahkan konteks seperti <b>Identitas</b>, <b>Penilaian Pengawas</b>, dan <b>Masukan</b>.
                @if($isEdit && $latestVersion)
                    <hr style="border:0;border-top:1px solid var(--kb-line);margin:10px 0">
                    <div><b>Status Versi:</b> Versi #{{ $latestVersion->version }} ({{ $latestVersion->status === 'published' ? 'Tayang' : 'Draf' }})</div>
                    <div style="margin-top:4px">Total Riwayat: <b>{{ count($versionHistory) }} versi</b></div>
                @endif
            </div>
        </div>
    </aside>
</div>

<form id="kbForm" method="POST" action="{{ $action }}">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="sections" id="kbSectionsInput">
</form>

<div class="kb-sticky">
    <div class="meta">
        <span id="kbCount">0 pertanyaan</span>
        <span class="kb-sticky-status">
            @if($isEdit && $latestVersion && $latestVersion->status === 'published')
                Menyimpan perubahan akan membuat <b>Draf Versi #{{ $latestVersion->version + 1 }}</b> (Versi #{{ $latestVersion->version }} tetap tayang aman).
            @elseif($isEdit && $latestVersion)
                Menyimpan ke <b>Draf Versi #{{ $latestVersion->version }}</b> (belum dipublikasikan).
            @else
                Perubahan disimpan sebagai versi draf.
            @endif
        </span>
    </div>
    <div class="kb-actions">
        <a class="kb-btn" href="{{ $isEdit ? \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('view',['record'=>$form]) : \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('index') }}">Batal</a>
        <button class="kb-btn kb-btn-primary" type="submit" form="kbForm">{{ $isEdit ? 'Simpan perubahan (Draf)' : 'Simpan template (Draf)' }}</button>
    </div>
</div>

<script>
(() => {
    const initial = @json($initial);
    const el = id => document.getElementById(id);
    const sticky = document.querySelector('.kb-sticky');
    const builder = el('kukBuilder');
    const main = document.querySelector('.fi-main');

    if (sticky && builder) {
        const syncStickySpace = () => {
            builder.style.setProperty('--kb-sticky-space', `${Math.ceil(sticky.getBoundingClientRect().height + 16)}px`);
            sticky.style.setProperty('--kb-sticky-left', `${Math.max(0, Math.round(main?.getBoundingClientRect().left ?? 0))}px`);
        };

        syncStickySpace();

        if ('ResizeObserver' in window) {
            const stickyObserver = new ResizeObserver(syncStickySpace);

            stickyObserver.observe(sticky);
            if (main) {
                stickyObserver.observe(main);
            }
        }

        window.addEventListener('resize', syncStickySpace, { passive: true });
    }

    let state = structuredClone(initial || []);
    const types = [['text','Jawaban singkat'],['textarea','Paragraf'],['radio','Pilihan ganda'],['checkbox','Kotak centang'],['select','Dropdown'],['linear_scale','Skala linear'],['rating','Rating'],['multiple_grid','Pilihan ganda grid'],['checkbox_grid','Kotak centang grid'],['date','Tanggal'],['time','Waktu'],['number','Angka'],['file','Upload file']];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const defQ = () => ({label:'',type:'text',help_text:'',is_required:false,cluster_id:null,options:[{label:''},{label:''}],config:{placeholder:'',scale_min:1,scale_max:5,min_label:'',max_label:'',rating_max:5,grid_rows_text:'',grid_columns_text:'',file_kind:'any',max_file_size:5,image:'',video_url:''}});
    const defS = () => ({title:'Bagian baru',description:'',questions:[defQ()]});
    function render(){
        el('kbSections').innerHTML = state.map((s,si) => { const sid=`kbs-${si}`; return `<div class="kb-section"><div class="kb-section-head"><div class="kb-section-fields"><div class="kb-section-kicker">Bagian ${si+1}</div><input class="kb-section-title-input" value="${esc(s.title)}" oninput="kbSet(${si},'title',this.value)" placeholder="Contoh: Informasi Umum"><div class="kb-section-description-label">Deskripsi bagian <span>Opsional · jelaskan konteks atau panduan untuk bagian ini</span></div><div class="kb-rich-wrap kb-section-rich">${richToolbar(sid)}<div id="${sid}" class="kb-rich-editor" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Jelaskan tujuan bagian ini dan apa yang perlu diperhatikan pengisi. Contoh: Pada bagian ini, berikan penilaian berdasarkan pengalaman Anda selama mengikuti kegiatan." oninput="kbSetSectionRich(${si},this)">${safeRich(s.description||'')}</div></div><div class="kb-section-description-help">Gunakan paragraf, tebal/miring, atau daftar agar instruksi mudah dibaca. Deskripsi akan ditampilkan di bawah nama bagian.</div><div class="kb-section-preview" id="${sid}-preview">${safeRich(s.description||'')}</div></div><div class="kb-section-tools"><button class="kb-icon" type="button" onclick="kbMoveS(${si},-1)" title="Pindah ke atas" aria-label="Pindah bagian ke atas">↑</button><button class="kb-icon" type="button" onclick="kbMoveS(${si},1)" title="Pindah ke bawah" aria-label="Pindah bagian ke bawah">↓</button><button class="kb-icon" type="button" onclick="kbDupS(${si})" title="Duplikasi bagian" aria-label="Duplikasi bagian">⧉</button><button class="kb-icon" type="button" onclick="kbDelS(${si})" title="Hapus bagian" aria-label="Hapus bagian">×</button></div></div>${(s.questions||[]).map((q,qi)=>questionHtml(q,si,qi)).join('')}<div class="kb-addrow"><button class="kb-btn kb-btn-soft" type="button" onclick="kbAddQ(${si})">＋ Pertanyaan</button></div></div>`; }).join('');
        el('kbOutline').innerHTML = state.length ? state.map((s,si)=>`<div class="kb-outline-item"><span class="kb-num">${si+1}</span><div><b style="color:inherit">${esc(s.title||'Bagian baru')}</b><div>${(s.questions||[]).length} pertanyaan</div></div></div>`).join('') : '<div class="kb-empty">Belum ada bagian.</div>';
        el('kbCount').textContent = state.reduce((n,s)=>n+(s.questions||[]).length,0)+' pertanyaan';
        el('kbSectionsInput').value = JSON.stringify(state);
        refreshClusterSummary();
    }

    /* Kluster laporan: skema dipilih di pengaturan template, kluster dipilih per pertanyaan. */
    const clusterSchemes = @json($clusterSchemes);
    const scoringLabels = @json(\App\Models\SurveyCluster::SCORING_LABELS);
    const expectedLabels = @json(\App\Models\SurveyCluster::EXPECTED_LABELS);
    const clusterKeys = ['cluster_item','cluster_order','cluster_scoring','cluster_expected','cluster_label'];
    const currentScheme = () => clusterSchemes.find(s => String(s.id) === String(el('kbScheme')?.value || ''));
    const defaultScoring = type => ['radio','checkbox','select'].includes(type) ? 'yes_no' : 'scale';
    function clusterHtml(q,si,qi){
        const scheme=currentScheme();
        if(!scheme) return '';
        const cfg=q.config||{}, cid=q.cluster_id ? String(q.cluster_id) : '';
        const known=scheme.clusters.some(c=>String(c.id)===cid);
        const scoring=cfg.cluster_scoring||defaultScoring(q.type);
        const suggestion=(!cid && q.suggested_cluster) ? q.suggested_cluster : null;
        const field=(label,input)=>`<div class="kb-field"><label>${label}</label>${input}</div>`;
        let details='';
        if(cid && known){
            details=field('Kode butir',`<input class="kb-input" value="${esc(cfg.cluster_item||'')}" oninput="kbCfg(${si},${qi},'cluster_item',this.value)" placeholder="Contoh: A5 atau 12">`)
                +field('Urutan dalam kluster',`<input class="kb-input" type="number" min="0" value="${esc(cfg.cluster_order??'')}" oninput="kbCfg(${si},${qi},'cluster_order',this.value)" placeholder="Kosong = urutan pertanyaan">`)
                +field('Cara hitung',`<select class="kb-select" onchange="kbCfgRender(${si},${qi},'cluster_scoring',this.value)"><option value="">Otomatis · ${esc(scoringLabels[defaultScoring(q.type)])}</option>${Object.entries(scoringLabels).map(([v,l])=>`<option value="${v}" ${cfg.cluster_scoring===v?'selected':''}>${esc(l)}</option>`).join('')}</select>`)
                +(scoring==='yes_no'?field('Jawaban yang diharapkan',`<select class="kb-select" onchange="kbCfg(${si},${qi},'cluster_expected',this.value)">${Object.entries(expectedLabels).map(([v,l])=>`<option value="${v}" ${(cfg.cluster_expected||'ya')===v?'selected':''}>${esc(l)}${v==='tidak'?' (butir temuan/pelanggaran)':''}</option>`).join('')}</select>`):'')
                +field('Teks kolom Kluster <span class="kb-help" style="display:inline">opsional</span>',`<input class="kb-input" value="${esc(cfg.cluster_label||'')}" oninput="kbCfg(${si},${qi},'cluster_label',this.value)" placeholder="Kosong = nama kluster">`);
        }
        const warning=(cid && !known)?'<div class="kb-type-help" style="color:#b45309">Kluster sebelumnya tidak ada di skema terpilih dan akan dikosongkan saat disimpan.</div>':'';
        const hint=suggestion?`<div class="kb-type-help">Saran: <b>${esc(suggestion.cluster_name)}</b>${suggestion.config?.cluster_item?' · butir '+esc(suggestion.config.cluster_item):''} <button class="kb-add" type="button" onclick="kbUseSuggestion(${si},${qi})">Pakai saran</button></div>`:'';
        return `<div class="kb-options kb-cluster"><div class="kb-preview-title">Kluster laporan · ${esc(scheme.name)}</div><div class="kb-grid">${field('Kluster',`<select class="kb-select" onchange="kbSetCluster(${si},${qi},this.value)"><option value="">Tanpa kluster</option>${scheme.clusters.map(c=>`<option value="${c.id}" ${String(c.id)===cid?'selected':''}>${esc(c.name)}</option>`).join('')}</select>`)}${details}</div>${warning}${hint}</div>`;
    }
    function refreshClusterSummary(){
        const summary=el('kbClusterSummary'), button=el('kbUseAllSuggestions');
        if(!summary||!button) return;
        const scheme=currentScheme();
        const questions=state.flatMap(s=>s.questions||[]);
        if(!scheme){summary.textContent='';button.style.display='none';return;}
        const known=new Set(scheme.clusters.map(c=>String(c.id)));
        const unclustered=questions.filter(q=>!q.cluster_id||!known.has(String(q.cluster_id))).length;
        const suggestions=questions.filter(q=>!q.cluster_id&&q.suggested_cluster).length;
        summary.textContent=unclustered===0?'Semua pertanyaan sudah masuk kluster.':`${unclustered} pertanyaan belum masuk kluster${suggestions?` · ${suggestions} punya saran otomatis`:''}. Pertanyaan tanpa kluster tidak ikut dihitung pada nilai kluster laporan.`;
        button.style.display=suggestions?'':'none';
    }
    const applySuggestion=q=>{if(!q.suggested_cluster)return;q.cluster_id=q.suggested_cluster.cluster_id;q.config=Object.assign({},q.config||{},q.suggested_cluster.config||{});delete q.suggested_cluster;};
    window.kbSetCluster=(si,qi,v)=>{const q=state[si].questions[qi];q.cluster_id=v?Number(v):null;if(!v){q.config=q.config||{};clusterKeys.forEach(k=>delete q.config[k]);}render();};
    window.kbCfgRender=(si,qi,k,v)=>{const q=state[si].questions[qi];q.config=q.config||{};if(v===''){delete q.config[k];}else{q.config[k]=v;}render();};
    window.kbUseSuggestion=(si,qi)=>{applySuggestion(state[si].questions[qi]);render();};
    window.kbUseAllSuggestions=()=>{state.forEach(s=>(s.questions||[]).forEach(applySuggestion));render();};
    el('kbScheme')?.addEventListener('change',e=>{e.target.dataset.touched='1';render();});
    const usage = @json($usage);
    const schemeFits=o=>o.dataset.audience===el('kbAudience').value&&(!o.dataset.level||!el('kbLevel').value||el('kbProgram').value||o.dataset.level===el('kbLevel').value);
    function filterSchemeOptions(){[...el('kbScheme').options].forEach(o=>{if(o.value)o.hidden=!schemeFits(o)&&o.value!==el('kbScheme').value;});}
    function syncScheme(){
        const select=el('kbScheme'),current=select.selectedOptions[0];
        if(current?.value?!schemeFits(current):select.dataset.touched!=='1'){
            const fits=[...select.options].filter(o=>o.value&&schemeFits(o));
            select.value=(fits.find(o=>o.dataset.level===el('kbLevel').value)||fits[0])?.value||'';
        }
        filterSchemeOptions();
    }
    const names=list=>list.map(t=>'“'+t.name+'”').join(', ');
    function syncUsage(){
        const program=el('kbProgram'),boxes=[...document.querySelectorAll('#kbTuk input[type=checkbox]')],hint=el('kbUsageHint');
        el('kbUsage').hidden=program.value!=='';
        boxes.forEach(b=>b.disabled=program.value!=='');el('kbLevel').disabled=program.value!=='';
        const tuk=boxes.filter(b=>b.checked).map(b=>b.value),level=usage.levels.find(l=>String(l.id)===el('kbLevel').value),audience=el('kbAudience');
        boxes[0].setCustomValidity(program.value===''&&!tuk.length?'Pilih minimal satu jenis TUK.':'');
        const overlaps=list=>list.some(t=>tuk.includes(t)),lines=[];
        if(program.value!==''){lines.push('Template ini hanya dipakai oleh kegiatan yang dipilih.');}
        else if(!tuk.length){lines.push('Pilih minimal satu jenis TUK.');}
        else if(level?.code!=='non_level_1'&&['asesor','tim_layanan'].includes(audience.value)){lines.push(audience.selectedOptions[0].text+' hanya mengisi kuesioner ujian Non Level 1.');}
        else{
            const total=usage.sessions.filter(s=>String(s.level_id)===el('kbLevel').value&&overlaps(s.tuk)).reduce((sum,s)=>sum+s.total,0);
            lines.push(total?'Cocok dengan '+total+' kegiatan.':'Belum ada kegiatan dengan level dan jenis TUK ini.');
            const others=usage.templates.filter(t=>t.audience===audience.value&&String(t.level_id)===el('kbLevel').value&&overlaps(t.tuk_types));
            if(others.length)lines.push(@json($isEdit)?'Template '+names(others)+' juga berlaku untuk pilihan ini, padahal tiap kegiatan hanya memakai satu template.':'Sudah ada template '+names(others)+'. Kalau hanya ingin mengganti pertanyaannya, ubah template itu saja.');
        }
        if(@json($publishedVersion !== null))lines.push('Perubahan level dan jenis TUK langsung berlaku setelah disimpan.');
        hint.replaceChildren(...lines.map(text=>{const p=document.createElement('p');p.textContent=text;return p;}));
    }
    ['kbAudience','kbLevel','kbProgram'].forEach(id=>el(id).addEventListener('change',()=>{syncScheme();syncUsage();render();}));
    el('kbTuk').addEventListener('change',syncUsage);
    function safeRich(value){
        const root=document.createElement('div'); root.innerHTML=String(value??'');
        root.querySelectorAll('div').forEach(node=>{const paragraph=document.createElement('p');while(node.firstChild)paragraph.appendChild(node.firstChild);node.replaceWith(paragraph);});
        root.querySelectorAll('script,style,iframe,object,embed,svg,math,form,input,button').forEach(n=>n.remove());
        const allowed=new Set(['B','STRONG','I','EM','U','BR','P','UL','OL','LI']);
        [...root.querySelectorAll('*')].forEach(node=>{
            if(!allowed.has(node.tagName)){node.replaceWith(...node.childNodes);return;}
            [...node.attributes].forEach(attr=>node.removeAttribute(attr.name));
        });
        return root.innerHTML;
    }
    function richToolbar(id){return `<div class="kb-rich-toolbar" role="toolbar" aria-label="Pemformatan teks"><button class="kb-rich-tool" type="button" onmousedown="kbFormat(event,'bold','${id}')" title="Tebal"><b>B</b></button><button class="kb-rich-tool" type="button" onmousedown="kbFormat(event,'italic','${id}')" title="Miring"><i>I</i></button><button class="kb-rich-tool" type="button" onmousedown="kbFormat(event,'underline','${id}')" title="Garis bawah"><u>U</u></button><button class="kb-rich-tool" type="button" onmousedown="kbFormat(event,'insertUnorderedList','${id}')" title="Daftar poin">• Daftar</button><button class="kb-rich-tool" type="button" onmousedown="kbFormat(event,'insertOrderedList','${id}')" title="Daftar bernomor">1. Daftar</button></div>`;}
    function richField(id,value,placeholder,handler,extraClass=''){
        return `<div class="kb-rich-wrap">${richToolbar(id)}<div id="${id}" class="kb-rich-editor ${extraClass}" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="${esc(placeholder)}" oninput="${handler}">${safeRich(value)}</div></div>`;
    }
    function conditionHtml(q,si,qi){
        const code=q.config?.show_if_question;
        const source=code?state.flatMap(s=>s.questions||[]).find(item=>item.code===code):null;
        if(!source) return '';
        return `<div class="kb-type-help">Hanya tampil bila “${esc(new DOMParser().parseFromString(source.label||"","text/html").body.textContent.trim())}” dijawab “${esc(q.config.show_if_answer||'')}”. <button class="kb-add" type="button" onclick="kbDelCondition(${si},${qi})">Tampilkan untuk semua</button></div>`;
    }
    window.kbDelCondition=(si,qi)=>{const config=state[si].questions[qi].config;delete config.show_if_question;delete config.show_if_answer;render();};
    /* Catatan yang hanya muncul untuk jawaban tertentu (App\Support\ChoiceNote). */
    const isYesNo=q=>{const labels=(q.options||[]).map(o=>String(o.label||'').trim().toLowerCase()).filter(Boolean);return labels.length===2&&labels.includes('tidak')&&(labels.includes('iya')||labels.includes('ya'));};
    const noteQuestions=()=>state.flatMap(s=>s.questions||[]).filter(q=>['radio','select'].includes(q.type)&&q.config?.note_when);
    window.kbSetNoteRequired=(si,qi,required)=>{state[si].questions[qi].config.note_required=required;render();};
    window.kbSetAllNotesRequired=required=>{noteQuestions().forEach(q=>{q.config.note_required=required;});render();};
    function noteHtml(q,si,qi){
        if(q.type==='checkbox'&&isYesNo(q)) return `<div class="kb-options"><div class="kb-type-help" style="color:#b45309">Kotak centang membolehkan Iya dan Tidak dipilih bersamaan. <button class="kb-add" type="button" onclick="kbSetQ(${si},${qi},'type','radio')">Ubah ke pilihan ganda</button></div></div>`;
        if(!['radio','select'].includes(q.type)) return '';
        const noteWhen=q.config?.note_when||'', required=!!q.config?.note_required;
        const others=noteQuestions().filter(other=>other!==q&&!!other.config.note_required!==required).length;
        const requirement=noteWhen?`<div class="kb-field" style="margin-top:10px"><label for="kbr-${si}-${qi}">Catatan ini</label><select class="kb-select" id="kbr-${si}-${qi}" onchange="kbSetNoteRequired(${si},${qi},this.value==='1')"><option value="0" ${required?'':'selected'}>Opsional · boleh dikosongkan</option><option value="1" ${required?'selected':''}>Wajib diisi · tidak bisa lanjut bila kosong</option></select>${others?`<button class="kb-add" type="button" onclick="kbSetAllNotesRequired(${required})">Jadikan ${required?'wajib':'opsional'} juga di ${others} soal bercatatan lainnya</button>`:''}</div>`:'';
        return `<div class="kb-options"><div class="kb-field"><label for="kbn-${si}-${qi}">Munculkan catatan bila jawabannya</label><select class="kb-select" id="kbn-${si}-${qi}" onchange="kbCfgRender(${si},${qi},'note_when',this.value)"><option value="">Tanpa catatan</option>${(q.options||[]).map(o=>`<option value="${esc(o.label)}" ${o.label&&o.label===noteWhen?'selected':''}>${esc(o.label||'(belum diisi)')}</option>`).join('')}</select><div class="kb-type-help">Isian catatan hanya muncul saat pengisi memilih jawaban ini.</div></div>${requirement}</div>`;
    }
    function questionHtml(q,si,qi){
        const choice=['radio','checkbox','select'].includes(q.type), grid=['multiple_grid','checkbox_grid'].includes(q.type);
        const qid=`kbq-${si}-${qi}`, iid=`kbi-${si}-${qi}`, pid=`kbp-${si}-${qi}`;
        let settings='';
        if(choice) settings=`<div class="kb-options"><div class="kb-preview-title">Pilihan jawaban</div>${(q.options||[]).map((o,oi)=>`<div class="kb-option"><input class="kb-input" value="${esc(o.label)}" oninput="kbSetO(${si},${qi},${oi},this.value)" placeholder="Tulis pilihan ${oi+1}"><button class="kb-icon" type="button" onclick="kbDelO(${si},${qi},${oi})" aria-label="Hapus pilihan">×</button></div>`).join('')}<button class="kb-add" type="button" onclick="kbAddO(${si},${qi})">＋ Tambah pilihan</button></div>`+noteHtml(q,si,qi);
        if(q.type==='linear_scale') settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Nilai minimum</label><input class="kb-input" type="number" min="0" max="10" value="${q.config?.scale_min??1}" oninput="kbCfg(${si},${qi},'scale_min',this.value)"></div><div class="kb-field"><label>Nilai maksimum</label><input class="kb-input" type="number" min="1" max="10" value="${q.config?.scale_max??5}" oninput="kbCfg(${si},${qi},'scale_max',this.value)"></div><div class="kb-field"><label>Keterangan nilai minimum</label><input class="kb-input" value="${esc(q.config?.min_label||'')}" oninput="kbCfg(${si},${qi},'min_label',this.value)" placeholder="Contoh: Sangat tidak puas"></div><div class="kb-field"><label>Keterangan nilai maksimum</label><input class="kb-input" value="${esc(q.config?.max_label||'')}" oninput="kbCfg(${si},${qi},'max_label',this.value)" placeholder="Contoh: Sangat puas"></div></div></div>`;
        if(q.type==='rating') settings=`<div class="kb-options"><div class="kb-field"><label>Jumlah bintang maksimum</label><select class="kb-select" onchange="kbCfg(${si},${qi},'rating_max',this.value)">${[3,4,5,6,7,8,9,10].map(n=>`<option value="${n}" ${Number(q.config?.rating_max||5)===n?'selected':''}>${n} bintang</option>`).join('')}</select></div></div>`;
        if(grid) settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Baris grid · satu per baris</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_rows_text',this.value)" placeholder="Contoh:\nPelayanan\nKetepatan waktu">${esc(q.config?.grid_rows_text||'')}</textarea></div><div class="kb-field"><label>Kolom grid · satu per baris</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_columns_text',this.value)" placeholder="Contoh:\nSangat baik\nBaik\nCukup">${esc(q.config?.grid_columns_text||'')}</textarea></div></div></div>`;
        if(q.type==='file') settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Jenis file yang diterima</label><select class="kb-select" onchange="kbCfg(${si},${qi},'file_kind',this.value)"><option value="any" ${(!q.config?.file_kind||q.config?.file_kind==='any')?'selected':''}>Semua jenis file</option><option value="image" ${q.config?.file_kind==='image'?'selected':''}>Gambar</option><option value="document" ${q.config?.file_kind==='document'?'selected':''}>Dokumen</option></select></div><div class="kb-field"><label>Ukuran maksimum (MB)</label><input class="kb-input" type="number" min="1" max="100" value="${q.config?.max_file_size??5}" oninput="kbCfg(${si},${qi},'max_file_size',this.value)"></div></div><div class="kb-type-help">Pengisi akan melihat kontrol unggah berkas dengan batasan ini.</div></div>`;
        const defaults={text:'Ketik jawaban singkat di sini',textarea:'Tuliskan jawaban Anda secara lengkap...',number:'Masukkan angka',date:'Pilih tanggal',time:'Pilih waktu'};
        const placeholders=['text','textarea','number','date','time'].includes(q.type);
        if(placeholders) settings+=`<div class="kb-options"><div class="kb-field"><label>Placeholder jawaban</label><input id="${pid}" class="kb-input" value="${esc(q.config?.placeholder||'')}" oninput="kbCfg(${si},${qi},'placeholder',this.value)" placeholder="${defaults[q.type]}"><div class="kb-type-help">Teks petunjuk yang tampil di dalam kolom jawaban sebelum pengisi mengetik.</div></div></div>`;
        const typeHelp={text:'Kolom singkat untuk satu baris jawaban.',textarea:'Kolom lebih tinggi untuk jawaban panjang atau penjelasan.',radio:'Pengisi hanya dapat memilih satu opsi.',checkbox:'Pengisi dapat memilih beberapa opsi.',select:'Pengisi memilih satu opsi dari menu dropdown.',linear_scale:'Pengisi memilih angka pada rentang yang Anda tentukan.',rating:'Pengisi memberikan penilaian menggunakan bintang.',multiple_grid:'Satu pilihan untuk setiap baris.',checkbox_grid:'Bisa memilih beberapa kolom pada setiap baris.',date:'Pengisi memilih tanggal dari kalender.',time:'Pengisi memilih waktu.',number:'Jawaban berupa angka.',file:'Pengisi melampirkan file.'};
        let answer='';
        if(q.type==='text') answer=`<input class="kb-input kb-preview-short" placeholder="${esc(q.config?.placeholder||defaults.text)}" readonly>`;
        else if(q.type==='textarea') answer=`<textarea class="kb-textarea kb-preview-long" rows="5" placeholder="${esc(q.config?.placeholder||defaults.textarea)}" readonly></textarea>`;
        else if(q.type==='number') answer=`<input class="kb-input kb-preview-short" type="number" placeholder="${esc(q.config?.placeholder||defaults.number)}" readonly>`;
        else if(q.type==='date'||q.type==='time') answer=`<input class="kb-input kb-preview-short" type="${q.type}" disabled>`;
        else if(q.type==='radio'||q.type==='checkbox') answer=(q.options||[]).map((o,oi)=>`<label class="kb-answer-choice"><input type="${q.type==='radio'?'radio':'checkbox'}" disabled> <span>${esc(o.label||`Pilihan ${oi+1}`)}</span></label>`).join('');
        else if(q.type==='select') answer=`<select class="kb-select" disabled><option>Pilih salah satu jawaban</option>${(q.options||[]).map((o,oi)=>`<option>${esc(o.label||`Pilihan ${oi+1}`)}</option>`).join('')}</select>`;
        else if(q.type==='linear_scale') answer=`<div class="kb-scale-preview"><span>${esc(q.config?.min_label||'Minimum')}</span><div>${Array.from({length:Math.max(1,Math.min(11,Number(q.config?.scale_max??5)-Number(q.config?.scale_min??1)+1))},(_,i)=>`<span class="kb-num">${Number(q.config?.scale_min??1)+i}</span>`).join('')}</div><span>${esc(q.config?.max_label||'Maksimum')}</span></div>`;
        else if(q.type==='rating') answer=`<div class="kb-rating-preview">${'☆'.repeat(Math.max(3,Math.min(10,Number(q.config?.rating_max||5))))}</div>`;
        else if(grid) answer=gridPreviewHtml(q);
        else if(q.type==='file') answer=`<div class="kb-file-preview"><span>＋ Pilih file</span><small>Maks. ${esc(q.config?.max_file_size??5)} MB</small></div>`;
        return `<div class="kb-question" data-section="${si}" data-question="${qi}">
          <div class="kb-qrow"><div class="kb-field"><label>Pertanyaan ${qi+1} <span style="color:#ef4444">*</span></label>${richField(qid,q.label,'Tuliskan pertanyaan dengan jelas…',`kbSetRich(${si},${qi},'label',this)`)}<div class="kb-help">Teks pertanyaan mendukung tebal, miring, garis bawah, dan daftar.</div><div style="margin-top:13px"><label>Perintah / instruksi untuk pengisi</label>${richField(iid,q.help_text,'Contoh: Pilih satu jawaban yang paling sesuai dengan pengalaman Anda.',`kbSetRich(${si},${qi},'help_text',this)`,'kb-rich-editor-instruction')}<div class="kb-help">Instruksi bersifat opsional dan akan tampil di bawah teks pertanyaan.</div></div></div>
          <div class="kb-field"><label>Tipe jawaban</label><select class="kb-select" onchange="kbSetQ(${si},${qi},'type',this.value)">${types.map(t=>`<option value="${t[0]}" ${q.type===t[0]?'selected':''}>${t[1]}</option>`).join('')}</select><div class="kb-type-help">${typeHelp[q.type]||'Pilih format jawaban yang paling sesuai.'}</div><div class="kb-chip" style="margin-top:9px">${q.type==='text'?'Input pendek · ±2 baris':q.type==='textarea'?'Input paragraf · 4–5 baris':types.find(t=>t[0]===q.type)?.[1]||'Jawaban'}</div></div></div>
          ${settings}
          ${conditionHtml(q,si,qi)}
          ${clusterHtml(q,si,qi)}
          <div class="kb-preview"><div class="kb-preview-title">Pratinjau tampilan pengisi</div><div class="kb-preview-rich">${safeRich(q.label)||'<span style="color:var(--kb-muted)">Pertanyaan Anda akan tampil di sini.</span>'}</div><div class="kb-preview-rich kb-preview-instruction" style="${q.help_text?'':'display:none'}">${safeRich(q.help_text)||'<span style="color:var(--kb-muted)">Instruksi untuk pengisi akan tampil di sini.</span>'}</div><div class="kb-preview-answer">${answer}</div></div>
          <div class="kb-qtools"><label class="kb-switch"><input type="checkbox" ${q.is_required?'checked':''} onchange="kbSetQ(${si},${qi},'is_required',this.checked)"> Wajib diisi</label><div style="display:flex;gap:5px"><button class="kb-icon" type="button" onclick="kbMoveQ(${si},${qi},-1)" aria-label="Pindah ke atas">↑</button><button class="kb-icon" type="button" onclick="kbMoveQ(${si},${qi},1)" aria-label="Pindah ke bawah">↓</button><button class="kb-icon" type="button" onclick="kbDupQ(${si},${qi})" aria-label="Duplikasi pertanyaan">⧉</button><button class="kb-icon" type="button" onclick="kbDelQ(${si},${qi})" aria-label="Hapus pertanyaan">×</button></div></div></div>`;
    }
    function gridPreviewHtml(q){
        const rows=String(q.config?.grid_rows_text||'').split(/\r?\n/).map(v=>v.trim()).filter(Boolean);
        const cols=String(q.config?.grid_columns_text||'').split(/\r?\n/).map(v=>v.trim()).filter(Boolean);
        if(!rows.length || !cols.length) return `<div class="kb-type-help">Isi minimal satu baris dan satu kolom untuk melihat pratinjau grid.</div>`;
        const control=q.type==='checkbox_grid'?'checkbox':'radio';
        return `<div style="overflow-x:auto"><table class="kb-grid-preview"><thead><tr><th></th>${cols.map(c=>`<th>${esc(c)}</th>`).join('')}</tr></thead><tbody>${rows.map((r,ri)=>`<tr><td>${esc(r)}</td>${cols.map((c,ci)=>`<td><input type="${control}" disabled aria-label="${esc(r)} - ${esc(c)}" name="grid-${ri}" /></td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
    }
    function previewAnswerHtml(q){
        const defaults={text:'Ketik jawaban singkat di sini',textarea:'Tuliskan jawaban Anda secara lengkap...',number:'Masukkan angka'};
        if(q.type==='text') return `<input class="kb-input kb-preview-short" placeholder="${esc(q.config?.placeholder||defaults.text)}" readonly>`;
        if(q.type==='textarea') return `<textarea class="kb-textarea kb-preview-long" rows="5" placeholder="${esc(q.config?.placeholder||defaults.textarea)}" readonly></textarea>`;
        if(q.type==='number') return `<input class="kb-input kb-preview-short" type="number" placeholder="${esc(q.config?.placeholder||defaults.number)}" readonly>`;
        if(q.type==='date'||q.type==='time') return `<input class="kb-input kb-preview-short" type="${q.type}" disabled>`;
        if(q.type==='radio'||q.type==='checkbox') return (q.options||[]).map((o,oi)=>`<label class="kb-answer-choice"><input type="${q.type==='radio'?'radio':'checkbox'}" disabled> <span>${esc(o.label||`Pilihan ${oi+1}`)}</span></label>`).join('');
        if(q.type==='select') return `<select class="kb-select" disabled><option value="">Pilih salah satu jawaban</option>${(q.options||[]).map((o,oi)=>`<option>${esc(o.label||`Pilihan ${oi+1}`)}</option>`).join('')}</select>`;
        if(q.type==='linear_scale'){
            const min=Number(q.config?.scale_min??1), max=Number(q.config?.scale_max??5), count=Math.max(1,Math.min(11,max-min+1));
            return `<div class="kb-scale-preview"><span>${esc(q.config?.min_label||'Minimum')}</span><div>${Array.from({length:count},(_,i)=>`<span class="kb-num">${min+i}</span>`).join('')}</div><span>${esc(q.config?.max_label||'Maksimum')}</span></div>`;
        }
        if(q.type==='rating') return `<div class="kb-rating-preview">${'☆'.repeat(Math.max(3,Math.min(10,Number(q.config?.rating_max||5))))}</div>`;
        if(q.type==='multiple_grid'||q.type==='checkbox_grid') return gridPreviewHtml(q);
        if(q.type==='file') return `<div class="kb-file-preview"><span>＋ Pilih file</span><small>${esc(({any:'Semua jenis file',image:'Gambar',document:'Dokumen'}[q.config?.file_kind||'any']))} · Maks. ${esc(q.config?.max_file_size??5)} MB</small></div>`;
        return '';
    }
    window.kbRefreshAnswer=(si,qi)=>{const card=document.querySelector(`.kb-question[data-section="${si}"][data-question="${qi}"]`);if(!card)return;const target=card.querySelector('.kb-preview-answer');if(target)target.innerHTML=previewAnswerHtml(state[si].questions[qi]);};
    // Jangan render ulang seluruh DOM pada setiap ketikan: itu membuat input kehilangan fokus.
    function syncState(){el('kbSectionsInput').value=JSON.stringify(state);el('kbCount').textContent=state.reduce((n,s)=>n+(s.questions||[]).length,0)+' pertanyaan';}
    function refreshOutline(){el('kbOutline').innerHTML=state.length?state.map((s,si)=>`<div class="kb-outline-item"><span class="kb-num">${si+1}</span><div><b style="color:inherit">${esc(s.title||'Bagian baru')}</b><div>${(s.questions||[]).length} pertanyaan</div></div></div>`).join(''):'<div class="kb-empty">Belum ada bagian.</div>';}
    window.kbFormat=(event,command,id)=>{event.preventDefault();const editor=el(id);if(!editor)return;editor.focus();document.execCommand(command,false,null);editor.dispatchEvent(new Event('input',{bubbles:true}));};
    window.kbSetRich=(si,qi,key,editor)=>{const value=safeRich(editor.innerHTML);state[si].questions[qi][key]=value;const card=document.querySelector(`.kb-question[data-section=\"${si}\"][data-question=\"${qi}\"]`);if(card){const previews=card.querySelectorAll('.kb-preview-rich');const target=previews[key==='label'?0:1];if(target){target.innerHTML=value||(key==='label'?'Pertanyaan Anda akan tampil di sini.':'Instruksi untuk pengisi akan tampil di sini.');target.style.display=value?'':'none';}}syncState();};
    window.kbSet=(i,k,v)=>{state[i][k]=v;syncState();if(k==='title')refreshOutline()};
    window.kbSetSectionRich=(si,editor)=>{const value=safeRich(editor.innerHTML);state[si].description=value;const preview=el(`kbs-${si}-preview`);if(preview){preview.innerHTML=value;preview.style.display=value?'':'none';}syncState();};
    window.kbSetQ=(si,qi,k,v)=>{state[si].questions[qi][k]=v;if(k==='type'){state[si].questions[qi].options=state[si].questions[qi].options||[{label:''},{label:''}];state[si].questions[qi].config=state[si].questions[qi].config||{};render();return;}syncState()};
    window.kbCfg=(si,qi,k,v)=>{state[si].questions[qi].config=state[si].questions[qi].config||{};state[si].questions[qi].config[k]=v;kbRefreshAnswer(si,qi);syncState();};
    window.kbSetO=(si,qi,oi,v)=>{const q=state[si].questions[qi],old=q.options[oi].label;q.options[oi].label=v;if(old&&q.config?.note_when===old)q.config.note_when=v;const noteOption=el(`kbn-${si}-${qi}`)?.options[oi+1];if(noteOption){noteOption.value=v;noteOption.text=v||'(belum diisi)';}kbRefreshAnswer(si,qi);syncState()};
    window.kbAddSection=()=>{state.push(defS());render()};
    window.kbDelS=i=>{if(state.length>1)state.splice(i,1);else state=[];render()};
    window.kbDupS=i=>{
        const clone=structuredClone(state[i]);
        delete clone.id; delete clone.code;
        (clone.questions||[]).forEach(q=>{delete q.id; delete q.code; (q.options||[]).forEach(o=>{delete o.id;});});
        state.splice(i+1,0,clone);
        render();
    };
    window.kbMoveS=(i,d)=>{const j=i+d;if(j<0||j>=state.length)return;[state[i],state[j]]=[state[j],state[i]];render()};
    window.kbAddQ=si=>{state[si].questions.push(defQ());render()};
    window.kbDelQ=(si,qi)=>{state[si].questions.splice(qi,1);render()};
    window.kbDupQ=(si,qi)=>{
        const clone=structuredClone(state[si].questions[qi]);
        delete clone.id; delete clone.code;
        (clone.options||[]).forEach(o=>{delete o.id;});
        state[si].questions.splice(qi+1,0,clone);
        render();
    };
    window.kbMoveQ=(si,qi,d)=>{const a=state[si].questions,j=qi+d;if(j<0||j>=a.length)return;[a[qi],a[j]]=[a[j],a[qi]];render()};
    window.kbAddO=(si,qi)=>{state[si].questions[qi].options.push({label:''});render()};
    window.kbDelO=(si,qi,oi)=>{const q=state[si].questions[qi],[removed]=q.options.splice(oi,1);if(removed?.label&&q.config?.note_when===removed.label)delete q.config.note_when;render()};
    el('kbForm').addEventListener('submit',e=>{el('kbSectionsInput').value=JSON.stringify(state);});
    if(el('kbScheme').dataset.touched!=='1'&&!el('kbScheme').value)syncScheme();else filterSchemeOptions();
    syncUsage();
    render();
})();
</script>
