<x-filament-panels::page>
<style>
.kv{--c:var(--fi-bg,#fff);--t:var(--fi-text-color,#0f172a);--m:var(--fi-text-muted-color,#64748b);--l:var(--fi-border,#e5e7eb);--p:var(--enc-brand-primary,var(--fi-primary-color,#2563eb));--kb-card:var(--c);--kb-line:var(--l);--kb-text:var(--t);--kb-muted:var(--m);--kb-primary:var(--p);--kb-soft:color-mix(in srgb,var(--p) 7%,var(--c))}.dark .kv{--c:#111827;--t:#f8fafc;--m:#94a3b8;--l:#263244}.kv-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px}.kv-card,.kb-card{background:var(--c);border:1px solid var(--l);border-radius:16px;overflow:hidden}.kv-head,.kb-head{padding:22px 24px;border-bottom:1px solid var(--l);display:flex;align-items:center;justify-content:space-between;gap:14px}.kv-head h1,.kb-head h2{margin:0;color:var(--t);font-size:20px;font-weight:800}.kv-head p,.kb-head p{margin:6px 0 0;color:var(--m);font-size:12px}.kv-body,.kb-body{padding:22px 24px}.kv-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.kv-meta div{padding:12px;border:1px solid var(--l);border-radius:11px}.kv-meta small{display:block;color:var(--m);font-size:10px}.kv-meta b{display:block;color:var(--t);font-size:12px;margin-top:4px}.kv-sec{border:1px solid var(--l);border-radius:14px;margin-top:15px;overflow:hidden}.kv-sec-head{padding:15px 17px;background:color-mix(in srgb,var(--p) 6%,var(--c))}.kv-sec-head h2{margin:0;color:var(--t);font-size:15px}.kv-section-description{font-size:13px;line-height:1.7;color:var(--m);margin-top:7px;overflow-wrap:anywhere}.kv-section-description p{margin:0 0 7px}.kv-section-description ul,.kv-section-description ol{padding-left:22px;margin:6px 0}.kv-sec-head p{margin:5px 0 0;color:var(--m);font-size:11px}.kv-q{padding:16px 17px;border-top:1px solid var(--l);display:grid;grid-template-columns:1fr auto;gap:14px}.kv-q h3{margin:0;color:var(--t);font-size:13px;font-weight:700}.kv-q p{margin:5px 0 0;color:var(--m);font-size:11px}.kv-type,.kb-chip{align-self:start;padding:5px 8px;border-radius:999px;background:color-mix(in srgb,var(--p) 8%,var(--c));color:var(--p);font-size:10px;font-weight:750}.kv-options{margin-top:10px;display:flex;flex-wrap:wrap;gap:6px}.kv-option{padding:6px 8px;border:1px solid var(--l);border-radius:8px;color:var(--m);font-size:10px}.kv-side{position:sticky;top:20px;align-self:start}.kv-side .kv-body{display:grid;gap:10px}.kv-stat{padding:13px;border-radius:11px;background:color-mix(in srgb,var(--p) 6%,var(--c));color:var(--t)}.kv-stat strong{font-size:20px}.kv-stat span{display:block;color:var(--m);font-size:10px;margin-top:3px}@media(max-width:950px){.kv-grid{grid-template-columns:1fr}.kv-side{position:static}.kv-meta{grid-template-columns:1fr}}@media(max-width:600px){.kv-head,.kv-body{padding:17px}.kv-q{grid-template-columns:1fr}}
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
                        <span class="kb-chip">
                            Versi #{{ $latestVersion->version }} · {{ $latestVersion->status === 'published' ? 'Dipublikasikan' : 'Draf' }}
                        </span>
                    @endif
                </div>
                <div class="kv-body">
                    <div class="kv-meta">
                        <div><small>Pengisi</small><b>{{ ucfirst($form->audience) }}</b></div>
                        <div><small>Status Form</small><b>{{ $form->is_active ? 'Aktif' : 'Nonaktif' }}</b></div>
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
                        <div><small>Jenis Kuesioner</small><b>{{ $form->assessmentSession?->questionnaireType?->name ?: 'Template master' }}</b></div>
                        <div><small>Level Kuesioner</small><b>{{ $form->assessmentSession?->questionnaireLevel?->name ?: '—' }}</b></div>
                        <div><small>Program</small><b>{{ $form->assessmentSession?->name ?: 'Belum ditautkan' }}</b></div>
                    </div>
                    @foreach($sections as $si=>$section)
                        <section class="kv-sec">
                            <div class="kv-sec-head">
                                <h2>{{ $si+1 }}. {{ $section['title'] }}</h2>
                                @if($section['description'])
                                    <div class="kv-section-description">{!! \App\Services\SurveyFormBuilder::cleanRichText((string) $section['description']) !!}</div>
                                @endif
                            </div>
                            @foreach($section['questions'] as $qi=>$q)
                                <div class="kv-q">
                                    <div>
                                        <h3>{{ $qi+1 }}. {!! \App\Services\SurveyFormBuilder::cleanRichText((string) $q['label']) !!}</h3>
                                        @if($q['help_text'])<p>{!! \App\Services\SurveyFormBuilder::cleanRichText((string) $q['help_text']) !!}</p>@endif
                                        @if(!empty($q['options']))
                                            <div class="kv-options">@foreach($q['options'] as $option)<span class="kv-option">{{ $option['label'] }}</span>@endforeach</div>
                                        @endif
                                    </div>
                                    <span class="kv-type">{{ str_replace('_',' ',ucwords($q['type'])) }} · {{ $q['is_required'] ? 'Wajib' : 'Opsional' }}</span>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </section>

            @include('filament.resources.survey-forms.partials.version-history-panel', ['versionHistory' => $versionHistory ?? []])
            @if($activityLogs->isNotEmpty())
                <section class="mt-6 space-y-3">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Riwayat aktivitas audit</h2>
                            <p class="text-sm text-gray-600 dark:text-gray-300">Perubahan template, draf, dan publikasi terbaru.</p>
                        </div>
                        <a class="text-sm font-medium text-primary-600" href="{{ \App\Filament\Resources\SurveyFormActivityLogs\SurveyFormActivityLogResource::getUrl('index') }}">Buka semua riwayat</a>
                    </div>
                    @foreach($activityLogs as $activityLog)
                        @include('filament.resources.survey-forms.partials.activity-log-entry', ['activityLog' => $activityLog])
                    @endforeach
                </section>
            @endif
        </main>

        <aside class="kv-side">
            <section class="kv-card">
                <div class="kv-body">
                    <div class="kv-stat"><strong>{{ collect($sections)->sum(fn($s)=>count($s['questions']??[])) }}</strong><span>Total pertanyaan</span></div>
                    <div class="kv-stat"><strong>{{ count($sections) }}</strong><span>Bagian</span></div>
                    <div class="kv-stat"><strong>{{ count($versionHistory ?? []) }}</strong><span>Total versi riwayat</span></div>
                    <a class="fi-btn fi-btn-size-md" href="{{ \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('edit',['record'=>$form]) }}">Ubah template</a>
                    <a class="fi-btn fi-btn-size-md" href="{{ \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('index') }}">Kembali ke daftar</a>
                </div>
            </section>
        </aside>
    </div>
</div>
</x-filament-panels::page>
