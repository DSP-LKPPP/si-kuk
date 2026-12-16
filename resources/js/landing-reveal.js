/**
 * Helper animasi teks landing page yang dipakai bersama beberapa section.
 */

/**
 * Memecah teks di dalam elemen (termasuk elemen anak seperti <em>) menjadi
 * pembungkus per kata agar bisa dianimasikan satu per satu.
 *
 * @param {HTMLElement} element
 * @param {string} className kelas untuk pembungkus kata
 * @returns {HTMLElement[]} pembungkus tiap kata, berurutan
 */
export const splitWords = (element, className) => {
    const words = [];

    const splitNode = (node) => {
        [...node.childNodes].forEach((child) => {
            if (child.nodeType === Node.ELEMENT_NODE) {
                if (!(child instanceof SVGElement)) {
                    splitNode(child);
                }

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
                wrapper.className = className;
                inner.textContent = part;
                wrapper.append(inner);
                fragment.append(wrapper);
                words.push(wrapper);
            });

            child.replaceWith(fragment);
        });
    };

    splitNode(element);

    return words;
};

/**
 * Memasang .is-in-view saat section cukup terlihat dan melepasnya saat ditinggalkan.
 * data-exit berisi arah keluar ("up" bila dilewati ke bawah, "down" bila kembali ke atas)
 * sehingga CSS bisa menganimasikan teks keluar searah scroll.
 *
 * Bila gerak dikurangi atau observer tidak tersedia, section langsung ditampilkan.
 *
 * @param {HTMLElement} section
 * @param {{threshold?: number}} [options]
 */
export const observeEnterExit = (section, { threshold = 0.18 } = {}) => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (!('IntersectionObserver' in window) || reducedMotion.matches) {
        section.classList.add('is-in-view');

        return;
    }

    section.classList.add('is-ready');

    new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting && entry.intersectionRatio >= threshold) {
                section.classList.add('is-in-view');

                return;
            }

            section.dataset.exit = entry.boundingClientRect.top < 0 ? 'up' : 'down';
            section.classList.remove('is-in-view');
        });
    }, { threshold: [0, threshold] }).observe(section);

    /* Lompatan scroll bisa melewati section tanpa memicu observer; perbarui arah keluarnya. */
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
};
