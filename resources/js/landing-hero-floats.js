/**
 * Kartu melayang & kartu "Yang Anda dapatkan" di sekitar laptop hero (desktop ≥ 1025px).
 *
 * - Setiap kartu punya tempat tetap (data-float-slot) dan setiap kartu manfaat punya tempat
 *   sesuai urutannya (1–6). Tempat ditulis relatif terhadap layar laptop yang terlihat
 *   (getBoundingClientRect, sudah termasuk efek 3D), jadi ikut menyesuaikan ukuran layar.
 * - Kartu boleh menumpang ke bingkai/sudut layar, tetapi TIDAK PERNAH menutupi kartu
 *   kuesioner di tengah layar. Bila tempat aslinya bertabrakan (dengan kuesioner atau kartu
 *   lain), kartu digeser ke posisi kosong terdekat; baru disembunyikan bila tetap tidak muat.
 * - Kartu manfaat tampil bergiliran 1 → 6 (±3,6 detik), lalu diulang.
 * - Semua hanya tampil di tahap "idle" (sebelum pengunjung mengisi demo); tahap diatur
 *   lewat data-demo-stage pada .hero-product oleh script demo di welcome.
 */
const heroProduct = document.querySelector('.hero-product');
const heroScreen = heroProduct?.querySelector('.hero-screen');
const heroScene = heroProduct?.closest('.hero-scene') ?? document.documentElement;

