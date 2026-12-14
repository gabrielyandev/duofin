function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; i++) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

async function getCurrentPushSubscription() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        return null;
    }
    const registration = await navigator.serviceWorker.ready;
    return registration.pushManager.getSubscription();
}

async function subscribeBrowserPush(vapidPublicKey) {
    if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        throw new Error('Este navegador não suporta notificações push.');
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        throw new Error('Permissão de notificações negada. Ative nas configurações do aparelho.');
    }

    const registration = await navigator.serviceWorker.ready;
    await registration.update().catch(() => {});
    let subscription = await registration.pushManager.getSubscription();

    if (!subscription) {
        subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
        });
    }

    const json = subscription.toJSON();
    const res = await fetch('/push/subscribe', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({
            endpoint: json.endpoint,
            keys: json.keys,
            content_encoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0],
        }),
    });

    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.message || 'Falha ao salvar assinatura push.');
    }

    return data;
}

async function unsubscribeBrowserPush() {
    const subscription = await getCurrentPushSubscription();
    if (!subscription) {
        return;
    }

    const endpoint = subscription.endpoint;
    await subscription.unsubscribe();

    await fetch('/push/unsubscribe', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({ endpoint }),
    });
}

export function registerNotificationComponents(Alpine) {
    Alpine.data('notificationCenter', (initialUnread = 0) => ({
        open: false,
        loading: false,
        items: [],
        unreadCount: initialUnread,
        vapidPublicKey: '',
        pushSupported: false,
        pushEnabled: false,
        pushBusy: false,
        feedback: '',

        async init() {
            this.pushSupported =
                typeof window !== 'undefined' &&
                'Notification' in window &&
                'serviceWorker' in navigator &&
                'PushManager' in window;

            if (this.pushSupported && Notification.permission === 'granted') {
                try {
                    const sub = await getCurrentPushSubscription();
                    this.pushEnabled = Boolean(sub);
                } catch (e) {
                    this.pushEnabled = false;
                }
            }
        },

        async toggle() {
            this.open = !this.open;
            if (this.open) {
                await this.load();
            }
        },

        async load() {
            this.loading = true;
            try {
                const res = await fetch('/notifications', {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                this.items = data.notifications || [];
                this.unreadCount = data.unread_count ?? 0;
                this.vapidPublicKey = data.vapid_public_key || '';
            } finally {
                this.loading = false;
            }
        },

        async openNotification(item) {
            if (!item.read) {
                try {
                    const res = await fetch(`/notifications/${item.id}/read`, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken(),
                        },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        item.read = true;
                        this.unreadCount = data.unread_count ?? Math.max(0, this.unreadCount - 1);
                    }
                } catch (e) {
                    // Navigate anyway
                }
            }
            window.location.href = item.url || '/dashboard';
        },

        async markAllRead() {
            try {
                const res = await fetch('/notifications/read-all', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });
                if (res.ok) {
                    this.items = this.items.map((item) => ({ ...item, read: true }));
                    this.unreadCount = 0;
                    if (window.haptic) window.haptic('light');
                }
            } catch (e) {
                // Ignore
            }
        },

        async enablePush() {
            if (this.pushBusy) return;
            this.pushBusy = true;
            this.feedback = '';
            try {
                if (!this.vapidPublicKey) {
                    await this.load();
                }
                await subscribeBrowserPush(this.vapidPublicKey);
                this.pushEnabled = true;
                this.feedback = 'Notificações push ativadas.';
                if (window.haptic) window.haptic('success');
            } catch (err) {
                this.feedback = err?.message || 'Não foi possível ativar notificações.';
            } finally {
                this.pushBusy = false;
            }
        },
    }));

    Alpine.data('pushSettings', (vapidPublicKey = '', initialDevices = 0) => ({
        supported: false,
        permission: 'default',
        subscribed: false,
        devicesCount: initialDevices,
        busy: false,
        testing: false,
        statusMessage: '',
        errorMessage: '',

        async init() {
            this.supported =
                typeof window !== 'undefined' &&
                'Notification' in window &&
                'serviceWorker' in navigator &&
                'PushManager' in window;

            if (!this.supported) return;

            this.permission = Notification.permission;
            try {
                const sub = await getCurrentPushSubscription();
                this.subscribed = Boolean(sub);
            } catch (e) {
                this.subscribed = false;
            }
        },

        async togglePush() {
            if (this.busy) return;
            this.busy = true;
            this.statusMessage = '';
            this.errorMessage = '';

            try {
                if (this.subscribed) {
                    await unsubscribeBrowserPush();
                    this.subscribed = false;
                    this.devicesCount = Math.max(0, this.devicesCount - 1);
                    this.statusMessage = 'Notificações desativadas neste dispositivo.';
                } else {
                    await subscribeBrowserPush(vapidPublicKey);
                    this.permission = Notification.permission;
                    this.subscribed = true;
                    this.devicesCount = Math.max(1, this.devicesCount + 1);
                    this.statusMessage = 'Notificações push ativadas neste dispositivo.';
                    if (window.haptic) window.haptic('success');
                }
            } catch (err) {
                this.permission = 'Notification' in window ? Notification.permission : 'denied';
                this.errorMessage = err?.message || 'Não foi possível alterar as notificações.';
                if (window.haptic) window.haptic('warning');
            } finally {
                this.busy = false;
            }
        },

        async sendTest() {
            if (this.testing) return;
            this.testing = true;
            this.statusMessage = '';
            this.errorMessage = '';

            try {
                const res = await fetch('/push/test', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Falha ao enviar teste.');
                }
                this.statusMessage = data.message || 'Notificação de teste enviada.';
                if (window.haptic) window.haptic('success');
            } catch (err) {
                this.errorMessage = err?.message || 'Erro ao enviar notificação de teste.';
            } finally {
                this.testing = false;
            }
        },
    }));
}
