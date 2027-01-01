<div
    data-pulse-url="{{ $pulseUrl }}"
    data-pulse-version="{{ $pulseVersion }}"
    x-data="{
        version: '',
        timer: null,
        init() {
            this.version = this.$el.dataset.pulseVersion;
            this.timer = setInterval(() => this.listen(), {{ $intervalSeconds * 1000 }});
        },
        async listen() {
            if (document.hidden) return;
            try {
                const response = await fetch(this.$root.dataset.pulseUrl, { credentials: 'omit' });
                if (! response.ok) return;
                const { version } = await response.json();
                if (version === this.version) return;
                this.version = version;
                this.$wire.check();
                window.Livewire.dispatch('login-codes-changed');
            } catch { /* Coba lagi pada putaran berikutnya. */ }
        },
        destroy() { clearInterval(this.timer) },
    }"
    x-on:visibilitychange.document="listen()"
></div>
