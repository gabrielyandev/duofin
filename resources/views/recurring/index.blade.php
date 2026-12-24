<x-app-layout>
    @php
        $paymentLabels = [
            'pix' => 'PIX',
            'credit_card' => 'Cartão de Crédito',
            'debit' => 'Cartão de Débito',
            'cash' => 'Dinheiro',
        ];
        $defaultAccountId = $accounts->first()?->id ? (string) $accounts->first()->id : '';
    @endphp

    <div
        class="space-y-6"
        x-data="{
            createModalOpen: false,
            editModalOpen: false,
            editing: null,
            editAction: '',
            createType: 'expense',
            createAmountDisplay: '',
            createAmountNumeric: '',
            createCategoryId: '',
            createAccountId: '{{ $defaultAccountId }}',
            allCategories: @js($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'type' => $c->type])),

            get filteredCreateCategories() {
                const matches = this.allCategories.filter(c => c.type === this.createType);
                return matches.length > 0 ? matches : this.allCategories;
            },

            handleCreateAmount(event) {
                const formatted = window.formatBankCurrency ? window.formatBankCurrency(event.target.value) : { display: event.target.value, numeric: event.target.value };
                this.createAmountDisplay = formatted.display;
                this.createAmountNumeric = formatted.numeric;
                event.target.value = formatted.display;
            },

            openEdit(item, actionUrl) {
                this.editing = {
                    id: item.id,
                    description: item.description,
                    amount: item.amount,
                    type: item.type,
                    category_id: String(item.category_id),
                    account_id: String(item.account_id),
                    payment_method: item.payment_method,
                    frequency: item.frequency,
                    next_run_date: item.next_run_date ? String(item.next_run_date).substring(0, 10) : '',
                    end_date: item.end_date ? String(item.end_date).substring(0, 10) : '',
                    auto_mark_paid: Boolean(item.auto_mark_paid),
                };
                this.editAction = actionUrl;
                this.editModalOpen = true;
            }
        }"
        @keydown.escape.window="createModalOpen = false; editModalOpen = false"
        @duofin:close-sheets.window="createModalOpen = false; editModalOpen = false"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Assinaturas e compromissos fixos</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">Lançamentos Recorrentes</h1>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('transactions.index') }}" class="btn-secondary">
                    <x-lucide-arrow-left-right class="w-4 h-4" />
                    <span>Extrato</span>
                </a>
                <button type="button" @click="createModalOpen = true" class="btn-primary">
                    <x-lucide-repeat class="w-4 h-4" />
                    <span>Nova recorrência</span>
                </button>
            </div>
        </div>

        <!-- Monthly Fixed Summary Strip -->
        <section class="fin-card overflow-hidden">
            <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                        <x-lucide-arrow-down-left class="w-4 h-4 text-coral-600" />
                        <span>Despesas fixas / mês</span>
                    </div>
                    <div class="mt-2.5 text-2xl font-extrabold text-coral-600 num" :class="privacyMode ? 'blur-md select-none' : ''">
                        {{ $summary['formatted_monthly_expenses'] }}
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400 font-medium">Estimativa mensal das regras ativas</p>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                        <x-lucide-arrow-up-right class="w-4 h-4 text-mint-600" />
                        <span>Receitas fixas / mês</span>
                    </div>
                    <div class="mt-2.5 text-2xl font-extrabold text-mint-600 num" :class="privacyMode ? 'blur-md select-none' : ''">
                        {{ $summary['formatted_monthly_income'] }}
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400 font-medium">Salários e entradas recorrentes</p>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                        <x-lucide-repeat class="w-4 h-4 text-cobalt-600" />
                        <span>Regras ativas</span>
                    </div>
                    <div class="mt-2.5 text-2xl font-extrabold text-slate-900 num">
                        {{ $summary['active_count'] }}
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400 font-medium">Geradas automaticamente no extrato</p>
                </div>
            </div>
        </section>

        <!-- Recurring Items List -->
        <section class="fin-card overflow-hidden">
            @forelse ($recurringItems as $item)
                <div class="p-4 sm:p-5 border-b border-slate-100 last:border-b-0 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $item->is_active ? 'bg-white' : 'bg-slate-50/70 opacity-75' }}">
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <div
                            class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0"
                            style="background-color: {{ ($item->category?->color ?? '#2563EB') }}18; color: {{ $item->category?->color ?? '#2563EB' }}"
                        >
                            @if ($item->category)
                                <x-category-icon :icon="$item->category->icon" class="w-5 h-5" />
                            @else
                                <x-lucide-repeat class="w-5 h-5" />
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-sm font-extrabold text-slate-900 truncate">{{ $item->description }}</h2>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-cobalt-50 text-cobalt-700">
                                    <x-lucide-repeat class="w-3 h-3" />
                                    <span>{{ $item->frequency_label }}</span>
                                </span>
                                @if (! $item->is_active)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-200 text-slate-600">Pausada</span>
                                @elseif ($item->auto_mark_paid)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-mint-50 text-mint-700">Débito automático</span>
                                @endif
                            </div>

                            <div class="mt-1.5 flex items-center gap-2 flex-wrap text-xs text-slate-500">
                                <span class="font-semibold text-slate-700">{{ $item->category?->name ?? 'Geral' }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span>{{ $item->account?->name ?? 'Conta' }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span>{{ $paymentLabels[$item->payment_method] ?? $item->payment_method }}</span>
                                @if ($item->is_active && $item->next_run_date)
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="font-semibold text-slate-700 num">Próximo: {{ $item->next_run_date->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-3 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 shrink-0">
                        <div class="text-base font-extrabold num whitespace-nowrap {{ $item->type === 'income' ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                            {{ $item->type === 'income' ? '+' : '-' }} {{ $item->formatted_amount }}
                        </div>

                        <div class="flex items-center gap-1">
                            <form method="POST" action="{{ route('recurring.toggle', $item) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="min-h-[36px] px-2.5 rounded-xl text-xs font-bold border transition active:scale-95 {{ $item->is_active ? 'border-slate-200 text-slate-600 hover:bg-slate-50' : 'border-mint-200 bg-mint-50 text-mint-700 hover:bg-mint-100' }}"
                                    title="{{ $item->is_active ? 'Pausar recorrência' : 'Retomar recorrência' }}"
                                >
                                    {{ $item->is_active ? 'Pausar' : 'Retomar' }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="openEdit({{ json_encode($item) }}, '{{ route('recurring.update', $item) }}')"
                                class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 active:scale-95 transition"
                                title="Editar recorrência"
                                aria-label="Editar {{ $item->description }}"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </button>

                            <form method="POST" action="{{ route('recurring.destroy', $item) }}" onsubmit="return confirm('Remover esta regra recorrente? Os lançamentos já criados no extrato continuarão salvos.');">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-coral-600 hover:bg-coral-50 active:scale-95 transition"
                                    title="Excluir recorrência"
                                    aria-label="Excluir {{ $item->description }}"
                                >
                                    <x-lucide-trash-2 class="w-4 h-4" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-14 px-6 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center mb-3">
                        <x-lucide-repeat class="w-6 h-6" />
                    </div>
                    <h2 class="text-sm font-extrabold text-slate-800">Nenhuma compra recorrente cadastrada</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                        Cadastre aluguel, internet, streaming, academia ou salário uma única vez e o DuoFin lança automaticamente todos os meses.
                    </p>
                    <button type="button" @click="createModalOpen = true" class="btn-primary mt-5">
                        <x-lucide-plus class="w-4 h-4" />
                        <span>Cadastrar primeira recorrência</span>
                    </button>
                </div>
            @endforelse
        </section>

        <!-- Create Recurring Bottom Sheet -->
        <div x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div x-show="createModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="createModalOpen = false"></div>

                <div
                    x-show="createModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                    class="relative z-10 w-full max-w-lg px-5 pt-4 sm:p-7 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[92dvh] overflow-y-auto"
                >
                    <div class="ios-sheet-handle" aria-hidden="true"></div>

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center">
                                <x-lucide-repeat class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Nova Recorrência</h3>
                                <p class="text-xs text-slate-500">Repete automaticamente conforme a frequência</p>
                            </div>
                        </div>
                        <button type="button" @click="createModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('recurring.store') }}" class="mt-5 space-y-4">
                        @csrf

                        <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 rounded-2xl">
                            <button type="button" @click="createType = 'expense'" :class="createType === 'expense' ? 'bg-white text-coral-600 shadow-xs font-extrabold' : 'text-slate-500 font-semibold'" class="min-h-[40px] py-2 text-xs rounded-xl transition">
                                Despesa fixa
                            </button>
                            <button type="button" @click="createType = 'income'" :class="createType === 'income' ? 'bg-white text-mint-600 shadow-xs font-extrabold' : 'text-slate-500 font-semibold'" class="min-h-[40px] py-2 text-xs rounded-xl transition">
                                Receita fixa
                            </button>
                            <input type="hidden" name="type" :value="createType" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="fin-label block mb-1.5">Descrição</label>
                                <input type="text" name="description" required enterkeyhint="next" placeholder="Ex: Netflix, Aluguel, Salário" class="fin-input" />
                            </div>
                            <div>
                                <label class="fin-label block mb-1.5">Valor</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 font-bold text-xs">R$</span>
                                    <input type="text" inputmode="numeric" autocomplete="off" :value="createAmountDisplay" @input="handleCreateAmount($event)" required placeholder="0,00" class="fin-input pl-10 font-extrabold num text-base" />
                                    <input type="hidden" name="amount" :value="createAmountNumeric" />
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="fin-label block mb-1.5">Frequência</label>
                                <select name="frequency" required class="fin-input">
                                    <option value="monthly">Mensal (todo mês)</option>
                                    <option value="weekly">Semanal (toda semana)</option>
                                    <option value="yearly">Anual (todo ano)</option>
                                </select>
                            </div>
                            <div>
                                <label class="fin-label block mb-1.5">Primeira data</label>
                                <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="fin-input" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="fin-label block mb-1.5">Categoria</label>
                                <select name="category_id" x-model="createCategoryId" required class="fin-input">
                                    <option value="">Selecione...</option>
                                    <template x-for="cat in filteredCreateCategories" :key="cat.id">
                                        <option :value="cat.id" x-text="cat.name"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="fin-label block mb-1.5">Conta</label>
                                <select name="account_id" x-model="createAccountId" required class="fin-input">
                                    <option value="">Selecione...</option>
                                    @foreach ($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="fin-label block mb-1.5">Meio de pagamento</label>
                                <select name="payment_method" required class="fin-input">
                                    <option value="credit_card">Cartão de Crédito</option>
                                    <option value="pix">PIX</option>
                                    <option value="debit">Cartão de Débito</option>
                                    <option value="cash">Dinheiro</option>
                                </select>
                            </div>
                            <div>
                                <label class="fin-label block mb-1.5">Data final (opcional)</label>
                                <input type="date" name="end_date" class="fin-input" />
                            </div>
                        </div>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-100 cursor-pointer">
                            <input type="checkbox" name="auto_mark_paid" value="1" class="rounded border-slate-300 text-cobalt-600 focus:ring-cobalt-600" />
                            <span class="text-xs font-semibold text-slate-700">Marcar automaticamente como pago no vencimento</span>
                        </label>

                        <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                            <button type="button" @click="createModalOpen = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary px-6">Salvar recorrência</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Recurring Bottom Sheet -->
        <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="editModalOpen = false"></div>

                <div x-show="editModalOpen" class="relative z-10 w-full max-w-lg px-5 pt-4 sm:p-7 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[92dvh] overflow-y-auto">
                    <div class="ios-sheet-handle" aria-hidden="true"></div>
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <h3 class="text-base font-extrabold text-slate-900">Editar Recorrência</h3>
                        <button type="button" @click="editModalOpen = false" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <template x-if="editing">
                        <form method="POST" :action="editAction" class="mt-5 space-y-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="type" :value="editing.type" />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="fin-label block mb-1.5">Descrição</label>
                                    <input type="text" name="description" x-model="editing.description" required class="fin-input" />
                                </div>
                                <div>
                                    <label class="fin-label block mb-1.5">Valor (R$)</label>
                                    <input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount" x-model="editing.amount" required class="fin-input font-bold num" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="fin-label block mb-1.5">Frequência</label>
                                    <select name="frequency" x-model="editing.frequency" required class="fin-input">
                                        <option value="monthly">Mensal</option>
                                        <option value="weekly">Semanal</option>
                                        <option value="yearly">Anual</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="fin-label block mb-1.5">Próximo vencimento</label>
                                    <input type="date" name="next_run_date" x-model="editing.next_run_date" required class="fin-input" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="fin-label block mb-1.5">Categoria</label>
                                    <select name="category_id" x-model="editing.category_id" required class="fin-input">
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="fin-label block mb-1.5">Conta</label>
                                    <select name="account_id" x-model="editing.account_id" required class="fin-input">
                                        @foreach ($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="fin-label block mb-1.5">Meio de pagamento</label>
                                    <select name="payment_method" x-model="editing.payment_method" required class="fin-input">
                                        <option value="credit_card">Cartão de Crédito</option>
                                        <option value="pix">PIX</option>
                                        <option value="debit">Cartão de Débito</option>
                                        <option value="cash">Dinheiro</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="fin-label block mb-1.5">Data final (opcional)</label>
                                    <input type="date" name="end_date" x-model="editing.end_date" class="fin-input" />
                                </div>
                            </div>

                            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-100 cursor-pointer">
                                <input type="checkbox" name="auto_mark_paid" value="1" x-model="editing.auto_mark_paid" class="rounded border-slate-300 text-cobalt-600 focus:ring-cobalt-600" />
                                <span class="text-xs font-semibold text-slate-700">Marcar automaticamente como pago no vencimento</span>
                            </label>

                            <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                                <button type="button" @click="editModalOpen = false" class="btn-secondary">Cancelar</button>
                                <button type="submit" class="btn-primary px-6">Atualizar regra</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
