<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <p class="text-xs font-semibold text-slate-500">Conta pessoal</p>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">Meu Perfil</h1>
        </div>

        <div class="fin-card p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="fin-card p-6 sm:p-8">
            @include('profile.partials.passkeys-form')
        </div>

        <div class="fin-card p-6 sm:p-8">
            @include('profile.partials.notifications-form')
        </div>

        <div class="fin-card p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="fin-card border-coral-200 p-6 sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
