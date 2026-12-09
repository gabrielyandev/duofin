<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Confirme seu e-mail</h1>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Enviamos um link de confirmação para o seu e-mail. Caso não tenha recebido, solicite um novo abaixo.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3 rounded-xl bg-mint-50 border border-mint-200 text-xs font-bold text-mint-700">
            Um novo link de verificação foi enviado para o seu e-mail.
        </div>
    @endif

    <div class="mt-5 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary">Reenviar verificação</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs font-bold text-slate-500 hover:text-slate-900 underline underline-offset-2 transition">Sair</button>
        </form>
    </div>
</x-guest-layout>
