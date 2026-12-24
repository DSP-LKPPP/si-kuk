import '../css/landing-hero.css';
import '../css/landing-hero-device.css';
import '../css/landing-proof.css';
import './landing-nav.js';
import './landing-hero-floats.js';
import './landing-hero-ticker.js';
import './landing-story.js';
import './landing-roles.js';
import './landing-privacy.js';
import './landing-faq.js';
import './landing-cta.js';
import './landing-snap.js';

const stage = document.querySelector('[data-hero-laptop-stage]');

if (stage) {
    const scene = stage.querySelector('.hero-scene');
    const heroCopy = stage.querySelector('[data-hero-copy]');
    const heroProduct = stage.querySelector('.hero-product');
    const deviceBody = heroProduct?.querySelector('.device-body');
    const laptopLid = stage.querySelector('[data-laptop-lid]');
    const laptopCover = stage.querySelector('.device-lid-cover');
    const mockWindow = stage.querySelector('.mock-window');
    const mockFormPreview = stage.querySelector('#mockFormPreview');
    const mockScrollSummary = stage.querySelector('#mockScrollSummary');
    const heroFollowup = stage.querySelector('[data-hero-followup]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mobileDevice = window.matchMedia('(max-width: 1024px)');
    const compactMobile = window.matchMedia('(max-width: 700px) and (max-height: 680px)');
    let animationFrame = 0;

    const getScrollRange = () => Math.max(
        stage.offsetHeight - scene.offsetHeight - Number.parseFloat(getComputedStyle(scene).top),
        1,
    );

    /** Jarak atas elemen terhadap scene, tanpa terpengaruh transform. */
    const offsetTopWithin = (element, ancestor) => {
        let top = 0;
        let node = element;

        while (node && node !== ancestor) {
            top += node.offsetTop;
            node = node.offsetParent;
        }

        return top;
    };

    /**
     * Tata letak perangkat di tablet/mobile:
     * - awalnya perangkat tidak menimpa teks hero (boleh mengintip dari bawah layar);
     * - saat di-scroll, perangkat naik ke tengah area yang aman (di atas dock bawah);
     * - di akhir, "Langkah berikutnya" muncul tepat di tengah frame sementara frame
     *   perlahan transparan lalu menghilang (lihat --device-fade).
     *
     * @returns {{startOffset: number, lift: number, followupTop: number}}
     */
    /** Ruang di bawah layar yang tertutup dock navigasi (bila dock tampil). */
    const bottomReserve = () => {
        const dock = document.querySelector('[data-landing-dock]');

        return dock && getComputedStyle(dock).display !== 'none' ? dock.offsetHeight + 28 : 16;
    };

    const measureMobileLayout = () => {
        const sceneHeight = scene.clientHeight;
        const deviceHeight = deviceBody.offsetHeight;
        const naturalTop = offsetTopWithin(deviceBody, scene);
        const copyBottom = offsetTopWithin(heroCopy, scene) + heroCopy.offsetHeight;
        const startTop = Math.max(naturalTop, copyBottom + 32);
        const endTop = Math.min(
            startTop,
            Math.max(12, (sceneHeight - deviceHeight - bottomReserve()) / 2),
        );

        return {
            startOffset: startTop - naturalTop,
            lift: endTop - startTop,
            followupTop: endTop + (deviceHeight / 2),
        };
    };

    const updateLaptop = () => {
        animationFrame = 0;

        if (!scene || !heroCopy || !heroProduct || !laptopLid || !laptopCover || !mockWindow) {
            return;
        }

        const stageStart = stage.getBoundingClientRect().top + window.scrollY;
        const scrollRange = getScrollRange();
        const progress = reducedMotion.matches
            ? 0.55
            : Math.min(1, Math.max(0, (window.scrollY - stageStart) / scrollRange));
        const clampProgress = (value) => Math.min(1, Math.max(0, value));
        const easeProgress = (value) => 1 - ((1 - value) ** 3);
        const introProgress = clampProgress((progress - 0.04) / 0.32);
        const easedIntro = easeProgress(introProgress);
        /*
         * Tablet/ponsel (stage lebih pendek): perangkat naik 0.04–0.46, teks penutup masuk
         * 0.48–0.72 sambil frame memudar.
         */
        const deviceLiftProgress = mobileDevice.matches && !reducedMotion.matches
            ? easeProgress(clampProgress((progress - 0.04) / 0.42))
            : 0;
        const mobileLayout = deviceBody && mobileDevice.matches && !reducedMotion.matches
            ? measureMobileLayout()
            : null;
        const openProgress = clampProgress((progress - 0.18) / 0.32);
        const easedOpen = easeProgress(openProgress);
        /*
         * Desktop: tutup terbuka 0.18–0.50, menutup 0.64–0.84, lalu laptop turun & memudar
         * 0.80–0.96 sementara teks penutup masuk di tengah layar 0.76–0.92.
         */
        const closeProgress = clampProgress((progress - 0.64) / 0.2);
        const easedClose = closeProgress * closeProgress * (3 - (2 * closeProgress));
        const lidStyles = getComputedStyle(laptopLid);
        const closedAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-closed-angle'));
        const openAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-open-angle'));
        const lidProgress = mobileDevice.matches ? 0 : easedOpen * (1 - easedClose);
        const screenProgress = mobileDevice.matches ? 1 : lidProgress;
        const screenOpacity = Math.min(1, Math.max(0, screenProgress));
        const mobileFollowupProgress = mobileDevice.matches && !reducedMotion.matches
            ? easeProgress(clampProgress((progress - 0.48) / 0.24))
            : 0;
        const isDesktopMotion = !mobileDevice.matches && !reducedMotion.matches;
        const desktopFade = isDesktopMotion ? easeProgress(clampProgress((progress - 0.8) / 0.16)) : 0;
        const desktopFollowIn = isDesktopMotion ? easeProgress(clampProgress((progress - 0.76) / 0.16)) : easedClose;
        const deviceFade = mobileDevice.matches ? mobileFollowupProgress : desktopFade;
        const followupEnter = mobileDevice.matches ? mobileFollowupProgress : desktopFollowIn;
        /*
         * Keluar: teks penutup tetap tampil sampai hero selesai, lalu ikut terangkat bersama
         * layar sambil memudar & blur, sementara section berikutnya langsung menyusul
         * (tanpa jeda layar kosong).
         */
        const leavePx = window.scrollY - (stageStart + scrollRange);
        const followupExit = reducedMotion.matches ? 0 : clampProgress(leavePx / (scene.clientHeight * 0.45));
        const isScreenVisible = screenOpacity > 0.01;
        const isScreenInteractive = screenOpacity >= 0.95
            && (mobileDevice.matches ? mobileFollowupProgress < 0.35 : progress < 0.64);
        const isSubmitted = heroProduct.classList.contains('is-submitted');

        heroCopy.style.setProperty('--hero-intro-opacity', String(1 - easedIntro));
        heroCopy.style.setProperty('--hero-intro-y', `${-32 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-scale', String(1 - (0.035 * easedIntro)));
        heroCopy.style.setProperty('--hero-intro-blur', `${2 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-pointer', progress < 0.20 ? 'auto' : 'none');
        laptopLid.style.setProperty('--laptop-lid-angle', `${closedAngle + ((openAngle - closedAngle) * lidProgress)}deg`);
        laptopCover.style.setProperty('--laptop-cover-opacity', String(1 - screenOpacity));
        mockWindow.style.setProperty('--laptop-screen-opacity', String(screenOpacity));
        mockWindow.style.visibility = isScreenVisible ? 'visible' : 'hidden';
        mockWindow.style.pointerEvents = isScreenInteractive ? 'auto' : 'none';
        mockWindow.setAttribute('aria-hidden', String(!isScreenVisible));
        mockWindow.inert = !isScreenInteractive;

        if (mockFormPreview) {
            mockFormPreview.setAttribute('aria-hidden', String(!isScreenInteractive || isSubmitted));
            mockFormPreview.inert = !isScreenInteractive || isSubmitted;
        }

        if (mockScrollSummary) {
            mockScrollSummary.setAttribute('aria-hidden', String(!isScreenInteractive || !isSubmitted));
            mockScrollSummary.inert = !isScreenInteractive || !isSubmitted;
        }

        heroProduct.style.setProperty('--laptop-screen-opacity', String(screenOpacity));
        /* Perangkat memudar saat "Langkah berikutnya" muncul (cara memudarnya diatur CSS per layar). */
        heroProduct.style.setProperty('--device-fade', deviceFade.toFixed(4));
        heroProduct.style.setProperty(
            '--device-scroll-y',
            `${mobileLayout ? mobileLayout.startOffset + (mobileLayout.lift * deviceLiftProgress) : 0}px`,
        );

        if (heroFollowup && mobileLayout) {
            heroFollowup.style.setProperty('--hero-followup-top', `${mobileLayout.followupTop}px`);
        } else {
            heroFollowup?.style.removeProperty('--hero-followup-top');
        }

        if (heroFollowup) {
            const enterProgress = followupEnter;
            const followupProgress = enterProgress * (1 - followupExit);
            const isFollowupVisible = followupProgress > 0.01;
            heroFollowup.style.setProperty('--hero-followup-progress', String(followupProgress));
            heroFollowup.style.setProperty('--hero-followup-clip', `${100 * (1 - enterProgress)}%`);
            /* Masuk naik dari bawah; keluar terus naik ke atas mengikuti section berikutnya. */
            heroFollowup.style.setProperty('--hero-followup-y', `${(12 * (1 - enterProgress)) - (40 * followupExit)}px`);
            heroFollowup.setAttribute('aria-hidden', String(!isFollowupVisible));
            heroFollowup.inert = !isFollowupVisible;
        }
    };

    const requestLaptopUpdate = () => {
        if (!animationFrame) {
            animationFrame = window.requestAnimationFrame(updateLaptop);
        }
    };

    /*
     * Setelah demo dikirim di tablet/mobile, halaman di-scroll sedikit sampai
     * perangkat berada di tengah layar, tepat sebelum frame mulai memudar,
     * agar ringkasan "Terima kasih" tetap terbaca.
     */
    heroProduct?.addEventListener('hero-demo:submitted', () => {
        requestLaptopUpdate();

        if (!mobileDevice.matches || reducedMotion.matches) {
            return;
        }

        window.setTimeout(() => {
            const stageStart = stage.getBoundingClientRect().top + window.scrollY;
            const target = Math.round(stageStart + (getScrollRange() * 0.46));

            if (window.scrollY < target - 4) {
                window.scrollTo({ top: target, behavior: 'smooth' });
            }
        }, 650);
    });

    /*
     * Snap lembut (semua layar): bila pengguna berhenti menggulir di zona keluar hero,
     * halaman meluncur ke awal section berikutnya (arah bawah) atau kembali ke teks
     * penutup (arah atas), sehingga tidak perlu menggulir jauh melewati ruang kosong.
     */
    let lastScrollY = window.scrollY;
    let scrollDirection = 0;
    let isSnapping = false;
    let snapTimer = 0;

    const currentProgress = () => {
        const stageStart = stage.getBoundingClientRect().top + window.scrollY;

        return (window.scrollY - stageStart) / getScrollRange();
    };

    const snapAfterScroll = () => {
        if (isSnapping || reducedMotion.matches) {
            isSnapping = false;

            return;
        }

        /* Zona keluar & posisi "teks penutup tampil penuh" untuk tiap tata letak. */
        const zone = mobileDevice.matches ? { start: 0.74, settle: 0.72 } : { start: 0.93, settle: 0.92 };
        const progress = currentProgress();

        if (progress <= zone.start || progress >= 0.99) {
            return;
        }

        const stageStart = stage.getBoundingClientRect().top + window.scrollY;
        const nextSection = stage.nextElementSibling;
        const topbarHeight = document.querySelector('.topbar')?.offsetHeight ?? 0;
        const target = scrollDirection > 0 && nextSection
            ? nextSection.getBoundingClientRect().top + window.scrollY - topbarHeight
            : stageStart + (getScrollRange() * zone.settle);

        isSnapping = true;
        window.scrollTo({ top: Math.round(target), behavior: 'smooth' });
    };

    window.addEventListener('scroll', () => {
        const y = window.scrollY;

        if (Math.abs(y - lastScrollY) > 1) {
            scrollDirection = Math.sign(y - lastScrollY);
        }

        lastScrollY = y;

        /* Cadangan untuk peramban tanpa event scrollend. */
        if (!('onscrollend' in window)) {
            window.clearTimeout(snapTimer);
            snapTimer = window.setTimeout(snapAfterScroll, 160);
        }
    }, { passive: true });

    window.addEventListener('scrollend', snapAfterScroll);

    /*
     * Semua layar: frame tidak bisa digulir (agar gestur selalu menggulir halaman).
     * Bila isi demo lebih tinggi dari layar perangkat, isinya diperkecil agar pas.
     */
    const fitMockContent = () => {
        if (!mockWindow) {
            return;
        }

        mockWindow.style.setProperty('--mock-fit', '1');

        const ratio = mockWindow.clientHeight / Math.max(mockWindow.scrollHeight, 1);

        if (ratio < 0.995) {
            mockWindow.style.setProperty('--mock-fit', Math.max(0.6, ratio - 0.01).toFixed(3));
        }
    };

    let fitFrame = 0;
    const requestFit = () => {
        window.cancelAnimationFrame(fitFrame);
        fitFrame = window.requestAnimationFrame(fitMockContent);
    };

    /* Ukuran jendela berubah (rotasi, resize) atau isi demo berganti: hitung ulang. */
    if (mockWindow && 'ResizeObserver' in window) {
        new ResizeObserver(requestFit).observe(mockWindow);
    }

    if (mockWindow && 'MutationObserver' in window) {
        new MutationObserver(requestFit).observe(mockWindow, { childList: true, subtree: true, characterData: true });
    }

    heroProduct?.addEventListener('hero-demo:submitted', requestFit);
    mobileDevice.addEventListener('change', requestFit);
    requestFit();

    /* Tinggi frame mengikuti isi (pertanyaan berganti, ringkasan tampil): hitung ulang posisinya. */
    if (deviceBody && 'ResizeObserver' in window) {
        new ResizeObserver(requestLaptopUpdate).observe(deviceBody);
    }

    window.addEventListener('scroll', requestLaptopUpdate, { passive: true });
    window.addEventListener('resize', requestLaptopUpdate, { passive: true });
    reducedMotion.addEventListener('change', requestLaptopUpdate);
    mobileDevice.addEventListener('change', requestLaptopUpdate);
    compactMobile.addEventListener('change', requestLaptopUpdate);
    updateLaptop();
}

/* Jam sungguhan di menu bar (laptop) dan status bar (tablet/ponsel) perangkat hero. */
const heroClock = document.querySelector('[data-hero-clock]');
const heroTime = document.querySelector('[data-hero-time]');

if (heroClock || heroTime) {
    const updateHeroClock = () => {
        const now = new Date();
        const time = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(now);

        if (heroClock) {
            const date = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }).format(now);
            heroClock.textContent = `${date} ${time}`;
        }

        if (heroTime) {
            heroTime.textContent = time;
        }
    };

    updateHeroClock();
    window.setInterval(updateHeroClock, 30000);
}
