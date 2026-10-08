# Filament EncStudio v0.28.0

### v0.27.1 hotfix

The optional Visual Audit no longer reports Filament's native skip-to-content keyboard aid as a touch-target failure. The audit still checks ordinary interactive controls and now correctly flags a control when either dimension is below 32px.


## v0.20 — Sidebar + Topbar Refactor

This release is built on v0.25.0 Design Tokens + Accessibility. It applies the token system to the navigation shell without replacing Filament navigation.

### Structural guarantees
- Desktop sidebar uses a 100dvh flex shell.
- Only the navigation region scrolls on desktop.
- Sidebar footer stays at the bottom.
- Mobile/tablet keeps Filament's drawer and makes the whole drawer reachable.
- Compact icons keep a stable 20px geometry and usable hit area.
- Topbar supports sticky, static, and hidden behavior only when a topbar exists.
- Glass navigation remains opaque enough for readable hierarchy.
- Reduced motion is respected.

### Upgrade
Run the normal package update/install workflow and rebuild your theme assets. No new migration is required for this release.

# EncStudio v0.16.2 — UI/UX, Search & Performance

## v0.19 — Design System + Design Tokens Foundation

Versi ini menjadikan design token sebagai kontrak visual EncStudio tanpa mengubah appearance native Filament. Token dibagi menjadi semantic roles: `color`, `surface`, `text`, `border`, `spacing`, `typography`, `radius`, `shadow`, `motion`, `focus`, `z`, dan `sidebar`.

Reusable Blade primitives tersedia di namespace `filament-encstudio`: `button`, `icon-button`, `badge`, `surface`, `shortcut`, `divider`, `skeleton`, dan `empty-state`. Komponen menggunakan state contract yang konsisten (`default`, `hover`, `focus-visible`, `active/selected`, `disabled`, `loading`) serta menghormati `prefers-reduced-motion`.

Panduan lengkap ada di `docs/DESIGN-SYSTEM.md`. Perubahan ini tidak menambah kolom database atau public Livewire state.


## UI/UX architecture (v0.13)

EncStudio deliberately follows a **single source of truth** for account and appearance controls:

- **Avatar / user menu:** the only location for `Preferensi Tampilan`.
- **Light / Dark / System:** handled by Filament's native theme switcher inside the same user menu. EncStudio no longer renders a second appearance toggle in the topbar and no longer renders a second preferences button in the sidebar.
- **No Topbar:** Filament's user menu moves to the sidebar, so the same preference entry naturally follows the avatar there. There is no duplicate footer control.
- **Compact:** the sidebar becomes an icon rail; labels disappear while the native user/avatar control remains compact, and hover/focus expansion is handled without a second pin state.
- **Performance:** preference attributes are emitted once in `HEAD_END`; navigation behavior uses passive scroll listeners and `requestAnimationFrame`; the resolver no longer rewrites the cache on every request.

This intentionally leaves appearance ownership to Filament. Filament documents that the panel can use system theme behavior and that the user theme switcher lives in the user menu, so EncStudio does not compete with it.

**Upgrade note:** the existing `users.appearance` column is kept for backward compatibility with older installs, but v0.13 no longer reads or writes it. Existing users should use Filament's native Light / Dark / System switcher in the avatar menu.

This release consolidates the layout system and removes the old compact UX.

### Main fixes
- `Sidebar` = permanent primary navigation.
- `Compact` = icon rail + hover/focus auto-expand; no pin button.
- `No Topbar` = real Filament topbar disabled; logo/account/preferences remain in sidebar.
- `Topbar` = horizontal navigation; sidebar hidden.
- Navbar Behavior sekarang hanya memiliki Sticky dan Auto Hide; keduanya khusus untuk Topbar.
- Sticky menjaga Topbar tetap menempel; Auto Hide menyembunyikan Topbar saat scroll turun dan menampilkannya kembali saat scroll naik/idle.
- Mobile sidebar drawer is opaque so page content cannot bleed through.
- Preference dialog layout cards use one consistent 2×2 visual system.
- Appearance, Style, Content Width, Density, Navbar Behavior and Accent are visually grouped.
- Navigation transitions use a transparent content-only loading layer; the existing sidebar/topbar chrome stays visible.
- `nav_layout` migration length is 32 to avoid `SQLSTATE[22001]` on layout values.
- Old published compact view is removed automatically by the installer when found.

# Filament EncStudio — Preferensi Tampilan Per-User untuk Filament 5

Package ini adalah **hasil penggabungan** 3 package kamu sebelumnya:

