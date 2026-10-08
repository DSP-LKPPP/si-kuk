# EncStudio Design System — v0.19

## Prinsip

1. **Tokens before components** — semua komponen mengambil nilai visual dari semantic tokens.
2. **Semantic over literal** — gunakan `surface-panel`, `text-primary`, `border-default`, bukan warna literal.
3. **Filament remains the platform** — EncStudio menambah branding/UX tanpa menggantikan API Filament.
4. **No duplicated state** — appearance Light/Dark/System tetap milik Filament.
5. **Accessible by default** — focus-visible, reduced motion, contrast, dan target sentuh dijaga.

## Token groups

- `color` — brand/status colors.
- `surface` — page, sidebar, panel, elevated, overlay, hover, active.
- `text` — primary, secondary, muted, inverse.
- `border` — subtle, default, strong, focus.
- `spacing` — 1–12 untuk rhythm UI.
- `typography` — size, weight, line-height.
- `radius` — sm/md/lg/xl/pill.
- `shadow` — sm/md/lg.
- `motion` — fast/base/slow/easing.
- `focus` — ring width/color/offset.
- `z` — base/sticky/dropdown/modal/toast.
- `sidebar` — expanded/collapsed width.

## Reusable Blade primitives

```blade
<x-filament-encstudio::button variant="primary" icon="heroicon-m-plus">
    Buat Data
</x-filament-encstudio::button>

<x-filament-encstudio::icon-button
    icon="heroicon-m-star"
    label="Tambahkan favorit"
/>

<x-filament-encstudio::badge tone="success">Aktif</x-filament-encstudio::badge>

<x-filament-encstudio::surface variant="panel">
    Konten
</x-filament-encstudio::surface>
```

## Component state contract

Komponen interaktif harus memiliki state yang konsisten:

`default → hover → focus-visible → active/selected → disabled → loading`

Jangan menulis transition/duration baru di komponen bila token motion yang tersedia sudah cukup.

## Extending

Tambahkan token project-level di `config/filament-encstudio.php`. Jangan menambahkan user preference untuk token desain; preference user hanya untuk perilaku/layout.
