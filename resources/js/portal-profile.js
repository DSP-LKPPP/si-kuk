/**
 * Halaman Profil: pratinjau kartu yang ikut berubah saat mengetik, kelengkapan data,
 * penanda perubahan yang belum disimpan, dan bantuan mengisi password.
 */
const profile = document.querySelector('[data-profile]');

if (profile) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const form = profile.querySelector('[data-profile-form]');
    const card = profile.querySelector('[data-profile-card]');

    /* Akun yang datanya mengikuti Metabase tidak memiliki formulir profil. */
    if (form) {
        const save = form.querySelector('[data-profile-save]');
        const emailConfirmation = form.querySelector('[data-email-confirmation]');
        const currentPassword = form.elements.current_password;
        const identityHint = form.querySelector('[data-identity-hint]');
        const defaultIdentityHint = identityHint.textContent;
        const checks = [...profile.querySelectorAll('[data-check]')];
        const fields = checks.map((check) => form.elements[check.dataset.check]);
        /* Setelah validasi gagal, isian lama bukan nilai tersimpan; anggap sebagai perubahan. */
        const hasErrors = Boolean(form.querySelector('[aria-invalid="true"]'));
        let isSubmitting = false;

        const setPreview = (key, text) => {
            const element = card.querySelector(`[data-preview="${key}"]`);

            if (!element || element.textContent === text) {
                return;
            }

            element.textContent = text;

            if (!reducedMotion.matches) {
                element.animate([{ opacity: .35, transform: 'translateY(3px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'ease-out' });
            }
        };

        const maskIdentity = (value) => (value.length > 4 ? '•'.repeat(value.length - 4) + value.slice(-4) : value);

        const describeIdentity = (value) => {
            const digits = value.replace(/\D/g, '').length;

            if (!value || /[a-z]/i.test(value)) {
                return defaultIdentityHint;
            }

            return { 16: '16 digit, sesuai format NIK.', 18: '18 digit, sesuai format NIP.' }[digits]
                ?? `${digits} digit. NIK terdiri dari 16 digit dan NIP 18 digit.`;
        };

        const update = () => {
            const changed = fields.filter((field) => field.value !== field.defaultValue);
            const isEmailChanged = hasErrors || form.elements.email.value.trim() !== form.elements.email.defaultValue;
            const isDirty = hasErrors || changed.length > 0;
            const name = form.elements.name.value.trim();
            const identity = form.elements.identity_number.value.trim();

            setPreview('name', name || 'Nama Anda');
            setPreview('initials', name.split(/\s+/).slice(0, 2).map((word) => word.charAt(0).toUpperCase()).join(''));
            setPreview('identity_number', identity ? maskIdentity(identity) : 'Belum diisi');
            setPreview('institution', form.elements.institution.value.trim() || 'Belum diisi');
            identityHint.textContent = describeIdentity(identity);

            let filled = 0;
            checks.forEach((check) => {
                const isDone = form.elements[check.dataset.check].value.trim() !== '';
                filled += Number(isDone);
                check.classList.toggle('is-done', isDone);
                check.querySelector('[data-check-state]').textContent = isDone ? 'Terisi' : 'Lengkapi';
            });
            profile.querySelector('[data-profile-percent]').textContent = String(Math.round((filled / checks.length) * 100));
            profile.querySelector('[data-profile-bar]').style.setProperty('--value', String(filled / checks.length));

            emailConfirmation.hidden = !isEmailChanged;
            currentPassword.required = form.elements.email.value.trim() !== form.elements.email.defaultValue && !hasErrors;

            if (!isEmailChanged) {
                currentPassword.value = '';
            }

            save.classList.toggle('is-dirty', isDirty);
            save.querySelectorAll('button').forEach((button) => {
                button.disabled = !isDirty;
            });
            save.querySelector('[data-profile-status]').textContent = hasErrors
                ? 'Periksa isian yang ditandai.'
                : (isDirty ? `${changed.length} perubahan belum disimpan` : 'Semua perubahan tersimpan');
        };

        form.addEventListener('input', update);
        form.addEventListener('reset', () => window.setTimeout(update));
        form.addEventListener('submit', () => {
            isSubmitting = true;
            save.querySelector('[type="submit"]').textContent = 'Menyimpan…';
        });
        window.addEventListener('beforeunload', (event) => {
            if (!isSubmitting && save.classList.contains('is-dirty')) {
                event.preventDefault();
            }
        });
        window.addEventListener('pageshow', () => {
            isSubmitting = false;
            save.querySelector('[type="submit"]').textContent = 'Simpan profil';
            update();
        });
        update();

        /* Daftar kelengkapan langsung menuju isiannya. */
        checks.forEach((check) => check.querySelector('a').addEventListener('click', (event) => {
            event.preventDefault();
            const field = form.elements[check.dataset.check];
            field.scrollIntoView({ block: 'center', behavior: reducedMotion.matches ? 'auto' : 'smooth' });
            field.focus({ preventScroll: true });
        }));
    }

    card.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse' || reducedMotion.matches) {
            return;
        }

        const box = card.getBoundingClientRect();
        card.style.setProperty('--tilt-x', `${(.5 - ((event.clientY - box.top) / box.height)) * 9}deg`);
        card.style.setProperty('--tilt-y', `${(((event.clientX - box.left) / box.width) - .5) * 9}deg`);
    });
    card.addEventListener('pointerleave', () => {
        card.style.removeProperty('--tilt-x');
        card.style.removeProperty('--tilt-y');
    });

    profile.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const label = document.querySelector(`label[for="${input.id}"]`).textContent.trim();

        const show = (isVisible) => {
            input.type = isVisible ? 'text' : 'password';
            toggle.textContent = isVisible ? 'Tutup' : 'Lihat';
            toggle.setAttribute('aria-pressed', String(isVisible));
        };

        toggle.hidden = false;
        toggle.setAttribute('aria-label', `Lihat ${label}`);
        toggle.addEventListener('click', () => show(input.type === 'password'));
        input.form.addEventListener('submit', () => show(false));
    });

    const passwordForm = profile.querySelector('[data-password-form]');
    const newPassword = passwordForm.querySelector('[data-password-new]');
    const confirmation = passwordForm.querySelector('[data-password-confirm]');
    const meter = passwordForm.querySelector('[data-strength]');
    const strengthHints = ['Minimal 8 karakter.', 'Terlalu pendek, minimal 8 karakter.', 'Cukup. Tambahkan huruf besar, angka, atau simbol.', 'Kuat.', 'Sangat kuat.'];

    const measureStrength = (value) => {
        if (value.length < 8) {
            return value ? 1 : 0;
        }

        const variety = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((pattern) => pattern.test(value)).length + Number(value.length >= 12);

        return Math.min(4, Math.max(2, variety));
    };

    passwordForm.addEventListener('input', () => {
        const level = measureStrength(newPassword.value);
        const isMatching = confirmation.value === newPassword.value;

        meter.dataset.strength = String(level);
        passwordForm.querySelector('[data-strength-hint]').textContent = strengthHints[level];
        passwordForm.querySelector('[data-confirm-hint]').textContent = confirmation.value ? (isMatching ? 'Password cocok.' : 'Password belum sama.') : '';
        confirmation.setCustomValidity(!confirmation.value || isMatching ? '' : 'Password belum sama.');
    });

    profile.querySelector('[aria-invalid="true"]')?.focus();
}
