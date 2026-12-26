/**
 * Penyaring daftar portal (kuesioner, riwayat, laporan): kelompok, hari tenggat, dan pencarian nama.
 * Baris yang tersisa meluncur ke posisi barunya.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const easing = 'cubic-bezier(.22, .8, .24, 1)';

document.querySelectorAll('[data-list]').forEach((list) => {
    const rows = [...list.querySelectorAll('[data-list-row]')];
    const groups = [...list.querySelectorAll('[data-list-group]')];
    const days = [...list.querySelectorAll('button[data-day]')];
    const chips = [...list.querySelectorAll('[data-filter]')];
    const search = list.querySelector('[data-list-search]');
    const empty = list.querySelector('[data-list-empty]');
    const state = { day: null, filter: 'all' };

    if (!rows.length || !empty) {
        return;
    }

    const render = () => {
        const keyword = search?.value.trim().toLowerCase() ?? '';
        const before = new Map(rows.filter((row) => !row.hidden).map((row) => [row, row.getBoundingClientRect()]));

        rows.forEach((row) => {
            row.hidden = !((state.filter === 'all' || row.dataset.tags.split(' ').includes(state.filter))
                && (state.day === null || row.dataset.day === state.day)
                && row.dataset.name.includes(keyword));
        });
        groups.forEach((group) => {
            group.hidden = [...group.querySelectorAll('[data-list-row]')].every((row) => row.hidden);
        });
        days.forEach((day) => day.setAttribute('aria-pressed', String(day.dataset.day === state.day)));
        chips.forEach((chip) => chip.setAttribute('aria-pressed', String(chip.dataset.filter === state.filter)));
        empty.hidden = rows.some((row) => !row.hidden);

        if (reducedMotion.matches) {
            return;
        }

        rows.filter((row) => !row.hidden).forEach((row) => {
            const from = before.get(row);
            const to = row.getBoundingClientRect();

            if (!from) {
                row.animate([{ opacity: 0, transform: 'scale(.97)' }, { opacity: 1, transform: 'none' }], { duration: 320, easing });
            } else if (from.top !== to.top || from.left !== to.left) {
                row.animate([{ transform: `translate(${from.left - to.left}px, ${from.top - to.top}px)` }, { transform: 'none' }], { duration: 420, easing });
            }
        });
    };

    days.forEach((day) => day.addEventListener('click', () => {
        state.day = state.day === day.dataset.day ? null : day.dataset.day;
        render();
    }));
    chips.forEach((chip) => chip.addEventListener('click', () => {
        state.filter = chip.dataset.filter;

        if (state.filter === 'all') {
            state.day = null;
        }

        render();
    }));
    search?.addEventListener('input', render);
    list.querySelector('[data-list-reset]').addEventListener('click', () => {
        state.day = null;
        state.filter = 'all';

        if (search) {
            search.value = '';
        }

        render();
    });

    list.querySelectorAll('[data-list-tools]').forEach((tools) => {
        tools.hidden = false;
    });
});
