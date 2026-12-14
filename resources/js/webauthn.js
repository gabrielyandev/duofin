function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function base64UrlToUint8Array(base64url) {
    const padding = '='.repeat((4 - (base64url.length % 4)) % 4);
    const base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
    const binary = window.atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
}

function arrayBufferToBase64Url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function suggestDeviceName() {
    const ua = navigator.userAgent || '';
    if (/iPhone/i.test(ua)) return 'iPhone · Face ID / Touch ID';
    if (/iPad/i.test(ua)) return 'iPad · Biometria';
    if (/Android/i.test(ua)) return 'Android · Biometria';
    if (/Mac/i.test(ua)) return 'Mac · Touch ID';
    if (/Windows/i.test(ua)) return 'Windows Hello';
    return 'Este dispositivo';
}

async function isPlatformBiometricAvailable() {
    if (typeof window === 'undefined' || !window.PublicKeyCredential) {
        return false;
    }
    if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable !== 'function') {
        return true;
    }
    try {
        return await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    } catch (e) {
        return false;
    }
}

export function registerWebAuthnComponents(Alpine) {
    Alpine.data('passkeyLogin', () => ({
        supported: false,
        knownDevice: false,
        loading: false,
        error: '',

        async init() {
            this.knownDevice = localStorage.getItem('duofin_passkey_ready') === '1';
            this.supported = await isPlatformBiometricAvailable();
        },

        async authenticate() {
            if (this.loading) return;
            this.loading = true;
            this.error = '';

            try {
                const emailInput = document.getElementById('email');
                const email = emailInput ? emailInput.value.trim() : '';

                const optRes = await fetch('/auth/passkey/options', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify(email ? { email } : {}),
                });

                const options = await optRes.json();
                if (!optRes.ok) {
                    throw new Error(options.message || 'Não foi possível iniciar o login biométrico.');
                }

                const publicKey = {
                    ...options,
                    challenge: base64UrlToUint8Array(options.challenge),
                    allowCredentials: (options.allowCredentials || []).map((cred) => ({
                        ...cred,
                        id: base64UrlToUint8Array(cred.id),
                    })),
                };

                const assertion = await navigator.credentials.get({ publicKey });
                if (!assertion) {
                    throw new Error('Autenticação biométrica cancelada.');
                }

                const verifyRes = await fetch('/auth/passkey/verify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        id: arrayBufferToBase64Url(assertion.rawId),
                        clientDataJSON: arrayBufferToBase64Url(assertion.response.clientDataJSON),
                        authenticatorData: arrayBufferToBase64Url(assertion.response.authenticatorData),
                        signature: arrayBufferToBase64Url(assertion.response.signature),
                    }),
                });

                const result = await verifyRes.json();
                if (!verifyRes.ok) {
                    throw new Error(result.message || 'Biometria não reconhecida.');
                }

                localStorage.setItem('duofin_passkey_ready', '1');
                if (window.haptic) window.haptic('success');
                window.location.href = result.redirect || '/dashboard';
            } catch (err) {
                if (err?.name === 'NotAllowedError') {
                    this.error = 'Biometria cancelada ou nenhuma chave encontrada neste aparelho.';
                } else {
                    this.error = err?.message || 'Não foi possível autenticar por biometria.';
                }
                if (window.haptic) window.haptic('warning');
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('passkeyManager', () => ({
        supported: false,
        loading: false,
        deviceName: suggestDeviceName(),
        statusMessage: '',
        errorMessage: '',

        async init() {
            this.supported = await isPlatformBiometricAvailable();
        },

        async register() {
            if (this.loading) return;
            this.loading = true;
            this.statusMessage = '';
            this.errorMessage = '';

            try {
                const optRes = await fetch('/profile/passkeys/options', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });

                const options = await optRes.json();
                if (!optRes.ok) {
                    throw new Error(options.message || 'Não foi possível iniciar o cadastro biométrico.');
                }

                const publicKey = {
                    ...options,
                    challenge: base64UrlToUint8Array(options.challenge),
                    user: {
                        ...options.user,
                        id: base64UrlToUint8Array(options.user.id),
                    },
                    excludeCredentials: (options.excludeCredentials || []).map((cred) => ({
                        ...cred,
                        id: base64UrlToUint8Array(cred.id),
                    })),
                };

                const credential = await navigator.credentials.create({ publicKey });
                if (!credential) {
                    throw new Error('Cadastro biométrico cancelado.');
                }

                const transports =
                    typeof credential.response.getTransports === 'function'
                        ? credential.response.getTransports()
                        : ['internal'];

                const saveRes = await fetch('/profile/passkeys', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        name: this.deviceName.trim() || suggestDeviceName(),
                        clientDataJSON: arrayBufferToBase64Url(credential.response.clientDataJSON),
                        attestationObject: arrayBufferToBase64Url(credential.response.attestationObject),
                        transports,
                    }),
                });

                const result = await saveRes.json();
                if (!saveRes.ok) {
                    throw new Error(result.message || 'Falha ao salvar a biometria.');
                }

                localStorage.setItem('duofin_passkey_ready', '1');
                this.statusMessage = result.message || 'Biometria ativada neste dispositivo.';
                if (window.haptic) window.haptic('success');

                window.setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                if (err?.name === 'NotAllowedError') {
                    this.errorMessage = 'Operação cancelada ou tempo esgotado no leitor biométrico.';
                } else if (err?.name === 'InvalidStateError') {
                    this.errorMessage = 'Este aparelho já possui uma biometria cadastrada para sua conta.';
                } else {
                    this.errorMessage = err?.message || 'Não foi possível cadastrar a biometria.';
                }
                if (window.haptic) window.haptic('warning');
            } finally {
                this.loading = false;
            }
        },
    }));
}
