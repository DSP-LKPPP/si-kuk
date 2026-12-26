@props(['tickets'])

@php
    use App\Enums\Support\SupportTicketArea;
    use App\Enums\Support\SupportTicketCategory;
    use App\Enums\Support\SupportTicketStatus;

    $selectedCategory = SupportTicketCategory::tryFrom((string) old('category')) ?? SupportTicketCategory::Problem;
    $content = $selectedCategory->formContent();
    $formContents = collect(SupportTicketCategory::cases())->mapWithKeys(fn (SupportTicketCategory $category): array => [$category->value => $category->formContent()]);
    $icons = [
        'problem' => 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
        'bug' => 'M8 7a4 4 0 0 1 8 0M7 9h10v5a5 5 0 0 1-10 0V9Zm5 0v10M3 13h4m10 0h4M4 7l3 3m13-3-3 3M4 20l3.5-3M20 20l-3.5-3',
        'innovation' => 'M9 18h6m-5 3h4M8.5 14.5a6 6 0 1 1 7 0c-.6.5-1 1.2-1 2v.5h-5v-.5c0-.8-.4-1.5-1-2Z',
    ];
    $isFinished = fn (SupportTicketStatus $status): bool => in_array($status, [SupportTicketStatus::Resolved, SupportTicketStatus::Rejected], true);
@endphp

