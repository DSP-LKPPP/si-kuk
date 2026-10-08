@php
    $q = mb_strtolower(trim($query));
    $menuMatches = $this->menuMatches;
    $actionMatches = $this->actionMatches;
    $recentEntries = $this->recentEntries;
    $favoriteEntries = $this->favoriteEntries;
    $recordMinChars = (int) config('filament-encstudio.performance.command_palette.min_query_chars', 2);
@endphp

<div
    id="enc-command-palette"
    class="enc-command-palette"
    x-data="{
        open: false,
        selectedIndex: 0,
        previousSelectedIndex: -1,
        activeDescendant: null,
        showShortcuts: false,
        hydrated: false,
        lastHydratedSignature: '',
        lastFocusedElement: null,
        hasQuery: false,
        favorites: [],
        recent: [],
        storageKey: 'encstudio.command-palette.v2',
        readState() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                const state = raw ? JSON.parse(raw) : {};
                this.recent = Array.isArray(state.recent) ? state.recent.slice(0, 8) : [];
                this.favorites = Array.isArray(state.favorites) ? state.favorites.slice(0, 30) : [];
            } catch (e) {
                this.recent = [];
                this.favorites = [];
            }
        },
        saveState() {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify({
                    recent: this.recent.slice(0, 8),
                    favorites: this.favorites.slice(0, 30),
                }));
            } catch (e) {}
        },
        stateSignature() {
            return JSON.stringify({ recent: this.recent.slice(0, 8), favorites: this.favorites.slice(0, 30) });
        },
        rememberFocus() {
            this.lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        },
        restoreFocus() {
            if (this.lastFocusedElement && document.contains(this.lastFocusedElement)) {
                this.lastFocusedElement.focus({ preventScroll: true });
            }
            this.lastFocusedElement = null;
        },
        focusables() {
            return Array.from(this.$root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]'))
                .filter(el => el.getAttribute('tabindex') !== '-1' && !el.hasAttribute('hidden') && el.offsetParent !== null);
        },
        trapFocus(event) {
            if (!this.open || event.key !== 'Tab') return;
            const nodes = this.focusables();
            if (!nodes.length) return;
            const first = nodes[0];
            const last = nodes[nodes.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
        hydrate() {
            this.readState();
            const signature = this.stateSignature();
            if (this.hydrated && signature === this.lastHydratedSignature) return;
            this.lastHydratedSignature = signature;
            if (this.recent.length || this.favorites.length) {
                this.$wire.syncClientState(this.recent, this.favorites);
            }
            this.hydrated = true;
        },
        remember(url) {
            this.recent = [url, ...this.recent.filter(value => value !== url)].slice(0, 8);
            this.saveState();
        },
        toggleFavorite(url) {
            if (this.favorites.includes(url)) {
                this.favorites = this.favorites.filter(value => value !== url);
            } else {
                this.favorites = [url, ...this.favorites.filter(value => value !== url)].slice(0, 30);
            }
            this.saveState();
            this.$wire.toggleFavorite(url);
        },
        items() {
            return Array.from(this.$root.querySelectorAll('.enc-command-item:not([data-nonselectable])'));
        },
        resetSelection() {
            this.hasQuery = !!this.$refs.input?.value;
            this.selectedIndex = 0;
            this.previousSelectedIndex = -1;
            this.$nextTick(() => this.syncSelection(true));
        },
        syncSelection(force = false) {
            const items = this.items();
            if (!items.length) {
                this.activeDescendant = null;
                this.previousSelectedIndex = -1;
                return;
            }

            const nextIndex = Math.max(0, Math.min(this.selectedIndex, items.length - 1));
            const previousIndex = this.previousSelectedIndex;
            this.selectedIndex = nextIndex;

            if (force || previousIndex !== nextIndex) {
                if (items[previousIndex]) {
                    items[previousIndex].classList.remove('is-selected');
                    items[previousIndex].setAttribute('aria-selected', 'false');
                }
                if (items[nextIndex]) {
                    items[nextIndex].classList.add('is-selected');
                    items[nextIndex].setAttribute('aria-selected', 'true');
                }
            }

            this.activeDescendant = items[nextIndex]?.id || null;
            this.previousSelectedIndex = nextIndex;

            if (items[nextIndex]) {
                const container = this.$root.querySelector('#enc-command-results');
                const item = items[nextIndex];
                if (container) {
                    const top = item.offsetTop;
                    const bottom = top + item.offsetHeight;
                    const viewTop = container.scrollTop;
                    const viewBottom = viewTop + container.clientHeight;
                    if (top < viewTop) container.scrollTop = top;
                    else if (bottom > viewBottom) container.scrollTop = bottom - container.clientHeight;
                }
            }
        },
        moveSelection(delta) {
            const items = this.items();
            if (!items.length) return;
            const next = (this.selectedIndex + delta + items.length) % items.length;
            this.selectedIndex = next;
            this.syncSelection(false);
        },
        activateSelection() {
            const item = this.items()[this.selectedIndex];
            const link = item?.querySelector('a.enc-command-item-link');
            if (link) link.click();
        },
        close() {
            this.open = false;
            this.showShortcuts = false;
            window.dispatchEvent(new CustomEvent('enc-command-shortcuts-reset'));
            this.selectedIndex = 0;
            this.previousSelectedIndex = -1;
            this.activeDescendant = null;
            this.$nextTick(() => this.restoreFocus());
        },
    }"
    x-show="open"
    x-cloak
    x-on:enc-command-open.window="rememberFocus(); open = true; selectedIndex = 0; showShortcuts = false; window.dispatchEvent(new CustomEvent('enc-command-shortcuts-reset')); hydrate(); $nextTick(() => { hasQuery = !!$refs.input?.value; $refs.input?.focus(); syncSelection(true); })"
    x-on:enc-command-toggle.window="open ? close() : (rememberFocus(), open = true, selectedIndex = 0, showShortcuts = false, window.dispatchEvent(new CustomEvent('enc-command-shortcuts-reset')), hydrate(), $nextTick(() => { hasQuery = !!$refs.input?.value; $refs.input?.focus(); syncSelection(true); }))"
    x-on:enc-command-close.window="close()"
    x-on:keydown.escape.window="if (open) { $event.preventDefault(); close(); }"
    x-on:click.self="close()"
    x-on:input="hasQuery = !!$event.target.value; resetSelection()"
    x-on:keydown.capture="
        if (!open) return;
        trapFocus(event);
        if (event.altKey && event.key === '1') { event.preventDefault(); $wire.setScope('all'); resetSelection(); return; }
        if (event.altKey && event.key === '2') { event.preventDefault(); $wire.setScope('menu'); resetSelection(); return; }
        if ((event.ctrlKey || event.metaKey) && event.key === '/') { event.preventDefault(); window.dispatchEvent(new CustomEvent('enc-command-shortcuts-toggle')); return; }
        if (event.altKey && event.key === '3') { event.preventDefault(); $wire.setScope('records'); resetSelection(); return; }
        if (event.key === 'ArrowDown') { event.preventDefault(); moveSelection(1); return; }
        if (event.key === 'ArrowUp') { event.preventDefault(); moveSelection(-1); return; }
        if (event.key === 'Enter') { event.preventDefault(); activateSelection(); return; }
    "
    role="dialog"
    aria-modal="true"
    aria-labelledby="enc-command-title"
    aria-describedby="enc-command-description"
    aria-label="{{ __('Command Palette') }}"
>
    <div class="enc-command-backdrop" x-on:click="close()" x-transition:enter="enc-motion-enter" x-transition:enter-start="enc-motion-enter-start" x-transition:enter-end="enc-motion-enter-end" x-transition:leave="enc-motion-leave" x-transition:leave-start="enc-motion-leave-start" x-transition:leave-end="enc-motion-leave-end"></div>

    <section class="enc-command-dialog" x-on:click.stop x-transition:enter="enc-motion-dialog-enter" x-transition:enter-start="enc-motion-dialog-enter-start" x-transition:enter-end="enc-motion-dialog-enter-end" x-transition:leave="enc-motion-dialog-leave" x-transition:leave-start="enc-motion-dialog-leave-start" x-transition:leave-end="enc-motion-dialog-leave-end">
        <header class="enc-command-header">
            <div class="enc-command-search-wrap">
                <span class="enc-command-search-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-m-magnifying-glass" class="h-5 w-5" />
                </span>
                <div class="enc-command-search-copy">
                    <span id="enc-command-title" class="sr-only">{{ __('Pencarian cepat') }}</span>
                    <input
                        x-ref="input"
                        id="enc-command-input"
                        type="text"
                        autocomplete="off"
                        wire:model.live.debounce.{{ (int) config('filament-encstudio.performance.command_palette.debounce_ms', config('filament-encstudio.command_palette.search_debounce_ms', 250)) }}ms="query"
                        placeholder="{{ __('Cari menu, halaman, jabatan, nama, atau data…') }}"
                        aria-label="{{ __('Pencarian cepat') }}"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="enc-command-results"
                        :aria-activedescendant="activeDescendant"
                        maxlength="{{ (int) config('filament-encstudio.command_palette.max_query_length', 80) }}"
                        aria-keyshortcuts="Control+K Alt+1 Alt+2 Alt+3 ArrowDown ArrowUp Enter Escape"
                    >
                    <small id="enc-command-description">{{ __('Navigasi, aksi, dan data dalam satu pencarian') }}</small>
                </div>
                <button
                    type="button"
                    class="enc-command-clear"
                    x-show="hasQuery"
                    x-cloak
                    x-on:click="hasQuery = false; $wire.set('query', ''); $nextTick(() => $refs.input?.focus())"
                    aria-label="{{ __('Hapus pencarian') }}"
                    title="{{ __('Hapus pencarian') }}"
                >
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
                </button>
            </div>

            <nav class="enc-command-scope" role="tablist" aria-label="{{ __('Kategori pencarian') }}">
                @foreach ([
                    'all' => ['label' => 'Semua', 'key' => 'Alt+1'],
                    'menu' => ['label' => 'Menu', 'key' => 'Alt+2'],
                    'records' => ['label' => 'Data', 'key' => 'Alt+3'],
                ] as $value => $option)
                    <button
                        type="button"
                        class="{{ $scope === $value ? 'is-active' : '' }}"
                        wire:click="setScope('{{ $value }}')"
                        role="tab"
                        aria-selected="{{ $scope === $value ? 'true' : 'false' }}"
                        aria-keyshortcuts="{{ $option['key'] }}"
                    >
                        {{ __($option['label']) }}
                    </button>
                @endforeach
            </nav>

            @if ($scope === 'records')
                <div class="enc-command-data-filter" role="tablist" aria-label="{{ __('Jenis data') }}">
                    <button
                        type="button"
                        class="{{ $recordScope === 'all' ? 'is-active' : '' }}"
                        wire:click="setRecordScope('all')"
                        role="tab"
                        aria-selected="{{ $recordScope === 'all' ? 'true' : 'false' }}"
                    >{{ __('Semua data') }}</button>
                    @foreach ($this->recordCategories as $category)
                        <button
                            type="button"
                            class="{{ $recordScope === $category['key'] ? 'is-active' : '' }}"
                            wire:click="setRecordScope('{{ $category['key'] }}')"
                            role="tab"
                            aria-selected="{{ $recordScope === $category['key'] ? 'true' : 'false' }}"
                            title="{{ __('Cari di :label', ['label' => $category['label']]) }}"
                        >
                            <x-filament::icon :icon="$category['icon']" class="h-3.5 w-3.5" />
                            <span>{{ $category['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </header>

        <div id="enc-command-results" class="enc-command-results" role="listbox" aria-label="{{ __('Hasil pencarian') }}" tabindex="-1" x-on:scroll="clearTimeout($el._encScrollTimer); $el.classList.add('is-scrolling'); $el._encScrollTimer = setTimeout(() => $el.classList.remove('is-scrolling'), 500)">
            @if ($q === '')
                @if (! empty($favoriteEntries))
                    <div class="enc-command-group-label">
                        <span>{{ __('Favorit') }}</span>
                        <small>{{ __('Akses cepat') }}</small>
                    </div>
                    @foreach ($favoriteEntries as $entry)
                        <div id="enc-command-item-favorite-{{ md5($entry['url']) }}" class="enc-command-item" role="option" aria-selected="false" wire:key="enc-favorite-{{ md5($entry['url']) }}">
                            <a href="{{ $entry['url'] }}" class="enc-command-item-link" x-on:click="remember(@js($entry['url']))">
                                <span class="enc-command-item-icon"><x-filament::icon :icon="$entry['icon']" class="h-4 w-4" /></span>
                                <span class="enc-command-item-copy"><strong>{{ $entry['label'] }}</strong><small>{{ $entry['group'] }}</small></span>
                            </a>
                            <button type="button" class="enc-command-item-favorite is-active" x-on:click.stop.prevent="toggleFavorite(@js($entry['url']))" aria-pressed="true" aria-label="{{ __('Hapus dari favorit') }}" title="{{ __('Hapus dari favorit') }}"><x-filament::icon icon="heroicon-s-star" class="h-3.5 w-3.5" /></button>
                            <span class="enc-command-item-hint">↵</span>
                        </div>
                    @endforeach
                @endif

                @if (! empty($recentEntries))
                    <div class="enc-command-group-label">
                        <span>{{ __('Terakhir dibuka') }}</span>
                        <small>{{ __('Riwayat lokal') }}</small>
                    </div>
                    @foreach ($recentEntries as $entry)
                        <div id="enc-command-item-recent-{{ md5($entry['url']) }}" class="enc-command-item" role="option" aria-selected="false" wire:key="enc-recent-{{ md5($entry['url']) }}">
                            <a href="{{ $entry['url'] }}" class="enc-command-item-link" x-on:click="remember(@js($entry['url']))">
                                <span class="enc-command-item-icon"><x-filament::icon :icon="$entry['icon']" class="h-4 w-4" /></span>
                                <span class="enc-command-item-copy"><strong>{{ $entry['label'] }}</strong><small>{{ $entry['group'] }}</small></span>
                            </a>
                            <button
                                type="button"
                                class="enc-command-item-favorite"
                                x-on:click.stop.prevent="toggleFavorite(@js($entry['url']))"
                                aria-pressed="false"
                                aria-label="{{ __('Tambahkan ke favorit') }}"
                                title="{{ __('Tambahkan ke favorit') }}"
                            ><x-filament::icon icon="heroicon-m-star" class="h-4 w-4" /></button>
                            <span class="enc-command-item-hint">↵</span>
                        </div>
                    @endforeach
                @endif
            @endif

            @if ($scope !== 'records' && ! empty($actionMatches) && ($q !== '' || empty($favoriteEntries)))
                <div class="enc-command-group-label">
                    <span>{{ __('Aksi') }}</span>
                    <small>{{ __('Buat cepat') }}</small>
                </div>
                @foreach ($actionMatches as $entry)
                    <div id="enc-command-item-action-{{ md5($entry['url']) }}" class="enc-command-item" role="option" aria-selected="false" wire:key="enc-action-{{ md5($entry['url']) }}">
                        <a href="{{ $entry['url'] }}" class="enc-command-item-link" x-on:click="remember(@js($entry['url']))">
                            <span class="enc-command-item-icon"><x-filament::icon :icon="$entry['icon']" class="h-4 w-4" /></span>
                            <span class="enc-command-item-copy"><strong>{{ $entry['label'] }}</strong><small>{{ $entry['group'] }}</small></span>
                        </a>
                        <button
                            type="button"
                            class="enc-command-item-favorite {{ in_array($entry['url'], $favoriteUrls, true) ? 'is-active' : '' }}"
                            x-on:click.stop.prevent="toggleFavorite(@js($entry['url']))"
                            aria-pressed="{{ in_array($entry['url'], $favoriteUrls, true) ? 'true' : 'false' }}"
                            aria-label="{{ in_array($entry['url'], $favoriteUrls, true) ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}"
                            title="{{ in_array($entry['url'], $favoriteUrls, true) ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}"
                        >
                            <x-filament::icon icon="{{ in_array($entry['url'], $favoriteUrls, true) ? 'heroicon-s-star' : 'heroicon-m-star' }}" class="h-4 w-4" />
                        </button>
                        <span class="enc-command-item-hint">↵</span>
                    </div>
                @endforeach
            @endif

            @if ($scope !== 'records' && ! empty($menuMatches))
                <div class="enc-command-group-label">
                    <span>{{ __('Menu') }}</span>
                    <small>{{ __('Navigasi') }}</small>
                </div>
                @foreach ($menuMatches as $entry)
                    <div id="enc-command-item-menu-{{ md5($entry['url']) }}" class="enc-command-item" role="option" aria-selected="false" wire:key="enc-menu-{{ md5($entry['url']) }}">
                        <a href="{{ $entry['url'] }}" class="enc-command-item-link" x-on:click="remember(@js($entry['url']))">
                            <span class="enc-command-item-icon"><x-filament::icon :icon="$entry['icon']" class="h-4 w-4" /></span>
                            <span class="enc-command-item-copy"><strong>{{ $entry['label'] }}</strong><small>{{ $entry['group'] }}</small></span>
                        </a>
                        <button type="button" class="enc-command-item-favorite {{ in_array($entry['url'], $favoriteUrls, true) ? 'is-active' : '' }}" x-on:click.stop.prevent="toggleFavorite(@js($entry['url']))" aria-label="{{ in_array($entry['url'], $favoriteUrls, true) ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}" title="{{ in_array($entry['url'], $favoriteUrls, true) ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}"><x-filament::icon :icon="in_array($entry['url'], $favoriteUrls, true) ? 'heroicon-s-star' : 'heroicon-m-star'" class="h-3.5 w-3.5" /></button>
                        <span class="enc-command-item-hint">↵</span>
                    </div>
                @endforeach
            @endif

            @if ($scope === 'records' && trim($query) === '')
                <div class="enc-command-data-start">
                    <div class="enc-command-empty-icon"><x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5" /></div>
                    <strong>{{ __('Pilih jenis data') }}</strong>
                    <span>{{ __('Pilih kategori di atas untuk mempersempit pencarian, lalu ketik nama atau nilai yang ingin dicari.') }}</span>
                </div>
            @endif

            @if ($scope !== 'menu' && mb_strlen(trim($query)) >= $recordMinChars)
                @foreach ($this->recordResults as $category => $items)
                    <div class="enc-command-group-label">
                        <span>{{ $category }}</span>
                        <small>{{ __('Data') }}</small>
                    </div>
                    @foreach ($items as $item)
                        <div id="enc-command-item-record-{{ md5($item['url']) }}" class="enc-command-item" role="option" aria-selected="false" wire:key="enc-record-{{ md5($item['url']) }}">
                            <a href="{{ $item['url'] }}" class="enc-command-item-link" x-on:click="remember(@js($item['url']))">
                                <span class="enc-command-item-icon"><x-filament::icon :icon="$item['icon']" class="h-4 w-4" /></span>
                                <span class="enc-command-item-copy"><strong>{{ $item['title'] }}</strong><small>{{ $item['details'] ?: __('Buka data') }}</small></span>
                            </a>
                            <span class="enc-command-item-hint">↵</span>
                        </div>
                    @endforeach
                @endforeach
            @endif

            @if (trim($query) === '' && $scope === 'all' && empty($favoriteEntries) && empty($recentEntries) && empty($actionMatches))
                <div class="enc-command-empty">
                    <div class="enc-command-empty-icon"><x-filament::icon icon="heroicon-m-sparkles" class="h-5 w-5" /></div>
                    <strong>{{ __('Mulai dari mana saja') }}</strong>
                    <span>{{ __('Cari menu, buat data, atau gunakan tab Data untuk memilih kategori sebelum mencari.') }}</span>
                </div>
            @elseif (mb_strlen(trim($query)) < $recordMinChars && $scope === 'records')
                <div class="enc-command-empty">{{ __('Ketik minimal 2 karakter untuk mencari data.') }}</div>
            @elseif ($q !== '' && empty($menuMatches) && empty($actionMatches) && empty($this->recordResults))
                <div class="enc-command-empty">
                    <div class="enc-command-empty-icon"><x-filament::icon icon="heroicon-m-magnifying-glass" class="h-5 w-5" /></div>
                    <strong>{{ __('Tidak ada hasil') }}</strong>
                    <span>{{ __('Coba kata lain atau pindah ke Data untuk mencari record.') }}</span>
                </div>
            @endif
        </div>

        <x-enc::command.footer />
    </section>
</div>
