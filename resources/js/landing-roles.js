import '../css/landing-roles.css';
import { observeEnterExit, splitWords } from './landing-reveal.js';

/**
 * Section "Satu platform, lima peran".
 *
 * Tab lima jenis pengisi kuesioner (Peserta, Pengawas, Penyelenggara, Asesor, Tim Layanan)
 * memakai pola tablist (panah, Home, End). Di sampingnya, laptop tiruan memutar demo
 * ala video tutorial:
 *
 *   1. Launchpad terbuka → kursor mengklik "Portal KUK" → jendela peramban terbuka.
 *   2. Untuk setiap peran: kursor mengklik tab → halaman info peran berganti
 *      (URL diketik, garis muat berjalan) → kursor menyorot aspek yang dinilai
 *      satu per satu seolah sedang membaca.
 *
 * Halaman di dalam peramban adalah panel tab yang sesungguhnya (dibaca pembaca layar).
 *
 * Desktop memakai panah mouse yang meluncur. Di tablet/ponsel perangkatnya berganti
 * (bingkai ala iPad/iPhone, lewat CSS) dan kursor menjadi sentuhan jari: muncul,
 * mengetuk, lalu terangkat.
 * Demo dijeda saat laptop tidak terlihat, tab browser tersembunyi, fokus keyboard
 * berada di dalam section, atau mouse sungguhan sedang digerakkan di atasnya;
 * demo berhenti permanen begitu pengunjung memilih peran sendiri.
 */
const setDelay = (element, seconds) => element?.style.setProperty('--enter-delay', `${seconds.toFixed(2)}s`);

const section = document.querySelector('[data-roles]');