<style>
    .support [hidden]{display:none!important}.support{--tone:var(--amber);--tone-soft:var(--amber-soft);--bug:#c4320a;--bug-soft:#fff1ec;display:grid;grid-template-columns:minmax(0,1.9fr) minmax(250px,1fr);gap:18px;align-items:start}
    :root[data-theme="dark"] .support{--bug:#ff9c7a;--bug-soft:#3b2119}@media(prefers-color-scheme:dark){:root[data-theme="system"] .support{--bug:#ff9c7a;--bug-soft:#3b2119}}
    .support .tone-problem,.support[data-category="problem"]{--tone:var(--amber);--tone-soft:var(--amber-soft)}.support .tone-bug,.support[data-category="bug"]{--tone:var(--bug);--tone-soft:var(--bug-soft)}.support .tone-innovation,.support[data-category="innovation"]{--tone:var(--green);--tone-soft:var(--green-soft)}
    .support-form{display:grid;gap:20px}.support-form fieldset{border:0;margin:0;padding:0;min-width:0}.support-form legend,.support-label{padding:0;margin-bottom:7px;font-size:13px;font-weight:750;display:block}.support-label small{font-weight:500;font-size:12px;color:var(--muted)}
    .support-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.support-option{position:relative;display:flex;flex-direction:column;gap:10px;padding:14px;border:1px solid var(--line);border-radius:14px;cursor:pointer;transition:border-color .18s,background .18s}.support-option:hover{border-color:var(--tone)}.support-option input{position:absolute;opacity:0}.support-option strong{display:block;font-size:14px}.support-option small{display:block;margin-top:2px;color:var(--muted);font-size:12px;line-height:1.45}.support-option:has(input:checked){border-color:var(--tone);background:var(--tone-soft);box-shadow:inset 0 0 0 1px var(--tone)}.support-option:has(input:focus-visible){outline:3px solid #8bb5ff;outline-offset:2px}
    .support-icon{width:36px;height:36px;flex:none;display:grid;place-items:center;border-radius:11px;background:var(--tone-soft);color:var(--tone)}
    .support-input{width:100%;border:1px solid var(--line);border-radius:11px;background:var(--canvas);color:var(--ink);padding:11px 12px;font:inherit;transition:border-color .18s}.support-input::placeholder{color:var(--muted);opacity:.85}.support-input:focus{outline:2px solid #8bb5ff;border-color:#8bb5ff}.support-input[aria-invalid="true"]{border-color:#d92d20}textarea.support-input{min-height:120px;resize:vertical}textarea.support-input.is-short{min-height:112px}
    .support-under{display:flex;justify-content:space-between;gap:12px;margin-top:6px;color:var(--muted);font-size:12px}.support-error{display:block;margin-top:6px;color:#d92d20;font-size:12px}:root[data-theme="dark"] .support-error{color:#ff9b93}
    .support-extra{display:grid;gap:20px;animation:support-in .28s ease-out}@keyframes support-in{from{opacity:0;transform:translateY(6px)}}
    .support-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}.support-actions .btn{margin:0}.support-actions .btn:disabled{opacity:.65;cursor:progress}.support-actions span{color:var(--muted);font-size:12px}
    .support-aside{display:grid;gap:18px}.support-aside h2{margin:0;font-size:15px}.support-tips-head{display:flex;align-items:center;gap:11px}.support-tips{display:grid;gap:9px;margin:14px 0 0;padding-left:18px;color:var(--muted);font-size:13px}.support-tips li::marker{color:var(--tone)}
    .support-flow{display:grid;gap:14px;margin:14px 0 0;padding:0;list-style:none}.support-flow li{font-size:13px;color:var(--muted)}.support-flow strong{display:block;color:var(--ink)}
    .support-history{margin-top:34px}.support-filters{display:flex;gap:7px;flex-wrap:wrap}.support-filters[hidden],.support-ticket[hidden]{display:none}.support-filter{min-height:36px;padding:0 13px;border:1px solid var(--line);border-radius:999px;background:var(--paper);color:var(--muted);font-size:12px;font-weight:700}.support-filter[aria-pressed="true"]{border-color:var(--brand);background:var(--brand-soft);color:var(--brand)}.support-filter:focus-visible,.support-ticket summary:focus-visible{outline:3px solid #8bb5ff;outline-offset:2px}
    .support-list{display:grid;gap:10px}.help-card.support-ticket{padding:0}.support-ticket summary{display:flex;align-items:center;gap:12px;padding:15px 18px;cursor:pointer;list-style:none;border-radius:17px}.support-ticket summary::-webkit-details-marker{display:none}.support-ticket-title{flex:1;min-width:0}.support-ticket-title strong{display:block;font-size:14px;overflow-wrap:anywhere}.support-ticket-title small{color:var(--muted);font-size:12px}.support-chevron{color:var(--muted);transition:transform .2s}.support-ticket[open] .support-chevron{transform:rotate(180deg)}
    .support-ticket-body{padding:0 18px 18px}.support-ticket-body p{margin:0;font-size:13px;white-space:pre-line;overflow-wrap:anywhere}.support-ticket-body dl{margin:14px 0 0;display:grid;gap:10px}.support-ticket-body dt{font-size:12px;font-weight:750}.support-ticket-body dd{margin:2px 0 0;color:var(--muted);font-size:13px;white-space:pre-line;overflow-wrap:anywhere}
    .support-progress{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin:0 0 16px;padding:0;list-style:none}.support-progress li{padding-top:7px;border-top:3px solid var(--line);color:var(--muted);font-size:12px}.support-progress li.is-done{border-color:var(--brand);color:var(--ink);font-weight:700}
    .support-response{margin-top:16px;padding:13px 15px;border-radius:12px;background:var(--brand-soft)}.support-response strong{font-size:13px}.support-response p{margin-top:4px;color:var(--ink)}
    .status-pill.is-info{background:var(--brand-soft);color:var(--brand)}.status-pill.is-warning{background:var(--amber-soft);color:var(--amber)}.status-pill.is-gray{background:var(--canvas);color:var(--muted)}
    @media(max-width:899px){.support{grid-template-columns:minmax(0,1fr)}}
    @media(max-width:600px){.support-options{grid-template-columns:1fr}.support-option{flex-direction:row;align-items:center;padding:12px}.support-actions .btn{width:100%}.support-input{font-size:16px}.support-history .section-heading{align-items:flex-start;flex-direction:column}.support-ticket summary{flex-wrap:wrap}.support-ticket-title{flex-basis:calc(100% - 60px)}.support-chevron{margin-left:auto}}
    @media(prefers-reduced-motion:reduce){.support-extra{animation:none}.support-chevron{transition:none}}
</style>

<div class="page-heading"><div><span class="eyebrow">Pusat bantuan</span><h1>Ada yang bisa kami bantu?</h1><p>Laporkan masalah atau bug, atau usulkan inovasi untuk portal ini.</p></div></div>

<div class="support" data-support data-category="{{ $selectedCategory->value }}">
    <section class="help-card" aria-label="Kirim laporan">
        <form method="post" action="{{ route('portal.support.store') }}" class="support-form" data-support-form data-draft-key="support-draft-{{ auth()->id() }}" data-restored="{{ $errors->support->any() ? '1' : '0' }}" data-sent="{{ session()->has('status') ? '1' : '0' }}">
            @csrf
            <fieldset>
                <legend>Apa yang ingin Anda sampaikan?</legend>
                <div class="support-options">
                    @foreach(SupportTicketCategory::cases() as $category)
                        <label class="support-option tone-{{ $category->value }}">
                            <input type="radio" name="category" value="{{ $category->value }}" required @checked($selectedCategory === $category)>
                            <span class="support-icon" aria-hidden="true"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$category->value] }}"/></svg></span>
                            <span><strong>{{ $category->getLabel() }}</strong><small>{{ $category->description() }}</small></span>
                        </label>
                    @endforeach
                </div>
                @error('category', 'support')<span class="support-error" role="alert">{{ $message }}</span>@enderror
            </fieldset>

            <div>
                <label class="support-label" for="supportSubject">Judul</label>
                <input class="support-input" id="supportSubject" type="text" name="subject" maxlength="150" required value="{{ old('subject') }}" placeholder="{{ $content['subjectPlaceholder'] }}" @error('subject', 'support') aria-invalid="true" @enderror>
                @error('subject', 'support')<span class="support-error" role="alert">{{ $message }}</span>@enderror
            </div>

            <div>
                <label class="support-label" for="supportArea">Bagian portal <small>(opsional)</small></label>
                <select class="support-input" id="supportArea" name="area">
                    <option value="">Pilih bagian yang terkait</option>
                    @foreach(SupportTicketArea::cases() as $area)
                        <option value="{{ $area->value }}" @selected(old('area') === $area->value)>{{ $area->getLabel() }}</option>
                    @endforeach
                </select>
                @error('area', 'support')<span class="support-error" role="alert">{{ $message }}</span>@enderror
            </div>

            <div>
                <label class="support-label" for="supportMessage" data-support-message-label>{{ $content['messageLabel'] }}</label>
                <textarea class="support-input" id="supportMessage" name="message" minlength="10" maxlength="5000" required aria-describedby="supportMessageHint" placeholder="{{ $content['messagePlaceholder'] }}" @error('message', 'support') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                <div class="support-under"><span id="supportMessageHint">Minimal 10 karakter</span><span data-support-counter></span></div>
                @error('message', 'support')<span class="support-error" role="alert">{{ $message }}</span>@enderror
            </div>

            @foreach(SupportTicketCategory::cases() as $category)
                <div class="support-extra" data-support-extra="{{ $category->value }}" @if($selectedCategory !== $category) hidden @endif>
                    @foreach($category->detailFields() as $key => $field)
                        <div>
                            <label class="support-label" for="supportDetail-{{ $key }}">{{ $field['label'] }} <small>(opsional)</small></label>
                            <textarea class="support-input is-short" id="supportDetail-{{ $key }}" name="details[{{ $key }}]" maxlength="2000" placeholder="{{ $field['placeholder'] }}" @disabled($selectedCategory !== $category)>{{ is_string(old("details.{$key}")) ? old("details.{$key}") : '' }}</textarea>
                            @error("details.{$key}", 'support')<span class="support-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="support-actions">
                <button type="submit" class="btn btn-primary" data-support-submit>{{ $content['submitLabel'] }}</button>
                <span data-support-extra="bug" @if($selectedCategory !== SupportTicketCategory::Bug) hidden @endif>Jenis peramban Anda ikut dikirim untuk membantu penelusuran.</span>
            </div>
        </form>
    </section>

    <aside class="support-aside">
        <section class="help-card">
            <div class="support-tips-head"><span class="support-icon" aria-hidden="true"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path data-support-icon d="{{ $icons[$selectedCategory->value] }}"/></svg></span><h2 data-support-tips-title>{{ $content['tipsTitle'] }}</h2></div>
            <ul class="support-tips" data-support-tips>@foreach($content['tips'] as $tip)<li>{{ $tip }}</li>@endforeach</ul>
        </section>
        <section class="help-card">
            <h2>Setelah dikirim</h2>
            <ol class="support-flow">
                <li><strong>Laporan tercatat</strong>Muncul di daftar Laporan Anda.</li>
                <li><strong>Ditinjau tim</strong>Status berubah saat mulai diproses.</li>
                <li><strong>Ada tanggapan</strong>Balasan tim tampil di laporan yang sama.</li>
            </ol>
        </section>
    </aside>
</div>

<section class="support-history" data-support-history>
    <div class="section-heading">
        <div><h2>Laporan Anda</h2><p>Status dan tanggapan untuk 20 laporan terakhir.</p></div>
        @if($tickets->isNotEmpty())
            @php($finishedCount = $tickets->filter(fn ($ticket): bool => $isFinished($ticket->status))->count())
            <div class="support-filters" role="group" aria-label="Saring laporan" hidden>
                <button type="button" class="support-filter" data-filter="all" aria-pressed="true">Semua ({{ $tickets->count() }})</button>
                <button type="button" class="support-filter" data-filter="open" aria-pressed="false">Berjalan ({{ $tickets->count() - $finishedCount }})</button>
                <button type="button" class="support-filter" data-filter="finished" aria-pressed="false">Ditutup ({{ $finishedCount }})</button>
            </div>
        @endif
    </div>
    @if($tickets->isEmpty())
        <div class="empty-state"><h3>Belum ada laporan</h3><p>Laporan yang Anda kirim akan tercatat di sini.</p></div>
    @else
        <div class="support-list">
            @foreach($tickets as $ticket)
                @php($stage = $isFinished($ticket->status) ? 3 : ($ticket->status === SupportTicketStatus::InProgress ? 2 : 1))
                <details class="help-card support-ticket" data-state="{{ $stage === 3 ? 'finished' : 'open' }}" @if($loop->first) open @endif>
                    <summary>
                        <span class="support-ticket-title"><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->category->getLabel() }}@if($ticket->area) · {{ $ticket->area->getLabel() }}@endif · {{ $ticket->created_at->translatedFormat('d M Y, H.i') }}</small></span>
                        <span class="status-pill is-{{ $ticket->status->getColor() }}">{{ $ticket->status->getLabel() }}</span>
                        <svg class="support-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="support-ticket-body">
                        <ol class="support-progress" aria-label="Tahap laporan">
                            @foreach(['Terkirim', 'Diproses', $ticket->status === SupportTicketStatus::Rejected ? 'Tidak dilanjutkan' : 'Selesai'] as $step)
                                <li class="{{ $loop->iteration <= $stage ? 'is-done' : '' }}" @if($loop->iteration === $stage) aria-current="step" @endif>{{ $step }}</li>
                            @endforeach
                        </ol>
                        <p>{{ $ticket->message }}</p>
                        @php($filledDetails = array_filter($ticket->category->detailFields(), fn (string $key): bool => filled($ticket->details[$key] ?? null), ARRAY_FILTER_USE_KEY))
                        @if($filledDetails)
                            <dl>@foreach($filledDetails as $key => $field)<div><dt>{{ $field['label'] }}</dt><dd>{{ $ticket->details[$key] }}</dd></div>@endforeach</dl>
                        @endif
                        @if(filled($ticket->admin_response))
                            <div class="support-response"><strong>Tanggapan tim</strong><p>{{ $ticket->admin_response }}</p></div>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
        <div class="empty-state" data-support-filter-empty hidden><h3>Tidak ada laporan di kelompok ini</h3></div>
    @endif
