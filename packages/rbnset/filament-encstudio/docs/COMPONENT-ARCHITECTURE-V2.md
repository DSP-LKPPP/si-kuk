# EncStudio v0.29 — Component Architecture v2

## Goal

Keep EncStudio reusable and maintainable without turning every markup fragment into a component.

## Layers

- **Tokens** — CSS/design variables and semantic values.
- **Primitives** — small visual building blocks: button, icon button, badge, surface, divider, skeleton.
- **Components** — reusable UX units: preference choice/section, command item/footer, notification surface, user-menu surface.
- **Navigation** — sidebar/topbar/mobile navigation compositions.
- **Patterns** — page-level loading, tables/forms, empty/error states.
- **Page-specific markup** — stays local when it has no proven reuse case.

## Rules

1. Extract a component when it has a stable API and is reused or has meaningful independent behavior.
2. Keep Filament-specific behavior at the integration boundary; keep primitives framework-light.
3. Do not create components merely to wrap one `<div>`.
4. Prefer slots and explicit props over hidden global state.
5. Keep query/data fetching out of purely presentational components.
6. Keep authorization and resource discovery in the Livewire/integration layer.
7. Avoid persistent caches for user-specific navigation metadata.

## Command Palette

`resources/views/components/command/item.blade.php` is the canonical visual item. The Livewire class remains responsible for filtering, authorization-aware discovery, and bounded results.

## Performance boundary

Presentation components must not introduce database queries. Search queries are performed only by the Command Palette integration and are bounded by configured limits.
