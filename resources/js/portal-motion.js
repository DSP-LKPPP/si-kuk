/**
 * Gerak bersama halaman portal: kemunculan saat digulir, angka yang menghitung naik,
 * cahaya yang mengikuti kursor, dan tombol salin.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

/*
 * Hanya elemen di bawah layar yang menunggu; yang sudah terlihat tidak pernah disembunyikan.
 * Berbeda dengan landing page, elemen tidak keluar lagi karena halaman ini dipakai berulang.
 */
if ('IntersectionObserver' in window && !reducedMotion.matches) {
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry, index) => {
            entry.target.style.setProperty('--reveal-delay', `${Math.min(index, 4) * 70}ms`);
            entry.target.classList.remove('is-waiting');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -6% 0px' });

    document.querySelectorAll('[data-reveal]').forEach((element) => {
        if (element.getBoundingClientRect().top > window.innerHeight) {
            element.classList.add('is-waiting');
            observer.observe(element);
        }
    });

    document.querySelectorAll('[data-count]').forEach((element) => {
        const target = Number(element.dataset.count);
        const startedAt = performance.now();
        const duration = 900;

        const step = (now) => {
            const progress = Math.min(1, Math.max(0, (now - startedAt) / duration));
            element.textContent = String(Math.round(target * (1 - ((1 - progress) ** 3))));

            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };

        if (target > 0) {
            window.requestAnimationFrame(step);
        }
    });
}

document.querySelectorAll('[data-spotlight]').forEach((element) => {
    element.addEventListener('pointermove', (event) => {
        if (!finePointer.matches) {
            return;
        }

        const box = element.getBoundingClientRect();
        element.style.setProperty('--spot-x', `${event.clientX - box.left}px`);
        element.style.setProperty('--spot-y', `${event.clientY - box.top}px`);
    });
});

if (navigator.clipboard) {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        const label = button.querySelector('[data-copy-label]');
        const initialLabel = label.textContent;
        let timer = 0;

        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                label.textContent = 'Tersalin';
            } catch {
                label.textContent = 'Gagal menyalin';
            }

            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                label.textContent = initialLabel;
            }, 2000);
        });
    });
}
