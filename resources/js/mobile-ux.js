const prefetchedUrls = new Set();

/**
 * Prefetch internal navigation destinations on pointerdown/hover so tab switching feels instant.
 */
function initDockPrefetch() {
    if (typeof document === 'undefined') return;
    if (navigator.connection && navigator.connection.saveData) return;

    const prefetch = (urlString) => {
        if (!urlString || prefetchedUrls.has(urlString)) return;

        let url;
        try {
            url = new URL(urlString, window.location.origin);
        } catch (e) {
            return;
        }

        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return;

        prefetchedUrls.add(urlString);

        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = url.href;
        document.head.appendChild(link);
    };

    const handleTrigger = (event) => {
        const anchor = event.target.closest('[data-nav-dock] a[href], a[data-prefetch]');
        if (!anchor) return;
        prefetch(anchor.href);
    };

    document.addEventListener('pointerdown', handleTrigger, { passive: true });
    document.addEventListener('mouseenter', handleTrigger, { passive: true, capture: true });
}

/**
 * Make every `.ios-sheet` bottom sheet draggable down to dismiss on mobile touch devices.
 */
function initSheetDrag() {
    if (typeof document === 'undefined') return;

    let activeSheet = null;
    let startY = 0;
    let currentY = 0;
    let startTime = 0;

    document.addEventListener(
        'touchstart',
        (event) => {
            if (window.innerWidth >= 640 || event.touches.length !== 1) return;

            const handle = event.target.closest('.ios-sheet-handle');
            const sheet = event.target.closest('.ios-sheet');
            if (!sheet) return;

            // Allow dragging from the drag handle or from the top 56px header when scrolled at top
            const rect = sheet.getBoundingClientRect();
            const touchY = event.touches[0].clientY;
            const nearTop = touchY - rect.top <= 56 && sheet.scrollTop <= 0;

            if (!handle && !nearTop) return;

            activeSheet = sheet;
            startY = touchY;
            currentY = 0;
            startTime = performance.now();
            activeSheet.style.transition = 'none';
        },
        { passive: true }
    );

    document.addEventListener(
        'touchmove',
        (event) => {
            if (!activeSheet || event.touches.length !== 1) return;

            const dy = event.touches[0].clientY - startY;
            if (dy <= 0) {
                currentY = 0;
                activeSheet.style.transform = 'translateY(0px)';
                return;
            }

            currentY = dy;
            activeSheet.style.transform = `translateY(${dy}px)`;
        },
        { passive: true }
    );

    const endDrag = () => {
        if (!activeSheet) return;

        const sheet = activeSheet;
        activeSheet = null;

        const elapsed = Math.max(1, performance.now() - startTime);
        const velocity = currentY / elapsed; // px/ms

        sheet.style.transition = 'transform 220ms cubic-bezier(0.32, 0.72, 0, 1)';

        if (currentY > 96 || (currentY > 42 && velocity > 0.45)) {
            sheet.style.transform = 'translateY(100%)';
            if (window.haptic) window.haptic('light');
            window.setTimeout(() => {
                window.dispatchEvent(new CustomEvent('duofin:close-sheets'));
                window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
                sheet.style.transition = '';
                sheet.style.transform = '';
            }, 170);
        } else {
            sheet.style.transform = 'translateY(0px)';
            window.setTimeout(() => {
                sheet.style.transition = '';
                sheet.style.transform = '';
            }, 220);
        }
    };

    document.addEventListener('touchend', endDrag, { passive: true });
    document.addEventListener('touchcancel', endDrag, { passive: true });
}

/**
 * Custom subtle pull-to-refresh gesture for app screens (works smoothly inside TWA / iOS PWA).
 */
