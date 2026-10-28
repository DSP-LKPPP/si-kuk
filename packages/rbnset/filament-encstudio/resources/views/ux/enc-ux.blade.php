@if ($loadingBar)
<div id="enc-loading-bar" aria-hidden="true"></div>
@endif

@if ($commandPalette)
    @livewire('enc-command-palette')
@endif

<script>
(function () {
    var root = document.documentElement;
    var bar = document.getElementById('enc-loading-bar');
    var loadingTimer = null;
    var loadingRevealTimer = null;
    var skeletonRevealTimer = null;
    var livewireLoadingTimers = new WeakMap();
    var livewireActiveRequests = 0;
    var navigationInFlight = false;
    var navigationTargetUrl = '';
    var navigationSkeletonMode = '';
    var navigationFinished = false;
    var progressStarted = false;
    var navbarCleanup = null;
    var layoutCleanup = null;
    var sidebarScrollCleanup = null;
    var appearanceCleanup = null;
    var appearanceObserver = null;
    var userMenuPositionCleanup = null;
    var navigationLoader = null;

    function detectNavigationSkeleton(targetUrl, explicitMode) {
        var url = String(targetUrl || '').toLowerCase();
        var path = '';
        try { path = new URL(targetUrl || window.location.href, window.location.href).pathname.toLowerCase(); } catch (e) {}

        if (/^(table|form|dashboard|page)$/i.test(explicitMode || '')) return explicitMode.toLowerCase();

        if (/\/(create|edit)(?:\/|$)/i.test(path) || /(?:^|[?&])(?:create|edit)=/i.test(url)) return 'form';
        if (/\/(dashboard|overview)(?:\/|$)/i.test(path) || /dashboard|overview/i.test(path)) return 'dashboard';
        if (/\/(table|list|index)(?:\/|$)/i.test(path)) return 'table';

        // Filament resources generally resolve to a resource index URL without
        // an explicit /index segment. Prefer a table skeleton for those URLs.
        if (document.querySelector('.fi-ta-ctn, .fi-ta-table')) return 'table';
        if (document.querySelector('.fi-fo-component-ctn, .fi-fo-field-wrp, .fi-fo-builder')) return 'form';
        if (document.querySelector('.fi-wi-stats-overview, .fi-wi-chart, .fi-dashboard')) return 'dashboard';
        return 'page';
    }

    function findContentTarget() {
        var selectors = ['.fi-main-ctn', '.fi-main', '.fi-page', 'main'];
        for (var i = 0; i < selectors.length; i++) {
            var candidate = document.querySelector(selectors[i]);
            if (candidate && candidate.getBoundingClientRect().width > 0) return candidate;
        }
        return document.body;
    }

    function getShellRect() {
        var layout = root.getAttribute('data-enc-layout') || 'sidebar';
        var top = 0;
        var left = 0;
        var right = window.innerWidth;
        var bottom = window.innerHeight;
        var sidebar = document.querySelector('.fi-sidebar');
        var topbar = document.querySelector('.fi-topbar');
        var desktop = window.matchMedia && window.matchMedia('(min-width: 64rem)').matches;

        if (desktop && layout !== 'topbar' && sidebar) {
            var sidebarRect = sidebar.getBoundingClientRect();
            if (sidebarRect.width > 0) left = Math.max(left, sidebarRect.right);
        }

        if (topbar && layout !== 'no_topbar') {
            var topbarRect = topbar.getBoundingClientRect();
            if (topbarRect.height > 0) top = Math.max(top, topbarRect.bottom);
        }

        return {
            top: Math.max(0, Math.min(top, window.innerHeight)),
            left: Math.max(0, Math.min(left, window.innerWidth)),
            width: Math.max(0, right - left),
            height: Math.max(0, bottom - top),
        };
    }

    function getContentRect() {
        var target = findContentTarget();
        var rect = target.getBoundingClientRect();
        var cs = window.getComputedStyle(target);
        var shell = getShellRect();
        var top = Math.max(shell.top, Math.min(window.innerHeight, rect.top));
        var left = Math.max(shell.left, Math.min(window.innerWidth, rect.left));
        var bottom = Math.min(window.innerHeight, Math.max(top, rect.bottom));
        var right = Math.min(window.innerWidth, Math.max(left, rect.right));

        if (target === document.body) {
            top = shell.top;
            left = shell.left;
            right = shell.left + shell.width;
            bottom = shell.top + shell.height;
        }

        return {
            top: top,
            left: left,
            width: Math.max(0, right - left),
            height: Math.max(0, bottom - top),
            paddingTop: cs.paddingTop,
            paddingRight: cs.paddingRight,
            paddingBottom: cs.paddingBottom,
            paddingLeft: cs.paddingLeft,
            shell: shell,
        };
    }

    function ensureNavigationLoader() {
        if (navigationLoader) return navigationLoader;

        navigationLoader = document.createElement('div');
        navigationLoader.id = 'enc-navigation-loader';
        navigationLoader.setAttribute('aria-live', 'polite');
        navigationLoader.setAttribute('aria-label', 'Memuat halaman');
        navigationLoader.innerHTML =
            '<div class="enc-navigation-surface" role="status" aria-live="polite">' +
                '<div class="enc-loader-brandline" data-enc-loader-brandline aria-hidden="true">' +
                    '<span class="enc-loader-brand-dot"></span>' +
                    '<span class="enc-loader-brand-name">EncStudio</span>' +
                '</div>' +
                '<div class="enc-loader-content" data-enc-loader-content aria-hidden="true"></div>' +
            '</div>';
        document.body.appendChild(navigationLoader);
        return navigationLoader;
    }

    function positionNavigationLoader() {
        if (!navigationLoader) return;
        var surface = navigationLoader.querySelector('.enc-navigation-surface');
        var content = navigationLoader.querySelector('[data-enc-loader-content]');
        if (!surface || !content) return;

        var shell = getShellRect();
        var rect = getContentRect();

        surface.style.top = shell.top + 'px';
        surface.style.left = shell.left + 'px';
        surface.style.width = shell.width + 'px';
        surface.style.height = shell.height + 'px';
        surface.style.padding = '0';

        content.style.position = 'absolute';
        content.style.top = Math.max(0, rect.top - shell.top) + 'px';
        content.style.left = Math.max(0, rect.left - shell.left) + 'px';
        content.style.width = Math.max(0, rect.width) + 'px';
        content.style.minHeight = Math.max(0, rect.height) + 'px';
        content.style.paddingTop = rect.paddingTop;
        content.style.paddingRight = rect.paddingRight;
        content.style.paddingBottom = rect.paddingBottom;
        content.style.paddingLeft = rect.paddingLeft;
    }

    function renderNavigationSkeleton(targetUrl) {
        var loader = ensureNavigationLoader();
        var content = loader.querySelector('[data-enc-loader-content]');
        if (!content) return;
        var mode = detectNavigationSkeleton(targetUrl, navigationSkeletonMode);
        content.setAttribute('data-enc-loader-mode', mode);
        content.innerHTML = '';

        if (mode === 'table') {
            content.innerHTML =
                '<div class="enc-nav-skeleton-head"><span></span><i></i></div>' +
                '<div class="enc-nav-skeleton-toolbar"><span></span><span></span><span></span></div>' +
                '<div class="enc-nav-skeleton-table">' +
                    Array.from({length: 7}, function () {
                        return '<div class="enc-nav-skeleton-row"><i></i><i></i><i></i><i></i><i></i></div>';
                    }).join('') +
                '</div>';
            return;
        }

        if (mode === 'form') {
            content.innerHTML =
                '<div class="enc-nav-skeleton-head"><span></span><i></i></div>' +
                '<div class="enc-nav-skeleton-form">' +
                    '<div><i></i><span></span></div><div><i></i><span></span></div>' +
                    '<div class="is-wide"><i></i><span></span></div><div class="is-wide"><i></i><span></span></div>' +
                '</div>';
            return;
        }

        if (mode === 'dashboard') {
            content.innerHTML =
                '<div class="enc-nav-skeleton-head"><span></span><i></i></div>' +
                '<div class="enc-nav-skeleton-cards"><i></i><i></i><i></i><i></i></div>' +
                '<div class="enc-nav-skeleton-chart"><i></i></div>';
            return;
        }

        content.innerHTML =
            '<div class="enc-nav-skeleton-head"><span></span><i></i></div>' +
            '<div class="enc-nav-skeleton-lines"><i></i><i></i><i></i><i></i></div>';
    }

    function startProgressBar() {
        if (!bar) return;
        progressStarted = true;
        bar.classList.remove('is-complete');
        bar.classList.add('is-loading');
    }

    function completeProgressBar() {
        if (!bar || !progressStarted) return;
        progressStarted = false;
        bar.classList.remove('is-loading');
        bar.classList.add('is-complete');
        clearTimeout(loadingTimer);
        loadingTimer = setTimeout(function () {
            bar.classList.remove('is-complete');
        }, Number({{ (int) config('filament-encstudio.ux.loading.complete_fade_ms', 220) }}));
    }

    function startLoading(targetUrl, options) {
        options = options || {};
        var loader = ensureNavigationLoader();
        clearTimeout(loadingTimer);
        clearTimeout(loadingRevealTimer);
        clearTimeout(skeletonRevealTimer);
        navigationInFlight = true;
        navigationFinished = false;
        navigationTargetUrl = String(targetUrl || window.location.href);
        navigationSkeletonMode = /^(table|form|dashboard|page)$/i.test(options.skeletonMode || '') ? options.skeletonMode.toLowerCase() : '';
        progressStarted = false;

        var progressDelay = Number({{ (int) config('filament-encstudio.ux.loading.progress_delay_ms', 160) }});
        var skeletonDelay = Number({{ (int) config('filament-encstudio.ux.loading.skeleton_delay_ms', 500) }});

        loadingRevealTimer = setTimeout(function () {
            if (!navigationInFlight || navigationFinished) return;
            startProgressBar();
        }, Math.max(0, progressDelay));

        if (options.skeleton === false || !{{ $skeleton ? 'true' : 'false' }}) return;

        skeletonRevealTimer = setTimeout(function () {
            if (!navigationInFlight || navigationFinished) return;
            renderNavigationSkeleton(navigationTargetUrl);
            positionNavigationLoader();
            loader.classList.add('is-visible');
            document.body.classList.add('enc-navigation-loading');
        }, Math.max(skeletonDelay, progressDelay));
    }

    function finishLoading() {
        navigationInFlight = false;
        navigationFinished = true;
        navigationSkeletonMode = '';
        clearTimeout(loadingRevealTimer);
        clearTimeout(skeletonRevealTimer);
        completeProgressBar();
        document.body.classList.remove('enc-navigation-loading');
        if (navigationLoader) navigationLoader.classList.remove('is-visible');
    }

    function startLivewireProgress() {
        if (navigationInFlight) return;
        startProgressBar();
    }

    function finishLivewireProgress() {
        if (navigationInFlight || livewireActiveRequests > 0) return;
        completeProgressBar();
    }

    function bindLivewireRequestLoading() {
        if (!{{ config('filament-encstudio.ux.loading.livewire_requests', true) ? 'true' : 'false' }}) return;
        if (window.__encLivewireLoadingBound) return;
        window.__encLivewireLoadingBound = true;

        var bind = function () {
            if (!window.Livewire || typeof window.Livewire.hook !== 'function') return false;

            window.Livewire.hook('request', function ({ succeed, fail }) {
                livewireActiveRequests++;
                var delay = Number({{ (int) config('filament-encstudio.ux.loading.livewire_progress_delay_ms', 140) }});
                var timer = setTimeout(function () {
                    if (livewireActiveRequests > 0 && !navigationInFlight) startLivewireProgress();
                }, delay);

                var finish = function () {
                    clearTimeout(timer);
                    livewireActiveRequests = Math.max(0, livewireActiveRequests - 1);
                    finishLivewireProgress();
                };

                if (typeof succeed === 'function') succeed(finish);
                if (typeof fail === 'function') fail(finish);
            });
            return true;
        };

        if (!bind()) {
            document.addEventListener('livewire:init', bind, { once: true });
        }
    }

    function getSidebarStore() {
        try {
            return window.Alpine && Alpine.store('sidebar') ? Alpine.store('sidebar') : null;
        } catch (e) {
            return null;
        }
    }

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

    function syncNoTopbarSidebarState() {
        var layout = root.getAttribute('data-enc-layout');
        var sidebar = document.querySelector('.fi-sidebar');
        if (!sidebar || layout !== 'no_topbar' || !window.matchMedia || !window.matchMedia('(min-width: 64rem)').matches) {
            root.classList.remove('enc-no-topbar-sidebar-collapsed');
            return;
        }

        var store = getSidebarStore();
        var isOpen = null;
        if (store && typeof store.isOpen !== 'undefined') {
            isOpen = !!store.isOpen;
        } else {
            isOpen = !isDesktopPersistedCollapsed();
        }

        var wasCollapsed = root.classList.contains('enc-no-topbar-sidebar-collapsed');
        var isCollapsed = !isOpen;
        root.classList.toggle('enc-no-topbar-sidebar-collapsed', isCollapsed);

        var main = document.querySelector('.fi-main');
        var width = Math.max(0, Math.ceil(sidebar.getBoundingClientRect().width));
        if (isCollapsed && width > 96) {
            var collapsedValue = 'var(--collapsed-sidebar-width, var(--enc-sidebar-collapsed-width, 4.5rem))';
            root.style.setProperty('--enc-no-topbar-rail-width', collapsedValue);
            if (main) main.style.setProperty('--enc-no-topbar-rail-width', collapsedValue);
        } else if (width >= 48) {
            root.style.setProperty('--enc-no-topbar-rail-width', width + 'px');
            if (main) main.style.setProperty('--enc-no-topbar-rail-width', width + 'px');
        }

        if (wasCollapsed !== isCollapsed) {
            window.dispatchEvent(new CustomEvent('enc-sidebar-toggled', { detail: { isOpen: isOpen } }));
        }
    }

    function bindSidebarStateWatcher() {
        if (window.__encSidebarStateWatcherBound) return;
        var store = getSidebarStore();
        if (!store || !window.Alpine || typeof window.Alpine.effect !== 'function') {
            setTimeout(bindSidebarStateWatcher, 80);
            return;
        }
        window.__encSidebarStateWatcherBound = true;
        var lastOpen = store.isOpen;
        window.Alpine.effect(function () {
            var currentOpen = !!store.isOpen;
            syncNoTopbarSidebarState();
            if (currentOpen !== lastOpen) {
                lastOpen = currentOpen;
                window.dispatchEvent(new CustomEvent('enc-sidebar-toggled', { detail: { isOpen: currentOpen } }));
            }
        });
    }

    var previousBoundLayout = null;

    function bindLayoutBehavior() {
        if (layoutCleanup) {
            layoutCleanup();
            layoutCleanup = null;
        }

        var layout = root.getAttribute('data-enc-layout') || 'sidebar';
        var sidebar = document.querySelector('.fi-sidebar');
        if (!sidebar || !window.matchMedia || !window.matchMedia('(min-width: 64rem)').matches) return;

        var store = getSidebarStore();
        if (!store) {
            setTimeout(bindLayoutBehavior, 80);
            return;
        }

        bindSidebarStateWatcher();

        if (layout !== 'compact') {
            // Respect Filament's persisted desktop collapse state (`_x_isOpenDesktop`)
            // on page load/refresh. Only force `store.open()` when actively
            // switching out of `compact` mode within the same session.
            if (previousBoundLayout === 'compact') {
                try { store.open(); } catch (e) {}
            }
            previousBoundLayout = layout;
            root.classList.remove('enc-compact-expanded');
            syncNoTopbarSidebarState();
            return;
        }

        previousBoundLayout = layout;

        var leaveTimer = null;
        var setCompactOpen = function (openState) {
            // Mutate `store.isOpen` directly without calling `store.close()` / `store.open()`
            // so compact hover rail does not overwrite the user's persisted `isOpenDesktop` preference.
            try { store.isOpen = openState; } catch (e) {}
        };
        var open = function () {
            clearTimeout(leaveTimer);
            setCompactOpen(true);
            root.classList.add('enc-compact-expanded');
        };
        var close = function () {
            clearTimeout(leaveTimer);
            setCompactOpen(false);
            root.classList.remove('enc-compact-expanded');
        };
        var onEnter = function () { open(); };
        var onLeave = function () {
            clearTimeout(leaveTimer);
            leaveTimer = setTimeout(close, 170);
        };
        var onFocusIn = function () { open(); };
        var onFocusOut = function (event) {
            if (!sidebar.contains(event.relatedTarget)) onLeave();
        };

        close();
        sidebar.addEventListener('mouseenter', onEnter);
        sidebar.addEventListener('mouseleave', onLeave);
        sidebar.addEventListener('focusin', onFocusIn);
        sidebar.addEventListener('focusout', onFocusOut);

        layoutCleanup = function () {
            clearTimeout(leaveTimer);
            sidebar.removeEventListener('mouseenter', onEnter);
            sidebar.removeEventListener('mouseleave', onLeave);
            sidebar.removeEventListener('focusin', onFocusIn);
            sidebar.removeEventListener('focusout', onFocusOut);
            root.classList.remove('enc-compact-expanded');
        };
    }

    function bindSidebarScrollIndicator() {
        if (sidebarScrollCleanup) sidebarScrollCleanup();
        var nav = document.querySelector('.fi-sidebar-nav');
        if (!nav) return;

        var timer = null;
        var onScroll = function () {
            nav.classList.add('is-enc-scrolling');
            clearTimeout(timer);
            timer = setTimeout(function () { nav.classList.remove('is-enc-scrolling'); }, 650);
        };

        nav.addEventListener('scroll', onScroll, { passive: true });
        sidebarScrollCleanup = function () {
            clearTimeout(timer);
            nav.removeEventListener('scroll', onScroll);
            nav.classList.remove('is-enc-scrolling');
        };
    }

    function applyPreference(key, value) {
        if (!value) return;
        var map = {
            skin: 'data-enc-skin',
            content_width: 'data-enc-content',
            table_density: 'data-enc-density',
            navbar_behavior: 'data-enc-navbar',
            nav_layout: 'data-enc-layout'
        };
        var attr = map[key];
        if (!attr) return;
        root.setAttribute(attr, value);
        if (key === 'navbar_behavior') bindNavbarBehavior();
        if (key === 'nav_layout') {
            bindLayoutBehavior();
            positionSidebarUserMenu();
        }
    }

    function bindNavbarBehavior() {
        if (navbarCleanup) navbarCleanup();
        var mode = root.getAttribute('data-enc-navbar') || 'sticky';
        var topbar = document.querySelector('.fi-topbar');
        if (!topbar || root.getAttribute('data-enc-layout') === 'no_topbar') return;

        topbar.classList.remove('enc-navbar-hidden');
        if (mode !== 'hidden') return;

        var lastY = window.scrollY;
        var ticking = false;
        var idleTimer = null;
        var threshold = 8;

        function onScroll() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(function () {
                var y = window.scrollY;
                var delta = y - lastY;
                if (y <= 16 || delta < -threshold) {
                    topbar.classList.remove('enc-navbar-hidden');
                } else if (delta > threshold && y > 72) {
                    topbar.classList.add('enc-navbar-hidden');
                }
                clearTimeout(idleTimer);
                idleTimer = setTimeout(function () { topbar.classList.remove('enc-navbar-hidden'); }, 700);
                lastY = y;
                ticking = false;
            });
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        navbarCleanup = function () {
            window.removeEventListener('scroll', onScroll);
            clearTimeout(idleTimer);
            topbar.classList.remove('enc-navbar-hidden');
        };
    }

    function bindNavigationLoaderPositioning() {
        var handler = function () {
            if (navigationInFlight && navigationLoader && navigationLoader.classList.contains('is-visible')) {
                positionNavigationLoader();
            }
        };
        window.addEventListener('resize', handler, { passive: true });
        window.addEventListener('orientationchange', handler, { passive: true });
        window.addEventListener('scroll', handler, { passive: true });
    }

    function bindFullNavigationLoading() {
        if (window.__encFullNavigationLoadingBound) return;
        window.__encFullNavigationLoadingBound = true;

        if (!{{ config('filament-encstudio.ux.loading.global_navigation_links', true) ? 'true' : 'false' }}) return;

        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[href]');
            if (!link || event.defaultPrevented) return;
            if (event.button !== undefined && event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (link.target && link.target !== '_self') return;
            if (link.hasAttribute('download')) return;
            if (link.closest('[data-enc-no-navigation-loading], .fi-modal, [role="dialog"]')) return;

            var href = link.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
            if (/^(mailto:|tel:|sms:)/i.test(href)) return;

            var url;
            try { url = new URL(href, window.location.href); } catch (e) { return; }
            if (url.origin !== window.location.origin) return;
            if (url.href === window.location.href) return;

            // Internal navigation is globally branded; individual widgets can
            // opt out with data-enc-no-navigation-loading.
            startLoading(url.href);
        }, true);
    }

    function nativeAppearanceControls() {
        var menu = document.querySelector('.fi-user-menu');
        if (!menu) return [];
        return Array.from(menu.querySelectorAll('button, a, [role="menuitem"]'));
    }

    function normalizedText(el) {
        return (el.innerText || el.textContent || el.getAttribute('aria-label') || '')
            .trim().replace(/\s+/g, ' ').toLowerCase();
    }

    function preferredAppearance() {
        var controls = nativeAppearanceControls();
        var selectors = [
            '[data-theme-mode]', '[data-theme-value]', '[data-theme]',
            '[aria-pressed="true"]', '[aria-current="true"]'
        ];

        for (var i = 0; i < selectors.length; i++) {
            var matches = document.querySelectorAll('.fi-user-menu ' + selectors[i]);
            for (var j = 0; j < matches.length; j++) {
                var value = matches[j].getAttribute('data-theme-mode') || matches[j].getAttribute('data-theme-value') || matches[j].getAttribute('data-theme');
                if (value && /^(light|dark|system)$/i.test(value)) return value.toLowerCase();
            }
        }

        for (var k = 0; k < controls.length; k++) {
            var text = normalizedText(controls[k]);
            var active = controls[k].getAttribute('aria-pressed') === 'true' ||
                controls[k].getAttribute('aria-current') === 'true' ||
                /\b(active|selected)\b/.test(controls[k].className || '');
            if (!active) continue;
            if (text === 'light' || text.startsWith('light ')) return 'light';
            if (text === 'dark' || text.startsWith('dark ')) return 'dark';
            if (text === 'system' || text.startsWith('system ')) return 'system';
        }

        try {
            var stored = localStorage.getItem('theme');
            if (stored === 'light' || stored === 'dark') return stored;
        } catch (e) {}

        var modeAttribute = root.getAttribute('data-theme-mode');
        if (modeAttribute && /^(light|dark|system)$/i.test(modeAttribute)) return modeAttribute.toLowerCase();
        return 'system';
    }

    function effectiveAppearance() {
        return root.classList.contains('dark') ? 'dark' : 'light';
    }

    function syncAppearance() {
        var section = document.querySelector('[data-enc-appearance-status]');
        if (!section) return;
        var preferred = preferredAppearance();
        var effective = effectiveAppearance();

        section.querySelectorAll('[data-appearance-option]').forEach(function (option) {
            var mode = option.getAttribute('data-appearance-option');
            var active = mode === preferred;
            option.classList.toggle('is-selected', active);
            option.setAttribute('aria-pressed', active ? 'true' : 'false');
            option.setAttribute('aria-current', active ? 'true' : 'false');
            option.title = mode === 'system'
                ? 'System · ' + (effective === 'dark' ? 'Dark' : 'Light')
                : mode.charAt(0).toUpperCase() + mode.slice(1);
        });
    }

    function applyFilamentAppearance(mode) {
        if (!/^(light|dark|system)$/.test(mode)) return false;

        try {
            // Filament's native theme contract is the `theme` localStorage key.
            // Update the same source of truth used by the native switcher, then
            // apply the resolved class immediately so the preference modal does
            // not require a page reload.
            localStorage.setItem('theme', mode);
        } catch (e) {}

        var resolved = mode === 'system'
            ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
            : mode;

        root.classList.toggle('dark', resolved === 'dark');
        root.style.colorScheme = resolved;
        syncAppearance();
        return true;
    }

    function clickNativeAppearance(mode) {
        var controls = nativeAppearanceControls();
        var selectors = [
            '[data-theme-mode="' + mode + '"]',
            '[data-theme-value="' + mode + '"]',
            '[data-theme="' + mode + '"]'
        ];

        for (var i = 0; i < selectors.length; i++) {
            var control = document.querySelector('.fi-user-menu ' + selectors[i]);
            if (control) {
                control.click();
                return true;
            }
        }

        for (var j = 0; j < controls.length; j++) {
            var text = normalizedText(controls[j]);
            if (text === mode || text.startsWith(mode + ' ')) {
                controls[j].click();
                return true;
            }
        }

        // The user menu can be closed while EncStudio's preference dialog is
        // open, so its native buttons may not exist in the DOM. In that case
        // use the exact localStorage contract used by Filament itself.
        return applyFilamentAppearance(mode);
    }

    function bindAppearanceStatus() {
        if (appearanceCleanup) appearanceCleanup();
        if (appearanceObserver) appearanceObserver.disconnect();

        var section = document.querySelector('[data-enc-appearance-status]');
        if (!section) return;

        var onClick = function (event) {
            var option = event.target.closest('[data-appearance-option]');
            if (!option) return;
            var mode = option.getAttribute('data-appearance-option');
            if (clickNativeAppearance(mode)) {
                setTimeout(syncAppearance, 40);
                setTimeout(syncAppearance, 180);
            }
        };
        var onNativeMenuClick = function (event) {
            if (event.target.closest('.fi-user-menu')) {
                setTimeout(syncAppearance, 50);
                setTimeout(syncAppearance, 250);
            }
        };

        section.addEventListener('click', onClick);
        document.addEventListener('click', onNativeMenuClick, true);

        var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        var onMedia = function () { syncAppearance(); };
        if (media) media.addEventListener('change', onMedia);

        appearanceObserver = new MutationObserver(function () { syncAppearance(); });
        appearanceObserver.observe(root, { attributes: true, attributeFilter: ['class', 'data-theme-mode'] });

        syncAppearance();
        appearanceCleanup = function () {
            section.removeEventListener('click', onClick);
            document.removeEventListener('click', onNativeMenuClick, true);
            if (media) media.removeEventListener('change', onMedia);
        };
    }

    function positionSidebarUserMenu() {
        // Filament owns the dropdown lifecycle and Popper positioning.
        // EncStudio only marks the sidebar user menu so CSS can provide a
        // high stacking layer without fighting Popper's inline transforms.
        if (userMenuPositionCleanup) {
            userMenuPositionCleanup();
            userMenuPositionCleanup = null;
        }

        if (root.getAttribute('data-enc-layout') !== 'no_topbar') return;
        if (!window.matchMedia('(min-width: 64rem)').matches) return;

        var sidebar = document.querySelector('.fi-sidebar');
        if (!sidebar) return;

        var userMenu = sidebar.querySelector('.fi-user-menu');
        if (!userMenu) return;

        userMenu.classList.add('enc-sidebar-user-menu');

        userMenuPositionCleanup = function () {
            userMenu.classList.remove('enc-sidebar-user-menu');
        };
    }

    function syncPreferenceAttributes() {
        bindLayoutBehavior();
        syncNoTopbarSidebarState();
        bindSidebarScrollIndicator();
        bindNavbarBehavior();
        bindAppearanceStatus();
        positionSidebarUserMenu();
    }

    document.addEventListener('livewire:navigate', function (event) {
        var url = event.detail && (event.detail.url || event.detail.href) ? (event.detail.url || event.detail.href) : window.location.href;
        startLoading(url);
    });
    document.addEventListener('livewire:navigated', function () {
        finishLoading();
        syncPreferenceAttributes();
        setTimeout(syncPreferenceAttributes, 100);
    });

    window.addEventListener('enc-preference-updated', function (event) {
        var detail = event.detail || {};
        applyPreference(detail.preference, detail.value);
        if (detail.preference === 'nav_layout') setTimeout(positionSidebarUserMenu, 120);
    });

    document.addEventListener('click', function (event) {
        var commandTrigger = event.target.closest('[data-enc-command-trigger]');
        if (commandTrigger) {
            event.preventDefault();
            window.dispatchEvent(new CustomEvent('enc-command-open'));
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            window.dispatchEvent(new CustomEvent('enc-command-toggle'));
        }
    });


    bindFullNavigationLoading();
    bindNavigationLoaderPositioning();
    bindLivewireRequestLoading();
    syncPreferenceAttributes();
    setTimeout(syncPreferenceAttributes, 120);
})();
</script>
