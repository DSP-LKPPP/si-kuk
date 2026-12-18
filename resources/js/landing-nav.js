import '../css/landing-nav.css';
import { scrollToSection } from './landing-anchor.js';

/**
 * Navigasi landing page untuk tamu.
 *
 * - Top navigation berubah menjadi kaca saat halaman di-scroll dan menampilkan progres baca.
 * - Scrollspy menandai section yang sedang dibaca, di pill atas maupun dock bawah.
 * - Indikator pill atas bergeser ke section aktif dan mengikuti kursor saat disorot.
 * - Dock bawah bersembunyi saat membaca ke bawah dan muncul lagi saat scroll ke atas.
 */
const topbar = document.querySelector('.landing-topbar');
const navs = [...document.querySelectorAll('[data-section-nav]')];

if (topbar || navs.length) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const topNav = document.querySelector('.guest-nav[data-section-nav]');
    const topIndicator = topNav?.querySelector('.guest-nav-indicator');
    const dock = document.querySelector('[data-landing-dock]');
    const links = navs.flatMap((nav) => [...nav.querySelectorAll('[data-section-link]')]);

    /* Section yang dipantau sesuai urutan di halaman; "top" mewakili hero. */
    const sectionIds = [...new Set(links.map((link) => link.dataset.sectionLink))].filter((id) => id !== 'top');
    const sections = sectionIds
        .map((id) => document.getElementById(id))
        .filter(Boolean)
        .sort((first, second) => (first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));

    let activeId = 'top';
    let hoveredLink = null;
    let lockedUntil = 0;
    let lastY = window.scrollY;
    let frame = 0;

    const placeIndicator = () => {
        if (!topNav || !topIndicator) {
            return;
        }

        const target = hoveredLink ?? topNav.querySelector(`[data-section-link="${activeId}"]`);
        topNav.classList.toggle('has-indicator', Boolean(target));

        if (!target) {
            return;
        }

        topNav.style.setProperty('--nav-x', `${target.offsetLeft}px`);
        topNav.style.setProperty('--nav-y', `${target.offsetTop}px`);
        topNav.style.setProperty('--nav-width', `${target.offsetWidth}px`);
        topNav.style.setProperty('--nav-height', `${target.offsetHeight}px`);
    };

    const setActive = (id) => {
        if (id === activeId) {
            return;
        }

        activeId = id;

        links.forEach((link) => {
            const isActive = link.dataset.sectionLink === id;
            link.classList.toggle('is-active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        placeIndicator();
    };

    /** Section terakhir yang puncaknya sudah melewati 40% tinggi layar. */
    const detectSection = () => {
        const line = window.innerHeight * 0.4;
        let current = 'top';

        sections.forEach((section) => {
            if (section.getBoundingClientRect().top <= line) {
                current = section.id;
            }
        });

        return current;
    };

    const syncDock = (y) => {
        if (!dock) {
            return;
        }

        const atBottom = Math.ceil(y + window.innerHeight) >= document.documentElement.scrollHeight - 4;
        const hasFocus = dock.contains(document.activeElement);

        if (atBottom || hasFocus || y < 160 || y < lastY - 6) {
            dock.classList.remove('is-hidden');
        } else if (y > lastY + 6 && performance.now() > lockedUntil) {
            dock.classList.add('is-hidden');
        }
    };

    const update = () => {
        frame = 0;
        const y = window.scrollY;
        const scrollable = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);

        topbar?.classList.toggle('is-scrolled', y > 8);
        topbar?.style.setProperty('--read-progress', Math.min(1, y / scrollable).toFixed(4));

        if (performance.now() > lockedUntil) {
            setActive(detectSection());
        }

        syncDock(y);
        lastY = y;
    };

    const requestUpdate = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(update);
        }
    };

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            const id = link.dataset.sectionLink;
            const target = id === 'top' ? null : document.getElementById(id);

            if (id !== 'top' && !target) {
                return;
            }

            event.preventDefault();

            /* Tandai tujuan langsung; scrollspy ditahan agar menu tidak berkedip melewati section lain. */
            setActive(id);
            lockedUntil = performance.now() + 1200;
            navigator.vibrate?.(8);

            const behavior = reducedMotion.matches ? 'auto' : 'smooth';

            if (target) {
                scrollToSection(target, behavior);
            } else {
                window.scrollTo({ top: 0, behavior });
            }

            history.replaceState(null, '', `#${id}`);
        });
    });

    if (topNav) {
        topNav.addEventListener('pointerover', (event) => {
            const link = event.target.closest('[data-section-link]');

            if (link && event.pointerType === 'mouse') {
                hoveredLink = link;
                placeIndicator();
            }
        });

        topNav.addEventListener('pointerleave', () => {
            hoveredLink = null;
            placeIndicator();
        });
    }

    window.addEventListener('scrollend', () => {
        lockedUntil = 0;
        requestUpdate();
    });
    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', () => {
        placeIndicator();
        requestUpdate();
    }, { passive: true });
    document.fonts?.ready.then(placeIndicator);

    /* Dibuka dari tautan hash (mis. dari halaman dokumen hukum): tempatkan section dengan tepat. */
    const hashTarget = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;

    if (hashTarget && sectionIds.includes(hashTarget.id)) {
        const settle = () => scrollToSection(hashTarget, 'auto');
        window.addEventListener('load', () => window.requestAnimationFrame(settle), { once: true });
        document.fonts?.ready.then(settle);
    }

    activeId = '';
    update();
}
