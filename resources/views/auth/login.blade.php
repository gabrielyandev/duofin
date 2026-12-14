<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Entrar no DuoFin</h1>
        <p class="text-xs text-slate-500 mt-1">Acesse o workspace financeiro do seu casal.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- 1-Tap Biometric Sign-In (Android Fingerprint / Face ID / Touch ID) -->
    <div x-data="passkeyLogin" x-show="supported" x-cloak class="mb-5">
        <button
            type="button"
            @click="authenticate()"
            :disabled="loading"
            :class="knownDevice ? 'btn-dark w-full py-3 text-sm' : 'btn-secondary w-full py-3 text-sm border-slate-200/90'"
        >
            <x-lucide-fingerprint class="w-4 h-4 shrink-0" />
            <span x-text="loading ? 'Verificando biometria...' : 'Entrar com Biometria'"></span>
        </button>

        <p x-show="error" x-cloak class="mt-2 text-xs font-semibold text-coral-600" x-text="error"></p>

        <div class="relative my-5">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-100"></div></div>
            <div class="relative flex justify-center text-[11px] uppercase tracking-widest">
                <span class="bg-white/90 px-3 text-slate-400 font-bold">ou com e-mail</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="fin-label block mb-1.5">E-mail</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username webauthn"
                enterkeyhint="next"
                placeholder="nome@exemplo.com"
                class="fin-input"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="fin-label">Senha</label>
                @if (Route::has('password.request'))
                    <a class="text-xs text-cobalt-600 hover:text-cobalt-700 font-bold transition" href="{{ route('password.request') }}">Esqueceu?</a>
                @endif
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                enterkeyhint="done"
                placeholder="••••••••"
                class="fin-input"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div class="pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-cobalt-600 focus:ring-cobalt-600" name="remember" checked>
                <span class="text-xs font-medium text-slate-600">Manter conectado</span>
            </label>
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary w-full py-3 text-sm">
                <span>Acessar workspace</span>
                <x-lucide-arrow-right class="w-4 h-4" />
            </button>
        </div>

        <div class="pt-5 text-center border-t border-slate-100">
            <p class="text-xs text-slate-500">
                Ainda não tem conta?
                <a href="{{ route('register') }}" class="text-cobalt-600 hover:text-cobalt-700 font-bold ml-1 transition">Criar conta</a>
            </p>
        </div>
    </form>
</x-guest-layout>
