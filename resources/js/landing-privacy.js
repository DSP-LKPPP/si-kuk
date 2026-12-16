import '../css/landing-privacy.css';

/**
 * Section "Kepercayaan lebih dulu".
 *
 * Tiga poin privasi bisa dipilih; visual perisai menampilkan adegan yang sesuai.
 * Saat terlihat, adegan berganti otomatis. Begitu pengunjung memilih poin sendiri,
 * putar otomatis berhenti agar poin yang sedang dibaca tidak berganti.
 */
const section = document.querySelector('[data-privacy]');

if (section) {
    const visual = section.querySelector('[data-privacy-visual]');
    const pointsContainer = section.querySelector('[data-privacy-points]');
    const points = [...section.querySelectorAll('[data-privacy-point]')];
    const label = section.querySelector('[data-privacy-label]');
    const counter = section.querySelector('[data-privacy-count]');
    const pulse = section.querySelector('[data-privacy-pulse]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const counterTarget = Number.parseInt(counter?.textContent ?? '0', 10) || 0;

    let activeIndex = 0;
    let isAutoplayEnabled = !reducedMotion.matches;
    let isInView = false;
    let isHovering = false;
    let hasFocusInside = false;
    let autoplayTimer = 0;
    let labelTimer = 0;
    let counterFrame = 0;

    /**
     * Durasi dari CSS dalam milidetik; browser bisa menormalkan "6500ms" menjadi "6.5s".
     */
    const readDuration = (property, fallback) => {
        const match = getComputedStyle(section).getPropertyValue(property).trim().match(/^(-?[\d.]+)(ms|s)$/i);

        if (!match) {
            return fallback;
        }

        const value = Number.parseFloat(match[1]) * (match[2].toLowerCase() === 's' ? 1000 : 1);

        return value > 0 ? value : fallback;
    };

    const countUp = () => {
        window.cancelAnimationFrame(counterFrame);

        if (!counter) {
            return;
        }

        if (reducedMotion.matches) {
            counter.textContent = String(counterTarget);

            return;
        }

        const startedAt = performance.now();
        const duration = 1300;
        const step = (now) => {
            const progress = Math.min(1, (now - startedAt) / duration);
            const eased = 1 - ((1 - progress) ** 3);
            counter.textContent = String(Math.round(counterTarget * eased));

            if (progress < 1) {
                counterFrame = window.requestAnimationFrame(step);
            }
        };

        counter.textContent = '0';
        counterFrame = window.requestAnimationFrame(step);
    };

    const replay = (element, className) => {
        if (!element || reducedMotion.matches) {
            return;
        }

        element.classList.remove(className);
        void element.offsetWidth;
        element.classList.add(className);
    };

    const render = () => {
        visual.dataset.scene = String(activeIndex);

        points.forEach((point, index) => {
            const isActive = index === activeIndex;
            point.classList.toggle('is-active', isActive);
            point.setAttribute('aria-pressed', String(isActive));
        });

        const nextLabel = points[activeIndex].dataset.label ?? '';
        window.clearTimeout(labelTimer);
        label.classList.add('is-changing');
        labelTimer = window.setTimeout(() => {
            label.textContent = nextLabel;
            label.classList.remove('is-changing');
        }, reducedMotion.matches ? 0 : 280);

        replay(pulse, 'is-pulsing');

        if (activeIndex === 1) {
            countUp();
        }
    };

    const canAutoplay = () => isAutoplayEnabled
        && isInView
        && !isHovering
        && !hasFocusInside
        && !document.hidden
        && !reducedMotion.matches;

    const scheduleAutoplay = () => {
        window.clearTimeout(autoplayTimer);
        section.classList.remove('is-playing');

        if (!canAutoplay()) {
            return;
        }

        void section.offsetWidth;
        section.classList.add('is-playing');
        autoplayTimer = window.setTimeout(() => {
            activeIndex = (activeIndex + 1) % points.length;
            render();
            scheduleAutoplay();
        }, readDuration('--privacy-delay', 6500));
    };

    points.forEach((point, index) => {
        point.addEventListener('click', () => {
            isAutoplayEnabled = false;

            if (index !== activeIndex) {
                activeIndex = index;
                render();
            }

            scheduleAutoplay();
        });
    });

    pointsContainer.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
            isHovering = true;
            scheduleAutoplay();
        }
    });

    pointsContainer.addEventListener('pointerleave', () => {
        isHovering = false;
        scheduleAutoplay();
    });

    section.addEventListener('focusin', (event) => {
        hasFocusInside = event.target.matches(':focus-visible');
        scheduleAutoplay();
    });

    section.addEventListener('focusout', (event) => {
        if (!section.contains(event.relatedTarget)) {
            hasFocusInside = false;
            scheduleAutoplay();
        }
    });

    document.addEventListener('visibilitychange', scheduleAutoplay);

    reducedMotion.addEventListener('change', () => {
        isAutoplayEnabled = !reducedMotion.matches;
        scheduleAutoplay();
    });

    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                isInView = entry.isIntersecting;
                scheduleAutoplay();
            });
        }, { threshold: 0.45 }).observe(visual);
    }

    /* ---------- Teks masuk & keluar ---------- */

    /**
     * Memecah judul menjadi kata (termasuk di dalam <em>) agar bisa naik satu per satu.
     *
     * @returns {HTMLElement[]} pembungkus tiap kata, berurutan
     */
    const splitHeadingWords = (heading) => {
        const words = [];
        const splitNode = (node) => {
            [...node.childNodes].forEach((child) => {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    splitNode(child);

                    return;
                }

                if (child.nodeType !== Node.TEXT_NODE || !child.textContent.trim()) {
                    return;
                }

                const fragment = document.createDocumentFragment();

                child.textContent.split(/(\s+)/).forEach((part) => {
                    if (!part) {
                        return;
                    }

                    if (/^\s+$/.test(part)) {
                        fragment.append(document.createTextNode(part));

                        return;
                    }

                    const wrapper = document.createElement('span');
                    const inner = document.createElement('span');
                    wrapper.className = 'privacy-heading-word';
                    inner.textContent = part;
                    wrapper.append(inner);
                    fragment.append(wrapper);
                    words.push(wrapper);
                });

                child.replaceWith(fragment);
            });
        };

        splitNode(heading);

        return words;
    };

    const copy = section.querySelector('.privacy-copy');
    const eyebrow = copy?.querySelector('.landing-eyebrow');
    const heading = copy?.querySelector('h2');
    const paragraphs = copy ? [...copy.querySelectorAll(':scope > p')] : [];
    const headingWords = heading ? splitHeadingWords(heading) : [];
    const setDelay = (element, seconds) => element?.style.setProperty('--enter-delay', `${seconds.toFixed(2)}s`);

    setDelay(eyebrow, 0);
    headingWords.forEach((word, index) => setDelay(word.firstElementChild, 0.08 + (index * 0.045)));

    const afterHeading = 0.08 + (headingWords.length * 0.045) + 0.05;
    setDelay(paragraphs[0], afterHeading);
    points.forEach((point, index) => setDelay(point, afterHeading + 0.12 + (index * 0.1)));
    setDelay(paragraphs[1], afterHeading + 0.12 + (points.length * 0.1));
    setDelay(visual, 0.15);

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        section.classList.add('is-ready');

        new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.18) {
                    section.classList.add('is-in-view');

                    return;
                }

                section.dataset.exit = entry.boundingClientRect.top < 0 ? 'up' : 'down';
                section.classList.remove('is-in-view');
            });
        }, { threshold: [0, 0.18] }).observe(section);

        /*
         * Lompatan scroll (tombol ke atas, tautan anchor) bisa melewati section tanpa
         * memicu observer; arah keluar diperbarui agar teks masuk dari sisi yang benar.
         */
        let exitFrame = 0;
        window.addEventListener('scroll', () => {
            if (exitFrame || section.classList.contains('is-in-view')) {
                return;
            }

            exitFrame = window.requestAnimationFrame(() => {
                exitFrame = 0;
                section.dataset.exit = section.getBoundingClientRect().top < 0 ? 'up' : 'down';
            });
        }, { passive: true });
    } else {
        section.classList.add('is-in-view');
    }
}