if (heroProduct && heroScreen) {
    const desktop = window.matchMedia('(min-width: 1025px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const chips = [...heroProduct.querySelectorAll('[data-float-chip]')];
    const impactChip = heroProduct.querySelector('[data-float-impact]');
    const voices = [...heroProduct.querySelectorAll('[data-hero-voice]')];
    const demoCards = [heroProduct.querySelector('#mockFormPreview'), heroProduct.querySelector('#mockScrollSummary')].filter(Boolean);

    /** Jarak minimum antarkartu, dari kartu kuesioner, dan dari tepi area hero. */
    const GAP = 10;
    const CARD_GAP = 10;
    const EDGE = 12;
    const VOICE_INTERVAL = 3600;
    /** Jarak geser maksimum bila tempat asli bertabrakan (kartu tetap dekat posisinya). */
    const CHIP_NUDGE = 48;
    const VOICE_NUDGE = 240;

    /**
     * Titik tengah setiap tempat, relatif terhadap layar laptop s:
     * x dalam pecahan lebar layar dari tepi kiri/kanan, y dalam pecahan tinggi layar dari tepi atas.
     *
     * @type {Record<string, (s: DOMRect) => {x: number, y: number}>}
     */
    const slots = {
        /* Kartu */
        'corner-top-left': (s) => ({ x: s.left - (s.width * 0.066), y: s.top + (s.height * 0.02) }),
        'right-upper': (s) => ({ x: s.right + (s.width * 0.045), y: s.top + (s.height * 0.295) }),
        'left-lower': (s) => ({ x: s.left - (s.width * 0.05), y: s.top + (s.height * 0.79) }),
        'corner-bottom-right': (s) => ({ x: s.right + (s.width * 0.044), y: s.top + (s.height * 1.05) }),

        /* Contoh masukan, urutan tampil 1 → 6 */
        'voice-1': (s) => ({ x: s.left + (s.width * 0.146), y: s.top - (s.height * 0.175) }),
        'voice-2': (s) => ({ x: s.right + (s.width * 0.284), y: s.top + (s.height * 0.713) }),
        'voice-3': (s) => ({ x: s.left - (s.width * 0.162), y: s.top + (s.height * 0.955) }),
        'voice-4': (s) => ({ x: s.right - (s.width * 0.009), y: s.top - (s.height * 0.13) }),
        'voice-5': (s) => ({ x: s.left - (s.width * 0.3), y: s.top + (s.height * 0.42) }),
        'voice-6': (s) => ({ x: s.right + (s.width * 0.27), y: s.top + (s.height * 0.12) }),
    };

    let voiceIndex = -1;
    let voiceTimer = 0;
    let frame = 0;

    const overlaps = (a, b, gap) => a.x < b.x + b.w + gap
        && a.x + a.w + gap > b.x
        && a.y < b.y + b.h + gap
        && a.y + a.h + gap > b.y;

    /** Rect relatif terhadap .hero-product. */
    const localBox = (element, area) => {
        const rect = element.getBoundingClientRect();

        return { x: rect.left - area.left, y: rect.top - area.top, w: rect.width, h: rect.height };
    };

    /** Geseran yang dicoba bila tempat asli bertabrakan: makin jauh, ke 8 arah. */
    const NUDGE_STEP = 16;
    const NUDGE_DIRECTIONS = [[0, -1], [0, 1], [1, 0], [-1, 0], [1, -1], [-1, -1], [1, 1], [-1, 1]];

    /**
     * Kotak kartu di tempatnya (dijepit ke dalam batas layar hero). Bila menutupi kartu
     * kuesioner atau kartu lain, kartu digeser ke posisi kosong terdekat (maks. maxNudge px);
     * null bila tetap tidak ada tempat.
     */
    const boxFor = (element, slotName, bounds, screen, obstacles, taken, maxNudge = 0) => {
        const center = slots[slotName]?.(screen);

        if (!center) {
            return null;
        }

        const w = element.offsetWidth;
        const h = element.offsetHeight;
        const boxAt = (dx, dy) => ({
            x: Math.min(Math.max(center.x - (w / 2) + dx, bounds.left + EDGE), bounds.right - w - EDGE),
            y: Math.min(Math.max(center.y - (h / 2) + dy, bounds.top + EDGE), bounds.bottom - h - EDGE),
            w,
            h,
        });
        const isClear = (box) => obstacles.every((card) => !overlaps(box, card, CARD_GAP))
            && taken.every((other) => !overlaps(box, other, GAP));

        const original = boxAt(0, 0);

        if (isClear(original)) {
            return original;
        }

        for (let distance = NUDGE_STEP; distance <= maxNudge; distance += NUDGE_STEP) {
            for (const [dirX, dirY] of NUDGE_DIRECTIONS) {
                const box = boxAt(dirX * distance, dirY * distance);

                if (isClear(box)) {
                    return box;
                }
            }
        }

        return null;
    };

    const applyBox = (element, box) => {
        element.classList.toggle('is-placed', Boolean(box));

        if (box) {
            element.style.left = `${Math.round(box.x)}px`;
            element.style.top = `${Math.round(box.y)}px`;
        }
    };

    const layout = () => {
        frame = 0;

        if (!desktop.matches) {
            return;
        }

        const area = heroProduct.getBoundingClientRect();

        if (area.bottom < 0 || area.top > window.innerHeight) {
            return;
        }

        /*
         * Batas penempatan = area hero selebar layar (.hero-scene), bukan .hero-product yang
         * hanya selebar laptop; kartu boleh keluar dari .hero-product selama masih terlihat.
         */
        const sceneRect = heroScene.getBoundingClientRect();
        const bounds = {
            left: sceneRect.left - area.left,
            top: sceneRect.top - area.top,
            right: sceneRect.right - area.left,
            bottom: sceneRect.bottom - area.top,
        };
        const screenRect = heroScreen.getBoundingClientRect();
        const screen = new DOMRect(screenRect.left - area.left, screenRect.top - area.top, screenRect.width, screenRect.height);
        const obstacles = demoCards
            .map((card) => localBox(card, area))
            .filter((card) => card.w > 0 && card.h > 0);
        const taken = [];

        chips.forEach((chip) => {
            const box = boxFor(chip, chip.dataset.floatSlot, bounds, screen, obstacles, taken, CHIP_NUDGE);
            applyBox(chip, box);

            if (box) {
                taken.push(box);
            }
        });

        /* Kartu dampak tampil sendirian (setelah dikirim), jadi hanya perlu menghindari kartu ringkasan. */
        if (impactChip) {
            applyBox(impactChip, boxFor(impactChip, impactChip.dataset.floatSlot, bounds, screen, obstacles, [], CHIP_NUDGE));
        }

        voices.forEach((voice, index) => {
            applyBox(voice, boxFor(voice, `voice-${index + 1}`, bounds, screen, obstacles, taken, VOICE_NUDGE));
        });
    };

    const requestLayout = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(layout);
        }
    };

    /** Giliran berikutnya sesuai urutan 1 → 6, melewati contoh masukan yang tempatnya tidak muat. */
    const showNextVoice = () => {
        for (let step = 1; step <= voices.length; step += 1) {
            const candidate = (voiceIndex + step) % voices.length;

            if (voices[candidate].classList.contains('is-placed')) {
                voiceIndex = candidate;
                break;
            }
        }

        voices.forEach((voice, index) => voice.classList.toggle('is-shown', index === voiceIndex));
    };

    const startVoices = () => {
        if (!voices.length || voiceTimer || (voiceIndex >= 0 && reducedMotion.matches)) {
            return;
        }

        layout();
        showNextVoice();

        if (!reducedMotion.matches) {
            voiceTimer = window.setInterval(showNextVoice, VOICE_INTERVAL);
        }
    };

    const stopVoices = () => {
        window.clearInterval(voiceTimer);
        voiceTimer = 0;
        voiceIndex = -1;
        voices.forEach((voice) => voice.classList.remove('is-shown'));
    };

    const syncStage = () => {
        if ((heroProduct.dataset.demoStage ?? 'idle') === 'idle') {
            startVoices();
        } else {
            stopVoices();
        }

        requestLayout();
    };

    new MutationObserver(syncStage).observe(heroProduct, { attributes: true, attributeFilter: ['data-demo-stage'] });
    window.addEventListener('scroll', requestLayout, { passive: true });
    window.addEventListener('resize', requestLayout, { passive: true });
    desktop.addEventListener('change', requestLayout);
    document.fonts?.ready.then(requestLayout);

    syncStage();
}
