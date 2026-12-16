<style>
    .input-wrap{position:relative;display:flex;align-items:center}
    .input-wrap .field-input{padding-left:42px}
    .input-wrap.has-toggle .field-input{padding-right:48px}
    .input-icon{position:absolute;left:14px;color:var(--muted);pointer-events:none;transition:color .15s}
    .input-wrap:focus-within .input-icon{color:var(--brand)}
    .field-input{background:var(--paper)!important;transition:border-color .15s,box-shadow .15s,background .15s}
    .field-input::placeholder{color:var(--muted);opacity:.7}
    .field-input:hover{border-color:#c5d3e6}
    .field-input:focus{outline:none!important;border-color:var(--brand)!important;box-shadow:0 0 0 4px color-mix(in srgb,var(--brand) 16%,transparent)}
    .field-input[aria-invalid="true"]{border-color:#e0676b!important}
    .field-input[aria-invalid="true"]:focus{box-shadow:0 0 0 4px rgba(224,103,107,.16)}
    .password-toggle{position:absolute;right:5px;width:38px;height:36px;border:0;border-radius:9px;background:transparent;color:var(--muted);display:grid;place-items:center;cursor:pointer;transition:background .15s,color .15s}
    .password-toggle:hover{background:var(--brand-soft);color:var(--brand)}
    .password-toggle:focus-visible{outline:2px solid var(--brand);outline-offset:1px}
    .password-toggle .eye-closed{display:none}
    .password-toggle[aria-pressed="true"]{color:var(--brand)}
    .password-toggle[aria-pressed="true"] .eye-open{display:none}
    .password-toggle[aria-pressed="true"] .eye-closed{display:block}
    .field-hint,.field-caps,.field-error{font-size:11.5px;line-height:1.5;margin:0}
    .field-hint{color:var(--muted)}
    .field-hint[data-state="weak"],.field-hint[data-state="mismatch"]{color:#b4232a}
    .field-hint[data-state="fair"]{color:#a15c07}
    .field-hint[data-state="good"],.field-hint[data-state="strong"],.field-hint[data-state="match"]{color:var(--green)}
    .field-caps{display:flex;align-items:center;gap:6px;color:#a15c07;font-weight:650}
    .field-caps[hidden]{display:none}
    .field-error{color:#b4232a;font-weight:600}
    .password-meter{display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin-top:2px}
    .password-meter i{height:4px;border-radius:99px;background:var(--line);transition:background .25s}
    .password-meter[data-level="1"] i:nth-child(-n+1){background:#e0676b}
    .password-meter[data-level="2"] i:nth-child(-n+2){background:#e5a23a}
    .password-meter[data-level="3"] i:nth-child(-n+3){background:#3fae72}
    .password-meter[data-level="4"] i{background:#159957}
    .auth-submit{display:inline-flex;align-items:center;justify-content:center;gap:8px}
    .auth-submit:focus-visible{outline:2px solid var(--brand);outline-offset:3px}
    .auth-submit[aria-busy="true"]{cursor:progress;opacity:.85}
    .auth-submit .spinner{display:none;width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;animation:auth-spin .7s linear infinite}
    .auth-submit[aria-busy="true"] .spinner{display:inline-block}
    .auth-submit[aria-busy="true"] .submit-arrow{display:none}
    @keyframes auth-spin{to{transform:rotate(360deg)}}
    :root[data-theme="dark"] .field-input:hover{border-color:#3b4b63}
    :root[data-theme="dark"] .auth-submit,:root[data-theme="dark"] .auth-submit .spinner{color:#0c1422}
    :root[data-theme="dark"] .auth-submit .spinner{border-color:rgba(12,20,34,.3);border-top-color:#0c1422}
    :root[data-theme="dark"] .field-hint[data-state="weak"],:root[data-theme="dark"] .field-hint[data-state="mismatch"],:root[data-theme="dark"] .field-error{color:#ff9aa0}
    :root[data-theme="dark"] .field-caps,:root[data-theme="dark"] .field-hint[data-state="fair"]{color:#f3c27a}
    @media(prefers-color-scheme:dark){
        :root[data-theme="system"] .field-input:hover{border-color:#3b4b63}
        :root[data-theme="system"] .auth-submit,:root[data-theme="system"] .auth-submit .spinner{color:#0c1422}
        :root[data-theme="system"] .auth-submit .spinner{border-color:rgba(12,20,34,.3);border-top-color:#0c1422}
        :root[data-theme="system"] .field-hint[data-state="weak"],:root[data-theme="system"] .field-hint[data-state="mismatch"],:root[data-theme="system"] .field-error{color:#ff9aa0}
        :root[data-theme="system"] .field-caps,:root[data-theme="system"] .field-hint[data-state="fair"]{color:#f3c27a}
    }
    .terms-check{display:flex;gap:11px;align-items:flex-start;padding:12px 14px;border:1px solid var(--line);border-radius:12px;cursor:pointer;transition:border-color .15s,background .15s}
    .terms-check:hover{border-color:#b6c7e0}
    .terms-check:has(input:checked){border-color:var(--brand);background:var(--brand-soft)}
    .terms-check input{width:17px;height:17px;margin-top:1px;flex:none;accent-color:var(--brand);cursor:pointer}
    .terms-check span{font-size:12.5px;line-height:1.55;color:var(--ink)}
    .terms-check:has(input[aria-invalid="true"]){border-color:#e0676b}
    .page-footer a{font-weight:600;color:var(--muted)}
    .page-footer a:hover{color:var(--brand)}
    .google-label-short{display:none}
    .google-caption{margin:8px 0 0;text-align:center;font-size:11.5px;line-height:1.5;color:var(--muted)}
    @media(max-width:500px){
        .field-input{font-size:14px!important}
        .btn-google{font-size:13.5px!important;padding:0 14px}
        .google-label-full{display:none}
        .google-label-short{display:inline}
    }
    /* iOS memperbesar halaman bila teks input di bawah 16px: teks ketikan tetap 16px, placeholder diseragamkan 14px. */
    @supports (-webkit-touch-callout: none){
        @media(max-width:500px){
            .field-input{font-size:16px!important}
            .field-input::placeholder{font-size:14px}
        }
    }
    @media(prefers-reduced-motion:reduce){.auth-submit .spinner{animation-duration:1.6s}}
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            const input = document.getElementById(toggle.getAttribute('aria-controls'));

            if (! input) {
                return;
            }

            toggle.addEventListener('click', () => {
                const isVisible = input.type === 'password';
                const caretPosition = input.selectionStart;

                input.type = isVisible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(isVisible));
                toggle.setAttribute('aria-label', isVisible ? 'Sembunyikan password' : 'Tampilkan password');
                toggle.title = toggle.getAttribute('aria-label');
                input.focus({ preventScroll: true });

                if (caretPosition !== null) {
                    input.setSelectionRange(caretPosition, caretPosition);
                }
            });
        });

        document.querySelectorAll('[data-password-field]').forEach((field) => {
            const input = field.querySelector('input');
            const capsWarning = field.querySelector('[data-caps-warning]');
            const updateCapsWarning = (event) => {
                if (typeof event.getModifierState === 'function') {
                    capsWarning.hidden = ! event.getModifierState('CapsLock');
                }
            };

            input.addEventListener('keydown', updateCapsWarning);
            input.addEventListener('keyup', updateCapsWarning);
            input.addEventListener('blur', () => { capsWarning.hidden = true; });
        });

        const strengthLabels = {
            0: ['', 'Minimal 8 karakter. Kombinasikan huruf besar, angka, dan simbol agar lebih aman.'],
            1: ['weak', 'Terlalu pendek, minimal 8 karakter.'],
            2: ['fair', 'Cukup. Tambahkan huruf besar, angka, atau simbol.'],
            3: ['good', 'Kuat.'],
            4: ['strong', 'Sangat kuat.'],
        };

        const measureStrength = (password) => {
            if (password.length === 0) {
                return 0;
            }

            if (password.length < 8) {
                return 1;
            }

            const variety = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((pattern) => pattern.test(password)).length
                + (password.length >= 12 ? 1 : 0);

            return variety >= 4 ? 4 : (variety >= 3 ? 3 : 2);
        };

        document.querySelectorAll('[data-password-strength]').forEach((input) => {
            const field = input.closest('[data-password-field]');
            const meter = field.querySelector('[data-password-meter]');
            const hint = field.querySelector('[data-password-hint]');

            input.addEventListener('input', () => {
                const level = measureStrength(input.value);
                const [state, message] = strengthLabels[level];

                meter.dataset.level = String(level);
                hint.dataset.state = state;
                hint.textContent = message;
            });
        });

        document.querySelectorAll('[data-password-confirms]').forEach((input) => {
            const original = document.getElementById(input.dataset.passwordConfirms);
            const hint = input.closest('[data-password-field]').querySelector('[data-password-hint]');
            const defaultMessage = hint.textContent;
            const update = () => {
                if (input.value === '') {
                    hint.dataset.state = '';
                    hint.textContent = defaultMessage;
                    input.setCustomValidity('');

                    return;
                }

                const isMatching = input.value === original.value;

                hint.dataset.state = isMatching ? 'match' : 'mismatch';
                hint.textContent = isMatching ? 'Password cocok.' : 'Password belum sama.';
                input.setCustomValidity(isMatching ? '' : 'Konfirmasi password belum sama.');
            };

            input.addEventListener('input', update);
            original.addEventListener('input', () => { if (input.value !== '') { update(); } });
        });

        document.querySelectorAll('[data-auth-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const submitButton = form.querySelector('.auth-submit');

                if (submitButton.getAttribute('aria-busy') === 'true') {
                    return;
                }

                submitButton.setAttribute('aria-busy', 'true');
                submitButton.querySelector('[data-submit-label]').textContent = submitButton.dataset.busyLabel;
                setTimeout(() => { submitButton.disabled = true; }, 0);
            });
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                document.querySelectorAll('.auth-submit[aria-busy="true"]').forEach((button) => {
                    button.removeAttribute('aria-busy');
                    button.disabled = false;
                    button.querySelector('[data-submit-label]').textContent = button.dataset.idleLabel;
                });
            }
        });
    });
</script>
