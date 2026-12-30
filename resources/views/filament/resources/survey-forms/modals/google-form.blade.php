<div x-data="{ copied: false, copy() { const box = this.$refs.script; const done = () => { this.copied = true; setTimeout(() => this.copied = false, 2500) }; if (navigator.clipboard) { navigator.clipboard.writeText(box.value).then(done) } else { box.select(); document.execCommand('copy'); done() } } }" style="display:grid;gap:18px;font-size:14px;line-height:1.65">
    <p>Skrip ini membuat Google Form dari <b>versi #{{ $version->version }}</b> yang sedang tayang. Kerjakan sekali saja, lalu simpan tautannya di luar aplikasi supaya tetap bisa dibagikan saat aplikasi rusak.</p>
    <ol style="display:grid;gap:10px;padding-left:20px;list-style:decimal">
        <li>
            Salin skripnya.
            <div style="margin-top:8px"><x-filament::button icon="heroicon-o-clipboard" x-on:click="copy()"><span x-text="copied ? 'Sudah disalin' : 'Salin skrip'">Salin skrip</span></x-filament::button></div>
        </li>
        <li>Buka <a href="https://script.google.com/create" target="_blank" rel="noopener" style="font-weight:700;text-decoration:underline">script.google.com</a>, hapus isi editornya, lalu tempel.</li>
        <li>Klik <b>Run</b> dan izinkan akses akun Google Anda.</li>
        <li>Tautan untuk responden dan spreadsheet jawabannya muncul di <b>Execution log</b>.</li>
    </ol>
    <p>Pertanyaan di Google Form jangan diubah langsung. Ubah template di sini, publikasikan, lalu buat Google Form baru dengan skrip yang baru.</p>
    <details>
        <summary style="cursor:pointer;font-weight:600">Lihat isi skrip</summary>
        <textarea x-ref="script" readonly aria-label="Isi skrip Google Form" rows="12" style="margin-top:10px;width:100%;font-family:monospace;font-size:12px;border:1px solid rgba(148,163,184,.4);border-radius:10px;padding:12px;background:transparent">{{ $script }}</textarea>
    </details>
</div>
