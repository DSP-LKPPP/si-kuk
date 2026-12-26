/**
 * Hitung mundur tenggat kuesioner. Teks awal berasal dari server; tanpa JavaScript tetap terbaca.
 */
const portal = document.querySelector('[data-portal]');
const deadlines = [...document.querySelectorAll('[data-deadline]')].map((element) => ({
    element,
    endsAt: Date.parse(element.dataset.deadline),
    scope: element.closest('[data-deadline-scope]'),
}));

if (portal && deadlines.length) {
    /* Acuan waktu dari server agar jam perangkat yang meleset tidak menyesatkan. */
    const clockOffset = Date.parse(portal.dataset.now) - Date.now();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pad = (value) => String(value).padStart(2, '0');

    const split = (milliseconds) => {
        const seconds = Math.max(0, Math.floor(milliseconds / 1000));

        return {
            Hari: Math.floor(seconds / 86400),
            Jam: Math.floor((seconds % 86400) / 3600),
            Menit: Math.floor((seconds % 3600) / 60),
            Detik: seconds % 60,
        };
    };

    const describe = ({ Hari, Jam, Menit, Detik }) => {
        if (Hari > 0) {
            return Jam > 0 ? `${Hari} hari ${Jam} jam` : `${Hari} hari`;
        }

        return `${pad(Jam)}:${pad(Menit)}:${pad(Detik)}`;
    };

    /** Angka berganti; hanya hari, jam, dan menit yang bergerak agar detik tidak mengganggu. */
    const setUnit = (unit, value) => {
        if (unit.textContent === value) {
            return;
        }

        unit.textContent = value;

        if (unit.dataset.unit !== 'Detik' && !reducedMotion.matches) {
            unit.animate(
                [{ opacity: 0, transform: 'translateY(-45%)' }, { opacity: 1, transform: 'none' }],
                { duration: 420, easing: 'cubic-bezier(.22, .8, .24, 1)' },
            );
        }
    };

    const close = (scope) => {
        scope.classList.add('is-closed');
        const link = scope.querySelector('[data-deadline-link]');
        link.removeAttribute('href');
        link.setAttribute('aria-disabled', 'true');

        if (!link.querySelector('[data-deadline]')) {
            link.textContent = 'Waktu pengisian berakhir';
        }
    };

    const tick = () => {
        const now = Date.now() + clockOffset;

        deadlines.forEach(({ element, endsAt, scope }) => {
            const isClosed = endsAt <= now;
            const parts = split(endsAt - now);

            if (element.dataset.deadlineFormat === 'blocks') {
                element.querySelectorAll('[data-unit]').forEach((unit) => setUnit(unit, pad(parts[unit.dataset.unit])));
            } else {
                element.textContent = isClosed ? 'Ditutup' : `${element.dataset.deadlinePrefix ?? ''}${describe(parts)}`;
            }

            if (isClosed && !scope.classList.contains('is-closed')) {
                close(scope);
            }
        });
    };

    tick();
    window.setInterval(tick, 1000);
}
