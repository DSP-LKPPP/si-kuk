import '../css/landing-hero.css';

const stage = document.querySelector('[data-hero-laptop-stage]');

if (stage) {
    const scene = stage.querySelector('.hero-scene');
    const heroCopy = stage.querySelector('[data-hero-copy]');
    const heroProduct = stage.querySelector('.hero-product');
    const laptopLid = stage.querySelector('[data-laptop-lid]');
    const laptopCover = stage.querySelector('.device-lid-cover');
    const mockWindow = stage.querySelector('.mock-window');
    const mockFormPreview = stage.querySelector('#mockFormPreview');
    const mockScrollSummary = stage.querySelector('#mockScrollSummary');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mobileDevice = window.matchMedia('(max-width: 1024px)');
    let animationFrame = 0;

    const updateLaptop = () => {
        animationFrame = 0;

        if (!scene || !heroCopy || !heroProduct || !laptopLid || !laptopCover || !mockWindow) {
            return;
        }

        const stageStart = stage.getBoundingClientRect().top + window.scrollY;
        const scrollRange = Math.max(
            stage.offsetHeight - scene.offsetHeight - Number.parseFloat(getComputedStyle(scene).top),
            1,
        );
        const progress = reducedMotion.matches
            ? 0.55
            : Math.min(1, Math.max(0, (window.scrollY - stageStart) / scrollRange));
        const clampProgress = (value) => Math.min(1, Math.max(0, value));
        const easeProgress = (value) => 1 - ((1 - value) ** 3);
        const introProgress = clampProgress(progress / 0.2);
        const easedIntro = easeProgress(introProgress);
        const openProgress = clampProgress((progress - 0.16) / 0.3);
        const easedOpen = easeProgress(openProgress);
        const closeProgress = clampProgress((progress - 0.68) / 0.29);
        const easedClose = closeProgress * closeProgress * (3 - (2 * closeProgress));
        const deviceProgress = mobileDevice.matches
            ? easeProgress(clampProgress((progress - 0.04) / 0.22))
            : 1;
        const screenProgress = mobileDevice.matches
            ? easeProgress(clampProgress((progress - 0.18) / 0.24))
            : Math.min(
                easeProgress(clampProgress((progress - 0.34) / 0.1)),
                1 - easeProgress(clampProgress((progress - 0.68) / 0.12)),
            );
        const screenOpacity = Math.min(1, Math.max(0, screenProgress));
        const lidStyles = getComputedStyle(laptopLid);
        const closedAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-closed-angle'));
        const openAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-open-angle'));
        const lidProgress = mobileDevice.matches ? 0 : easedOpen * (1 - easedClose);
        const isScreenVisible = screenOpacity > 0.01;
        const isScreenInteractive = screenOpacity >= 0.95 && (mobileDevice.matches || progress < 0.68);
        const isSubmitted = heroProduct.classList.contains('is-submitted');

        heroCopy.style.setProperty('--hero-intro-opacity', String(1 - easedIntro));
        heroCopy.style.setProperty('--hero-intro-y', `${-32 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-scale', String(1 - (0.035 * easedIntro)));
        heroCopy.style.setProperty('--hero-intro-blur', `${2 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-pointer', progress < 0.2 ? 'auto' : 'none');
        laptopLid.style.setProperty('--laptop-lid-angle', `${closedAngle + ((openAngle - closedAngle) * lidProgress)}deg`);
        heroProduct.style.setProperty('--device-reveal-opacity', String(deviceProgress));
        heroProduct.style.setProperty('--device-reveal-y', `${28 * (1 - deviceProgress)}px`);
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
    };

    const requestLaptopUpdate = () => {
        if (!animationFrame) {
            animationFrame = window.requestAnimationFrame(updateLaptop);
        }
    };

    window.addEventListener('scroll', requestLaptopUpdate, { passive: true });
    window.addEventListener('resize', requestLaptopUpdate, { passive: true });
    reducedMotion.addEventListener('change', requestLaptopUpdate);
    mobileDevice.addEventListener('change', requestLaptopUpdate);
    updateLaptop();
}
