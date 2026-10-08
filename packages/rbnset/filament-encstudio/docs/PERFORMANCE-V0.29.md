# v0.29 Performance Checklist

## Command Palette

- Fast menu filtering should remain client-responsive.
- Record search must be debounced by the frontend and bounded server-side.
- Results are capped per category and globally.
- Navigation/resource metadata is computed server-side and memoized for the request.

## Livewire

Check Network for duplicate requests when:

- opening/closing the palette
- typing a search
- changing scope
- changing record scope
- toggling favorite
- navigating from a result

## Long-lived workers

The performance memo is isolated by request identity so Octane/Swoole/RoadRunner workers do not reuse another request's memoized Filament metadata.
