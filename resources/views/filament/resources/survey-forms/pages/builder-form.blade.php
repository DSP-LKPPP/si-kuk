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
    $isSettingsOpen = ! $isEdit || $errors->hasAny(['name', 'description', 'audience', 'questionnaire_level_id', 'tuk_types', 'assessment_session_id', 'survey_cluster_scheme_id']);
    $selectedTukTypes = array_filter((array) old('tuk_types', $form?->tuk_types ?? array_keys($tukOptions)));
    $selectedAudience = old('audience', $form?->audience ?? 'peserta');
    $selectedProgramId = (string) old('assessment_session_id', $form?->assessment_session_id);
    $savedLevelId = (string) (collect($usage['levels'])->firstWhere('code', $form?->levelCode())['id'] ?? '');
    $savedSettings = $form ? [
        'usage' => $form->assessment_session_id
            ? [$form->audience, (string) $form->assessment_session_id]
            : [$form->audience, $savedLevelId, $form->tuk_types ? array_values(array_intersect(array_keys($tukOptions), $form->tuk_types)) : array_keys($tukOptions)],
        'scheme' => (string) $form->survey_cluster_scheme_id,
    ] : null;
@endphp

@include('filament.resources.survey-forms.partials.builder-styles')

<div class="kuk-builder" id="kukBuilder">
    <div>
        @if (session('success'))
            <div class="kb-status" role="status"><p>{{ session('success') }}</p></div>
        @elseif ($isEdit && $latestVersion?->status === 'draft')
            <div class="kb-status is-draft">
                <div>
                    @if($publishedVersion)
                        <p><b>Draf versi {{ $latestVersion->version }} belum dipublikasikan.</b> Responden masih mengisi versi {{ $publishedVersion->version }}.</p>
                    @else
                        <p><b>Template ini belum tayang.</b> Klik Publikasikan di kanan atas kalau pertanyaannya sudah siap.</p>
                    @endif
                    @if(! empty($draftDiff['summary_line']))<p>Perubahan: {{ $draftDiff['summary_line'] }}</p>@endif
                </div>
            </div>
        @elseif ($isEdit && $latestVersion)
            <div class="kb-status">
                <p><b>Versi {{ $latestVersion->version }} sedang tayang.</b> Perubahan pertanyaan disimpan sebagai draf, jadi responden belum melihatnya sampai Anda publikasikan.</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="kb-error" role="alert"><strong>Belum bisa disimpan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <details class="kb-card" id="kbSettings" @if($isSettingsOpen) open @endif>
            <summary class="kb-head">
                <div>
                    <h2>{{ $isEdit ? 'Pengaturan template' : 'Untuk siapa template ini?' }}</h2>
                    <p id="kbSettingsSummary">{{ $isEdit ? \App\Support\RespondentType::label($form->audience).' · '.$form->usageLabel() : 'Tentukan pengisi, ujian yang memakainya, dan namanya.' }}</p>
                </div>
                @if($isEdit)<span class="kb-chip"><span class="when-closed">Ubah pengaturan</span><span class="when-open">Tutup</span></span>@endif
            </summary>
            <div class="kb-settings">
                <div class="kb-setting" role="radiogroup" aria-labelledby="kbAudienceTitle">
                    <h3 id="kbAudienceTitle">Pengisi</h3>
                    <p>Siapa yang menjawab kuesioner ini.</p>
                    <div class="kb-cards">
                        @foreach(\App\Support\RespondentType::LABELS as $audienceValue => $audienceLabel)
                            <label class="kb-pick"><input type="radio" name="audience" value="{{ $audienceValue }}" data-label="{{ $audienceLabel }}" form="kbForm" required @checked($selectedAudience === $audienceValue)>{{ \Filament\Support\generate_icon_html(\App\Support\RespondentType::icon($audienceValue)) }}<span>{{ $audienceLabel }}</span></label>
                        @endforeach
                    </div>
                </div>

                <div class="kb-setting" role="group" aria-labelledby="kbUsageTitle">
                    <h3 id="kbUsageTitle">Dipakai di ujian</h3>
                    <p>Kegiatan yang cocok otomatis memakai template ini.</p>
                    <div class="kb-stack">
                        <div class="kb-segment" role="radiogroup" aria-label="Cakupan kegiatan">
                            <label><input type="radio" name="kb_scope" value="usage" @checked(! $selectedProgramId)><span>Sesuai level dan TUK</span></label>
                            <label><input type="radio" name="kb_scope" value="program" @checked($selectedProgramId)><span>Satu kegiatan saja</span></label>
                        </div>
                        <div class="kb-stack" id="kbUsage">
                            <fieldset class="kb-field">
                                <legend class="kb-label">Level ujian</legend>
                                <div class="kb-chips" id="kbLevel">
                                    @foreach($usage['levels'] as $level)
                                        <label class="kb-pick"><input type="radio" name="questionnaire_level_id" value="{{ $level['id'] }}" data-label="{{ $level['name'] }}" form="kbForm" @checked($selectedLevelId === (string) $level['id'])><span>{{ $level['name'] }}</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <fieldset class="kb-field">
                                <legend class="kb-label">Jenis TUK <span class="kb-help">boleh lebih dari satu</span></legend>
                                <input type="hidden" name="tuk_types[]" value="" form="kbForm">
                                <div class="kb-chips" id="kbTuk">
                                    @foreach($tukOptions as $tukValue => $tukLabel)
                                        <label class="kb-pick"><input type="checkbox" name="tuk_types[]" value="{{ $tukValue }}" data-label="{{ $tukLabel }}" form="kbForm" @checked(in_array($tukValue, $selectedTukTypes, true))><span>{{ $tukLabel }}<small></small></span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="kb-field" id="kbProgramBox" hidden>
                            <label for="kbProgram">Kegiatan</label>
                            @if(count($programs) > 6)
                                <input class="kb-input" id="kbProgramSearch" type="search" placeholder="Cari nama atau kode kegiatan" aria-label="Cari kegiatan" autocomplete="off">
                            @endif
                            <select class="kb-select kb-listbox" id="kbProgram" name="assessment_session_id" form="kbForm" size="6" required>
                                @foreach($programs as $program)
                                    <option value="{{ $program['id'] }}" @selected($selectedProgramId === (string) $program['id'])>{{ $program['name'] }} · {{ $program['code'] }}{{ $program['scheme'] ? ' · '.$program['scheme'] : '' }}</option>
                                @endforeach
                            </select>
                            <div class="kb-help" id="kbProgramCount" role="status"></div>
                        </div>
                        <div class="kb-impact" id="kbImpact" role="status"></div>
                    </div>
                </div>

                <div class="kb-setting" role="group" aria-labelledby="kbIdentityTitle">
                    <h3 id="kbIdentityTitle">Nama dan pengantar</h3>
                    <p>Pengantar tampil di halaman pertama kuesioner.</p>
                    <div class="kb-stack">
                        <div class="kb-field">
                            <label for="kbName">Nama template <b class="kb-req" aria-hidden="true">*</b></label>
                            <input class="kb-input" id="kbName" name="name" form="kbForm" value="{{ old('name', $form?->name) }}" placeholder="Contoh: Kuesioner Peserta Level 1" maxlength="255" required>
                            <button class="kb-add" id="kbNameSuggestion" type="button" hidden></button>
                        </div>
                        <div class="kb-field"><label for="kbDescription">Pengantar untuk pengisi <span class="kb-help">opsional</span></label><textarea class="kb-textarea" id="kbDescription" name="description" form="kbForm" maxlength="5000" placeholder="Contoh: Mohon kesediaan Bapak/Ibu memberikan penilaian sebagai bahan perbaikan.">{{ old('description', $form?->description) }}</textarea></div>
                    </div>
                </div>

                <div class="kb-setting" role="group" aria-labelledby="kbReportTitle">
                    <h3 id="kbReportTitle">Laporan</h3>
                    <p>Cara nilai dikelompokkan.</p>
                    <div class="kb-field">
                        <label for="kbScheme">Kluster pertanyaan</label>
                        <select class="kb-select" id="kbScheme" name="survey_cluster_scheme_id" form="kbForm" data-touched="{{ $isEdit ? '1' : '0' }}">
                            <option value="">Tanpa kluster, dikelompokkan per bagian</option>
                            @foreach($clusterSchemes as $scheme)
                                <option value="{{ $scheme['id'] }}" data-audience="{{ $scheme['audience'] }}" data-level="{{ $scheme['level_id'] }}" @selected($selectedSchemeId === (string) $scheme['id'])>{{ $scheme['name'] }} · {{ $audienceLabels[$scheme['audience']] ?? $scheme['audience'] }}{{ $scheme['level'] ? ' · '.$scheme['level'] : ' · semua level' }}</option>
                            @endforeach
                        </select>
                        <div class="kb-help">Terpilih otomatis sesuai pengisi dan level.</div>
                        <div class="kb-help kb-problem" id="kbSchemeWarning" role="status" hidden>Kluster diganti, jadi kluster yang sudah dipilih di tiap pertanyaan akan dikosongkan saat disimpan.</div>
                    </div>
                </div>
            </div>
        </details>

        <section class="kb-questions" aria-labelledby="kbQuestionsTitle">
            <div class="kb-questions-head">
                <div>
                    <h2 id="kbQuestionsTitle">Pertanyaan</h2>
                    <div class="kb-help" id="kbClusterSummary"></div>
                </div>
                <button class="kb-btn" type="button" id="kbUseAllSuggestions" onclick="kbUseAllSuggestions()" hidden>Pakai semua saran kluster</button>
            </div>
            <div id="kbSections"></div>
            <button class="kb-btn" type="button" onclick="kbAddSection()">+ Tambah bagian</button>
        </section>

        @if ($isEdit)
            @include('filament.resources.survey-forms.partials.version-history-panel', ['versionHistory' => $versionHistory])
        @endif
    </div>

    <aside class="kb-side" aria-label="Daftar bagian">
        <details class="kb-outline" id="kbOutlineBox" open>
            <summary>Daftar bagian</summary>
            <div id="kbOutline"></div>
        </details>
        <section class="kb-panel" id="kbPinned" aria-label="Pratinjau tersemat" hidden></section>
    </aside>
</div>

<form id="kbForm" method="POST" action="{{ $action }}">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="sections" id="kbSectionsInput">
</form>

<div class="kb-sticky">
    <div class="meta">
        <b id="kbCount">0 pertanyaan</b>
        <span class="kb-sticky-status" id="kbSaveHint">
            @if($isEdit && $latestVersion?->status === 'published')
                · Disimpan sebagai draf versi {{ $latestVersion->version + 1 }}. Versi {{ $latestVersion->version }} tetap tayang.
            @elseif($isEdit && $latestVersion)
                · Disimpan ke draf versi {{ $latestVersion->version }}.
            @else
                · Disimpan sebagai draf, belum tayang.
            @endif
        </span>
        <div id="kbNotice" role="status" hidden><span></span> <button class="kb-add" type="button" onclick="kbUndo()" hidden>Batalkan</button></div>
    </div>
    <div class="kb-actions">
        <a class="kb-btn" href="{{ $isEdit ? \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('view',['record'=>$form]) : \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('index') }}">Batal</a>
        <button class="kb-btn kb-btn-primary" type="submit" form="kbForm">Simpan draf</button>
    </div>
</div>

@include('filament.resources.survey-forms.partials.builder-script')
