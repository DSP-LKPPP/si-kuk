{{--
    Dipasang paling awal di <head> semua halaman autentikasi. Tema dibaca dari
    localStorage SEBELUM halaman dirender, sehingga mode gelap tidak lagi sempat
    berkedip terang. color-scheme membuat latar bawaan browser ikut gelap sejak awal.
--}}
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#f6f8fc" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0c1422" media="(prefers-color-scheme: dark)">
<script>
    (() => {
        let theme = 'system';

        try {
            const saved = localStorage.getItem('kuk-theme');
            theme = ['light', 'dark', 'system'].includes(saved) ? saved : 'system';
        } catch (_) {}

        const root = document.documentElement;
        root.dataset.theme = theme;

        /* Pilihan manual pengguna menang atas preferensi sistem. */
        if (theme !== 'system') {
            root.style.colorScheme = theme;
            document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => {
                meta.setAttribute('content', theme === 'dark' ? '#0c1422' : '#f6f8fc');
            });
        }
    })();
</script>
