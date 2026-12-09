<section class="max-w-xl space-y-5">
    <header>
        <h2 class="text-base font-extrabold text-coral-600">Excluir conta</h2>
        <p class="mt-0.5 text-xs text-slate-500 leading-relaxed">
            Ao excluir sua conta, seus dados de acesso e registros pessoais serão removidos permanentemente. Esta ação não pode ser desfeita.
        </p>
    </header>

    <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        Excluir minha conta
    </x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 bg-white">
            @csrf
            @method('delete')

            <h2 class="text-lg font-extrabold text-slate-900">Tem certeza que deseja excluir sua conta?</h2>
            <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">
                Digite sua senha atual abaixo para confirmar a exclusão permanente da sua conta e dados associados.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="Senha" class="sr-only" />
                <x-text-input id="password" name="password" type="password" class="mt-1 block w-full sm:w-3/4" placeholder="Sua senha atual" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5 text-xs text-coral-600" />
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <x-danger-button>Excluir conta</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
