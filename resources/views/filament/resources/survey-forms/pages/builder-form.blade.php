@php
    $isEdit = $mode === 'edit';
    $action = $isEdit ? route('admin.survey-forms.update', ['surveyForm' => $form]) : route('admin.survey-forms.store');
    $initial = old('sections') ? json_decode(old('sections'), true) : $initialSections;
    if (! is_array($initial) || count($initial) === 0) $initial = $initialSections;
@endphp

<style>
    .kuk-builder{--kb-bg:var(--fi-bg, #f8fafc);--kb-card:var(--fi-bg, #fff);--kb-line:color-mix(in srgb,var(--fi-border,#e5e7eb) 90%,transparent);--kb-muted:var(--fi-text-muted-color,#64748b);--kb-text:var(--fi-text-color,#0f172a);--kb-primary:var(--fi-primary-color,#2563eb);--kb-soft:color-mix(in srgb,var(--kb-primary) 7%,var(--kb-card));}
    .dark .kuk-builder{--kb-bg:#0b0f17;--kb-card:#111827;--kb-line:#263244;--kb-text:#f8fafc;--kb-muted:#94a3b8;}
    .kuk-builder{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:18px;padding-bottom:90px}
    .kb-card{background:var(--kb-card);border:1px solid var(--kb-line);border-radius:16px;box-shadow:0 8px 30px rgba(15,23,42,.045);overflow:hidden}
    .kb-head{padding:22px 24px;border-bottom:1px solid var(--kb-line);display:flex;align-items:center;justify-content:space-between;gap:16px}.kb-head h2{margin:0;font-size:16px;font-weight:750;color:var(--kb-text)}.kb-head p{margin:5px 0 0;color:var(--kb-muted);font-size:12px}
    .kb-body{padding:22px 24px}.kb-grid{display:grid;grid-template-columns:1.4fr .8fr;gap:15px}.kb-grid .full{grid-column:1/-1}
    .kb-field label{display:block;font-size:12px;font-weight:700;color:var(--kb-text);margin-bottom:7px}.kb-input,.kb-select,.kb-textarea{width:100%;border:1px solid var(--kb-line);border-radius:10px;background:var(--kb-card);color:var(--kb-text);padding:10px 12px;font-size:13px;outline:none}.kb-input:focus,.kb-select:focus,.kb-textarea:focus{border-color:var(--kb-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--kb-primary) 13%,transparent)}.kb-textarea{min-height:82px;resize:vertical}.kb-help{font-size:11px;color:var(--kb-muted);margin-top:6px}
    .kb-builder-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.kb-title{font-size:18px;font-weight:800;color:var(--kb-text)}.kb-sub{font-size:12px;color:var(--kb-muted);margin-top:3px}
    .kb-section{border:1px solid var(--kb-line);border-radius:14px;margin-bottom:14px;background:color-mix(in srgb,var(--kb-card) 98%,var(--kb-primary));overflow:hidden}.kb-section-head{padding:15px 16px;background:var(--kb-soft);border-bottom:1px solid var(--kb-line);display:flex;align-items:center;gap:10px}.kb-section-head input{font-weight:800;font-size:14px;flex:1;background:transparent;border:0;color:var(--kb-text);outline:0}.kb-section-head textarea{flex:1;background:transparent;border:0;color:var(--kb-muted);outline:0;resize:none;font-size:11px}.kb-section-tools{display:flex;gap:5px}.kb-icon{width:31px;height:31px;border:1px solid var(--kb-line);background:var(--kb-card);color:var(--kb-muted);border-radius:8px;cursor:pointer}.kb-icon:hover{color:var(--kb-text);border-color:color-mix(in srgb,var(--kb-primary) 45%,var(--kb-line))}.kb-question{margin:14px;border:1px solid var(--kb-line);border-radius:13px;background:var(--kb-card);padding:16px;box-shadow:0 4px 16px rgba(15,23,42,.025)}.kb-qrow{display:grid;grid-template-columns:minmax(0,1fr) 180px;gap:12px}.kb-qtools{display:flex;align-items:center;justify-content:space-between;margin-top:12px;padding-top:11px;border-top:1px solid var(--kb-line)}.kb-switch{display:flex;align-items:center;gap:8px;font-size:11px;color:var(--kb-muted)}.kb-switch input{accent-color:var(--kb-primary)}
    .kb-options{margin-top:12px;padding:12px;border-radius:10px;background:color-mix(in srgb,var(--kb-primary) 4%,var(--kb-card));border:1px dashed var(--kb-line)}.kb-option{display:flex;gap:7px;margin-bottom:7px}.kb-option input{flex:1}.kb-add{border:0;background:transparent;color:var(--kb-primary);font-size:11px;font-weight:750;cursor:pointer}.kb-empty{padding:24px;text-align:center;color:var(--kb-muted);font-size:12px}.kb-addrow{display:flex;gap:8px;padding:0 14px 14px}.kb-btn{border:1px solid var(--kb-line);background:var(--kb-card);color:var(--kb-text);padding:9px 12px;border-radius:9px;font-size:11px;font-weight:750;cursor:pointer}.kb-btn-primary{background:var(--kb-primary);color:#fff;border-color:transparent}.kb-btn-soft{background:var(--kb-soft);color:var(--kb-primary);border-color:color-mix(in srgb,var(--kb-primary) 20%,var(--kb-line))}.kb-sticky{position:fixed;z-index:40;bottom:0;left:var(--fi-sidebar-width,0px);right:0;background:color-mix(in srgb,var(--kb-card) 92%,transparent);backdrop-filter:blur(14px);border-top:1px solid var(--kb-line);padding:10px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px}.kb-sticky .meta{font-size:11px;color:var(--kb-muted)}.kb-actions{display:flex;gap:8px}
    .kb-side{position:sticky;top:20px;align-self:start}.kb-outline{padding:14px}.kb-outline-item{display:flex;gap:8px;padding:9px;border-radius:9px;color:var(--kb-muted);font-size:11px}.kb-outline-item:hover{background:var(--kb-soft);color:var(--kb-text)}.kb-num{width:21px;height:21px;border-radius:6px;background:var(--kb-soft);display:grid;place-items:center;font-size:10px;flex:0 0 auto}.kb-tip{margin:14px;padding:12px;border-radius:10px;background:var(--kb-soft);font-size:11px;line-height:1.55;color:var(--kb-muted)}.kb-error{margin-bottom:14px;border:1px solid #ef444455;background:#ef44440d;color:#dc2626;padding:12px 14px;border-radius:12px;font-size:12px}.kb-chip{display:inline-flex;padding:5px 8px;border-radius:999px;background:var(--kb-soft);color:var(--kb-primary);font-size:10px;font-weight:750}
    @media(max-width:1050px){.kuk-builder{grid-template-columns:1fr}.kb-side{position:static}.kb-grid{grid-template-columns:1fr}.kb-grid .full{grid-column:auto}.kb-sticky{left:0}}
    @media(max-width:650px){.kb-body{padding:16px}.kb-head{padding:17px}.kb-qrow{grid-template-columns:1fr}.kb-sticky{padding:10px 12px}.kb-sticky .meta{display:none}.kb-actions{margin-left:auto}.kb-section-head{align-items:flex-start}.kb-section-tools{flex:0 0 auto}}
</style>

<div class="kuk-builder" id="kukBuilder">
    <div>
        @if ($errors->any())
            <div class="kb-error"><strong>Belum bisa disimpan.</strong><ul style="margin:5px 0 0 18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <section class="kb-card">
            <div class="kb-head"><div><h2>{{ $isEdit ? 'Pengaturan template' : 'Informasi template' }}</h2><p>Identitas template dan konteks penggunaannya.</p></div><span class="kb-chip">{{ $isEdit ? 'Mode ubah' : 'Draf baru' }}</span></div>
            <div class="kb-body">
                <div class="kb-grid">
                    <div class="kb-field"><label>Nama template <b style="color:#ef4444">*</b></label><input class="kb-input" id="kbName" name="name" form="kbForm" value="{{ old('name', $form?->name) }}" placeholder="Contoh: Kuesioner Pelaksana Ujian Daerah" required></div>
                    <div class="kb-field"><label>Diisi oleh <b style="color:#ef4444">*</b></label><select class="kb-select" id="kbAudience" name="audience" form="kbForm" required><option value="pelaksana" @selected(old('audience',$form?->audience)==='pelaksana')>Pelaksana</option><option value="pengawas" @selected(old('audience',$form?->audience)==='pengawas')>Pengawas</option><option value="peserta" @selected(old('audience',$form?->audience)==='peserta')>Peserta</option></select></div>
                    <div class="kb-field full"><label>Program Ujian <span class="kb-help" style="display:inline">opsional · kosongkan jika template master</span></label><select class="kb-select" name="assessment_session_id" form="kbForm"><option value="">Template master — tidak terikat program</option>@foreach($programs as $program)<option value="{{ $program['id'] }}" @selected((string)old('assessment_session_id',$form?->assessment_session_id)===(string)$program['id'])>{{ $program['name'] }} · {{ $program['code'] }}{{ $program['type'] ? ' · '.$program['type'] : '' }}{{ $program['level'] ? ' · '.$program['level'] : '' }}</option>@endforeach</select></div>
                    <div class="kb-field full"><label>Deskripsi</label><textarea class="kb-textarea" name="description" form="kbForm" placeholder="Tujuan, konteks, atau catatan internal template.">{{ old('description',$form?->description) }}</textarea></div>
                </div>
            </div>
        </section>

        <section class="kb-card" style="margin-top:16px">
            <div class="kb-body">
                <div class="kb-builder-top"><div><div class="kb-title">Pembuat pertanyaan</div><div class="kb-sub">Susun bagian dan pertanyaan tanpa schema Form Filament.</div></div><button class="kb-btn kb-btn-primary" type="button" onclick="kbAddSection()">＋ Tambah bagian</button></div>
                <div id="kbSections"></div>
            </div>
        </section>
    </div>

    <aside class="kb-side">
        <div class="kb-card"><div class="kb-head"><div><h2>Struktur</h2><p>Ringkasan isi template.</p></div></div><div class="kb-outline" id="kbOutline"></div><div class="kb-tip">Gunakan bagian untuk memisahkan konteks seperti <b>Identitas</b>, <b>Penilaian Pengawas</b>, dan <b>Masukan</b>. Informasi yang sudah tersedia dari Program Ujian tidak perlu ditanyakan ulang.</div></div>
    </aside>
</div>

<form id="kbForm" method="POST" action="{{ $action }}">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="sections" id="kbSectionsInput">
</form>

<div class="kb-sticky"><div class="meta"><span id="kbCount">0 pertanyaan</span> · Perubahan disimpan sebagai versi draf.</div><div class="kb-actions"><a class="kb-btn" href="{{ $isEdit ? \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('view',['record'=>$form]) : \App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('index') }}">Batal</a><button class="kb-btn kb-btn-primary" type="submit" form="kbForm">{{ $isEdit ? 'Simpan perubahan' : 'Simpan template' }}</button></div></div>

<script>
(() => {
    const initial = @json($initial);
    const el = id => document.getElementById(id);
    let state = structuredClone(initial || []);
    const types = [['text','Jawaban singkat'],['textarea','Paragraf'],['radio','Pilihan ganda'],['checkbox','Kotak centang'],['select','Dropdown'],['linear_scale','Skala linear'],['rating','Rating'],['multiple_grid','Pilihan ganda grid'],['checkbox_grid','Kotak centang grid'],['date','Tanggal'],['time','Waktu'],['number','Angka'],['file','Upload file']];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const defQ = () => ({label:'',type:'text',help_text:'',is_required:false,options:[{label:''},{label:''}],config:{placeholder:'',scale_min:1,scale_max:5,min_label:'',max_label:'',rating_max:5,grid_rows_text:'',grid_columns_text:'',file_kind:'any',max_file_size:5,image:'',video_url:''}});
    const defS = () => ({title:'Bagian baru',description:'',questions:[defQ()]});
    function render(){
        el('kbSections').innerHTML = state.map((s,si) => `<div class="kb-section"><div class="kb-section-head"><div style="flex:1"><input value="${esc(s.title)}" oninput="kbSet(${si},'title',this.value)" placeholder="Nama bagian"><textarea rows="1" oninput="kbSet(${si},'description',this.value)" placeholder="Deskripsi bagian">${esc(s.description||'')}</textarea></div><div class="kb-section-tools"><button class="kb-icon" type="button" onclick="kbMoveS(${si},-1)">↑</button><button class="kb-icon" type="button" onclick="kbMoveS(${si},1)">↓</button><button class="kb-icon" type="button" onclick="kbDupS(${si})">⧉</button><button class="kb-icon" type="button" onclick="kbDelS(${si})">×</button></div></div>${(s.questions||[]).map((q,qi)=>questionHtml(q,si,qi)).join('')}<div class="kb-addrow"><button class="kb-btn kb-btn-soft" type="button" onclick="kbAddQ(${si})">＋ Pertanyaan</button></div></div>`).join('');
        el('kbOutline').innerHTML = state.length ? state.map((s,si)=>`<div class="kb-outline-item"><span class="kb-num">${si+1}</span><div><b style="color:inherit">${esc(s.title||'Bagian baru')}</b><div>${(s.questions||[]).length} pertanyaan</div></div></div>`).join('') : '<div class="kb-empty">Belum ada bagian.</div>';
        el('kbCount').textContent = state.reduce((n,s)=>n+(s.questions||[]).length,0)+' pertanyaan';
        el('kbSectionsInput').value = JSON.stringify(state);
    }
    function questionHtml(q,si,qi){
        const choice = ['radio','checkbox','select'].includes(q.type), grid=['multiple_grid','checkbox_grid'].includes(q.type);
        let extra='';
        if(choice) extra=`<div class="kb-options">${(q.options||[]).map((o,oi)=>`<div class="kb-option"><input class="kb-input" value="${esc(o.label)}" oninput="kbSetO(${si},${qi},${oi},this.value)" placeholder="Pilihan ${oi+1}"><button class="kb-icon" type="button" onclick="kbDelO(${si},${qi},${oi})">×</button></div>`).join('')}<button class="kb-add" type="button" onclick="kbAddO(${si},${qi})">＋ Tambah pilihan</button></div>`;
        if(q.type==='linear_scale') extra=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Minimum</label><input class="kb-input" type="number" value="${q.config?.scale_min??1}" oninput="kbCfg(${si},${qi},'scale_min',this.value)"></div><div class="kb-field"><label>Maksimum</label><input class="kb-input" type="number" value="${q.config?.scale_max??5}" oninput="kbCfg(${si},${qi},'scale_max',this.value)"></div><div class="kb-field"><label>Label minimum</label><input class="kb-input" value="${esc(q.config?.min_label||'')}" oninput="kbCfg(${si},${qi},'min_label',this.value)"></div><div class="kb-field"><label>Label maksimum</label><input class="kb-input" value="${esc(q.config?.max_label||'')}" oninput="kbCfg(${si},${qi},'max_label',this.value)"></div></div></div>`;
        if(q.type==='rating') extra=`<div class="kb-options"><div class="kb-field"><label>Maksimum rating</label><select class="kb-select" onchange="kbCfg(${si},${qi},'rating_max',this.value)">${[3,4,5,6,7,8,9,10].map(n=>`<option value="${n}" ${Number(q.config?.rating_max||5)===n?'selected':''}>${n}</option>`).join('')}</select></div></div>`;
        if(grid) extra=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Baris grid</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_rows_text',this.value)" placeholder="Baris 1\nBaris 2">${esc(q.config?.grid_rows_text||'')}</textarea></div><div class="kb-field"><label>Kolom grid</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_columns_text',this.value)" placeholder="Kolom 1\nKolom 2">${esc(q.config?.grid_columns_text||'')}</textarea></div></div></div>`;
        if(q.type==='file') extra=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Jenis file</label><select class="kb-select" onchange="kbCfg(${si},${qi},'file_kind',this.value)"><option value="any">Semua</option><option value="image" ${q.config?.file_kind==='image'?'selected':''}>Gambar</option><option value="document" ${q.config?.file_kind==='document'?'selected':''}>Dokumen</option></select></div><div class="kb-field"><label>Maks. ukuran (MB)</label><input class="kb-input" type="number" value="${q.config?.max_file_size??5}" oninput="kbCfg(${si},${qi},'max_file_size',this.value)"></div></div></div>`;
        return `<div class="kb-question"><div class="kb-qrow"><div class="kb-field"><label>Pertanyaan ${qi+1}</label><input class="kb-input" value="${esc(q.label)}" oninput="kbSetQ(${si},${qi},'label',this.value)" placeholder="Tulis pertanyaan..."><input class="kb-input" style="margin-top:8px" value="${esc(q.help_text||'')}" oninput="kbSetQ(${si},${qi},'help_text',this.value)" placeholder="Keterangan tambahan (opsional)"></div><div class="kb-field"><label>Tipe jawaban</label><select class="kb-select" onchange="kbSetQ(${si},${qi},'type',this.value)">${types.map(t=>`<option value="${t[0]}" ${q.type===t[0]?'selected':''}>${t[1]}</option>`).join('')}</select></div></div>${extra}<div class="kb-qtools"><label class="kb-switch"><input type="checkbox" ${q.is_required?'checked':''} onchange="kbSetQ(${si},${qi},'is_required',this.checked)"> Wajib diisi</label><div style="display:flex;gap:5px"><button class="kb-icon" type="button" onclick="kbMoveQ(${si},${qi},-1)">↑</button><button class="kb-icon" type="button" onclick="kbMoveQ(${si},${qi},1)">↓</button><button class="kb-icon" type="button" onclick="kbDupQ(${si},${qi})">⧉</button><button class="kb-icon" type="button" onclick="kbDelQ(${si},${qi})">×</button></div></div></div>`;
    }
    window.kbSet=(i,k,v)=>{state[i][k]=v;render()}; window.kbSetQ=(si,qi,k,v)=>{state[si].questions[qi][k]=v; if(k==='type'){state[si].questions[qi].options=state[si].questions[qi].options||[{label:''},{label:''}]} render()}; window.kbCfg=(si,qi,k,v)=>{state[si].questions[qi].config=state[si].questions[qi].config||{};state[si].questions[qi].config[k]=v;render()}; window.kbSetO=(si,qi,oi,v)=>{state[si].questions[qi].options[oi].label=v;render()};
    window.kbAddSection=()=>{state.push(defS());render()}; window.kbDelS=i=>{if(state.length>1)state.splice(i,1);else state=[];render()}; window.kbDupS=i=>{state.splice(i+1,0,structuredClone(state[i]));render()}; window.kbMoveS=(i,d)=>{const j=i+d;if(j<0||j>=state.length)return;[state[i],state[j]]=[state[j],state[i]];render()};
    window.kbAddQ=si=>{state[si].questions.push(defQ());render()}; window.kbDelQ=(si,qi)=>{state[si].questions.splice(qi,1);render()}; window.kbDupQ=(si,qi)=>{state[si].questions.splice(qi+1,0,structuredClone(state[si].questions[qi]));render()}; window.kbMoveQ=(si,qi,d)=>{const a=state[si].questions,j=qi+d;if(j<0||j>=a.length)return;[a[qi],a[j]]=[a[j],a[qi]];render()}; window.kbAddO=(si,qi)=>{state[si].questions[qi].options.push({label:''});render()}; window.kbDelO=(si,qi,oi)=>{state[si].questions[qi].options.splice(oi,1);render()};
    el('kbForm').addEventListener('submit',e=>{el('kbSectionsInput').value=JSON.stringify(state);});
    render();
})();
</script>
