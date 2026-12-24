const SPLASH_SESSION_KEY = 'duofin_launched';
const SPLASH_MIN_MS = 420;
const SPLASH_MAX_MS = 1100;
const NAV_RECOVERY_MS = 8000;

function resolveSkeletonType(pathname) {
    if (pathname === '/dashboard' || pathname === '/') {
        return 'dashboard';
    }

    if (pathname.startsWith('/transactions/import')) {
        return 'panel';
    }

    if (pathname.startsWith('/transactions') || pathname.startsWith('/recurring')) {
        return 'transactions';
    }

    if (pathname.startsWith('/accounts') || pathname.startsWith('/categories')) {
        return 'grid';
    }

    return 'panel';
}

function resolveDockKey(pathname) {
    if (pathname === '/dashboard') {
        return 'dashboard';
    }

    if (pathname.startsWith('/transactions')) {
        return 'transactions';
    }

    if (pathname.startsWith('/accounts')) {
        return 'accounts';
    }

    if (pathname.startsWith('/categories')) {
        return 'categories';
    }

    if (pathname.startsWith('/workspaces')) {
        return 'workspaces';
    }

    return null;
}

export function initAppLoading() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const root = document.documentElement;
    const progressEl = document.getElementById('duofin-top-progress');
    const progressBar = progressEl?.querySelector('.duofin-top-progress-bar');
    const skeletonRoot = document.getElementById('duofin-nav-skeleton');
    const pageContent = document.getElementById('duofin-page-content');

    let progressTimers = [];
    let recoveryTimer = null;

    const clearProgressTimers = () => {
        progressTimers.forEach((id) => window.clearTimeout(id));
        progressTimers = [];
        if (recoveryTimer) {
            window.clearTimeout(recoveryTimer);
            recoveryTimer = null;
        }
    };

    const setProgress = (value) => {
        if (!progressBar) {
            return;
        }
        progressBar.style.transform = `scaleX(${value})`;
    };

    const startTopProgress = () => {
        if (!progressEl || !progressBar) {
            return;
        }

        clearProgressTimers();
        progressEl.classList.add('is-active');
        progressEl.setAttribute('aria-hidden', 'false');
        setProgress(0.16);

        progressTimers.push(window.setTimeout(() => setProgress(0.48), 90));
        progressTimers.push(window.setTimeout(() => setProgress(0.76), 280));
        progressTimers.push(window.setTimeout(() => setProgress(0.88), 750));
    };

    const resetNavigationState = () => {
        clearProgressTimers();

        if (progressEl) {
            progressEl.classList.remove('is-active');
            progressEl.setAttribute('aria-hidden', 'true');
            setProgress(0);
        }

        if (skeletonRoot) {
            skeletonRoot.classList.add('hidden');
            skeletonRoot.classList.remove('duofin-skeleton-enter');
            skeletonRoot.setAttribute('aria-hidden', 'true');
            skeletonRoot.querySelectorAll('[data-skeleton]').forEach((el) => {
                el.classList.add('hidden');
            });
        }

        if (pageContent) {
            pageContent.classList.remove('hidden');
        }

        document.querySelectorAll('[data-loading-btn="true"]').forEach((btn) => {
            btn.classList.remove('is-loading');
            btn.removeAttribute('data-loading-btn');
            btn.disabled = false;
        });
    };

    const highlightDockTab = (dockKey) => {
        const dock = document.querySelector('[data-nav-dock]');
        if (!dock || !dockKey) {
            return;
        }

        const activeClasses = ['liquid-glass-pill-active', 'text-cobalt-600', 'px-3.5', 'sm:px-4'];
        const idleClasses = ['text-slate-600', 'hover:text-slate-900', 'hover:bg-white/50', 'px-2.5', 'sm:px-4'];

        dock.querySelectorAll('[data-nav-key]').forEach((link) => {
            const isTarget = link.dataset.navKey === dockKey;
            const label = link.querySelector('[data-nav-label]');

            if (isTarget) {
                link.classList.remove(...idleClasses);
                link.classList.add(...activeClasses);
                if (label) {
                    label.classList.remove('hidden', 'sm:inline');
                    label.classList.add('inline');
                }
            } else {
                link.classList.remove(...activeClasses);
                link.classList.add(...idleClasses);
                if (label) {
                    label.classList.remove('inline');
                    label.classList.add('hidden', 'sm:inline');
                }
            }
        });
    };

    const showRouteSkeleton = (pathname) => {
        if (!skeletonRoot || !pageContent) {
            return;
        }

        const type = resolveSkeletonType(pathname);
        const targetSkeleton =
            skeletonRoot.querySelector(`[data-skeleton="${type}"]`) ||
            skeletonRoot.querySelector('[data-skeleton="panel"]');

        if (!targetSkeleton) {
            return;
        }

        skeletonRoot.querySelectorAll('[data-skeleton]').forEach((el) => {
            el.classList.add('hidden');
        });

        targetSkeleton.classList.remove('hidden');
        pageContent.classList.add('hidden');
        skeletonRoot.classList.remove('hidden');
        skeletonRoot.classList.add('duofin-skeleton-enter');
        skeletonRoot.setAttribute('aria-hidden', 'false');

        if (window.scrollY > 120) {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }

        recoveryTimer = window.setTimeout(resetNavigationState, NAV_RECOVERY_MS);
    };

    // 1. Cold-Launch Splash Screen lifecycle
    const initSplash = () => {
        if (root.dataset.appSplash !== 'pending') {
            return;
        }

        const startedAt = performance.now();
        let dismissed = false;

        const dismiss = () => {
            if (dismissed) {
                return;
            }
            dismissed = true;

            try {
                sessionStorage.setItem(SPLASH_SESSION_KEY, '1');
            } catch (e) {
                // Ignored when storage is unavailable
            }

            root.dataset.appSplash = 'leaving';
            window.setTimeout(() => {
                delete root.dataset.appSplash;
            }, 300);
        };

        const scheduleDismiss = () => {
            const elapsed = performance.now() - startedAt;
            const remaining = Math.max(0, SPLASH_MIN_MS - elapsed);
            window.setTimeout(dismiss, remaining);
        };

        if (document.readyState === 'complete') {
            scheduleDismiss();
        } else {
            window.addEventListener('load', scheduleDismiss, { once: true });
        }

        // Failsafe ceiling so slow external resources never block launch
        window.setTimeout(dismiss, SPLASH_MAX_MS);
    };

    initSplash();

    // 2. Internal Link Clicks -> Top Progress + Optimistic Dock Pill + Route Skeleton
    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link) {
            return;
        }

        if (
            link.hasAttribute('download') ||
            link.dataset.noLoader !== undefined ||
            (link.target && link.target !== '_self')
        ) {
            return;
        }

        const rawHref = link.getAttribute('href') || '';
        if (
            !rawHref ||
            rawHref.startsWith('#') ||
            rawHref.startsWith('mailto:') ||
            rawHref.startsWith('tel:') ||
            rawHref.startsWith('javascript:')
        ) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(link.href, window.location.origin);
        } catch (e) {
            return;
        }

        if (targetUrl.origin !== window.location.origin) {
            return;
        }

        // Ignore same-document hash jumps
        if (
            targetUrl.pathname === window.location.pathname &&
            targetUrl.search === window.location.search &&
            targetUrl.hash
        ) {
            return;
        }

        // Close open popovers cleanly if any Alpine menu is open
        startTopProgress();

        const dockKey = link.dataset.navKey || resolveDockKey(targetUrl.pathname);
        if (dockKey) {
            highlightDockTab(dockKey);
        }

        showRouteSkeleton(targetUrl.pathname);
    });

    // 3. Form Submissions -> Top Progress + Button Spinner (+ Skeleton for GET filters)
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.noLoader !== undefined || (form.target && form.target !== '_self')) {
            return;
        }

        startTopProgress();

        const submitter =
            event.submitter instanceof HTMLElement
                ? event.submitter
                : form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');

        if (submitter && submitter.tagName === 'BUTTON' && submitter.dataset.noLoader === undefined) {
            submitter.classList.add('is-loading');
            submitter.setAttribute('data-loading-btn', 'true');

            // Delay disabling by one tick so named submit buttons still send their value
            window.setTimeout(() => {
                submitter.disabled = true;
            }, 0);
        }

        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') {
            try {
                const actionUrl = new URL(form.action || window.location.href, window.location.origin);
                showRouteSkeleton(actionUrl.pathname);
            } catch (e) {
                // Ignore invalid URL
            }
        }
    });

    // 4. iOS Safari / Chrome bfcache restore (swipe back / browser back button)
    window.addEventListener('pageshow', () => {
        resetNavigationState();
        if (root.dataset.appSplash === 'leaving') {
            delete root.dataset.appSplash;
        }
    });
}