if (section) {
    const body = section.querySelector('[data-roles-body]');
    const switcher = section.querySelector('[data-roles-switch]');
    const indicator = switcher?.querySelector('.roles-switch-indicator');
    const tabs = [...section.querySelectorAll('[data-roles-tab]')];
    const panels = [...section.querySelectorAll('[data-roles-panel]')];
    const heading = section.querySelector('.roles-head h2');
    const device = section.querySelector('[data-roles-device]');
    const screen = section.querySelector('[data-mac-screen]');
    const pages = panels;
    const urlText = section.querySelector('[data-mac-url]');
    const address = urlText?.closest('.mac-address');
    const loading = section.querySelector('[data-mac-loading]');
    const portalApp = section.querySelector('[data-mac-portal-app]');
    const clock = section.querySelector('[data-mac-clock]');
    const deviceTime = section.querySelector('[data-dev-time]');
    const cursor = section.querySelector('[data-roles-cursor]');
    const roleKeys = tabs.map((tab) => tab.id.replace('roles-tab-', ''));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const verticalLayout = window.matchMedia('(min-width: 981px)');
    const CANCELLED = Symbol('cancelled');

    let activeIndex = 0;
    let isAutoplayEnabled = !reducedMotion.matches;
    let isInView = false;
    let hasFocusInside = false;
    let pointerActiveUntil = 0;
    let runToken = 0;
    let leavingTimer = 0;
    let typingTimer = 0;

    const useCursor = () => Boolean(cursor) && !reducedMotion.matches;
    const isTouchMode = () => !verticalLayout.matches;
    const isPaused = () => !isInView || hasFocusInside || document.hidden || performance.now() < pointerActiveUntil;

    /* ---------- Waktu yang bisa dijeda ---------- */

    /**
     * Menunggu `ms` milidetik waktu "berjalan"; selama jeda waktu tidak dihitung.
     * Ditolak dengan CANCELLED bila demo dihentikan.
     */
    const sleep = (ms) => new Promise((resolve, reject) => {
        const token = runToken;
        let remaining = ms;
        let last = performance.now();

        const tick = (now) => {
            if (token !== runToken) {
                reject(CANCELLED);

                return;
            }

            const paused = isPaused();
            section.classList.toggle('is-paused', paused);

            if (!paused) {
                remaining -= now - last;
            }

            last = now;

            if (remaining <= 0) {
                resolve();
            } else {
                window.requestAnimationFrame(tick);
            }
        };

        window.requestAnimationFrame(tick);
    });

    /* ---------- Pengalih tab ---------- */

    const moveIndicator = () => {
        const tab = tabs[activeIndex];

        if (!switcher || !indicator || !tab) {
            return;
        }

        switcher.setAttribute('aria-orientation', verticalLayout.matches ? 'vertical' : 'horizontal');
        switcher.style.setProperty('--indicator-x', `${tab.offsetLeft}px`);
        switcher.style.setProperty('--indicator-y', `${tab.offsetTop}px`);
        switcher.style.setProperty('--indicator-width', `${tab.offsetWidth}px`);
        switcher.style.setProperty('--indicator-height', `${tab.offsetHeight}px`);
        switcher.classList.add('is-measured');
    };

    /** Menandai tepi yang masih menyimpan tab tersembunyi, agar hanya sisi itu yang memudar. */
    const syncScrollEdge = () => {
        if (switcher) {
            switcher.classList.toggle('is-scrolled-start', switcher.scrollLeft > 2);
            switcher.classList.toggle('is-scrolled-end', switcher.scrollLeft + switcher.clientWidth >= switcher.scrollWidth - 2);
        }
    };

    /** Di layar sempit, geser baris tab (bukan halaman) agar tab aktif terlihat. */
    const revealActiveTab = () => {
        const tab = tabs[activeIndex];

        if (!switcher || !tab || switcher.scrollWidth <= switcher.clientWidth) {
            return;
        }

        const target = tab.offsetLeft - ((switcher.clientWidth - tab.offsetWidth) / 2);
        switcher.scrollTo({ left: Math.max(0, target), behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    };

    const replayClass = (element, className) => {
        if (!element) {
            return;
        }

        element.classList.remove(className);
        void element.offsetWidth;
        element.classList.add(className);
    };

    const restartProgress = () => {
        const progress = tabs[activeIndex]?.querySelector('.roles-tab-progress');

        if (!progress) {
            return;
        }

        progress.style.animation = 'none';
        void progress.offsetWidth;
        progress.style.animation = '';
    };

    /* ---------- Layar laptop ---------- */

    /** Mengetik ulang alamat halaman di address bar. */
    const typeUrl = (index) => {
        if (!urlText) {
            return;
        }

        const host = urlText.dataset.host ?? '';
        const full = `${host}/kuesioner/${roleKeys[index]}`;
        window.clearInterval(typingTimer);

        if (reducedMotion.matches) {
            urlText.textContent = full;

            return;
        }

        let length = host.length + 1;
        address?.classList.add('is-typing');
        typingTimer = window.setInterval(() => {
            length += 1;
            urlText.textContent = full.slice(0, length);

            if (length >= full.length) {
                window.clearInterval(typingTimer);
                window.setTimeout(() => address?.classList.remove('is-typing'), 500);
            }
        }, 28);
    };

    /** Menyorot satu aspek (atau tidak ada bila null) pada halaman peran. */
    const focusAspect = (page, aspect) => {
        page?.querySelectorAll('[data-mac-aspect]').forEach((item) => item.classList.toggle('is-focused', item === aspect));
    };

    const openWindow = () => {
        if (!device?.classList.contains('is-launchpad')) {
            return;
        }

        device.classList.remove('is-launchpad');
        const dockPortal = device.querySelector('[data-dock-app="portal"]');
        dockPortal?.classList.add('is-running');
        replayClass(dockPortal, 'is-bouncing');
    };

    /** Jam sungguhan di menu bar laptop dan status bar tablet/ponsel. */
    const updateClock = () => {
        const now = new Date();
        const date = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }).format(now);
        const time = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(now);

        if (clock) {
            clock.textContent = `${date} ${time}`;
        }

        if (deviceTime) {
            deviceTime.textContent = time;
        }
    };

    /* ---------- Aktivasi peran ---------- */

    /**
     * @param {number} index
     * @param {{focus?: boolean, direction?: 'next'|'prev'}} [options]
     */
    const activate = (index, { focus = false, direction } = {}) => {
        const previousIndex = activeIndex;
        activeIndex = (index + tabs.length) % tabs.length;
        const changed = previousIndex !== activeIndex;

        if (changed && body) {
            body.dataset.direction = direction ?? (activeIndex > previousIndex ? 'next' : 'prev');
            panels.forEach((panel) => panel.classList.remove('is-leaving'));
            panels[previousIndex]?.classList.add('is-leaving');
            window.clearTimeout(leavingTimer);
            leavingTimer = window.setTimeout(() => {
                panels[previousIndex]?.classList.remove('is-leaving');
                focusAspect(panels[previousIndex], null);
            }, 700);
        }

        tabs.forEach((tab, tabIndex) => {
            const isActive = tabIndex === activeIndex;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', String(isActive));
            tab.tabIndex = isActive ? 0 : -1;
        });

        panels.forEach((panel, panelIndex) => {
            const isActive = panelIndex === activeIndex;
            panel.classList.toggle('is-active', isActive);
            panel.toggleAttribute('inert', !isActive);

            if (isActive) {
                panel.removeAttribute('aria-hidden');
            } else {
                panel.setAttribute('aria-hidden', 'true');
            }
        });

        if (changed) {
            focusAspect(pages[activeIndex], null);
            replayClass(loading, 'is-running');
            typeUrl(activeIndex);
        }

        moveIndicator();
        revealActiveTab();
        restartProgress();

        if (focus) {
            tabs[activeIndex].focus({ preventScroll: true });
        }
    };

    /* ---------- Kursor demo ---------- */

    /** Titik di dalam elemen, relatif terhadap .roles-body (tempat kursor berada). */
    const pointOf = (element, { x = 0.5, y = 0.5 } = {}) => {
        const box = element.getBoundingClientRect();
        const origin = body.getBoundingClientRect();

        return {
            x: box.left - origin.left + (box.width * x),
            y: box.top - origin.top + (box.height * y),
        };
    };

    const placeCursor = (point, duration) => {
        cursor.style.setProperty('--cursor-move', `${duration}ms`);
        cursor.style.setProperty('--cursor-x', `${point.x.toFixed(1)}px`);
        cursor.style.setProperty('--cursor-y', `${point.y.toFixed(1)}px`);
    };

    const showCursor = (visible) => cursor?.classList.toggle('is-visible', visible);

    /**
     * Mouse: meluncur ke elemen. Sentuhan: jari "mendarat" langsung di elemen
     * (tanpa meluncur), karena jari diangkat di antara dua ketukan.
     */
    const moveCursor = async (element, { duration = 900, x, y } = {}) => {
        if (!cursor || !element) {
            return;
        }

        cursor.classList.toggle('is-touch', isTouchMode());

        if (isTouchMode()) {
            showCursor(false);
            await sleep(200);
            placeCursor(pointOf(element, { x, y }), 0);
            await sleep(40);
            showCursor(true);
            await sleep(260);

            return;
        }

        placeCursor(pointOf(element, { x, y }), duration);
        await sleep(duration);
    };

    const click = async (element, pressedClass = 'is-pressed') => {
        replayClass(cursor, 'is-clicking');
        element?.classList.add(pressedClass);
        await sleep(isTouchMode() ? 220 : 180);
        element?.classList.remove(pressedClass);
        await sleep(120);
        cursor?.classList.remove('is-clicking');

        /* Jari terangkat setelah mengetuk. */
        if (isTouchMode()) {
            await sleep(180);
            showCursor(false);
        }
    };

    /* ---------- Sutradara demo ---------- */

    const playIntro = async () => {
        device?.classList.add('is-launchpad');
        await sleep(700);

        if (useCursor() && portalApp && screen) {
            cursor.classList.toggle('is-touch', isTouchMode());

            if (!isTouchMode()) {
                placeCursor(pointOf(screen, { x: 0.74, y: 0.84 }), 0);
                showCursor(true);
                await sleep(250);
            }

            await moveCursor(portalApp.querySelector('.mac-app-icon'), { duration: 1000 });
            await click(portalApp);
        } else {
            await sleep(700);
        }

        openWindow();
        await sleep(900);
    };

    const playRole = async (index, { isFirst = false } = {}) => {
        const cursorMode = useCursor();
        const pointerReads = cursorMode && !isTouchMode();

        if (cursorMode) {
            await moveCursor(tabs[index], { duration: 950, x: isTouchMode() ? 0.5 : 0.35 });
            showCursor(true);
            await click(tabs[index]);
        }

        if (!isFirst) {
            activate(index, { direction: 'next' });
        }

        await sleep(pointerReads ? 1100 : 1300);

        /* "Membaca" aspek yang dinilai satu per satu. */
        const page = pages[index];

        for (const aspect of page?.querySelectorAll('[data-mac-aspect]') ?? []) {
            if (pointerReads) {
                await moveCursor(aspect, { duration: 520, x: 0.7 });
            }

            focusAspect(page, aspect);
            await sleep(pointerReads ? 380 : 650);
        }

        await sleep(pointerReads ? 700 : 900);
        focusAspect(page, null);
    };

    const runDemo = async () => {
        runToken += 1;

        try {
            await playIntro();

            let index = activeIndex;
            let isFirst = true;

            while (isAutoplayEnabled) {
                section.classList.toggle('has-cursor', useCursor());
                await playRole(index, { isFirst });
                isFirst = false;
                index = (index + 1) % tabs.length;
            }
        } catch (error) {
            if (error !== CANCELLED) {
                throw error;
            }
        }
    };

    /** Pengunjung mengambil alih: hentikan demo dan sembunyikan kursor. */
    const stopAutoplay = () => {
        if (!isAutoplayEnabled) {
            return;
        }

        isAutoplayEnabled = false;
        runToken += 1;
        showCursor(false);
        openWindow();
        section.classList.remove('is-autoplay', 'is-paused', 'has-cursor');
    };

    /** Peran dipilih manual oleh pengunjung. */
    const activateManually = (index, options) => {
        stopAutoplay();
        activate(index, options);
    };

    /* ---------- Interaksi pengunjung ---------- */

    tabs.forEach((tab, index) => {
        /* Kursor demo tidak memicu event click; setiap klik di sini berasal dari pengunjung. */
        tab.addEventListener('click', () => activateManually(index));

        tab.addEventListener('keydown', (event) => {
            const keyMap = {
                ArrowRight: index + 1,
                ArrowLeft: index - 1,
                ArrowDown: index + 1,
                ArrowUp: index - 1,
                Home: 0,
                End: tabs.length - 1,
            };

            if (!(event.key in keyMap)) {
                return;
            }

            event.preventDefault();
            activateManually(keyMap[event.key], { focus: true });
        });
    });

    /* Mouse sungguhan yang bergerak di atas section menjeda demo sejenak. */
    section.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'mouse' && (event.movementX !== 0 || event.movementY !== 0)) {
            pointerActiveUntil = performance.now() + 2200;
        }
    });

    section.addEventListener('focusin', (event) => {
        hasFocusInside = event.target.matches(':focus-visible');
    });

    section.addEventListener('focusout', (event) => {
        if (!section.contains(event.relatedTarget)) {
            hasFocusInside = false;
        }
    });

    /* Geser laptop ke kiri/kanan untuk berganti peran (layar sempit). */
    section.querySelectorAll('[data-roles-swipe]').forEach((surface) => {
        let startX = 0;
        let startY = 0;
        let pointerId = null;
        let isHorizontal = false;

        const end = (event) => {
            if (pointerId === null || event.pointerId !== pointerId) {
                return;
            }

            const deltaX = event.clientX - startX;
            pointerId = null;
            body?.classList.remove('is-dragging');
            body?.style.removeProperty('--drag-x');

            if (isHorizontal && Math.abs(deltaX) > 48) {
                activateManually(activeIndex + (deltaX < 0 ? 1 : -1), { direction: deltaX < 0 ? 'next' : 'prev' });
                navigator.vibrate?.(8);
            }
        };

        surface.addEventListener('pointerdown', (event) => {
            if (verticalLayout.matches || event.pointerType === 'mouse') {
                return;
            }

            pointerId = event.pointerId;
            startX = event.clientX;
            startY = event.clientY;
            isHorizontal = false;
        });

        surface.addEventListener('pointermove', (event) => {
            if (pointerId === null || event.pointerId !== pointerId) {
                return;
            }

            const deltaX = event.clientX - startX;
            const deltaY = event.clientY - startY;

            if (!isHorizontal && Math.abs(deltaX) > 10 && Math.abs(deltaX) > Math.abs(deltaY)) {
                isHorizontal = true;
                body?.classList.add('is-dragging');
            }

            if (isHorizontal && !reducedMotion.matches) {
                body?.style.setProperty('--drag-x', `${(deltaX * 0.35).toFixed(1)}px`);
            }
        });

        surface.addEventListener('pointerup', end);
        surface.addEventListener('pointercancel', end);
    });

    /* ---------- Pengukuran & siklus hidup ---------- */

    if ('ResizeObserver' in window) {
        const resizeObserver = new ResizeObserver(moveIndicator);
        tabs.forEach((tab) => resizeObserver.observe(tab));
    }

    switcher?.addEventListener('scroll', syncScrollEdge, { passive: true });
    verticalLayout.addEventListener('change', () => {
        moveIndicator();
        syncScrollEdge();
    });
    window.addEventListener('resize', () => {
        moveIndicator();
        syncScrollEdge();
    }, { passive: true });
    document.fonts?.ready.then(moveIndicator);

    let hasStarted = false;

    new IntersectionObserver(([entry]) => {
        isInView = entry.isIntersecting;
        section.classList.toggle('is-autoplay', isAutoplayEnabled && isInView);

        /* Demo dimulai saat laptop cukup terlihat untuk pertama kali. */
        if (isInView && isAutoplayEnabled && !hasStarted) {
            hasStarted = true;
            section.classList.toggle('has-cursor', useCursor());
            runDemo();
        }
    }, { threshold: 0.4 }).observe(device ?? section);

    /* Urutan masuk: eyebrow, judul per kata, deskripsi, menu, lalu laptop. */
    const words = heading ? splitWords(heading, 'roles-heading-word') : [];
    setDelay(section.querySelector('.roles-head > .landing-eyebrow'), 0.05);
    words.forEach((word, index) => setDelay(word.firstElementChild, 0.12 + (index * 0.05)));

    const afterHeading = 0.12 + (words.length * 0.05);
    setDelay(section.querySelector('.roles-head > p'), afterHeading);
    setDelay(section.querySelector('.roles-switch-wrap'), afterHeading + 0.1);
    setDelay(device, afterHeading + 0.15);

    updateClock();
    window.setInterval(updateClock, 30000);

    activate(0);
    syncScrollEdge();

    observeEnterExit(section, { threshold: 0.12 });
}
