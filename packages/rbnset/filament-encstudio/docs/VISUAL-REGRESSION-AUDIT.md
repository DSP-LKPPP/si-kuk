# v0.27 Visual Regression & Layout Consistency Audit

## Goal

v0.27 is a stabilization release. The objective is to make the same EncStudio component behave consistently across layout, appearance and viewport combinations before adding more product features.

## Matrix

Test these combinations:

| Dimension | Values |
|---|---|
| Appearance | Light / Dark / System |
| Navigation | Sidebar / Compact / No Topbar / Topbar |
| Width | Boxed / Full Width |
| Density | Comfortable / Compact |
| Skin | Default / Glass / Soft / Elegant |
| Viewport | Desktop / Tablet / Mobile |

## Critical invariants

1. **No Topbar desktop** — sidebar shell is viewport-bound; only `.fi-sidebar-nav` scrolls. Footer/account remains at the bottom.
2. **Mobile/tablet drawer** — navigation can scroll and account/notification controls remain reachable.
3. **Compact** — icons never become visually invisible or collapse below the navigation hit area.
4. **Topbar** — sidebar is absent; Navbar Behavior applies only to the topbar.
5. **Preference** — Content Width and Table Density share the same heading baseline and option start.
6. **Command Palette** — search uses the available dialog width and results have a restrained scrollbar.
7. **Overlay** — preference and command overlays sit above the shell and are not clipped by navigation containers.
8. **Focus** — keyboard focus remains visible and uses the Accent Color token.
9. **Reduced motion** — transforms and long transitions are disabled when requested by the OS/browser.
10. **Loading** — v0.26 timing remains unchanged: no artificial delay, progress after 160ms, contextual skeleton after 500ms.

## Optional browser audit

In `config/filament-encstudio.php`:

```php
'visual_audit' => [
    'enabled' => true,
],
```

Reload the panel and open DevTools Console. After every Livewire navigation or resize, EncStudio reports either:

- `✓ EncStudio Visual Audit — no invariant violations`
- or a collapsed warning group with a table of failed invariants.

The audit is disabled by default and should normally remain disabled in production.

## Manual visual test

For each matrix combination:

1. Open a resource list with enough rows to scroll.
2. Scroll the page to the bottom.
3. Verify the navigation shell does not drift with the content.
4. Open avatar, notification, preference and Command Palette.
5. Navigate using keyboard only.
6. Toggle Light/Dark/System using Filament's native appearance control.
7. Test at 100%, 125% and 200% browser zoom.
8. Enable `prefers-reduced-motion` and repeat the overlay/navigation test.
9. Throttle Network to Slow 3G and verify the v0.26 loading contract.

## Release gate

v0.27 is considered visually stable only when there are no critical invariant violations and no clipping, overlap, unreadable text, inaccessible focus state, or unreachable navigation/account controls in the matrix above.
