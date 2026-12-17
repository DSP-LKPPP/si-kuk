import '../css/landing-story.css';
import { observeEnterExit, splitWords } from './landing-reveal.js';

/**
 * Tumpukan kartu "Sederhana dari awal".
 *
 * Kartu teratas bisa diseret/digeser: ke bawah atau ke kiri untuk kartu berikutnya,
 * ke atas atau ke kanan untuk kartu sebelumnya. Kartu yang pergi turun lalu
 * terselip ke dasar tumpukan. Garis penjelas menghubungkan kartu teratas
 * dengan keterangannya dan digambar ulang setiap kali kartu berganti.
 */
const deck = document.querySelector('[data-story-deck]');

if (deck) {
    const stage = deck.querySelector('[data-deck-stage]');
    const cards = [...deck.querySelectorAll('[data-deck-card]')];
    const dots = [...deck.querySelectorAll('[data-deck-dot]')];
    const note = deck.querySelector('[data-deck-note]');
    const labelElement = deck.querySelector('[data-deck-label]');
    const captionElement = deck.querySelector('[data-deck-caption]');
    const currentElement = deck.querySelector('[data-deck-current]');
    const anchor = deck.querySelector('[data-deck-anchor]');
    const leader = deck.querySelector('[data-deck-leader]');
    const leaderPath = leader?.querySelector('path');
    const leaderEnd = leader?.querySelector('circle');
    const toggleButton = deck.querySelector('[data-deck-toggle]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

    const total = cards.length;
    const callout = deck.querySelector('.deck-callout');
    const swipeThreshold = 70;

    /**
     * Durasi dibaca dari CSS agar desktop dan mobile bisa berbeda, dalam milidetik.
     * Browser dapat menormalkan "5200ms" menjadi "5.2s", jadi satuannya wajib dibaca.
     */
    const readDuration = (property, fallback) => {
        const match = getComputedStyle(deck).getPropertyValue(property).trim().match(/^(-?[\d.]+)(ms|s)$/i);

        if (!match) {
            return fallback;
        }

        const value = Number.parseFloat(match[1]) * (match[2].toLowerCase() === 's' ? 1000 : 1);

        return value > 0 ? value : fallback;
    };

    let activeIndex = 0;
    let isAnimating = false;
    let isAutoplayEnabled = !reducedMotion.matches;
    let isInView = false;
    let isCalloutVisible = false;
    let isHovering = false;
    let hasFocusInside = false;
    let hasBeenDealt = false;
    let autoplayTimer = 0;
    let leaderTimer = 0;
    let leaderFrame = 0;
    let drag = null;

    const positionOf = (index) => (index - activeIndex + total) % total;
    const pad = (value) => String(value).padStart(2, '0');

    const render = () => {
        cards.forEach((card, index) => {
            const position = positionOf(index);
            card.dataset.pos = String(position);
            card.setAttribute('aria-hidden', String(position !== 0));
        });

        dots.forEach((dot, index) => {
            const isActive = index === activeIndex;
            dot.classList.toggle('is-active', isActive);

            if (isActive) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });

        const activeCard = cards[activeIndex];
        labelElement.textContent = activeCard.dataset.label ?? '';
        captionElement.textContent = activeCard.dataset.caption ?? '';
        currentElement.textContent = pad(activeIndex + 1);

        note.classList.remove('is-changing');
        void note.offsetWidth;
        note.classList.add('is-changing');
    };

    /** Menggambar garis siku dari titik pada kartu teratas ke penanda keterangan. */
    const drawLeader = () => {
        if (!leader || !leaderPath || !anchor) {
            return;
        }

        const pin = cards[activeIndex].querySelector('[data-deck-pin]');
        const box = deck.getBoundingClientRect();
        const pinBox = pin.getBoundingClientRect();
        const anchorBox = anchor.getBoundingClientRect();
        const startX = pinBox.left + (pinBox.width / 2) - box.left;
        const startY = pinBox.top + (pinBox.height / 2) - box.top;
        let endX;
        let endY;
        let path;

        if (anchorBox.left - startX - box.left > 60) {
            endX = anchorBox.left - box.left - 6;
            endY = anchorBox.top + (anchorBox.height / 2) - box.top;
            const span = endX - startX;
            const bendStart = startX + (span * 0.28);
            const bendEnd = startX + (span * 0.52);
            path = `M${startX} ${startY} L${bendStart} ${startY} L${bendEnd} ${endY} L${endX} ${endY}`;
        } else {
            endX = anchorBox.left + (anchorBox.width / 2) - box.left;
            endY = anchorBox.top - box.top - 6;
            const middleY = startY + ((endY - startY) * 0.5);
            path = `M${startX} ${startY} L${startX} ${middleY} L${endX} ${middleY} L${endX} ${endY}`;
        }

        leader.setAttribute('viewBox', `0 0 ${box.width} ${box.height}`);
        leaderPath.setAttribute('d', path);
        leaderEnd?.setAttribute('cx', String(endX));
        leaderEnd?.setAttribute('cy', String(endY));
    };

    /**
     * Selama garis tampil, ujungnya mengikuti titik pada kartu teratas
     * (kartu masih bisa bergeser karena transisi, efek miring, atau tata letak).
     */
    const followLeader = () => {
        leaderFrame = 0;

        if (!deck.classList.contains('is-linked') || !isInView) {
            return;
        }

        drawLeader();
        leaderFrame = window.requestAnimationFrame(followLeader);
    };

    const hideLeader = () => {
        window.clearTimeout(leaderTimer);
        window.cancelAnimationFrame(leaderFrame);
        leaderFrame = 0;
        deck.classList.remove('is-linked');
    };

    const showLeader = (delay = 0) => {
        window.clearTimeout(leaderTimer);
        leaderTimer = window.setTimeout(() => {
            drawLeader();
            deck.classList.add('is-linked');

            if (!leaderFrame) {
                leaderFrame = window.requestAnimationFrame(followLeader);
            }
        }, delay);
    };

    const canAutoplay = () => isAutoplayEnabled
        && isInView
        && isCalloutVisible
        && hasBeenDealt
        && !isHovering
        && !hasFocusInside
        && !drag
        && !isAnimating
        && !document.hidden
        && !reducedMotion.matches;

    const scheduleAutoplay = () => {
        window.clearTimeout(autoplayTimer);
        const shouldPlay = canAutoplay();
        deck.classList.remove('is-playing');

        if (!shouldPlay) {
            return;
        }

        void deck.offsetWidth;
        deck.classList.add('is-playing');
        autoplayTimer = window.setTimeout(() => goTo(activeIndex + 1, 'next'), readDuration('--deck-delay', 5200));
    };

    const clearDragOffset = (card) => {
        card.style.removeProperty('--dx');
        card.style.removeProperty('--dy');
        card.style.removeProperty('--dr');
    };

    const finishTransition = (card, className) => {
        card.classList.remove(className);
        clearDragOffset(card);
        isAnimating = false;
        showLeader(60);
        scheduleAutoplay();
    };

    /**
     * @param {number} targetIndex
     * @param {'next'|'prev'} direction
     */
    function goTo(targetIndex, direction) {
        const nextIndex = ((targetIndex % total) + total) % total;

        if (isAnimating || nextIndex === activeIndex) {
            return;
        }

        window.clearTimeout(autoplayTimer);
        deck.classList.remove('is-playing');
        hideLeader();

        const outgoingCard = cards[activeIndex];
        const incomingCard = cards[nextIndex];
        const movingCard = direction === 'next' ? outgoingCard : incomingCard;
        const className = direction === 'next' ? 'is-sending' : 'is-returning';

        activeIndex = nextIndex;

        if (direction === 'prev') {
            clearDragOffset(outgoingCard);
        }

        if (reducedMotion.matches) {
            render();
            clearDragOffset(outgoingCard);
            showLeader();
            scheduleAutoplay();

            return;
        }

        isAnimating = true;
        movingCard.classList.remove('is-dragging');
        movingCard.classList.add(className);
        render();

        let isDone = false;
        const done = () => {
            if (isDone) {
                return;
            }

            isDone = true;
            movingCard.removeEventListener('animationend', onAnimationEnd);
            finishTransition(movingCard, className);
        };
        const onAnimationEnd = (event) => {
            if (event.target === movingCard) {
                done();
            }
        };

        movingCard.addEventListener('animationend', onAnimationEnd);
        window.setTimeout(done, readDuration('--deck-move', 820) + 300);
    }

    const setAutoplay = (isEnabled) => {
        isAutoplayEnabled = isEnabled;
        toggleButton?.setAttribute('aria-pressed', String(isEnabled));
        toggleButton?.setAttribute('aria-label', isEnabled ? 'Jeda putar otomatis' : 'Putar otomatis');
        scheduleAutoplay();
    };

    /**
     * Begitu pengunjung berpindah kartu sendiri, putar otomatis dihentikan
     * agar kartu yang sedang dibaca tidak tiba-tiba berganti.
     */
    const navigateManually = (targetIndex, direction) => {
        if (isAnimating) {
            return;
        }

        setAutoplay(false);
        goTo(targetIndex, direction);
    };

    const next = () => navigateManually(activeIndex + 1, 'next');
    const previous = () => navigateManually(activeIndex - 1, 'prev');

    /* ---------- Tombol & papan ketik ---------- */

    deck.querySelector('[data-deck-next]')?.addEventListener('click', next);
    deck.querySelector('[data-deck-prev]')?.addEventListener('click', previous);

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            const position = positionOf(index);

            if (position === 0) {
                return;
            }

            navigateManually(index, position === 1 ? 'next' : 'prev');
        });
    });

    toggleButton?.addEventListener('click', () => setAutoplay(!isAutoplayEnabled));

    stage.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
            event.preventDefault();
            next();
        } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
            event.preventDefault();
            previous();
        }
    });

    /* Kartu yang mengintip di belakang bisa diklik untuk dimajukan. */
    cards.forEach((card, index) => {
        card.addEventListener('click', () => {
            if (card.dataset.dragged === 'true') {
                delete card.dataset.dragged;

                return;
            }

            const position = positionOf(index);

            if (position !== 0) {
                navigateManually(index, position === 1 ? 'next' : 'prev');
            }
        });
    });

    /* ---------- Seret & geser ---------- */

    stage.addEventListener('pointerdown', (event) => {
        const card = event.target.closest('[data-deck-card]');

        if (!card || card !== cards[activeIndex] || isAnimating || event.button !== 0) {
            return;
        }

        drag = { card, pointerId: event.pointerId, startX: event.clientX, startY: event.clientY, deltaX: 0, deltaY: 0, moved: false };
        card.setPointerCapture(event.pointerId);
        window.clearTimeout(autoplayTimer);
        deck.classList.remove('is-playing');
    });

    stage.addEventListener('pointermove', (event) => {
        if (!drag) {
            if (finePointer.matches && !isAnimating) {
                const box = stage.getBoundingClientRect();
                const relativeX = ((event.clientX - box.left) / box.width) - 0.5;
                const relativeY = ((event.clientY - box.top) / box.height) - 0.5;
                stage.style.setProperty('--stage-tilt-x', `${(-relativeY * 7).toFixed(2)}deg`);
                stage.style.setProperty('--stage-tilt-y', `${(relativeX * 9).toFixed(2)}deg`);

                const cardBox = cards[activeIndex].getBoundingClientRect();
                stage.style.setProperty('--glare-x', `${(((event.clientX - cardBox.left) / cardBox.width) * 100).toFixed(1)}%`);
                stage.style.setProperty('--glare-y', `${(((event.clientY - cardBox.top) / cardBox.height) * 100).toFixed(1)}%`);
            }

            return;
        }

        if (event.pointerId !== drag.pointerId) {
            return;
        }

        drag.deltaX = event.clientX - drag.startX;
        drag.deltaY = event.clientY - drag.startY;

        if (!drag.moved && Math.hypot(drag.deltaX, drag.deltaY) < 6) {
            return;
        }

        if (!drag.moved) {
            drag.moved = true;
            drag.card.classList.add('is-dragging');
            hideLeader();
        }

        drag.card.style.setProperty('--dx', `${drag.deltaX}px`);
        drag.card.style.setProperty('--dy', `${drag.deltaY}px`);
        drag.card.style.setProperty('--dr', `${(drag.deltaX * 0.06).toFixed(2)}deg`);
    });

    const endDrag = (event) => {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }

        const { card, deltaX, deltaY, moved } = drag;
        drag = null;

        if (!moved) {
            scheduleAutoplay();

            return;
        }

        card.dataset.dragged = 'true';
        window.setTimeout(() => delete card.dataset.dragged, 0);

        const isVertical = Math.abs(deltaY) > Math.abs(deltaX);
        const isClearSwipe = event.pointerType === 'mouse' || Math.abs(deltaX) > Math.abs(deltaY) * 1.5;
        const goesNext = isClearSwipe && (isVertical ? deltaY > swipeThreshold : deltaX < -swipeThreshold);
        const goesPrevious = isClearSwipe && (isVertical ? deltaY < -swipeThreshold : deltaX > swipeThreshold);

        if (event.type !== 'pointercancel' && goesNext) {
            next();

            return;
        }

        card.classList.remove('is-dragging');
        clearDragOffset(card);

        if (event.type !== 'pointercancel' && goesPrevious) {
            previous();

            return;
        }

        showLeader(450);
        scheduleAutoplay();
    };

    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);

    /* ---------- Hover, fokus, visibilitas ---------- */

    stage.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
            isHovering = true;
            stage.classList.add('is-hovering');
            scheduleAutoplay();
        }
    });

    stage.addEventListener('pointerleave', () => {
        isHovering = false;
        stage.classList.remove('is-hovering');
        stage.style.removeProperty('--stage-tilt-x');
        stage.style.removeProperty('--stage-tilt-y');
        scheduleAutoplay();
    });

    deck.addEventListener('focusin', (event) => {
        hasFocusInside = event.target.matches(':focus-visible');
        scheduleAutoplay();
    });

    deck.addEventListener('focusout', (event) => {
        if (!deck.contains(event.relatedTarget)) {
            hasFocusInside = false;
            scheduleAutoplay();
        }
    });

    document.addEventListener('visibilitychange', scheduleAutoplay);

    const deal = () => {
        if (hasBeenDealt) {
            return;
        }

        hasBeenDealt = true;

        if (reducedMotion.matches) {
            deck.classList.add('is-dealt');
            showLeader();

            return;
        }

        deck.classList.add('is-dealing', 'is-dealt');
        window.setTimeout(() => deck.classList.remove('is-dealing'), 1200);
        showLeader(1000);
        window.setTimeout(scheduleAutoplay, 1000);
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                isInView = entry.isIntersecting;

                if (isInView) {
                    deal();

                    if (deck.classList.contains('is-linked') && !leaderFrame) {
                        leaderFrame = window.requestAnimationFrame(followLeader);
                    }
                }

                scheduleAutoplay();
            });
        }, { threshold: 0.35 });

        observer.observe(stage);

        /* Di mobile keterangan berada di bawah kartu: putar otomatis baru berjalan saat keterangan terbaca. */
        const calloutObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                isCalloutVisible = entry.isIntersecting;
                scheduleAutoplay();
            });
        }, { threshold: 0.6 });

        calloutObserver.observe(callout);
    } else {
        isInView = true;
        isCalloutVisible = true;
        deal();
    }

    reducedMotion.addEventListener('change', () => setAutoplay(!reducedMotion.matches));

    deck.classList.add('is-ready');
    render();
    note.classList.remove('is-changing');
}

/**
 * Teks section "Cara kerja" masuk bertahap saat terlihat dan keluar searah scroll,
 * sama seperti section privasi.
 */
const storySection = document.querySelector('[data-story]');

if (storySection) {
    const storyHeading = storySection.querySelector('.story-heading');
    const eyebrow = storyHeading?.querySelector('.landing-eyebrow');
    const title = storyHeading?.querySelector('h2');
    const lead = storyHeading?.querySelector(':scope > p');
    const calloutParts = [...storySection.querySelectorAll('.deck-note, .deck-controls, .deck-hint')];
    const titleWords = title ? splitWords(title, 'story-heading-word') : [];
    const setDelay = (element, seconds) => element?.style.setProperty('--enter-delay', `${seconds.toFixed(2)}s`);

    setDelay(eyebrow, 0);
    titleWords.forEach((word, index) => setDelay(word.firstElementChild, 0.08 + (index * 0.045)));

    const afterTitle = 0.08 + (titleWords.length * 0.045) + 0.05;
    setDelay(lead, afterTitle);
    calloutParts.forEach((part, index) => setDelay(part, afterTitle + 0.2 + (index * 0.1)));

    observeEnterExit(storySection, { threshold: 0.12 });
}
