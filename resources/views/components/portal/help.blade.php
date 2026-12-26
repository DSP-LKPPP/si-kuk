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
    $finishedCount = $tickets->filter(fn ($ticket): bool => $isFinished($ticket->status))->count();
    $filters = collect([
        ['key' => 'open', 'label' => 'Berjalan', 'count' => $tickets->count() - $finishedCount],
        ['key' => 'finished', 'label' => 'Ditutup', 'count' => $finishedCount],
    ])->filter(fn (array $filter): bool => $filter['count'] > 0 && $filter['count'] < $tickets->count());
@endphp

<x-portal.hero
    eyebrow="Pusat bantuan"
    title="Ada kendala atau ide?"
    accent="Ceritakan kepada kami."
    lead="Laporkan masalah atau bug, atau usulkan inovasi untuk portal ini. Tanggapan tim tampil di halaman yang sama."
    :metrics="$tickets->isEmpty() ? [] : [
        ['value' => $tickets->count() - $finishedCount, 'label' => 'Laporan berjalan'],
        ['value' => $tickets->filter(fn ($ticket): bool => filled($ticket->admin_response))->count(), 'label' => 'Sudah ditanggapi'],
        ['value' => $finishedCount, 'label' => 'Ditutup'],
    ]"
/>

<div class="support" data-support data-category="{{ $selectedCategory->value }}">
    <section class="portal-panel" aria-label="Kirim laporan">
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
                <button type="submit" class="landing-btn landing-btn-primary" data-support-submit>{{ $content['submitLabel'] }}</button>
                <span data-support-extra="bug" @if($selectedCategory !== SupportTicketCategory::Bug) hidden @endif>Jenis peramban Anda ikut dikirim untuk membantu penelusuran.</span>
            </div>
        </form>
    </section>

    <aside class="support-aside">
        <section class="portal-panel">
            <div class="support-tips-head"><span class="support-icon" aria-hidden="true"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path data-support-icon d="{{ $icons[$selectedCategory->value] }}"/></svg></span><h2 data-support-tips-title>{{ $content['tipsTitle'] }}</h2></div>
            <ul class="support-tips" data-support-tips>@foreach($content['tips'] as $tip)<li>{{ $tip }}</li>@endforeach</ul>
        </section>
        <section class="portal-panel" data-reveal>
            <h2>Setelah dikirim</h2>
            <ol class="support-flow">
                <li><strong>Laporan tercatat</strong>Muncul di daftar Laporan Anda.</li>
                <li><strong>Ditinjau tim</strong>Status berubah saat mulai diproses.</li>
                <li><strong>Ada tanggapan</strong>Balasan tim tampil di laporan yang sama.</li>
            </ol>
        </section>
    </aside>
</div>

<section class="support-history" data-list>
    <div class="support-history-head">
        <div><h2>Laporan Anda</h2><p>Status dan tanggapan untuk 20 laporan terakhir.</p></div>
        <x-portal.list-tools :filters="$filters" label="Saring laporan" :searchable="false" />
    </div>
    @if($tickets->isEmpty())
        <x-portal.empty icon="message" title="Belum ada laporan"><p>Laporan yang Anda kirim akan tercatat di sini beserta tanggapannya.</p></x-portal.empty>
    @else
        <div class="support-list portal-accordion">
            @foreach($tickets as $ticket)
                @php($stage = $isFinished($ticket->status) ? 3 : ($ticket->status === SupportTicketStatus::InProgress ? 2 : 1))
                <details class="faq-item support-ticket" data-reveal data-list-row data-tags="{{ $stage === 3 ? 'finished' : 'open' }}" data-name="{{ mb_strtolower($ticket->subject) }}" @if($loop->first) open @endif>
                    <summary>
                        <span class="support-ticket-title"><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->category->getLabel() }}@if($ticket->area) · {{ $ticket->area->getLabel() }}@endif · {{ $ticket->created_at->translatedFormat('d M Y, H.i') }}</small></span>
                        <span class="status-pill is-{{ $ticket->status->getColor() }}">{{ $ticket->status->getLabel() }}</span>
                        <span class="faq-toggle" aria-hidden="true"><i></i><i></i></span>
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
        <x-portal.no-match>Tidak ada laporan di kelompok ini.</x-portal.no-match>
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
    })();
</script>
