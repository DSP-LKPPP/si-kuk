@props(['shortcutKey' => 'Ctrl + /'])
<footer class="enc-command-footer" x-data="{ showShortcuts: false }" x-on:enc-command-shortcuts-toggle.window="showShortcuts = !showShortcuts" x-on:enc-command-shortcuts-reset.window="showShortcuts = false">
    <button type="button" class="enc-command-shortcuts-toggle" x-on:click="showShortcuts = !showShortcuts" x-bind:aria-expanded="showShortcuts.toString()" aria-controls="enc-command-shortcut-hints" title="{{ __('Lihat panduan shortcut') }}">
        <x-filament::icon icon="heroicon-m-command-line" class="h-3.5 w-3.5" /><span x-text="showShortcuts ? @js(__('Sembunyikan shortcut')) : @js(__('Lihat shortcut'))"></span><kbd>{{ $shortcutKey }}</kbd>
    </button>
    <div id="enc-command-shortcut-hints" class="enc-command-shortcut-hints" x-show="showShortcuts" x-cloak>
        <span><kbd>↑↓</kbd> {{ __('Pilih') }}</span><span><kbd>Enter</kbd> {{ __('Buka') }}</span><span><kbd>Alt 1</kbd> {{ __('Semua') }}</span><span><kbd>Alt 2</kbd> {{ __('Menu') }}</span><span><kbd>Alt 3</kbd> {{ __('Data') }}</span><span><kbd>Esc</kbd> {{ __('Tutup') }}</span>
    </div>
</footer>
