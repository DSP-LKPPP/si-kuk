/**
 * Indikator pill top navigation: menempel di menu aktif dan mengikuti kursor saat menu disorot.
 *
 * @param {HTMLElement | null} nav
 * @param {string} linkSelector
 * @param {() => HTMLElement | null} getActiveLink
 * @returns {() => void} fungsi untuk menempatkan ulang indikator
 */
export function createNavIndicator(nav, linkSelector, getActiveLink) {
    if (!nav?.querySelector('.guest-nav-indicator')) {
        return () => {};
    }

    let hoveredLink = null;

    const place = () => {
        const target = hoveredLink ?? getActiveLink();
        nav.classList.toggle('has-indicator', Boolean(target));

        if (!target) {
            return;
        }

        nav.style.setProperty('--nav-x', `${target.offsetLeft}px`);
        nav.style.setProperty('--nav-y', `${target.offsetTop}px`);
        nav.style.setProperty('--nav-width', `${target.offsetWidth}px`);
        nav.style.setProperty('--nav-height', `${target.offsetHeight}px`);
    };

    nav.addEventListener('pointerover', (event) => {
        const link = event.target.closest(linkSelector);

        if (link && event.pointerType === 'mouse') {
            hoveredLink = link;
            place();
        }
    });

    nav.addEventListener('pointerleave', () => {
        hoveredLink = null;
        place();
    });

    window.addEventListener('resize', place, { passive: true });
    document.fonts?.ready.then(place);

    return place;
}
