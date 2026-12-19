{{-- Gaya & perilaku tambahan halaman lupa password dan reset password. --}}
<style>
    .auth-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:-6px 0 24px;padding:0;list-style:none}
    .auth-steps li{position:relative;display:flex;flex-direction:column;gap:6px;font-size:11px;font-weight:700;color:var(--muted)}
    .auth-steps li::before{content:"";height:4px;border-radius:99px;background:var(--line);transition:background .4s}
    .auth-steps li[data-state="done"]::before{background:color-mix(in srgb,var(--brand) 45%,var(--line))}
    .auth-steps li[data-state="current"]{color:var(--brand)}
    .auth-steps li[data-state="current"]::before{background:var(--brand);animation:auth-step-fill .8s cubic-bezier(.22,.8,.24,1) both;transform-origin:left}
    @keyframes auth-step-fill{from{transform:scaleX(0)}}
    .auth-back{display:inline-flex;align-items:center;gap:7px;margin-bottom:22px;color:var(--muted);font-size:12.5px;font-weight:700}
    .auth-back:hover{color:var(--brand);text-decoration:none}
    .auth-back svg{transition:transform .25s}
    .auth-back:hover svg{transform:translateX(-3px)}
    .auth-sent{display:flex;flex-direction:column;align-items:center;text-align:center}
    .auth-sent-icon{position:relative;display:grid;place-items:center;width:68px;height:68px;margin-bottom:18px;border-radius:22px;background:var(--brand-soft);color:var(--brand);animation:auth-pop .6s cubic-bezier(.22,.8,.24,1) both}
    .auth-sent-icon::after{content:"";position:absolute;inset:-8px;border-radius:28px;border:1.5px solid color-mix(in srgb,var(--brand) 35%,transparent);animation:auth-ring 2.4s ease-out infinite}
    .auth-sent-badge{position:absolute;right:-6px;bottom:-6px;display:grid;place-items:center;width:24px;height:24px;border:3px solid var(--paper);border-radius:50%;background:var(--green);color:#fff;animation:auth-pop .5s .35s cubic-bezier(.22,.8,.24,1) both}
    @keyframes auth-pop{from{opacity:0;transform:scale(.6)}to{opacity:1;transform:none}}
    @keyframes auth-ring{0%{opacity:.9;transform:scale(.85)}70%,100%{opacity:0;transform:scale(1.2)}}
    .auth-sent h1{font-size:24px;letter-spacing:-.04em;line-height:1.2;margin-bottom:8px}
    .auth-sent > p{color:var(--muted);font-size:13px;line-height:1.65}
    .auth-sent > p strong{color:var(--ink)}
    .auth-tips{display:grid;gap:9px;width:100%;margin:20px 0 22px;padding:14px 16px;border:1px solid var(--line);border-radius:14px;background:var(--canvas);list-style:none;text-align:left}
    .auth-tips li{display:flex;gap:10px;font-size:12.5px;line-height:1.5;color:var(--ink)}
    .auth-tips svg{flex:none;margin-top:1px;color:var(--brand)}
    .auth-resend{display:grid;gap:10px;width:100%}
    .auth-secondary{width:100%;min-height:46px;border:1px solid var(--line);border-radius:12px;background:var(--paper);color:var(--ink);font:inherit;font-size:14px;font-weight:750;cursor:pointer;transition:border-color .15s,background .15s,color .15s}
    .auth-secondary:hover:not(:disabled){border-color:color-mix(in srgb,var(--brand) 40%,var(--line));color:var(--brand)}
    .auth-secondary:disabled{cursor:not-allowed;color:var(--muted);background:var(--canvas)}
    .auth-secondary b{font-variant-numeric:tabular-nums}
    .field-input[readonly]{color:var(--muted);cursor:default}
    .auth-card{animation:auth-card-in .55s cubic-bezier(.22,.8,.24,1) both}
    @keyframes auth-card-in{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
    @media(prefers-reduced-motion:reduce){.auth-card,.auth-sent-icon,.auth-sent-icon::after,.auth-sent-badge,.auth-steps li::before{animation:none!important}}
</style>
<script>
    /* Tombol "Kirim ulang" aktif setelah hitung mundur, agar tidak memicu batas permintaan. */
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-resend]').forEach((button) => {
            const counter = button.querySelector('[data-resend-count]');
            const idleLabel = button.querySelector('[data-resend-idle]');
            const waitLabel = button.querySelector('[data-resend-wait]');
            let seconds = Number.parseInt(button.dataset.resend, 10) || 60;

            const tick = () => {
                if (seconds <= 0) {
                    button.disabled = false;
                    waitLabel.hidden = true;
                    idleLabel.hidden = false;

                    return;
                }

                counter.textContent = String(seconds);
                seconds -= 1;
                window.setTimeout(tick, 1000);
            };

            button.disabled = true;
            tick();
        });
    });
</script>
