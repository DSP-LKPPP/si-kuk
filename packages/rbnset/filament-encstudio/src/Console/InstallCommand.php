<?php

namespace Rbnset\FilamentEncstudio\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Rbnset\FilamentEncstudio\Support\DesignTokens;

/**
 * Installer gabungan. Dibanding filament-sidebar-pin versi asli,
 * langkahnya sederhana: installer menambahkan CSS, migration preferensi,
 * halaman error, dan view opsional yang diminta. Sidebar pin sudah dihapus;
 * Compact sekarang auto-expand saat hover/focus.
 *
 * Yang masih perlu disalin ke aplikasi kamu secara opsional hanya
 * brand.blade.php.stub (fallback logo). EncStudio tidak lagi menambah
 * kontrol appearance di topbar agar user menu menjadi satu sumber UI.
 */
class InstallCommand extends Command
{
    protected $signature = 'filament-encstudio:install
        {--theme= : Path theme.css relatif dari base_path(), override config filament-encstudio.installation.theme_css_path}
        {--force : Timpa file view kalau sudah ada}
        {--refresh-css : Tambahkan CSS EncStudio terbaru meskipun blok lama sudah ada}
        {--with-brand : Ikut publish resources/views/vendor/filament/components/brand.blade.php (logo dengan fallback inisial 2 huruf)}';

    protected $description = 'Sisipkan CSS EncStudio-theme otomatis ke theme.css, dan (opsional) salin view brand.';

    public function handle(): int
    {
        $this->publishMigrations();
        $this->appendCss();
        $this->removeDeprecatedPublishedPinView();

        if ($this->option('with-brand')) {
            $this->copyBrandFallback();
        }

        if (config('filament-encstudio.ux.error_pages', true)) {
            $this->copyErrorPages();
        }

        $this->printNextSteps();

        return self::SUCCESS;
    }

    protected function publishMigrations(): void
    {
        $migrationDir = database_path('migrations');
        File::ensureDirectoryExists($migrationDir);

        $stubs = [
            'add_encstudio_preferences_to_users_table.php.stub' => 'add_encstudio_preferences_to_users_table.php',
            'alter_nav_layout_length.php.stub' => 'alter_encstudio_nav_layout_length.php',
            'migrate_encstudio_theme_to_color_theme.php.stub' => 'migrate_encstudio_theme_to_color_theme.php',
        ];

        foreach ($stubs as $stub => $needle) {
            $existing = File::glob($migrationDir.'/*_'.$needle);
            if (count($existing)) {
                continue;
            }

            $stamp = now()->format('Y_m_d_His');
            if ($stub === 'alter_nav_layout_length.php.stub') {
                $stamp = now()->addSecond()->format('Y_m_d_His');
            }

            $target = $migrationDir.'/'.$stamp.'_'.$needle;
            File::copy(__DIR__.'/../../database/migrations/'.$stub, $target);
            $this->components->info('Migration disalin: '.basename($target));
        }
    }

