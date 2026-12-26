import '../css/landing-nav.css';
import '../css/portal-nav.css';
import { createNavIndicator } from './nav-indicator.js';

/**
 * Navigasi portal setelah login. Memakai kapsul, pill, garis progres, dan dock yang sama dengan
 * landing page; bedanya menu di sini berpindah halaman, jadi menu aktif ditentukan server.
 */
const topbar = document.querySelector('.portal-topbar');
const nav = document.querySelector('[data-portal-nav]');
const dock = document.querySelector('[data-portal-dock]');

if (nav) {
    const indicator = nav.querySelector('.guest-nav-indicator');
    const placeIndicator = createNavIndicator(nav, '.nav-link', () => nav.querySelector('.is-active'));

    /* Penempatan pertama tanpa animasi agar pill tidak meluncur setiap pindah halaman. */
    indicator.style.transition = 'none';
    placeIndicator();
    indicator.getBoundingClientRect();
    indicator.style.transition = '';
}

let lastY = window.scrollY;
let frame = 0;

const update = () => {
    frame = 0;
    const y = window.scrollY;
    const scrollable = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);

    topbar?.classList.toggle('is-scrolled', y > 8);
    topbar?.style.setProperty('--read-progress', Math.min(1, y / scrollable).toFixed(4));

    /* Dock menepi saat membaca ke bawah dan kembali saat menggulir ke atas atau tiba di dasar halaman. */
    if (y < 160 || y >= scrollable - 4 || y < lastY - 6 || dock?.contains(document.activeElement)) {
        dock?.classList.remove('is-hidden');
    } else if (y > lastY + 6) {
        dock?.classList.add('is-hidden');
    }

    lastY = y;
};

const requestUpdate = () => {
    if (!frame) {
        frame = window.requestAnimationFrame(update);
    }
};

window.addEventListener('scroll', requestUpdate, { passive: true });
window.addEventListener('resize', requestUpdate, { passive: true });
update();
