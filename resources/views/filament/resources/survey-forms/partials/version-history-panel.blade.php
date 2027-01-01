@php
    /** @var list<array<string, mixed>> $versionHistory */
    $versionHistory = array_map(fn (array $item): array => [
        ...$item,
        'preview_url' => route('admin.survey-forms.preview', ['surveyForm' => $form, 'version' => $item['id']]),
    ], $versionHistory ?? []);
@endphp

<style>
    .vh { --vh-card: var(--kb-card, #fff); --vh-line: var(--kb-line, #e5e7eb); --vh-text: var(--kb-text, #0f172a); --vh-muted: var(--kb-muted, #64748b); --vh-accent: var(--kb-primary, #2563eb); --vh-add: #15803d; --vh-edit: #b45309; --vh-del: #dc2626; margin-top: 16px; overflow: hidden; border: 1px solid var(--vh-line); border-radius: 16px; background: var(--vh-card); color: var(--vh-text); font-size: 13px; line-height: 1.5; container-type: inline-size; }
    .dark .vh { --vh-add: #86efac; --vh-edit: #fcd34d; --vh-del: #fca5a5; }
    :where(.vh) :where(h2, h3, p, ol, ul) { margin: 0; padding: 0; list-style: none; }
    .vh button { font: inherit; color: inherit; cursor: pointer; }
    .vh :is(button, select, input, a):focus-visible { outline: 2px solid var(--vh-accent); outline-offset: 2px; }
    .vh-head { padding: 18px 22px; border-bottom: 1px solid var(--vh-line); }
    .vh-head h2 { font-size: 18px; font-weight: 750; }
    .vh-muted { color: var(--vh-muted); }
    .vh-layout { display: grid; grid-template-columns: 236px minmax(0, 1fr); }

    .vh-rail { padding: 14px 10px; border-right: 1px solid var(--vh-line); background: color-mix(in srgb, var(--vh-muted) 5%, var(--vh-card)); }
    .vh-rail ol { max-height: 620px; padding: 1px; overflow-y: auto; scrollbar-width: thin; }
    .vh-rail li { position: relative; }
    .vh-rail li:not(:last-child)::before { position: absolute; top: 28px; bottom: -18px; left: 19px; width: 2px; background: var(--vh-line); content: ""; }
    .vh-stop { position: relative; display: grid; grid-template-columns: 20px minmax(0, 1fr); gap: 10px; width: 100%; padding: 10px; border: 0; border-radius: 12px; background: transparent; text-align: left; transition: background-color .15s; }
    .vh-stop:hover { background: color-mix(in srgb, var(--vh-muted) 10%, transparent); }
    .vh-stop[aria-pressed="true"] { background: var(--vh-card); box-shadow: 0 0 0 1px var(--vh-line), 0 6px 16px -8px #0f172a40; }
    .vh-node { width: 14px; height: 14px; margin: 3px; border: 3px solid var(--vh-tone); border-radius: 50%; background: var(--vh-card); box-shadow: 0 0 0 3px var(--vh-card); }
    .is-published { --vh-tone: #16a34a; }
    .is-draft { --vh-tone: #f59e0b; }
    .is-archived { --vh-tone: #94a3b8; }
    .is-published .vh-node { background: var(--vh-tone); }
    .vh-stop strong { font-weight: 700; }
    .vh-stop small { display: block; color: var(--vh-muted); font-size: 12px; }
    .vh-row { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; }
    .vh-status { display: inline-flex; padding: 1px 8px; border-radius: 99px; background: color-mix(in srgb, var(--vh-tone) 16%, transparent); font-size: 11.5px; font-weight: 650; }
    .vh-meter { display: flex; gap: 2px; height: 5px; margin-top: 7px; }
    .vh-meter i { min-width: 5px; border-radius: 9px; }
    .vh-meter .add { background: #16a34a; } .vh-meter .edit { background: #f59e0b; } .vh-meter .del { background: #ef4444; }
    .vh-hint { padding: 12px 10px 4px; color: var(--vh-muted); font-size: 12px; }

    .vh-detail { min-width: 0; padding: 20px 22px 22px; }
    .vh-title { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px; }
    .vh-title h3 { font-size: 20px; font-weight: 750; line-height: 1.3; }
    .vh-try { display: inline-flex; align-items: center; min-height: 38px; padding: 0 14px; border: 1px solid var(--vh-line); border-radius: 10px; font-weight: 650; }
    .vh-try:hover { background: color-mix(in srgb, var(--vh-muted) 9%, transparent); }
    .vh-note { margin-top: 14px; padding: 11px 14px; border-radius: 11px; background: color-mix(in srgb, var(--vh-muted) 9%, transparent); overflow-wrap: anywhere; }
    .vh-note b { display: block; font-size: 12px; font-weight: 600; color: var(--vh-muted); }
    .vh-compare { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 18px; }
    .vh-compare select, .vh-search { min-height: 38px; border: 1px solid var(--vh-line); border-radius: 10px; background-color: var(--vh-card); color: var(--vh-text); font: inherit; }
    .vh-compare select { padding: 0 34px 0 12px; }
    .vh-search { flex: 1 1 170px; min-width: 0; padding: 0 12px; }
    .vh-filters { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .vh-filters button { min-height: 36px; padding: 0 13px; border: 1px solid var(--vh-line); border-radius: 99px; background: transparent; font-weight: 600; transition: background-color .15s; }
    .vh-filters button:hover:not(:disabled) { background: color-mix(in srgb, var(--vh-muted) 9%, transparent); }
    .vh-filters button[aria-pressed="true"] { border-color: var(--vh-text); background: var(--vh-text); color: var(--vh-card); }
    .vh-filters button:disabled { opacity: .45; cursor: default; }
    .vh-filters span { margin-left: 4px; font-variant-numeric: tabular-nums; }

    .vh-list { margin-top: 14px; transition: opacity .15s; }
    .vh-list.is-loading { opacity: .4; }
    .vh-change { display: grid; grid-template-columns: 26px minmax(0, 1fr); gap: 12px; padding: 13px 0; border-top: 1px solid var(--vh-line); overflow-wrap: anywhere; }
    .vh-sign { display: grid; place-items: center; width: 26px; height: 26px; border-radius: 8px; background: color-mix(in srgb, currentColor 13%, transparent); font-size: 15px; font-weight: 700; }
    .vh-sign.add { color: var(--vh-add); } .vh-sign.edit { color: var(--vh-edit); } .vh-sign.del { color: var(--vh-del); }
    .vh-label { font-size: 13.5px; font-weight: 550; }
    .vh-label del { padding: 0 2px; border-radius: 4px; background: color-mix(in srgb, #ef4444 14%, transparent); color: var(--vh-del); }
    .vh-label ins { padding: 0 2px; border-radius: 4px; background: color-mix(in srgb, #16a34a 16%, transparent); color: var(--vh-add); text-decoration: none; }
    .vh-label.is-removed { color: var(--vh-muted); text-decoration: line-through; }
    .vh-meta { margin-top: 2px; color: var(--vh-muted); font-size: 12px; }
    .vh-points { margin-top: 5px; }
    .vh-points li { position: relative; padding-left: 14px; }
    .vh-points li::before { position: absolute; left: 2px; content: "·"; font-weight: 800; }
    .vh-empty { padding: 26px 0; border-top: 1px solid var(--vh-line); color: var(--vh-muted); text-align: center; }
    .vh-link { min-height: 36px; padding: 0; border: 0; background: none; font-weight: 650; text-decoration: underline; text-underline-offset: 3px; }

    .vh-section > button { display: grid; grid-template-columns: minmax(0, 1fr) auto 16px; align-items: center; gap: 12px; width: 100%; padding: 12px 0; border: 0; border-top: 1px solid var(--vh-line); background: none; text-align: left; font-weight: 600; }
    .vh-section svg { width: 16px; height: 16px; transition: transform .18s; }
    .vh-section [aria-expanded="true"] svg { transform: rotate(180deg); }
    .vh-section ol { padding: 0 0 12px 24px; list-style: decimal; }
    .vh-section ol li { padding: 3px 0 3px 4px; overflow-wrap: anywhere; }

    @container (max-width: 640px) {
        .vh-layout { grid-template-columns: minmax(0, 1fr); }
        .vh-rail { padding: 10px; border-right: 0; border-bottom: 1px solid var(--vh-line); }
        .vh-rail ol { display: flex; gap: 6px; overflow-x: auto; padding: 2px; scrollbar-width: thin; }
        .vh-rail li { flex: 0 0 196px; }
        .vh-rail li::before { display: none; }
        .vh-detail { padding: 18px 16px; }
        .vh-head { padding: 16px; }
    }
    @media (prefers-reduced-motion: reduce) { .vh * { transition: none !important; } }
</style>
<script>
    window.kukVersionHistory = versions => ({
        versions,
        selectedId: versions[0]?.id ?? null,
        baseId: null,
        diff: versions[0]?.diff ?? null,
        filter: 'all',
        search: '',
        isExpanded: false,
        openSection: null,
        isLoading: false,
        hasError: false,
        cache: {},
        pageSize: 8,

        init() { this.select(this.selectedId); },
        get selected() { return this.versions.find(version => version.id === this.selectedId) ?? {}; },
        get olderVersions() { return this.versions.filter(version => version.version < this.selected.version); },
        statusLabel: status => ({ published: 'Tayang', draft: 'Draf', archived: 'Diarsipkan' })[status] ?? status,
        select(id) {
            this.selectedId = id;
            this.openSection = null;
            this.compareWith(this.olderVersions[0]?.id ?? null);
        },
        move(step) {
            const next = this.versions[this.versions.findIndex(version => version.id === this.selectedId) + step];
            if (!next) return;
            this.select(next.id);
            this.$nextTick(() => this.$refs.rail.querySelector('[aria-pressed="true"]')?.focus());
        },
        async compareWith(baseId) {
            this.baseId = baseId;
            this.filter = 'all';
            this.search = '';
            this.isExpanded = false;
            this.hasError = false;
            this.isLoading = false;
            const id = this.selectedId, key = `${baseId}-${id}`;
            if (baseId === (this.olderVersions[0]?.id ?? null)) { this.diff = this.selected.diff; return; }
            if (!this.cache[key]) {
                this.isLoading = true;
                try { this.cache[key] = await this.fetchDiff(baseId, id); } catch { /* Ditampilkan lewat hasError. */ }
                if (this.baseId !== baseId || this.selectedId !== id) return;
                this.isLoading = false;
            }
            this.hasError = !this.cache[key];
            this.diff = this.cache[key] ?? null;
        },
        fetchDiff(baseId, id) { return this.$wire.compareFormVersions(baseId, id); },

        /* Pertanyaan dan bagian dijadikan satu daftar agar bisa disaring dan dicari bersama. */
        get changes() {
            const diff = this.diff;
            if (!diff || diff.is_initial) return [];
            const question = (kind, item) => ({ kind, label: item.label, before: item.previous_label, meta: `${item.section} · ${item.type}`, points: (item.changes ?? []).filter(point => !item.previous_label || !point.startsWith('Teks pertanyaan diubah')) });
            const section = (kind, item) => ({ kind, label: item.after ?? item.title, before: item.before !== item.after ? item.before : null, meta: item.question_count === undefined ? 'Bagian' : `Bagian · ${item.question_count} pertanyaan`, points: (item.changes ?? []).filter(point => !point.startsWith('Judul bagian diubah')) });
            return [
                ...diff.added_sections.map(item => section('add', item)), ...diff.added_questions.map(item => question('add', item)),
                ...diff.modified_sections.map(item => section('edit', item)), ...diff.modified_questions.map(item => question('edit', item)),
                ...diff.removed_sections.map(item => section('del', item)), ...diff.removed_questions.map(item => question('del', item)),
            ].map((change, key) => ({ ...change, key }));
        },
        get filters() {
            const count = kind => this.changes.filter(change => change.kind === kind).length;
            return [['all', 'Semua', this.changes.length], ['add', 'Ditambah', count('add')], ['edit', 'Diubah', count('edit')], ['del', 'Dihapus', count('del')]].map(([key, label, total]) => ({ key, label, total }));
        },
        get matches() {
            const term = this.search.trim().toLowerCase();
            return this.changes.filter(change => (this.filter === 'all' || change.kind === this.filter) && (!term || [change.label, change.before, change.meta, ...change.points].join(' ').toLowerCase().includes(term)));
        },
        get visible() { return this.isExpanded ? this.matches : this.matches.slice(0, this.pageSize); },
        get sections() {
            return (this.diff?.added_sections ?? []).map((section, index) => ({ ...section, index, questions: this.diff.added_questions.filter(question => question.section === section.title) }));
        },
        meter(version) {
            if (version.diff.is_initial) return [];
            const counts = version.diff.counts;
            return [['add', counts.added_questions + counts.added_sections], ['edit', counts.modified_questions + counts.modified_sections], ['del', counts.removed_questions + counts.removed_sections]].filter(([, total]) => total > 0).map(([kind, total]) => ({ kind, total }));
        },
        railNote(version) {
            if (version.diff.is_initial) return `Versi awal · ${version.diff.counts.total_questions} pertanyaan`;
            const total = this.meter(version).reduce((sum, part) => sum + part.total, 0);
            return total ? `${total} perubahan` : 'Penyesuaian kecil';
        },
        /* Beda per kata (LCS), supaya kata yang berubah langsung terlihat. */
        words(before, after) {
            if (!before) return [{ type: 'same', text: after }];
            const a = before.split(/(\s+)/), b = after.split(/(\s+)/);
            if (a.length * b.length > 250000) return [{ type: 'del', text: before }, { type: 'same', text: ' ' }, { type: 'ins', text: after }];
            const table = Array.from({ length: a.length + 1 }, () => new Uint16Array(b.length + 1));
            for (let i = a.length - 1; i >= 0; i--) for (let j = b.length - 1; j >= 0; j--) table[i][j] = a[i] === b[j] ? table[i + 1][j + 1] + 1 : Math.max(table[i + 1][j], table[i][j + 1]);
            const parts = [];
            let i = 0, j = 0, removed = '', added = '';
            const flush = () => { if (removed) parts.push({ type: 'del', text: removed }); if (added) parts.push({ type: 'ins', text: added }); removed = added = ''; };
            while (i < a.length || j < b.length) {
                /* Spasi di antara kata yang sama-sama berubah ikut digabung agar tidak terpotong-potong. */
                const isBridge = a[i] === b[j] && /^\s+$/.test(a[i] ?? '') && (removed || added) && a[i + 1] !== b[j + 1];
                if (i < a.length && j < b.length && a[i] === b[j] && !isBridge) { flush(); parts.push({ type: 'same', text: a[i] }); i++; j++; }
                else if (isBridge) { if (removed) removed += a[i]; if (added) added += b[j]; if (!removed || !added) { flush(); } i++; j++; }
                else if (j >= b.length || (i < a.length && table[i + 1][j] >= table[i][j + 1])) removed += a[i++];
                else added += b[j++];
            }
            flush();
            return parts;
        },
    });
</script>

<section class="vh" aria-labelledby="versionHistoryTitle" wire:ignore x-data="kukVersionHistory(@js($versionHistory))">
    <div class="vh-head">
        <h2 id="versionHistoryTitle">Riwayat versi</h2>
        <p class="vh-muted">Pilih versi untuk melihat apa yang berubah, siapa yang menerbitkan, dan catatannya.</p>
    </div>

    @if ($versionHistory === [])
        <p class="vh-empty">Belum ada riwayat versi pada template ini.</p>
    @else
        <div class="vh-layout">
            <nav class="vh-rail" aria-label="Daftar versi" x-ref="rail" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)">
                <ol>
                    <template x-for="version in versions" :key="version.id">
                        <li :class="`is-${version.status}`">
                            <button class="vh-stop" type="button" :aria-pressed="String(version.id === selectedId)" @click="select(version.id)">
                                <span class="vh-node" aria-hidden="true"></span>
                                <span>
                                    <span class="vh-row"><strong x-text="`Versi ${version.version}`"></strong><span class="vh-status" x-text="statusLabel(version.status)"></span></span>
                                    <small x-text="version.published_at ?? version.updated_at"></small>
                                    <small x-text="railNote(version)"></small>
                                    <span class="vh-meter" aria-hidden="true" x-show="meter(version).length"><template x-for="part in meter(version)" :key="part.kind"><i :class="part.kind" :style="`flex:${part.total}`"></i></template></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ol>
                @if (count($versionHistory) === 1)
                    <p class="vh-hint">Versi berikutnya muncul di sini setelah pertanyaan diubah dan disimpan.</p>
                @endif
            </nav>

            <div class="vh-detail" aria-live="polite">
                <div class="vh-title" :class="`is-${selected.status}`">
                    <div>
                        <div class="vh-row"><h3 x-text="`Versi ${selected.version}`"></h3><span class="vh-status" x-text="statusLabel(selected.status)"></span></div>
                        <p class="vh-muted" x-text="selected.published_at ? `Terbit ${selected.published_at}${selected.publisher_name ? ` oleh ${selected.publisher_name}` : ''}` : `Disimpan ${selected.updated_at}, belum diterbitkan`"></p>
                        <p class="vh-muted" x-text="`${selected.diff?.counts.total_questions} pertanyaan · ${selected.diff?.counts.total_sections} bagian · ${selected.submissions_count ? `${selected.submissions_count} jawaban masuk` : 'belum ada jawaban'}`"></p>
                    </div>
                    <a class="vh-try" :href="selected.preview_url" target="_blank" rel="noopener">Coba isi versi ini</a>
                </div>

                <p class="vh-note" x-show="selected.published_at && selected.change_summary"><b>Catatan penerbitan</b><span x-text="selected.change_summary"></span></p>

                <template x-if="olderVersions.length">
                    <div>
                        <div class="vh-compare">
                            <label for="versionHistoryBase">Dibandingkan dengan</label>
                            <select id="versionHistoryBase" @change="compareWith(Number($event.target.value))">
                                <template x-for="version in olderVersions" :key="version.id"><option :value="version.id" :selected="version.id === baseId" x-text="`Versi ${version.version}`"></option></template>
                            </select>
                            <input class="vh-search" type="search" x-model="search" x-show="changes.length > 5" placeholder="Cari pertanyaan" aria-label="Cari di daftar perubahan">
                        </div>
                        <div class="vh-filters" role="group" aria-label="Saring perubahan">
                            <template x-for="item in filters" :key="item.key"><button type="button" :aria-pressed="String(filter === item.key)" :disabled="!item.total" @click="filter = item.key; isExpanded = false">
                                <b x-text="item.label"></b><span x-text="item.total"></span>
                            </button></template>
                        </div>
                        <ul class="vh-list" :class="{ 'is-loading': isLoading }" :aria-busy="String(isLoading)">
                            <template x-for="change in visible" :key="`${selectedId}-${baseId}-${change.key}`">
                                <li class="vh-change">
                                    <span class="vh-sign" :class="change.kind" role="img" :aria-label="{ add: 'Ditambah', edit: 'Diubah', del: 'Dihapus' }[change.kind]" x-text="{ add: '+', edit: '~', del: '−' }[change.kind]"></span>
                                    <div>
                                        <p class="vh-label" :class="{ 'is-removed': change.kind === 'del' }"><template x-for="(part, index) in words(change.before, change.label)" :key="index"><span><template x-if="part.type === 'del'"><del x-text="part.text"></del></template><template x-if="part.type === 'ins'"><ins x-text="part.text"></ins></template><template x-if="part.type === 'same'"><span x-text="part.text"></span></template></span></template></p>
                                        <p class="vh-meta" x-text="change.meta"></p>
                                        <ul class="vh-points" x-show="change.points.length"><template x-for="(point, index) in change.points" :key="index"><li x-text="point"></li></template></ul>
                                    </div>
                                </li>
                            </template>
                            <li class="vh-empty" x-show="!visible.length && !isLoading">
                                <span x-show="hasError">Perbandingan gagal dimuat. <button class="vh-link" type="button" @click="compareWith(baseId)">Coba lagi</button></span>
                                <span x-show="!hasError && !changes.length">Tidak ada pertanyaan yang ditambah, diubah, atau dihapus.</span>
                                <span x-show="!hasError && changes.length">Tidak ada perubahan yang cocok dengan pencarian.</span>
                            </li>
                        </ul>
                        <button class="vh-link" type="button" x-show="matches.length > pageSize" @click="isExpanded = !isExpanded" x-text="isExpanded ? 'Ringkas daftar' : `Tampilkan ${matches.length - pageSize} perubahan lainnya`"></button>
                    </div>
                </template>

                <template x-if="!olderVersions.length">
                    <div class="vh-list">
                        <p class="vh-muted" style="margin-bottom:10px">Ini versi pertama, jadi belum ada pembanding. Isinya:</p>
                        <template x-for="section in sections" :key="section.index">
                            <div class="vh-section">
                                <button type="button" :aria-expanded="String(openSection === section.index)" @click="openSection = openSection === section.index ? null : section.index">
                                    <span x-text="section.title"></span><span class="vh-muted" x-text="`${section.question_count} pertanyaan`"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <ol x-show="openSection === section.index"><template x-for="(question, index) in section.questions" :key="index"><li x-text="question.label"></li></template></ol>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    @endif
</section>
