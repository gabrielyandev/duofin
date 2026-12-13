<section
    class="max-w-xl"
    x-data="{
        previewUrl: @js($user->avatar_url),
        removeAvatar: false,
        fileName: '',
        selectPhoto(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.fileName = file.name;
            this.removeAvatar = false;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        clearPhoto() {
            this.previewUrl = null;
            this.fileName = '';
            this.removeAvatar = true;
            if (this.$refs.avatarInput) {
                this.$refs.avatarInput.value = '';
            }
        }
    }"
>
    <header>
        <h2 class="text-base font-extrabold text-slate-900">Informações do perfil</h2>
        <p class="mt-0.5 text-xs text-slate-500">Atualize sua foto de perfil, nome de exibição e endereço de e-mail.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <!-- Profile Photo Uploader -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="relative w-16 h-16 rounded-full bg-slate-900 text-white font-extrabold text-lg flex items-center justify-center overflow-hidden ring-2 ring-white shadow-sm shrink-0">
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                </template>
                <template x-if="!previewUrl">
                    <span>{{ $user->initials }}</span>
                </template>
            </div>

            <div class="flex-1 min-w-0">
                <span class="fin-label block">Foto de perfil</span>
                <p class="text-xs text-slate-500 mt-0.5">JPG, PNG ou WebP · máximo 2 MB.</p>
                <p x-show="fileName" class="text-[11px] font-bold text-cobalt-600 mt-1 truncate" x-text="'Selecionado: ' + fileName" style="display: none;"></p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <input
                        x-ref="avatarInput"
                        id="avatar"
                        name="avatar"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="selectPhoto($event)"
                        class="hidden"
                    />
                    <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'" />

                    <button type="button" @click="$refs.avatarInput.click()" class="btn-secondary min-h-[36px] py-1.5 px-3 text-xs">
                        <x-lucide-camera class="w-3.5 h-3.5 text-slate-500" />
                        <span x-text="previewUrl ? 'Trocar foto' : 'Escolher foto'"></span>
                    </button>

                    <button
                        type="button"
                        x-show="previewUrl"
                        @click="clearPhoto()"
                        class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-coral-600 hover:bg-coral-50 transition"
                        style="display: none;"
                    >
                        <x-lucide-trash-2 class="w-3.5 h-3.5" />
                        <span>Remover</span>
                    </button>
                </div>

                <x-input-error class="mt-1.5 text-xs text-coral-600" :messages="$errors->get('avatar')" />
            </div>
        </div>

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