</section>

<script>
    (() => {
        const root = document.querySelector('[data-support]');
        const form = root.querySelector('[data-support-form]');
        const contents = {{ Illuminate\Support\Js::from($formContents) }};
        const icons = {{ Illuminate\Support\Js::from($icons) }};
        const message = form.elements.message;
        const counter = form.querySelector('[data-support-counter]');
        const submit = form.querySelector('[data-support-submit]');
        const number = new Intl.NumberFormat('id-ID');

        const updateCounter = () => {
            counter.textContent = `${number.format(message.value.length)} / ${number.format(message.maxLength)}`;
        };

        const showCategory = () => {
            const category = form.elements.category.value;
            const content = contents[category];
            root.dataset.category = category;
            form.elements.subject.placeholder = content.subjectPlaceholder;
            message.placeholder = content.messagePlaceholder;
            form.querySelector('[data-support-message-label]').textContent = content.messageLabel;
            submit.textContent = content.submitLabel;
            root.querySelector('[data-support-icon]').setAttribute('d', icons[category]);
            root.querySelector('[data-support-tips-title]').textContent = content.tipsTitle;
            root.querySelector('[data-support-tips]').replaceChildren(...content.tips.map((tip) => {
                const item = document.createElement('li');
                item.textContent = tip;
                return item;
            }));
            form.querySelectorAll('[data-support-extra]').forEach((extra) => {
                extra.hidden = extra.dataset.supportExtra !== category;
                extra.querySelectorAll('textarea').forEach((field) => { field.disabled = extra.hidden; });
            });
        };

        // Draf hanya bertahan selama tab ini terbuka. Penyimpanan bisa diblokir peramban, jadi kegagalannya diabaikan.
        const draftKey = form.dataset.draftKey;
        const draftFields = () => [...form.elements].filter((field) => field.name && field.name !== '_token' && field.type !== 'radio');
        const saveDraft = () => {
            try {
                const values = Object.fromEntries(draftFields().map((field) => [field.name, field.value]));
                sessionStorage.setItem(draftKey, JSON.stringify({ ...values, category: form.elements.category.value }));
            } catch {}
        };
        try {
            if (form.dataset.sent === '1') {
                sessionStorage.removeItem(draftKey);
            } else if (form.dataset.restored !== '1') {
                const draft = JSON.parse(sessionStorage.getItem(draftKey) ?? 'null');
                if (draft) {
                    draftFields().forEach((field) => { field.value = draft[field.name] ?? ''; });
                    if (contents[draft.category]) form.elements.category.value = draft.category;
                }
            }
        } catch {}

        form.addEventListener('change', (event) => {
            if (event.target.name === 'category') showCategory();
            saveDraft();
        });
        form.addEventListener('input', () => { updateCounter(); saveDraft(); });
        form.addEventListener('submit', () => {
            submit.disabled = true;
            submit.textContent = 'Mengirim…';
        });
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            showCategory();
            updateCounter();
        });
        showCategory();
        updateCounter();
        form.querySelector('[aria-invalid="true"]')?.focus();

        const history = document.querySelector('[data-support-history]');
        const filters = history.querySelector('.support-filters');
        if (filters) {
            const tickets = [...history.querySelectorAll('.support-ticket')];
            filters.hidden = tickets.length < 2;
            filters.addEventListener('click', (event) => {
                const button = event.target.closest('[data-filter]');
                if (!button) return;
                filters.querySelectorAll('[data-filter]').forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
                tickets.forEach((ticket) => { ticket.hidden = button.dataset.filter !== 'all' && ticket.dataset.state !== button.dataset.filter; });
                history.querySelector('[data-support-filter-empty]').hidden = tickets.some((ticket) => !ticket.hidden);
            });
        }
    })();
</script>
