## Unreleased

- Keep the open No Topbar sidebar above Filament's mobile close overlay so navigation links remain clickable.

## v0.30.7 — No Topbar Content Canvas Geometry

- Fix Full Width content extending underneath the fixed No Topbar sidebar.
- Reserve the measured sidebar rail width through `--enc-no-topbar-rail-width`.
- Boxed content is centered inside the available canvas rather than the full viewport.
- Preserve native Filament navigation and sidebar controls.

# Changelog

## v0.30.6 — No Topbar Rail / Content Alignment

- Fixed No Topbar desktop content overlap when the native Filament sidebar is collapsed.
- Main content now receives an offset only when live DOM geometry detects an actual rail/content overlap.
- Preserved native Filament sidebar controls and state ownership.
- Standardized No Topbar navigation icons to the same 1.25rem size in expanded and collapsed states.
- Preserved the 2.75rem navigation item rhythm in the collapsed rail.
- Added ResizeObserver/MutationObserver synchronization for collapse, expand and responsive resize transitions.


## v0.30.5 — No Topbar Native Rail Position

- No Topbar desktop collapsed state now pins the native Filament sidebar to the left rail width.
- Does not replace Filament collapse controls, icons, logo behavior, or main-content geometry.
- Expanded state remains owned by Filament.
- No custom arrow, icon resize, or content offset is introduced.

v0.30.2 — No Topbar Rail Geometry Hotfix

- Fixed collapsed No Topbar sidebar geometry so the rail remains a true 4.5rem column instead of visually stretching or centering incorrectly.
- Preserved the real Filament brand logo in collapsed mode without forcing it into a square crop.
- Standardized collapsed navigation icons to the same 1.25rem optical size used by the expanded sidebar.
- Standardized the collapse/expand control to the same 2.75rem hit area as navigation items and enlarged its modern double-chevron.
- Stabilized expand/collapse layout geometry to reduce jumps and broken intermediate states.
- Kept notification/account footer controls aligned to the same icon/hit-area rhythm.

## v0.30.1 — No Topbar Brand Rail + Modern Sidebar Control

- Fixed desktop No Topbar collapsed sidebar so it stays pinned to the left edge.
- Preserved the native Filament brand/logo in collapsed state as a compact brand mark.
- Added a modern double-chevron visual for the native sidebar collapse/expand control without replacing its Alpine/Filament action.
- Kept the sidebar as the viewport-bound shell and the navigation as its scroll viewport.
- Kept Light/Dark interaction states visually consistent.
- No new Livewire requests, database state, or navigation implementation introduced.

## v0.28.0 — Performance + Livewire Hardening

- Added request-scoped `Performance` memoization without cross-user persistent search caching.
- Reduced Command Palette search debounce to 250ms by default and added configurable minimum query length.
- Moved Command Palette menu/action/recent/favorite derivation into computed properties.
- Added a request-scoped URL index to avoid repeated collection merges/lookups in the Blade template.
- Replaced repeated Collection counting in record search with bounded counters.
- Added explicit per-category and total record result guardrails.
- Preserved Filament Global Search as the authority for record search and authorization.
- Added `docs/PERFORMANCE-HARDENING.md`.

## v0.27.1 — Visual audit false-positive hotfix

- Excluded Filament's native skip-to-content keyboard aid from the optional 32px touch-target invariant.
- Kept the touch-target audit active for ordinary buttons, links, and role=button controls.
- Added an explicit `data-enc-audit-ignore` escape hatch for future keyboard-only/native controls that are intentionally exempt.
- Corrected the invariant from `width < 32 AND height < 32` to `width < 32 OR height < 32`, so undersized controls cannot slip through the audit.
- No runtime Livewire state, database migration, or navigation behavior changes.


# Changelog

## v0.27.0 — Visual Regression & Layout Consistency Audit

