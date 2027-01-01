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
                    <p>{{ $isEdit ? \App\Support\RespondentType::label($form->audience).' · '.$form->usageLabel() : 'Tentukan nama, pengisi, dan ujian yang memakainya.' }}</p>
                </div>
                @if($isEdit)<span class="kb-chip">Ubah pengaturan</span>@endif
            </summary>
            <div class="kb-body">
                <div class="kb-grid">
                    <div class="kb-field"><label for="kbName">Nama template <b class="kb-req" aria-hidden="true">*</b></label><input class="kb-input" id="kbName" name="name" form="kbForm" value="{{ old('name', $form?->name) }}" placeholder="Contoh: Kuesioner Peserta Level 1" required></div>
                    <div class="kb-field"><label for="kbAudience">Diisi oleh <b class="kb-req" aria-hidden="true">*</b></label><select class="kb-select" id="kbAudience" name="audience" form="kbForm" required>@foreach(\App\Support\RespondentType::LABELS as $audienceValue => $audienceLabel)<option value="{{ $audienceValue }}" @selected(old('audience', $form?->audience ?? 'peserta') === $audienceValue)>{{ $audienceLabel }}</option>@endforeach</select></div>
                    <div class="kb-field full" id="kbUsage">
                        <div class="kb-usage">
                            <div class="kb-field">
                                <label for="kbLevel">Level ujian <b class="kb-req" aria-hidden="true">*</b></label>
                                <select class="kb-select" id="kbLevel" name="questionnaire_level_id" form="kbForm">
                                    @foreach($usage['levels'] as $level)
                                        <option value="{{ $level['id'] }}" @selected($selectedLevelId === (string) $level['id'])>{{ $level['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <fieldset class="kb-field" id="kbTuk">
                                <legend>Jenis TUK <b class="kb-req" aria-hidden="true">*</b></legend>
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
                    <div class="kb-field full"><label for="kbDescription">Pengantar untuk pengisi</label><textarea class="kb-textarea" id="kbDescription" name="description" form="kbForm" placeholder="Contoh: Mohon kesediaan Bapak/Ibu memberikan penilaian sebagai bahan perbaikan.">{{ old('description',$form?->description) }}</textarea></div>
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
