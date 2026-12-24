@php
    $modalCategories = \App\Models\Category::orderBy('name')->get(['id', 'name', 'type', 'color', 'icon']);
    $modalAccounts = \App\Models\Account::orderBy('name')->get();
    $defaultAccountId = $modalAccounts->first()?->id ? (string) $modalAccounts->first()->id : '';
    $isSoloModal = Auth::user()?->currentWorkspace?->isSolo() ?? false;
@endphp

<div
    x-show="createTxModalOpen"
    class="fixed inset-0 z-50 overflow-y-auto"
    style="display: none;"
    x-cloak
    x-data="{
        type: 'expense',
        launchMode: 'single',
        rawAmount: '',
        formattedAmount: '',
        installments: 2,
        frequency: 'monthly',
        endDate: '',
        autoMarkPaid: false,
        paymentMethod: 'pix',
        status: 'paid',
        description: '',
        categoryId: '',
        accountId: '{{ $defaultAccountId }}',
        idempotencyKey: '',
        allCategories: @js($modalCategories),

        init() {
            this.regenerateIdempotencyKey();
            this.$watch('createTxModalOpen', (isOpen) => {
                if (isOpen) {
                    this.regenerateIdempotencyKey();
                }
            });
        },

        regenerateIdempotencyKey() {
            this.idempotencyKey = (window.crypto && typeof window.crypto.randomUUID === 'function')
                ? window.crypto.randomUUID()
                : ('tx_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10));
        },

        get isInstallment() {
            return this.type === 'expense' && this.launchMode === 'installment';
        },

        get isRecurring() {
            return this.launchMode === 'recurring';
        },

        handleAmountInput(event) {
            const formatted = window.formatBankCurrency ? window.formatBankCurrency(event.target.value) : { display: event.target.value, numeric: event.target.value };
            this.formattedAmount = formatted.display;
            this.rawAmount = formatted.numeric;
            event.target.value = formatted.display;
        },

        get filteredCategories() {
            const matches = this.allCategories.filter(c => c.type === this.type);
            return matches.length > 0 ? matches : this.allCategories;
        },

        get quickCategories() {
            return this.filteredCategories.slice(0, 5);
        },

        setType(newType) {
            this.type = newType;
            if (newType === 'income' && this.launchMode === 'installment') {
                this.launchMode = 'single';
            }
            if (this.categoryId && !this.filteredCategories.some(c => String(c.id) === String(this.categoryId))) {
                this.categoryId = '';
            }
        },

        setLaunchMode(newMode) {
            this.launchMode = newMode;
            if (newMode === 'installment') {
                this.paymentMethod = 'credit_card';
            }
        },

        get estimatedInstallment() {
            let clean = String(this.rawAmount).replace(/[^\d,\.]/g, '').replace(',', '.');
            let amt = parseFloat(clean) || 0;
            let count = parseInt(this.installments) || 2;
            if (count < 2) count = 2;
            let val = amt / count;
            return val.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
        },

        incrementInstallments() {
            if (this.installments < 48) this.installments++;
        },

        decrementInstallments() {
            if (this.installments > 2) this.installments--;
        }
    }"
