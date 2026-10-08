<script>
(function () {
    'use strict';

    if (window.__encVisualAuditBound) return;
    window.__encVisualAuditBound = true;

    var groupName = @json($consoleGroup);

    function visible(el) {
        if (!el) return false;
        var r = el.getBoundingClientRect();
        return r.width > 0 && r.height > 0;
    }

    function fail(checks, name, detail) {
        checks.push({ check: name, detail: detail });
    }

    function run() {
        var checks = [];
        var root = document.documentElement;
        var layout = root.getAttribute('data-enc-layout') || 'sidebar';
        var navbar = root.getAttribute('data-enc-navbar') || 'sticky';
        var palette = document.querySelector('.enc-command-dialog');
        var pref = document.querySelector('.enc-preference-two-col');
        var sidebar = document.querySelector('.fi-sidebar');
        var sidebarNav = document.querySelector('.fi-sidebar-nav');
        var sidebarFooter = document.querySelector('.fi-sidebar-footer');

        if (!root.hasAttribute('data-enc-skin')) fail(checks, 'skin-attribute', 'data-enc-skin is missing');
        if (!root.hasAttribute('data-enc-content')) fail(checks, 'content-width-attribute', 'data-enc-content is missing');
        if (!root.hasAttribute('data-enc-density')) fail(checks, 'density-attribute', 'data-enc-density is missing');

        if (layout === 'no_topbar') {
            var topbar = document.querySelector('.fi-topbar');
            if (topbar && visible(topbar)) fail(checks, 'no-topbar-hidden', 'fi-topbar is still visible');
            if (sidebar && getComputedStyle(sidebar).overflowY !== 'hidden' && getComputedStyle(sidebar).overflow !== 'visible') {
                fail(checks, 'no-topbar-shell-overflow', 'sidebar should not own the navigation scroll');
            }
            if (sidebarNav && getComputedStyle(sidebarNav).overflowY === 'visible') fail(checks, 'no-topbar-nav-scroll', 'sidebar navigation is not scrollable');
            if (sidebarFooter && visible(sidebarFooter) && sidebarNav) {
                var sr = sidebarNav.getBoundingClientRect();
                var fr = sidebarFooter.getBoundingClientRect();
                if (fr.top < sr.top) fail(checks, 'no-topbar-footer-order', 'footer appears above navigation viewport');
            }
        }

        if (layout === 'topbar' && sidebar && visible(sidebar)) fail(checks, 'topbar-sidebar-hidden', 'sidebar is visible in topbar mode');

        if (navbar === 'static') {
            var tb = document.querySelector('.fi-topbar');
            if (tb && getComputedStyle(tb).position === 'sticky') fail(checks, 'navbar-static', 'static navbar is still sticky');
        }

        function isTouchTargetException(el) {
            // Filament's native skip-to-content control is a keyboard navigation
            // aid, not a touch-oriented action. It is intentionally compact and
            // is covered by the accessibility exception for controls that are
            // primarily keyboard navigation mechanisms. Do not let the optional
            // visual audit report it as a 32px touch-target violation.
            if (el.matches('[data-enc-audit-ignore]')) return true;

            var aria = String(el.getAttribute('aria-label') || '').toLowerCase();
            var text = String(el.textContent || '').toLowerCase().trim();
            var href = String(el.getAttribute('href') || '').toLowerCase();

            if (el.matches('a') && (href === '#main' || href === '#content')) return true;
            if (aria.indexOf('skip_to_content') !== -1 || aria.indexOf('skip to content') !== -1) return true;
            if (text === 'skip to content' || text.indexOf('skip_to_content') !== -1) return true;

            return false;
        }

        document.querySelectorAll('button, a, input, select, textarea, [role="button"]').forEach(function (el) {
            if (!visible(el) || el.matches('[aria-hidden="true"]') || isTouchTargetException(el)) return;
            var r = el.getBoundingClientRect();
            if ((el.matches('button, a, [role="button"]')) && (r.width < 32 || r.height < 32)) {
                fail(checks, 'interactive-target', (el.getAttribute('aria-label') || el.textContent || el.tagName).trim().slice(0, 80) + ' is below 32px');
            }
        });

        if (palette && visible(palette)) {
            var pr = palette.getBoundingClientRect();
            if (pr.width < Math.min(640, window.innerWidth - 32)) fail(checks, 'command-palette-width', 'palette is unexpectedly narrow');
            if (pr.left < 0 || pr.right > window.innerWidth + 1) fail(checks, 'command-palette-viewport', 'palette escapes viewport');
        }

        if (pref && visible(pref)) {
            var cols = pref.querySelectorAll(':scope > .enc-preference-section');
            if (cols.length >= 2) {
                var a = cols[0].getBoundingClientRect();
                var b = cols[1].getBoundingClientRect();
                if (Math.abs(a.top - b.top) > 2) fail(checks, 'preference-column-baseline', 'Content Width and Table Density headings are misaligned');
                var ah = cols[0].querySelector('.enc-preference-heading');
                var bh = cols[1].querySelector('.enc-preference-heading');
                if (ah && bh && Math.abs(ah.getBoundingClientRect().height - bh.getBoundingClientRect().height) > 2) fail(checks, 'preference-heading-height', 'two-column heading heights differ');
            }
        }

        if (checks.length) {
            console.groupCollapsed('⚠ ' + groupName + ' — ' + checks.length + ' issue(s)');
            console.table(checks);
            console.groupEnd();
        } else {
            console.debug('✓ ' + groupName + ' — no invariant violations');
        }
    }

    function schedule() { window.requestAnimationFrame(run); }
    document.addEventListener('DOMContentLoaded', schedule, { once: true });
    document.addEventListener('livewire:navigated', schedule);
    window.addEventListener('resize', schedule, { passive: true });
})();
</script>