- Added an optional, lightweight browser-side layout invariant audit (`visual_audit.enabled`).
- Hardened responsive shell rules for Sidebar, Compact, No Topbar and Topbar modes.
- Kept sidebar navigation as the only desktop No Topbar scroll viewport; account/footer remains anchored.
- Hardened mobile navigation drawer scrolling so account/notification controls remain reachable.
- Unified preference two-column geometry so Content Width and Table Density share the same heading baseline and option start.
- Hardened Command Palette width, overlay stacking and scroll behavior.
- Added touch-target and focus-visible invariant checks to the optional audit.
- Preserved the v0.26 adaptive loading contract: no artificial latency; progress at 160ms and contextual skeleton at 500ms.
- No new persistent user state or database migration.


## v0.26.1 — Content-aware navigation loading

- Fixed navigation skeleton painting over the entire application shell.
- Sidebar and topbar now remain visible while a page skeleton is displayed.
- Skeleton surface is positioned from the actual Filament shell geometry.
- Skeleton content is positioned relative to the detected Filament content target.
- Desktop Sidebar, Compact, No Topbar, and Topbar layouts keep their navigation chrome stable during loading.
- Removed the opaque loader background from normal navigation loading.
- Preserved the existing `<160ms`, `160–500ms`, and `>500ms` loading contract.


## v0.26.0 — Global Adaptive Loading System (final)

- Global navigation loading uses an adaptive 160ms / 500ms contract.
- Fast navigation (<160ms) remains visually uninterrupted.
- 160–500ms navigation shows only a thin progress bar.
- Slow navigation (>500ms) keeps the progress indicator and reveals a content-aware skeleton.
- Navigation skeleton is constrained to the actual Filament content canvas; sidebar and topbar are not masked.
- Removed the blocking centered loading card for normal page navigation.
- Skeletons remain contextual for table, form, dashboard, and generic pages.
- Loader surface follows content bounds on resize/orientation changes.
- Livewire partial requests keep lightweight progress feedback instead of a full-page skeleton.
- Reduced-motion behavior remains supported.

# v0.26.0

- Added a global adaptive navigation loading system for internal page navigation.
- Fast navigation remains visually instant; no artificial one-second delay.
- Navigation progress starts immediately while the branded skeleton is deferred until 500ms.
- Added global same-origin navigation interception with opt-out via `data-enc-no-navigation-loading`.
- Added Livewire request progress feedback without showing a full-page skeleton for partial component updates.
- Kept full-page branded skeletons content-aware for table, form, dashboard, and generic page targets.
- Added centralized loading thresholds to `config/filament-encstudio.php`.
- Preserved reduced-motion behavior and existing v0.25.3 Command Palette optimizations.

# v0.25.3

- Optimize Command Palette ArrowUp/ArrowDown selection with local DOM updates and bounded scrolling.
- Add delayed, content-aware navigation skeletons for table, form, dashboard, and generic pages.
- Fast navigation no longer flashes the skeleton; loading feedback appears after a short threshold.
- Command Palette navigation participates in branded navigation loading.

# Changelog

## 0.25.2 - Command Palette Alpine parser hotfix

- Fixed the root `x-data` Alpine expression being truncated by an unescaped double quote inside the `tabindex` selector.
- This removes the cascading `Invalid or unexpected token`, `selectedIndex is not defined`, and `hasQuery is not defined` errors caused by the broken Alpine scope.
- Kept the shortcut footer state isolated to its own Alpine scope from v0.25.1.
- No database, migration, or Livewire public-state changes.


## 0.25.1 - Command Palette Alpine hotfix

- Fixed `showShortcuts is not defined` by making the shortcut guide state local to its footer component.
- Shortcut toggle now communicates through window-level custom events instead of relying on Alpine parent-scope leakage across Livewire/Blade component boundaries.
- Shortcut guide is reset reliably whenever the Command Palette opens or closes.
- Ctrl/Cmd + `/` still toggles the guide without introducing a new Livewire request.
- No database or public Livewire state changes.

## 0.24.0 - Motion System + Micro-animation Polish

- Added a centralized motion token layer: instant, fast, base, slow, easing, emphasized, decelerate, accelerate, hover lift, and press scale.
- Added restrained transform/opacity micro-interactions for EncStudio primitives and navigation.
- Added Alpine transition classes to the Command Palette for backdrop/dialog enter and leave states.
- Added reduced-motion overrides covering transitions and transforms.
- Avoided layout-property animation in the new motion layer to reduce reflow/repaint cost.
- Kept Filament-owned behavior and existing v0.23 component contracts intact.


