import '../css/legal.css';

/**
 * Halaman Syarat & Ketentuan dan Kebijakan Privasi: satu layar, dokumen digulir di panel.
 *
 * - Scrollbar kustom: rel dengan titik per bagian (sorot = judul, klik = lompat),
 *   thumb bernomor yang bisa diseret, dan gelembung judul bagian saat digulir/diseret.
 * - Progres baca: garis di topbar, cincin persen, kartu "Sedang dibaca", status per bagian.
 * - Daftar isi (dialog): bisa dicari, menandai bagian yang sudah terbaca. Pintasan: tombol D.
 * - Roda mouse di mana pun pada layar menggulir dokumen, karena halaman tidak bisa digulir.
 */
const scroller = document.querySelector('[data-legal-scroll]');

if (scroller) {
    const panel = scroller.closest('.legal-panel');
    const topbar = document.querySelector('[data-legal-topbar]');
    const rail = document.querySelector('[data-legal-rail]');
    const track = document.querySelector('[data-legal-track]');
    const thumb = document.querySelector('[data-legal-thumb]');
    const thumbIndex = document.querySelector('[data-legal-thumb-index]');
    const bubbleIndex = document.querySelector('[data-legal-bubble-index]');
    const bubbleTitle = document.querySelector('[data-legal-bubble-title]');
    const now = document.querySelector('[data-legal-now]');
    const nowTitle = document.querySelector('[data-legal-now-title]');
    const nowIndex = document.querySelector('[data-legal-now-index]');
    const percent = document.querySelector('[data-legal-percent]');
    const dockIndex = document.querySelector('[data-legal-dock-index]');
    const end = scroller.querySelector('.legal-end');
    const toc = document.querySelector('[data-legal-toc]');
    const tocSearch = document.querySelector('[data-legal-toc-search]');
    const tocEmpty = document.querySelector('[data-legal-toc-empty]');
    const tocLinks = [...document.querySelectorAll('[data-legal-toc-link]')];
    const readCount = document.querySelector('[data-legal-read-count]');
    const sections = [...scroller.querySelectorAll('.legal-article section[id]')];
    const titles = sections.map((section) => section.querySelector('h2')?.textContent.trim() ?? section.id);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pad = (value) => String(value).padStart(2, '0');

    const readSections = new Set();
    let currentIndex = -1;
    let frame = 0;
    let scrollingTimer = 0;
    let ticks = [];
    let dragOffset = 0;
    let isDragging = false;
    let hasReachedEnd = false;

    const maxScroll = () => Math.max(scroller.scrollHeight - scroller.clientHeight, 1);

    /** Posisi gulir agar judul bagian berada sedikit di bawah tepi atas panel. */
    const targetOf = (section) => Math.max(0, Math.min(section.offsetTop - 24, maxScroll()));

    const scrollToSection = (section, behavior = reducedMotion.matches ? 'auto' : 'smooth') => {
        if (section) {
            scroller.scrollTo({ top: targetOf(section), behavior });
        }
    };

    /* ---------- Rel kustom ---------- */

    const geometry = () => {
        const trackHeight = track.clientHeight;
        const thumbHeight = Math.max(44, Math.min(trackHeight, trackHeight * (scroller.clientHeight / scroller.scrollHeight)));

        return { trackHeight, thumbHeight, travel: Math.max(trackHeight - thumbHeight, 1) };
    };

    /** Titik bagian diletakkan di tempat tengah thumb berada saat bagian itu dibaca. */
    const layoutTicks = () => {
        const { thumbHeight, travel } = geometry();

        ticks.forEach((tick, index) => {
            const ratio = targetOf(sections[index]) / maxScroll();
            tick.style.setProperty('--tick-y', `${(thumbHeight / 2) + (ratio * travel)}px`);
        });
    };

    const buildTicks = () => {
        ticks = sections.map((section, index) => {
            const tick = document.createElement('button');
            tick.type = 'button';
            tick.tabIndex = -1;
            tick.className = 'legal-tick';
            tick.innerHTML = `<span class="legal-tick-tip"><b>${pad(index + 1)}</b>${titles[index]}</span>`;
            tick.addEventListener('click', (event) => {
                event.stopPropagation();
                scrollToSection(section);
            });
            track.append(tick);

            return tick;
        });
        layoutTicks();
    };

    /* ---------- Sinkronisasi ---------- */

    const setCurrent = (index) => {
        if (index === currentIndex) {
            return;
        }

        currentIndex = index;
        const label = pad(index + 1);

        sections.forEach((section, sectionIndex) => section.classList.toggle('is-current', sectionIndex === index));
        ticks.forEach((tick, tickIndex) => tick.classList.toggle('is-current', tickIndex === index));
        tocLinks.forEach((link, linkIndex) => link.classList.toggle('is-current', linkIndex === index));

        if (nowTitle) {
            nowTitle.textContent = titles[index];
            nowTitle.classList.remove('is-changing');
            void nowTitle.offsetWidth;
            nowTitle.classList.add('is-changing');
        }

        [nowIndex, thumbIndex, bubbleIndex, dockIndex].forEach((element) => {
            if (element) {
                element.textContent = label;
            }
        });

        if (bubbleTitle) {
            bubbleTitle.textContent = titles[index];
        }
    };

    const markRead = (index) => {
        for (let position = 0; position <= index; position += 1) {
            readSections.add(position);
        }

        sections.forEach((section, sectionIndex) => section.classList.toggle('is-read', readSections.has(sectionIndex)));
        ticks.forEach((tick, tickIndex) => tick.classList.toggle('is-read', readSections.has(tickIndex)));
        tocLinks.forEach((link, linkIndex) => link.classList.toggle('is-read', readSections.has(linkIndex) && linkIndex !== currentIndex));

        if (readCount) {
            readCount.textContent = String(readSections.size);
        }

        toc?.style.setProperty('--read-ratio', String(readSections.size / Math.max(sections.length, 1)));
    };

    const update = () => {
        frame = 0;
        const top = scroller.scrollTop;
        const progress = Math.min(1, Math.max(0, top / maxScroll()));
        const { thumbHeight, travel } = geometry();
        const thumbY = progress * travel;

        thumb.style.setProperty('--thumb-h', `${thumbHeight}px`);
        thumb.style.setProperty('--thumb-y', `${thumbY}px`);
        track.style.setProperty('--fill', `${thumbY + (thumbHeight / 2)}px`);
        topbar?.style.setProperty('--progress', progress.toFixed(4));
        now?.style.setProperty('--progress-percent', String(Math.round(progress * 100)));

        if (percent) {
            percent.textContent = `${Math.round(progress * 100)}%`;
        }

        panel?.style.setProperty('--fade-top', top > 8 ? '1' : '0');
        panel?.style.setProperty('--fade-bottom', progress < 0.995 ? '1' : '0');

        /* Bagian aktif: bagian terakhir yang judulnya sudah melewati 35% tinggi panel. */
        const line = top + (scroller.clientHeight * 0.35);
        let index = 0;

        sections.forEach((section, sectionIndex) => {
            if (section.offsetTop <= line) {
                index = sectionIndex;
            }
        });

        if (progress >= 0.995) {
            index = sections.length - 1;
        }

        setCurrent(index);
        markRead(index);

        if (end && progress >= 0.98 && !hasReachedEnd) {
            hasReachedEnd = true;
            end.classList.add('is-reached');
        }
    };

    const requestUpdate = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(update);
        }
    };

    /* Gelembung judul tampil sebentar setiap kali dokumen digulir. */
    scroller.addEventListener('scroll', () => {
        requestUpdate();
        rail.classList.add('is-scrolling');
        window.clearTimeout(scrollingTimer);
        scrollingTimer = window.setTimeout(() => rail.classList.remove('is-scrolling'), 900);
    }, { passive: true });

    /* ---------- Seret thumb & klik rel ---------- */

    const scrollFromPointer = (clientY, behavior = 'auto') => {
        const { travel } = geometry();
        const box = track.getBoundingClientRect();
        const ratio = Math.min(1, Math.max(0, (clientY - box.top - dragOffset) / travel));
        scroller.scrollTo({ top: ratio * maxScroll(), behavior });
    };

    thumb.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        event.stopPropagation();
        isDragging = true;
        dragOffset = event.clientY - thumb.getBoundingClientRect().top;
        thumb.setPointerCapture(event.pointerId);
        rail.classList.add('is-dragging');
    });

    thumb.addEventListener('pointermove', (event) => {
        if (isDragging) {
            scrollFromPointer(event.clientY);
        }
    });

    const endDrag = () => {
        isDragging = false;
        rail.classList.remove('is-dragging');
    };

    thumb.addEventListener('pointerup', endDrag);
    thumb.addEventListener('pointercancel', endDrag);

    track.addEventListener('pointerdown', (event) => {
        if (event.target !== track) {
            return;
        }

        dragOffset = geometry().thumbHeight / 2;
        scrollFromPointer(event.clientY, reducedMotion.matches ? 'auto' : 'smooth');
    });

    /* ---------- Roda mouse di luar panel tetap menggulir dokumen ---------- */

    document.addEventListener('wheel', (event) => {
        const intro = event.target.closest?.('.legal-intro');

        /* Biarkan kolom ringkasan menggulir sendiri bila isinya lebih tinggi dari layar. */
        if (event.ctrlKey || toc?.open || scroller.contains(event.target) || (intro && intro.scrollHeight > intro.clientHeight + 1)) {
            return;
        }

        event.preventDefault();
        scroller.scrollBy({ top: event.deltaY * (event.deltaMode === 1 ? 32 : 1) });
    }, { passive: false });

    /* ---------- Daftar isi ---------- */

    const openToc = () => {
        if (!toc || toc.open) {
            return;
        }

        toc.showModal();
        tocLinks[currentIndex]?.scrollIntoView({ block: 'nearest' });
        tocLinks[currentIndex]?.focus({ preventScroll: true });
    };

    const closeToc = () => toc?.close();

    document.querySelectorAll('[data-legal-toc-open]').forEach((button) => button.addEventListener('click', openToc));
    document.querySelector('[data-legal-toc-close]')?.addEventListener('click', closeToc);

    /* Klik pada latar (di luar kotak dialog) menutup daftar isi. */
    toc?.addEventListener('click', (event) => {
        if (event.target === toc) {
            closeToc();
        }
    });

    toc?.addEventListener('close', () => {
        if (tocSearch) {
            tocSearch.value = '';
            tocSearch.dispatchEvent(new Event('input'));
        }

        scroller.focus({ preventScroll: true });
    });

    tocLinks.forEach((link, index) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            closeToc();
            scrollToSection(sections[index]);
            history.replaceState(null, '', `#${sections[index].id}`);
        });
    });

    tocSearch?.addEventListener('input', () => {
        const query = tocSearch.value.trim().toLowerCase();
        let visible = 0;

        tocLinks.forEach((link, index) => {
            const isMatch = !query || titles[index].toLowerCase().includes(query);
            link.parentElement.hidden = !isMatch;
            visible += isMatch ? 1 : 0;
        });

        if (tocEmpty) {
            tocEmpty.hidden = visible > 0;
        }
    });

    /* ---------- Pintasan & tautan internal ---------- */

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest?.('input, textarea, [contenteditable="true"]');

        if (typing || event.metaKey || event.ctrlKey || event.altKey || toc?.open) {
            return;
        }

        if (event.key === 'd' || event.key === 'D') {
            event.preventDefault();
            openToc();
        }
    });

    /* Tautan ke bagian lain di dokumen yang sama digulir di dalam panel. */
    scroller.addEventListener('click', (event) => {
        const link = event.target.closest('a[href^="#"]');
        const section = link && document.getElementById(link.getAttribute('href').slice(1));

        if (section && scroller.contains(section)) {
            event.preventDefault();
            scrollToSection(section);
        }
    });

    document.querySelector('[data-legal-print]')?.addEventListener('click', () => window.print());

    /* ---------- Animasi masuk bagian ---------- */

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        sections.forEach((section) => section.classList.add('is-pending'));

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('is-pending');
                    observer.unobserve(entry.target);
                }
            });
        }, { root: scroller, rootMargin: '0px 0px -12% 0px', threshold: 0.05 });

        sections.forEach((section) => observer.observe(section));
    }

    /* ---------- Mulai ---------- */

    buildTicks();

    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            layoutTicks();
            requestUpdate();
        }).observe(scroller);
    }

    document.fonts?.ready.then(() => {
        layoutTicks();
        requestUpdate();
    });

    const initial = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;

    if (initial && scroller.contains(initial)) {
        initial.classList.remove('is-pending');
        scrollToSection(initial, 'auto');
    }

    update();
    scroller.focus({ preventScroll: true });
}
