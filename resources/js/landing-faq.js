import '../css/landing-faq.css';
import { observeEnterExit, splitWords } from './landing-reveal.js';

/**
 * Section "Pertanyaan umum": judul per kata, kartu bantuan, lalu
 * pertanyaan masuk bergantian saat section terlihat.
 * Buka/tutup jawaban sepenuhnya ditangani <details> dan CSS.
 */
const setDelay = (element, seconds) => element?.style.setProperty('--enter-delay', `${seconds.toFixed(2)}s`);

const section = document.querySelector('[data-faq]');

if (section) {
    const heading = section.querySelector('.faq-intro h2');
    const words = heading ? splitWords(heading, 'faq-heading-word') : [];

    setDelay(section.querySelector('.faq-intro > .landing-eyebrow'), 0.05);
    words.forEach((word, index) => setDelay(word.firstElementChild, 0.12 + (index * 0.05)));

    const afterHeading = 0.12 + (words.length * 0.05);
    setDelay(section.querySelector('.faq-intro > p'), afterHeading);
    setDelay(section.querySelector('.faq-help'), afterHeading + 0.1);
    section.querySelectorAll('.faq-item').forEach((item, index) => setDelay(item, 0.2 + (index * 0.08)));

    observeEnterExit(section, { threshold: 0.12 });
}
