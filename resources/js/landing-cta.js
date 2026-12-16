import '../css/landing-cta.css';
import { observeEnterExit, splitWords } from './landing-reveal.js';

/**
 * Kartu "Mulai saat Anda siap" dan footer: masuk bertahap saat terlihat,
 * keluar lembut searah scroll, serta cahaya yang mengikuti kursor pada kartu.
 */
const setDelay = (element, seconds) => element?.style.setProperty('--enter-delay', `${seconds.toFixed(2)}s`);

const cta = document.querySelector('[data-cta]');

if (cta) {
    const copy = cta.querySelector('.cta-copy');
    const heading = copy?.querySelector('h2');
    const words = heading ? splitWords(heading, 'cta-word') : [];
    const buttons = [...cta.querySelectorAll('.cta-actions .landing-btn')];
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

    setDelay(copy?.querySelector('.landing-eyebrow'), 0.25);
    words.forEach((word, index) => setDelay(word.firstElementChild, 0.35 + (index * 0.06)));

    const afterHeading = 0.35 + (words.length * 0.06);
    setDelay(copy?.querySelector(':scope > p'), afterHeading + 0.05);
    buttons.forEach((button, index) => setDelay(button, afterHeading + 0.15 + (index * 0.1)));
    cta.style.setProperty('--underline-delay', `${(afterHeading + 0.05).toFixed(2)}s`);
    cta.style.setProperty('--shine-delay', `${(afterHeading + 0.6).toFixed(2)}s`);

    observeEnterExit(cta, { threshold: 0.3 });

    cta.addEventListener('pointermove', (event) => {
        if (!finePointer.matches) {
            return;
        }

        const box = cta.getBoundingClientRect();
        cta.style.setProperty('--spot-x', `${(((event.clientX - box.left) / box.width) * 100).toFixed(1)}%`);
        cta.style.setProperty('--spot-y', `${(((event.clientY - box.top) / box.height) * 100).toFixed(1)}%`);
    });
}

const footer = document.querySelector('[data-footer]');

if (footer) {
    footer.querySelectorAll('.footer-reveal').forEach((element, index) => setDelay(element, index * 0.08));
    setDelay(footer.querySelector('.footer-watermark'), 0.35);
    observeEnterExit(footer, { threshold: 0.15 });
}
