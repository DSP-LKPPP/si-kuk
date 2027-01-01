<x-filament-panels::page>
<style>
.kv{--c:var(--fi-bg,#fff);--t:var(--fi-text-color,#0f172a);--m:var(--fi-text-muted-color,#64748b);--l:var(--fi-border,#e5e7eb);--p:var(--enc-brand-primary,var(--fi-primary-color,#2563eb));--kb-card:var(--c);--kb-line:var(--l);--kb-text:var(--t);--kb-muted:var(--m);--kb-primary:var(--p);--kb-soft:color-mix(in srgb,var(--p) 7%,var(--c))}.dark .kv{--c:#111827;--t:#f8fafc;--m:#94a3b8;--l:#263244}.kv-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px}.kv-card,.kb-card{background:var(--c);border:1px solid var(--l);border-radius:16px;overflow:hidden}.kv-head,.kb-head{padding:22px 24px;border-bottom:1px solid var(--l);display:flex;align-items:center;justify-content:space-between;gap:14px}.kv-head h1,.kb-head h2{margin:0;color:var(--t);font-size:20px;font-weight:800}.kv-head p,.kb-head p{margin:6px 0 0;color:var(--m);font-size:12px}.kv-body,.kb-body{padding:22px 24px}.kv-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.kv-meta div{padding:12px;border:1px solid var(--l);border-radius:11px}.kv-meta small{display:block;color:var(--m);font-size:10px}.kv-meta b{display:block;color:var(--t);font-size:12px;margin-top:4px}.kv-sec{border:1px solid var(--l);border-radius:14px;margin-top:15px;overflow:hidden}.kv-sec-head{padding:15px 17px;background:color-mix(in srgb,var(--p) 6%,var(--c))}.kv-sec-head h2{margin:0;color:var(--t);font-size:15px}.kv-section-description{font-size:13px;line-height:1.7;color:var(--m);margin-top:7px;overflow-wrap:anywhere}.kv-section-description p{margin:0 0 7px}.kv-section-description ul,.kv-section-description ol{padding-left:22px;margin:6px 0}.kv-sec-head p{margin:5px 0 0;color:var(--m);font-size:11px}.kv-q{padding:16px 17px;border-top:1px solid var(--l);display:grid;grid-template-columns:1fr auto;gap:14px}.kv-q h3{margin:0;color:var(--t);font-size:13px;font-weight:700}.kv-q p{margin:5px 0 0;color:var(--m);font-size:11px}.kv-type,.kb-chip{align-self:start;padding:5px 8px;border-radius:999px;background:color-mix(in srgb,var(--p) 8%,var(--c));color:var(--p);font-size:10px;font-weight:750}.kv-options{margin-top:10px;display:flex;flex-wrap:wrap;gap:6px}.kv-option{padding:6px 8px;border:1px solid var(--l);border-radius:8px;color:var(--m);font-size:10px}.kv-side{position:sticky;top:20px;align-self:start}.kv-side .kv-body{display:grid;gap:10px}.kv-stat{padding:13px;border-radius:11px;background:color-mix(in srgb,var(--p) 6%,var(--c));color:var(--t)}.kv-stat strong{font-size:20px}.kv-stat span{display:block;color:var(--m);font-size:10px;margin-top:3px}@media(max-width:950px){.kv-grid{grid-template-columns:1fr}.kv-side{position:static}.kv-meta{grid-template-columns:1fr}}@media(max-width:600px){.kv-head,.kv-body{padding:17px}.kv-q{grid-template-columns:1fr}}
.kv-grid{grid-template-areas:"content summary"}.kv-grid>main{grid-area:content;min-width:0}.kv-side{grid-area:summary;min-width:0}.kv-head{align-items:flex-start}.kv-head h1{line-height:1.35;overflow-wrap:anywhere}.kv-head p{line-height:1.55;overflow-wrap:anywhere}.kv-meta>div{min-width:0}.kv-meta b{line-height:1.45;overflow-wrap:anywhere}.kv-version{display:inline-flex;align-items:center;padding:6px 10px;border:1px solid var(--l);border-radius:999px;font-size:11px;font-weight:750;white-space:nowrap}.kv-version.is-draft{background:color-mix(in srgb,#f59e0b 12%,var(--c));color:#92400e;border-color:color-mix(in srgb,#f59e0b 35%,var(--l))}.kv-version.is-published{background:color-mix(in srgb,#16a34a 12%,var(--c));color:#166534;border-color:color-mix(in srgb,#16a34a 35%,var(--l))}.dark .kv-version.is-draft{color:#fcd34d}.dark .kv-version.is-published{color:#86efac}.kv-form-status{display:inline-flex;align-items:center;gap:5px}.kv-form-status.is-active{color:#166534}.kv-form-status.is-inactive{color:#b91c1c}.dark .kv-form-status.is-active{color:#86efac}.dark .kv-form-status.is-inactive{color:#fca5a5}.kv-notice{display:flex;align-items:flex-start;gap:12px;margin-top:14px;padding:13px 15px;border:1px solid color-mix(in srgb,var(--p) 24%,var(--l));border-left:4px solid var(--p);border-radius:11px;background:var(--kb-soft);color:var(--t)}.kv-notice-mark{display:grid;place-items:center;flex:0 0 24px;width:24px;height:24px;border-radius:50%;background:var(--c);color:var(--p);font-size:13px;font-weight:800}.kv-notice strong{display:block;font-size:12px;line-height:1.45}.kv-notice p{margin:3px 0 0;color:var(--m);font-size:11px;line-height:1.55}.kv-sec-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap}.kv-sec-count{padding:4px 8px;border:1px solid var(--l);border-radius:999px;color:var(--t);font-size:10px;font-weight:700;white-space:nowrap}.kv-q{grid-template-columns:minmax(0,1fr) auto;align-items:start}.kv-q>div{min-width:0}.kv-q h3{line-height:1.5;overflow-wrap:anywhere}.kv-q h3 p{display:inline;margin:0}.kv-q p{line-height:1.55;overflow-wrap:anywhere}.kv-q-badges{display:flex;align-items:flex-start;justify-content:flex-end;flex-wrap:wrap;gap:6px}.kv-q-badges .kv-type{color:var(--t);border:1px solid var(--l)}.kv-required{padding:5px 8px;border:1px solid var(--l);border-radius:999px;color:var(--m);font-size:10px;font-weight:750;white-space:nowrap}.kv-required.is-required{background:color-mix(in srgb,#16a34a 12%,var(--c));border-color:color-mix(in srgb,#16a34a 28%,var(--l));color:#166534}.dark .kv-required.is-required{color:#86efac}.kv-stat-grid{display:grid;gap:10px}.kv-side .kv-body{gap:14px}.kv-stat strong{display:block;line-height:1.2}.kv-stat span{line-height:1.4}.kv-actions{display:grid;gap:8px}.kv-action{display:flex;align-items:center;justify-content:center;min-height:42px;padding:10px 12px;border:1px solid transparent;border-radius:10px;font-size:12px;font-weight:750;text-align:center;text-decoration:none;transition:filter .15s ease,box-shadow .15s ease}.kv-action-primary{background:var(--p);color:#111827}.kv-action-secondary{background:var(--c);border-color:var(--l);color:var(--t)}.kv-action:hover{filter:brightness(.96)}.kv-action:focus-visible{outline:3px solid color-mix(in srgb,var(--p) 50%,transparent);outline-offset:2px}@media(max-width:950px){.kv-grid{grid-template-columns:minmax(0,1fr);grid-template-areas:"summary" "content"}.kv-meta{grid-template-columns:repeat(2,minmax(0,1fr))}.kv-stat-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:600px){.kv-head{flex-direction:column;align-items:stretch}.kv-version{white-space:normal}.kv-meta{grid-template-columns:minmax(0,1fr)}.kv-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.kv-stat:last-child{grid-column:1/-1}.kv-q{grid-template-columns:minmax(0,1fr)}.kv-q-badges{justify-content:flex-start}}
    .kv-notice p{color:var(--t)}
    .kv-meta small,.kv-stat span{color:color-mix(in srgb,var(--m) 85%,var(--t))}
</style>
<div class="kv">
    <div class="kv-grid">
        <main>
            <section class="kv-card">
                <div class="kv-head">
                    <div>
                        <h1>{{ $form->name }}</h1>
                        <p>{{ $form->description ?: 'Tidak ada deskripsi template.' }}</p>
                    </div>
                    @if(!empty($latestVersion))
                        <span class="kv-version {{ $latestVersion->status === 'published' ? 'is-published' : 'is-draft' }}" aria-label="Status publikasi">
                            Versi #{{ $latestVersion->version }} · {{ $latestVersion->status === 'published' ? 'Dipublikasikan' : 'Draf' }}
                        </span>
                    @endif
                </div>
                <div class="kv-body">
                    <div class="kv-meta">
                        <div><small>Pengisi</small><b>{{ ucfirst($form->audience) }}</b></div>
                        <div>
                            <small>Akses responden</small>
                            <b class="kv-form-status {{ $form->is_active ? 'is-active' : 'is-inactive' }}">{{ $form->is_active ? 'Aktif' : 'Nonaktif' }}</b>
                        </div>
                        <div>
                            <small>Versi Tayang / Total Versi</small>
                            <b>
                                @if(!empty($publishedVersion))
                                    Versi #{{ $publishedVersion->version }} Tayang ({{ count($versionHistory ?? []) }} versi)
                                @else
                                    Belum Dipublikasikan ({{ count($versionHistory ?? []) }} versi)
                                @endif
                            </b>
                        </div>
                        <div><small>Dipakai untuk</small><b>{{ $form->usageLabel() }}</b></div>
                    </div>
                    @if(!empty($latestVersion))
                        <div class="kv-notice" role="status">
                            <span class="kv-notice-mark" aria-hidden="true">i</span>
                            <div>
                                @if($latestVersion->status === 'draft')
                                    <strong>Draf versi #{{ $latestVersion->version }} belum dipublikasikan</strong>
                                    @if($publishedVersion)
                                        @if($form->is_active)
                                            <p>Responden masih menggunakan versi #{{ $publishedVersion->version }}. Perubahan draf belum memengaruhi form yang sedang tayang.</p>
                                        @else
                                            <p>Template sedang nonaktif. Versi #{{ $publishedVersion->version }} adalah versi tayang terakhir, tetapi responden tidak dapat mengakses form.</p>
                                        @endif
                                    @else
                                        <p>Belum ada versi tayang, sehingga template ini belum tersedia bagi responden.</p>
                                    @endif
                                @else
                                    <strong>Versi #{{ $latestVersion->version }} sudah dipublikasikan</strong>
                                    <p>{{ $form->is_active ? 'Template aktif untuk responden.' : 'Template sedang nonaktif, sehingga responden tidak dapat mengaksesnya.' }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                    @php($questionLabelsByCode = collect($sections)->flatMap(fn ($section) => $section['questions'] ?? [])->pluck('label', 'code'))
                    @foreach($sections as $si=>$section)
                        <section class="kv-sec">
                            <div class="kv-sec-head">
                                <div class="kv-sec-heading">
                                    <h2>{{ $si+1 }}. {{ $section['title'] }}</h2>
                                    <span class="kv-sec-count">{{ count($section['questions'] ?? []) }} pertanyaan</span>
                                </div>
                                @if($section['description'])
                                    <div class="kv-section-description">{!! \App\Services\SurveyFormBuilder::cleanRichText((string) $section['description']) !!}</div>
                                @endif
                            </div>
                            @foreach($section['questions'] as $qi=>$q)
                                <div class="kv-q">
                                    <div>
                                        <h3>{{ $qi+1 }}. {!! \App\Services\SurveyFormBuilder::cleanRichText((string) $q['label']) !!}</h3>
                                        @if($q['help_text'])<p>{!! \App\Services\SurveyFormBuilder::cleanRichText((string) $q['help_text']) !!}</p>@endif
                                        @if(filled($conditionLabel = $questionLabelsByCode[$q['config'][\App\Support\ConditionalQuestion::CONFIG_QUESTION] ?? ''] ?? null))
                                            <p>Hanya tampil bila “{{ \App\Services\SurveyFormBuilder::plainText((string) $conditionLabel) }}” dijawab “{{ $q['config'][\App\Support\ConditionalQuestion::CONFIG_ANSWER] ?? '' }}”.</p>
                                        @endif
                                        @if($answerHint = \App\Support\AnswerRule::hint((string) $q['type'], (array) $q['config']))
                                            <p>Aturan jawaban: {{ $answerHint }}</p>
                                        @endif
                                        @if(\App\Support\ChoiceNote::isEnabled((string) $q['type'], (array) $q['config']))
                                            <p>Bila dijawab “{{ $q['config'][\App\Support\ChoiceNote::CONFIG_ANSWER] }}”, muncul isian “{{ \App\Support\ChoiceNote::label((array) $q['config']) }}” ({{ ($q['config'][\App\Support\ChoiceNote::CONFIG_REQUIRED] ?? false) ? 'wajib' : 'opsional' }}).</p>
                                        @endif
                                        @if(!empty($q['options']))
                                            <div class="kv-options">@foreach($q['options'] as $option)<span class="kv-option">{{ $option['label'] }}</span>@endforeach</div>
                                        @endif
                                    </div>
                                    <div class="kv-q-badges">
                                        <span class="kv-type">{{ str_replace('_',' ',ucwords($q['type'])) }}</span>
                                        <span class="kv-required {{ $q['is_required'] ? 'is-required' : '' }}">{{ $q['is_required'] ? 'Wajib' : 'Opsional' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </section>

            @include('filament.resources.survey-forms.partials.version-history-panel', ['versionHistory' => $versionHistory ?? []])
        </main>

        <aside class="kv-side" aria-label="Ringkasan template">
            <section class="kv-card">
                <div class="kv-head">
                    <div>
                        <h2>Ringkasan template</h2>
                        <p>Jumlah konten dan tindakan.</p>
                    </div>
                </div>
                <div class="kv-body">
                    <div class="kv-stat-grid">
                        <div class="kv-stat"><strong>{{ collect($sections)->sum(fn($s)=>count($s['questions']??[])) }}</strong><span>Pertanyaan</span></div>
                        <div class="kv-stat"><strong>{{ count($sections) }}</strong><span>Bagian</span></div>
                        <div class="kv-stat"><strong>{{ count($versionHistory ?? []) }}</strong><span>Versi riwayat</span></div>
                    </div>
                    <div class="kv-actions">
                        <a class="kv-action kv-action-primary" href="{{ \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('edit',['record'=>$form]) }}">Ubah template</a>
                        @if($latestVersion)
                            <a class="kv-action kv-action-secondary" href="{{ route('admin.survey-forms.preview', ['surveyForm' => $form, 'version' => $latestVersion->id]) }}" target="_blank" rel="noopener">Coba isi di HP, tablet, atau laptop</a>
                        @endif
                        <a class="kv-action kv-action-secondary" href="{{ \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('index') }}">Kembali ke daftar</a>
                    </div>
                </div>
            </section>
        </aside>
    </div>
    <div class="mt-6 min-w-0">
        {{ $this->content }}
    </div>
</div>
</x-filament-panels::page>
