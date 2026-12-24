/**
 * Strip pesan hero untuk tablet & ponsel (≤ 1024px), di bawah frame perangkat.
 *
 * - Saat strip pertama kali terlihat utuh, dua popup tampil bergantian (±3 detik), sekali
 *   per kunjungan (sessionStorage). Lalu teks berjalan berisi manfaat mulai bergerak.
 * - Teks berjalan berhenti saat disentuh/di-hover dan diam bila pengguna memilih
 *   reduced motion (daftar bisa digeser manual; diatur CSS).
 * - Popup langsung dihentikan bila pengunjung mulai mengisi demo; seluruh strip
 *   disembunyikan lewat CSS selama data-demo-stage bukan "idle".
 */
const heroProduct = document.querySelector('.hero-product');
const ticker = heroProduct?.querySelector('[data-hero-ticker]');

if (heroProduct && ticker) {
    const popups = [...ticker.querySelectorAll('[data-ticker-popup]')];
    const track = ticker.querySelector('[data-ticker-track]');
    const mobileDevice = window.matchMedia('(max-width: 1024px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    /** Lama setiap popup tampil, jeda antarpopup, dan kecepatan teks berjalan (px per detik). */
    const POPUP_DURATION = 3000;
    const POPUP_GAP = 350;
    const TICKER_SPEED = 34;
    const SEEN_KEY = 'kuk-hero-popups-seen';

    let popupTimer = 0;
    let hasStarted = false;

    const hasSeenPopups = () => {
        try {
            return window.sessionStorage.getItem(SEEN_KEY) === '1';
        } catch {
            return false;
        }
    };

    const markPopupsSeen = () => {
        try {
            window.sessionStorage.setItem(SEEN_KEY, '1');
        } catch {
            /* Penyimpanan tidak tersedia: popup cukup tidak diulang selama halaman terbuka. */
        }
    };

    /** Durasi satu putaran mengikuti panjang daftar agar kecepatannya konstan. */
    const syncDuration = () => {
        const loopWidth = (track?.scrollWidth ?? 0) / 2;

        if (loopWidth > 0) {
            ticker.style.setProperty('--ticker-duration', `${Math.round(loopWidth / TICKER_SPEED)}s`);
        }
    };

    const startMarquee = () => {
        window.clearTimeout(popupTimer);
        popups.forEach((popup) => popup.classList.remove('is-shown'));
        markPopupsSeen();
        syncDuration();
        ticker.classList.add('is-marquee');
    };

    const showPopup = (index) => {
        popups.forEach((popup, popupIndex) => popup.classList.toggle('is-shown', popupIndex === index));

        popupTimer = window.setTimeout(() => {
            popups[index]?.classList.remove('is-shown');

            popupTimer = window.setTimeout(() => {
                if (index + 1 < popups.length) {
                    showPopup(index + 1);
                } else {
                    startMarquee();
                }
            }, POPUP_GAP);
        }, POPUP_DURATION);
    };

    const start = () => {
        if (hasStarted || !mobileDevice.matches) {
            return;
        }

        hasStarted = true;

        if (hasSeenPopups() || !popups.length) {
            startMarquee();
        } else {
            showPopup(0);
        }
    };

    /* Mulai saat strip benar-benar terlihat utuh (perangkat sudah naik ke posisinya). */
    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                start();
            }
        }, { threshold: 1 }).observe(ticker);
    } else {
        start();
    }

    /* Pengunjung mulai mengisi demo: hentikan popup, langsung ke teks berjalan untuk nanti. */
    new MutationObserver(() => {
        if (hasStarted && (heroProduct.dataset.demoStage ?? 'idle') !== 'idle' && !ticker.classList.contains('is-marquee')) {
            startMarquee();
        }
    }).observe(heroProduct, { attributes: true, attributeFilter: ['data-demo-stage'] });

    /* Berhenti saat disentuh atau di-hover agar teks bisa dibaca. */
    const pause = () => ticker.classList.add('is-paused');
    const resume = () => ticker.classList.remove('is-paused');
    ticker.addEventListener('pointerenter', pause);
    ticker.addEventListener('pointerdown', pause);
    ticker.addEventListener('pointerleave', resume);
    ticker.addEventListener('pointerup', resume);
    ticker.addEventListener('pointercancel', resume);

    window.addEventListener('resize', syncDuration, { passive: true });
    document.fonts?.ready.then(syncDuration);
    mobileDevice.addEventListener('change', start);
    reducedMotion.addEventListener('change', syncDuration);
}
