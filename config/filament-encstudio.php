<?php

use Filament\Support\Colors\Color;

return [

    /*
    |--------------------------------------------------------------------
    | Cache TTL (menit) — berlaku untuk SEMUA preferensi (tema, layout
    | navigasi, dan navbar behavior), karena sekarang semuanya
    | dibaca & di-cache dalam SATU entri per user lewat
    | PreferenceResolver (dulu 2 resolver terpisah dengan 2 cache
    | key sendiri-sendiri di filament-user-themes & filament-user-navigation).
    |
    | - 60 -> cache 60 menit lintas-request (default, aman)
    | - 0  -> matikan cache lintas-request, cuma memoization per-request
    |         (gratis, selalu aktif, tidak bisa dimatikan)
    |
    | Cache otomatis dibuang tiap kali user ganti preferensi apapun lewat
    | switcher, jadi TTL besar tetap aman untuk pemakaian normal.
    */
    'cache_ttl' => 60,

    /*
    |--------------------------------------------------------------------
    | TEMA (dulu: filament-user-themes)
    |--------------------------------------------------------------------
    */
    'themes' => [

        // Tema warna default kalau user belum pernah pilih apa-apa. 'none'
        // artinya TIDAK ada override warna sama sekali — panel pakai
        // warna bawaan Filament apa adanya.
        'default' => 'encstudio',

        /*
        | Setiap key adalah id tema warna yang disimpan di kolom `color_theme`. Tema
        | hanya bertanggung jawab atas PALET WARNA. Appearance dan skin
        | adalah dimensi terpisah dan dapat dikombinasikan bebas.
        */
        'items' => [
            // Palet aksen sengaja dibatasi. Gaya visual (skin) adalah
            // pilihan utama; warna hanya menjadi aksen pendamping.
            'encstudio' => [
                'label' => 'Indigo',
                'colors' => [
                    'primary' => Color::hex('#7367F0'),
                    'gray' => Color::Slate,
                    'success' => Color::hex('#28C76F'),
                    'danger' => Color::hex('#EA5455'),
                    'warning' => Color::hex('#FF9F43'),
                    'info' => Color::hex('#00CFE8'),
                ],
                'swatch' => '#7367F0',
            ],
            'ocean' => [
                'label' => 'Ocean',
                'colors' => [
                    'primary' => Color::Sky,
                    'gray' => Color::Slate,
                    'success' => Color::Teal,
                ],
                'swatch' => '#0EA5E9',
            ],
            'emerald' => [
                'label' => 'Emerald',
                'colors' => [
                    'primary' => Color::Emerald,
                    'gray' => Color::Slate,
                    'success' => Color::Teal,
                ],
                'swatch' => '#10B981',
            ],
            'amber' => [
                'label' => 'Amber',
                'colors' => [
                    'primary' => Color::Amber,
                    'gray' => Color::Stone,
                    'warning' => Color::Orange,
                ],
                'swatch' => '#F59E0B',
            ],
            'slate' => [
                'label' => 'Slate',
                'colors' => [
                    'primary' => Color::Slate,
                    'gray' => Color::Slate,
                ],
                'swatch' => '#64748B',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------
    | DESIGN TOKENS (BARU)
    |--------------------------------------------------------------------
    |
    | Beda dari 'themes' di atas (yang urus WARNA & per-user), bagian ini
    | urus bentuk: radius sudut, shadow, kecepatan animasi, lebar
    | sidebar, dan font. Ini keputusan level PROJECT (developer yang
    | atur di sini), bukan preferensi per-user — makanya tidak ada
    | kolom baru di tabel `users` untuk ini.
    |
    | Cara kerja: semua nilai di sini di-flatten jadi CSS custom
    | property (`--enc-radius-md`, `--enc-shadow-lg`, dst) lalu
    | di-inject via <style> di <head> tiap request (lihat
    | FilamentEncstudioServiceProvider::registerDesignTokensHook() &
    | Support/DesignTokens.php). enc-theme.css.stub sudah ditulis ulang
    | untuk MEMBACA variable ini (var(--enc-radius-md, 0.75rem) — angka
    | ke-2 adalah fallback kalau token dimatikan), jadi kamu tinggal
    | ganti angka DI SINI dan semua CSS package ini otomatis ikut,
    | tanpa harus buka/edit file CSS itu sendiri.
    |
    | Butuh token beda untuk 1 tema tertentu (mis. tema "Sharp" dengan
    | radius 0)? Tambahkan key 'tokens' di dalam entry tema itu di
    | 'themes.items' di atas — isinya digabung DI ATAS token global ini
    | per-group (cuma key yang kamu tulis yang ketiban, sisanya tetap
    | ikut nilai global). Contoh:
    |
    |   'sharp' => [
    |       'label' => 'Sharp',
    |       'colors' => ['primary' => Color::Neutral],
    |       'tokens' => ['radius' => ['sm' => '0', 'md' => '0', 'lg' => '0']],
    |   ],
    */
    'design_tokens' => [
        'enabled' => true,

        // Semantic color roles. Actual primary scale remains owned by Filament.
        'color' => [
            'primary' => 'rgb(var(--primary-500))',
            'success' => 'rgb(var(--success-500))',
            'warning' => 'rgb(var(--warning-500))',
            'danger' => 'rgb(var(--danger-500))',
            'info' => 'rgb(var(--info-500))',
        ],

        // Surfaces are structural roles, not theme names. Skins can override them.
        'surface' => [
            'page' => 'var(--enc-canvas-light)',
            'panel' => 'var(--enc-surface-light)',
            'subtle' => 'var(--enc-surface-soft-light)',
            'elevated' => 'var(--enc-surface-light)',
            'overlay' => 'var(--enc-surface-light)',
            'hover' => 'rgb(15 23 42 / 0.035)',
            'active' => 'rgb(var(--primary-500) / 0.08)',
        ],

        'text' => [
            'primary' => 'rgb(15 23 42)',
            'secondary' => 'rgb(71 85 105)',
            'muted' => 'rgb(100 116 139)',
            'inverse' => 'rgb(255 255 255)',
        ],

        'border' => [
            'subtle' => 'rgb(15 23 42 / 0.06)',
            'default' => 'rgb(15 23 42 / 0.10)',
            'strong' => 'rgb(15 23 42 / 0.16)',
            'focus' => 'rgb(var(--primary-500))',
        ],

        'spacing' => [
            '1' => '0.25rem',
            '2' => '0.5rem',
            '3' => '0.75rem',
            '4' => '1rem',
            '5' => '1.25rem',
            '6' => '1.5rem',
            '8' => '2rem',
            '10' => '2.5rem',
            '12' => '3rem',
        ],

        'typography' => [
            'xs' => '0.75rem',
            'sm' => '0.875rem',
            'md' => '1rem',
            'lg' => '1.125rem',
            'xl' => '1.25rem',
            'title' => '1.5rem',
            'weight-normal' => '400',
            'weight-medium' => '500',
            'weight-semibold' => '600',
            'weight-bold' => '700',
            'leading-tight' => '1.25',
            'leading-normal' => '1.5',
        ],

        'radius' => [
            'sm' => '0.375rem',
            'md' => '0.75rem',
            'lg' => '1rem',
            'xl' => '1.25rem',
            'pill' => '9999px',
        ],

        'shadow' => [
            'sm' => '0 1px 2px 0 rgb(0 0 0 / 0.05)',
            'md' => '0 4px 12px -2px rgb(0 0 0 / 0.08), 0 2px 4px -2px rgb(0 0 0 / 0.04)',
            'lg' => '0 12px 24px -4px rgb(0 0 0 / 0.10), 0 4px 8px -4px rgb(0 0 0 / 0.04)',
        ],

        'motion' => [
            'instant' => '0ms',
            'fast' => '140ms',
            'base' => '200ms',
            'slow' => '300ms',
            'easing' => 'cubic-bezier(0.4, 0, 0.2, 1)',
            'easing-emphasized' => 'cubic-bezier(0.2, 0.8, 0.2, 1)',
            'easing-decelerate' => 'cubic-bezier(0.16, 1, 0.3, 1)',
            'easing-accelerate' => 'cubic-bezier(0.7, 0, 0.84, 0)',
            'hover-lift' => '1px',
            'press-scale' => '0.985',
        ],

        'focus' => [
            'width' => '2px',
            'offset' => '2px',
            'color' => 'rgb(var(--primary-500))',
        ],

        'z' => [
            'base' => '1',
            'sticky' => '20',
            'dropdown' => '40',
            'popover' => '50',
            'modal' => '60',
            'toast' => '70',
        ],

        'sidebar' => [
            'width' => '16rem',
            'collapsed_width' => '4.5rem',
        ],

        'font' => [
            'sans' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------
    | APPEARANCE / SKIN / LAYOUT UX
    |--------------------------------------------------------------------
    */
    // Appearance (Light/Dark/System) is owned entirely by Filament's native
    // user menu. EncStudio intentionally has no duplicate appearance state.

    'skins' => [
        // Skin = gaya visual. Semua gaya dirancang memiliki versi Light
        // dan Dark, jadi Appearance tidak menghasilkan kombinasi yang aneh.
        'default' => 'default',
        'options' => ['default', 'glass', 'soft', 'elegant'],
        'items' => [
            'default' => [
                'label' => 'Default',
                'description' => 'Bersih dan netral, dengan garis dan bayangan tipis.',
            ],
            'glass' => [
                'label' => 'Glassmorphism',
                'description' => 'Latar berwarna mengikuti aksen, kartu seperti kaca buram.',
            ],
            'soft' => [
                'label' => 'Soft',
                'description' => 'Tanpa garis, sudut sangat bulat, kartu tampak timbul.',
            ],
            'elegant' => [
                'label' => 'Elegant',
                'description' => 'Menu hitam, sudut tegas, garis tipis, tanpa bayangan.',
            ],
        ],
    ],

    'content' => [
        'default_width' => 'boxed',
        'max_width' => '1440px',
        'options' => ['boxed', 'full'],
    ],

    'table' => [
        'default_density' => 'comfortable',
        'options' => ['compact', 'comfortable'],
    ],

    'navbar' => [
        'default_behavior' => 'sticky',
        'options' => ['sticky', 'hidden'],
    ],

    /*
    |--------------------------------------------------------------------
    | COMMAND PALETTE
    |--------------------------------------------------------------------
    | Keep the palette intentionally small: the UI shows a useful window
    | of results instead of rendering the entire navigation/search result
    | set at once. Data search remains delegated to Filament Global Search.
    */
    'command_palette' => [
        'menu_initial_limit' => 6,
        'menu_search_limit' => 8,
        'action_initial_limit' => 4,
        'action_search_limit' => 6,
        'recent_limit' => 4,
        'favorite_limit' => 6,
        'record_per_category_limit' => 3,
        'record_total_limit' => 12,
        'max_query_length' => 80,
        'search_debounce_ms' => 250,
        'search_min_chars' => 2,
    ],

    /*
    |--------------------------------------------------------------------
    | PERFORMANCE + LIVEWIRE
    |--------------------------------------------------------------------
    | Guardrails for interactive UI. These defaults intentionally avoid
    | cross-request caching of user-scoped search results: permissions and
    | fresh application data must remain authoritative.
    */
    'performance' => [
        'enabled' => true,
        'debug' => false,
        'command_palette' => [
            'debounce_ms' => 250,
            'min_query_chars' => 2,
            'max_query_length' => 80,
            'max_record_results' => 12,
            'max_results_per_category' => 3,
        ],
        'livewire' => [
            'loading_feedback' => true,
            'ignore_background_requests' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------
    | NAVIGASI (dulu: filament-user-navigation)
    |--------------------------------------------------------------------
    */
    'navigation' => [

        // 'sidebar'   = sidebar normal
        // 'compact'   = sidebar rail + hover expand
        // 'no_topbar' = sidebar tanpa header atas
        // 'topbar'    = top navigation horizontal ($panel->topNavigation())
        'default_layout' => 'sidebar',
        'options' => ['sidebar', 'compact', 'no_topbar', 'topbar'],

    ],

    /*
    |--------------------------------------------------------------------
    | UX POLISH
    |--------------------------------------------------------------------
    */
    'ux' => [
        'loading_bar' => false,
        'skeleton' => false,
        'command_palette' => true,
        'empty_state' => true,
        'restyle_notifications' => true,
        'error_pages' => true,

        // Global adaptive loading contract. Never add artificial latency:
        // fast navigation stays instant, medium navigation gets only a
        // progress hint, and a full branded skeleton appears only when
        // navigation is genuinely slow.
        'loading' => [
            'progress_delay_ms' => 160,
            'skeleton_delay_ms' => 500,
            'complete_fade_ms' => 220,
            'livewire_progress_delay_ms' => 140,
            'global_navigation_links' => true,
            'livewire_requests' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------
    | VISUAL AUDIT
    |--------------------------------------------------------------------
    | Developer-only runtime checks. Disabled by default. When enabled,
    | EncStudio inspects a small set of layout invariants after navigation
    | and reports failures to the browser console. No Livewire request is
    | created and no persistent state is written.
    */
    'visual_audit' => [
        'enabled' => false,
        'console_group' => 'EncStudio Visual Audit',
    ],

    /*
    |--------------------------------------------------------------------
    | INSTALLATION PATHS
    |--------------------------------------------------------------------
    */
    'installation' => [

        // Path theme.css relatif terhadap base_path(), dipakai oleh
        // `php artisan filament-encstudio:install` untuk tahu file mana
        // yang harus disisipi blok CSS. Override lewat --theme= kalau
        // panel kamu bukan 'admin' atau path-nya beda.
        'theme_css_path' => 'resources/css/filament/admin/theme.css',

    ],

];
