<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header -->
        <div>
            <p class="text-xs font-semibold text-slate-500">Espaço compartilhado</p>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">Workspace & Casal</h1>
        </div>

        <!-- Couple Connection Banner -->
        <section class="p-6 sm:p-7 rounded-3xl bg-gradient-to-br from-cobalt-600 to-cobalt-800 text-white shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    <div class="flex items-center -space-x-2.5 shrink-0">
                        @foreach ($members as $member)
                            <div class="w-12 h-12 rounded-full ring-2 ring-cobalt-600 {{ $loop->first ? 'bg-white text-cobalt-700' : 'bg-teal-500 text-white' }} font-extrabold flex items-center justify-center text-sm shadow-sm">
                                {{ $member->initials }}
                            </div>
                        @endforeach
                        @if ($members->count() < 2)
                            <div class="w-12 h-12 rounded-full border-2 border-dashed border-white/40 bg-white/10 text-white/80 flex items-center justify-center">
                                <x-lucide-user-plus class="w-5 h-5" />
                            </div>
                        @endif
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-white">
                            {{ $members->count() }}/2 membros ativos
                        </span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-white mt-1.5">
                            {{ $members->count() === 2 ? 'Casal conectado' : 'Aguardando parceiro(a)' }}
                        </h2>
                        <p class="text-xs text-cobalt-100 mt-0.5">
                            {{ $members->count() === 2 ? 'Vocês dois acompanham contas, lançamentos e projeções em tempo real.' : 'Envie seu código de convite para conectar a conta do seu parceiro(a).' }}
                        </p>
                    </div>
                </div>

                @if ($members->count() < 2)
                    <button type="button" @click="inviteModalOpen = true" class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-cobalt-700 font-extrabold text-xs shadow-sm transition shrink-0 self-start sm:self-center">
                        Convidar parceiro
                    </button>
                @endif
            </div>
        </section>

        <!-- Workspace Rename -->
        <section class="fin-card p-6 sm:p-7">
            <h2 class="text-base font-extrabold text-slate-900">Nome do workspace</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-5">Título exibido no topo da aplicação para vocês dois.</p>

            <form method="POST" action="{{ route('workspaces.update') }}" class="space-y-4 max-w-md">
                @csrf
                @method('PUT')
                <div>
                    <label for="workspace_name" class="fin-label block mb-1.5">Nome</label>
                    <input id="workspace_name" type="text" name="name" value="{{ old('name', $workspace->name) }}" required class="fin-input">
                </div>
                <button type="submit" class="btn-primary">Salvar alterações</button>
            </form>
        </section>

        <!-- Members List -->
        <section class="fin-card p-6 sm:p-7">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Membros vinculados</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Capacidade máxima estrita de 2 pessoas</p>
                </div>
                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">{{ $members->count() }}/2</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($members as $member)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full {{ $loop->first ? 'bg-cobalt-600' : 'bg-teal-600' }} text-white font-extrabold text-xs flex items-center justify-center shrink-0">
                                {{ $member->initials }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 flex items-center gap-1.5 truncate">
                                    <span>{{ $member->name }}</span>
                                    @if ($member->id === Auth::id())
                                        <span class="text-[11px] text-slate-400 font-medium">(você)</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 truncate">{{ $member->email }}</div>
                            </div>
                        </div>

                        <span class="text-[11px] font-bold px-3 py-1 rounded-full shrink-0 {{ $member->pivot->role === 'owner' ? 'bg-slate-100 text-slate-700' : 'bg-mint-50 text-mint-700' }}">
                            {{ $member->pivot->role === 'owner' ? 'Proprietário' : 'Parceiro(a)' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Invite Code -->
        <section class="fin-card p-6 sm:p-7" x-data="{ copied: false }">
            <h2 class="text-base font-extrabold text-slate-900">Código de convite</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-5">Compartilhe este código de 8 caracteres com seu parceiro(a).</p>

            <div class="flex items-center gap-2.5 max-w-md">
                <div class="flex-1 px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 font-mono text-lg font-extrabold tracking-[0.22em] text-center text-slate-900 select-all">
                    {{ $workspace->invite_code }}
                </div>
                <button
                    type="button"
                    @click="navigator.clipboard.writeText('{{ $workspace->invite_code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="btn-dark py-3 px-4 shrink-0"
                >
                    <span x-show="!copied" class="flex items-center gap-1.5">
                        <x-lucide-copy class="w-4 h-4" />
                        Copiar
                    </span>
                    <span x-show="copied" class="flex items-center gap-1.5 text-mint-200" style="display: none;">
                        <x-lucide-check class="w-4 h-4" />
                        Copiado
                    </span>
                </button>
            </div>

            @if (Auth::user()->isOwnerOfCurrentWorkspace())
                <form method="POST" action="{{ route('workspaces.regenerate-code') }}" class="mt-4" onsubmit="return confirm('Deseja invalidar o código atual e gerar um novo?');">
                    @csrf
                    <button type="submit" class="text-xs text-coral-600 hover:text-coral-700 font-bold underline underline-offset-2 transition">
                        Invalidar e gerar novo código
                    </button>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
