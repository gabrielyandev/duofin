<x-app-layout>
    @php
        $totalIncome = $transactions->where('type', 'income')->where('status', 'paid')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $periodBalance = $totalIncome - $totalExpense;
        $paymentLabels = [
            'pix' => 'PIX',
            'credit_card' => 'Crédito',
            'debit' => 'Débito',
            'debit_card' => 'Débito',
            'cash' => 'Dinheiro',
            'bank_transfer' => 'Transferência',
        ];
    @endphp

    <div
        class="space-y-5"
        x-data="{
            deleteModalOpen: false,
            deleteTxId: null,
            deleteTxDescription: '',
            deleteTxIsInstallment: false,
            deleteActionUrl: '',

            confirmDelete(id, description, isInstallment, url) {
                window.haptic('warning');
                this.deleteTxId = id;
                this.deleteTxDescription = description;
                this.deleteTxIsInstallment = isInstallment;
                this.deleteActionUrl = url;
                this.deleteModalOpen = true;
            },

            editTxModalOpen: false,
            editTxAction: '',
            editTxData: {
                id: null,
                description: '',
                amount: '',
                due_date: '',
                category_id: '',
                account_id: '',
                status: 'pending',
                type: 'expense',
                payment_method: 'pix'
            },
            openEditTx(tx) {
                window.haptic('light');
                this.editTxData = {
                    id: tx.id,
                    description: tx.description,
                    amount: parseFloat(tx.amount).toFixed(2),
                    due_date: (tx.due_date ? String(tx.due_date).substring(0, 10) : ''),
                    category_id: tx.category_id,
                    account_id: tx.account_id,
                    status: tx.status || 'pending',
                    type: tx.type || 'expense',
                    payment_method: tx.payment_method || 'pix'
                };
                this.editTxAction = '/transactions/' + tx.id;
                this.editTxModalOpen = true;
            }
        }"
        @keydown.escape.window="deleteModalOpen = false; editTxModalOpen = false"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Extrato compartilhado</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">Lançamentos</h1>
            </div>
            <button type="button" @click="createTxModalOpen = true" class="btn-primary self-start sm:self-auto">
                <x-lucide-plus class="w-4 h-4" />
                <span>Novo lançamento</span>
            </button>
        </div>

        <!-- Summary KPI Row -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Registros</span>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1.5 num">{{ $transactions->total() }}</div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Entradas pagas</span>
                <div class="text-xl sm:text-2xl font-extrabold text-mint-600 mt-1.5 num transition" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($totalIncome, 2, ',', '.') }}
                </div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Despesas no filtro</span>
                <div class="text-xl sm:text-2xl font-extrabold text-coral-600 mt-1.5 num transition" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($totalExpense, 2, ',', '.') }}
                </div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Saldo do período</span>
                <div class="text-xl sm:text-2xl font-extrabold mt-1.5 num transition {{ $periodBalance >= 0 ? 'text-slate-900' : 'text-coral-600' }}" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($periodBalance, 2, ',', '.') }}
                </div>
            </div>
        </section>

        <!-- Filters -->
        <form method="GET" action="{{ route('transactions.index') }}" class="fin-card p-4 sm:p-5 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div>
                    <label class="fin-label block mb-1">Ano</label>
                    <select name="year" class="fin-input text-xs py-2">
                        @for ($y = now()->year - 2; $y <= now()->year + 2; $y++)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Mês</label>
                    <select name="month" class="fin-input text-xs py-2">
                        @php
                            $months = [
                                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
                            ];
                        @endphp
                        @foreach ($months as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $month == $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Categoria</label>
                    <select name="category_id" class="fin-input text-xs py-2">
                        <option value="">Todas</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $selectedCategoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Conta</label>
                    <select name="account_id" class="fin-input text-xs py-2">
                        <option value="">Todas</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $selectedAccountId == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Situação</label>
                    <select name="status" class="fin-input text-xs py-2">
                        <option value="">Todas</option>
                        <option value="paid" {{ $selectedStatus === 'paid' ? 'selected' : '' }}>Pago / Recebido</option>
                        <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Pendente</option>
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Tipo</label>
                    <select name="type" class="fin-input text-xs py-2">
                        <option value="">Todos</option>
                        <option value="expense" {{ $selectedType === 'expense' ? 'selected' : '' }}>Despesa</option>
                        <option value="income" {{ $selectedType === 'income' ? 'selected' : '' }}>Receita</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="relative w-full sm:max-w-sm">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Buscar por descrição..." enterkeyhint="search" class="fin-input text-xs py-2 pl-9" />
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-lucide-search class="w-3.5 h-3.5" />
                    </div>
                </div>

                <div class="flex items-center gap-2 justify-end shrink-0">
                    <a href="{{ route('transactions.index') }}" class="btn-secondary py-2">Limpar</a>
                    <button type="submit" class="btn-dark py-2 px-5">Filtrar</button>
                </div>
            </div>
        </form>

        <!-- Statement Container -->
        <section class="fin-card overflow-hidden">
            <!-- Mobile Card List -->
            <div class="block lg:hidden divide-y divide-slate-100">
                @forelse ($transactions as $tx)
                    @php
                        $methodLabel = $paymentLabels[$tx->payment_method] ?? $tx->payment_method;
                    @endphp
                    <div class="p-4 space-y-2.5 hover:bg-slate-50/60 transition">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-xs font-bold text-slate-700 num shrink-0">{{ $tx->due_date->format('d/m/Y') }}</span>
                                @if ($tx->category)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold truncate" style="background-color: {{ $tx->category->color }}18; color: {{ $tx->category->color }}">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $tx->category->color }}"></span>
                                        <span class="truncate">{{ $tx->category->name }}</span>
                                    </span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('transactions.update-status', $tx) }}" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold transition {{ $tx->isPaid() ? 'bg-mint-50 text-mint-700' : 'bg-amberfin-50 text-amberfin-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $tx->isPaid() ? 'bg-mint-600' : 'bg-amberfin-500' }}"></span>
                                    <span>{{ $tx->isPaid() ? 'Pago' : 'Pendente' }}</span>
                                </button>
                            </form>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 break-words">{{ $tx->description }}</div>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    @if ($tx->isInstallment())
                                        <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-amberfin-100 text-amberfin-700">
                                            Parcela {{ $tx->installment_number }}/{{ $tx->total_installments }}
                                        </span>
                                    @endif
                                    @if ($methodLabel)
                                        <span class="text-[11px] text-slate-400 font-medium">{{ $methodLabel }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-sm font-extrabold shrink-0 num {{ $tx->isIncome() ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                                {{ $tx->isIncome() ? '+' : '-' }} {{ $tx->formatted_amount }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-2 text-[11px] text-slate-500 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-semibold text-slate-700 truncate">{{ $tx->account?->name ?? 'Conta' }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="truncate">{{ $tx->user?->name }}</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" @click="openEditTx({{ json_encode($tx) }})" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition" title="Editar">
                                    <x-lucide-pencil class="w-4 h-4" />
                                </button>
                                <button type="button" @click="confirmDelete('{{ $tx->id }}', '{{ addslashes($tx->display_description) }}', {{ $tx->isInstallment() ? 'true' : 'false' }}, '{{ route('transactions.destroy', $tx) }}')" class="p-1.5 text-slate-400 hover:text-coral-600 rounded-lg hover:bg-coral-50 transition" title="Excluir">
                                    <x-lucide-trash-2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-4 text-center">
                        <p class="text-sm font-bold text-slate-700">Nenhuma transação encontrada</p>
                        <p class="text-xs text-slate-400 mt-1">Ajuste os filtros ou toque em + para criar um lançamento.</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Data Table -->
            <div class="hidden lg:block overflow-x-auto w-full">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-5">Vencimento</th>
                            <th class="py-3.5 px-5">Descrição</th>
                            <th class="py-3.5 px-5">Categoria</th>
                            <th class="py-3.5 px-5">Conta</th>
                            <th class="py-3.5 px-5">Responsável</th>
                            <th class="py-3.5 px-5">Situação</th>
                            <th class="py-3.5 px-5 text-right">Valor</th>
                            <th class="py-3.5 px-5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($transactions as $tx)
                            @php
                                $methodLabel = $paymentLabels[$tx->payment_method] ?? $tx->payment_method;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5 whitespace-nowrap num">
                                    <div class="font-bold text-slate-900">{{ $tx->due_date->format('d/m/Y') }}</div>
                                    @if ($tx->paid_at)
                                        <div class="text-[10px] text-slate-400">Pago em {{ $tx->paid_at->format('d/m') }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 text-sm">{{ $tx->description }}</span>
                                        @if ($tx->isInstallment())
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-amberfin-100 text-amberfin-700">
                                                {{ $tx->installment_number }}/{{ $tx->total_installments }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($methodLabel)
                                        <div class="text-[11px] text-slate-400 mt-0.5 font-medium">{{ $methodLabel }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if ($tx->category)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold" style="background-color: {{ $tx->category->color }}18; color: {{ $tx->category->color }}">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $tx->category->color }}"></span>
                                            <span>{{ $tx->category->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-slate-700 font-semibold">
                                    {{ $tx->account?->name ?? '—' }}
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                            {{ $tx->user?->initials ?? '?' }}
                                        </div>
                                        <span class="text-slate-600 font-semibold">{{ $tx->user?->name }}</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <form method="POST" action="{{ route('transactions.update-status', $tx) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Alternar status" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition active:scale-95 {{ $tx->isPaid() ? 'bg-mint-50 text-mint-700 hover:bg-mint-100' : 'bg-amberfin-50 text-amberfin-700 hover:bg-amberfin-100' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $tx->isPaid() ? 'bg-mint-600' : 'bg-amberfin-500' }}"></span>
                                            <span>{{ $tx->isPaid() ? 'Pago' : 'Pendente' }}</span>
                                        </button>
                                    </form>
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-right font-extrabold text-sm num {{ $tx->isIncome() ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                                    {{ $tx->isIncome() ? '+' : '-' }} {{ $tx->formatted_amount }}
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="openEditTx({{ json_encode($tx) }})" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition" title="Editar">
                                            <x-lucide-pencil class="w-4 h-4" />
                                        </button>
                                        <button type="button" @click="confirmDelete('{{ $tx->id }}', '{{ addslashes($tx->display_description) }}', {{ $tx->isInstallment() ? 'true' : 'false' }}, '{{ route('transactions.destroy', $tx) }}')" class="p-1.5 text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 transition" title="Excluir">
                                            <x-lucide-trash-2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-16 text-center">
                                    <p class="text-sm font-bold text-slate-700">Nenhum lançamento encontrado</p>
                                    <p class="text-xs text-slate-400 mt-1">Ajuste os filtros ou adicione um novo lançamento.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $transactions->links() }}
                </div>
            @endif
        </section>

        <!-- Delete Confirmation Modal -->
        <div x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-center justify-center min-h-dvh px-4 py-8">
                <div x-show="deleteModalOpen" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="deleteModalOpen = false"></div>

                <div x-show="deleteModalOpen" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-4 scale-95" class="relative z-10 w-full max-w-md p-6 bg-white rounded-3xl shadow-modal border border-slate-900/[0.06]">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-2xl bg-coral-50 text-coral-600 flex items-center justify-center">
                            <x-lucide-alert-triangle class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Excluir lançamento</h3>
                            <p class="text-xs text-slate-500">Esta ação não pode ser desfeita</p>
                        </div>
                    </div>

                    <p class="mt-4 text-sm text-slate-600">
                        Deseja remover <strong class="text-slate-900" x-text="deleteTxDescription"></strong>?
                    </p>

                    <div class="mt-6 space-y-2">
                        <form method="POST" :action="deleteActionUrl">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="delete_scope" value="only_this">
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-coral-600 hover:bg-coral-700 text-white transition flex items-center justify-center gap-1.5">
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                <span x-text="deleteTxIsInstallment ? 'Excluir apenas esta parcela' : 'Excluir lançamento'"></span>
                            </button>
                        </form>

                        <template x-if="deleteTxIsInstallment">
                            <form method="POST" :action="deleteActionUrl">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="delete_scope" value="all_future">
                                <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white transition flex items-center justify-center gap-1.5">
                                    <x-lucide-calendar-x class="w-3.5 h-3.5 text-amberfin-400" />
                                    <span>Excluir esta e todas as parcelas futuras</span>
                                </button>
                            </form>
                        </template>

                        <button type="button" @click="deleteModalOpen = false" class="btn-secondary w-full">Cancelar</button>
                    </div>
                </div>
            </div>
        </div>

        @include('transactions.edit-modal')
    </div>
</x-app-layout>
