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
    /* Keadaan tampilan memakai objek aslinya sebagai penanda, jadi tidak ikut tersimpan dan tetap benar saat urutan berubah. */
    let openQuestion = null, undoState = null, savedState = '', isSubmitting = false, isSettingsDirty = @json($errors->any());
    const openDescriptions = new WeakSet();
    /* Pengaturan lanjutan dibuka satu per satu lewat ikon di kanan, dan tetap terbuka saat pindah pertanyaan. */
    let openPanel = null;
    /* Pratinjau bisa disematkan di kolom kanan bila layarnya cukup lebar. Pilihan ini diingat di browser. */
    const pinKey = 'kuk-builder-preview-pinned', pinScreen = window.matchMedia('(min-width: 1200px)');
    let isPinWanted = false;
    try { isPinWanted = localStorage.getItem(pinKey) === '1'; } catch { /* Penyimpanan browser diblokir. */ }
    const isPinned = () => isPinWanted && pinScreen.matches;
    const icon = paths => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
    const icons = {
        up: icon('<path d="M12 19V5m-6 6 6-6 6 6"/>'), down: icon('<path d="M12 5v14m6-6-6 6-6-6"/>'),
        copy: icon('<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>'),
        trash: icon('<path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>'), chevron: icon('<path d="m6 9 6 6 6-6"/>'),
        expand: icon('<path d="M14 4h6v6m0-6-7 7M10 20H4v-6m0 6 7-7"/>'),
        pin: icon('<path d="M9 3h6l-1 7 4 4H6l4-4-1-7Zm3 11v7"/>'),
        grip: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>',
        close: icon('<path d="m6 6 12 12M18 6 6 18"/>'),
        hint: icon('<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8.5v.01"/>'),
        rule: icon('<path d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>'),
        follow: icon('<path d="M5 4v7a4 4 0 0 0 4 4h10m-4-4 4 4-4 4"/>'),
        show: icon('<path d="M6 3v12m0 0a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm12-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm0 0a9 9 0 0 1-9 9"/>'),
        cluster: icon('<path d="M5 20V10m7 10V4m7 16v-7"/>'),
        preview: icon('<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>'),
    };
    const tool = (name, label, action, isDisabled = false) => `<button class="kb-icon ${name === 'trash' ? 'is-danger' : ''}" type="button" onclick="${action}" title="${label}" aria-label="${label}" ${isDisabled ? 'disabled' : ''}>${icons[name]}</button>`;
    const plain = html => new DOMParser().parseFromString(String(html ?? '').replace(/<\/(p|li|div)>|<br\s*\/?>/gi, ' '), 'text/html').body.textContent.replace(/\s+/g, ' ').trim();
    const typeLabel = type => types.find(t => t[0] === type)?.[1] || 'Jawaban';
    const isChoice = q => ['radio', 'checkbox', 'select'].includes(q.type);
    const allQuestions = () => state.flatMap(s => s.questions || []);
    const fold = text => String(text ?? '').trim().toLowerCase();
    const sourceOf = q => q.config?.show_if_question ? allQuestions().find(item => item !== q && item.code === q.config.show_if_question) : null;
    const isNumeric = value => String(value ?? '').trim() !== '' && Number.isFinite(Number(value));
    /* Kunci batas bawah dan atas sesuai jenis jawaban (App\Support\AnswerRule). */
    const boundKeys = q => q.type === 'number' ? ['number_min', 'number_max'] : (q.type === 'textarea' || (q.type === 'text' && q.config?.answer_format !== 'email') ? ['min_length', 'max_length'] : null);
    function problemOf(q) {
        if (plain(q.label) === '') return 'Belum ada teks pertanyaan';
        if (isChoice(q) && !(q.options || []).some(o => String(o.label || '').trim())) return 'Belum ada pilihan jawaban';
        const [min, max] = (boundKeys(q) || []).map(key => q.config?.[key]);
        if (isNumeric(min) && isNumeric(max) && Number(max) < Number(min)) return 'Batas maksimal lebih kecil dari batas minimal';
        const source = sourceOf(q);
        if (source && !(['radio', 'select'].includes(source.type) && (source.options || []).some(o => fold(o.label) !== '' && fold(o.label) === fold(q.config.show_if_answer)))) return 'Syarat tampil belum lengkap';
        return null;
    }
    const types = [['text','Jawaban singkat'],['textarea','Paragraf'],['radio','Pilihan ganda'],['checkbox','Kotak centang'],['select','Dropdown'],['linear_scale','Skala linear'],['rating','Rating'],['multiple_grid','Pilihan ganda grid'],['checkbox_grid','Kotak centang grid'],['date','Tanggal'],['time','Waktu'],['number','Angka'],['file','Upload file']];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const defQ = () => ({label:'',type:'text',help_text:'',is_required:false,cluster_id:null,options:[{label:''},{label:''}],config:{placeholder:'',scale_min:1,scale_max:5,min_label:'',max_label:'',rating_max:5,grid_rows_text:'',grid_columns_text:'',file_kind:'any',max_file_size:5,image:'',video_url:''}});
    const defS = () => ({title:'Bagian baru',description:'',questions:[defQ()]});
    function sectionHtml(s, si) {
        const id = `kbs-${si}`, questions = s.questions || [];
        const description = openDescriptions.has(s)
            ? `<div class="kb-rich-wrap">${richToolbar(id)}<div id="${id}" class="kb-rich-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Petunjuk bagian ${si + 1}" data-placeholder="Jelaskan apa yang perlu diperhatikan pengisi di bagian ini." oninput="kbSetSectionRich(${si},this)">${safeRich(s.description || '')}</div></div>`
            : (plain(s.description) ? `<div class="kb-section-desc">${safeRich(s.description)}</div>` : '')
                + `<button class="kb-add" type="button" onclick="kbEditDescription(${si})">${plain(s.description) ? 'Ubah petunjuk bagian' : '+ Petunjuk bagian'}</button>`;

        return `<section class="kb-section" id="kbSection-${si}" aria-label="Bagian ${si + 1}">
            <div class="kb-section-head">
                <div class="kb-section-bar"><span>Bagian ${si + 1} · ${questions.length} pertanyaan</span><div class="kb-tools">${tool('up', 'Pindah bagian ke atas', `kbMoveS(${si},-1)`, si === 0)}${tool('down', 'Pindah bagian ke bawah', `kbMoveS(${si},1)`, si === state.length - 1)}${tool('copy', 'Duplikasi bagian', `kbDupS(${si})`)}${tool('trash', 'Hapus bagian', `kbDelS(${si})`)}</div></div>
                <input class="kb-section-title-input" id="kbTitle-${si}" value="${esc(s.title)}" oninput="kbSet(${si},'title',this.value)" placeholder="Judul bagian" aria-label="Judul bagian ${si + 1}">
                ${description}
            </div>
            ${questions.map((q, qi) => questionHtml(q, si, qi)).join('')}
            <div class="kb-addrow"><button class="kb-btn" type="button" onclick="kbAddQ(${si})">+ Tambah pertanyaan</button></div>
        </section>`;
    }
    function render(enteringPanel=null){
        clearNotice();
        const focusedId = document.activeElement?.id;
        renderPinned();
        el('kbSections').innerHTML = state.map(sectionHtml).join('') || '<div class="kb-card kb-empty">Belum ada bagian. Tambahkan satu untuk mulai menulis pertanyaan.</div>';
        if (focusedId && document.activeElement?.id !== focusedId) el(focusedId)?.focus({ preventScroll: true });
        if(enteringPanel) el('kbPanelBox')?.classList.add('is-entering');
        showPreview();
        refreshOutline();
        syncState();
        refreshClusterSummary();
    }
    /* Membuka satu pertanyaan menutup yang lain, jadi posisi yang diklik ditahan agar layar tidak melompat. */
    function renderAt(id, focusId = null) {
        const before = el(id)?.getBoundingClientRect().top;
        render();
        const target = el(id);
        if (!target) return;
        if (before !== undefined) window.scrollBy(0, target.getBoundingClientRect().top - before);
        else target.scrollIntoView({ block: 'center' });
        el(focusId || id)?.focus({ preventScroll: true });
    }
    const rowId = (si, qi) => `kbRow-${si}-${qi}`;
    function openAt(si, qi) {
        openQuestion = state[si].questions[qi];
        renderAt(rowId(si, qi), plain(openQuestion.label) ? null : `kbq-${si}-${qi}`);
    }
    function clearNotice(){undoState=null;el('kbNotice').hidden=true;}
    function notify(message, before = null){undoState=before;const box=el('kbNotice');box.hidden=false;box.firstElementChild.textContent=message;box.querySelector('button').hidden=before===null;}
    const snapshot = () => state.map(s => ({ ...s, questions: [...(s.questions || [])] }));
    window.kbUndo=()=>{if(!undoState)return;state=undoState;render();};
    window.kbToggleQ=(si,qi)=>{if(openQuestion===state[si].questions[qi]){openQuestion=null;renderAt(rowId(si,qi));}else openAt(si,qi);};
    window.kbEditDescription=si=>{openDescriptions.add(state[si]);render();el(`kbs-${si}`)?.focus();};
    window.kbPanel=(si,qi,name)=>{openPanel=openPanel===name?null:name;render(openPanel);el(openPanel?'kbPanelBox':`kbTab-${name}`)?.focus({preventScroll:true});if(openPanel)el('kbPanelBox')?.scrollIntoView({block:'nearest'});};
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&openPanel&&event.target.closest?.('#kbPanelBox'))kbPanel(0,0,openPanel);});

    /* Kluster laporan: skema dipilih di pengaturan template, kluster dipilih per pertanyaan. */
    const clusterSchemes = @json($clusterSchemes);
    const scoringLabels = @json(\App\Models\SurveyCluster::SCORING_LABELS);
    const expectedLabels = @json(\App\Models\SurveyCluster::EXPECTED_LABELS);
    const clusterKeys = ['cluster_item','cluster_order','cluster_scoring','cluster_expected','cluster_label'];
    const currentScheme = () => clusterSchemes.find(s => String(s.id) === String(el('kbScheme')?.value || ''));
    const defaultScoring = type => ['radio','checkbox','select'].includes(type) ? 'yes_no' : 'scale';
    function clusterHtml(q,si,qi){
        const scheme=currentScheme();
        if(!scheme) return '<p class="kb-type-help">Pilih kelompok kluster di Pengaturan template dulu.</p>';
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
        const warning=(cid && !known)?'<div class="kb-type-help" style="color:var(--kb-warn)">Kluster sebelumnya tidak ada di skema terpilih dan akan dikosongkan saat disimpan.</div>':'';
        const hint=suggestion?`<div class="kb-type-help">Saran: <b>${esc(suggestion.cluster_name)}</b>${suggestion.config?.cluster_item?' · butir '+esc(suggestion.config.cluster_item):''} <button class="kb-add" type="button" onclick="kbUseSuggestion(${si},${qi})">Pakai saran</button></div>`:'';
        return `${hint}${field('Kluster',`<select class="kb-select" onchange="kbSetCluster(${si},${qi},this.value)"><option value="">Tanpa kluster</option>${scheme.clusters.map(c=>`<option value="${c.id}" ${String(c.id)===cid?'selected':''}>${esc(c.name)}</option>`).join('')}</select>`)}${details}${warning}`;
    }
    function refreshClusterSummary(){
        const summary=el('kbClusterSummary'), button=el('kbUseAllSuggestions');
        if(!summary||!button) return;
        const scheme=currentScheme();
        const questions=state.flatMap(s=>s.questions||[]);
        if(!scheme){summary.textContent='';button.hidden=true;return;}
        const known=new Set(scheme.clusters.map(c=>String(c.id)));
        const unclustered=questions.filter(q=>!q.cluster_id||!known.has(String(q.cluster_id))).length;
        const suggestions=questions.filter(q=>!q.cluster_id&&q.suggested_cluster).length;
        summary.textContent=unclustered===0?'Semua pertanyaan sudah masuk kluster.':`${unclustered} pertanyaan belum masuk kluster, jadi tidak ikut dihitung di nilai kluster laporan.${suggestions?` ${suggestions} punya saran otomatis.`:''}`;
        button.hidden=!suggestions;
    }
    const applySuggestion=q=>{if(!q.suggested_cluster)return;q.cluster_id=q.suggested_cluster.cluster_id;q.config=Object.assign({},q.config||{},q.suggested_cluster.config||{});delete q.suggested_cluster;};
    window.kbSetCluster=(si,qi,v)=>{const q=state[si].questions[qi];q.cluster_id=v?Number(v):null;if(!v){q.config=q.config||{};clusterKeys.forEach(k=>delete q.config[k]);}render();};
    window.kbCfgRender=(si,qi,k,v)=>{const q=state[si].questions[qi];q.config=q.config||{};if(v===''){delete q.config[k];}else{q.config[k]=v;}render();};
    window.kbUseSuggestion=(si,qi)=>{applySuggestion(state[si].questions[qi]);render();};
    window.kbUseAllSuggestions=()=>{state.forEach(s=>(s.questions||[]).forEach(applySuggestion));render();};
    const usage = @json($usage);
    /* Pengaturan template: pilihan berupa kartu, dan dampaknya ke kegiatan langsung ditampilkan. */
    const savedSettings = @json($savedSettings), templateEditUrl = @json(\App\Filament\Resources\SurveyForms\SurveyFormResource::getUrl('edit', ['record' => '__ID__']));
    const pickedInput=name=>document.querySelector('#kbSettings input[name="'+name+'"]:checked'), picked=name=>pickedInput(name)?.value||'';
    const isForProgram=()=>picked('kb_scope')==='program', programValue=()=>isForProgram()?el('kbProgram').value:'';
    const tukInputs=()=>[...document.querySelectorAll('#kbTuk input')];
    const schemeFits=o=>o.dataset.audience===picked('audience')&&(!o.dataset.level||!picked('questionnaire_level_id')||isForProgram()||o.dataset.level===picked('questionnaire_level_id'));
    function filterSchemeOptions(){[...el('kbScheme').options].forEach(o=>{if(o.value)o.hidden=!schemeFits(o)&&o.value!==el('kbScheme').value;});}
    function syncScheme(){
        const select=el('kbScheme'),current=select.selectedOptions[0];
        if(current?.value?!schemeFits(current):select.dataset.touched!=='1'){
            const fits=[...select.options].filter(o=>o.value&&schemeFits(o));
            select.value=(fits.find(o=>o.dataset.level===picked('questionnaire_level_id'))||fits[0])?.value||'';
        }
        filterSchemeOptions();
    }
    /* Nama usulan dari pilihan di atas; dipakai otomatis selama nama template baru belum ditulis sendiri. */
    let isNameOwn=el('kbName').value.trim()!=='';
    function suggestedName(){
        const tuk=tukInputs(), checked=tuk.filter(input=>input.checked), audience=picked('audience')==='pelaksana'?'PUK':pickedInput('audience')?.dataset.label;
        const usageName=isForProgram()?el('kbProgram').selectedOptions[0]?.text.split(' · ')[0]:[pickedInput('questionnaire_level_id')?.dataset.label,checked.length&&checked.length<tuk.length?checked.map(input=>input.dataset.label).join(' dan '):''].filter(Boolean).join(' ');
        return ['Kuesioner',audience,usageName].filter(Boolean).join(' ').slice(0,255);
    }
    function syncName(isTyping=false){
        const name=suggestedName(), button=el('kbNameSuggestion');
        if(!isNameOwn&&!isTyping) el('kbName').value=name;
        button.hidden=el('kbName').value.trim()===name||(savedSettings!==null&&!isUsageChanged());
        button.textContent='Pakai nama “'+name+'”';
    }
    const usageKey=()=>JSON.stringify(isForProgram()?[picked('audience'),programValue()]:[picked('audience'),picked('questionnaire_level_id'),tukInputs().filter(input=>input.checked).map(input=>input.value)]);
    const isUsageChanged=()=>savedSettings!==null&&usageKey()!==JSON.stringify(savedSettings.usage);
    function showImpact(tone,title,lines=[],action=null){
        const box=el('kbImpact'), heading=document.createElement('b'), body=document.createElement('div');
        heading.textContent=title;
        body.append(heading,...lines.map(line=>{const p=document.createElement('p');p.append(...[line].flat());return p;}));
        if(action){const button=document.createElement('button');button.type='button';button.className='kb-add';button.textContent=action[0];button.addEventListener('click',action[1]);body.append(button);}
        box.dataset.tone=tone;
        box.replaceChildren(body);
    }
    const templateLinks=list=>list.flatMap((template,index)=>{const link=document.createElement('a');link.href=templateEditUrl.replace('__ID__',template.id);link.target='_blank';link.rel='noopener';link.textContent=template.name;return index?[', ',link]:[link];});
    function syncUsage(){
        const program=el('kbProgram'), boxes=tukInputs(), forProgram=isForProgram(), levelId=picked('questionnaire_level_id');
        el('kbUsage').hidden=forProgram;el('kbProgramBox').hidden=!forProgram;program.disabled=!forProgram;
        document.querySelectorAll('#kbUsage input').forEach(input=>{input.disabled=forProgram;});
        const tuk=boxes.filter(box=>box.checked).map(box=>box.value), level=usage.levels.find(item=>String(item.id)===levelId), audience=pickedInput('audience');
        boxes[0].setCustomValidity(!forProgram&&!tuk.length?'Pilih minimal satu jenis TUK.':'');
        const countFor=types=>usage.sessions.filter(row=>String(row.level_id)===levelId&&row.tuk.some(type=>types.includes(type))).reduce((sum,row)=>sum+row.total,0);
        boxes.forEach(box=>{const total=countFor([box.value]);box.parentElement.querySelector('small').textContent=total?total+' kegiatan':'';});
        const total=countFor(tuk), live=@json($publishedVersion !== null)&&isUsageChanged()?['Perubahan pengisi dan ujian langsung berlaku setelah disimpan, tanpa menunggu publikasi.']:[];
        const nonLevelOne=usage.levels.find(item=>item.code==='non_level_1');
        const others=forProgram?[]:usage.templates.filter(item=>item.audience===audience?.value&&String(item.level_id)===levelId&&item.tuk_types.some(type=>tuk.includes(type)));
        if(forProgram) program.value?showImpact('ok','Hanya dipakai di kegiatan ini',[program.selectedOptions[0].text,...live]):showImpact('bad','Pilih kegiatannya dulu');
        else if(!tuk.length) showImpact('bad','Pilih minimal satu jenis TUK');
        else if(level?.code!=='non_level_1'&&['asesor','tim_layanan'].includes(audience?.value)) showImpact('bad',audience.dataset.label+' hanya mengisi kuesioner Non Level 1',[],nonLevelOne?['Ganti ke '+nonLevelOne.name,()=>document.querySelector('#kbLevel input[value="'+nonLevelOne.id+'"]').click()]:null);
        else if(others.length) showImpact('warn','Sudah ada template untuk pilihan ini',[templateLinks(others),savedSettings?'Tiap kegiatan hanya memakai satu template. Bedakan jenis TUK-nya agar tidak tumpang tindih.':'Kalau hanya ingin mengganti pertanyaannya, ubah template itu saja.',...live]);
        else if(total) showImpact('ok','Berlaku untuk '+total+' kegiatan',live);
        else showImpact('info','Belum ada kegiatan yang cocok',['Template ini dipakai otomatis begitu kegiatannya ada.',...live]);
        const scheme=currentScheme(), tukText=tuk.length===boxes.length?'Semua jenis TUK':boxes.filter(box=>box.checked).map(box=>box.dataset.label).join(', ');
        if(savedSettings) el('kbSettingsSummary').textContent=[audience?.dataset.label,...(forProgram?['Khusus '+(program.selectedOptions[0]?.text.split(' · ')[0]||'satu kegiatan')]:[level?.name,tukText]),scheme?'Kluster: '+scheme.name:'Tanpa kluster'].filter(Boolean).join(' · ');
        el('kbSchemeWarning').hidden=!savedSettings?.scheme||el('kbScheme').value===savedSettings.scheme;
        syncName();
    }
    el('kbSettings').addEventListener('change',event=>{
        if(event.target===el('kbScheme')) event.target.dataset.touched='1';
        if(['audience','questionnaire_level_id','kb_scope','assessment_session_id'].includes(event.target.name)) syncScheme();
        syncUsage();
        if(event.target.name!=='tuk_types[]'&&!['kbName','kbDescription'].includes(event.target.id)) render();
    });
    el('kbName').addEventListener('input',event=>{isNameOwn=event.target.value.trim()!=='';syncName(true);});
    el('kbNameSuggestion').addEventListener('click',()=>{el('kbName').value=suggestedName();isNameOwn=savedSettings!==null;el('kbName').dispatchEvent(new Event('change',{bubbles:true}));isSettingsDirty=true;queuePreview();el('kbName').focus();});
    const programOptions=[...el('kbProgram').options];
    el('kbProgramSearch')?.addEventListener('input',event=>{
        event.stopPropagation();
        const select=el('kbProgram'), value=select.value, words=fold(event.target.value).split(/\s+/);
        const matches=programOptions.filter(option=>words.every(word=>fold(option.text).includes(word)));
        select.replaceChildren(...programOptions.filter(option=>matches.includes(option)||(value!==''&&option.value===value)));
        select.value=value;
        el('kbProgramCount').textContent=event.target.value.trim()===''?'':(matches.length?matches.length+' dari '+programOptions.length+' kegiatan':'Tidak ada kegiatan yang cocok.');
    });
    el('kbProgramSearch')?.addEventListener('change',event=>event.stopPropagation());
    el('kbProgramSearch')?.addEventListener('keydown',event=>{if(event.key==='Enter')event.preventDefault();});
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
    function richField(id,value,placeholder,handler,extraClass='',label=placeholder){
        return `<div class="kb-rich-wrap">${richToolbar(id)}<div id="${id}" class="kb-rich-editor ${extraClass}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="${esc(label)}" data-placeholder="${esc(placeholder)}" oninput="${handler}">${safeRich(value)}</div></div>`;
    }
    /* Soal acuan yang bisa dipilih: pilihan ganda atau dropdown yang letaknya sebelum soal ini. */
    function showHtml(q,si,qi){
        const all=allQuestions(), source=sourceOf(q);
        const sources=all.slice(0,all.indexOf(q)).filter(item=>['radio','select'].includes(item.type)&&plain(item.label));
        if(source&&!sources.includes(source)) sources.push(source);
        if(!sources.length) return '<p class="kb-type-help">Belum ada soal pilihan ganda atau dropdown sebelum soal ini yang bisa dijadikan syarat.</p>';
        const answer=source?field('Dijawab','<select class="kb-select" onchange="kbCfgRender('+si+','+qi+',\'show_if_answer\',this.value)"><option value="">Pilih jawaban</option>'+(source.options||[]).filter(o=>fold(o.label)).map(o=>'<option value="'+esc(o.label)+'" '+(fold(o.label)===fold(q.config.show_if_answer)?'selected':'')+'>'+esc(o.label)+'</option>').join('')+'</select>'):'';
        return field('Tampilkan soal ini','<select class="kb-select" onchange="kbSetSource('+si+','+qi+',this.value)"><option value="">Selalu</option>'+sources.map(item=>'<option value="'+all.indexOf(item)+'" '+(item===source?'selected':'')+'>Bila: '+(all.indexOf(item)+1)+'. '+esc(plain(item.label).slice(0,70))+'</option>').join('')+'</select>')+answer
            +'<p class="kb-type-help">Pengisi yang tidak memenuhi syarat tidak melihat soal ini, termasuk bila soalnya wajib.</p>';
    }
    window.kbSetSource=(si,qi,index)=>{
        const q=state[si].questions[qi], source=index===''?null:allQuestions()[Number(index)];
        q.config=q.config||{};
        delete q.config.show_if_question;delete q.config.show_if_answer;
        if(source){
            source.code=source.code||'Q-'+Array.from(crypto.getRandomValues(new Uint8Array(12)),n=>'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[n%32]).join('');
            q.config.show_if_question=source.code;
            q.config.show_if_answer=(source.options||[]).find(o=>fold(o.label))?.label||'';
        }
        render();
    };
    const formats=@json(\App\Support\AnswerRule::FORMATS);
    const presets={nik:['NIK · 16 digit',{answer_format:'digits',min_length:16,max_length:16}],phone:['Nomor HP',{answer_format:'digits',min_length:10,max_length:13}],email:['Email',{answer_format:'email'}]};
    window.kbPreset=(si,qi,name)=>{const config=state[si].questions[qi].config??={};['answer_format','min_length','max_length'].forEach(key=>delete config[key]);Object.assign(config,presets[name][1]);render();};
    const field=(label,input,extra='')=>'<label class="kb-field"><span class="kb-label">'+label+'</span>'+input+extra+'</label>';
    const defaults={text:'Ketik jawaban singkat di sini',textarea:'Tuliskan jawaban Anda secara lengkap...',number:'Masukkan angka'};
    function ruleHtml(q,si,qi){
        const cfg=q.config||{}, keys=boundKeys(q), input=(key,label,type)=>field(label,'<input class="kb-input" type="'+type+'" '+(q.type==='number'?'step="any"':'min="1"')+' value="'+esc(cfg[key]??'')+'" oninput="kbCfg('+si+','+qi+',\''+key+'\',this.value)" placeholder="'+(type==='number'?'Bebas':esc(defaults[q.type]))+'">');
        let html='';
        if(q.type==='text') html+='<div class="kb-presets"><span>Isi cepat</span>'+Object.entries(presets).map(([name,[label]])=>'<button class="kb-fact" type="button" onclick="kbPreset('+si+','+qi+',\''+name+'\')">'+label+'</button>').join('')+'</div>'
            +field('Yang boleh diketik','<select class="kb-select" id="kbFormat" onchange="kbCfgRender('+si+','+qi+',\'answer_format\',this.value)"><option value="">Bebas</option>'+Object.entries(formats).map(([value,label])=>'<option value="'+value+'" '+(cfg.answer_format===value?'selected':'')+'>'+label+'</option>').join('')+'</select>');
        if(keys){
            const unit=q.type==='number'?'Nilai':(q.type==='text'&&cfg.answer_format==='digits'?'Digit':'Karakter');
            html+='<div class="kb-pair">'+input(keys[0],unit+' minimal','number')+input(keys[1],unit+' maksimal','number')+'</div>';
        }
        if(q.type==='number') html+='<label class="kb-switch"><input type="checkbox" '+(cfg.number_integer?'checked':'')+' onchange="kbCfgRender('+si+','+qi+',\'number_integer\',this.checked||\'\')"> Hanya angka bulat, tanpa koma</label>';
        return html+input('placeholder','Contoh isi di kolom jawaban','text')+(q.type==='text'&&['digits','letters','alphanumeric'].includes(cfg.answer_format)?'<p class="kb-type-help">Karakter lain tidak akan muncul saat diketik maupun ditempel oleh pengisi.</p>':'');
    }
    /* Sama dengan kalimat yang dilihat pengisi (App\Support\AnswerRule::hint). */
    function ruleText(q){
        const cfg=q.config||{}, keys=boundKeys(q), format=q.type==='text'?cfg.answer_format:'';
        const value=key=>key&&isNumeric(cfg[key])&&(q.type==='number'||Number(cfg[key])>=1)?Number(cfg[key]):null, min=value(keys?.[0]), max=value(keys?.[1]);
        const unit=q.type==='number'?'':(format==='digits'?' digit':' karakter');
        const range=min!==null&&min===max?min+unit:(min!==null&&max!==null?min+' sampai '+max+unit:(min!==null?'minimal '+min+unit:(max!==null?'maksimal '+max+unit:'')));
        const text=[formats[format],q.type==='number'&&cfg.number_integer?'Angka bulat':'',range].filter(Boolean).join(', ');
        return text&&text[0].toUpperCase()+text.slice(1);
    }
    /* Catatan yang hanya muncul untuk jawaban tertentu (App\Support\ChoiceNote). */
    const isYesNo=q=>{const labels=(q.options||[]).map(o=>String(o.label||'').trim().toLowerCase()).filter(Boolean);return labels.length===2&&labels.includes('tidak')&&(labels.includes('iya')||labels.includes('ya'));};
    const noteQuestions=()=>state.flatMap(s=>s.questions||[]).filter(q=>['radio','select'].includes(q.type)&&q.config?.note_when);
    window.kbSetNoteRequired=(si,qi,required)=>{state[si].questions[qi].config.note_required=required;render();};
    window.kbSetAllNotesRequired=required=>{noteQuestions().forEach(q=>{q.config.note_required=required;});render();};
    function followHtml(q,si,qi){
        const noteWhen=q.config?.note_when||'', required=!!q.config?.note_required;
        const others=noteQuestions().filter(other=>other!==q&&!!other.config.note_required!==required).length;
        const cfg=q.config||{}, options=(q.options||[]).filter(o=>fold(o.label));
        const text=(key,label,placeholder)=>field(label,'<input class="kb-input" value="'+esc(cfg[key]||'')+'" maxlength="200" oninput="kbCfg('+si+','+qi+',\''+key+'\',this.value)" placeholder="'+placeholder+'">');
        const details=noteWhen?text('note_label','Pertanyaan lanjutan','Mohon tambahkan catatan')
            +field('Bentuk isian','<select class="kb-select" onchange="kbCfgRender('+si+','+qi+',\'note_input\',this.value)"><option value="">Paragraf</option><option value="short" '+(cfg.note_input==='short'?'selected':'')+'>Jawaban singkat</option></select>')
            +text('note_placeholder','Contoh isi','Ceritakan singkat apa yang terjadi…')
            +'<label class="kb-switch"><input type="checkbox" id="kbr-'+si+'-'+qi+'" '+(required?'checked':'')+' onchange="kbSetNoteRequired('+si+','+qi+',this.checked)"> Isian lanjutan wajib diisi</label>'
            +(others?'<button class="kb-add" type="button" onclick="kbSetAllNotesRequired('+required+')">Jadikan '+(required?'wajib':'opsional')+' juga di '+others+' soal lainnya</button>':''):'';
        return field('Munculkan isian bila jawabannya','<select class="kb-select" id="kbn-'+si+'-'+qi+'" onchange="kbCfgRender('+si+','+qi+',\'note_when\',this.value)"><option value="">Jangan munculkan</option>'+options.map(o=>'<option value="'+esc(o.label)+'" '+(o.label===noteWhen?'selected':'')+'>'+esc(o.label)+'</option>').join('')+'</select>')
            +(options.length?details:'<p class="kb-type-help">Isi dulu pilihan jawabannya.</p>');
    }
    const gripHtml=(si,qi)=>`<span class="kb-grip" title="Geser untuk memindahkan" onpointerdown="kbDragQ(event,${si},${qi})">${icons.grip}</span>`;
    const moveHtml=(si,qi)=>tool('up','Pindah pertanyaan ke atas',`kbMoveQ(${si},${qi},-1)`,si===0&&qi===0)+tool('down','Pindah pertanyaan ke bawah',`kbMoveQ(${si},${qi},1)`,si===state.length-1&&qi===state[si].questions.length-1);
    /* Syarat tampil baru bisa dipenuhi pengisi bila soal acuannya muncul lebih dulu. */
    const isBeforeSource=q=>{const all=allQuestions(),source=sourceOf(q);return !!source&&all.indexOf(source)>all.indexOf(q);};
    function closedQuestionHtml(q,si,qi){
        const problem=problemOf(q), scheme=currentScheme(), cluster=scheme?.clusters.find(c=>String(c.id)===String(q.cluster_id||''));
        const meta=[typeLabel(q.type),scheme?(cluster?.name||'Tanpa kluster'):null,sourceOf(q)&&!isBeforeSource(q)?'Bersyarat':null].filter(Boolean).join(' · ');
        const warning=problem&&plain(q.label)?problem:(isBeforeSource(q)?'Soal acuan syaratnya ada di bawah':'');
        return `<article class="kb-question" data-section="${si}" data-question="${qi}">${gripHtml(si,qi)}<button class="kb-q-row" type="button" id="${rowId(si,qi)}" aria-expanded="false" onclick="kbToggleQ(${si},${qi})"><span class="kb-q-num">${qi+1}</span><span><span class="kb-q-text ${problem?'kb-problem':''}">${esc(problem&&!plain(q.label)?problem:plain(q.label))}</span><span class="kb-q-meta">${esc(meta)}${warning?` · <span class="kb-problem">${warning}</span>`:''}</span></span><span class="kb-q-required">${q.is_required?'Wajib':'Opsional'}</span><i></i>${icons.chevron}</button><div class="kb-tools kb-moves">${moveHtml(si,qi)}</div></article>`;
    }
    const panelTitles={hint:'Petunjuk pengisian',rule:'Aturan jawaban',follow:'Isian lanjutan',show:'Syarat tampil',cluster:'Kluster laporan',preview:'Pratinjau'};
    const panelsOf=q=>Object.keys(panelTitles).filter(name=>({rule:['text','textarea','number'].includes(q.type),follow:['radio','select'].includes(q.type),cluster:!!currentScheme(),preview:!isPinned()}[name]??true));
    /* Pengaturan yang sudah terisi diringkas di bawah soal, jadi tetap terlihat walau panelnya tertutup. */
    function factsOf(q){
        const cfg=q.config||{}, available=panelsOf(q), source=sourceOf(q), cluster=currentScheme()?.clusters.find(c=>String(c.id)===String(q.cluster_id||''));
        const facts={hint:plain(q.help_text),rule:ruleText(q),follow:cfg.note_when?'Bila “'+cfg.note_when+'”: '+(cfg.note_label||'isi catatan')+(cfg.note_required?' (wajib)':' (opsional)'):'',show:source?'Tampil bila “'+plain(source.label).slice(0,40)+'” dijawab “'+(cfg.show_if_answer||'…')+'”':'',cluster:cluster?.name||(q.suggested_cluster&&!q.cluster_id?'Saran kluster: '+q.suggested_cluster.cluster_name:'')};
        return available.filter(name=>facts[name]).map(name=>[name,facts[name]]);
    }
    const factsHtml=(q,si,qi)=>factsOf(q).map(([name,text])=>'<button class="kb-fact" type="button" onclick="kbPanel('+si+','+qi+',\''+name+'\')" title="'+esc(panelTitles[name]+': '+text)+'">'+icons[name]+'<span>'+esc(text)+'</span></button>').join('');
    function refreshFacts(si,qi){
        const card=document.querySelector('.kb-question[data-section="'+si+'"][data-question="'+qi+'"]');
        if(!card) return;
        const q=state[si].questions[qi], filled=factsOf(q).map(([name])=>name);
        card.querySelector('.kb-facts').innerHTML=factsHtml(q,si,qi);
        card.querySelectorAll('.kb-rail button').forEach(button=>button.classList.toggle('is-set',filled.includes(button.dataset.panel)));
    }
    function panelHtml(q,si,qi){
        const contents={
            hint:()=>richField('kbi-'+si+'-'+qi,q.help_text,'Contoh: Pilih jawaban yang paling sesuai dengan pengalaman Anda.','kbSetRich('+si+','+qi+',\'help_text\',this)','','Petunjuk untuk pengisi')+'<p class="kb-type-help">Tampil di bawah pertanyaan.</p>',
            rule:()=>ruleHtml(q,si,qi), follow:()=>followHtml(q,si,qi), show:()=>showHtml(q,si,qi), cluster:()=>clusterHtml(q,si,qi),
            preview:()=>previewHtml()+'<p class="kb-type-help">Tampilan bagi pengisi. Silakan dicoba, jawabannya tidak disimpan.</p>',
        };
        return '<section class="kb-panel" id="kbPanelBox" tabindex="-1" aria-label="'+panelTitles[openPanel]+'"><div class="kb-panel-head"><h3>'+panelTitles[openPanel]+'</h3><div class="kb-tools">'+(openPanel==='preview'?(pinScreen.matches?tool('pin','Sematkan di samping','kbPinPreview(true)'):'')+tool('expand','Lihat di layar lebar','kbExpandPreview()'):'')+tool('close','Tutup',"kbPanel("+si+","+qi+",'"+openPanel+"')")+'</div></div><div class="kb-panel-body">'+contents[openPanel]()+'</div></section>';
    }
    function questionHtml(q,si,qi){
        if(q!==openQuestion) return closedQuestionHtml(q,si,qi);
        const grid=['multiple_grid','checkbox_grid'].includes(q.type), qid='kbq-'+si+'-'+qi;
        const available=panelsOf(q), panel=available.includes(openPanel)?openPanel:null, filled=factsOf(q).map(([name])=>name);
        let settings='';
        if(isChoice(q)){
            const canAddOther=!q.config?.allow_other;
            settings=`<div class="kb-choices is-${q.type}">${(q.options||[]).map((o,oi)=>`<div class="kb-option"><span class="kb-glyph" aria-hidden="true">${q.type==='select'?oi+1+'.':''}</span><input class="kb-line" value="${esc(o.label)}" oninput="kbSetO(${si},${qi},${oi},this.value)" onkeydown="if(event.key==='Enter'&&!event.isComposing){event.preventDefault();kbAddO(${si},${qi},${oi+1});}" placeholder="Pilihan ${oi+1}" aria-label="Pilihan ${oi+1}" id="kbo-${si}-${qi}-${oi}">${tool('close',`Hapus pilihan ${oi+1}`,`kbDelO(${si},${qi},${oi})`)}</div>`).join('')}
                ${canAddOther?'':`<div class="kb-option"><span class="kb-glyph" aria-hidden="true"></span><span class="kb-line is-fixed">${esc(q.config.other_label||'Lainnya')}… <small>pengisi menulis sendiri</small></span>${tool('close','Hapus pilihan Lainnya',`kbSetOther(${si},${qi},false)`)}</div>`}
                <div class="kb-option-add"><button class="kb-add" type="button" onclick="kbAddO(${si},${qi})">+ Tambah pilihan</button>${canAddOther?`<button class="kb-add" type="button" onclick="kbSetOther(${si},${qi},true)">+ Pilihan “Lainnya”</button>`:''}</div>
                ${q.type==='checkbox'&&isYesNo(q)?`<div class="kb-type-help" style="color:var(--kb-warn)">Kotak centang membolehkan Iya dan Tidak dipilih bersamaan. <button class="kb-add" type="button" onclick="kbSetQ(${si},${qi},'type','radio')">Ubah ke pilihan ganda</button></div>`:''}</div>`;
        }
        const number=(key,label,value,min)=>field(label,'<input class="kb-input" type="number" min="'+min+'" max="10" value="'+esc(value)+'" oninput="kbCfg('+si+','+qi+',\''+key+'\',this.value)">');
        const caption=(key,label,placeholder)=>field(label,'<input class="kb-input" value="'+esc(q.config?.[key]||'')+'" oninput="kbCfg('+si+','+qi+',\''+key+'\',this.value)" placeholder="'+placeholder+'">');
        const lines=(key,label,placeholder)=>field(label,'<textarea class="kb-textarea" oninput="kbCfg('+si+','+qi+',\''+key+'\',this.value)" placeholder="'+placeholder+'">'+esc(q.config?.[key]||'')+'</textarea>');
        if(q.type==='linear_scale') settings='<div class="kb-fields">'+number('scale_min','Dari',q.config?.scale_min??1,0)+caption('min_label','Arti nilai terendah','Sangat tidak puas')+number('scale_max','Sampai',q.config?.scale_max??5,1)+caption('max_label','Arti nilai tertinggi','Sangat puas')+'</div>';
        if(q.type==='rating') settings='<div class="kb-fields">'+field('Jumlah bintang','<select class="kb-select" onchange="kbCfg('+si+','+qi+',\'rating_max\',this.value)">'+[3,4,5,6,7,8,9,10].map(n=>'<option value="'+n+'" '+(Number(q.config?.rating_max||5)===n?'selected':'')+'>'+n+' bintang</option>').join('')+'</select>')+'</div>';
        if(grid) settings='<div class="kb-pair">'+lines('grid_rows_text','Baris, satu per baris','Pelayanan&#10;Ketepatan waktu')+lines('grid_columns_text','Kolom, satu per baris','Sangat baik&#10;Baik&#10;Cukup')+'</div>';
        if(q.type==='file') settings='<div class="kb-pair">'+field('Jenis file','<select class="kb-select" onchange="kbCfg('+si+','+qi+',\'file_kind\',this.value)">'+[['any','Semua jenis file'],['image','Gambar'],['document','Dokumen']].map(([value,label])=>'<option value="'+value+'" '+((q.config?.file_kind||'any')===value?'selected':'')+'>'+label+'</option>').join('')+'</select>')+field('Ukuran maksimum (MB)','<input class="kb-input" type="number" min="1" max="100" value="'+esc(q.config?.max_file_size??5)+'" oninput="kbCfg('+si+','+qi+',\'max_file_size\',this.value)">')+'</div>';

        return `<article class="kb-question is-open" data-section="${si}" data-question="${qi}">${gripHtml(si,qi)}
            <button class="kb-q-row" type="button" id="${rowId(si,qi)}" aria-expanded="true" onclick="kbToggleQ(${si},${qi})"><span class="kb-q-num">${qi+1}</span><span class="kb-q-text">Ubah pertanyaan</span><span class="kb-q-required">Tutup</span>${icons.chevron}</button>
            <div class="kb-q-editor"><div class="kb-workspace ${panel?'has-panel':''} ${panel==='preview'?'is-preview':''}">
                <div class="kb-main">
                    <div class="kb-qrow">
                        ${richField(qid,q.label,'Tulis pertanyaan',`kbSetRich(${si},${qi},'label',this)`,'is-question','Teks pertanyaan')}
                        <select class="kb-select" id="kbt-${si}-${qi}" aria-label="Jenis jawaban" onchange="kbSetQ(${si},${qi},'type',this.value)">${types.map(t=>`<option value="${t[0]}" ${q.type===t[0]?'selected':''}>${t[1]}</option>`).join('')}</select>
                    </div>
                    ${settings}
                    <div class="kb-facts">${factsHtml(q,si,qi)}</div>
                    <div class="kb-qtools"><label class="kb-switch"><input type="checkbox" ${q.is_required?'checked':''} onchange="kbSetQ(${si},${qi},'is_required',this.checked)"> Wajib diisi</label><div class="kb-tools">${moveHtml(si,qi)}${tool('copy','Duplikasi pertanyaan',`kbDupQ(${si},${qi})`)}${tool('trash','Hapus pertanyaan',`kbDelQ(${si},${qi})`)}</div></div>
                </div>
                <div class="kb-rail" role="group" aria-label="Pengaturan lanjutan">${available.map(name=>`<button type="button" id="kbTab-${name}" data-panel="${name}" class="${filled.includes(name)?'is-set':''}" aria-expanded="${panel===name}" onclick="kbPanel(${si},${qi},'${name}')">${icons[name]}<span>${panelTitles[name]}</span></button>`).join('')}</div>
                ${panel?panelHtml(q,si,qi):''}
            </div></div>
        </article>`;
    }
    /* Pratinjau memakai halaman pengisian yang sebenarnya, dirender server dari isi editor yang belum disimpan. */
    const phone={width:390,height:780};
    const scopes={question:'Soal ini',section:'Bagian ini',all:'Semua'}, scopeKey='kuk-builder-preview-scope';
    let previewScope='question';
    try{if(scopes[localStorage.getItem(scopeKey)]) previewScope=localStorage.getItem(scopeKey);}catch{/* Penyimpanan browser diblokir. */}
    const previewHtml=()=>'<div class="kb-scopes" id="kbScopes" role="group" aria-label="Cakupan pratinjau">'+Object.entries(scopes).map(([name,label])=>'<button type="button" data-scope="'+name+'" aria-pressed="'+(name===previewScope)+'" onclick="kbPreviewScope(\''+name+'\')">'+label+'</button>').join('')+'</div><div class="kb-phone" id="kbPhone"><p>Memuat pratinjau…</p></div>';
    window.kbPreviewScope=name=>{
        previewScope=name;
        try{localStorage.setItem(scopeKey,name);}catch{/* Penyimpanan browser diblokir. */}
        el('kbScopes').querySelectorAll('button').forEach(button=>button.setAttribute('aria-pressed',button.dataset.scope===name));
        loadPreview();
    };
    let previewPage='', previewOwner=null, previewKey='', previewStart=0, previewTimer=null, previewRequest=0;
    /* Saat disematkan dan semua pertanyaan ditutup, yang terakhir dilihat tetap tampil. */
    function previewTarget(){
        if(openQuestion||!isPinned()) return openQuestion;
        const questions=allQuestions();
        return questions.includes(previewOwner)?previewOwner:questions[0]??null;
    }
    function renderPinned(){
        const box=el('kbPinned'), pinned=isPinned();
        if(pinned!==box.hidden) return;
        box.hidden=!pinned;
        builder.classList.toggle('is-pinned',pinned);
        el('kbOutlineBox').open=!pinned;
        box.innerHTML=pinned?'<div class="kb-panel-head"><h3>Pratinjau</h3><div class="kb-tools">'+tool('pin','Lepas sematan','kbPinPreview(false)')+tool('expand','Lihat di layar lebar','kbExpandPreview()')+tool('close','Tutup pratinjau','kbPinPreview(false,false)')+'</div></div><div class="kb-panel-body">'+previewHtml()+'</div>':'';
        box.querySelector('.kb-icon')?.classList.add('is-on');
    }
    window.kbPinPreview=(isOn,isKeptOpen=true)=>{
        isPinWanted=isOn;
        try{localStorage.setItem(pinKey,isOn?'1':'0');}catch{/* Penyimpanan browser diblokir. */}
        openPanel=!isOn&&isKeptOpen&&openQuestion?'preview':(openPanel==='preview'?null:openPanel);
        const row=document.querySelector('.kb-question.is-open .kb-q-row');
        if(row) renderAt(row.id); else render();
        (isOn?el('kbPinned').querySelector('.kb-icon'):el(openPanel==='preview'?'kbPanelBox':'kbTab-preview'))?.focus({preventScroll:true});
    };
    pinScreen.addEventListener('change',()=>{if(isPinWanted&&document.body.contains(builder))render();});
    function fitPhone(){
        const box=el('kbPhone');
        if(!box?.clientWidth) return;
        /* Tinggi HP tersemat mengikuti ruang di atas bilah simpan, yang bertambah begitu kepala halaman tergulir. */
        /* Tinggi barunya dihitung, bukan dibaca ulang, karena transisi bisa membuat nilai yang terbaca masih yang lama. */
        let height=box.clientHeight;
        if(isPinned()){
            const border=box.offsetHeight-height, top=box.getBoundingClientRect().top, stuckTop=20+top-box.closest('.kb-side').getBoundingClientRect().top;
            const outer=Math.max(300,Math.min(632,(sticky?.getBoundingClientRect().top??window.innerHeight)-Math.max(top,stuckTop)-24));
            box.style.height=outer+'px';
            height=outer-border;
        }
        const scale=Math.min(1,box.clientWidth/phone.width);
        box.style.setProperty('--kb-phone-scale',scale);
        box.style.setProperty('--kb-phone-height',height/scale+'px');
    }
    window.addEventListener('resize',fitPhone,{passive:true});
    window.addEventListener('scroll',()=>{if(isPinned())fitPhone();},{passive:true});
    el('kbOutline').addEventListener('click',()=>{if(isPinned())el('kbOutlineBox').open=false;});
    function showPreview(){
        const box=el('kbPhone');
        if(!box||!previewPage||previewOwner!==previewTarget()||box.lastElementChild?.srcdoc===previewPage) return;
        const frame=document.createElement('iframe');
        frame.title='Pratinjau pertanyaan';
        frame.name='soal-'+previewStart;
        frame.srcdoc=previewPage;
        /* Bingkai lama baru dilepas setelah yang baru siap, supaya tidak berkedip saat mengetik. */
        frame.addEventListener('load',()=>{[...box.children].forEach(child=>{if(child!==frame)child.remove();});frame.classList.add('is-ready');},{once:true});
        box.append(frame);
        fitPhone();
    }
    function previewBody(owner){
        const body=new FormData();
        body.append('sections',JSON.stringify(state));
        body.append('question',allQuestions().indexOf(owner)+1);
        body.append('scope',previewScope);
        body.append('name',document.querySelector('[form="kbForm"][name="name"],#kbForm [name="name"]')?.value||'');
        body.append('audience',picked('audience'));
        body.append('description',el('kbDescription').value);
        document.querySelectorAll('#kbTuk input:checked').forEach(box=>body.append('tuk_types[]',box.value));
        return body;
    }
    const bodyKey=body=>JSON.stringify([...body]);
    async function loadPreview(){
        const owner=previewTarget(), request=++previewRequest;
        if(!el('kbPhone')) return;
        if(!owner){previewPage='';el('kbPhone').innerHTML='<p>Belum ada pertanyaan.</p>';return;}
        const body=previewBody(owner);
        /* Membuka panel lain tidak mengubah isi, jadi jawaban yang sedang dicoba tidak ikut hilang. */
        const key=bodyKey(body);
        if(previewPage&&previewOwner===owner&&previewKey===key) return;
        let page=null;
        try{
            const response=await fetch(@json(route('admin.survey-forms.draft-preview')),{method:'POST',body,headers:{'X-CSRF-TOKEN':@json(csrf_token()),Accept:'text/html'}});
            if(response.ok&&!response.redirected) page=await response.text();
        }catch{/* Ditampilkan sebagai pesan di bawah. */}
        if(request!==previewRequest||owner!==previewTarget()) return;
        if(page!==null){previewPage=page;previewOwner=owner;previewKey=key;previewStart=Number(body.get('question'));showPreview();return;}
        previewPage='';
        const box=el('kbPhone');
        if(box) box.innerHTML='<p>Pratinjau gagal dimuat. <button class="kb-add" type="button" onclick="kbReloadPreview()">Coba lagi</button></p>';
    }
    window.kbReloadPreview=loadPreview;
    /* Saat disematkan, editor ikut membuka soal yang sedang dilihat di pratinjau. Halaman pratinjaunya tidak dimuat
       ulang dan fokusnya tidak diambil, jadi jawaban yang sedang dicoba tetap ada. */
    function followPreview(event){
        if(!document.body.contains(builder)){window.removeEventListener('message',followPreview);return;}
        if(event.data?.type!=='kuk-preview-question'||!isPinned()||event.source!==el('kbPhone')?.lastElementChild?.contentWindow) return;
        const isCurrent=previewKey===bodyKey(previewBody(previewOwner)), question=allQuestions()[event.data.question-1];
        /* Isi yang baru diubah akan memuat ulang pratinjau, jadi nomor dari halaman lama tidak dipakai. */
        if(!isCurrent||!question) return;
        previewOwner=question;
        previewStart=event.data.question;
        previewKey=bodyKey(previewBody(question));
        if(question===openQuestion) return;
        const si=state.findIndex(section=>(section.questions||[]).includes(question)), id=rowId(si,state[si].questions.indexOf(question));
        const before=el(id).getBoundingClientRect().top;
        openQuestion=question;
        render();
        window.scrollBy({top:el(id).getBoundingClientRect().top-before,behavior:'instant'});
        window.scrollBy({top:before-90,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
    }
    window.addEventListener('message',followPreview);
    function queuePreview(){clearTimeout(previewTimer);if(el('kbPhone'))previewTimer=setTimeout(loadPreview,previewOwner===previewTarget()&&previewPage?450:0);}
    window.kbExpandPreview=()=>{
        if(!previewPage||previewOwner!==previewTarget()) return;
        const dialog=document.createElement('dialog'), frame=document.createElement('iframe');
        dialog.className='kb-wide-preview';
        dialog.setAttribute('aria-label','Pratinjau layar lebar');
        dialog.innerHTML='<div class="kb-panel-head"><h3>Pratinjau layar lebar</h3><form method="dialog"><button class="kb-icon" title="Tutup" aria-label="Tutup">'+icons.close+'</button></form></div>';
        frame.title='Pratinjau pertanyaan di layar lebar';
        frame.name='soal-'+previewStart;
        frame.srcdoc=previewPage;
        dialog.append(frame);
        dialog.addEventListener('close',()=>dialog.remove());
        dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
        builder.append(dialog);
        dialog.showModal();
    };
    window.kbRefreshAnswer=refreshFacts;
    // Jangan render ulang seluruh DOM pada setiap ketikan: itu membuat input kehilangan fokus.
    function isDirty(){return isSettingsDirty||(savedState!==''&&JSON.stringify(state)!==savedState);}
    function syncState(){queuePreview();el('kbSectionsInput').value=JSON.stringify(state);el('kbCount').textContent=state.reduce((n,s)=>n+(s.questions||[]).length,0)+' pertanyaan';}
    function refreshOutline(){el('kbOutline').innerHTML=state.map((s,si)=>{const problems=(s.questions||[]).filter(q=>q!==openQuestion&&problemOf(q)).length;return `<button class="kb-outline-item" type="button" onclick="document.getElementById('kbSection-${si}').scrollIntoView({block:'start'})">${esc(s.title||'Bagian tanpa judul')}<small>${(s.questions||[]).length} pertanyaan${problems?` · <span class="kb-problem">${problems} belum lengkap</span>`:''}</small></button>`;}).join('')||'<div class="kb-empty">Belum ada bagian.</div>';}
    window.kbFormat=(event,command,id)=>{event.preventDefault();const editor=el(id);if(!editor)return;editor.focus();document.execCommand(command,false,null);editor.dispatchEvent(new Event('input',{bubbles:true}));};
    window.kbSetRich=(si,qi,key,editor)=>{state[si].questions[qi][key]=safeRich(editor.innerHTML);kbRefreshAnswer(si,qi);syncState();};
    window.kbSet=(i,k,v)=>{clearNotice();state[i][k]=v;syncState();if(k==='title')refreshOutline()};
    window.kbSetSectionRich=(si,editor)=>{const value=safeRich(editor.innerHTML);clearNotice();state[si].description=value;syncState();};
    window.kbSetQ=(si,qi,k,v)=>{state[si].questions[qi][k]=v;if(k==='type'){state[si].questions[qi].options=state[si].questions[qi].options||[{label:''},{label:''}];state[si].questions[qi].config=state[si].questions[qi].config||{};render();return;}kbRefreshAnswer(si,qi);syncState()};
    window.kbCfg=(si,qi,k,v)=>{state[si].questions[qi].config=state[si].questions[qi].config||{};state[si].questions[qi].config[k]=v;kbRefreshAnswer(si,qi);syncState();};
    window.kbSetO=(si,qi,oi,v)=>{const q=state[si].questions[qi],old=q.options[oi].label;q.options[oi].label=v;if(old&&q.config?.note_when===old)q.config.note_when=v;if(old&&q.code)allQuestions().forEach(item=>{if(item.config?.show_if_question===q.code&&item.config.show_if_answer===old)item.config.show_if_answer=v;});const noteOption=[...(el(`kbn-${si}-${qi}`)?.options??[])].find(option=>option.value===old&&old);if(noteOption){noteOption.value=v;noteOption.text=v||'(belum diisi)';}kbRefreshAnswer(si,qi);syncState()};
    window.kbAddSection=()=>{state.push({...defS(),title:'',questions:[]});render();el(`kbSection-${state.length-1}`).scrollIntoView({block:'center'});el(`kbTitle-${state.length-1}`).focus({preventScroll:true});};
    window.kbDelS=i=>{const before=snapshot();state.splice(i,1);render();notify('Bagian dihapus.',before);};
    window.kbDupS=i=>{
        const clone=structuredClone(state[i]);
        delete clone.id; delete clone.code;
        (clone.questions||[]).forEach(q=>{delete q.id; delete q.code; (q.options||[]).forEach(o=>{delete o.id;});});
        state.splice(i+1,0,clone);
        render();
    };
    window.kbMoveS=(i,d)=>{const j=i+d;if(j<0||j>=state.length)return;[state[i],state[j]]=[state[j],state[i]];render();el(`kbSection-${j}`).scrollIntoView({block:'nearest'});};
    window.kbAddQ=si=>{state[si].questions.push(defQ());openAt(si,state[si].questions.length-1);};
    window.kbDelQ=(si,qi)=>{const before=snapshot();state[si].questions.splice(qi,1);openQuestion=null;render();notify('Pertanyaan dihapus.',before);};
    window.kbDupQ=(si,qi)=>{
        const clone=structuredClone(state[si].questions[qi]);
        delete clone.id; delete clone.code;
        (clone.options||[]).forEach(o=>{delete o.id;});
        state[si].questions.splice(qi+1,0,clone);
        openAt(si,qi+1);
    };
    const cardAt=(si,qi)=>document.querySelector(`.kb-question[data-section="${si}"][data-question="${qi}"]`);
    function placeQ(si,qi,toSection,toIndex){
        const before=snapshot(), [q]=state[si].questions.splice(qi,1);
        (state[toSection].questions??=[]).splice(toIndex,0,q);
        render();
        cardAt(toSection,toIndex).classList.add('is-moved');
        notify(`Pertanyaan dipindah ke${toSection===si?'':` bagian ${toSection+1}`} nomor ${toIndex+1}.${isBeforeSource(q)?' Soal acuan syarat tampilnya sekarang ada di bawahnya.':''}`,before);
    }
    /* Di ujung bagian, panah memindahkan pertanyaan ke bagian sebelah. Barisnya tetap di bawah kursor agar bisa diklik berulang. */
    window.kbMoveQ=(si,qi,d)=>{
        const isEdge=!state[si].questions[qi+d], toSection=isEdge?si+d:si;
        if(!state[toSection]) return;
        const toIndex=isEdge?(d<0?(state[toSection].questions||[]).length:0):qi+d, top=cardAt(si,qi).getBoundingClientRect().top;
        placeQ(si,qi,toSection,toIndex);
        const card=cardAt(toSection,toIndex);
        window.scrollBy(0,card.getBoundingClientRect().top-top);
        const arrow=card.querySelector(`[aria-label="Pindah pertanyaan ke ${d<0?'atas':'bawah'}"]`);
        (arrow.disabled||!arrow.offsetParent?el(rowId(toSection,toIndex)):arrow).focus({preventScroll:true});
    };
    /* Geser dengan mouse atau jari: garis menandai tempat jatuhnya, layar ikut bergulir di tepi, Esc membatalkan. */
    window.kbDragQ=(event,si,qi)=>{
        if(event.button!==0) return;
        event.preventDefault();
        const grip=event.currentTarget, card=cardAt(si,qi), line=document.createElement('div'), ghost=document.createElement('div'), startY=event.clientY;
        let x=event.clientX, y=startY, target=null, frame=0;
        line.className='kb-drop';
        ghost.className='kb-drag-ghost';
        ghost.textContent=plain(state[si].questions[qi].label)||'Pertanyaan tanpa teks';
        const aim=()=>{
            const sections=[...document.querySelectorAll('.kb-section')];
            const section=sections.findLast(item=>item.getBoundingClientRect().top<=y)||sections[0];
            const cards=[...section.querySelectorAll('.kb-question')];
            const index=cards.filter(item=>{const box=item.getBoundingClientRect();return box.top+box.height/2<y;}).length;
            target={section:sections.indexOf(section),index};
            section.insertBefore(line,cards[index]||section.querySelector('.kb-addrow'));
            ghost.style.transform=`translate(${x+14}px,${y+10}px)`;
        };
        const tick=()=>{
            const bottom=sticky?.getBoundingClientRect().top??window.innerHeight, edge=90;
            const speed=y<edge?y-edge:(y>bottom-edge?y-bottom+edge:0);
            if(speed) window.scrollBy(0,Math.max(-18,Math.min(18,speed/4)));
            aim();
            frame=requestAnimationFrame(tick);
        };
        const move=moved=>{
            if(moved.pointerId!==event.pointerId) return;
            x=moved.clientX;y=moved.clientY;
            if(!frame&&Math.abs(y-startY)>4){card.classList.add('is-dragging');builder.classList.add('is-sorting');builder.append(ghost);tick();}
        };
        const stop=ended=>{
            if(ended.type==='keydown'?ended.key!=='Escape':ended.pointerId!==event.pointerId) return;
            if(frame) aim();cancelAnimationFrame(frame);
            [['pointermove',move],['pointerup',stop],['pointercancel',stop],['keydown',stop]].forEach(([name,handler])=>document.removeEventListener(name,handler));
            line.remove();ghost.remove();card.classList.remove('is-dragging');builder.classList.remove('is-sorting');
            if(ended.type!=='pointerup'||!frame||!target) return;
            const toIndex=target.index-(target.section===si&&target.index>qi?1:0);
            if(target.section===si&&toIndex===qi) return;
            placeQ(si,qi,target.section,toIndex);
            cardAt(target.section,toIndex).scrollIntoView({block:'nearest'});
        };
        [['pointermove',move],['pointerup',stop],['pointercancel',stop],['keydown',stop]].forEach(([name,handler])=>document.addEventListener(name,handler));
        grip.setPointerCapture?.(event.pointerId);
    };
    window.kbAddO=(si,qi,at=state[si].questions[qi].options.length)=>{state[si].questions[qi].options.splice(at,0,{label:''});render();el(`kbo-${si}-${qi}-${at}`)?.focus();};
    window.kbSetOther=(si,qi,isAllowed)=>{const config=state[si].questions[qi].config??={};if(isAllowed)config.allow_other=true;else delete config.allow_other;render();};
    window.kbDelO=(si,qi,oi)=>{const q=state[si].questions[qi],[removed]=q.options.splice(oi,1);if(removed?.label&&q.config?.note_when===removed.label)delete q.config.note_when;render()};
    /* Server membuang pertanyaan tanpa teks, jadi pengguna diberi tahu sebelum menyimpan. */
    el('kbForm').addEventListener('submit',event=>{
        for(const [si,section] of state.entries()){
            const qi=(section.questions||[]).findIndex(problemOf);
            if(qi<0) continue;
            event.preventDefault();
            openAt(si,qi);
            el(rowId(si,qi)).scrollIntoView({block:'center'});
            notify(`${problemOf(section.questions[qi])} di bagian ${si+1} nomor ${qi+1}. Lengkapi atau hapus pertanyaannya, lalu simpan lagi.`);
            return;
        }
        el('kbSectionsInput').value=JSON.stringify(state);
        isSubmitting=true;
    });
    /* Isian wajib di dalam pengaturan yang terlipat tidak bisa ditunjukkan browser. */
    document.addEventListener('invalid',event=>{const settings=el('kbSettings');if(settings?.contains(event.target))settings.open=true;},true);
    el('kbSettings').addEventListener('input',()=>{isSettingsDirty=true;queuePreview();});
    const warnBeforeLeaving=event=>{if(!document.body.contains(builder)){window.removeEventListener('beforeunload',warnBeforeLeaving);return;}if(!isSubmitting&&isDirty())event.preventDefault();};
    window.addEventListener('beforeunload',warnBeforeLeaving);
    if(el('kbScheme').dataset.touched!=='1'&&!el('kbScheme').value)syncScheme();else filterSchemeOptions();
    syncUsage();
    if(!@json($isEdit)) openQuestion=state[0]?.questions?.[0]??null;
    render();
    savedState=JSON.stringify(state);
})();
</script>
