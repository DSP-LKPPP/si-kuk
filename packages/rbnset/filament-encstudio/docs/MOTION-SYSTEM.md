# EncStudio Motion System — v0.24

EncStudio uses a small motion token set rather than one-off transition values.

## Tokens

- `--enc-motion-instant` — 0ms
- `--enc-motion-fast` — short interaction feedback
- `--enc-motion-base` — overlays and state changes
- `--enc-motion-slow` — structural shell transitions
- `--enc-motion-easing` — standard easing
- `--enc-motion-easing-emphasized` — icon/selection emphasis
- `--enc-motion-easing-decelerate` — overlay entrance
- `--enc-motion-easing-accelerate` — exit/acceleration
- `--enc-motion-hover-lift` — 1px default
- `--enc-motion-press-scale` — .985 default

## Rules

1. Prefer `transform` and `opacity` for animation.
2. Do not animate width/height/top/left unless there is a deliberate structural reason.
3. Keep hover feedback subtle; EncStudio is an admin/productivity UI.
4. Every new animated component must have a `prefers-reduced-motion: reduce` path.
5. Filament remains the owner of component behavior; EncStudio only layers presentation/motion.

## Command Palette

The palette uses Alpine transition classes for backdrop and dialog entrance/exit. No additional Livewire request is created by the animation itself.