| Package lama | Fungsi | Status sekarang |
|---|---|---|
| `rbnset/filament-user-themes` | Ganti skema warna per-user | Bagian **Tema** |
| `rbnset/filament-user-navigation` | Layout sidebar/topbar | Bagian **Navigasi** |
| `rbnset/filament-compact` | Compact/hover sidebar + restyle | Bagian **Sidebar & CSS** |

Bukan sekadar 3 folder ditumpuk jadi satu. Yang benar-benar digabung:

- **1 Service Provider**, bukan 3.
- **1 trait** `HasEncPreferences` di model `User`, bukan 1 trait + 2 pola akses kolom manual yang beda-beda.
- **1 resolver** (`PreferenceResolver`) dengan **1 cache entry per user**, bukan 2 resolver dengan 2 cache key yang keduanya baca kolom dari baris `users` yang sama.
- **1 item di dropdown avatar** ("Preferensi Tampilan"), bukan 2 item terpisah ("Tema" & "Navigasi") yang harus diklik satu-satu.
- **2 migration stub** yang aman untuk fresh install + upgrade dari versi lama.

## Yang Baru

0. **Design Tokens (BARU) — styling (radius, shadow, kecepatan animasi, lebar sidebar, font) sekarang 1 tempat di config, gampang di-custom.** Sebelumnya angka-angka ini tersebar & hardcoded langsung di `enc-theme.css.stub` (`border-radius: 0.75rem`, `transition: ... 320ms`, dst) — ganti tampilan berarti buka-edit file CSS itu sendiri. Sekarang semuanya jadi CSS variable yang dibaca dari `config('filament-encstudio.design_tokens')`, termasuk dukungan override per-tema. Lihat bagian [Design Tokens](#design-tokens-styling-yang-gampang-di-custom).
1. **Tema sekarang benar-benar memengaruhi warna sidebar.** Di versi lama, warna sidebar di-hardcode putih/navy gelap — sama persis di semua tema. Sekarang sidebar pakai `bg-gray-*` yang otomatis mengikuti palet `gray` milik tema aktif (lihat `resources/stubs/enc-theme.css.stub`, bagian 1).
2. **Accent Color terpisah dari Appearance.** EncStudio menyimpan palet warna di `users.color_theme`, sehingga tidak pernah bertabrakan dengan state Light/Dark/System milik Filament.
3. **Garis aksen di menu aktif** (`border-primary-500` di sisi kiri item yang sedang aktif) — biar lebih jelas menu mana yang lagi dibuka, konsisten dengan gaya Vuexy.
4. **Hook compact & dropdown preferensi didaftarkan otomatis.** Dulu kamu harus menambahkan `->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, ...)` manual. Sekarang tidak perlu — cukup 3 baris `sidebarWidth()` dkk yang memang tidak bisa diotomatisasi (keterbatasan Filament, dijelaskan di langkah 5).
5. **Preferensi compact ikut disinkronkan otomatis** kalau kamu ubah dari dropdown avatar (event `enc-compact-changed`) — tidak perlu reload halaman untuk itu.

### Perbaikan UI/UX terbaru

- **Panel "Preferensi Tampilan" sekarang popup melayang, bukan dropdown panjang.** Sebelumnya klik "Preferensi Tampilan" langsung mengembangkan accordion raksasa di dalam dropdown avatar itu sendiri (tema + navigasi + grup menu + sidebar, semua ditumpuk vertikal). Sekarang itemnya cuma pemicu; kliknya membuka panel melayang di tengah layar, dikelompokkan rapi per bagian (tema = grid swatch warna, layout = tombol segmented, grup menu = chip, sidebar = switch), dengan transisi fade + scale yang halus (200ms masuk, 150ms keluar) — lihat `resources/views/livewire/preference-switcher.blade.php`.
- **Animasi hover sidebar (compact mode) dibuat lebih halus & tidak reaktif berlebihan.** Durasi transisi lebar disamakan jadi 320ms dengan easing `cubic-bezier(0.4, 0, 0.2, 1)` dan dipaksa `!important` supaya tidak "direbut" utility transition lain, label navigasi ikut di-fade (bukan muncul/hilang tiba-tiba), dan ditambahkan jeda hover-intent (90ms buka, 220ms tutup) supaya sidebar tidak berkedip saat kursor cuma lewat sekilas — lihat `resources/stubs/enc-theme.css.stub` bagian 2.
- **Compact tidak lagi memakai tombol pin terpisah.** Mode ini menggunakan state collapsible sidebar Filament dan membuka rail saat hover/focus, sehingga tidak ada kontrol tambahan yang bergeser di header.
- **Popup Preferensi Tampilan sempat tampil transparan tanpa styling.** Penyebabnya: Tailwind tidak men-scan Blade view di dalam package (di luar path project), jadi class utility yang dipakai popup ini tidak ikut ter-compile. `filament-encstudio:install` sekarang otomatis menyisipkan baris `@source '...';` yang menunjuk ke folder view package ini (dihitung relatif terhadap lokasi `theme.css`-mu, bukan tebakan statis) — termasuk untuk yang sudah pernah install versi lama, cukup jalankan ulang perintah install-nya. Lihat bagian [Troubleshooting](#troubleshooting).

> **Soal inspirasi Vuexy:** package ini terinspirasi dari *tampilan* (warna aksen ungu-biru, sidebar gelap + kanvas terang, search pill, dsb) template Vuexy yang kamu kirim, ditulis ulang sepenuhnya sebagai CSS/Blade/Livewire baru untuk Filament. Tidak ada file/asset dari template Vuexy yang disalin ke dalam package ini.

---

## Upgrade ke v0.16

Jika kamu upgrade dari EncStudio versi sebelumnya, jalankan migration seperti biasa:

```bash
php artisan migrate
```

v0.16 memperbaiki konflik penting: EncStudio tidak lagi memakai `users.theme` untuk Accent Color. Palet warna sekarang berada di `users.color_theme`, sedangkan `users.theme` dibiarkan untuk kebutuhan Appearance native Filament. Migration upgrade hanya memindahkan nilai lama yang memang merupakan key Accent Color EncStudio (`encstudio`, `ocean`, `emerald`, `amber`, `slate`, atau `none`); nilai `light`, `dark`, dan `system` tidak disentuh.

Setelah memperbarui package, jalankan installer agar blok CSS terbaru masuk ke custom theme:

```bash
php artisan filament-encstudio:install --refresh-css
npm run dev
```

## 0. Prasyarat: Panel kamu harus sudah punya Custom Theme

Package ini menyisipkan CSS ke file `theme.css` milik panel kamu. Kalau panel kamu **belum** punya custom theme:

```bash
php artisan make:filament-theme
```

Ini membuat `resources/css/filament/admin/theme.css` (nama folder mengikuti id panel kamu, mis. `admin`). Tambahkan ke `vite.config.js`:

```js
// vite.config.js
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/filament/admin/theme.css',
            ],
            refresh: true,
        }),
    ],
})
```

Lalu daftarkan di Panel Provider kamu (`->viteTheme()` bawaan Filament, bukan dari package ini):

```php
// app/Providers/Filament/AdminPanelProvider.php
public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->viteTheme('resources/css/filament/admin/theme.css');
}
```

Kalau sudah punya `viteTheme`, lewati bagian ini.

## 1. Salin package & daftarkan sebagai path repository

Taruh folder package ini di `packages/rbnset/filament-encstudio`, lalu di `composer.json` **project utama**:

```json
"repositories": [
    { "type": "path", "url": "packages/rbnset/filament-encstudio" }
]
```

```json
"require": {
    "php": "^8.2",
    "rbnset/filament-encstudio": "@dev"
}
```

```bash
composer update rbnset/filament-encstudio
```

> **Kalau kamu masih punya `filament-user-themes` / `filament-user-navigation` / `filament-compact` di composer.json**, hapus ketiganya (dari `repositories` & `require`) — package ini menggantikan semuanya. Lihat bagian [Migrasi dari 3 package lama](#migrasi-dari-3-package-lama-kalau-sebelumnya-sudah-sempat-dipasang) kalau salah satunya sudah sempat kamu install & migrate sebelumnya.

## 2. Publish & jalankan migration

```bash
php artisan vendor:publish --tag=filament-encstudio-config
php artisan vendor:publish --tag=filament-encstudio-migrations
php artisan migrate
```

Migration menambahkan kolom preferensi EncStudio secara idempotent. Kolom legacy seperti `hidden_nav_groups` tetap aman dibiarkan saat upgrade, tetapi tidak lagi dibaca oleh EncStudio.

## 3. Tambahkan trait & cast ke model `User`

```php
use Rbnset\FilamentEncstudio\Concerns\HasEncPreferences;

class User extends Authenticatable
{
    use HasEncPreferences;

    protected $casts = [
        // ...cast lain kamu
    ];
}
```

## 4. Jalankan installer (sisipkan CSS otomatis)

```bash
php artisan filament-encstudio:install
```

Ini menyisipkan blok CSS `ENC STUDIO THEME` ke `theme.css` kamu (aman dijalankan berkali-kali, tidak digandakan). Kalau panel kamu bukan `admin`:

```bash
php artisan filament-encstudio:install --theme=resources/css/filament/app/theme.css
```

Tambahan opsional:

```bash
# Fallback logo (badge inisial 2 huruf kalau logo asli belum ada)
php artisan filament-encstudio:install --with-brand
```

(Flag instalasi dapat digabung sesuai kebutuhan.)

## 5. Tambahkan 3 baris di Panel Provider

Ini **satu-satunya** langkah manual yang tersisa di Panel Provider (dulu ada 4: 3 baris ini + 1 `->renderHook(...)`, sekarang render hook-nya otomatis). Alasannya murni teknis: `sidebarWidth()`, `sidebarCollapsibleOnDesktop()`, `collapsedSidebarWidth()` adalah method builder pada instance `Panel` milik project kamu sendiri — tidak ada cara resmi bagi sebuah package untuk "menyuntikkan" pemanggilan method builder ke kelas PanelProvider orang lain.

```php
use Rbnset\FilamentEncstudio\Support\DesignTokens;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->viteTheme('resources/css/filament/admin/theme.css')
        ->sidebarCollapsibleOnDesktop()
        ->sidebarWidth(DesignTokens::sidebarWidth())
        ->collapsedSidebarWidth(DesignTokens::collapsedSidebarWidth());
}
```

Angka literal `16rem` / `4rem` tetap boleh kamu ketik langsung kalau mau, tapi memakai `DesignTokens::sidebarWidth()` / `::collapsedSidebarWidth()` berarti angka itu SATU sumber dengan `config('filament-encstudio.design_tokens.sidebar')` — ganti di config, dan Panel Provider ikut berubah tanpa perlu diedit lagi. Lihat bagian [Design Tokens](#design-tokens-styling-yang-gampang-di-custom) di bawah.

> **Soal lebar collapsed:** `4rem` (64px) pas untuk rail ikon-saja. Kalau ikon navigasi kamu kepotong, naikkan pelan-pelan (`4.25rem`, `4.5rem`) lewat config, tapi hindari lebih dari `5rem` — di situ rail sudah terasa "bukan icon-only" lagi.

## 6. Build asset

```bash
npm run build
# atau selama development:
npm run dev
```

Selesai. Buka panel Filament kamu, login, lalu klik avatar di pojok kanan atas.

---

## Cara Pakai (untuk end-user / kamu sendiri saat testing)

Klik avatar/foto profil → **Preferensi Tampilan**. Panel pengaturan berisi:

- **Style** — Default, Glassmorphism, Soft, atau Elegant.
- **Content Width** — Boxed atau Full Width.
- **Table Density** — Comfortable atau Compact.
- **Navbar Behavior** — Sticky atau Auto Hide.
- **Accent Color** — warna aksen Filament yang juga dipakai untuk state aktif preference.
- **Layout** — Sidebar, Compact, No Topbar, atau Topbar.

Appearance **Light / Dark / System** tidak diduplikasi di sini; gunakan switcher native Filament di user menu. Semua preferensi EncStudio yang aktif tersimpan per-user di tabel `users` dan di-cache untuk mengurangi pekerjaan berulang pada request.

## Design Tokens (styling yang gampang di-custom)

Beda dengan Tema (warna, per-user, lewat popup Preferensi Tampilan), **Design Tokens** urus BENTUK: radius sudut, shadow, kecepatan animasi, lebar sidebar, dan font. Ini keputusan level project, jadi diatur developer lewat 1 file config — `config/filament-encstudio.php`, bagian `design_tokens` — bukan lewat UI end-user.

```php
'design_tokens' => [
    'enabled' => true,

    'radius' => [
        'sm' => '0.375rem',
        'md' => '0.75rem',   // tombol pin, item aktif sidebar
        'lg' => '1rem',
        'xl' => '1.25rem',   // popup Preferensi Tampilan
        'pill' => '9999px',  // avatar, search, ring pin
    ],

    'shadow' => [
        'sm' => '0 1px 2px 0 rgb(0 0 0 / 0.05)',
        'md' => '0 4px 12px -2px rgb(0 0 0 / 0.08), 0 2px 4px -2px rgb(0 0 0 / 0.04)',
        'lg' => '0 12px 24px -4px rgb(0 0 0 / 0.10), 0 4px 8px -4px rgb(0 0 0 / 0.04)',
    ],

    'motion' => [
        'fast' => '150ms',   // tombol, hover kecil
        'base' => '220ms',   // fade label navigasi
        'slow' => '320ms',   // lebar sidebar membesar/mengecil
        'easing' => 'cubic-bezier(0.4, 0, 0.2, 1)',
    ],

    'sidebar' => [
        'width' => '16rem',
        'collapsed_width' => '4rem',
    ],

    'font' => [
        'sans' => null, // isi mis. "'Plus Jakarta Sans', sans-serif" untuk override font panel
    ],
],
```

**Cara kerjanya:** tiap request, semua nilai di atas diratakan jadi CSS custom property (`--enc-radius-md`, `--enc-shadow-lg`, `--enc-motion-slow`, dst) dan disuntikkan lewat `<style>` di `<head>` (`FilamentEncstudioServiceProvider::registerDesignTokensHook()`). `enc-theme.css.stub` sudah ditulis ulang untuk membaca token ini lewat `var(--enc-radius-md, 0.75rem)` — angka ke-2 adalah fallback kalau `enabled => false` — jadi kamu **cukup ganti angka di config**, tidak perlu buka/edit CSS sama sekali, lalu `npm run build` ulang.

**Ganti font seluruh panel** — isi `design_tokens.font.sans`, otomatis diterapkan lewat `body { font-family: ... }`, tidak perlu sentuh `tailwind.config.js`/`theme.css`:

```php
'font' => [
    'sans' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
],
```

**Butuh token beda untuk 1 tema tertentu** (mis. tema minimalis dengan radius 0)? Tambahkan key `'tokens'` di dalam entry tema itu sendiri di `themes.items` — nilainya digabung DI ATAS token global **per-group**, jadi kamu tidak perlu menulis ulang seluruh `radius`/`shadow` lain, cukup key yang mau diubah:

```php
'sharp' => [
    'label' => 'Sharp',
    'colors' => ['primary' => Color::Neutral],
    'tokens' => [
        'radius' => ['sm' => '0', 'md' => '0', 'lg' => '0'],
    ],
],
```

Contoh lengkap dari override per-tema ini bisa dilihat di tema bawaan **Monochrome** (`config/filament-encstudio.php`) — sudutnya sedikit lebih kotak & shadow lebih tipis dibanding tema lain, tanpa memengaruhi tema manapun selainnya.

**Pakai angkanya di luar CSS** (misal di Panel Provider) lewat `Rbnset\FilamentEncstudio\Support\DesignTokens`:

```php
DesignTokens::sidebarWidth();          // "16rem" (atau nilai config kamu)
DesignTokens::collapsedSidebarWidth(); // "4rem"
DesignTokens::toCssVariables();        // isi mentah blok :root { ... }, kalau butuh dipakai manual
```

Ini yang dipakai di langkah [5](#5-tambahkan-3-baris-di-panel-provider) supaya `sidebarWidth()`/`collapsedSidebarWidth()` di Panel Provider dan animasi CSS-nya selalu SATU sumber angka, tidak diketik ulang manual di 2 tempat berbeda yang gampang beda sendiri.

## Menambah Tema Baru

Edit `config/filament-encstudio.php`, tambahkan entry baru di `themes.items`:

```php
'items' => [
    // ...tema lain

    'midnight' => [
        'label' => 'Midnight',
        'colors' => [
            'primary' => Color::Indigo,
            'gray' => Color::Slate,
        ],
        'sidebar' => 'dark', // opsional: paksa sidebar gelap ala Vuexy
        // 'dark_mode' => true, // opsional: paksa SELURUH panel jadi gelap
        'swatch' => '#6366F1', // opsional: hex untuk bulatan pratinjau di panel preferensi
    ],
],
```

Tidak perlu compile ulang aset — perubahan config langsung terpakai (kecuali kamu pakai `config:cache`, jalankan `php artisan config:clear` setelah edit).

## Migrasi dari 3 Package Lama (kalau sebelumnya sudah sempat dipasang)

1. Hapus `filament-user-themes`, `filament-user-navigation`, `filament-compact` dari `composer.json` (baik `repositories` maupun `require`), lalu `composer update`.
2. Kalau model `User` kamu pakai `use Rbnset\FilamentUserThemes\Concerns\HasThemePreference;`, ganti jadi `use Rbnset\FilamentEncstudio\Concerns\HasEncPreferences;` (hapus trait lama).
3. Jalankan langkah instalasi seperti biasa. Kolom legacy yang sudah ada di database **tidak dihapus**; EncStudio 0.14 hanya menggunakan preferensi yang masih aktif.
4. Kalau Panel Provider kamu masih punya `->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.components.sidebar-controller'))` dari `filament-compact` versi lama, **hapus baris itu** — sekarang didaftarkan otomatis lewat komponen Livewire di dalam package, kalau dibiarkan akan muncul tombol pin dobel.
5. File `resources/views/filament/components/sidebar-controller.blade.php` (kalau ada, hasil publish package lama) boleh dihapus, sudah tidak dipakai.
6. Cari blok CSS lama bertanda `ENC SIDEBAR PIN` / `ENC TOPBAR VUEXY` di `theme.css` kamu, hapus manual, lalu jalankan `php artisan filament-encstudio:install` supaya blok baru `ENC STUDIO THEME` (gabungan & sudah theme-aware) tersisip.

---

## Batasan yang Perlu Diketahui

- Appearance **Light / Dark / System** sepenuhnya mengikuti Filament native dan tidak diduplikasi oleh EncStudio.
- Command palette `Ctrl/Cmd + K` mengindeks navigasi yang terlihat, quick Create actions yang diizinkan user, serta Global Search untuk data. Recent/Favorites disimpan lokal di browser; tidak disimpan ke database.
- Fitur khusus EncStudio seperti skin, content width, table density, navbar behavior, dan layout disimpan per-user serta di-cache.
- Layout dan sidebar enhancement desktop aktif pada breakpoint `lg` (1024px); drawer mobile tetap mengikuti perilaku native Filament.

## Troubleshooting

**Popup "Preferensi Tampilan" tampil transparan / tanpa card, background, atau border sama sekali (cuma teks numpuk di posisi dropdown-nya).**
Ini gara-gara Tailwind tidak pernah men-scan file Blade package ini (`preference-switcher.blade.php`, dkk), karena file itu ada di `vendor/rbnset/filament-encstudio/...`, di luar path yang di-scan default Tailwind v4 (yang cuma project-mu sendiri + `vendor/filament/filament`). Akibatnya semua class utility yang dipakai popup ini (`bg-white`, `rounded-2xl`, `fixed inset-0`, dst) tidak pernah ikut ter-compile ke `theme.css`. Kalau kamu install package ini SEBELUM perbaikan ini ada, jalankan ulang:

```bash
php artisan filament-encstudio:install
```

Installer akan mendeteksi blok CSS lama sudah ada dan hanya MENAMBAHKAN baris `@source '...';` yang hilang (tidak menggandakan CSS lain). Setelah itu build ulang aset:

```bash
npm run build
# atau: npm run dev
```

Kalau masih transparan setelah itu, cek langsung di `theme.css` kamu — harus ada baris mirip:

```css
@source '../../../../vendor/rbnset/filament-encstudio/resources/views/**/*.blade.php';
```

tepat sebelum blok `ENC STUDIO THEME`. Kalau baris itu tidak ada sama sekali (mis. `realpath()` gagal karena symlink vendor rusak), tambahkan manual sesuai kedalaman folder `theme.css` kamu, lalu `npm run build` ulang. Kalau proyekmu masih pakai Tailwind v3 (bukan v4), `@source` tidak berlaku — sebagai gantinya tambahkan path ini ke array `content` di `tailwind.config.js`:

```js
content: [
    // ...path lain
    './vendor/rbnset/filament-encstudio/resources/views/**/*.blade.php',
],
```

**CSS EncStudio tidak muncul / warna sidebar tidak berubah antar tema.**
Pastikan `theme.css` kamu memang di-import lewat `->viteTheme(...)` dan sudah `npm run build`/`npm run dev` ulang setelah `filament-encstudio:install` menyisipkan CSS. Blok CSS ini memakai `@apply` Tailwind (`bg-gray-*`, `bg-primary-*`, dst) — kalau file ini dimuat sebagai `<link>` statis di luar pipeline Tailwind, class-class itu tidak akan ter-compile.

**Tombol pin dobel muncul di sidebar.**
Biasanya sisa `->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, ...)` manual dari versi `filament-compact` lama yang belum dihapus. Lihat langkah 4 di bagian [Migrasi](#migrasi-dari-3-package-lama-kalau-sebelumnya-sudah-sempat-dipasang).


**Preferensi tidak berubah setelah klik, atau sepertinya "nyangkut".**
Cache lintas-request (`cache_ttl` di config) di-bypass otomatis tiap kali ganti preferensi lewat switcher (memanggil `PreferenceResolver::forget()`). Kalau kamu mengubah kolom `color_theme`/`nav_layout`/dst langsung lewat Tinker/seeder (bukan lewat switcher), cache lama bisa nyangkut sampai TTL habis — panggil `php artisan cache:clear` atau set `'cache_ttl' => 0` sementara saat development.

## Struktur Package

```
filament-encstudio/
├── composer.json
├── config/filament-encstudio.php               # tema, navigasi, compact — 1 file
├── database/migrations/
│   └── add_encstudio_preferences_to_users_table.php.stub
├── resources/
│   ├── stubs/
│   │   ├── brand.blade.php.stub                # opsional, --with-brand
│   │   └── enc-theme.css.stub                  # CSS gabungan, disisipkan installer
│   └── views/livewire/
│       ├── preference-switcher.blade.php       # popup preferensi tampilan
└── src/
    ├── Concerns/HasEncPreferences.php          # trait untuk model User
    ├── Console/InstallCommand.php
    ├── Livewire/
    │   └── PreferenceSwitcher.php
    ├── Support/
    │   ├── PreferenceResolver.php               # 1 resolver, 1 cache/user
    │   └── DesignTokens.php                     # config design_tokens -> CSS variables
    └── FilamentEncstudioServiceProvider.php
```

## Kompatibilitas

- **Laravel 13**, **Filament 5** (`^5.7.6`), **PHP 8.3+** (`composer.json` mensyaratkan `^8.3`) — ini kombinasi yang dites untuk versi package ini.
- Tailwind v4 (`@source`) didukung penuh oleh installer; Tailwind v3 didukung manual lewat `tailwind.config.js` (lihat [Troubleshooting](#troubleshooting)).
- Tidak ada dependency runtime berat tambahan; package hanya bergantung pada Filament dan `illuminate/support` yang memang sudah menjadi bagian dari aplikasi Laravel.

## EncStudio UX Layer (vNext)

Versi ini memperluas package menjadi satu design-system/UX layer untuk Filament 5. Preferensi tampilan tetap **per-user** dan disimpan di `users`; tidak ada RTL/LTR karena arah layout sengaja tetap mengikuti aplikasi.

### Preferensi per-user

- Appearance: `light`, `dark`, `system` — dikelola sepenuhnya oleh Filament native
- Gaya (Skin): `default`, `glass`, `soft`, `elegant` — semuanya dirancang punya treatment Light/Dark yang serasi
- Accent color: palet ringkas `Indigo`, `Ocean`, `Emerald`, `Amber`, `Slate` + `Default` Filament
- Content width: `boxed`, `full`
- Table density: `compact`, `comfortable`
- Navbar behavior: `sticky`, `static`, `hidden`
- Navigation: `sidebar`, `compact`, `no_topbar`, `topbar`

Semua opsi dibaca melalui `PreferenceResolver`, sehingga tidak ada resolver terpisah untuk setiap fitur.

### UX polish yang aktif otomatis

- Thin top loading progress bar untuk navigasi Livewire / navigasi internal.
- Command palette `Ctrl+K` / `⌘K` sebagai launcher EncStudio: navigasi, quick Create actions, Recent, Favorites, filter kategori data, keyboard navigation, dan Global Search untuk record.
- Skeleton table component: `<x-filament-encstudio::skeleton-table />`.
- Restyle dropdown/popover/notifikasi agar mengikuti radius dan shadow EncStudio.
- Empty-state table dipoles tanpa mengganti semantic/action bawaan Filament.
- Custom error pages `403`, `404`, `419`, `429`, `500`, `503`.

### Installer

Jalankan:

```bash
php artisan vendor:publish --tag=filament-encstudio-migrations
php artisan migrate
php artisan filament-encstudio:install
npm run build
```

Installer sekarang juga memasang custom error pages ke `resources/views/errors/`. Gunakan `--force` jika ingin menimpa file yang sudah ada.

### Command Palette 2.0

- `Ctrl/Cmd + K` membuka/menutup palette.
- `Alt + 1`, `Alt + 2`, `Alt + 3` berpindah ke Semua, Menu, dan Data.
- `↑/↓` memilih hasil dan `Enter` membuka hasil.
- Recent dan Favorites memakai `localStorage` versi `encstudio.command-palette.v2`, sehingga tidak menambah query atau tabel database.
- Quick Actions dibuat dari Resource yang `canViewAny()` dan `canCreate()`, lalu URL `create` divalidasi saat indeks dibangun.
- Pencarian record tetap melewati Global Search Provider Filament; EncStudio tidak membuat search engine/database query kedua.
- Saat scope Data dipilih, kategori Resource menjadi filter tingkat kedua sebelum hasil Global Search ditampilkan.
- Shortcut hints disembunyikan secara default dan dapat ditampilkan dari footer.

### Catatan desain

`Accent Color` hanya menentukan **warna aksen**. `Appearance` menentukan mode Light/Dark/System, sedangkan `Skin` menentukan bahasa visual. Keempat gaya (`Default`, `Glassmorphism`, `Soft`, `Elegant`) dirancang agar tetap nyaman pada Light maupun Dark, sehingga user tidak diarahkan ke kombinasi yang secara visual janggal. Content Width dan Table Density hanya memengaruhi area masing-masing.

RTL/LTR tidak termasuk dalam package ini sesuai keputusan desain EncStudio.


## Modern visual styles

The current release uses four visual styles: Default, Glassmorphism, Soft, and Elegant. Appearance is Light/Dark/System; accent color is separate. The style layer intentionally keeps the Filament canvas transparent and makes resource/table surfaces the primary visual anchor. RTL/LTR is not included.


## v0.10.0 — UX state synchronization

Perubahan penting pada versi ini:

- Appearance dari Preferensi Tampilan langsung diterapkan tanpa reload dan disinkronkan dua arah dengan shortcut Light/Dark di topbar.
- Skin, Content Width, Table Density, dan Navbar Behavior langsung diterapkan pada halaman aktif.
- Boxed/Full Width menargetkan `#fi-main-content.fi-main` yang digunakan Filament 5, bukan wrapper lama `.fi-main-ctn`.
- Navbar `Sticky` dan `Auto Hide` hanya mengontrol `.fi-topbar`; Auto Hide dibind ulang setelah Livewire navigation.
- Skeleton navigasi tidak lagi mengecat seluruh shell; hanya area content canvas yang diberi skeleton sehingga sidebar/topbar tetap stabil.
- Navigasi Livewire menggunakan progress bar + skeleton; tidak lagi memasang timeout 9 detik pada semua anchor.
- Label `Hidden` pada preferensi diubah menjadi `Auto Hide` agar maksudnya jelas.

Setelah update package:

```bash
php artisan optimize:clear
php artisan filament-encstudio:install --refresh-css --force
npm run build
```

Jika theme.css sudah pernah berisi EncStudio v2, installer v0.10 akan menambahkan blok v3 di bagian akhir sehingga override baru menang tanpa menghapus CSS custom project.


## v0.10.2 — Mobile surface & navbar behavior

- Mobile sidebar drawer is an opaque surface at widths below 1024px.
- Topbar always has an opaque/semi-opaque surface so content never collides through it.
- Navbar behavior now distinguishes Sticky and Auto Hide correctly.
- Auto Hide is the only mode that registers a scroll listener.
- CSS installer marker updated to v4 so the latest override is appended by `--refresh-css`.


## v0.10.2 — Layout system & opaque navigation

Layout navigasi dipisahkan menjadi Sidebar, Compact, No Topbar, dan Topbar. Surface topbar dan mobile drawer dibuat opaque agar konten tidak menembus. Auto Hide tetap memakai listener scroll khusus.

### Icon compatibility (v0.16.3)

EncStudio normalizes Filament navigation icon values before they reach Blade Icons. Legacy/bare values such as `home` are converted to `heroicon-o-home`, while `o-home`, `s-home`, and `m-home` are converted to their fully-qualified Heroicon names. Fully-qualified and namespaced custom icon names are preserved. This prevents `BladeUI\Icons\Exceptions\SvgNotFound` when switching to native top navigation.

## v0.18 Performance testing

See `docs/PERFORMANCE-TESTING.md` for the browser Network, Livewire payload, database-query, and large-data regression checklist.


## v0.21 Component Architecture

Reusable primitives and navigation components consume the EncStudio semantic design tokens. See `docs/COMPONENT-ARCHITECTURE.md`.


## v0.22 — Existing UI refactor

v0.22 connects the v0.21 reusable component architecture to the existing Filament shell. Sidebar and topbar markup remain native Filament markup; EncStudio applies the same primitive/navigation token contract through a scoped adapter layer. This avoids duplicate DOM, duplicate Livewire state, and duplicated navigation logic.


## v0.26 Loading Contract

Normal internal navigation follows this UX contract:

- **< 160ms:** no loading UI.
- **160–500ms:** thin progress bar only.
- **> 500ms:** progress bar + content-aware skeleton.
- **Initial application boot:** branded boot/loading UI may be used when no page context exists.
- **Livewire partial updates:** lightweight request feedback; do not replace the whole page with a skeleton.

The navigation skeleton is rendered inside the current Filament content canvas so the sidebar and topbar remain part of the application chrome. It is not a modal and does not introduce an artificial one-second delay.


## v0.27 Visual Regression & Layout Consistency Audit

This release is a stabilization release. It does not add a new user-facing feature by default. It hardens the shell contract across Light/Dark/System, Sidebar/Compact/No Topbar/Topbar, desktop/tablet/mobile, content width and table density.

### Optional developer audit
Set `visual_audit.enabled` to `true` while developing. EncStudio will run a lightweight DOM/computed-style audit after navigation and report invariant violations in the browser console. It is disabled by default and adds no runtime work in production when disabled.

The audit checks the navigation shell, overflow ownership, touch targets, focus-visible, overlay stacking, command palette width, preference two-column alignment, and loading shell containment.


## v0.28 Performance + Livewire Hardening

See `docs/PERFORMANCE-HARDENING.md` for the performance contract, Command Palette limits, Livewire loading behavior, and manual regression checklist.
