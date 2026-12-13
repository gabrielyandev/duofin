<x-app-layout>
    @php
        $totalConsolidated = $accounts->sum(fn ($acc) => $acc->current_balance);
    @endphp

    <div
        class="space-y-6"
        x-data="{
            createAccModalOpen: false,
            selectedColor: '#2563EB',
            editAccountModalOpen: false,
            editAccountAction: '',
            editAccountData: { id: null, name: '', initial_balance: '', color: '#2563EB' },
            openEditAccount(acc) {
                window.haptic('light');
                this.editAccountData = {
                    id: acc.id,
                    name: acc.name,
                    initial_balance: acc.initial_balance,
                    color: acc.color || '#2563EB'
                };
                this.editAccountAction = '/accounts/' + acc.id;
                this.editAccountModalOpen = true;
            }
        }"
        @keydown.escape.window="createAccModalOpen = false; editAccountModalOpen = false"
    >
        <!-- Header (Inline iOS action pill on mobile & desktop) -->
        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Saldos e carteiras</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5 truncate">Contas bancárias</h1>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('transactions.import.create') }}" class="btn-secondary px-3 sm:px-3.5" title="Importar extrato OFX ou CSV">
                    <x-lucide-upload class="w-4 h-4 text-slate-500" />
                    <span class="hidden sm:inline">Importar OFX/CSV</span>
                </a>
                <button type="button" @click="createAccModalOpen = true; window.haptic('light')" class="btn-primary px-3.5 sm:px-4">
                    <x-lucide-plus class="w-4 h-4" />
                    <span class="hidden sm:inline">Nova conta</span>
                    <span class="sm:hidden">Nova</span>
                </button>
            </div>
        </div>

        <!-- Consolidated Total Hero Card -->
        <section class="fin-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center shrink-0">
                    <x-lucide-wallet class="w-6 h-6" />
                </div>
                <div>
                    <span class="text-xs font-bold text-slate-500">Saldo consolidado em todas as contas</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 num mt-0.5 transition whitespace-nowrap" :class="privacyMode ? 'blur-md select-none' : ''">
                        R$ {{ number_format($totalConsolidated, 2, ',', '.') }}
                    </div>
                </div>
            </div>
            <div class="text-xs text-slate-500 sm:text-right">
                <div class="font-bold text-slate-800">{{ $accounts->count() }} {{ $accounts->count() === 1 ? 'conta ativa' : 'contas ativas' }}</div>
                <div>Atualizado automaticamente pelas transações pagas</div>
            </div>
        </section>

        <!-- Accounts Grid (Clean Organizze / Minhas Economias bank cards — zero AI blobs or dots) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($accounts as $acc)
                <article class="fin-card p-6 hover:shadow-card-hover transition flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div
                                class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shrink-0"
                                style="background-color: {{ $acc->color }}"
                            >
                                <x-lucide-landmark class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-extrabold text-slate-900 truncate">{{ $acc->name }}</h3>
                                <div class="text-[11px] text-slate-400 font-semibold mt-0.5 num">
                                    Base: {{ $acc->formatted_initial_balance }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 -mr-1.5 -mt-1">
                            <button
                                type="button"
                                @click="openEditAccount({{ json_encode($acc) }})"
                                class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 active:scale-95 transition"
                                title="Editar conta"
                                aria-label="Editar conta {{ $acc->name }}"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </button>
                            <form method="POST" action="{{ route('accounts.destroy', $acc) }}" onsubmit="return confirm('Deseja excluir esta conta? Todas as transações associadas serão removidas.');">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 active:scale-95 transition"
                                    title="Excluir conta"
                                    aria-label="Excluir conta {{ $acc->name }}"
                                >
                                    <x-lucide-trash-2 class="w-4 h-4" />
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-7 pt-4 border-t border-slate-100">
                        <span class="fin-label block">Saldo atual</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight num mt-1 transition whitespace-nowrap" :class="privacyMode ? 'blur-md select-none' : ''">
                            {{ $acc->formatted_current_balance }}
                        </div>
                        <div class="mt-2 text-xs text-slate-400 font-medium">
                            {{ $acc->transactions()->count() }} movimentações registradas
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full fin-card py-14 px-6 text-center">
                    <p class="text-base font-extrabold text-slate-800">Nenhuma conta cadastrada</p>
                    <p class="text-xs text-slate-400 mt-1">Cadastre as contas do casal (ex: Nubank, Itaú, Inter).</p>
                    <button type="button" @click="createAccModalOpen = true" class="btn-primary mt-4">
                        <x-lucide-plus class="w-4 h-4" />
                        <span>Cadastrar primeira conta</span>
                    </button>
                </div>
            @endforelse
        </div>

        <!-- Create Account Modal (iOS Bottom Sheet on mobile) -->
        <div x-show="createAccModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div x-show="createAccModalOpen" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="createAccModalOpen = false"></div>

                <div x-show="createAccModalOpen" x-transition:enter="ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" class="relative z-10 w-full max-w-md px-5 pt-4 sm:p-6 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[90dvh] overflow-y-auto">
                    <div class="ios-sheet-handle" aria-hidden="true"></div>

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Nova conta bancária</h3>
                            <p class="text-xs text-slate-500">Adicione uma carteira ou conta corrente</p>
                        </div>
                        <button type="button" @click="createAccModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('accounts.store') }}" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label class="fin-label block mb-1.5">Nome da conta / banco</label>
                            <input type="text" name="name" required placeholder="Ex: Nubank, Itaú, Carteira" class="fin-input">
                        </div>

                        <div>
                            <label class="fin-label block mb-1.5">Saldo inicial</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs text-slate-400 font-bold">R$</span>
                                <input type="number" step="0.01" inputmode="decimal" name="initial_balance" value="0.00" required class="fin-input pl-10 font-extrabold num">
                            </div>
                        </div>

                        <div>
                            <label class="fin-label block mb-2">Cor do banco</label>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                @php
                                    $bankColors = ['#2563EB', '#820AD1', '#EC7000', '#059669', '#E11D48', '#0F172A', '#0D9488'];
                                @endphp
                                @foreach ($bankColors as $bColor)
                                    <button type="button" @click="selectedColor = '{{ $bColor }}'" class="w-9 h-9 rounded-full border-2 transition hover:scale-105 active:scale-95" :class="selectedColor === '{{ $bColor }}' ? 'border-slate-900 ring-2 ring-slate-200 scale-105' : 'border-white'" style="background-color: {{ $bColor }}"></button>
                                @endforeach
                            </div>
                            <input type="hidden" name="color" :value="selectedColor">
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="createAccModalOpen = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary px-5">Salvar conta</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @include('accounts.edit-modal')
    </div>
</x-app-layout>
