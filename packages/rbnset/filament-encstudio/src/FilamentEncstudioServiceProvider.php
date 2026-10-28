<?php

namespace Rbnset\FilamentEncstudio;

use Filament\Enums\UserMenuPosition;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentColor;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire as LivewireFacade;
use Rbnset\FilamentEncstudio\Livewire\CommandPalette;
use Rbnset\FilamentEncstudio\Livewire\PreferenceSwitcher;
use Rbnset\FilamentEncstudio\Support\DesignTokens;
use Rbnset\FilamentEncstudio\Support\IconResolver;
use Rbnset\FilamentEncstudio\Support\PreferenceResolver;

/**
 * Satu Service Provider menggantikan 3 Service Provider terpisah
 * (FilamentUserThemesServiceProvider, FilamentUserNavigationServiceProvider,
 * FilamentSidebarPinServiceProvider). Semua tanggung jawabnya digabung
 * di sini, tapi tetap dipecah per method supaya jelas bagian mana yang
 * mengurus apa — mudah ditelusuri.
 */
class FilamentEncstudioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/filament-encstudio.php',
            'filament-encstudio'
        );
    }

    public function boot(): void
    {
        $this->registerViews();
        $this->registerPublishables();
        $this->registerCommands();
        $this->registerLivewireComponents();

        // --- Tema ---
        $this->registerFilamentColorHook();
        $this->registerPreferenceAttributesScript();

        // --- Design Tokens ---
        $this->registerDesignTokensHook();

        // --- Navigasi ---
        $this->registerLayoutHook();

        // --- Render hook UI (avatar / user menu / notifications) ---
        $this->registerUserMenuSwitcher();
        $this->registerComponentUiAdapters();

        // --- UX polish ---
        $this->registerUxHook();

        // --- Optional developer audit (disabled by default) ---
        $this->registerVisualAuditHook();
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-encstudio');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'enc');
    }

    protected function registerPublishables(): void
    {
        $this->publishes([
            __DIR__.'/../config/filament-encstudio.php' => config_path('filament-encstudio.php'),
        ], 'filament-encstudio-config');

        $this->publishes([
            __DIR__.'/../database/migrations/add_encstudio_preferences_to_users_table.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_add_encstudio_preferences_to_users_table.php'),
        ], 'filament-encstudio-migrations');

        $this->publishes([
            __DIR__.'/../database/migrations/alter_nav_layout_length.php.stub' => database_path('migrations/'.date('Y_m_d_His', time() + 1).'_alter_encstudio_nav_layout_length.php'),
        ], 'filament-encstudio-migrations');

        $this->publishes([
            __DIR__.'/../resources/stubs/brand.blade.php.stub' => resource_path(
                'views/vendor/filament/components/brand.blade.php'
            ),
        ], 'filament-encstudio-brand');

        $this->publishes([
            __DIR__.'/../resources/views/errors' => resource_path('views/errors'),
        ], 'filament-encstudio-errors');
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            Console\InstallCommand::class,
        ]);
    }

    protected function registerLivewireComponents(): void
    {
        LivewireFacade::component('enc-preference-switcher', PreferenceSwitcher::class);
        LivewireFacade::component('enc-command-palette', CommandPalette::class);
    }

    /*
    |--------------------------------------------------------------------
    | TEMA
    |--------------------------------------------------------------------
    */

    /**
     * Setiap request, baca tema aktif user lalu daftarkan warnanya lewat
     * FilamentColor::register(). Kalau tema = 'none' (atau tidak
     * dikenal), TIDAK dipanggil sama sekali, supaya Filament tetap pakai
     * warna default bawaannya.
     */
    protected function registerFilamentColorHook(): void
    {
        Filament::serving(function () {
            $theme = $this->activeTheme();

            if (! $theme) {
                return;
            }

            FilamentColor::register($theme['colors']);
        });
    }

    /**
     * Expose only EncStudio preferences that are not already owned by Filament.
     *
     * Appearance is intentionally NOT handled here. Filament already owns
     * light/dark/system in the native user menu, so duplicating it would
     * create two sources of truth and race conditions between JS and Livewire.
     */
    protected function registerPreferenceAttributesScript(): void
    {
        Filament::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function (): string {
                $skin = e(PreferenceResolver::skin());
                $content = e(PreferenceResolver::contentWidth());
                $density = e(PreferenceResolver::tableDensity());
                $navbar = e(PreferenceResolver::navbarBehavior());
                $layout = e(PreferenceResolver::navLayout());

                return <<<HTML
<script>
(function () {
    var root = document.documentElement;

    root.setAttribute('data-enc-skin', '{$skin}');
    root.setAttribute('data-enc-content', '{$content}');
    root.setAttribute('data-enc-density', '{$density}');
    root.setAttribute('data-enc-navbar', '{$navbar}');
    root.setAttribute('data-enc-layout', '{$layout}');

    function isDesktopPersistedCollapsed() {
        try {
            var storedDesktop = localStorage.getItem('_x_isOpenDesktop');
            if (storedDesktop === null) {
                storedDesktop = localStorage.getItem('isOpenDesktop');
            }
            if (storedDesktop !== null && storedDesktop !== '') {
                return JSON.parse(storedDesktop) === false;
            }

            var storedOpen = localStorage.getItem('_x_isOpen');
            if (storedOpen === null) {
                storedOpen = localStorage.getItem('isOpen');
            }
            if (storedOpen !== null && storedOpen !== '') {
                return JSON.parse(storedOpen) === false;
            }
        } catch (e) {}

        return false;
    }

    function applyInitialNoTopbarState() {
        if (root.getAttribute('data-enc-layout') !== 'no_topbar' || window.innerWidth < 1024) {
            root.classList.remove('enc-no-topbar-sidebar-collapsed');
            return;
        }

        var collapsed = isDesktopPersistedCollapsed();
        root.classList.toggle('enc-no-topbar-sidebar-collapsed', collapsed);
        root.style.setProperty(
            '--enc-no-topbar-rail-width',
            collapsed
                ? 'var(--collapsed-sidebar-width, var(--enc-sidebar-collapsed-width, 4.5rem))'
                : 'var(--sidebar-width, var(--enc-sidebar-width, 16rem))'
        );
    }

    applyInitialNoTopbarState();

    // No Topbar uses a fixed native Filament sidebar. Keep the content canvas
    // beside it, not underneath it, at desktop widths. We only add an offset
    // when the real DOM geometry proves that the two surfaces overlap.
    function syncNoTopbarRailGeometry() {
        if (root.getAttribute('data-enc-layout') !== 'no_topbar' || window.innerWidth < 1024) {
            return;
        }

        var sidebar = document.querySelector('.fi-sidebar');
        var main = document.querySelector('.fi-main');
        if (!sidebar || !main) return;

        var isOpen = null;
        try {
            if (window.Alpine && typeof Alpine.store === 'function' && Alpine.store('sidebar')) {
                isOpen = !!Alpine.store('sidebar').isOpen;
            }
        } catch (e) {}

        if (isOpen === null) {
            isOpen = !isDesktopPersistedCollapsed();
        }

        root.classList.toggle('enc-no-topbar-sidebar-collapsed', !isOpen);

        var sidebarRect = sidebar.getBoundingClientRect();
        var width = Math.max(0, Math.ceil(sidebarRect.width));

        if (!isOpen && width > 96) {
            var collapsedValue = 'var(--collapsed-sidebar-width, var(--enc-sidebar-collapsed-width, 4.5rem))';
            root.style.setProperty('--enc-no-topbar-rail-width', collapsedValue);
            main.style.setProperty('--enc-no-topbar-rail-width', collapsedValue);
            return;
        }

        if (width < 48) {
            var fallbackValue = isOpen
                ? 'var(--sidebar-width, var(--enc-sidebar-width, 16rem))'
                : 'var(--collapsed-sidebar-width, var(--enc-sidebar-collapsed-width, 4.5rem))';
            root.style.setProperty('--enc-no-topbar-rail-width', fallbackValue);
            main.style.setProperty('--enc-no-topbar-rail-width', fallbackValue);
            return;
        }

        // Publish the real rail width to CSS. Do not set margin/width directly
        // here: the stylesheet owns the geometry so Full/Boxed content can
        // reserve exactly the same rail without accumulating offsets.
        root.style.setProperty('--enc-no-topbar-rail-width', width + 'px');
        main.style.setProperty('--enc-no-topbar-rail-width', width + 'px');
    }

    function installNoTopbarRailObserver() {
        if (root.getAttribute('data-enc-layout') !== 'no_topbar') return;

        var run = function () { window.requestAnimationFrame(syncNoTopbarRailGeometry); };
        syncNoTopbarRailGeometry();
        run();

        var observer = new MutationObserver(run);
        observer.observe(root, { attributes: true, attributeFilter: ['class', 'data-enc-layout'] });

        var sidebar = document.querySelector('.fi-sidebar');
        if (sidebar) {
            var sidebarObserver = new MutationObserver(run);
            sidebarObserver.observe(sidebar, { attributes: true, attributeFilter: ['class', 'style'] });
        }

        var bodyObserver = new MutationObserver(run);
        bodyObserver.observe(document.body, { childList: true, subtree: true });

        window.addEventListener('resize', run, { passive: true });
        window.addEventListener('enc-sidebar-toggled', run);

        if (window.ResizeObserver) {
            var resizeObserver = new ResizeObserver(run);
            var main = document.querySelector('.fi-main');
            if (sidebar) resizeObserver.observe(sidebar);
            if (main) resizeObserver.observe(main);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', installNoTopbarRailObserver, { once: true });
    } else {
        installNoTopbarRailObserver();
    }

    document.addEventListener('livewire:navigated', function () {
        applyInitialNoTopbarState();
        syncNoTopbarRailGeometry();
    });
})();
</script>
HTML;
            },
        );
    }

    /**
     * @return array{colors: array, tokens?: array}|null
     */
    protected function activeTheme(): ?array
    {
        $themes = config('filament-encstudio.themes.items', []);
        $key = PreferenceResolver::theme();

        return $themes[$key] ?? null;
    }

    /*
    |--------------------------------------------------------------------
    | DESIGN TOKENS
    |--------------------------------------------------------------------
    */

    /**
     * Inject `:root { --enc-radius-md: ...; --enc-shadow-lg: ...; ... }`
     * di <head> tiap request, dibangun dari config('filament-encstudio.
     * design_tokens') + override 'tokens' milik tema aktif (kalau ada).
     * enc-theme.css.stub membaca variable ini lewat var(--enc-xxx,
     * fallback) — jadi ganti radius/shadow/kecepatan animasi cukup edit
     * config, tidak perlu buka file CSS sama sekali.
     *
     * Kalau 'design_tokens.enabled' => false, hook ini tidak
     * menghasilkan apa-apa — CSS package tetap jalan pakai nilai
     * fallback yang sudah ditulis langsung di stub.
     */
    protected function registerDesignTokensHook(): void
    {
        Filament::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function (): string {
                if (! DesignTokens::enabled()) {
                    return '';
                }

                $themeOverrides = $this->activeTheme()['tokens'] ?? [];
                $variables = DesignTokens::toCssVariables($themeOverrides);

                if (trim($variables) === '') {
                    return '';
                }

                $style = "<style>:root {\n{$variables}\n}";

                // 'font.sans' MENIMPA font seluruh panel (bukan cuma
                // jadi variable pasif) — kalau kamu isi ini di config,
                // kita langsung terapkan lewat selector body di sini,
                // supaya tidak perlu edit theme.css/tailwind.config.js
                // manual hanya untuk ganti font.
                $font = config('filament-encstudio.design_tokens.font.sans');

                if (is_string($font) && trim($font) !== '') {
                    $style .= "\nbody { font-family: var(--enc-font-sans); }";
                }

                return $style.'</style>';
            },
        );
    }

    /*
    |--------------------------------------------------------------------
    | NAVIGASI
    |--------------------------------------------------------------------
    */

    /**
     * Atur mode navigasi (side/top) untuk panel yang sedang dilayani,
     * sesuai preferensi user. Closure dievaluasi ulang setiap kali
     * Filament mengecek hasTopNavigation() saat render.
     */
    protected function registerLayoutHook(): void
    {
        Filament::serving(function (): void {
            $panel = Filament::getCurrentPanel();

            if (! $panel) {
                return;
            }

            $layout = PreferenceResolver::navLayout();

            // Top navigation renders icons directly through Blade Icons.
            // Normalize legacy/bare navigation icon values before Filament's
            // top-navigation view consumes them (e.g. `home` ->
            // `heroicon-o-home`). This also keeps the sidebar and command
            // palette consistent without modifying Resource/Page definitions.
            IconResolver::normalizeNavigation(Filament::getNavigation());

            /*
             * Layout is structural:
             * - sidebar    : native sidebar + native topbar
             * - compact    : native sidebar, JS turns it into an icon rail
             * - no_topbar  : native sidebar, native topbar disabled
             * - topbar     : native horizontal navigation, sidebar disabled
             *
             * We deliberately do NOT simulate these modes with opacity /
             * pointer-events. Filament's own Panel configuration remains the
             * source of truth for the shell.
             */
            $panel
                ->topbar($layout !== 'no_topbar')
                ->topNavigation($layout === 'topbar');

            if ($layout === 'no_topbar') {
                $panel->userMenu(position: UserMenuPosition::Sidebar);
            }
        });
    }

    /*
    |--------------------------------------------------------------------
    | NAVIGASI    /**
     * Sembunyikan navigation group yang ada di daftar hidden milik user
     * — tanpa menyentuh file Resource/Page satu-satu. Lihat catatan
     * trade-off lengkap di README & config/filament-encstudio.php.
     */

    /*
    |--------------------------------------------------------------------
    | RENDER HOOK UI
    |--------------------------------------------------------------------
    */

    /**
     * SATU item "Preferensi Tampilan" di dropdown menu avatar (dulu:
     * 2 item terpisah "Tema" & "Navigasi" dari 2 package berbeda).
     */
    protected function registerUserMenuSwitcher(): void
    {
        Filament::registerRenderHook(
            PanelsRenderHook::USER_MENU_PROFILE_AFTER,
            fn (): string => auth()->check()
                ? Blade::render('@livewire(\'enc-preference-switcher\')')
                : '',
        );
    }

    /**
     * Presentation adapters for Filament-owned overlays. EncStudio does not
     * replace Filament's user menu or notification manager; it only adds a
     * stable semantic hook so the design-token layer can style those surfaces.
     */
    protected function registerComponentUiAdapters(): void
    {
        Filament::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function (): string {
                return <<<'HTML'
<script>
(function () {
    function markOwnedSurfaces() {
        document.querySelectorAll('.fi-user-menu, [role="dialog"][data-notification], .fi-notifications, .fi-no-notifications').forEach(function (el) {
            if (el.matches('.fi-user-menu')) el.classList.add('enc-user-menu-surface');
            if (el.matches('.fi-notifications, .fi-no-notifications') || el.hasAttribute('data-notification')) el.classList.add('enc-notification-surface');
        });
    }
    markOwnedSurfaces();
    document.addEventListener('livewire:navigated', markOwnedSurfaces);
    document.addEventListener('click', function () { window.setTimeout(markOwnedSurfaces, 0); }, true);
})();
</script>
HTML;
            },
        );
    }

    protected function registerVisualAuditHook(): void
    {
        if (! config('filament-encstudio.visual_audit.enabled', false)) {
            return;
        }

        Filament::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function (): string {
                return view('filament-encstudio::ux.visual-audit', [
                    'consoleGroup' => (string) config('filament-encstudio.visual_audit.console_group', 'EncStudio Visual Audit'),
                ])->render();
            },
        );
    }

    protected function registerUxHook(): void
    {
        Filament::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function (): string {
                if (! config('filament-encstudio.ux.loading_bar', true) && ! config('filament-encstudio.ux.command_palette', true)) {
                    return '';
                }

                return view('filament-encstudio::ux.enc-ux', [
                    'loadingBar' => (bool) config('filament-encstudio.ux.loading_bar', true),
                    'skeleton' => (bool) config('filament-encstudio.ux.skeleton', true),
                    'commandPalette' => (bool) config('filament-encstudio.ux.command_palette', true),
                ])->render();
            },
        );
    }
}
