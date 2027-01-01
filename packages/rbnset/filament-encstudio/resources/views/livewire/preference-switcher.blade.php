@php
    $layoutOptions = [
        'sidebar' => ['label' => 'Samping', 'description' => 'Menu di kiri, bilah di atas.'],
        'compact' => ['label' => 'Ikon', 'description' => 'Menu mengecil jadi ikon.'],
        'no_topbar' => ['label' => 'Samping penuh', 'description' => 'Tanpa bilah atas.'],
        'topbar' => ['label' => 'Atas', 'description' => 'Menu mendatar di atas.'],
    ];
    $segments = [
        ['state' => 'contentWidth', 'preference' => 'content_width', 'method' => 'selectContentWidth', 'current' => $contentWidth, 'title' => 'Lebar halaman', 'options' => ['boxed' => 'Di tengah', 'full' => 'Penuh']],
        ['state' => 'tableDensity', 'preference' => 'table_density', 'method' => 'selectTableDensity', 'current' => $tableDensity, 'title' => 'Jarak baris tabel', 'options' => ['comfortable' => 'Lega', 'compact' => 'Rapat']],
        ['state' => 'navbarBehavior', 'preference' => 'navbar_behavior', 'method' => 'selectNavbarBehavior', 'current' => $navbarBehavior, 'title' => 'Bilah atas saat digulir', 'options' => ['sticky' => 'Tetap', 'hidden' => 'Sembunyi']],
    ];
@endphp

