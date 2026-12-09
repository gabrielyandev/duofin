<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Recuperar senha</h1>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Informe seu e-mail cadastrado para receber o link de redefinição.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="fin-label block mb-1.5">E-mail</label>
            <input id="email" class="fin-input" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nome@exemplo.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary w-full py-3 text-sm">Enviar link de recuperação</button>
        </div>

        <div class="pt-4 text-center border-t border-slate-100">
            <a href="{{ route('login') }}" class="text-xs text-cobalt-600 hover:text-cobalt-700 font-bold transition">Voltar ao login</a>
        </div>
    </form>
</x-guest-layout>