## 0.23.0 - Component Architecture Refactor

- Refactored the Preference Panel into reusable EncStudio preference section/choice components.
- Refactored Command Palette item/footer presentation into reusable EncStudio components.
- Added presentation adapters for Filament-owned user menu and notification surfaces.
- Kept Filament as the source of truth for user-menu behavior, notifications, navigation, authorization, and global search.
- Reused v0.19 semantic design tokens for component states, borders, surfaces, focus, and motion.
- Added a namespaced anonymous Blade component path (`x-enc::...`).
- No database schema changes and no additional public Livewire state.


## 0.22.0 — Component Refactor: Sidebar + Topbar

- Refactored the existing Filament shell to consume the EncStudio primitive/navigation design contract without duplicating Filament navigation markup.
- Sidebar navigation, groups, active states, focus states, icon geometry, and topbar controls now use shared EncStudio tokens.
- Overlay surfaces inherit the same radius, border, shadow, and focus tokens.
- No new database state, migration, or duplicate Livewire navigation state.
- Filament remains the source of truth for routing, authorization, navigation discovery, and global search.
- Added reduced-motion handling to the adapter layer.


## 0.21.0 - Component Architecture

- Added reusable navigation components on top of the v0.19 design-token foundation.
- Added consistent component state styles for buttons, icon buttons, badges, surfaces, shortcuts, navigation, and topbar actions.
- Added navigation item/group/section/stack primitives with collapsed-sidebar support.
- Added scoped `enc-*` CSS to avoid overriding unrelated Filament components.
- Added component architecture documentation.
- Preserved v0.20 sidebar/topbar behavior and v0.18 performance architecture.


## v0.20.0
- Refactored desktop sidebar into a viewport-height shell with a dedicated scroll viewport.
- Anchored sidebar footer/account/notification area at the bottom on desktop.
- Preserved mobile Filament drawer while making the entire drawer reachable when navigation is long.
- Stabilized compact sidebar icon geometry and hit areas.
- Centralized topbar sticky/static/hidden structural behavior around design tokens.
- Added glass navigation opacity protection and reduced-motion support.
- No new database schema or public Livewire state.

## v0.19.0
- Design System + Design Tokens Foundation.

## 0.19.0 — Design System + Design Tokens Foundation

- Added semantic EncStudio design tokens for color, surface, text, border, spacing, typography, radius, shadow, motion, focus, z-index, and layout.
- Kept existing tokens backward-compatible so v0.18 themes continue to work.
- Added reusable Blade primitives: Button, Icon Button, Badge, Surface, Shortcut, Divider, Skeleton, and Empty State.
- Added component/state conventions and design-system documentation.
- Updated installer marker to `ENC STUDIO v0.19.0`.
- No new database columns or Livewire state were introduced.
- Existing Command Palette and performance behavior remain the baseline.

# Changelog

## [0.18.0] - 2026-08-30

### Performance + Livewire Audit
- Moved navigation, quick-action, resource metadata, and record-category metadata out of public Livewire state into computed properties.
- Reduced Livewire dehydration/hydration payload for Command Palette metadata.
- Added normalized/max-length search query handling to prevent oversized search input from reaching Global Search.
- Kept Global Search delegated to Filament; EncStudio only caps rendered results.
- Added configurable Command Palette debounce (`450ms` default).
- Added a repeatable performance/regression testing guide in `docs/PERFORMANCE-TESTING.md`.
- Preserved the v0.17.2 Command Palette UX and shortcut behavior.


## 0.17.2 - Command Palette limits & shortcut UX

- Added configurable result limits for menu, actions, favorites, recent items, and records.
- Reduced the default number of rendered palette items to keep the initial view concise.
- Added a scroll-only scrollbar indicator that stays hidden until the result list is scrolled.
- Moved shortcut discovery fully to the footer and removed visible shortcut badges from the scope tabs.
- Added `Ctrl + /` to toggle the shortcut guide while the palette is open. `Ctrl + K` remains the palette open/close shortcut.
- Kept browser-local recent/favorite state separate from Filament Global Search.

