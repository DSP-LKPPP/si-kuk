import { createNavIndicator } from './nav-indicator.js';

/**
 * Top navigation halaman masuk, daftar, dan lupa password: pill mengikuti kursor dan
 * kapsul menebal saat di-scroll, sama seperti di landing page.
 */
const topbar = document.querySelector('.auth-topbar');

if (topbar) {
    const updateScrolled = () => topbar.classList.toggle('is-scrolled', window.scrollY > 8);

    createNavIndicator(topbar.querySelector('.guest-nav'), '.nav-link', () => null);
    window.addEventListener('scroll', updateScrolled, { passive: true });
    updateScrolled();
}
