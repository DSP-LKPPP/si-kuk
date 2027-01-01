<div x-data="{ open: false }" @keydown.escape.window="open = false">
    <x-filament::dropdown.list.item tag="button" type="button" x-on:click="open = true" icon="heroicon-m-adjustments-horizontal" icon-color="gray">{{ __('Preferensi Tampilan') }}</x-filament::dropdown.list.item>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-on:click.self="open = false" x-transition.opacity.duration.150ms class="enc-preference-overlay">
            <section x-show="open" x-transition:enter="transition ease-out duration-180" x-transition:enter-start="translate-y-2 scale-[.98] opacity-0" x-transition:enter-end="translate-y-0 scale-100 opacity-100" x-transition:leave="transition ease-in duration-120" x-transition:leave-start="translate-y-0 scale-100 opacity-100" x-transition:leave-end="translate-y-1 scale-[.99] opacity-0" class="enc-preference-dialog" role="dialog" aria-modal="true" aria-labelledby="enc-preference-title">
                <header class="enc-preference-header">
                    <div class="min-w-0"><h2 id="enc-preference-title">{{ __('Preferensi Tampilan') }}</h2><p>{{ __('Atur tampilan dan navigasi tanpa menambah kontrol yang sudah disediakan Filament.') }}</p></div>
                    <button type="button" x-on:click="open = false" class="enc-preference-close" aria-label="{{ __('Tutup') }}"><x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" /></button>
                </header>

                <div class="enc-preference-body">
                    <x-enc::preference.section title="Appearance" description="Light, Dark, dan System mengikuti Theme switcher native Filament. Pilihan aktif ditandai border Accent Color." class="enc-appearance-status" data-enc-appearance-status>
                        <div class="enc-appearance-grid" role="group" aria-label="{{ __('Appearance') }}">
                            @foreach ([
                                'light' => ['icon'=>'heroicon-m-sun','label'=>'Light','desc'=>'Mode terang'],
                                'dark' => ['icon'=>'heroicon-m-moon','label'=>'Dark','desc'=>'Mode gelap'],
                                'system' => ['icon'=>'heroicon-m-computer-desktop','label'=>'System','desc'=>'Ikuti sistem operasi'],
                            ] as $value => $option)
                                <x-enc::preference.choice :value="$value" :icon="$option['icon']" :label="__($option['label'])" :description="__($option['desc'])" variant="mode" data-appearance-option="{{ $value }}" />
                            @endforeach
                        </div>
                        <p class="enc-appearance-note">{{ __('Appearance tetap memiliki satu sumber kebenaran: Theme switcher native Filament.') }}</p>
                    </x-enc::preference.section>

                    <x-enc::preference.section title="Style" description="Mengubah latar, kartu, sudut, bayangan, dan menu di semua halaman. Warna aksen diatur terpisah.">
                        <div class="enc-style-grid">
                            @foreach ($skinOptions as $value => $style)
                                <button type="button" wire:click="selectSkin('{{ $value }}')" class="enc-style-card {{ $skin === $value ? 'is-selected' : '' }}" aria-pressed="{{ $skin === $value ? 'true' : 'false' }}">
                                    <span class="enc-style-preview" data-enc-skin="{{ $value }}" aria-hidden="true"><span class="enc-style-mini-nav"><i></i><i></i><i></i><i></i></span><span class="enc-style-mini-main"><span class="enc-style-mini-field"></span><span class="enc-style-mini-card"><i></i><i></i><b></b></span></span></span>
                                    <span class="enc-style-copy"><strong>{{ $style['label'] }}</strong><small>{{ $style['description'] }}</small></span>
                                    @if ($skin === $value)<span class="enc-choice-indicator"><x-filament::icon icon="heroicon-m-check" class="h-4 w-4" /></span>@endif
                                </button>
                            @endforeach
                        </div>
                    </x-enc::preference.section>

                    <div class="enc-preference-two-col">
                        <x-enc::preference.section title="Content Width" description="Lebar area kerja halaman.">
                            <div class="enc-segment-grid">
                                @foreach (['boxed'=>['label'=>'Boxed','icon'=>'heroicon-m-square-2-stack','desc'=>'Terpusat dan fokus.'],'full'=>['label'=>'Full Width','icon'=>'heroicon-m-arrows-pointing-out','desc'=>'Memakai ruang penuh.']] as $value=>$option)
                                    <x-enc::preference.choice :value="$value" :selected="$contentWidth === $value" :icon="$option['icon']" :label="__($option['label'])" :description="__($option['desc'])" wire:click="selectContentWidth('{{ $value }}')" />
                                @endforeach
                            </div>
                        </x-enc::preference.section>
                        <x-enc::preference.section title="Table Density" description="Jarak vertikal baris tabel.">
                            <div class="enc-segment-grid">
                                @foreach (['comfortable'=>['label'=>'Comfortable','icon'=>'heroicon-m-bars-3','desc'=>'Lebih lega.'],'compact'=>['label'=>'Compact','icon'=>'heroicon-m-bars-3-bottom-left','desc'=>'Lebih banyak data.']] as $value=>$option)
                                    <x-enc::preference.choice :value="$value" :selected="$tableDensity === $value" :icon="$option['icon']" :label="__($option['label'])" :description="__($option['desc'])" wire:click="selectTableDensity('{{ $value }}')" />
                                @endforeach
                            </div>
                        </x-enc::preference.section>
                    </div>

                    <x-enc::preference.section title="Navbar Behavior" description="Khusus Topbar. Tidak berpengaruh pada No Topbar, Compact, atau navigasi Sidebar.">
                        <div class="enc-behavior-grid enc-behavior-grid-two">
                            @foreach (['sticky'=>['label'=>'Sticky','icon'=>'heroicon-m-lock-closed','desc'=>'Topbar tetap menempel di viewport saat halaman di-scroll.'],'hidden'=>['label'=>'Auto Hide','icon'=>'heroicon-m-eye-slash','desc'=>'Topbar turun saat scroll ke bawah, muncul saat scroll ke atas atau berhenti.']] as $value=>$option)
                                <x-enc::preference.choice :value="$value" :selected="$navbarBehavior === $value" :icon="$option['icon']" :label="__($option['label'])" :description="__($option['desc'])" wire:click="selectNavbarBehavior('{{ $value }}')" />
                            @endforeach
                        </div>
                    </x-enc::preference.section>

                    <x-enc::preference.section title="Accent Color" description="Warna aksen untuk tombol, link, active menu, dan status interaktif.">
                        <div class="enc-accent-grid">
                            <button type="button" wire:click="selectTheme('none')" class="enc-accent-choice {{ $currentTheme === 'none' ? 'is-selected' : '' }}" aria-pressed="{{ $currentTheme === 'none' ? 'true' : 'false' }}"><span class="enc-accent-swatch enc-accent-default"></span><strong>{{ __('Default') }}</strong>@if($currentTheme==='none')<span class="enc-choice-indicator"><x-filament::icon icon="heroicon-m-check" class="h-4 w-4" /></span>@endif</button>
                            @foreach ($themes as $key=>$theme)
                                <button type="button" wire:click="selectTheme('{{ $key }}')" class="enc-accent-choice {{ $key === $currentTheme ? 'is-selected' : '' }}" aria-pressed="{{ $key === $currentTheme ? 'true' : 'false' }}"><span class="enc-accent-swatch" style="background-color: {{ $theme['swatch'] ?? '#9CA3AF' }}"></span><strong>{{ $theme['label'] }}</strong>@if($key===$currentTheme)<span class="enc-choice-indicator"><x-filament::icon icon="heroicon-m-check" class="h-4 w-4" /></span>@endif</button>
                            @endforeach
                        </div>
                    </x-enc::preference.section>

                    <x-enc::preference.section title="Layout" description="Pilih struktur navigasi. Style dan Accent tetap mengikuti pilihan kamu.">
                        @php $layoutOptions = ['sidebar'=>['label'=>'Sidebar','description'=>'Sidebar selalu menjadi navigasi utama.','kind'=>'sidebar'],'compact'=>['label'=>'Compact','description'=>'Sidebar menjadi rail ikon dan melebar saat diarahkan.','kind'=>'compact'],'no_topbar'=>['label'=>'No Topbar','description'=>'Tanpa header atas. Logo dan akun tetap di sidebar.','kind'=>'no_topbar'],'topbar'=>['label'=>'Topbar','description'=>'Navigasi horizontal di bagian atas. Sidebar disembunyikan.','kind'=>'topbar']]; @endphp
                        <div class="enc-layout-grid">
                            @foreach ($layoutOptions as $value=>$option)
                                <button type="button" wire:click="selectLayout('{{ $value }}')" class="enc-layout-card {{ $currentLayout === $value ? 'is-selected' : '' }}" aria-pressed="{{ $currentLayout === $value ? 'true' : 'false' }}">
                                    <span class="enc-layout-preview enc-layout-preview-{{ $option['kind'] }}" aria-hidden="true"><span class="enc-layout-mini-top"></span><span class="enc-layout-mini-side"></span><span class="enc-layout-mini-content"><i></i><i></i><i></i></span></span>
                                    <span class="enc-layout-copy"><strong>{{ __($option['label']) }}</strong><small>{{ __($option['description']) }}</small></span>
                                    @if($currentLayout===$value)<span class="enc-choice-indicator"><x-filament::icon icon="heroicon-m-check" class="h-4 w-4" /></span>@endif
                                </button>
                            @endforeach
                        </div>
                    </x-enc::preference.section>
                </div>
            </section>
        </div>
    </template>
</div>
