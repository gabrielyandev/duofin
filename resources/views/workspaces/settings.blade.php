<x-app-layout>
    @php
        $isSolo = $workspace->isSolo();
        $hasTwoMembers = $members->count() > 1;
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header -->
        <div>
            <p class="text-xs font-semibold text-slate-500">{{ $isSolo ? 'Finanças pessoais' : 'Espaço compartilhado' }}</p>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">
                {{ $isSolo ? 'Meu Espaço Financeiro' : 'Workspace & Casal' }}
            </h1>
        </div>

        <!-- Mode & Connection Banner -->
        <section class="p-6 sm:p-7 rounded-3xl bg-gradient-to-br from-cobalt-600 to-cobalt-800 text-white shadow-card">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    <div class="flex items-center -space-x-2.5 shrink-0">
                        @foreach ($members as $member)
                            <x-user-avatar :user="$member" size="xl" :tone="$loop->first ? 'light' : 'teal'" class="ring-2 ring-cobalt-600 shadow-sm" />
                        @endforeach
                        @if (! $isSolo && $members->count() < 2)
                            <div class="w-12 h-12 rounded-full border-2 border-dashed border-white/40 bg-white/10 text-white/80 flex items-center justify-center">
                                <x-lucide-user-plus class="w-5 h-5" />
                            </div>
                        @endif
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-white">
                            @if ($isSolo)
                                Modo individual · 1 pessoa
                            @else
                                {{ $members->count() }}/2 membros ativos
                            @endif
                        </span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-white mt-1.5">
                            @if ($isSolo)
                                Gestão financeira individual
                            @elseif ($members->count() === 2)
                                Casal conectado
                            @else
                                Aguardando parceiro(a)
                            @endif
                        </h2>
                        <p class="text-xs text-cobalt-100 mt-0.5">
                            @if ($isSolo)
                                Interface focada apenas em você, sem telas de convite. Você pode ativar o modo casal quando quiser.
                            @elseif ($members->count() === 2)
                                Vocês dois acompanham contas, lançamentos e projeções em tempo real.
                            @else
                                Envie seu código de convite para conectar a conta do seu parceiro(a) — ou mude para o modo individual abaixo.
                            @endif
                        </p>
                    </div>
                </div>

                @if (! $isSolo && $members->count() < 2)
                    <button type="button" @click="inviteModalOpen = true" class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-cobalt-700 font-extrabold text-xs shadow-sm transition shrink-0 self-start sm:self-center">
                        Convidar parceiro
                    </button>
                @endif
            </div>
        </section>

        <!-- Workspace Name & Usage Mode Switcher -->
        <section class="fin-card p-6 sm:p-7" x-data="{ mode: '{{ old('mode', $workspace->mode ?? 'couple') }}' }">
            <h2 class="text-base font-extrabold text-slate-900">Configurações e modo de uso</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-5">Personalize o nome do espaço e escolha se deseja gerenciar sozinho ou a dois.</p>

            <form method="POST" action="{{ route('workspaces.update') }}" class="space-y-5 max-w-xl">
                @csrf
                @method('PUT')

                <div>
                    <label for="workspace_name" class="fin-label block mb-1.5">Nome do espaço</label>
                    <input id="workspace_name" type="text" name="name" value="{{ old('name', $workspace->name) }}" required class="fin-input">
                </div>

                <div>
                    <span class="fin-label block mb-2">Modo de uso</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label
                            @if (! $hasTwoMembers) @click="mode = 'solo'" @endif
                            :class="mode === 'solo' ? 'border-cobalt-600 bg-cobalt-50/70 ring-2 ring-cobalt-600/15' : 'border-slate-200 bg-white'"
                            class="rounded-2xl border p-4 transition flex items-start gap-3 {{ $hasTwoMembers ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer hover:border-slate-300' }}"
                        >
                            <input type="radio" name="mode" value="solo" x-model="mode" class="sr-only" @disabled($hasTwoMembers) />
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="mode === 'solo' ? 'bg-cobalt-600 text-white' : 'bg-slate-100 text-slate-500'">
                                <x-lucide-user-round class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-slate-900">Individual (1 pessoa)</div>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">
                                    Oculta convites e divisão do casal, destacando seus compromissos fixos.
                                </p>
                            </div>
                        </label>

                        <label
                            @click="mode = 'couple'"
                            :class="mode === 'couple' ? 'border-cobalt-600 bg-cobalt-50/70 ring-2 ring-cobalt-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                            class="cursor-pointer rounded-2xl border p-4 transition flex items-start gap-3"
                        >
                            <input type="radio" name="mode" value="couple" x-model="mode" class="sr-only" />
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="mode === 'couple' ? 'bg-cobalt-600 text-white' : 'bg-slate-100 text-slate-500'">
                                <x-lucide-users-round class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-slate-900">Casal (até 2 pessoas)</div>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">
                                    Compartilha contas, alertas e equilíbrio de despesas com seu par.
                                </p>
                            </div>
                        </label>
                    </div>

                    @if ($hasTwoMembers)
                        <p class="mt-2 text-[11px] text-slate-500">
                            Este workspace já possui 2 pessoas vinculadas, por isso o modo casal permanece ativo.
                        </p>
                    @endif
                </div>

                <button type="submit" class="btn-primary">Salvar alterações</button>
            </form>
        </section>

        <!-- Members List -->
        <section class="fin-card p-6 sm:p-7">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ $isSolo ? 'Titular da conta' : 'Membros vinculados' }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $isSolo ? 'Espaço privado individual' : 'Capacidade máxima estrita de 2 pessoas' }}</p>
                </div>
                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                    {{ $members->count() }}/{{ $workspace->maxMembers() }}
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($members as $member)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-user-avatar :user="$member" size="lg" :tone="$loop->first ? 'cobalt' : 'teal'" />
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

        <!-- Invite Code (shown only in Couple mode to keep Solo experience clean) -->
        @if (! $isSolo)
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
        @endif
    </div>
</x-app-layout>