function initPullToRefresh() {
    if (typeof document === 'undefined') return;

    const indicator = document.getElementById('duofin-ptr-indicator');
    if (!indicator) return;

    const spinner = indicator.querySelector('[data-ptr-spinner]');
    const label = indicator.querySelector('[data-ptr-label]');

    let pulling = false;
    let startY = 0;
    let pullDistance = 0;
    let armed = false;

    const hasOpenModal = () => {
        return Array.from(document.querySelectorAll('.ios-sheet')).some(
            (el) => el.offsetParent !== null
        );
    };

    document.addEventListener(
        'touchstart',
        (event) => {
            if (event.touches.length !== 1 || window.scrollY > 2 || hasOpenModal()) {
                pulling = false;
                return;
            }
            pulling = true;
            startY = event.touches[0].clientY;
            pullDistance = 0;
            armed = false;
        },
        { passive: true }
    );

    document.addEventListener(
        'touchmove',
        (event) => {
            if (!pulling || event.touches.length !== 1) return;

            const dy = event.touches[0].clientY - startY;
            if (dy <= 10 || window.scrollY > 2) {
                if (pullDistance > 0) {
                    indicator.style.opacity = '0';
                    indicator.style.transform = 'translate(-50%, -16px)';
                    pullDistance = 0;
                }
                return;
            }

            pullDistance = Math.min(78, (dy - 10) * 0.45);
            const progress = Math.min(1, pullDistance / 60);

            indicator.style.opacity = String(Math.min(1, progress * 1.15));
            indicator.style.transform = `translate(-50%, ${Math.round(pullDistance - 16)}px)`;

            if (spinner) {
                spinner.style.transform = `rotate(${Math.round(progress * 270)}deg)`;
            }

            if (pullDistance >= 60 && !armed) {
                armed = true;
                if (label) label.textContent = 'Solte para atualizar';
                if (window.haptic) window.haptic('light');
            } else if (pullDistance < 60 && armed) {
                armed = false;
                if (label) label.textContent = 'Puxe para atualizar';
            }
        },
        { passive: true }
    );

    const finishPull = () => {
        if (!pulling) return;
        pulling = false;

        if (armed) {
            if (label) label.textContent = 'Atualizando...';
            indicator.classList.add('is-refreshing');
            indicator.style.opacity = '1';
            indicator.style.transform = 'translate(-50%, 28px)';
            if (window.haptic) window.haptic('medium');
            window.setTimeout(() => window.location.reload(), 180);
        } else {
            indicator.style.opacity = '0';
            indicator.style.transform = 'translate(-50%, -16px)';
        }

        pullDistance = 0;
        armed = false;
    };

    document.addEventListener('touchend', finishPull, { passive: true });
    document.addEventListener('touchcancel', finishPull, { passive: true });
}

/**
 * Alpine components for mobile UX: swipeable transaction cards and bank-style BRL currency mask.
 */
export function registerMobileUxComponents(Alpine) {
    Alpine.data('txSwipeCard', () => ({
        offsetX: 0,
        startX: 0,
        startY: 0,
        dragging: false,
        lockedAxis: null,
        maxReveal: 148,

        onTouchStart(event) {
            if (event.touches.length !== 1) return;
            this.startX = event.touches[0].clientX;
            this.startY = event.touches[0].clientY;
            this.dragging = true;
            this.lockedAxis = null;
        },

        onTouchMove(event) {
            if (!this.dragging || event.touches.length !== 1) return;

            const dx = event.touches[0].clientX - this.startX;
            const dy = event.touches[0].clientY - this.startY;

            if (!this.lockedAxis) {
                if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
                this.lockedAxis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
            }

            if (this.lockedAxis !== 'x') return;

            const base = this.offsetX < -20 ? -this.maxReveal : 0;
            const next = Math.max(-this.maxReveal - 18, Math.min(12, base + dx));
            this.offsetX = next;
        },

        onTouchEnd() {
            if (!this.dragging) return;
            this.dragging = false;

            if (this.lockedAxis === 'x') {
                if (this.offsetX < -54) {
                    this.offsetX = -this.maxReveal;
                    if (window.haptic) window.haptic('light');
                } else {
                    this.offsetX = 0;
                }
            }

            this.lockedAxis = null;
        },

        close() {
            this.offsetX = 0;
        },
    }));
}

/**
 * Format digits as Brazilian bank currency (e.g. "4590" -> { display: "45,90", numeric: "45.90" }).
 */
export function formatBankCurrency(rawValue) {
    const digits = String(rawValue || '').replace(/\D/g, '').replace(/^0+/, '');
    if (!digits) {
        return { display: '', numeric: '' };
    }

    const cents = parseInt(digits.slice(0, 11), 10);
    const amount = cents / 100;

    return {
        display: amount.toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }),
        numeric: amount.toFixed(2),
    };
}

export function initMobileUx() {
    initDockPrefetch();
    initSheetDrag();
    initPullToRefresh();
}