## 0.17.1 - Command Palette UX polish

- Fixed Livewire lifecycle-hook collision by renaming `hydrateClientState()` to `syncClientState()`.
- Removed the browser-native search clear control duplication by using a text input with one EncStudio clear action.
- Removed the visible `Ctrl K` badge from the search field; the footer now communicates `Ctrl K · Shortcut` and reveals the complete shortcut map on demand.
- Improved Favorites/Recent UX by preventing duplicate Favorite/Recent rows and making favorite actions visible and high-contrast in Light and Dark modes.
- Added explicit favorite button focus/hover/active states using the active Accent Color.
- Kept browser-local Recent/Favorites storage and Filament Global Search as the data backend.

## 0.17.0 - Command Palette 2.0

- Added browser-local Recent and Favorites for navigation and quick actions.
- Added quick Create actions for resources the current user can create.
- Kept Global Search as the data-search backend; no second database search engine.
- Added keyboard-first navigation with optional shortcut hints.
- Added data-category drill-down and improved empty states.
- Added reduced-motion handling for Command Palette controls.

## 0.16.6

- Fixed no-topbar sidebar scrolling with viewport-bound shell and footer.
- Fixed preference Appearance controls to use Filament native `theme` storage contract.
- Fixed Content Width / Table Density vertical alignment.
- Fixed Ctrl+K search input width and clear-button placement.

## 0.16.4

- Hardened responsive sidebar layout below 1024px: navigation is the only scroll region while account and notification controls stay pinned at the bottom.
- Desktop sidebar is viewport-bound so long navigation lists never move the shell itself during page scrolling.
- Redesigned command palette around EncStudio branding with keyboard-accessible scopes: `Alt+1` All, `Alt+2` Menu, `Alt+3` Data.
- Added hierarchical data filtering by resource/category without adding extra database queries beyond the existing Global Search provider request.
- Added arrow-key navigation and Enter activation for command results.
- Removed Filament branding from command-palette copy; it now presents as an EncStudio feature.
- Increased mobile search usability and added safe-area handling for sidebar footer.

# Changelog

## 0.16.3

- Fix top-navigation icon rendering when navigation items use bare icon names such as `home`.
- Normalize Filament Heroicon shorthands (`o-*`, `s-*`, `m-*`) before Blade Icons renders them.
- Centralize icon normalization in `Support\IconResolver` and reuse it in Command Palette.
- Normalize navigation items after Filament builds the navigation, without modifying Resource/Page definitions.


## v0.16.2

- Fixed No Topbar user-menu clipping in collapsed/minimized sidebar mode.
- Removed the custom fixed-position/Popper fight that caused dropdown flicker and layout jumps.
- Let Filament own dropdown coordinates and transitions; EncStudio now only provides a safe stacking layer and unclipped sidebar overflow.
- Kept `.fi-sidebar-nav` as the only scroll viewport so the sidebar hierarchy and footer remain stable.

## v0.16.1
- Fixed command palette rendering for Filament Heroicon enum shorthand values such as `o-home`, `s-home`, and `m-home`.
- Normalize shorthand icons to the registered Blade Icons `heroicon-*` names before rendering.
- Preserve custom/fully-qualified icon names and existing fallbacks.

## v0.16.0

- Fixed the critical `users.theme` collision by moving EncStudio Accent Color persistence to `users.color_theme`; Filament retains ownership of Light/Dark/System.
- Added an upgrade migration that copies only known EncStudio accent keys from the legacy `theme` column.
- Appearance cards now proxy Filament's native theme controls and use border-only active state.
- Compact rail is 4.5rem with explicit 1.25rem icon geometry for reliable visibility.
- Content Width and Table Density now share the same heading rhythm and align vertically.
- Navbar Behavior is limited to Sticky and Auto Hide and is explicitly documented as Topbar-only.
- No Topbar user-menu popovers are repositioned toward the content area.
- Ctrl/Cmd+K now combines menu search with Filament Global Search, so globally searchable records can be found by title and configured searchable attributes.
- Record search is debounced and skipped for empty/one-character queries.


