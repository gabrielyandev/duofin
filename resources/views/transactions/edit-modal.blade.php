@php
    $modalCategories = \App\Models\Category::orderBy('name')->get(['id', 'name', 'type']);
    $modalAccounts = \App\Models\Account::orderBy('name')->get();
@endphp

<!-- Edit Transaction Modal (iOS Bottom Sheet on mobile) -->
<div
    x-show="editTxModalOpen"
    class="fixed inset-0 z-50 overflow-y-auto"
    style="display: none;"
    x-cloak
    x-data="{
        allCategories: @js($modalCategories),
        get filteredCategories() {
            const currentType = editTxData.type || 'expense';
            const matches = this.allCategories.filter(c => c.type === currentType || String(c.id) === String(editTxData.category_id));
            return matches.length > 0 ? matches : this.allCategories;
        }
    }"
>
    <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
        <div
            x-show="editTxModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm"
            @click="editTxModalOpen = false; window.haptic('light')"
        ></div>

        <div
            x-show="editTxModalOpen"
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
                        <x-lucide-pencil class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Editar lançamento</h3>
                        <p class="text-xs text-slate-500">Atualize valor, data, conta ou categoria</p>
                    </div>
                </div>
                <button type="button" @click="editTxModalOpen = false; window.haptic('light')" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <form :action="editTxAction" method="POST" class="mt-5 space-y-4" onsubmit="window.haptic('success')">
                @csrf
                @method('PUT')

                <!-- Type -->
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 rounded-2xl">
                    <button
                        type="button"
                        @click="editTxData.type = 'expense'; window.haptic('light')"
                        :class="editTxData.type === 'expense' ? 'bg-white text-coral-600 shadow-xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="min-h-[40px] py-2 text-xs rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <x-lucide-arrow-down class="w-3.5 h-3.5" />
                        <span>Despesa</span>
                    </button>
                    <button
                        type="button"
                        @click="editTxData.type = 'income'; window.haptic('light')"
                        :class="editTxData.type === 'income' ? 'bg-white text-mint-600 shadow-xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="min-h-[40px] py-2 text-xs rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <x-lucide-arrow-up class="w-3.5 h-3.5" />
                        <span>Receita</span>
                    </button>
                    <input type="hidden" name="type" :value="editTxData.type">
                </div>

                <div>
                    <label class="fin-label block mb-1.5">Descrição</label>
                    <input type="text" name="description" x-model="editTxData.description" required class="fin-input" placeholder="Ex: Mercado, Aluguel">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="fin-label block mb-1.5">Valor</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 font-bold text-xs">R$</span>
                            <input type="number" step="0.01" inputmode="decimal" name="amount" x-model="editTxData.amount" required class="fin-input pl-10 font-extrabold num" placeholder="0,00">
                        </div>
                    </div>

                    <div>
                        <label class="fin-label block mb-1.5">Data de vencimento</label>
                        <input type="date" name="due_date" x-model="editTxData.due_date" required class="fin-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="fin-label block mb-1.5">Categoria</label>
                        <select name="category_id" x-model="editTxData.category_id" required class="fin-input">
                            <template x-for="cat in filteredCategories" :key="cat.id">
                                <option :value="cat.id" x-text="cat.name" :selected="String(cat.id) === String(editTxData.category_id)"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="fin-label block mb-1.5">Conta</label>
                        <select name="account_id" x-model="editTxData.account_id" required class="fin-input">
                            @foreach ($modalAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="fin-label block mb-1.5">Situação</label>
                        <select name="status" x-model="editTxData.status" required class="fin-input">
                            <option value="pending">Pendente</option>
                            <option value="paid">Pago / Recebido</option>
                        </select>
                    </div>

                    <div>
                        <label class="fin-label block mb-1.5">Meio de pagamento</label>
                        <select name="payment_method" x-model="editTxData.payment_method" class="fin-input">
                            <option value="pix">PIX</option>
                            <option value="credit_card">Cartão de Crédito</option>
                            <option value="debit">Cartão de Débito</option>
                            <option value="debit_card">Cartão de Débito (legado)</option>
                            <option value="cash">Dinheiro</option>
                            <option value="bank_transfer">Transferência / Boleto</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="editTxModalOpen = false; window.haptic('light')" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary px-5">
                        <x-lucide-check class="w-4 h-4" />
                        <span>Salvar alterações</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
