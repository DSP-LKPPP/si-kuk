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
    const openPanels = {cluster: false, preview: false};
    const icon = paths => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
    const icons = {
        up: icon('<path d="M12 19V5m-6 6 6-6 6 6"/>'), down: icon('<path d="M12 5v14m6-6-6 6-6-6"/>'),
        copy: icon('<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>'),
        trash: icon('<path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>'), chevron: icon('<path d="m6 9 6 6 6-6"/>'),
    };
    const tool = (name, label, action, isDisabled = false) => `<button class="kb-icon ${name === 'trash' ? 'is-danger' : ''}" type="button" onclick="${action}" title="${label}" aria-label="${label}" ${isDisabled ? 'disabled' : ''}>${icons[name]}</button>`;
    const plain = html => new DOMParser().parseFromString(String(html ?? '').replace(/<\/(p|li|div)>|<br\s*\/?>/gi, ' '), 'text/html').body.textContent.replace(/\s+/g, ' ').trim();
    const typeLabel = type => types.find(t => t[0] === type)?.[1] || 'Jawaban';
    const isChoice = q => ['radio', 'checkbox', 'select'].includes(q.type);
    const problemOf = q => plain(q.label) === '' ? 'Belum ada teks pertanyaan' : (isChoice(q) && !(q.options || []).some(o => String(o.label || '').trim()) ? 'Belum ada pilihan jawaban' : null);
    const types = [['text','Jawaban singkat'],['textarea','Paragraf'],['radio','Pilihan ganda'],['checkbox','Kotak centang'],['select','Dropdown'],['linear_scale','Skala linear'],['rating','Rating'],['multiple_grid','Pilihan ganda grid'],['checkbox_grid','Kotak centang grid'],['date','Tanggal'],['time','Waktu'],['number','Angka'],['file','Upload file']];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const defQ = () => ({label:'',type:'text',help_text:'',is_required:false,cluster_id:null,options:[{label:''},{label:''}],config:{placeholder:'',scale_min:1,scale_max:5,min_label:'',max_label:'',rating_max:5,grid_rows_text:'',grid_columns_text:'',file_kind:'any',max_file_size:5,image:'',video_url:''}});
    const defS = () => ({title:'Bagian baru',description:'',questions:[defQ()]});
    function sectionHtml(s, si) {
        const id = `kbs-${si}`, questions = s.questions || [];
        const description = openDescriptions.has(s)
            ? `<div class="kb-rich-wrap">${richToolbar(id)}<div id="${id}" class="kb-rich-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Deskripsi bagian ${si + 1}" data-placeholder="Jelaskan apa yang perlu diperhatikan pengisi di bagian ini." oninput="kbSetSectionRich(${si},this)">${safeRich(s.description || '')}</div></div>`
            : (plain(s.description) ? `<div class="kb-section-desc">${safeRich(s.description)}</div>` : '')
                + `<button class="kb-add" type="button" onclick="kbEditDescription(${si})">${plain(s.description) ? 'Ubah deskripsi' : '+ Deskripsi bagian'}</button>`;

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
    function render(){
        clearNotice();
        const focusedId = document.activeElement?.id;
        el('kbSections').innerHTML = state.map(sectionHtml).join('') || '<div class="kb-card kb-empty">Belum ada bagian. Tambahkan satu untuk mulai menulis pertanyaan.</div>';
        if (focusedId && document.activeElement?.id !== focusedId) el(focusedId)?.focus({ preventScroll: true });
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
    window.kbPanel=(name,details)=>{openPanels[name]=!details.open;};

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
        const warning=(cid && !known)?'<div class="kb-type-help" style="color:var(--kb-warn)">Kluster sebelumnya tidak ada di skema terpilih dan akan dikosongkan saat disimpan.</div>':'';
        const hint=suggestion?`<div class="kb-type-help">Saran: <b>${esc(suggestion.cluster_name)}</b>${suggestion.config?.cluster_item?' · butir '+esc(suggestion.config.cluster_item):''} <button class="kb-add" type="button" onclick="kbUseSuggestion(${si},${qi})">Pakai saran</button></div>`:'';
        const chosen=scheme.clusters.find(c=>String(c.id)===cid);
        return `<details class="kb-more" ${openPanels.cluster||suggestion?'open':''}><summary onclick="kbPanel('cluster',this.parentElement)">Kluster laporan <span>${chosen?esc(chosen.name):'Belum dipilih'}</span></summary><div class="kb-options"><div class="kb-grid">${field('Kluster',`<select class="kb-select" onchange="kbSetCluster(${si},${qi},this.value)"><option value="">Tanpa kluster</option>${scheme.clusters.map(c=>`<option value="${c.id}" ${String(c.id)===cid?'selected':''}>${esc(c.name)}</option>`).join('')}</select>`)}${details}</div>${warning}${hint}</div></details>`;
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
    function richField(id,value,placeholder,handler,extraClass='',label=placeholder){
        return `<div class="kb-rich-wrap">${richToolbar(id)}<div id="${id}" class="kb-rich-editor ${extraClass}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="${esc(label)}" data-placeholder="${esc(placeholder)}" oninput="${handler}">${safeRich(value)}</div></div>`;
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
        if(q.type==='checkbox'&&isYesNo(q)) return `<div class="kb-options"><div class="kb-type-help" style="color:var(--kb-warn)">Kotak centang membolehkan Iya dan Tidak dipilih bersamaan. <button class="kb-add" type="button" onclick="kbSetQ(${si},${qi},'type','radio')">Ubah ke pilihan ganda</button></div></div>`;
        if(!['radio','select'].includes(q.type)) return '';
        const noteWhen=q.config?.note_when||'', required=!!q.config?.note_required;
        const others=noteQuestions().filter(other=>other!==q&&!!other.config.note_required!==required).length;
        const requirement=noteWhen?`<div class="kb-field" style="margin-top:10px"><label for="kbr-${si}-${qi}">Catatan ini</label><select class="kb-select" id="kbr-${si}-${qi}" onchange="kbSetNoteRequired(${si},${qi},this.value==='1')"><option value="0" ${required?'':'selected'}>Opsional · boleh dikosongkan</option><option value="1" ${required?'selected':''}>Wajib diisi · tidak bisa lanjut bila kosong</option></select>${others?`<button class="kb-add" type="button" onclick="kbSetAllNotesRequired(${required})">Jadikan ${required?'wajib':'opsional'} juga di ${others} soal bercatatan lainnya</button>`:''}</div>`:'';
        return `<div class="kb-options"><div class="kb-field"><label for="kbn-${si}-${qi}">Munculkan catatan bila jawabannya</label><select class="kb-select" id="kbn-${si}-${qi}" onchange="kbCfgRender(${si},${qi},'note_when',this.value)"><option value="">Tanpa catatan</option>${(q.options||[]).map(o=>`<option value="${esc(o.label)}" ${o.label&&o.label===noteWhen?'selected':''}>${esc(o.label||'(belum diisi)')}</option>`).join('')}</select><div class="kb-type-help">Isian catatan hanya muncul saat pengisi memilih jawaban ini.</div></div>${requirement}</div>`;
    }
    function closedQuestionHtml(q,si,qi){
        const problem=problemOf(q), scheme=currentScheme(), cluster=scheme?.clusters.find(c=>String(c.id)===String(q.cluster_id||''));
        const meta=[typeLabel(q.type),scheme?(cluster?.name||'Tanpa kluster'):null,q.config?.show_if_question?'Bersyarat':null].filter(Boolean).join(' · ');
        return `<article class="kb-question"><button class="kb-q-row" type="button" id="${rowId(si,qi)}" aria-expanded="false" onclick="kbToggleQ(${si},${qi})"><span class="kb-q-num">${qi+1}</span><span><span class="kb-q-text ${problem?'kb-problem':''}">${esc(problem&&!plain(q.label)?problem:plain(q.label))}</span><span class="kb-q-meta">${esc(meta)}${problem&&plain(q.label)?` · <span class="kb-problem">${problem}</span>`:''}</span></span><span class="kb-q-required">${q.is_required?'Wajib':'Opsional'}</span>${icons.chevron}</button></article>`;
    }
    function questionHtml(q,si,qi){
        if(q!==openQuestion) return closedQuestionHtml(q,si,qi);
        const choice=isChoice(q), grid=['multiple_grid','checkbox_grid'].includes(q.type);
        const qid=`kbq-${si}-${qi}`, iid=`kbi-${si}-${qi}`, pid=`kbp-${si}-${qi}`;
        let settings='';
        if(choice) settings=`<div class="kb-options"><span class="kb-label" style="margin:0">Pilihan jawaban</span>${(q.options||[]).map((o,oi)=>`<div class="kb-option"><input class="kb-input" value="${esc(o.label)}" oninput="kbSetO(${si},${qi},${oi},this.value)" placeholder="Pilihan ${oi+1}" aria-label="Pilihan ${oi+1}" id="kbo-${si}-${qi}-${oi}">${tool('trash',`Hapus pilihan ${oi+1}`,`kbDelO(${si},${qi},${oi})`)}</div>`).join('')}<div><button class="kb-add" type="button" onclick="kbAddO(${si},${qi})">+ Tambah pilihan</button></div></div>`+noteHtml(q,si,qi);
        if(q.type==='linear_scale') settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Nilai minimum</label><input class="kb-input" type="number" min="0" max="10" value="${q.config?.scale_min??1}" oninput="kbCfg(${si},${qi},'scale_min',this.value)"></div><div class="kb-field"><label>Nilai maksimum</label><input class="kb-input" type="number" min="1" max="10" value="${q.config?.scale_max??5}" oninput="kbCfg(${si},${qi},'scale_max',this.value)"></div><div class="kb-field"><label>Keterangan nilai minimum</label><input class="kb-input" value="${esc(q.config?.min_label||'')}" oninput="kbCfg(${si},${qi},'min_label',this.value)" placeholder="Contoh: Sangat tidak puas"></div><div class="kb-field"><label>Keterangan nilai maksimum</label><input class="kb-input" value="${esc(q.config?.max_label||'')}" oninput="kbCfg(${si},${qi},'max_label',this.value)" placeholder="Contoh: Sangat puas"></div></div></div>`;
        if(q.type==='rating') settings=`<div class="kb-options"><div class="kb-field"><label>Jumlah bintang maksimum</label><select class="kb-select" onchange="kbCfg(${si},${qi},'rating_max',this.value)">${[3,4,5,6,7,8,9,10].map(n=>`<option value="${n}" ${Number(q.config?.rating_max||5)===n?'selected':''}>${n} bintang</option>`).join('')}</select></div></div>`;
        if(grid) settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Baris grid · satu per baris</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_rows_text',this.value)" placeholder="Contoh:\nPelayanan\nKetepatan waktu">${esc(q.config?.grid_rows_text||'')}</textarea></div><div class="kb-field"><label>Kolom grid · satu per baris</label><textarea class="kb-textarea" oninput="kbCfg(${si},${qi},'grid_columns_text',this.value)" placeholder="Contoh:\nSangat baik\nBaik\nCukup">${esc(q.config?.grid_columns_text||'')}</textarea></div></div></div>`;
        if(q.type==='file') settings=`<div class="kb-options"><div class="kb-grid"><div class="kb-field"><label>Jenis file yang diterima</label><select class="kb-select" onchange="kbCfg(${si},${qi},'file_kind',this.value)"><option value="any" ${(!q.config?.file_kind||q.config?.file_kind==='any')?'selected':''}>Semua jenis file</option><option value="image" ${q.config?.file_kind==='image'?'selected':''}>Gambar</option><option value="document" ${q.config?.file_kind==='document'?'selected':''}>Dokumen</option></select></div><div class="kb-field"><label>Ukuran maksimum (MB)</label><input class="kb-input" type="number" min="1" max="100" value="${q.config?.max_file_size??5}" oninput="kbCfg(${si},${qi},'max_file_size',this.value)"></div></div><div class="kb-type-help">Pengisi akan melihat kontrol unggah berkas dengan batasan ini.</div></div>`;
        const defaults={text:'Ketik jawaban singkat di sini',textarea:'Tuliskan jawaban Anda secara lengkap...',number:'Masukkan angka'};
        if(defaults[q.type]) settings+=`<div class="kb-field"><label for="${pid}">Contoh teks di kolom jawaban</label><input id="${pid}" class="kb-input" value="${esc(q.config?.placeholder||'')}" oninput="kbCfg(${si},${qi},'placeholder',this.value)" placeholder="${defaults[q.type]}"></div>`;
        const typeHelp={text:'Satu baris jawaban.',textarea:'Untuk penjelasan panjang.',radio:'Hanya satu pilihan.',checkbox:'Boleh lebih dari satu pilihan.',select:'Satu pilihan dari menu.',linear_scale:'Angka pada rentang tertentu.',rating:'Penilaian dengan bintang.',multiple_grid:'Satu pilihan di tiap baris.',checkbox_grid:'Beberapa pilihan di tiap baris.',date:'Tanggal dari kalender.',time:'Jam dan menit.',number:'Hanya angka.',file:'Pengisi melampirkan file.'};

        return `<article class="kb-question is-open" data-section="${si}" data-question="${qi}">
            <button class="kb-q-row" type="button" id="${rowId(si,qi)}" aria-expanded="true" onclick="kbToggleQ(${si},${qi})"><span class="kb-q-num">${qi+1}</span><span class="kb-q-text">Ubah pertanyaan</span><span class="kb-q-required">Tutup</span>${icons.chevron}</button>
            <div class="kb-q-editor">
                <div class="kb-qrow">
                    <div class="kb-field"><span class="kb-label">Pertanyaan</span>${richField(qid,q.label,'Tulis pertanyaan',`kbSetRich(${si},${qi},'label',this)`,'is-question','Teks pertanyaan')}</div>
                    <div class="kb-field"><label for="kbt-${si}-${qi}">Jenis jawaban</label><select class="kb-select" id="kbt-${si}-${qi}" onchange="kbSetQ(${si},${qi},'type',this.value)">${types.map(t=>`<option value="${t[0]}" ${q.type===t[0]?'selected':''}>${t[1]}</option>`).join('')}</select><div class="kb-type-help">${typeHelp[q.type]||''}</div></div>
                </div>
                ${settings}
                <div class="kb-field"><span class="kb-label">Petunjuk <span class="kb-help">opsional, tampil di bawah pertanyaan</span></span>${richField(iid,q.help_text,'Contoh: Pilih jawaban yang paling sesuai dengan pengalaman Anda.',`kbSetRich(${si},${qi},'help_text',this)`,'','Petunjuk untuk pengisi')}</div>
                ${conditionHtml(q,si,qi)}
                ${clusterHtml(q,si,qi)}
                <details class="kb-more" ${openPanels.preview?'open':''}><summary onclick="kbPanel('preview',this.parentElement)">Pratinjau tampilan pengisi <span></span></summary><div class="kb-preview"><div class="kb-preview-rich">${safeRich(q.label)}</div><div class="kb-preview-rich kb-preview-instruction">${safeRich(q.help_text)}</div><div class="kb-preview-answer">${previewAnswerHtml(q)}</div></div></details>
                <div class="kb-qtools"><label class="kb-switch"><input type="checkbox" ${q.is_required?'checked':''} onchange="kbSetQ(${si},${qi},'is_required',this.checked)"> Wajib diisi</label><div class="kb-tools">${tool('up','Pindah pertanyaan ke atas',`kbMoveQ(${si},${qi},-1)`,qi===0)}${tool('down','Pindah pertanyaan ke bawah',`kbMoveQ(${si},${qi},1)`,qi===state[si].questions.length-1)}${tool('copy','Duplikasi pertanyaan',`kbDupQ(${si},${qi})`)}${tool('trash','Hapus pertanyaan',`kbDelQ(${si},${qi})`)}</div></div>
            </div>
        </article>`;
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
    function isDirty(){return isSettingsDirty||(savedState!==''&&JSON.stringify(state)!==savedState);}
    function syncState(){el('kbSectionsInput').value=JSON.stringify(state);el('kbCount').textContent=state.reduce((n,s)=>n+(s.questions||[]).length,0)+' pertanyaan';}
    function refreshOutline(){el('kbOutline').innerHTML=state.map((s,si)=>{const problems=(s.questions||[]).filter(q=>q!==openQuestion&&problemOf(q)).length;return `<button class="kb-outline-item" type="button" onclick="document.getElementById('kbSection-${si}').scrollIntoView({block:'start'})">${esc(s.title||'Bagian tanpa judul')}<small>${(s.questions||[]).length} pertanyaan${problems?` · <span class="kb-problem">${problems} belum lengkap</span>`:''}</small></button>`;}).join('')||'<div class="kb-empty">Belum ada bagian.</div>';}
    window.kbFormat=(event,command,id)=>{event.preventDefault();const editor=el(id);if(!editor)return;editor.focus();document.execCommand(command,false,null);editor.dispatchEvent(new Event('input',{bubbles:true}));};
    window.kbSetRich=(si,qi,key,editor)=>{const value=safeRich(editor.innerHTML);state[si].questions[qi][key]=value;const card=document.querySelector(`.kb-question[data-section=\"${si}\"][data-question=\"${qi}\"]`);if(card){const previews=card.querySelectorAll('.kb-preview-rich');const target=previews[key==='label'?0:1];if(target){target.innerHTML=value;}}syncState();};
    window.kbSet=(i,k,v)=>{clearNotice();state[i][k]=v;syncState();if(k==='title')refreshOutline()};
    window.kbSetSectionRich=(si,editor)=>{const value=safeRich(editor.innerHTML);clearNotice();state[si].description=value;syncState();};
    window.kbSetQ=(si,qi,k,v)=>{state[si].questions[qi][k]=v;if(k==='type'){state[si].questions[qi].options=state[si].questions[qi].options||[{label:''},{label:''}];state[si].questions[qi].config=state[si].questions[qi].config||{};render();return;}syncState()};
    window.kbCfg=(si,qi,k,v)=>{state[si].questions[qi].config=state[si].questions[qi].config||{};state[si].questions[qi].config[k]=v;kbRefreshAnswer(si,qi);syncState();};
    window.kbSetO=(si,qi,oi,v)=>{const q=state[si].questions[qi],old=q.options[oi].label;q.options[oi].label=v;if(old&&q.config?.note_when===old)q.config.note_when=v;const noteOption=el(`kbn-${si}-${qi}`)?.options[oi+1];if(noteOption){noteOption.value=v;noteOption.text=v||'(belum diisi)';}kbRefreshAnswer(si,qi);syncState()};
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
    window.kbMoveQ=(si,qi,d)=>{const a=state[si].questions,j=qi+d;if(j<0||j>=a.length)return;[a[qi],a[j]]=[a[j],a[qi]];render();el(rowId(si,j)).scrollIntoView({block:'nearest'});};
    window.kbAddO=(si,qi)=>{const options=state[si].questions[qi].options;options.push({label:''});render();el(`kbo-${si}-${qi}-${options.length-1}`)?.focus();};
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
    el('kbSettings').addEventListener('input',()=>{isSettingsDirty=true;});
    const warnBeforeLeaving=event=>{if(!document.body.contains(builder)){window.removeEventListener('beforeunload',warnBeforeLeaving);return;}if(!isSubmitting&&isDirty())event.preventDefault();};
    window.addEventListener('beforeunload',warnBeforeLeaving);
    if(el('kbScheme').dataset.touched!=='1'&&!el('kbScheme').value)syncScheme();else filterSchemeOptions();
    syncUsage();
    if(!@json($isEdit)) openQuestion=state[0]?.questions?.[0]??null;
    render();
    savedState=JSON.stringify(state);
})();
</script>
