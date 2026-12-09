<section class="max-w-xl">
    <header>
        <h2 class="text-base font-extrabold text-slate-900">Informações do perfil</h2>
        <p class="mt-0.5 text-xs text-slate-500">Atualize seu nome de exibição e endereço de e-mail.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nome" />
            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-1.5 text-xs text-coral-600" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-1.5 text-xs text-coral-600" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-xs text-slate-600">
                        Seu e-mail ainda não foi verificado.
                        <button form="send-verification" class="underline text-cobalt-600 hover:text-cobalt-700 font-bold">Reenviar verificação</button>
                    </p>
                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1.5 font-bold text-xs text-mint-600">Novo link de verificação enviado.</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-primary-button>Salvar alterações</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-xs font-bold text-mint-600">Salvo.</p>
            @endif
        </div>
    </form>
</section>
