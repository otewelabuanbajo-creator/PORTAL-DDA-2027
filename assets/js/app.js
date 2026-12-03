/**
 * PORTAL DDA 2027 - Global Interactive Scripts
 * - Lucide Icons init
 * - Mobile Drawer
 * - Toast Notifications
 * - Copy Google Drive Link to Clipboard
 * - Editorial Hero Carousel Transitions (Rotating Orb + Sliding Typography + Arc Color Shift)
 */

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        lucide.createIcons();
    }

    initMobileDrawer();
    initAutoDismissAlerts();
    initHeroShowcase();
    initCopyButtons();
});

function initMobileDrawer() {
    const btn = document.getElementById('mobileMenuBtn');
    const drawer = document.getElementById('mobileDrawer');
    const backdrop = document.getElementById('mobileDrawerBackdrop');
    const closeBtn = document.getElementById('mobileDrawerClose');

    if (!btn || !drawer) return;

    const openDrawer = () => {
        drawer.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };
    const closeDrawer = () => {
        drawer.classList.add('hidden');
        document.body.style.overflow = '';
    };

    btn.addEventListener('click', openDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
}

function initAutoDismissAlerts() {
    document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
        setTimeout(() => {
            el.style.transition = 'opacity 0.4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 6000);
    });
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const styles = {
        success: 'bg-emerald-600 text-white border-emerald-500',
        error:   'bg-rose-600 text-white border-rose-500',
        warning: 'bg-amber-600 text-white border-amber-500',
        info:    'bg-[#0B1F3A] text-white border-slate-700',
    };

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto rounded-xl border px-4 py-3 text-sm font-medium shadow-xl flex items-center justify-between gap-3 fade-in-up ${styles[type] || styles.info}`;
    toast.innerHTML = `<span>${escapeHtml(message)}</span><button type="button" class="opacity-80 hover:opacity-100 text-xs font-bold">✕</button>`;
    toast.querySelector('button').addEventListener('click', () => toast.remove());
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';
        setTimeout(() => toast.remove(), 350);
    }, 4500);
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function initCopyButtons() {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-copy-text]');
        if (!btn) return;
        const text = btn.getAttribute('data-copy-text');
        if (!text) {
            showToast('Tautan Google Drive belum tersedia. Atur tautan pada config/drive_links.php.', 'warning');
            return;
        }
        try {
            await navigator.clipboard.writeText(text);
            showToast('Tautan Google Drive berhasil disalin.', 'success');
        } catch {
            const input = document.createElement('input');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            input.remove();
            showToast('Tautan Google Drive berhasil disalin.', 'success');
        }
    });
}

function initHeroShowcase() {
    // Info Panel Tabs (Informasi | Direktori)
    const tabBtns = document.querySelectorAll('[data-panel-tab]');
    const tabPanes = document.querySelectorAll('[data-panel-pane]');

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-panel-tab');
            tabBtns.forEach((b) => {
                b.classList.remove('text-navy-900', 'border-navy-900', 'font-bold');
                b.classList.add('text-slate-400', 'border-transparent', 'font-medium');
            });
            btn.classList.add('text-navy-900', 'border-navy-900', 'font-bold');
            btn.classList.remove('text-slate-400', 'border-transparent', 'font-medium');

            tabPanes.forEach((pane) => {
                if (pane.getAttribute('data-panel-pane') === target) {
                    pane.classList.remove('hidden');
                } else {
                    pane.classList.add('hidden');
                }
            });
        });
    });

    // Editorial Hero Carousel Transitions
    const track = document.getElementById('heroCarouselTrack');
    const prevBtn = document.getElementById('carouselPrevBtn');
    const nextBtn = document.getElementById('carouselNextBtn');
    const cards = document.querySelectorAll('.video-carousel-card');

    if (!track || cards.length === 0) return;

    const orbWheelSlot = document.getElementById('heroOrbWheelSlot');
    const orbStage = document.getElementById('heroOrbStage');
    const textStage = document.getElementById('heroTextStage');
    const sweepArc = document.getElementById('heroSweepArc');
    const line1El = document.getElementById('heroTitleLine1');
    const line2El = document.getElementById('heroTitleLine2');
    const eyebrowNum = document.getElementById('heroEyebrowNum');
    const eyebrowLabel = document.getElementById('heroEyebrowLabel');
    const subtitleEl = document.getElementById('heroSubtitleEl');
    const descEl = document.getElementById('heroDescEl');

    const AUTOPLAY_INTERVAL_MS = 4500;
    const SWAP_MIDPOINT_MS = 340;
    const ANIMATION_DURATION_MS = 870;

    let activeIndex = 0;
    let arcStep = 0;
    let swapTimer = null;
    let cleanupTimer = null;
    let autoplayTimer = null;
    let isPaused = false;

    const clearTransitionTimers = () => {
        if (swapTimer) {
            clearTimeout(swapTimer);
            swapTimer = null;
        }
        if (cleanupTimer) {
            clearTimeout(cleanupTimer);
            cleanupTimer = null;
        }
    };

    const removeWheelClones = () => {
        if (!orbWheelSlot) return;
        orbWheelSlot.querySelectorAll('.video-orb-wheel-clone').forEach((clone) => clone.remove());
    };

    const applyCardContent = (card, index) => {
        if (eyebrowNum) eyebrowNum.textContent = '#0' + (index + 1);
        if (eyebrowLabel) eyebrowLabel.textContent = card.getAttribute('data-tag') || '';
        if (line1El) line1El.textContent = card.getAttribute('data-line1') || '';
        if (line2El) line2El.textContent = card.getAttribute('data-line2') || '';
        if (subtitleEl) subtitleEl.textContent = card.getAttribute('data-subtitle') || '';
        if (descEl) descEl.textContent = card.getAttribute('data-desc') || '';
    };

    const activateCard = (idx, animateHero = true) => {
        const nextIndex = (idx + cards.length) % cards.length;
        if (nextIndex === activeIndex && animateHero) return;

        activeIndex = nextIndex;
        cards.forEach((c, i) => {
            c.classList.toggle('is-active', i === activeIndex);
        });

        const activeCard = cards[activeIndex];
        if (!activeCard) return;

        if (track.scrollWidth > track.clientWidth) {
            const targetLeft = activeCard.offsetLeft - (track.clientWidth - activeCard.offsetWidth) / 2;
            track.scrollTo({
                left: Math.max(0, targetLeft),
                behavior: 'smooth',
            });
        }

        if (!animateHero) {
            applyCardContent(activeCard, activeIndex);
            return;
        }

        clearTransitionTimers();
        removeWheelClones();

        const arc = activeCard.getAttribute('data-arc') || 'rgba(191, 219, 254, 0.38)';
        arcStep += 1;
        if (sweepArc) {
            sweepArc.style.borderColor = arc;
            sweepArc.style.transform = `rotate(${arcStep * 18}deg)`;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reducedMotion) {
            applyCardContent(activeCard, activeIndex);
            return;
        }

        if (orbWheelSlot && orbStage) {
            const exitClone = orbStage.cloneNode(true);
            exitClone.removeAttribute('id');
            exitClone.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
            exitClone.setAttribute('aria-hidden', 'true');
            exitClone.className = 'video-orb-stage video-orb-wheel-clone is-wheel-exit';
            orbWheelSlot.appendChild(exitClone);

            orbStage.classList.remove('is-wheel-enter', 'is-wheel-exit');
            void orbStage.offsetWidth;
            orbStage.classList.add('is-wheel-enter');
        }

        if (textStage) {
            textStage.classList.remove('is-wheel-switching');
            void textStage.offsetWidth;
            textStage.classList.add('is-wheel-switching');
        }

        swapTimer = setTimeout(() => {
            const currentCard = cards[activeIndex];
            if (currentCard) {
                applyCardContent(currentCard, activeIndex);
            }
            swapTimer = null;
        }, SWAP_MIDPOINT_MS);

        cleanupTimer = setTimeout(() => {
            removeWheelClones();
            if (orbStage) orbStage.classList.remove('is-wheel-enter', 'is-wheel-exit');
            if (textStage) textStage.classList.remove('is-wheel-switching');
            cleanupTimer = null;
        }, ANIMATION_DURATION_MS);
    };

    const stopAutoplay = () => {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    };

    const startAutoplay = () => {
        stopAutoplay();
        if (cards.length <= 1) return;
        autoplayTimer = setInterval(() => {
            if (!isPaused && !document.hidden) {
                activateCard(activeIndex + 1, true);
            }
        }, AUTOPLAY_INTERVAL_MS);
    };

    const resetAutoplay = () => {
        if (!isPaused) {
            startAutoplay();
        }
    };

    cards.forEach((card, i) => {
        card.addEventListener('mouseenter', () => {
            if (i !== activeIndex) {
                activateCard(i, true);
                resetAutoplay();
            }
        });
        card.addEventListener('focus', () => {
            if (i !== activeIndex) {
                activateCard(i, true);
                resetAutoplay();
            }
        });
    });

    const pauseTargets = [track, prevBtn, nextBtn, orbStage].filter(Boolean);
    pauseTargets.forEach((el) => {
        el.addEventListener('mouseenter', () => {
            isPaused = true;
            stopAutoplay();
        });
        el.addEventListener('mouseleave', () => {
            isPaused = false;
            startAutoplay();
        });
    });

    track.addEventListener('focusin', () => {
        isPaused = true;
        stopAutoplay();
    });
    track.addEventListener('focusout', (e) => {
        if (!track.contains(e.relatedTarget)) {
            isPaused = false;
            startAutoplay();
        }
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            activateCard(activeIndex - 1, true);
            resetAutoplay();
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            activateCard(activeIndex + 1, true);
            resetAutoplay();
        });
    }

    startAutoplay();
}