<div
    x-data="{
        open: false,
        confirmingReset: false,
        failed: false,
        applying: false,
        busy: null,
        notice: null,
        noticeTimer: null,
        theme: @js($currentTheme === 'none' ? $defaultTheme : $currentTheme),
        customColors: @js($customColors),
        palettes: {},
        palettesRequest: null,
        picking: false,
        pickedColor: null,
        skin: @js($skin),
        contentWidth: @js($contentWidth),
        tableDensity: @js($tableDensity),
        navbarBehavior: @js($navbarBehavior),
        addingColor: false,
        newColor: '#7367F0',
        colorError: null,
        reopenKey: 'enc-preferences-reopen',
        init() {
            // Letak menu memuat ulang halaman; panel dibuka lagi di posisi yang sama.
            let scrollTop = null;
            try { scrollTop = sessionStorage.getItem(this.reopenKey); sessionStorage.removeItem(this.reopenKey) } catch {}
            if (scrollTop === null) return;
            this.show();
            setTimeout(() => { if (this.$refs.body) this.$refs.body.scrollTop = Number(scrollTop) }, 60);
        },
        show() {
            this.confirmingReset = false;
            this.failed = false;
            this.open = true;
            this.loadPalettes().catch(() => {});
        },
        get status() { return this.busy ?? (this.failed ? 'Gagal menyimpan. Coba lagi.' : (this.notice ?? 'Tersimpan otomatis')) },
        // Menampilkan keterangan selama pekerjaan berjalan, lalu hasilnya sebentar.
        async track(message, done, task) {
            clearTimeout(this.noticeTimer);
            this.notice = null;
            this.failed = false;
            this.busy = message;
            try {
                const result = await task();
                if (this.busy === message) this.busy = null;
                this.notice = done;
                this.noticeTimer = setTimeout(() => this.notice = null, 3000);
                return result;
            } catch (error) {
                this.busy = null;
                this.failed = true;
                throw error;
            }
        },
        loadPalettes() {
            return this.palettesRequest ??= this.$wire.call('palettes')
                .then((palettes) => { this.palettes = { ...palettes, ...this.palettes } })
                .catch((error) => { this.palettesRequest = null; throw error });
        },
        paint(key) {
            const palette = this.palettes[key];
            if (! palette) return;
            for (const [name, value] of Object.entries(palette.variables)) document.documentElement.style.setProperty(name, value);
            document.querySelectorAll('.fi-btn.fi-color-primary:not(.fi-outlined)').forEach((button) => {
                button.classList.remove(...[...button.classList].filter((name) => /fi-(bg|text|border)-color-\d+$/.test(name)));
                button.classList.add(...palette.button);
            });
        },
        async pickColor(key) {
            const previous = this.theme;
            if (previous === key) return;
            this.theme = key;
            this.paint(key);
            try {
                await this.track('Menerapkan warna…', 'Warna tersimpan', async () => {
                    await this.loadPalettes();
                    if (this.theme === key) this.paint(key);
                    await this.$wire.call('selectTheme', key);
                });
            } catch {
                if (this.theme !== key) return;
                this.theme = previous;
                this.paint(previous);
            }
        },
        async removeColor(color) {
            const colors = this.customColors;
            const previous = this.theme;
            this.customColors = colors.filter((item) => item !== color);
            if (previous === color) { this.theme = @js($defaultTheme); this.paint(this.theme) }
            try { await this.track('Menghapus warna…', 'Warna dihapus', () => this.$wire.call('removeCustomColor', color)) } catch {
                this.customColors = colors;
                this.theme = previous;
                this.paint(previous);
            }
        },
        close() { this.open = false },
        async choose(state, preference, method, value) {
            const previous = this[state];
            if (previous === value) return;
            const apply = (next) => {
                this[state] = next;
                window.dispatchEvent(new CustomEvent('enc-preference-updated', { detail: { preference, value: next } }));
            };
            apply(value);
            try { await this.track('Menyimpan…', 'Tersimpan', () => this.$wire.call(method, value)) } catch { apply(previous) }
        },
        async reloadWith(message, method, ...values) {
            this.failed = false;
            this.applying = true;
            this.busy = message;
            try { sessionStorage.setItem(this.reopenKey, this.$refs.body.scrollTop) } catch {}
            try { await this.$wire.call(method, ...values) } catch {
                try { sessionStorage.removeItem(this.reopenKey) } catch {}
                this.applying = false;
                this.busy = null;
                this.failed = true;
            }
        },
        // Browser mengirim puluhan perubahan per detik saat warna digeser; cukup satu per gambar layar.
        fromPicker(value) {
            this.pickedColor = value;
            if (this.picking) return;
            this.picking = true;
            requestAnimationFrame(() => {
                this.picking = false;
                this.newColor = this.pickedColor.toUpperCase();
                this.colorError = null;
            });
        },
        // Kotak warna hanya menerima #rrggbb, jadi kode lain diterjemahkan dulu.
        fromText() {
            this.colorError = null;
            const value = this.newColor.trim();
            const code = /^[0-9a-f]{3}([0-9a-f]{3})?$/i.test(value) ? '#' + value : value;
            if (! CSS.supports('color', code)) return;
            const context = document.createElement('canvas').getContext('2d');
            context.fillStyle = code;
            if (/^#[0-9a-f]{6}$/i.test(context.fillStyle)) this.$refs.picker.value = context.fillStyle;
        },
        async addColor() {
            this.colorError = null;
            this.applying = true;
            try {
                const result = await this.track('Menyimpan dan menerapkan warna…', null, () => this.$wire.call('addCustomColor', this.newColor));
                if (result.error) { this.colorError = result.error; return }
                this.palettes[result.color] = result.palette;
                if (! this.customColors.includes(result.color)) this.customColors = [...this.customColors, result.color];
                this.theme = result.color;
                this.paint(result.color);
                this.addingColor = false;
                this.notice = 'Warna tersimpan dan dipakai';
            } catch {} finally { this.applying = false }
        },
        reset() {
            try { localStorage.setItem('theme', 'system') } catch {}
            this.reloadWith('Mengembalikan tampilan awal…', 'resetPreferences');
        },
    }"
    x-on:keydown.escape.window="close()"
