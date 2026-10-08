# EncStudio v0.28 — Performance + Livewire Hardening

v0.28 focuses on keeping the package responsive without adding persistent caches or database work that can bypass application permissions.

## Command Palette

- Menu/action metadata remains server-side computed state; it is not exposed as large public Livewire arrays.
- URL lookups use a request-scoped index instead of repeatedly merging collections in the Blade view.
- Menu/action filtering uses bounded arrays and only renders the configured result window.
- Record search starts at a configurable minimum query length (default: 2 characters).
- Search debounce is 250 ms by default.
- Record output is capped by both per-category and total limits.
- Filament Global Search remains the source of truth for record permissions/search semantics.
- No cross-user persistent cache is used for search results.

## Livewire

- Loading feedback remains client-side and does not create extra Livewire requests.
- Multiple concurrent requests share one progress indicator.
- Navigation loading and Livewire request loading are kept separate to avoid double indicators.
- Public Livewire state is kept intentionally small.

## Testing

Use Chrome DevTools Network throttling and the Livewire request inspector. Verify:

1. Fast navigation creates no visible loading UI.
2. Medium navigation shows one progress indicator.
3. Slow navigation shows one contextual skeleton.
4. Typing a search query produces debounced requests rather than one request per keystroke.
5. Repeated favorite/recent operations do not trigger a full metadata rebuild in the Blade template.
6. Large record datasets still render only the configured result window.
