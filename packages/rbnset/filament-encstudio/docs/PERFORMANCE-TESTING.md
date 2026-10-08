# EncStudio v0.18 — Performance & Livewire Testing

This release focuses on reducing Livewire payload size and avoiding unnecessary server work in Command Palette.

## 1. Browser Network test

Open DevTools → Network → filter `livewire`.

### Expected

- Opening Command Palette should cause at most one small Livewire request when local Recent/Favorites state is first synchronized.
- Closing and reopening without changing Recent/Favorites should not synchronize again.
- Typing uses a 450ms debounce by default, so rapid typing should not create one request per keystroke.
- Empty query and queries shorter than 2 characters must not call Filament Global Search.
- Search results are capped before rendering: 3 records per category and 12 records total by default.

### What to watch

- Request count while typing `super admin`.
- Request payload/response size.
- Time to response (TTFB) and total duration.
- Whether the response contains huge `menuEntries` / `quickActions` arrays. In v0.18 these are computed properties and are intentionally not Livewire public state.

## 2. Livewire payload test

In DevTools → Network, open a Livewire request and inspect the request/response body.

### Expected

The snapshot should not contain large public arrays named:

- `menuEntries`
- `quickActions`
- `recordCategories`

`recordResults` is still public because it is the small, query-dependent result set; it is capped by configuration.

## 3. Database query test

If Laravel Telescope, Debugbar, or Clockwork is installed, compare these actions:

1. Open palette with an empty query.
2. Type `a`.
3. Type `ab`.
4. Type `super admin` quickly.
5. Switch `Semua` → `Menu` → `Data`.

### Expected

- Empty open does not perform Global Search.
- A one-character query does not perform Global Search.
- A query of 2+ characters performs Global Search after debounce.
- `Menu` scope never performs Global Search.
- `Data` scope performs Global Search only when the query is at least 2 characters.

## 4. Browser performance test

Chrome/Edge DevTools → Performance:

1. Start recording.
2. Open Command Palette.
3. Type a common term for 2–3 seconds.
4. Arrow through results.
5. Close the palette.
6. Stop recording.

Look for long tasks above ~50ms and repeated layout/recalculate-style work.

## 5. Functional regression checklist

- Ctrl/Cmd + K opens and toggles the palette.
- Esc closes it.
- Ctrl/Cmd + / toggles shortcut hints.
- Alt+1/2/3 switches scope.
- Arrow Up/Down changes selection.
- Enter opens the selected item.
- Favorite toggle works in both Light and Dark mode.
- Recent items persist after reload.
- Favorite items persist after reload.
- No `hydrateClientState` lifecycle exception occurs.
- No duplicate search clear buttons appear.

## 6. Large-data test

Create or use a dataset large enough to represent production (for example 10k+ records). Configure the resource's Filament global search attributes carefully.

Filament itself limits global-search results per resource; EncStudio additionally limits what it renders to the palette. Do not replace Filament's search provider with an EncStudio-specific table query.

## 7. Production verification

Run:

```bash
php artisan optimize:clear
npm run build
php artisan optimize
```

Then repeat the browser tests with the production build.

## Acceptance target

For normal navigation/menu usage, EncStudio should add no noticeable database query. Command Palette should remain responsive, and the Livewire snapshot should stay small even when the application has many navigation items/resources.