>
    <x-filament::dropdown.list.item tag="button" type="button" x-on:click="show()" icon="heroicon-m-adjustments-horizontal" icon-color="gray">Preferensi Tampilan</x-filament::dropdown.list.item>

    <template x-teleport="body">
        {{-- Latar tidak digelapkan supaya perubahan langsung terlihat di halaman. --}}
        <div x-show="open" x-cloak x-on:click.self="close()" class="enc-prefs-overlay">
            <section
                x-show="open"
                x-trap="open"
                x-transition:enter="enc-prefs-moving" x-transition:enter-start="enc-prefs-away" x-transition:enter-end="enc-prefs-here"
                x-transition:leave="enc-prefs-moving" x-transition:leave-start="enc-prefs-here" x-transition:leave-end="enc-prefs-away"
                class="enc-prefs" role="dialog" aria-modal="true" aria-labelledby="enc-prefs-title"
            >
                <header class="enc-prefs-head">
                    <div>
                        <h2 id="enc-prefs-title">Preferensi Tampilan</h2>
                        <p>Hanya untuk akun Anda. Lihat hasilnya langsung di halaman.</p>
                    </div>
                    <button type="button" x-on:click="close()" class="enc-prefs-close" aria-label="Tutup"><x-filament::icon icon="heroicon-m-x-mark" /></button>
                </header>

                <div class="enc-prefs-progress" x-bind:data-active="(busy !== null).toString()" aria-hidden="true"></div>

                <div class="enc-prefs-body" x-ref="body">
                    <section data-enc-appearance-status>
                        <h3 id="enc-prefs-mode">Mode</h3>
                        <div class="enc-prefs-segment" role="group" aria-labelledby="enc-prefs-mode">
                            @foreach (['light' => ['heroicon-m-sun', 'Terang'], 'dark' => ['heroicon-m-moon', 'Gelap'], 'system' => ['heroicon-m-computer-desktop', 'Otomatis']] as $value => [$icon, $label])
                                <button type="button" data-appearance-option="{{ $value }}" aria-pressed="false"><x-filament::icon :icon="$icon" />{{ $label }}</button>
                            @endforeach
                        </div>
                        <p class="enc-prefs-hint">Otomatis mengikuti pengaturan perangkat Anda.</p>
                    </section>

                    <section>
                        <h3 id="enc-prefs-skin">Gaya</h3>
                        <div class="enc-prefs-grid" role="group" aria-labelledby="enc-prefs-skin">
                            @foreach ($skinOptions as $value => $style)
                                <button type="button" class="enc-prefs-card" x-on:click="choose('skin', 'skin', 'selectSkin', @js($value))" x-bind:aria-pressed="(skin === @js($value)).toString()" aria-pressed="{{ $skin === $value ? 'true' : 'false' }}">
                                    <span class="enc-style-preview" data-enc-skin="{{ $value }}" aria-hidden="true"><span class="enc-style-mini-nav"><i></i><i></i><i></i><i></i></span><span class="enc-style-mini-main"><span class="enc-style-mini-field"></span><span class="enc-style-mini-card"><i></i><i></i><b></b></span></span></span>
                                    <strong>{{ $style['label'] }}</strong>
                                    <small>{{ $style['description'] }}</small>
                                </button>
                            @endforeach
                        </div>
                    </section>

                    <section>
                        <h3 id="enc-prefs-color">Warna</h3>
                        <div class="enc-prefs-colors" role="group" aria-labelledby="enc-prefs-color">
                            @foreach ($themes as $key => $theme)
                                <button type="button" x-on:click="pickColor(@js($key))" x-bind:disabled="applying" x-bind:aria-pressed="(theme === @js($key)).toString()">
                                    <span style="background: {{ $theme['swatch'] ?? '#9CA3AF' }}" aria-hidden="true"><x-filament::icon icon="heroicon-m-check" /></span>
                                    {{ $theme['label'] }}
                                </button>
                            @endforeach
                            <template x-for="color in customColors" x-bind:key="color">
                                <div class="enc-prefs-custom">
                                    <button type="button" x-on:click="pickColor(color)" x-bind:disabled="applying" x-bind:aria-pressed="(theme === color).toString()">
                                        <span x-bind:style="{ background: color }" aria-hidden="true"><x-filament::icon icon="heroicon-m-check" /></span>
                                        <b x-text="color"></b>
                                    </button>
                                    <button type="button" class="enc-prefs-remove" x-on:click="removeColor(color)" x-bind:disabled="applying" x-bind:aria-label="'Hapus warna ' + color" title="Hapus"><x-filament::icon icon="heroicon-m-x-mark" /></button>
                                </div>
                            </template>
                            <button type="button" x-show="customColors.length < {{ $maxCustomColors }}" x-on:click="addingColor = ! addingColor" x-bind:aria-expanded="addingColor.toString()" aria-expanded="false" aria-controls="enc-prefs-add-color">
                                <span class="enc-prefs-add" aria-hidden="true"><x-filament::icon icon="heroicon-m-plus" /></span>
                                Tambah
                            </button>
                        </div>
                            <form id="enc-prefs-add-color" class="enc-prefs-color-form" x-show="addingColor && customColors.length < {{ $maxCustomColors }}" x-cloak x-on:submit.prevent="addColor()">
                                <label for="enc-prefs-color-code">Pilih dari kotak warna, atau ketik kodenya</label>
                                <div>
                                    <span class="enc-prefs-picker"><input type="color" x-ref="picker" value="#7367f0" x-on:input="fromPicker($event.target.value)" aria-label="Pilih warna"></span>
                                    <input id="enc-prefs-color-code" type="text" x-model="newColor" x-on:input="fromText()" placeholder="#7367F0" maxlength="24" autocomplete="off" spellcheck="false" x-bind:aria-invalid="(colorError !== null).toString()" aria-describedby="enc-prefs-color-help">
                                    <button type="submit" class="is-primary" x-bind:disabled="applying || newColor.trim() === ''" x-text="applying ? 'Menyimpan…' : 'Simpan'">Simpan</button>
                                </div>
                                <p id="enc-prefs-color-help" role="status" x-bind:class="{ 'is-failed': colorError }" x-text="colorError ?? 'Bisa kode hex atau rgb(115, 103, 240). Warna yang terlalu terang atau gelap disesuaikan agar teks tetap terbaca.'"></p>
                            </form>
                    </section>

                    <section>
                        <h3 id="enc-prefs-layout">Letak menu</h3>
                        <div class="enc-prefs-grid" role="group" aria-labelledby="enc-prefs-layout">
                            @foreach ($layoutOptions as $value => $option)
                                <button type="button" class="enc-prefs-card" x-on:click="reloadWith('Mengubah letak menu, halaman dimuat ulang…', 'selectLayout', @js($value))" x-bind:disabled="applying" aria-pressed="{{ $currentLayout === $value ? 'true' : 'false' }}">
                                    <span class="enc-layout-preview enc-layout-preview-{{ $value }}" aria-hidden="true"><span class="enc-layout-mini-top"></span><span class="enc-layout-mini-side"></span><span class="enc-layout-mini-content"><i></i><i></i><i></i></span></span>
                                    <strong>{{ $option['label'] }}</strong>
                                    <small>{{ $option['description'] }}</small>
                                </button>
                            @endforeach
                        </div>
                    </section>

                    <section class="enc-prefs-rows">
                        <h3>Kenyamanan membaca</h3>
                        @foreach ($segments as $segment)
                            @continue($segment['state'] === 'navbarBehavior' && $currentLayout === 'no_topbar')
                            <div>
                                <span id="enc-prefs-{{ $segment['preference'] }}">{{ $segment['title'] }}</span>
                                <div class="enc-prefs-segment" role="group" aria-labelledby="enc-prefs-{{ $segment['preference'] }}">
                                    @foreach ($segment['options'] as $value => $label)
                                        <button type="button" x-on:click="choose(@js($segment['state']), @js($segment['preference']), @js($segment['method']), @js($value))" x-bind:aria-pressed="({{ $segment['state'] }} === @js($value)).toString()" aria-pressed="{{ $segment['current'] === $value ? 'true' : 'false' }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </section>
                </div>

                <footer class="enc-prefs-foot">
                    <p role="status" x-bind:class="{ 'is-failed': failed }" x-text="status">Tersimpan otomatis</p>
                    <button type="button" x-show="! confirmingReset" x-on:click="confirmingReset = true">Kembalikan ke awal</button>
                    <div x-show="confirmingReset" x-cloak>
                        <button type="button" x-on:click="confirmingReset = false">Batal</button>
                        <button type="button" class="is-primary" x-on:click="reset()" x-bind:disabled="applying">Ya, kembalikan</button>
                    </div>
                </footer>
            </section>
        </div>
    </template>
</div>
