# EncStudio v0.25 Accessibility & Interaction Audit

## Contract
- Keyboard focus is always visible with `:focus-visible`.
- Interactive controls use a minimum 44px touch target where appropriate.
- Command Palette uses dialog + combobox + listbox semantics and roving selection via `aria-activedescendant`.
- Tab focus is trapped inside the Command Palette while it is open.
- Focus returns to the invoking element after close.
- `Escape` closes overlays.
- Selected states do not rely on color alone.
- `prefers-reduced-motion` disables transform/reveal motion.
- `forced-colors: active` receives explicit high-contrast rules.

## Manual test matrix
1. Keyboard only: Tab/Shift+Tab through topbar, sidebar, preference controls and Command Palette.
2. Command Palette: open, type, ArrowUp/ArrowDown, Enter, Escape, Tab and Shift+Tab.
3. Verify focus returns to the launcher after closing the palette.
4. Enable Windows High Contrast / forced colors and verify active/focus states remain visible.
5. Enable browser/OS reduced motion and verify no transform/reveal animation remains.
6. Test touch at 100%, 125%, 200% zoom and verify controls remain usable.
7. Test Light/Dark/Glass and verify focus ring and selected states remain visible.
8. Use a screen reader to verify dialog name, search field, tabs, result count/state and favorite button labels.

## Automated checks
- PHP syntax check all `src/**/*.php`.
- CSS brace balance.
- Blade component scan for missing accessible labels on icon-only controls.
- Run Lighthouse accessibility in a production build.
