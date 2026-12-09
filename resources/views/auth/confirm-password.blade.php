<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Confirme sua senha</h1>
        <p class="text-xs text-slate-500 mt-1.5">Área protegida. Confirme sua senha atual para continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="fin-label block mb-1.5">Senha atual</label>
            <input id="password" class="fin-input" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary w-full py-3 text-sm">Confirmar</button>
        </div>
    </form>
</x-guest-layout>
