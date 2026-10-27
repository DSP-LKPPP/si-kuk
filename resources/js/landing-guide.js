import '../css/landing-guide.css';

const guide = document.querySelector('[data-guide-section]');

if (guide) {
    const room = guide.querySelector('[data-guide-room]');
    const bookButtons = [...guide.querySelectorAll('[data-guide-book]')];
    const moduleSelectors = [...guide.querySelectorAll('[data-guide-select]')];
    const reader = guide.querySelector('[data-guide-reader]');
    const readerPlaceholder = document.getElementById('guideReaderPlaceholder');
    const openBook = guide.querySelector('[data-open-book]');
    const stepsContainer = guide.querySelector('[data-page-copy]');
    const keypointsContainer = guide.querySelector('[data-keypoints-list]');
    const dotsContainer = guide.querySelector('[data-page-dots]');
    const previewButton = guide.querySelector('[data-book-preview]');
    const autoplayPill = guide.querySelector('[data-toggle-autoplay-pill]');
    const autoplayStatusText = guide.querySelector('[data-autoplay-status-text]');
    const autoplayFill = guide.querySelector('[data-autoplay-fill]');
    const actionStatus = guide.querySelector('[data-action-status]');

    // Fullscreen Elements
    const fullscreenToggle = guide.querySelector('[data-reader-fullscreen]');
    const fullscreenActionBtn = guide.querySelector('[data-book-fullscreen-action]');
    const fullscreenSidebar = guide.querySelector('[data-fullscreen-sidebar]');
    const exitFullscreenBtns = [...guide.querySelectorAll('[data-exit-fullscreen]')];
    const fullscreenTitle = guide.querySelector('[data-fullscreen-title]');
    const fullscreenStartBtn = guide.querySelector('[data-sidebar-start]');
    const fullscreenSaveBtn = guide.querySelector('[data-sidebar-save]');
    const fullscreenSaveLabel = guide.querySelector('[data-sidebar-save-label]');
    const fullscreenDownloadBtn = guide.querySelector('[data-sidebar-download]');
    const fullscreenModulePills = [...guide.querySelectorAll('[data-fullscreen-select]')];
    const sidebarStepIndicator = guide.querySelector('[data-sidebar-step-indicator]');
    const sidebarPrevBtn = guide.querySelector('[data-sidebar-previous]');
    const sidebarNextBtn = guide.querySelector('[data-sidebar-next]');
    const sidebarAutoplayBtn = guide.querySelector('[data-sidebar-autoplay]');
    const sidebarAutoplayText = guide.querySelector('[data-sidebar-autoplay-text]');
    const sidebarPauseSvg = guide.querySelector('[data-sidebar-pause]');
    const sidebarPlaySvg = guide.querySelector('[data-sidebar-play]');

    // Dedicated Mobile Fullscreen Topbar Elements
    const mobileFsTopbar = guide.querySelector('.guide-mobile-fs-topbar');
    const mobileFsTitle = guide.querySelector('[data-mobile-fs-title]');
    const mobileFsAutoplayBtn = guide.querySelector('[data-mobile-fs-autoplay]');
    const mobilePauseSvg = guide.querySelector('[data-mobile-pause]');
    const mobilePlaySvg = guide.querySelector('[data-mobile-play]');

    const modules = {
        pengisian: {
            id: 'pengisian',
            label: 'Pengisian Instrumen',
            series: 'MODUL OPERASIONAL 01',
            badge: 'MODUL 01 · STANDAR PENGISIAN',
            title: 'Panduan Pengisian Instrumen Evaluasi',
            subtitle: 'Standar & Verifikasi Respon Peserta',
            readTime: '⏱ 3 mnt baca',
            summaryTitle: 'Standar Kuesioner Peserta',
            summarySub: 'Menjamin kerahasiaan identitas dan validitas respon terhadap kualitas sarana, penguji, dan transparansi uji kompetensi.',
            steps: [
                {
                    number: '01',
                    category: 'Tahap Persiapan',
                    title: 'Verifikasi Sesi & Kode Akses Asesmen',
                    description: 'Akses portal resmi KUK menggunakan akun terdaftar atau memindai kode QR sesi yang disediakan di Tempat Uji Kompetensi (TUK). Pastikan data program, nomor peserta, dan batas waktu pengisian sudah sesuai sebelum memulai pengisian instrumen.',
                    keyPoints: [
                        'Periksa nama program dan kode sesi pada lembar kartu peserta.',
                        'Pastikan koneksi internet stabil; sistem menyimpan draft otomatis setiap 30 detik.',
                    ],
                },
                {
                    number: '02',
                    category: 'Pengisian Instrumen',
                    title: 'Penilaian Objektif pada Seluruh Aspek',
                    description: 'Berikan penilaian secara jujur dan objektif pada butir-butir pertanyaan yang meliputi kesiapan sarana TUK, kecakapan panitia pelaksana, hingga transparansi pelaksanaan. Tanggapan Anda dijamin anonim dan tidak memengaruhi kelulusan.',
                    keyPoints: [
                        'Pilih skala penilaian (1–4) atau opsi respon sesuai kondisi riil di lapangan.',
                        'Tuliskan catatan kualitatif pada kolom saran jika mendapati kendala sarana khusus.',
                    ],
                },
                {
                    number: '03',
                    category: 'Finalisasi & Pengiriman',
                    title: 'Tinjauan Akhir & Tanda Bukti Partisipasi',
                    description: 'Periksa kembali ringkasan jawaban Anda sebelum melakukan konfirmasi akhir. Setelah tombol kirim ditekan, respon akan dienkripsi dan sistem akan menerbitkan tanda bukti pengisian kuesioner digital berbarcode resmi.',
                    keyPoints: [
                        'Data yang telah terkirim dikunci secara permanen demi integritas audit.',
                        'Unduh atau simpan bukti partisipasi digital sebagai dokumentasi kegiatan Anda.',
                    ],
                },
            ],
        },
        tata_kelola: {
            id: 'tata_kelola',
            label: 'Tata Kelola Lapangan',
            series: 'MODUL OPERASIONAL 02',
            badge: 'MODUL 02 · INTEGRITAS LAPANGAN',
            title: 'Tata Kelola & Validasi Integritas',
            subtitle: 'Presensi, Pengawalan Mutu & Berita Acara',
            readTime: '⏱ 4 mnt baca',
            summaryTitle: 'Standar Operasional Lapangan',
            summarySub: 'Pengawalan kepatuhan prosedur TUK, pencocokan presensi peserta, serta mitigasi gangguan teknis secara real-time.',
            steps: [
                {
                    number: '01',
                    category: 'Sinkronisasi Sesi',
                    title: 'Pencocokan Presensi Fisik & Kuota Digital',
                    description: 'Lakukan verifikasi silang antara daftar kehadiran fisik peserta di TUK dengan kuota respon yang terdaftar pada dashboard pengawasan. Pastikan hanya peserta hadir yang menerima akses kuesioner pada sesi yang sedang aktif.',
                    keyPoints: [
                        'Cocokkan jumlah peserta terdaftar dan hadir sebelum sesi kuesioner dibuka.',
                        'Pantau persentase respon masuk secara langsung melalui portal pengawas.',
                    ],
                },
                {
                    number: '02',
                    category: 'Mitigasi Insiden',
                    title: 'Pencatatan Kendala & Pelaporan Real-Time',
                    description: 'Jika terjadi gangguan teknis seperti pemadaman listrik, kendala workstation peserta, atau gangguan jaringan lokal, segera catat kronologi kejadian pada formulir kendala untuk eskalasi cepat ke tim penanganan pusat.',
                    keyPoints: [
                        'Dokumentasikan jam kejadian, durasi gangguan, dan workstation yang terdampak.',
                        'Setiap laporan kendala otomatis diteruskan ke tim penanganan pusat tanpa menunda sesi.',
                    ],
                },
                {
                    number: '03',
                    category: 'Penyelesaian Sesi',
                    title: 'Penguncian Sesi & Berita Acara Digital',
                    description: 'Setelah rentang waktu asesmen selesai, lakukan penutupan sesi secara resmi. Terbitkan Berita Acara Evaluasi Lapangan digital berisikan rekapitulasi kehadiran dan catatan integritas pelaksanaan yang terverifikasi.',
                    keyPoints: [
                        'Verifikasi bahwa seluruh kuesioner aktif telah berstatus submit sebelum penutupan.',
                        'Berita acara digital ditandatangani secara elektronik dan tersimpan di repositori aman.',
                    ],
                },
            ],
        },
        analisis: {
            id: 'analisis',
            label: 'Analisis & Mutu',
            series: 'MODUL OPERASIONAL 03',
            badge: 'MODUL 03 · ANALITIK & KEBIJAKAN',
            title: 'Analisis Laporan & Pengambilan Keputusan',
            subtitle: 'Interpretasi Skor, Butir Kritis & Rekomendasi',
            readTime: '⏱ 3 mnt baca',
            summaryTitle: 'Metodologi Analitik & Audit',
            summarySub: 'Pemetaan skor kepuasan, analisis deviasi respon, serta perumusan rekomendasi standarisasi mutu berkala.',
            steps: [
                {
                    number: '01',
                    category: 'Pembacaan Metrik',
                    title: 'Interpretasi Indeks Asesmen & Tren Kepuasan',
                    description: 'Pelajari skor indeks gabungan (skala 0–100) dan amati grafik tren per sesi. Indeks komprehensif mengukur mutu penyelenggaraan, kecukupan fasilitas TUK, dan kepatuhan prosedur asesmen secara akurat dan transparan.',
                    keyPoints: [
                        'Skor indeks 80 ke atas mencerminkan mutu prima; nilai di bawah 75 memerlukan tinjauan.',
                        'Gunakan komparasi antar-periode untuk mengidentifikasi konsistensi penyelenggaraan.',
                    ],
                },
                {
                    number: '02',
                    category: 'Diagnostik Butir',
                    title: 'Pemetaan Butir Kritis & Segmentasi Aspek',
                    description: 'Gunakan diagram butir dengan indeks terendah untuk menemukan akar kelemahan yang dirasakan responden. Terapkan filter multi-level untuk membedah perbedaan persepsi antar moda pelaksanaan ujian daerah vs online.',
                    keyPoints: [
                        'Fokuskan prioritas intervensi pada 3 butir dengan penilaian paling rendah.',
                        'Analisis sebaran keluhan berdasarkan instansi atau wilayah penyelenggaraan.',
                    ],
                },
                {
                    number: '03',
                    category: 'Tindak Lanjut',
                    title: 'Ekspor Eksekutif & Rekomendasi Kebijakan',
                    description: 'Ekspor hasil laporan dalam format dokumen ringkasan PDF berstandar cetak atau lembar data tabular CSV/Excel. Manfaatkan temuan empiris untuk penyusunan rekomendasi standarisasi asesmen periode berikutnya.',
                    keyPoints: [
                        'Laporan eksekutif siap pakai untuk bahan evaluasi pimpinan dan penjaminan mutu.',
                        'Data tersimpan secara terstruktur untuk mendukung audit akuntabilitas berkala.',
                    ],
                },
            ],
        },
    };

    const readerTitle = guide.querySelector('[data-reader-title]');
    const readerModuleTitle = guide.querySelector('[data-reader-module-title]');
    const readerBadge = guide.querySelector('[data-reader-badge]');
    const pageSeries = guide.querySelector('[data-page-series]');
    const pageTime = guide.querySelector('[data-page-time]');
    const pageCategory = guide.querySelector('[data-page-category]');
    const pageIndicator = guide.querySelector('[data-page-indicator]');
    const pageTitle = guide.querySelector('[data-page-title]');
    const pageNumber = guide.querySelector('[data-page-number]');
    const pageSummaryTitle = guide.querySelector('[data-page-summary-title]');
    const pageSummarySub = guide.querySelector('[data-page-summary-sub]');
    const readingProgress = guide.querySelector('[data-reading-progress]');
    const previousButton = guide.querySelector('[data-page-previous]');
    const nextButton = guide.querySelector('[data-page-next]');
    const closeButton = guide.querySelector('[data-reader-close]');
    const startButton = guide.querySelector('[data-book-start]');
    const saveButton = guide.querySelector('[data-book-save]');
    const downloadButton = guide.querySelector('[data-book-download]');
    const previewLabel = guide.querySelector('[data-preview-label]');
    const previewDescription = guide.querySelector('[data-preview-description]');
    const previewPlayIcon = guide.querySelector('[data-preview-play]');
    const previewPauseIcon = guide.querySelector('[data-preview-pause]');
    const saveLabel = guide.querySelector('[data-save-label]');
    const saveDescription = guide.querySelector('[data-save-description]');
    const illustrations = [...guide.querySelectorAll('[data-illustration]')];

    let activeModule = null;
    let activeStep = 0;
    let isFullscreen = false;
    let autoPlayTimer = null;
    let autoPlayProgressTimer = null;
    let isAutoPlaying = true; // Auto-play active by default!
    const AUTOPLAY_DURATION = 4500; // 4.5 seconds per step

    const getReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const setActionStatus = message => {
        if (actionStatus) {
            actionStatus.textContent = message;
        }
    };

    // =========================================================================
    // AUTO-PLAY CONTROLLER
    // =========================================================================

    const triggerAutoPlayFill = () => {
        if (!autoplayFill) return;
        autoplayFill.style.transition = 'none';
        autoplayFill.style.width = '0%';
        void autoplayFill.offsetWidth;
        if (isAutoPlaying) {
            autoplayFill.style.transition = `width ${AUTOPLAY_DURATION}ms linear`;
            autoplayFill.style.width = '100%';
        }
    };

    const stopAutoPlay = () => {
        if (autoPlayTimer !== null) {
            clearTimeout(autoPlayTimer);
            autoPlayTimer = null;
        }
        if (autoplayFill) {
            autoplayFill.style.transition = 'none';
            autoplayFill.style.width = '0%';
        }
    };

    const scheduleNextAutoPlay = () => {
        stopAutoPlay();
        if (!isAutoPlaying || !activeModule) return;

        triggerAutoPlayFill();

        autoPlayTimer = setTimeout(() => {
            const mod = modules[activeModule];
            if (!mod || !isAutoPlaying) return;

            // Loop to step 1 after step 3, or advance
            if (activeStep >= mod.steps.length - 1) {
                activeStep = 0;
                renderStep('forward');
            } else {
                activeStep += 1;
                renderStep('forward');
            }

            scheduleNextAutoPlay();
        }, AUTOPLAY_DURATION);
    };

    const setAutoPlayState = playing => {
        isAutoPlaying = Boolean(playing);

        if (autoplayStatusText) {
            autoplayStatusText.textContent = isAutoPlaying ? 'Auto-play aktif' : 'Auto-play jeda';
        }
        if (autoplayPill) {
            autoplayPill.classList.toggle('is-paused', !isAutoPlaying);
        }

        if (previewButton) {
            previewButton.setAttribute('aria-pressed', String(isAutoPlaying));
        }
        if (previewLabel) previewLabel.textContent = isAutoPlaying ? 'Pause' : 'Play';
        if (previewDescription) previewDescription.textContent = isAutoPlaying ? 'Jeda putar otomatis' : 'Lanjutkan putar otomatis';
        if (previewPlayIcon) previewPlayIcon.hidden = isAutoPlaying;
        if (previewPauseIcon) previewPauseIcon.hidden = !isAutoPlaying;

        if (sidebarAutoplayBtn) {
            sidebarAutoplayBtn.setAttribute('aria-pressed', String(isAutoPlaying));
        }
        if (sidebarAutoplayText) {
            sidebarAutoplayText.textContent = isAutoPlaying ? 'Auto-play Aktif' : 'Auto-play Jeda';
        }
        if (sidebarPauseSvg) {
            sidebarPauseSvg.hidden = !isAutoPlaying;
        }
        if (sidebarPlaySvg) {
            sidebarPlaySvg.hidden = isAutoPlaying;
        }

        if (mobilePauseSvg) {
            mobilePauseSvg.hidden = !isAutoPlaying;
        }
        if (mobilePlaySvg) {
            mobilePlaySvg.hidden = isAutoPlaying;
        }

        if (isAutoPlaying) {
            scheduleNextAutoPlay();
        } else {
            stopAutoPlay();
        }
    };

    // =========================================================================
    // STEP RENDERING & DOTS
    // =========================================================================

    const renderDots = (total, current) => {
        if (!dotsContainer) return;
        dotsContainer.innerHTML = '';
        for (let i = 0; i < total; i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = `guide-dot ${i === current ? 'is-active' : ''}`;
            dot.setAttribute('aria-label', `Lompat ke langkah ${i + 1}`);
            dot.addEventListener('click', () => {
                if (i !== activeStep) {
                    const direction = i > activeStep ? 'forward' : 'backward';
                    activeStep = i;
                    renderStep(direction);
                    if (isAutoPlaying) scheduleNextAutoPlay();
                }
            });
            dotsContainer.appendChild(dot);
        }
    };

    const renderStep = (direction = 'forward') => {
        const mod = modules[activeModule];
        if (!mod) return;

        const step = mod.steps[activeStep];
        const stepNum = String(activeStep + 1).padStart(2, '0');
        const totalSteps = String(mod.steps.length).padStart(2, '0');

        // Step text
        stepsContainer.innerHTML = `<p class="guide-step-desc">${escapeHtml(step.description)}</p>`;

        // Keypoints list
        if (keypointsContainer && step.keyPoints) {
            keypointsContainer.innerHTML = step.keyPoints
                .map(pt => `<li><span class="bullet-check">✓</span><span>${escapeHtml(pt)}</span></li>`)
                .join('');
        }

        // Meta headers
        if (pageCategory) pageCategory.textContent = step.category;
        if (pageIndicator) pageIndicator.textContent = `Langkah ${stepNum} dari ${totalSteps}`;
        if (pageTitle) pageTitle.textContent = step.title;
        if (pageNumber) pageNumber.textContent = `KUK · ${stepNum}`;
        if (pageSummaryTitle) pageSummaryTitle.textContent = mod.badge;
        if (pageSummarySub) pageSummarySub.textContent = mod.summarySub;
        if (readingProgress) readingProgress.textContent = `${stepNum} / ${totalSteps}`;
        if (sidebarStepIndicator) sidebarStepIndicator.textContent = `Langkah ${stepNum} dari ${totalSteps}`;

        if (previousButton) previousButton.disabled = activeStep === 0;
        if (sidebarPrevBtn) sidebarPrevBtn.disabled = activeStep === 0;
        if (nextButton) {
            const nextLabel = nextButton.querySelector('span');
            if (nextLabel) {
                nextLabel.textContent = activeStep === mod.steps.length - 1 ? 'Ulangi' : 'Berikutnya';
            }
            nextButton.setAttribute('aria-label', activeStep === mod.steps.length - 1 ? 'Ulangi dari langkah awal' : 'Langkah berikutnya');
        }
        if (sidebarNextBtn) {
            const sidebarNextLabel = sidebarNextBtn.querySelector('span');
            if (sidebarNextLabel) {
                sidebarNextLabel.textContent = activeStep === mod.steps.length - 1 ? 'Ulangi' : 'Berikutnya';
            }
        }

        renderDots(mod.steps.length, activeStep);

        // Update Step-Specific Illustration (Each page/step has its own distinct illustration)
        // Query directly from reader to guarantee correct elements whether in parent or portal
        const activeIllustrationId = `${mod.id}_${activeStep + 1}`;
        const currentIllustrations = reader.querySelectorAll('[data-illustration]');
        currentIllustrations.forEach(ill => {
            const isMatch = ill.dataset.illustration === activeIllustrationId;
            if (isMatch) {
                ill.removeAttribute('hidden');
                ill.classList.add('is-active');
            } else {
                ill.setAttribute('hidden', '');
                ill.classList.remove('is-active');
            }
        });

        openBook.classList.remove('is-turning-forward', 'is-turning-backward');
        void openBook.offsetWidth;
        openBook.classList.add(direction === 'backward' ? 'is-turning-backward' : 'is-turning-forward');

        if (isAutoPlaying) {
            triggerAutoPlayFill();
        }
    };

    const updateModuleSelection = modId => {
        bookButtons.forEach(book => {
            const isActive = book.dataset.guideModule === modId;
            book.classList.toggle('is-active', isActive);
            book.setAttribute('aria-pressed', String(isActive));
            book.setAttribute('aria-expanded', String(isActive));
            book.tabIndex = isActive ? 0 : -1;
        });

        moduleSelectors.forEach(selector => {
            selector.setAttribute('aria-pressed', String(selector.dataset.guideSelect === modId));
        });

        fullscreenModulePills.forEach(pill => {
            const isActive = pill.dataset.fullscreenSelect === modId;
            pill.setAttribute('aria-pressed', String(isActive));
            pill.classList.toggle('is-active', isActive);
        });

        const mod = modules[modId];
        if (mobileFsTitle && mod) {
            mobileFsTitle.textContent = `${mod.series} · ${mod.label}`;
        }
    };

    // =========================================================================
    // TRUE FULLSCREEN CONTROLLER
    // =========================================================================

    const setFullscreenState = active => {
        isFullscreen = Boolean(active);

        // DOM Portaling: Escape stacking context of .guide-room and ancestors to body
        if (isFullscreen) {
            if (reader.parentElement !== document.body) {
                document.body.appendChild(reader);
            }
        } else {
            if (readerPlaceholder && readerPlaceholder.parentNode && reader.parentElement === document.body) {
                readerPlaceholder.parentNode.insertBefore(reader, readerPlaceholder);
            }
        }

        reader.classList.toggle('is-fullscreen', isFullscreen);
        document.body.classList.toggle('guide-fullscreen-locked', isFullscreen);

        if (fullscreenSidebar) {
            fullscreenSidebar.hidden = !isFullscreen;
        }

        if (mobileFsTopbar) {
            mobileFsTopbar.hidden = !isFullscreen;
        }

        if (fullscreenToggle) {
            fullscreenToggle.setAttribute('aria-pressed', String(isFullscreen));
            const iconExpand = fullscreenToggle.querySelector('.icon-expand');
            const iconContract = fullscreenToggle.querySelector('.icon-contract');
            const label = fullscreenToggle.querySelector('.tool-label');
            if (iconExpand) iconExpand.hidden = isFullscreen;
            if (iconContract) iconContract.hidden = !isFullscreen;
            if (label) label.textContent = isFullscreen ? 'Tutup Layar Penuh' : 'Layar Penuh';
            fullscreenToggle.title = isFullscreen ? 'Keluar mode layar penuh (Esc)' : 'Buka mode layar penuh (F)';
        }

        if (fullscreenActionBtn) {
            const strong = fullscreenActionBtn.querySelector('strong');
            const small = fullscreenActionBtn.querySelector('small');
            if (strong) strong.textContent = isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh';
            if (small) small.textContent = isFullscreen ? 'Kembali ke tampilan standar' : 'Buka kanvas baca imersif';
        }

        if (activeModule && isFullscreen) {
            fullscreenModulePills.forEach(pill => {
                const isActive = pill.dataset.fullscreenSelect === activeModule;
                pill.setAttribute('aria-pressed', String(isActive));
                pill.classList.toggle('is-active', isActive);
            });
        }

        setActionStatus(isFullscreen ? 'Mode layar penuh aktif. Klik "Keluar Layar Penuh" atau tekan Esc untuk keluar.' : 'Kembali ke tampilan normal.');
    };

    const requestTrueFullscreen = async () => {
        // Move to document.body and activate viewport glassy overlay FIRST
        setFullscreenState(true);

        // Then optionally enhance with native browser full screen if available
        try {
            if (reader.requestFullscreen) {
                await reader.requestFullscreen();
            } else if (reader.webkitRequestFullscreen) {
                await reader.webkitRequestFullscreen();
            } else if (document.documentElement.requestFullscreen) {
                await document.documentElement.requestFullscreen();
            }
        } catch (e) {
            // Viewport fixed overlay is already active on document.body, fallback is 100% seamless
            console.warn('Native requestFullscreen optional fallback:', e);
        }
    };

    const exitTrueFullscreen = async () => {
        try {
            if (document.fullscreenElement || document.webkitFullscreenElement) {
                if (document.exitFullscreen) {
                    await document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    await document.webkitExitFullscreen();
                }
            }
        } catch (e) {
            console.warn('exitFullscreen error:', e);
        }
        setFullscreenState(false);

        // When exiting fullscreen, close the reader and reset book covers to normal shelf state
        closeReader();
    };

    const toggleFullscreen = () => {
        if (isFullscreen) {
            exitTrueFullscreen();
        } else {
            requestTrueFullscreen();
        }
    };

    // Native browser fullscreen change listener
    ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(evt => {
        document.addEventListener(evt, () => {
            const hasNativeFullscreen = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            if (!hasNativeFullscreen && isFullscreen) {
                closeReader();
            }
        });
    });

    // =========================================================================
    // OPEN / CLOSE READER
    // =========================================================================

    const openReader = modId => {
        const mod = modules[modId];
        const selectedBook = bookButtons.find(book => book.dataset.guideModule === modId);

        if (!mod) return;

        activeModule = modId;
        activeStep = 0;
        room.dataset.expanded = 'true';
        reader.hidden = false;
        reader.inert = false;
        reader.setAttribute('aria-hidden', 'false');
        reader.dataset.readerModule = modId;

        if (readerTitle) readerTitle.textContent = mod.title;
        if (readerModuleTitle) readerModuleTitle.textContent = mod.title;
        if (fullscreenTitle) fullscreenTitle.textContent = `${mod.series} • ${mod.title}`;
        if (mobileFsTitle) mobileFsTitle.textContent = `${mod.series} • ${mod.label}`;
        if (readerBadge) readerBadge.textContent = mod.badge;
        if (pageSeries) pageSeries.textContent = mod.series;
        if (pageTime) pageTime.textContent = mod.readTime;
        if (pageSummaryTitle) pageSummaryTitle.textContent = mod.summaryTitle;
        if (pageSummarySub) pageSummarySub.textContent = mod.summarySub;

        setActionStatus('');

        updateModuleSelection(modId);
        loadSavedState(modId);
        renderStep();

        if (selectedBook) {
            const bookBounds = selectedBook.getBoundingClientRect();
            const readerBounds = reader.getBoundingClientRect();
            const originX = ((bookBounds.left + bookBounds.width / 2 - readerBounds.left) / Math.max(readerBounds.width, 1)) * 100;
            const originY = ((bookBounds.top + bookBounds.height / 2 - readerBounds.top) / Math.max(readerBounds.height, 1)) * 100;
            reader.style.setProperty('--guide-reader-origin', `${originX}% ${originY}%`);
        }

        // Allow book cover to swing open gracefully in 3D perspective before launching into reader
        setTimeout(() => {
            reader.classList.remove('is-closing');
            reader.classList.add('is-open');
            closeButton?.focus({ preventScroll: true });

            // Start auto-play by default on open!
            setAutoPlayState(true);

            // Display in full screen
            requestTrueFullscreen();
        }, getReducedMotion() ? 0 : 280);
    };

    const closeReader = (message = '') => {
        if (!activeModule || reader.hidden) return;

        stopAutoPlay();
        if (isFullscreen) {
            exitTrueFullscreen();
        }

        reader.classList.remove('is-open');
        reader.classList.add('is-closing');
        reader.setAttribute('aria-hidden', 'true');
        reader.inert = true;
        room.dataset.expanded = 'false';

        bookButtons.forEach(book => {
            book.classList.remove('is-active', 'is-opening');
            book.setAttribute('aria-pressed', 'false');
            book.setAttribute('aria-expanded', 'false');
            book.tabIndex = 0;
            // Force cover back to resting state
            const cover = book.querySelector('.guide-book-cover');
            if (cover) {
                cover.style.transform = '';
            }
        });
        moduleSelectors.forEach(selector => selector.setAttribute('aria-pressed', 'false'));
        fullscreenModulePills.forEach(pill => pill.setAttribute('aria-pressed', 'false'));

        if (message) setActionStatus(message);

        const lastMod = activeModule;
        setTimeout(() => {
            reader.hidden = true;
            reader.classList.remove('is-closing');
            reader.removeAttribute('data-reader-module');
            activeModule = null;
            activeStep = 0;
            bookButtons.find(book => book.dataset.guideModule === lastMod)?.focus();
        }, getReducedMotion() ? 0 : 400);
    };

    const advanceStep = direction => {
        const mod = modules[activeModule];
        if (!mod) return;

        if (direction === 'backward') {
            if (activeStep > 0) {
                activeStep -= 1;
                renderStep('backward');
            }
        } else {
            if (activeStep >= mod.steps.length - 1) {
                activeStep = 0;
                renderStep('forward');
            } else {
                activeStep += 1;
                renderStep('forward');
            }
        }

        if (isAutoPlaying) {
            scheduleNextAutoPlay();
        }
    };

    // =========================================================================
    // SAVED BOOKMARKS & DOWNLOAD
    // =========================================================================

    const setSavedState = (modId, isSaved) => {
        if (!saveButton) return true;
        saveButton.setAttribute('aria-pressed', String(isSaved));
        if (saveLabel) saveLabel.textContent = isSaved ? 'Modul tersimpan' : 'Simpan modul';
        if (saveDescription) saveDescription.textContent = isSaved ? 'Tersimpan di daftar baca' : 'Tandai untuk dibaca nanti';
        if (fullscreenSaveLabel) fullscreenSaveLabel.textContent = isSaved ? 'Tersimpan' : 'Simpan Modul';

        try {
            if (isSaved) {
                window.localStorage.setItem(`kuk-guide-module-${modId}`, 'saved');
            } else {
                window.localStorage.removeItem(`kuk-guide-module-${modId}`);
            }
        } catch (e) {
            setActionStatus('Penyimpanan browser tidak aktif. Modul hanya tersimpan selama sesi ini.');
            return false;
        }

        return true;
    };

    const loadSavedState = modId => {
        if (!saveButton) return true;
        try {
            const isSaved = window.localStorage.getItem(`kuk-guide-module-${modId}`) === 'saved';
            saveButton.setAttribute('aria-pressed', String(isSaved));
            if (saveLabel) saveLabel.textContent = isSaved ? 'Modul tersimpan' : 'Simpan modul';
            if (saveDescription) saveDescription.textContent = isSaved ? 'Tersimpan di daftar baca' : 'Tandai untuk dibaca nanti';
            if (fullscreenSaveLabel) fullscreenSaveLabel.textContent = isSaved ? 'Tersimpan' : 'Simpan Modul';
            return true;
        } catch (e) {
            saveButton.setAttribute('aria-pressed', 'false');
            if (saveLabel) saveLabel.textContent = 'Simpan modul';
            if (saveDescription) saveDescription.textContent = 'Tandai untuk dibaca nanti';
            if (fullscreenSaveLabel) fullscreenSaveLabel.textContent = 'Simpan Modul';
            return false;
        }
    };

    const escapeHtml = value => String(value || '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[c]);

    const downloadEbook = () => {
        if (!activeModule) return;
        const mod = modules[activeModule];

        const stepsMarkup = mod.steps.map((st, i) => `
            <article class="doc-card">
                <div class="doc-badge">${escapeHtml(st.category)} · Langkah ${st.number}</div>
                <h2>${escapeHtml(st.title)}</h2>
                <p class="doc-desc">${escapeHtml(st.description)}</p>
                <div class="doc-keypoints">
                    <strong>Poin Penting Operasional:</strong>
                    <ul>
                        ${st.keyPoints.map(k => `<li>${escapeHtml(k)}</li>`).join('')}
                    </ul>
                </div>
            </article>
        `).join('');

        const documentMarkup = `<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${escapeHtml(mod.title)} · Dokumentasi KUK</title>
<style>
:root{--ink:#0f172a;--muted:#475569;--brand:#2563eb;--bg:#f8fafc;--card:#ffffff;--border:#e2e8f0}
body{max-width:820px;margin:40px auto;padding:0 24px;color:var(--ink);background:var(--bg);font:16px/1.7 Inter,system-ui,sans-serif}
header{padding-bottom:28px;border-bottom:2px solid var(--border)}
.eyebrow{color:var(--brand);font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
h1{font-size:28px;margin:10px 0 6px;line-height:1.25}
.subtitle{color:var(--muted);font-size:15px;margin:0}
main{margin-top:32px}
.doc-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:26px 28px;margin-bottom:24px;box-shadow:0 4px 12px rgba(0,0,0,0.03)}
.doc-badge{display:inline-block;padding:4px 10px;background:#eff6ff;color:var(--brand);font-size:11px;font-weight:750;border-radius:6px;margin-bottom:12px}
.doc-card h2{font-size:20px;margin:0 0 10px;color:var(--ink)}
.doc-desc{margin:0 0 18px;color:var(--muted);line-height:1.7}
.doc-keypoints{padding:14px 18px;background:#f1f5f9;border-left:4px solid var(--brand);border-radius:6px;font-size:13.5px}
.doc-keypoints strong{display:block;margin-bottom:6px;color:var(--ink)}
.doc-keypoints ul{margin:0;padding-left:20px}
.doc-keypoints li{margin-bottom:4px}
footer{margin-top:40px;padding-top:20px;border-top:1px solid var(--border);color:var(--muted);font-size:13px;display:flex;justify-content:space-between}
@media print{body{margin:0;padding:20px;background:#fff}.doc-card{box-shadow:none;break-inside:avoid}}
</style>
</head>
<body>
<header>
    <div class="eyebrow">${escapeHtml(mod.series)}</div>
    <h1>${escapeHtml(mod.title)}</h1>
    <p class="subtitle">${escapeHtml(mod.subtitle)}</p>
</header>
<main>${stepsMarkup}</main>
<footer>
    <span>Platform Kuesioner Digital KUK · LKPP RI</span>
    <span>Dicetak pada ${new Date().toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' })}</span>
</footer>
</body>
</html>`;

        const downloadUrl = URL.createObjectURL(new Blob([documentMarkup], { type: 'text/html;charset=utf-8' }));
        const downloadLink = document.createElement('a');
        downloadLink.href = downloadUrl;
        downloadLink.download = `Panduan-${activeModule}-KUK.html`;
        downloadLink.hidden = true;
        document.body.append(downloadLink);
        downloadLink.click();
        downloadLink.remove();
        setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        setActionStatus('Dokumen modul berhasil diunduh. Anda dapat langsung membuka atau mencetaknya.');
    };

    // =========================================================================
    // EVENT BINDINGS
    // =========================================================================

    bookButtons.forEach(book => {
        book.addEventListener('click', () => {
            openReader(book.dataset.guideModule);
        });
    });

    moduleSelectors.forEach((selector, index) => {
        selector.addEventListener('click', () => {
            openReader(selector.dataset.guideSelect);
        });

        selector.addEventListener('keydown', event => {
            let nextIndex = index;
            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % moduleSelectors.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + moduleSelectors.length) % moduleSelectors.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = moduleSelectors.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            moduleSelectors[nextIndex].focus();
            openReader(moduleSelectors[nextIndex].dataset.guideSelect);
        });
    });

    previousButton?.addEventListener('click', () => advanceStep('backward'));
    nextButton?.addEventListener('click', () => advanceStep('forward'));
    closeButton?.addEventListener('click', () => closeReader());

    fullscreenToggle?.addEventListener('click', toggleFullscreen);
    fullscreenActionBtn?.addEventListener('click', toggleFullscreen);
    exitFullscreenBtns.forEach(btn => {
        btn.addEventListener('click', () => closeReader());
    });

    mobileFsAutoplayBtn?.addEventListener('click', () => setAutoPlayState(!isAutoPlaying));

    sidebarPrevBtn?.addEventListener('click', () => advanceStep('backward'));
    sidebarNextBtn?.addEventListener('click', () => advanceStep('forward'));
    sidebarAutoplayBtn?.addEventListener('click', () => setAutoPlayState(!isAutoPlaying));

    fullscreenStartBtn?.addEventListener('click', () => {
        activeStep = 0;
        renderStep('backward');
        if (isAutoPlaying) scheduleNextAutoPlay();
        setActionStatus('Modul siap dibaca dari langkah awal.');
    });

    fullscreenSaveBtn?.addEventListener('click', () => {
        if (activeModule) {
            const isSaved = saveButton ? saveButton.getAttribute('aria-pressed') !== 'true' : true;
            const wasPersisted = setSavedState(activeModule, isSaved);
            if (wasPersisted) {
                setActionStatus(isSaved ? 'Modul disimpan ke daftar tersimpan.' : 'Modul dihapus dari daftar tersimpan.');
            }
        }
    });

    fullscreenDownloadBtn?.addEventListener('click', downloadEbook);

    fullscreenModulePills.forEach(pill => {
        pill.addEventListener('click', () => {
            const modId = pill.dataset.fullscreenSelect;
            if (modId && modId !== activeModule) {
                openReader(modId);
            }
        });
    });

    autoplayPill?.addEventListener('click', () => {
        setAutoPlayState(!isAutoPlaying);
    });

    previewButton?.addEventListener('click', () => {
        setAutoPlayState(!isAutoPlaying);
    });

    startButton?.addEventListener('click', () => {
        activeStep = 0;
        renderStep('backward');
        if (isAutoPlaying) scheduleNextAutoPlay();
        setActionStatus('Modul siap dibaca dari langkah awal.');
    });

    saveButton?.addEventListener('click', () => {
        if (activeModule) {
            const isSaved = saveButton.getAttribute('aria-pressed') !== 'true';
            const wasPersisted = setSavedState(activeModule, isSaved);
            if (wasPersisted) {
                setActionStatus(isSaved ? 'Modul disimpan ke daftar tersimpan.' : 'Modul dihapus dari daftar tersimpan.');
            }
        }
    });

    downloadButton?.addEventListener('click', downloadEbook);

    // Keyboard Shortcuts
    window.addEventListener('keydown', event => {
        if (!activeModule) return;

        if (event.key === 'Escape') {
            closeReader();
        } else if ((event.key === 'f' || event.key === 'F') && !event.ctrlKey && !event.metaKey && !event.altKey) {
            const isEditing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);
            if (!isEditing) {
                event.preventDefault();
                toggleFullscreen();
            }
        } else if (event.key === 'ArrowRight') {
            advanceStep('forward');
        } else if (event.key === 'ArrowLeft') {
            advanceStep('backward');
        } else if (event.key === ' ' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            event.preventDefault();
            setAutoPlayState(!isAutoPlaying);
        }
    });

    // =========================================================================
    // SCROLL-DRIVEN SCRUB CHOREOGRAPHY (Synced with user's scroll)
    // =========================================================================

    let scrollFrame = 0;
    const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const clamp = (val, min = 0, max = 1) => Math.min(max, Math.max(min, val));
    const easeOutCubic = x => 1 - Math.pow(1 - x, 3);
    const easeInOutCubic = x => x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;

    const updateGuideScroll = () => {
        scrollFrame = 0;
        if (!guide) return;

        const books = [...guide.querySelectorAll('[data-guide-book]')];

        if (reducedMotionQuery.matches) {
            guide.classList.add('is-settled');
            guide.style.setProperty('--guide-heading-opacity', '1');
            guide.style.setProperty('--guide-heading-y', '0px');
            guide.style.setProperty('--guide-heading-blur', '0px');
            guide.style.setProperty('--guide-heading-pointer', 'auto');
            guide.style.setProperty('--guide-ambient-opacity', '0.75');
            guide.style.setProperty('--guide-ambient-scale', '1');
            guide.style.setProperty('--guide-books-pointer', 'auto');
            books.forEach(b => {
                b.style.setProperty('--book-drop-y', '0px');
                b.style.setProperty('--book-pack-mult', '0');
                b.style.setProperty('--book-swivel-angle', '0deg');
                b.style.setProperty('--book-cover-angle', '-10deg');
                b.style.setProperty('--book-opacity', '1');
                b.style.setProperty('--spine-opacity', '0');
                b.style.setProperty('--cover-opacity', '1');
            });
            return;
        }

        const guideTop = guide.getBoundingClientRect().top + window.scrollY;
        // Total scroll range to scrub through (smooth ~680px range)
        const scrollRange = Math.max(guide.offsetHeight - window.innerHeight, 500);
        const progress = clamp((window.scrollY - guideTop) / scrollRange);

        // 1. Drop Phase (progress 0.00 -> 0.40):
        // Books drop from above (-180px) closed with 3D spines facing directly at user
        const dropRaw = clamp(progress / 0.40);
        const dropEased = easeOutCubic(dropRaw);
        const dropY = -180 * (1 - dropEased);
        const bookOpacity = clamp(dropRaw * 2.8);

        // 2. Spread Phase (progress 0.35 -> 0.65):
        // Spines spread outward from tight center pack to shelf columns
        const spreadRaw = clamp((progress - 0.35) / 0.30);
        const spreadEased = easeInOutCubic(spreadRaw);
        const packMult = 1 - spreadEased;

        // 3. Morph/Transition from Spine to Full Front Cover (progress 0.42 -> 0.70):
        // Spine fades out while full front cover smoothly appears as books spread to shelves
        const morphRaw = clamp((progress - 0.42) / 0.28);
        const morphEased = easeInOutCubic(morphRaw);
        const spineOpacity = clamp(1 - morphEased);
        const coverOpacity = morphEased;
        const swivelAngle = 0;

        // 4. Smooth Realistic Cover Open Phase (progress 0.65 -> 0.95):
        // Covers swing open gracefully from 0deg (closed) to -16deg (natural open perspective)
        const coverRaw = clamp((progress - 0.65) / 0.30);
        const coverEased = easeOutCubic(coverRaw);
        const coverAngle = -16 * coverEased;

        // 5. Title & Heading Reveal Phase (progress 0.15 -> 0.68):
        // Starts earlier with soft transition to eliminate awkward empty whitespace
        const headingRaw = clamp((progress - 0.15) / 0.53);
        const headingEased = easeOutCubic(headingRaw);
        const headingOpacity = headingEased;
        const headingY = 24 * (1 - headingEased);
        const headingBlur = 4 * (1 - headingEased);
        const headingPointer = headingRaw >= 0.85 ? 'auto' : 'none';

        // 6. Ambient Rail Glow
        const ambientOpacity = 0.35 + (0.45 * coverEased);
        const ambientScale = 0.95 + (0.1 * coverEased);

        // Apply dynamically to CSS custom properties
        guide.style.setProperty('--guide-heading-opacity', String(headingOpacity));
        guide.style.setProperty('--guide-heading-y', `${headingY}px`);
        guide.style.setProperty('--guide-heading-blur', `${headingBlur}px`);
        guide.style.setProperty('--guide-heading-pointer', headingPointer);
        guide.style.setProperty('--guide-ambient-opacity', String(ambientOpacity));
        guide.style.setProperty('--guide-ambient-scale', String(ambientScale));
        guide.style.setProperty('--guide-books-pointer', progress >= 0.90 ? 'auto' : 'none');

        books.forEach(b => {
            b.style.setProperty('--book-drop-y', `${dropY}px`);
            b.style.setProperty('--book-pack-mult', String(packMult));
            b.style.setProperty('--book-swivel-angle', `${swivelAngle}deg`);
            b.style.setProperty('--book-cover-angle', `${coverAngle}deg`);
            b.style.setProperty('--book-opacity', String(bookOpacity));
            b.style.setProperty('--spine-opacity', String(spineOpacity));
            b.style.setProperty('--cover-opacity', String(coverOpacity));
        });

        const isSettled = progress >= 0.92;
        guide.classList.toggle('is-settled', isSettled);
    };

    const requestGuideScrollUpdate = () => {
        if (!scrollFrame) {
            scrollFrame = window.requestAnimationFrame(updateGuideScroll);
        }
    };

    window.addEventListener('scroll', requestGuideScrollUpdate, { passive: true });
    window.addEventListener('resize', requestGuideScrollUpdate, { passive: true });
    updateGuideScroll();
}