    protected function appendCss(): void
    {
        $relativePath = $this->option('theme')
            ?: config('filament-encstudio.installation.theme_css_path', 'resources/css/filament/admin/theme.css');

        $themePath = base_path($relativePath);

        if (! File::exists($themePath)) {
            $this->components->warn(
                "Theme CSS tidak ditemukan di: {$themePath}. ".
                'Setup dulu custom theme Filament-nya (lihat README, bagian Prasyarat), lalu jalankan ulang perintah ini, '.
                'atau tempel manual isi resources/stubs/enc-theme.css.stub ke theme.css kamu.'
            );

            return;
        }

        $marker = 'ENC STUDIO THEME';
        $versionMarker = 'ENC STUDIO v0.19.0';
        $existing = File::get($themePath);
        $sourceLine = $this->tailwindSourceDirective($themePath);

        if (str_contains($existing, $marker)) {
            if ($this->option('refresh-css') && ! str_contains($existing, $versionMarker)) {
                $css = File::get(__DIR__.'/../../resources/stubs/enc-theme.css.stub');
                if ($sourceLine && ! str_contains($existing, $sourceLine)) {
                    $css = "{$sourceLine}\n{$css}";
                }
                File::append($themePath, "\n\n".$css."\n");
                $this->components->info("CSS EncStudio versi terbaru ditambahkan ke: {$relativePath}");
                $this->components->warn('Blok CSS lama tetap dipertahankan agar custom CSS project tidak tertimpa. CSS terbaru diletakkan setelahnya sehingga override terbaru menang.');

                return;
            }
            // PERBAIKAN PENTING (upgrade dari versi installer lama):
            // versi sebelumnya TIDAK menyisipkan baris @source, jadi
            // Tailwind tidak pernah men-scan file Blade package ini
            // (preference-switcher.blade.php, dst) untuk class utility
            // yang dipakai di sana. Akibatnya: popup "Preferensi
            // Tampilan" tampil TANPA styling sama sekali — transparan,
            // tanpa card/background/border, cuma teks polos yang
            // menumpuk persis di lokasi trigger dropdown-nya.
            //
            // Kalau blok CSS lama sudah ada tapi baris @source ini
            // belum, sisipkan SEKARANG saja (tanpa menggandakan blok
            // CSS lainnya).
            if ($sourceLine && ! str_contains($existing, $sourceLine)) {
                File::append($themePath, "\n{$sourceLine}\n");

                $this->components->info(
                    "Baris @source Tailwind ditambahkan ke: {$relativePath} (perbaikan penting — ".
                    'jalankan npm run build / npm run dev ulang supaya popup Preferensi Tampilan tampil dengan styling yang benar).'
                );
            } else {
                $this->components->warn("Blok CSS EncStudio sudah ada di {$relativePath}, tidak disisipkan lagi.");
            }

            return;
        }

        $css = File::get(__DIR__.'/../../resources/stubs/enc-theme.css.stub');

        if ($sourceLine) {
            $css = "{$sourceLine}\n{$css}";
        }

        File::append($themePath, "\n".$css."\n");

        $this->components->info("CSS EncStudio-theme disisipkan otomatis ke: {$relativePath}");

        if ($sourceLine) {
            $this->components->info(
                'Baris @source Tailwind ikut disisipkan, supaya class utility di Blade view package ini '.
                '(popup Preferensi Tampilan, dkk) ikut ter-compile — tanpa ini popup akan tampil transparan tanpa styling.'
            );
        } else {
            $this->components->warn(
                'Tidak bisa menghitung path package untuk baris @source Tailwind (jarang terjadi — biasanya karena '.
                'symlink vendor rusak). Tambahkan manual: @source \'<path-relatif-ke-vendor>/rbnset/filament-encstudio/resources/views/**/*.blade.php\'; '.
                'di theme.css kamu, lalu build ulang aset. Lihat README bagian Troubleshooting.'
            );
        }
    }

    /**
     * Hitung baris `@source` Tailwind v4 yang menunjuk ke folder
     * resources/views package ini, relatif terhadap lokasi theme.css
     * TARGET (bukan tebakan statis) — supaya tetap benar berapa pun
     * dalamnya struktur folder project kamu (path repository, instalasi
     * dari Packagist, atau theme.css di lokasi non-default lewat
     * --theme).
     *
     * Tanpa baris ini, Tailwind (yang secara default cuma men-scan
     * template project-mu sendiri + vendor/filament/filament) TIDAK
     * PERNAH tahu ada class utility (bg-white, rounded-2xl, fixed
     * inset-0, dst) dipakai di Blade view package ini — sehingga
     * class-class itu tidak pernah masuk ke CSS hasil build, dan
     * elemen yang memakainya tampil polos tanpa styling sama sekali.
     */
    protected function tailwindSourceDirective(string $themePath): ?string
    {
        $packageViewsPath = realpath(__DIR__.'/../../resources/views');

        if ($packageViewsPath === false) {
            return null;
        }

        $relative = $this->relativePathBetween($themePath, $packageViewsPath);

        return "@source '{$relative}/**/*.blade.php';";
    }

