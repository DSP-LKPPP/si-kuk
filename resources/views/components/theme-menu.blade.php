{{--
    Pemilih tema (Terang / Gelap / Perangkat) di top navigation landing page dan portal.
    Default "Perangkat" mengikuti tema sistem; pilihan disimpan di localStorage dan
    dibaca kembali oleh <x-auth.theme-boot /> sebelum halaman dirender.
--}}
@php
    $themes = [
        'light' => ['label' => 'Terang', 'path' => 'M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10ZM12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4'],
        'dark' => ['label' => 'Gelap', 'path' => 'M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z'],
        'system' => ['label' => 'Perangkat', 'path' => 'M4 4h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm4 16h8m-4-4v4'],
    ];
@endphp

<div class="theme-menu" data-theme-menu>
    <button type="button" class="icon-btn theme-menu-toggle" aria-label="Pilih tema tampilan" aria-expanded="false" aria-controls="themeMenuPanel" data-theme-menu-toggle>
        @foreach($themes as $key => $theme)
            <svg data-theme-icon="{{ $key }}" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $theme['path'] }}"/></svg>
        @endforeach
    </button>
    <div class="theme-menu-panel" id="themeMenuPanel" data-theme-menu-panel hidden>
        <span class="menu-caption">Tampilan</span>
        <div class="theme-options" role="group" aria-label="Pilih tema">
            @foreach($themes as $key => $theme)
                <button type="button" class="theme-option" data-theme-choice="{{ $key }}" aria-pressed="false"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $theme['path'] }}"/></svg>{{ $theme['label'] }}</button>
            @endforeach
        </div>
    </div>
</div>

<script>
    (() => {
        const root = document.documentElement;
        const menu = document.querySelector('[data-theme-menu]');
        const toggle = menu.querySelector('[data-theme-menu-toggle]');
        const panel = menu.querySelector('[data-theme-menu-panel]');
        const choices = [...menu.querySelectorAll('[data-theme-choice]')];
        const metas = [...document.querySelectorAll('meta[name="theme-color"]')];
        const colors = { light: '#f6f8fc', dark: '#0c1422' };

        const applyTheme = (theme) => {
            root.dataset.theme = theme;
            root.style.colorScheme = theme === 'system' ? '' : theme;
            metas.forEach((meta) => {
                meta.content = colors[theme] ?? (meta.media.includes('dark') ? colors.dark : colors.light);
            });
            choices.forEach((choice) => {
                const selected = choice.dataset.themeChoice === theme;
                choice.classList.toggle('selected', selected);
                choice.setAttribute('aria-pressed', String(selected));
            });
        };
        const setOpen = (open) => {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        };

        applyTheme(root.dataset.theme);
        toggle.addEventListener('click', () => setOpen(panel.hidden));
        choices.forEach((choice) => choice.addEventListener('click', () => {
            applyTheme(choice.dataset.themeChoice);
            try { localStorage.setItem('kuk-theme', choice.dataset.themeChoice); } catch {}
        }));
        document.addEventListener('click', (event) => { if (!menu.contains(event.target)) setOpen(false); }, true);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                toggle.focus();
            }
        });
        /* Tab lain mengganti tema: ikut berubah. */
        window.addEventListener('storage', (event) => {
            if (event.key === 'kuk-theme') applyTheme(['light', 'dark'].includes(event.newValue) ? event.newValue : 'system');
        });
    })();
</script>