>
    <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
        <div
            x-show="createTxModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm"
            @click="createTxModalOpen = false"
        ></div>

        <div
            x-show="createTxModalOpen"
            x-transition:enter="ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            class="relative z-10 w-full max-w-xl px-5 pt-4 sm:p-7 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[92dvh] overflow-y-auto"
        >
            <div class="ios-sheet-handle" aria-hidden="true"></div>

            <!-- Header -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-2xl flex items-center justify-center transition-colors"
                        :class="type === 'expense' ? 'bg-coral-50 text-coral-600' : 'bg-mint-50 text-mint-600'"
                    >
                        <x-lucide-arrow-down-left x-show="type === 'expense'" class="w-5 h-5" />
                        <x-lucide-arrow-up-right x-show="type === 'income'" class="w-5 h-5" style="display: none;" />
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900" x-text="type === 'expense' ? 'Nova Despesa' : 'Nova Receita'"></h3>
                        <p class="text-xs text-slate-500">
                            {{ $isSoloModal ? 'Lançamento nas suas finanças pessoais' : 'Lançamento no orçamento do casal' }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="createTxModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <form method="POST" action="{{ route('transactions.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" :value="idempotencyKey">

                <!-- Type Segmented Control -->
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 rounded-2xl">
                    <button
                        type="button"
                        @click="setType('expense')"
                        :class="type === 'expense' ? 'bg-white text-coral-600 shadow-xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="min-h-[40px] py-2 text-xs rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <x-lucide-arrow-down class="w-3.5 h-3.5" />
                        <span>Despesa</span>
                    </button>
                    <button
                        type="button"
                        @click="setType('income')"
                        :class="type === 'income' ? 'bg-white text-mint-600 shadow-xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="min-h-[40px] py-2 text-xs rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <x-lucide-arrow-up class="w-3.5 h-3.5" />
                        <span>Receita</span>
                    </button>
                    <input type="hidden" name="type" :value="type">
                </div>

                <!-- Launch Mode: À Vista | Parcelado | Recorrente -->
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-900">Forma de lançamento</span>
                        <span
                            class="text-[11px] text-slate-500 text-right"
                            x-text="launchMode === 'installment' ? 'Divide nos meses futuros' : (launchMode === 'recurring' ? 'Repete automaticamente' : 'Lançamento único')"
                        ></span>
                    </div>
                    <div class="grid gap-1 p-1 bg-slate-200/70 rounded-xl" :class="type === 'expense' ? 'grid-cols-3' : 'grid-cols-2'">
                        <button
                            type="button"
                            @click="setLaunchMode('single')"
                            :class="launchMode === 'single' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 font-semibold'"
                            class="min-h-[36px] px-2 py-1 text-xs rounded-lg transition"
                        >
                            À vista
                        </button>
                        <button
                            type="button"
                            x-show="type === 'expense'"
                            @click="setLaunchMode('installment')"
                            :class="launchMode === 'installment' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 font-semibold'"
                            class="min-h-[36px] px-2 py-1 text-xs rounded-lg transition"
                        >
                            Parcelado
                        </button>
                        <button
                            type="button"
                            @click="setLaunchMode('recurring')"
                            :class="launchMode === 'recurring' ? 'bg-white text-cobalt-700 shadow-xs font-bold' : 'text-slate-600 font-semibold'"
                            class="min-h-[36px] px-2 py-1 text-xs rounded-lg transition inline-flex items-center justify-center gap-1"
                        >
                            <x-lucide-repeat class="w-3.5 h-3.5" />
                            <span>Recorrente</span>
                        </button>
                    </div>
                </div>
                <input type="hidden" name="is_installment" :value="isInstallment ? '1' : '0'">
                <input type="hidden" name="is_recurring" :value="isRecurring ? '1' : '0'">

                <!-- Description & Amount -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="modal_description" class="fin-label block mb-1.5">Descrição</label>
                        <input
                            type="text"
                            name="description"
                            id="modal_description"
                            x-model="description"
                            enterkeyhint="next"
                            required
                            :placeholder="isRecurring ? 'Ex: Aluguel, Netflix, Academia' : 'Ex: Mercado, Almoço'"
                            class="fin-input"
                        />
                    </div>

                    <div>
                        <label for="modal_amount_display" class="fin-label block mb-1.5">
                            <span x-text="isInstallment ? 'Valor total da compra' : (isRecurring ? 'Valor por período' : 'Valor')"></span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 font-bold text-xs">R$</span>
                            <input
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                enterkeyhint="next"
                                id="modal_amount_display"
                                :value="formattedAmount"
                                @input="handleAmountInput($event)"
                                required
                                placeholder="0,00"
                                class="fin-input pl-10 font-extrabold num text-base"
                            />
                            <input type="hidden" name="amount" :value="rawAmount" />
                        </div>
                    </div>
                </div>

                <!-- Dynamic Installments -->
                <div
                    x-show="isInstallment"
                    x-transition
                    class="p-4 rounded-2xl bg-amberfin-50 border border-amberfin-200 space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="fin-label text-amberfin-700">Divisão em parcelas</span>
                        <span class="font-mono text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-amberfin-200/80 text-amberfin-700" x-text="installments + 'x'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs text-amberfin-700 font-semibold mb-1.5">Quantidade (2 a 48)</label>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="decrementInstallments()" aria-label="Diminuir parcelas" class="w-10 h-10 rounded-xl bg-white border border-amberfin-200 text-amberfin-700 font-bold flex items-center justify-center hover:bg-amberfin-100 active:scale-95 transition">&minus;</button>
                                <input type="number" inputmode="numeric" name="total_installments" min="2" max="48" x-model="installments" class="w-full h-10 text-center font-mono text-sm font-bold rounded-xl border border-amberfin-200 bg-white focus:border-amberfin-500 focus:ring-amberfin-500 num" />
                                <button type="button" @click="incrementInstallments()" aria-label="Aumentar parcelas" class="w-10 h-10 rounded-xl bg-white border border-amberfin-200 text-amberfin-700 font-bold flex items-center justify-center hover:bg-amberfin-100 active:scale-95 transition">+</button>
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-amberfin-200/80">
                            <div class="text-[11px] text-slate-500 font-medium">Estimativa por parcela</div>
                            <div class="text-base font-extrabold text-slate-900 mt-0.5 num" x-text="estimatedInstallment"></div>
                            <div class="text-[10px] text-amberfin-700 font-semibold">Ajuste de centavos na 1ª parcela</div>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Recurring Schedule Options -->
                <div
                    x-show="isRecurring"
                    x-transition
                    class="p-4 rounded-2xl bg-cobalt-50/75 border border-cobalt-200/80 space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="fin-label text-cobalt-700">Configuração da recorrência</span>
                        <span class="text-[11px] font-bold text-cobalt-700">Automática</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="modal_frequency" class="block text-xs text-cobalt-800 font-semibold mb-1.5">Frequência</label>
                            <select name="frequency" id="modal_frequency" x-model="frequency" class="fin-input bg-white">
                                <option value="monthly">Mensal (todo mês)</option>
                                <option value="weekly">Semanal (toda semana)</option>
                                <option value="yearly">Anual (todo ano)</option>
                            </select>
                        </div>
                        <div>
                            <label for="modal_end_date" class="block text-xs text-cobalt-800 font-semibold mb-1.5">Encerrar em (opcional)</label>
                            <input type="date" name="end_date" id="modal_end_date" x-model="endDate" class="fin-input bg-white" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 pt-1 cursor-pointer">
                        <input type="checkbox" name="auto_mark_paid" value="1" x-model="autoMarkPaid" class="rounded border-cobalt-300 text-cobalt-600 focus:ring-cobalt-600" />
                        <span class="text-xs font-semibold text-cobalt-900">Marcar próximos ciclos como pagos automaticamente</span>
                    </label>
                </div>

                <!-- 1-Tap Quick Category Chips (AAS design-ux Efficiency) -->
                <div x-show="quickCategories.length > 0" class="space-y-1.5">
                    <span class="fin-label block">Acesso rápido · Categoria</span>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <template x-for="cat in quickCategories" :key="cat.id">
                            <button
                                type="button"
                                @click="categoryId = String(cat.id)"
                                :class="String(categoryId) === String(cat.id) ? 'bg-cobalt-600 text-white border-cobalt-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                                class="min-h-[34px] px-3 py-1 rounded-full border text-xs font-bold transition active:scale-95"
                                x-text="cat.name"
                            ></button>
                        </template>
                    </div>
                </div>

                <!-- Category (Smart-filtered by type) & Account (Auto-defaulted) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="modal_category_id" class="fin-label block mb-1.5">Categoria</label>
                        <select name="category_id" id="modal_category_id" x-model="categoryId" required class="fin-input">
                            <option value="">Selecione...</option>
                            <template x-for="cat in filteredCategories" :key="cat.id">
                                <option :value="String(cat.id)" x-text="cat.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label for="modal_account_id" class="fin-label block mb-1.5">Conta</label>
                        <select name="account_id" id="modal_account_id" x-model="accountId" required class="fin-input">
                            <option value="">Selecione...</option>
                            @foreach ($modalAccounts as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->name }} ({{ $acc->formatted_current_balance }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Due Date & Payment Method -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="modal_due_date" class="fin-label block mb-1.5">
                            <span x-text="isInstallment ? 'Vencimento da 1ª parcela' : (isRecurring ? 'Primeira cobrança' : 'Data de vencimento')"></span>
                        </label>
                        <input type="date" name="due_date" id="modal_due_date" value="{{ date('Y-m-d') }}" required class="fin-input" />
                    </div>

                    <div>
                        <label for="modal_payment_method" class="fin-label block mb-1.5">Meio de pagamento</label>
                        <select name="payment_method" id="modal_payment_method" x-model="paymentMethod" required class="fin-input">
                            <option value="pix">PIX</option>
                            <option value="credit_card">Cartão de Crédito</option>
                            <option value="debit">Cartão de Débito</option>
                            <option value="cash">Dinheiro</option>
                        </select>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <label class="fin-label block mb-1.5">Situação do primeiro lançamento</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label
                            class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                            :class="status === 'paid' ? 'border-mint-500 bg-mint-50/70 text-mint-700' : 'border-slate-200 bg-white text-slate-600'"
                        >
                            <input type="radio" name="status" value="paid" x-model="status" class="text-mint-600 focus:ring-mint-600 border-slate-300">
                            <div class="text-xs">
                                <div class="font-bold">Pago / Recebido</div>
                                <div class="text-[10px] text-slate-500">Efetivado agora</div>
                            </div>
                        </label>
                        <label
                            class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                            :class="status === 'pending' ? 'border-amberfin-500 bg-amberfin-50 text-amberfin-700' : 'border-slate-200 bg-white text-slate-600'"
                        >
                            <input type="radio" name="status" value="pending" x-model="status" class="text-amberfin-600 focus:ring-amberfin-500 border-slate-300">
                            <div class="text-xs">
                                <div class="font-bold">Pendente</div>
                                <div class="text-[10px] text-slate-500">Agendado no vencimento</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createTxModalOpen = false" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary px-5">
                        <x-lucide-check class="w-4 h-4" />
                        <span x-text="isRecurring ? 'Salvar recorrência' : 'Salvar lançamento'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
