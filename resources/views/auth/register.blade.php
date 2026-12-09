<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Criar conta do casal</h1>
        <p class="text-xs text-slate-500 mt-1">Seu workspace privado é criado automaticamente.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="fin-label block mb-1.5">Nome completo</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Ex: Gabriel Silva" class="fin-input" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="email" class="fin-label block mb-1.5">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="nome@exemplo.com" class="fin-input" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password" class="fin-label block mb-1.5">Senha</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Mínimo de 8 caracteres" class="fin-input" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password_confirmation" class="fin-label block mb-1.5">Confirmar senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repita sua senha" class="fin-input" />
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
