import '../css/landing-hero.css';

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
        const introProgress = compactMobile.matches
            ? 0
            : clampProgress((progress - 0.08) / 0.38);
        const easedIntro = easeProgress(introProgress);
        const deviceLiftProgress = mobileDevice.matches && !reducedMotion.matches
            ? easeProgress(clampProgress((progress - 0.06) / 0.58))
            : 0;
        const deviceLift = deviceBody && mobileDevice.matches
            ? Math.min(
                0,
                (scene.clientHeight * 0.56)
                    - (scene.clientHeight - Number.parseFloat(getComputedStyle(deviceBody).bottom)),
            )
            : 0;
        const openProgress = clampProgress((progress - 0.18) / 0.32);
        const easedOpen = easeProgress(openProgress);
        const closeProgress = clampProgress((progress - 0.7) / 0.28);
        const easedClose = closeProgress * closeProgress * (3 - (2 * closeProgress));
        const lidStyles = getComputedStyle(laptopLid);
        const closedAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-closed-angle'));
        const openAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-open-angle'));
        const lidProgress = mobileDevice.matches ? 0 : easedOpen * (1 - easedClose);
        const screenProgress = compactMobile.matches ? 0 : mobileDevice.matches ? 1 : lidProgress;
        const screenOpacity = Math.min(1, Math.max(0, screenProgress));
        const isScreenVisible = screenOpacity > 0.01;
        const isScreenInteractive = screenOpacity >= 0.95 && (mobileDevice.matches || progress < 0.7);
        const isSubmitted = heroProduct.classList.contains('is-submitted');

        heroCopy.style.setProperty('--hero-intro-opacity', String(1 - easedIntro));
        heroCopy.style.setProperty('--hero-intro-y', `${-32 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-scale', String(1 - (0.035 * easedIntro)));
        heroCopy.style.setProperty('--hero-intro-blur', `${2 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-pointer', compactMobile.matches || progress < 0.46 ? 'auto' : 'none');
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
        heroProduct.style.setProperty('--device-scroll-y', `${deviceLift * deviceLiftProgress}px`);

        if (heroFollowup) {
            const followupProgress = mobileDevice.matches
                ? (reducedMotion.matches ? 0 : easeProgress(clampProgress((progress - 0.62) / 0.3)))
                : easedClose;
            const isFollowupVisible = followupProgress > 0.01;
            heroFollowup.style.setProperty('--hero-followup-progress', String(followupProgress));
            heroFollowup.style.setProperty('--hero-followup-clip', `${100 * (1 - followupProgress)}%`);
            heroFollowup.style.setProperty('--hero-followup-y', `${12 * (1 - followupProgress)}px`);
            heroFollowup.setAttribute('aria-hidden', String(!isFollowupVisible));
            heroFollowup.inert = !isFollowupVisible;
        }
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
    compactMobile.addEventListener('change', requestLaptopUpdate);
    updateLaptop();
}
