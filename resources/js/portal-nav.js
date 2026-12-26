import '../css/landing-nav.css';
import '../css/portal-nav.css';
import { createNavIndicator } from './nav-indicator.js';

/**
 * Navigasi portal setelah login. Memakai kapsul, pill, dan dock yang sama dengan landing page;
 * bedanya menu di sini berpindah halaman, jadi menu aktif ditentukan server.
 */
const topbar = document.querySelector('.portal-topbar');
const nav = document.querySelector('[data-portal-nav]');

if (nav) {
    const indicator = nav.querySelector('.guest-nav-indicator');
    const placeIndicator = createNavIndicator(nav, '.nav-link', () => nav.querySelector('.is-active'));

    /* Penempatan pertama tanpa animasi agar pill tidak meluncur setiap pindah halaman. */
    indicator.style.transition = 'none';
    placeIndicator();
    indicator.getBoundingClientRect();
    indicator.style.transition = '';
}

const syncTopbar = () => topbar?.classList.toggle('is-scrolled', window.scrollY > 8);

window.addEventListener('scroll', syncTopbar, { passive: true });
syncTopbar();
