# EncStudio v0.23 Component Architecture

v0.23 connects the Design Token foundation to the existing Preference Panel and Command Palette without replacing Filament-owned behavior.

## Ownership

- **Filament:** navigation discovery, authorization, user menu lifecycle, notifications, global search, Livewire lifecycle.
- **EncStudio:** presentation, semantic tokens, reusable Blade primitives, preference composition, command-palette presentation.

## Reusable layers

```text
Design Tokens
    ↓
Primitives
    ├── Button / Icon Button
    ├── Badge / Surface
    ├── Shortcut / Skeleton / Empty State
    └── Preference Choice
    ↓
Feature components
    ├── Navigation
    ├── Preference Panel
    ├── Command Palette
    ├── User Menu Surface
    └── Notification Surface
    ↓
Filament layout
```

## Blade namespace

Package anonymous components are exposed through `x-enc::`:

```blade
<x-enc::preference.section ... />
<x-enc::preference.choice ... />
<x-enc::command.item ... />
<x-enc::command.footer />
```

## Refactor rule

Do not duplicate Filament behavior just to style it. Wrap or adapt the presentation layer instead. This keeps upgrades to Filament safer and avoids duplicate authorization/query state.