    /**
     * Path relatif murni string-based (tanpa Symfony Filesystem, biar
     * package ini tidak menambah dependency baru) dari file $from ke
     * direktori $to. Contoh: $from =
     * .../resources/css/filament/admin/theme.css, $to =
     * .../vendor/rbnset/filament-encstudio/resources/views hasilnya
     * "../../../../vendor/rbnset/filament-encstudio/resources/views".
     */
    protected function relativePathBetween(string $from, string $to): string
    {
        $from = str_replace('\\', '/', $from);
        $to = str_replace('\\', '/', $to);

        $fromParts = array_values(array_filter(explode('/', dirname($from)), fn ($p) => $p !== ''));
        $toParts = array_values(array_filter(explode('/', $to), fn ($p) => $p !== ''));

        $i = 0;

        while ($i < count($fromParts) && $i < count($toParts) && $fromParts[$i] === $toParts[$i]) {
            $i++;
        }

        $upLevels = count($fromParts) - $i;
        $downParts = array_slice($toParts, $i);

        return str_repeat('../', $upLevels).implode('/', $downParts);
    }

    /**
     * Versions before 0.12 exposed a pin controller. Compact is now a
     * layout mode (rail + hover/focus expand), so the old published view
     * must not keep rendering a duplicate pin affordance.
     */
    protected function removeDeprecatedPublishedPinView(): void
    {
        $candidates = [
            resource_path('views/filament/components/sidebar-pin-controller.blade.php'),
            resource_path('views/filament/components/enc-sidebar-pin-controller.blade.php'),
        ];

        foreach ($candidates as $candidate) {
            if (File::exists($candidate)) {
                File::delete($candidate);
                $this->components->info('View sidebar pin lama dihapus: '.$candidate);
            }
        }
    }

    protected function copyBrandFallback(): void
    {
        $target = resource_path('views/vendor/filament/components/brand.blade.php');

        if (File::exists($target) && ! $this->option('force')) {
            $this->components->warn("View brand sudah ada, dilewati: {$target} (pakai --force untuk timpa)");

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy(__DIR__.'/../../resources/stubs/brand.blade.php.stub', $target);

        $this->components->info("Fallback logo/inisial disalin ke: {$target} (sesuaikan \$logoPath di dalamnya)");
    }

    protected function copyErrorPages(): void
    {
        $source = __DIR__.'/../../resources/views/errors';
        $target = resource_path('views/errors');
        File::ensureDirectoryExists($target);

        foreach (['layout.blade.php', '403.blade.php', '404.blade.php', '419.blade.php', '429.blade.php', '500.blade.php', '503.blade.php'] as $file) {
            $destination = $target.'/'.$file;
            if (File::exists($destination) && ! $this->option('force')) {
                $this->components->warn("Error view sudah ada, dilewati: {$destination}");

                continue;
            }
            File::copy($source.'/'.$file, $destination);
        }

        $this->components->info('Custom error pages (403/404/419/429/500/503) dipasang ke resources/views/errors/.');
    }

    protected function printNextSteps(): void
    {
        $this->newLine();
        $this->components->info('Instalasi otomatis selesai. Sisa langkah manual (di Panel Provider kamu):');

        $width = DesignTokens::sidebarWidth();
        $collapsedWidth = DesignTokens::collapsedSidebarWidth();

        $this->line(<<<PHP

  ->sidebarCollapsibleOnDesktop()
  ->sidebarWidth('{$width}')
  ->collapsedSidebarWidth('{$collapsedWidth}')

PHP);

        $this->components->info(
            "(Angka di atas diambil dari config('filament-encstudio.design_tokens.sidebar') — ".
            'ganti di sana kalau mau lebar lain, lalu jalankan ulang perintah ini untuk lihat nilai barunya.)'
        );
        $this->components->info('(Hook sidebar-pin & dropdown preferensi SUDAH otomatis, tidak perlu ->renderHook(...) manual lagi.)');

        $this->newLine();
        $this->components->info('Kalau belum: jalankan migration & tambahkan trait ke model User. Detail lengkap ada di README.md.');
    }
}
