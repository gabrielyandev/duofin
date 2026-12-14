let waitingWorker = null;

function isInstalledAppContext() {
    if (typeof window === 'undefined') {
        return false;
    }

    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true ||
        document.referrer.startsWith('android-app://')
    );
}

function isIosSafariBrowser() {
    if (typeof navigator === 'undefined') {
        return false;
    }

    const ua = navigator.userAgent || '';
    const isIos = /iPhone|iPad|iPod/i.test(ua);
    const isSafari = /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS/i.test(ua);

    return isIos && isSafari;
}

// Register Service Worker in production or local development
if (
    'serviceWorker' in navigator &&
    (window.location.protocol === 'https:' ||
        window.location.hostname === 'localhost' ||
        window.location.hostname === '127.0.0.1')
) {
    let refreshing = false;

    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (refreshing) return;
        refreshing = true;
        window.location.reload();
    });

    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/sw.js?v=8', { updateViaCache: 'none' })
            .then((registration) => {
                registration.update().catch(() => {});

                if (registration.waiting) {
                    waitingWorker = registration.waiting;
                    window.dispatchEvent(new CustomEvent('duofin:sw-update-ready'));
                }

                registration.addEventListener('updatefound', () => {
                    const newWorker = registration.installing;
                    if (!newWorker) return;

                    newWorker.addEventListener('statechange', () => {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            waitingWorker = newWorker;
                            window.dispatchEvent(new CustomEvent('duofin:sw-update-ready'));
                        }
                    });
                });
            })
            .catch((error) => {
                console.warn('Registro do ServiceWorker não foi concluído:', error);
            });
    });
}

// Alpine.js components for PWA install prompt, iOS hint, SW update toast, and network status
export function registerPwaComponents(Alpine) {
    Alpine.data('pwaInstallPrompt', () => ({
        deferredPrompt: null,
        canInstall: false,
        showIosGuide: false,
        dismissed: false,

        init() {
            if (isInstalledAppContext()) {
                return;
            }

            const dismissedUntil = localStorage.getItem('duofin_pwa_dismissed_until');
            if (dismissedUntil && Date.now() < Number(dismissedUntil)) {
                this.dismissed = true;
                return;
            }

            if (isIosSafariBrowser()) {
                this.showIosGuide = true;
                return;
            }

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                if (!this.dismissed) {
                    this.canInstall = true;
                }
            });

            window.addEventListener('appinstalled', () => {
                this.canInstall = false;
                this.deferredPrompt = null;
            });
        },

        async install() {
            if (!this.deferredPrompt) {
                return;
            }
            this.deferredPrompt.prompt();
            const choice = await this.deferredPrompt.userChoice;
            if (choice.outcome === 'accepted') {
                this.canInstall = false;
            }
            this.deferredPrompt = null;
        },

        dismiss() {
            this.canInstall = false;
            this.showIosGuide = false;
            this.dismissed = true;
            localStorage.setItem('duofin_pwa_dismissed_until', (Date.now() + 7 * 24 * 60 * 60 * 1000).toString());
        },
    }));

    Alpine.data('pwaUpdateBanner', () => ({
        updateAvailable: false,

        init() {
            if (waitingWorker) {
                this.updateAvailable = true;
            }

            window.addEventListener('duofin:sw-update-ready', () => {
                this.updateAvailable = true;
            });
        },

        applyUpdate() {
            if (waitingWorker) {
                waitingWorker.postMessage({ type: 'SKIP_WAITING' });
            } else {
                window.location.reload();
            }
        },
    }));

    Alpine.data('networkStatus', () => ({
        isOnline: navigator.onLine,
        showOnlineAlert: false,

        init() {
            window.addEventListener('online', () => {
                this.isOnline = true;
                this.showOnlineAlert = true;
                setTimeout(() => {
                    this.showOnlineAlert = false;
                }, 3500);
            });

            window.addEventListener('offline', () => {
                this.isOnline = false;
            });
        },
    }));
}
