/**
 * Snap lembut antar-section landing page (desktop).
 *
 * Setelah pengunjung berhenti menggulir, bila awal sebuah section sudah dekat
 * (maks. 18% tinggi layar) dan searah dengan arah gulir, halaman meluncur halus
 * ke awal section itu sehingga terasa seperti berpindah slide, tanpa membajak scroll:
 * menggulir bebas tetap berjalan normal, dan snap hanya terjadi saat gulir berhenti.
 *
 * Tidak aktif pada: layar <= 1024px, prefers-reduced-motion, area hero (punya snap
 * sendiri di landing-hero.js), gulir dari program (tautan menu), atau saat mengetik.
 */
import { anchorTopOf } from './landing-anchor.js';

const page = document.querySelector('.landing-page');
const hero = document.querySelector('[data-hero-laptop-stage]');

if (page) {
    const desktop = window.matchMedia('(min-width: 1025px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    /* Strip pendek .landing-proof tidak berdiri sendiri: ia menjadi awal section "Cara kerja". */
    const sections = [...page.querySelectorAll(':scope > section')]
        .filter((section) => section !== hero && !section.classList.contains('landing-proof'));
    const threshold = 0.18;

    let lastY = window.scrollY;
    let direction = 0;
    let lastUserInput = 0;
    let isSnapping = false;
    let idleTimer = 0;

    /* Hanya gulir yang dipicu langsung oleh pengunjung yang boleh memicu snap. */
    const markUserInput = () => {
        lastUserInput = performance.now();
        isSnapping = false;
    };

    window.addEventListener('wheel', markUserInput, { passive: true });
    /* Klik tautan/tombol (mis. menu navigasi) tidak dihitung: tujuannya sudah tepat. */
    window.addEventListener('pointerdown', (event) => {
        if (!event.target.closest?.('a, button, summary, label')) {
            markUserInput();
        }
    }, { passive: true });
    window.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp', 'PageDown', 'PageUp', ' ', 'Spacebar'].includes(event.key)) {
            markUserInput();
        }
    });

    const snap = () => {
        if (isSnapping) {
            isSnapping = false;

            return;
        }

        if (!desktop.matches || reducedMotion.matches || performance.now() - lastUserInput > 1200) {
            return;
        }

        if (document.activeElement?.closest('input, textarea, select, [contenteditable="true"]')) {
            return;
        }

        const y = window.scrollY;

        /* Area hero ditangani landing-hero.js. */
        if (hero && y < hero.offsetTop + hero.offsetHeight - window.innerHeight * 0.5) {
            return;
        }

        const range = window.innerHeight * threshold;
        let target = null;

        sections.forEach((section) => {
            const sectionTop = anchorTopOf(section);
            const distance = sectionTop - y;

            /* Searah gulir: ke bawah hanya ke section di depan, ke atas hanya ke belakang. */
            const isAhead = direction >= 0 ? distance > 2 && distance <= range : distance < -2 && distance >= -range;

            if (isAhead && (target === null || Math.abs(distance) < Math.abs(target - y))) {
                target = sectionTop;
            }
        });

        /* Jangan melewati bagian bawah halaman. */
        const maxY = document.documentElement.scrollHeight - window.innerHeight;

        if (target !== null && target <= maxY) {
            isSnapping = true;
            window.scrollTo({ top: Math.round(target), behavior: 'smooth' });
        }
    };

    window.addEventListener('scroll', () => {
        const y = window.scrollY;

        if (Math.abs(y - lastY) > 1) {
            direction = Math.sign(y - lastY);
        }

        lastY = y;

        if (!('onscrollend' in window)) {
            window.clearTimeout(idleTimer);
            idleTimer = window.setTimeout(snap, 160);
        }
    }, { passive: true });

    window.addEventListener('scrollend', snap);
}