## v0.15.1

- Improved active Light/Dark/System appearance feedback without duplicating Filament theme controls.
- Added branded navigation loader with progress bar and skeleton shimmer.
- Improved compact sidebar width and label transitions.
- Navigation loading now works for normal Filament links as well as Livewire navigation.


## 0.14.0

### UI/UX fixes
- Fixed `no_topbar` desktop sidebar so only the navigation column scrolls; account and notifications stay pinned at the bottom with a clear separator.
- Added an unobtrusive left-side scrollbar indicator that appears while scrolling and uses the active Accent Color.
- Fixed Compact mode labels disappearing in both light and dark themes; labels now become visible whenever the rail expands on hover/focus.
- Removed Menu Groups from EncStudio preferences and removed the runtime navigation-rebuild path.
- Improved preference dialog alignment for Content Width and Table Density.
- Preference controls now use the active Accent Color for selected borders/focus depth.
- Made Glassmorphism preference dialog substantially more opaque to preserve readability.
- Corrected Auto Hide navbar behavior: hide on downward scroll, reveal on upward scroll, and reveal again after the user stops scrolling.
- Kept Static listener-free and always visible, while Sticky remains viewport-attached.

### Command palette
- Reworked `Ctrl/Cmd + K` into a lightweight client-side navigation index.
- Searches only navigation/account entries instead of indexing table rows or page content, avoiding unnecessary DOM/query work on large datasets.
- Added ranking, categories, scope filters, keyboard navigation, and native Filament menu icons.

### Maintenance
- Removed the unused navigation-group discovery/runtime code.
- Appearance remains exclusively owned by Filament's native Light / Dark / System controls.
- Updated package target to Filament `^5.7.6` and Laravel/Illuminate `^13.0`.

## 0.13.0

### UI/UX
- Moved **Preferensi Tampilan** to one canonical location: the Filament avatar/user menu.
- Removed the duplicate no-topbar sidebar preference trigger.
- Removed the standalone topbar light/dark toggle.
- Appearance is now owned by Filament's native **Light / Dark / System** switcher, avoiding two sources of truth.
- In `no_topbar`, the preference entry follows the avatar because Filament moves the user menu into the sidebar.
- Compact mode keeps the sidebar icon-only when collapsed and expands on hover/focus using Filament's collapsible sidebar state.

### Performance & maintenance
- Removed unused AppearanceToggle and legacy SidebarPinController runtime components.
- Removed the topbar controller publish path and related dead CSS.
- Preference cache is no longer rewritten on every request.
- Removed duplicate appearance synchronization JavaScript from the UX layer.
- Updated package requirement to PHP 8.3+ for Laravel 13 compatibility.
- Updated package version to 0.13.0.

### Upgrade note
The existing `users.appearance` column is intentionally retained so upgrades do not require destructive schema changes. EncStudio 0.13 does not read or write that column; appearance is handled by Filament.

## 0.25.0
- Added accessibility and interaction audit layer.
- Added consistent focus-visible contract, touch target sizing, forced-colors support, reduced-motion behavior, and Command Palette focus management/ARIA semantics.

## 0.30.0
- Added semantic brand/UI refinement layer for light/dark parity.
- Unified typography, interaction, focus, input, table, surface, glass, and compact-navigation polish.
- Added v0.30 brand UI architecture documentation.


## 0.30.3
- Fixed duplicate No Topbar sidebar collapse/expand controls.
- Preserved the real project brand/logo in the collapsed rail.
- Restored consistent 20px navigation icon geometry in collapsed mode.
- Made the desktop No Topbar sidebar an opaque navigation surface so page content cannot bleed through.
- Kept native Filament sidebar actions and Alpine state as the source of truth.

## 0.30.4
- Reverted No Topbar collapse/expand visuals to Filament's native sidebar control and icon alias.
- Removed EncStudio pseudo-chevron controls and duplicate-control hiding logic.
- Removed custom No Topbar sidebar width forcing and main-content offset so Filament owns shell geometry.
- Preserved the real project logo in the collapsed rail without cropping it.
- Kept navigation scrolling and footer/account anchoring from the established No Topbar UX.
