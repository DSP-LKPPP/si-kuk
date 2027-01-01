@props(['code'])

<button
    type="button"
    {{ $attributes }}
    data-code="{{ $code }}"
    title="Klik untuk menyalin"
    x-data="{
        copied: false,
        copy() {
            const code = this.$root.dataset.code;
            const done = () => { this.copied = true; setTimeout(() => this.copied = false, 2000) };
            // navigator.clipboard hanya ada di https.
            if (navigator.clipboard) { navigator.clipboard.writeText(code).then(done); return }
            const box = Object.assign(document.createElement('textarea'), { value: code });
            box.style.cssText = 'position:fixed;opacity:0';
            document.body.append(box); box.select(); document.execCommand('copy'); box.remove(); done();
        },
    }"
    x-on:click.stop="copy()"
>
    {{ $slot }}
    <span class="kuk-copy-label">
        <x-filament::icon icon="heroicon-o-clipboard-document" x-show="! copied" />
        <x-filament::icon icon="heroicon-o-check" x-show="copied" x-cloak />
        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
    </span>
</button>
