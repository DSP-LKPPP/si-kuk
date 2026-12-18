/**
 * Posisi gulir bersama untuk section landing page, dipakai menu navigasi,
 * snap antar-section, dan tautan hash dari halaman lain, agar semuanya
 * berhenti di titik yang sama: tepat di bawah topbar.
 *
 * Strip pendek "Dirancang untuk pengalaman yang lebih baik" (.landing-proof)
 * diperlakukan sebagai pembuka section "Cara kerja": jangkarnya adalah awal strip,
 * sehingga strip dan judul "Cara kerja" tampil bersama sebagai satu layar.
 */

/** Elemen yang menjadi titik berhenti untuk sebuah section. */
export const anchorElementOf = (section) => {
    const previous = section?.previousElementSibling;

    return previous?.classList.contains('landing-proof') ? previous : section;
};

/** Posisi scrollY agar section berada tepat di bawah topbar. */
export const anchorTopOf = (section) => {
    const element = anchorElementOf(section);
    const topbar = document.querySelector('.topbar')?.offsetHeight ?? 0;

    /* Posisi tata letak asli: abaikan transform animasi masuk (mis. elemen yang masih bergeser). */
    let top = 0;

    for (let node = element; node; node = node.offsetParent) {
        top += node.offsetTop;
    }

    return Math.max(0, Math.round(top - topbar));
};

/**
 * @param {HTMLElement} section
 * @param {ScrollBehavior} [behavior]
 */
export const scrollToSection = (section, behavior = 'smooth') => {
    window.scrollTo({ top: anchorTopOf(section), behavior });
};
