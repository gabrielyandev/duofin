<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Criar sua conta</h1>
        <p class="text-xs text-slate-500 mt-1">Use sozinho para finanças pessoais ou compartilhe em casal.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data="{ mode: '{{ old('workspace_mode', 'solo') }}' }">
        @csrf

        <!-- Usage Mode Selector (Individual vs Casal) -->
        <div>
            <span class="fin-label block mb-2">Como você vai usar o DuoFin?</span>
            <div class="grid grid-cols-2 gap-2.5">
                <label
                    @click="mode = 'solo'"
                    :class="mode === 'solo' ? 'border-cobalt-600 bg-cobalt-50/70 ring-2 ring-cobalt-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                    class="cursor-pointer rounded-2xl border p-3.5 transition flex flex-col gap-1.5"
                >
                    <input type="radio" name="workspace_mode" value="solo" x-model="mode" class="sr-only" />
                    <div class="flex items-center justify-between">
                        <span class="w-8 h-8 rounded-xl flex items-center justify-center" :class="mode === 'solo' ? 'bg-cobalt-600 text-white' : 'bg-slate-100 text-slate-500'">
                            <x-lucide-user-round class="w-4 h-4" />
                        </span>
                        <span x-show="mode === 'solo'" class="text-[10px] font-extrabold uppercase text-cobalt-600">Ativo</span>
                    </div>
                    <span class="text-xs font-extrabold text-slate-900 mt-0.5">Individual</span>
                    <span class="text-[11px] text-slate-500 leading-snug">Só você gerenciando suas finanças</span>
                </label>

                <label
                    @click="mode = 'couple'"
                    :class="mode === 'couple' ? 'border-cobalt-600 bg-cobalt-50/70 ring-2 ring-cobalt-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                    class="cursor-pointer rounded-2xl border p-3.5 transition flex flex-col gap-1.5"
                >
                    <input type="radio" name="workspace_mode" value="couple" x-model="mode" class="sr-only" />
                    <div class="flex items-center justify-between">
                        <span class="w-8 h-8 rounded-xl flex items-center justify-center" :class="mode === 'couple' ? 'bg-cobalt-600 text-white' : 'bg-slate-100 text-slate-500'">
                            <x-lucide-users-round class="w-4 h-4" />
                        </span>
                        <span x-show="mode === 'couple'" class="text-[10px] font-extrabold uppercase text-cobalt-600">Ativo</span>
                    </div>
                    <span class="text-xs font-extrabold text-slate-900 mt-0.5">Em casal</span>
                    <span class="text-[11px] text-slate-500 leading-snug">Orçamento compartilhado a dois</span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('workspace_mode')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="name" class="fin-label block mb-1.5">Nome completo</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" enterkeyhint="next" placeholder="Ex: Gabriel Silva" class="fin-input" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="email" class="fin-label block mb-1.5">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" enterkeyhint="next" placeholder="nome@exemplo.com" class="fin-input" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password" class="fin-label block mb-1.5">Senha</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" enterkeyhint="next" placeholder="Mínimo de 8 caracteres" class="fin-input" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password_confirmation" class="fin-label block mb-1.5">Confirmar senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" enterkeyhint="done" placeholder="Repita sua senha" class="fin-input" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary w-full py-3 text-sm">
                <span>Criar conta e começar</span>
                <x-lucide-arrow-right class="w-4 h-4" />
            </button>
        </div>

        <div class="pt-5 text-center border-t border-slate-100">
            <p class="text-xs text-slate-500">
                Já possui uma conta?
                <a href="{{ route('login') }}" class="text-cobalt-600 hover:text-cobalt-700 font-bold ml-1 transition">Entrar</a>
            </p>
        </div>
    </form>
</x-guest-layout>
