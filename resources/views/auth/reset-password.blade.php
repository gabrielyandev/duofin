<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Criar nova senha</h1>
        <p class="text-xs text-slate-500 mt-1">Defina uma nova senha para sua conta.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="fin-label block mb-1.5">E-mail</label>
            <input id="email" class="fin-input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password" class="fin-label block mb-1.5">Nova senha</label>
            <input id="password" class="fin-input" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div>
            <label for="password_confirmation" class="fin-label block mb-1.5">Confirmar senha</label>
            <input id="password_confirmation" class="fin-input" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-coral-600" />
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary w-full py-3 text-sm">Salvar nova senha</button>
        </div>
    </form>
</x-guest-layout>
