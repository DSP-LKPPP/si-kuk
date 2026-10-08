# EncStudio v0.30 — Brand Identity + UI Refinement

v0.30 establishes the semantic visual layer on top of the v0.19 design tokens.

## Goals

- Light and Dark use the same semantic roles and geometry.
- Filament remains the owner of the primary color scale.
- EncStudio components consume semantic roles such as `--enc-text`, `--enc-border`, and `--enc-surface`.
- Focus, input, table, surface, compact navigation, and glass states share one interaction language.
- No new database queries or Livewire requests are introduced.

## Dark/Light parity

The same component should retain the same spacing, radius, hit area, typography hierarchy, and interaction behavior in both themes. Only semantic surface/text values change.

## Glass

Glass surfaces are intentionally opaque enough to preserve readability. The effect is blur + subtle translucency, not a transparent window over the application.

## Atomic boundary

This release does not turn every DOM fragment into a Blade component. Components are extracted only when they have a reusable responsibility or a stable visual contract.

## v0.30.1 — No Topbar brand rail

The No Topbar desktop sidebar is physically pinned to the left edge in both expanded and collapsed states. The native Filament brand remains visible as a compact mark when collapsed. The native sidebar control keeps its original action and Alpine state; EncStudio only changes its visual affordance to a double-chevron control.


## v0.30.2 — No Topbar rail geometry

The No Topbar desktop rail now uses a stable collapsed width, keeps the real brand logo visible, and applies the same navigation icon geometry to collapsed items, footer controls, and the modern sidebar control. The native Filament sidebar state remains authoritative.
