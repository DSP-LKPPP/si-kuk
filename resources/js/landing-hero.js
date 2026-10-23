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
    let animationFrame = 0;

    const updateLaptop = () => {
        animationFrame = 0;

        if (!scene || !heroCopy || !heroProduct || !laptopLid || !laptopCover || !mockWindow) {
            return;
        }

        const progress = reducedMotion.matches
            ? 1
            : Math.min(
                1,
                Math.max(
                    0,
                    (window.scrollY - (stage.getBoundingClientRect().top + window.scrollY))
                        / Math.max(
                            stage.offsetHeight - scene.offsetHeight - Number.parseFloat(getComputedStyle(scene).top),
                            1,
                        ),
                ),
            );
        const introProgress = Math.min(1, Math.max(0, progress / 0.32));
        const easedIntro = 1 - ((1 - introProgress) ** 3);
        const lidProgress = Math.min(1, Math.max(0, (progress - 0.12) / 0.68));
        const easedLid = 1 - ((1 - lidProgress) ** 3);
        const screenProgress = Math.min(1, Math.max(0, (progress - 0.62) / 0.22));
        const screenOpacity = 1 - ((1 - screenProgress) ** 3);
        const lidStyles = getComputedStyle(laptopLid);
        const closedAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-closed-angle'));
        const openAngle = Number.parseFloat(lidStyles.getPropertyValue('--device-open-angle'));
        const isScreenVisible = progress >= 0.62 || reducedMotion.matches;
        const isScreenInteractive = progress >= 0.84 || reducedMotion.matches;
        const isSubmitted = heroProduct.classList.contains('is-submitted');

        heroCopy.style.setProperty('--hero-intro-opacity', String(1 - easedIntro));
        heroCopy.style.setProperty('--hero-intro-y', `${-32 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-scale', String(1 - (0.035 * easedIntro)));
        heroCopy.style.setProperty('--hero-intro-blur', `${2 * easedIntro}px`);
        heroCopy.style.setProperty('--hero-intro-pointer', progress < 0.32 ? 'auto' : 'none');
        laptopLid.style.setProperty('--laptop-lid-angle', `${closedAngle + ((openAngle - closedAngle) * easedLid)}deg`);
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
    updateLaptop();
}
