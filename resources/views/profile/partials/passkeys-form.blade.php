<section x-data="passkeyManager" class="space-y-5">
    <header class="flex items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center shrink-0">
                <x-lucide-fingerprint class="w-5 h-5" />
            </div>
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Login por Biometria</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Entre no DuoFin usando Digital, Face ID ou bloqueio do aparelho sem digitar senha.
                </p>
            </div>
        </div>
    </header>

    <!-- Status Messages -->
    <div x-show="statusMessage" x-cloak class="px-4 py-3 rounded-2xl bg-mint-50 border border-mint-200 text-mint-700 text-xs font-bold flex items-center gap-2">
        <x-lucide-check-circle-2 class="w-4 h-4 text-mint-600 shrink-0" />
        <span x-text="statusMessage"></span>
    </div>

    <div x-show="errorMessage" x-cloak class="px-4 py-3 rounded-2xl bg-coral-50 border border-coral-200 text-coral-700 text-xs font-bold flex items-center gap-2">
        <x-lucide-alert-circle class="w-4 h-4 text-coral-600 shrink-0" />
        <span x-text="errorMessage"></span>
    </div>

    <!-- Register Current Device -->
    <div x-show="supported" x-cloak class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-7">
                <label for="passkey_device_name" class="fin-label block mb-1.5">Nome deste dispositivo</label>
                <input
                    id="passkey_device_name"
                    type="text"
                    x-model="deviceName"
                    maxlength="100"
                    placeholder="Ex: Meu Android, iPhone"
                    class="fin-input bg-white"
                />
            </div>
            <div class="sm:col-span-5">
                <button
                    type="button"
                    @click="register()"
                    :disabled="loading"
                    class="btn-primary w-full"
                >
                    <x-lucide-fingerprint class="w-4 h-4" />
                    <span x-text="loading ? 'Confirmando...' : 'Ativar biometria'"></span>
                </button>
            </div>
        </div>
    </div>

    <div x-show="!supported" class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs text-slate-500">
        Seu navegador atual não reportou leitor biométrico compatível com Passkeys/WebAuthn. Acesse pelo app no celular (Android/iOS) com HTTPS para ativar.
    </div>

    <!-- Registered Devices List -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between">
            <span class="fin-label">Dispositivos conectados</span>
            <span class="font-mono text-[11px] font-bold text-slate-500">{{ $passkeys->count() }}</span>
        </div>

        @forelse ($passkeys as $passkey)
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-white border border-slate-200/80">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                        <x-lucide-smartphone class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">{{ $passkey->name }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            @if ($passkey->last_used_at)
                                Último uso em {{ $passkey->last_used_at->format('d/m/Y H:i') }}
                            @else
                                Cadastrado em {{ $passkey->created_at?->format('d/m/Y') }}
                            @endif
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('passkeys.destroy', $passkey) }}" onsubmit="return confirm('Remover biometria deste dispositivo?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-coral-600 hover:bg-coral-50 transition" title="Remover biometria" aria-label="Remover {{ $passkey->name }}">
                        <x-lucide-trash-2 class="w-4 h-4" />
                    </button>
                </form>
            </div>
        @empty
            <p class="text-xs text-slate-400 py-1">Nenhum dispositivo biométrico cadastrado ainda.</p>
        @endforelse
    </div>
</section>
