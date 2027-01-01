@props(['seconds', 'total', 'refreshWhenDone' => false])

{{-- Waktu tersisa dihitung server; jam di perangkat admin boleh tidak tepat. --}}
<div
    {{ $attributes }}
    data-seconds="{{ $seconds }}"
    x-data="{
        left: {{ \Illuminate\Support\Js::from($seconds) }},
        endsAt: 0,
        timer: null,
        init() {
            this.left = Number(this.$el.dataset.seconds);
            this.endsAt = Date.now() + this.left * 1000;
            this.timer = setInterval(() => this.tick(), 1000);
        },
        tick() {
            this.left = Math.max(0, Math.ceil((this.endsAt - Date.now()) / 1000));
            if (this.left === 0) {
                clearInterval(this.timer);
                @if ($refreshWhenDone) this.$wire.$refresh(); @endif
            }
        },
        destroy() { clearInterval(this.timer) },
        get label() { return Math.floor(this.left / 60) + ':' + String(this.left % 60).padStart(2, '0') },
        get urgency() { return this.left <= 30 ? 'high' : (this.left <= 90 ? 'medium' : 'low') },
    }"
    x-bind:data-urgency="urgency"
    x-bind:style="{ '--left': left / {{ (int) $total }} }"
    role="timer"
>{{ $slot }}</div>
