<x-app-layout>
    @php
        $totalIncome = $transactions->where('type', 'income')->where('status', 'paid')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $periodBalance = $totalIncome - $totalExpense;
        $isSoloStatement = Auth::user()?->currentWorkspace?->isSolo() ?? false;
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
        <!-- Header (Inline iOS CTA on mobile & desktop) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">{{ $isSoloStatement ? 'Extrato pessoal' : 'Extrato compartilhado' }}</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5 truncate">Lançamentos</h1>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a href="{{ route('recurring.index') }}" class="btn-secondary px-3 sm:px-3.5" title="Gerenciar compras recorrentes">
                    <x-lucide-repeat class="w-4 h-4 text-cobalt-600" />
                    <span>Recorrentes</span>
                </a>
                <a href="{{ route('transactions.import.create') }}" class="btn-secondary px-3 sm:px-3.5" title="Importar extrato OFX ou CSV">
                    <x-lucide-upload class="w-4 h-4 text-slate-500" />
                    <span class="hidden sm:inline">Importar OFX/CSV</span>
                    <span class="sm:hidden">Importar</span>
                </a>
                <button type="button" @click="createTxModalOpen = true" class="btn-primary px-3.5 sm:px-4">
                    <x-lucide-plus class="w-4 h-4" />
                    <span class="hidden sm:inline">Novo lançamento</span>
                    <span class="sm:hidden">Novo</span>
                </button>
            </div>
        </div>

        <!-- Summary KPI Row -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Registros</span>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1.5 num">{{ $transactions->total() }}</div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Entradas pagas</span>
                <div class="text-xl sm:text-2xl font-extrabold text-mint-600 mt-1.5 num transition whitespace-nowrap" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($totalIncome, 2, ',', '.') }}
                </div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Despesas no filtro</span>
                <div class="text-xl sm:text-2xl font-extrabold text-coral-600 mt-1.5 num transition whitespace-nowrap" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($totalExpense, 2, ',', '.') }}
                </div>
            </div>
            <div class="fin-card p-4 sm:p-5">
                <span class="text-xs font-bold text-slate-500 block">Saldo do período</span>
                <div class="text-xl sm:text-2xl font-extrabold mt-1.5 num transition whitespace-nowrap {{ $periodBalance >= 0 ? 'text-slate-900' : 'text-coral-600' }}" :class="privacyMode ? 'blur-md select-none' : ''">
                    R$ {{ number_format($periodBalance, 2, ',', '.') }}
                </div>
            </div>
        </section>

        <!-- Filters (42px Apple HIG inputs + single custom chevron) -->
        <form method="GET" action="{{ route('transactions.index') }}" class="fin-card p-4 sm:p-5 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div>
                    <label class="fin-label block mb-1">Ano</label>
                    <select name="year" class="fin-input text-xs">
                        @for ($y = now()->year - 2; $y <= now()->year + 2; $y++)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Mês</label>
                    <select name="month" class="fin-input text-xs">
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
                    <select name="category_id" class="fin-input text-xs">
                        <option value="">Todas</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $selectedCategoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Conta</label>
                    <select name="account_id" class="fin-input text-xs">
                        <option value="">Todas</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $selectedAccountId == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Situação</label>
                    <select name="status" class="fin-input text-xs">
                        <option value="">Todas</option>
                        <option value="paid" {{ $selectedStatus === 'paid' ? 'selected' : '' }}>Pago / Recebido</option>
                        <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Pendente</option>
                    </select>
                </div>

                <div>
                    <label class="fin-label block mb-1">Tipo</label>
                    <select name="type" class="fin-input text-xs">
                        <option value="">Todos</option>
                        <option value="expense" {{ $selectedType === 'expense' ? 'selected' : '' }}>Despesa</option>
                        <option value="income" {{ $selectedType === 'income' ? 'selected' : '' }}>Receita</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="relative w-full sm:max-w-sm">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Buscar por descrição..." enterkeyhint="search" class="fin-input text-xs pl-9" />
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-lucide-search class="w-4 h-4" />
                    </div>
                </div>

                <div class="flex items-center gap-2 justify-end shrink-0">
                    <a href="{{ route('transactions.index') }}" class="btn-secondary">Limpar</a>
                    <button type="submit" class="btn-dark px-5">Filtrar</button>
                </div>
            </div>
        </form>

        <!-- Mobile Swipe Affordance Hint (AAS design-ux Discoverability, dismissible) -->
        @if ($transactions->count() > 0)
            <div
                x-data="{ seen: localStorage.getItem('duofin_swipe_hint_seen') === '1' }"
                x-show="!seen"
                class="lg:hidden px-3.5 py-2.5 rounded-2xl bg-cobalt-50/75 border border-cobalt-100 flex items-center justify-between gap-2 text-[11px] font-semibold text-cobalt-800"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <x-lucide-move-horizontal class="w-4 h-4 text-cobalt-600 shrink-0" />
                    <span>Dica: deslize um lançamento para a esquerda para pagar, editar ou apagar.</span>
                </div>
                <button
                    type="button"
                    @click="seen = true; localStorage.setItem('duofin_swipe_hint_seen', '1')"
                    class="p-1 text-cobalt-500 hover:text-cobalt-800 shrink-0"
                    aria-label="Entendi"
                >
                    <x-lucide-x class="w-3.5 h-3.5" />
                </button>
            </div>
        @endif

        <!-- Statement Container -->
        <section class="fin-card overflow-hidden">
            <!-- Mobile Card List (with 1:1 horizontal swipe quick actions) -->
            <div class="block lg:hidden divide-y divide-slate-100">
                @forelse ($transactions as $tx)
                    @php
                        $methodLabel = $paymentLabels[$tx->payment_method] ?? $tx->payment_method;
                    @endphp
                    <div
                        x-data="txSwipeCard"
                        class="relative overflow-hidden bg-slate-100"
                    >
                        <!-- Revealed Swipe Actions Underneath -->
                        <div class="absolute inset-y-0 right-0 flex items-stretch w-[148px]" aria-hidden="true">
                            <form method="POST" action="{{ route('transactions.update-status', $tx) }}" class="flex-1 flex">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="flex-1 flex flex-col items-center justify-center gap-1 text-[10px] font-bold text-white {{ $tx->isPaid() ? 'bg-amberfin-500' : 'bg-mint-600' }}"
                                    aria-label="{{ $tx->isPaid() ? 'Marcar pendente' : 'Marcar pago' }}"
                                >
                                    <x-lucide-check-circle-2 class="w-4 h-4" />
                                    <span>{{ $tx->isPaid() ? 'Pendente' : 'Pagar' }}</span>
                                </button>
                            </form>
                            <button
                                type="button"
                                @click="close(); openEditTx({{ json_encode($tx) }})"
                                class="w-[50px] flex flex-col items-center justify-center gap-1 bg-cobalt-600 text-white text-[10px] font-bold"
                                aria-label="Editar {{ $tx->description }}"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                                <span>Editar</span>
                            </button>
                            <button
                                type="button"
                                @click="close(); confirmDelete('{{ $tx->id }}', '{{ addslashes($tx->display_description) }}', {{ $tx->isInstallment() ? 'true' : 'false' }}, '{{ route('transactions.destroy', $tx) }}')"
                                class="w-[48px] flex flex-col items-center justify-center gap-1 bg-coral-600 text-white text-[10px] font-bold"
                                aria-label="Excluir {{ $tx->description }}"
                            >
                                <x-lucide-trash-2 class="w-4 h-4" />
                                <span>Apagar</span>
                            </button>
                        </div>

                        <!-- Swipeable Foreground Surface -->
                        <div
                            @touchstart.passive="onTouchStart($event)"
                            @touchmove.passive="onTouchMove($event)"
                            @touchend.passive="onTouchEnd()"
                            @touchcancel.passive="onTouchEnd()"
                            :style="`transform: translateX(${offsetX}px); transition: ${dragging ? 'none' : 'transform 220ms cubic-bezier(0.32, 0.72, 0, 1)'};`"
                            class="relative z-10 bg-white p-4 space-y-2.5 tx-swipe-surface"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-xs font-bold text-slate-700 num shrink-0">{{ $tx->due_date->format('d/m/Y') }}</span>
                                    @if ($tx->category)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-[11px] font-bold truncate" style="background-color: {{ $tx->category->color }}16; color: {{ $tx->category->color }}">
                                            <x-category-icon :icon="$tx->category->icon" class="w-3 h-3 shrink-0" />
                                            <span class="truncate">{{ $tx->category->name }}</span>
                                        </span>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('transactions.update-status', $tx) }}" class="shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="min-h-[32px] inline-flex items-center gap-1.5 px-2.5 rounded-xl text-[11px] font-bold active:scale-95 transition {{ $tx->isPaid() ? 'bg-mint-50 text-mint-700' : 'bg-amberfin-50 text-amberfin-700' }}">
                                        @if ($tx->isPaid())
                                            <x-lucide-check-circle-2 class="w-3.5 h-3.5 text-mint-600" />
                                            <span>Pago</span>
                                        @else
                                            <x-lucide-clock class="w-3.5 h-3.5 text-amberfin-600" />
                                            <span>Pendente</span>
                                        @endif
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
                                        @elseif ($tx->isRecurring())
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-cobalt-50 text-cobalt-700">
                                                <x-lucide-repeat class="w-2.5 h-2.5" />
                                                <span>Fixo</span>
                                            </span>
                                        @endif
                                        @if ($methodLabel)
                                            <span class="text-[11px] text-slate-400 font-medium">{{ $methodLabel }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-sm font-extrabold shrink-0 num whitespace-nowrap {{ $tx->isIncome() ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                                    {{ $tx->isIncome() ? '+' : '-' }} {{ $tx->formatted_amount }}
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-2 text-[11px] text-slate-500 border-t border-slate-100">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-semibold text-slate-700 truncate">{{ $tx->account?->name ?? 'Conta' }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="truncate">{{ $tx->user?->name }}</span>
                                </div>

                                <div class="flex items-center gap-1 shrink-0 -mr-1.5">
                                    <button type="button" @click="openEditTx({{ json_encode($tx) }})" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 active:scale-95 transition" title="Editar" aria-label="Editar {{ $tx->description }}">
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </button>
                                    <button type="button" @click="confirmDelete('{{ $tx->id }}', '{{ addslashes($tx->display_description) }}', {{ $tx->isInstallment() ? 'true' : 'false' }}, '{{ route('transactions.destroy', $tx) }}')" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 active:scale-95 transition" title="Excluir" aria-label="Excluir {{ $tx->description }}">
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </div>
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
                            @if (! $isSoloStatement)
                                <th class="py-3.5 px-5">Responsável</th>
                            @endif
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
                                        @elseif ($tx->isRecurring())
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-cobalt-50 text-cobalt-700">
                                                <x-lucide-repeat class="w-2.5 h-2.5" />
                                                <span>Fixo</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($methodLabel)
                                        <div class="text-[11px] text-slate-400 mt-0.5 font-medium">{{ $methodLabel }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if ($tx->category)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold" style="background-color: {{ $tx->category->color }}16; color: {{ $tx->category->color }}">
                                            <x-category-icon :icon="$tx->category->icon" class="w-3.5 h-3.5" />
                                            <span>{{ $tx->category->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-slate-700 font-semibold">
                                    {{ $tx->account?->name ?? '—' }}
                                </td>

                                @if (! $isSoloStatement)
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <x-user-avatar :user="$tx->user" size="xs" tone="dark" />
                                            <span class="text-slate-600 font-semibold">{{ $tx->user?->name }}</span>
                                        </div>
                                    </td>
                                @endif

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <form method="POST" action="{{ route('transactions.update-status', $tx) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Alternar status" class="min-h-[30px] inline-flex items-center gap-1.5 px-2.5 rounded-xl text-[11px] font-bold transition active:scale-95 {{ $tx->isPaid() ? 'bg-mint-50 text-mint-700 hover:bg-mint-100' : 'bg-amberfin-50 text-amberfin-700 hover:bg-amberfin-100' }}">
                                            @if ($tx->isPaid())
                                                <x-lucide-check-circle-2 class="w-3.5 h-3.5 text-mint-600" />
                                                <span>Pago</span>
                                            @else
                                                <x-lucide-clock class="w-3.5 h-3.5 text-amberfin-600" />
                                                <span>Pendente</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-right font-extrabold text-sm num {{ $tx->isIncome() ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                                    {{ $tx->isIncome() ? '+' : '-' }} {{ $tx->formatted_amount }}
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="openEditTx({{ json_encode($tx) }})" class="w-9 h-9 inline-flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition" title="Editar" aria-label="Editar {{ $tx->description }}">
                                            <x-lucide-pencil class="w-4 h-4" />
                                        </button>
                                        <button type="button" @click="confirmDelete('{{ $tx->id }}', '{{ addslashes($tx->display_description) }}', {{ $tx->isInstallment() ? 'true' : 'false' }}, '{{ route('transactions.destroy', $tx) }}')" class="w-9 h-9 inline-flex items-center justify-center text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 transition" title="Excluir" aria-label="Excluir {{ $tx->description }}">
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

        <!-- Delete Confirmation Modal (iOS Bottom Sheet on mobile) -->
        <div x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div x-show="deleteModalOpen" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="deleteModalOpen = false"></div>

                <div x-show="deleteModalOpen" x-transition:enter="ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" class="relative z-10 w-full max-w-md px-5 pt-4 sm:p-6 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet">
                    <div class="ios-sheet-handle" aria-hidden="true"></div>

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-coral-50 text-coral-600 flex items-center justify-center">
                                <x-lucide-alert-triangle class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Excluir lançamento</h3>
                                <p class="text-xs text-slate-500">Esta ação não pode ser desfeita</p>
                            </div>
                        </div>
                        <button type="button" @click="deleteModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <p class="mt-4 text-sm text-slate-600">
                        Deseja remover <strong class="text-slate-900" x-text="deleteTxDescription"></strong>?
                    </p>

                    <div class="mt-6 space-y-2.5">
                        <form method="POST" :action="deleteActionUrl">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="delete_scope" value="only_this">
                            <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl text-xs font-bold bg-coral-600 hover:bg-coral-700 text-white active:scale-[0.98] transition flex items-center justify-center gap-1.5">
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                <span x-text="deleteTxIsInstallment ? 'Excluir apenas esta parcela' : 'Excluir lançamento'"></span>
                            </button>
                        </form>

                        <template x-if="deleteTxIsInstallment">
                            <form method="POST" :action="deleteActionUrl">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="delete_scope" value="all_future">
                                <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white active:scale-[0.98] transition flex items-center justify-center gap-1.5">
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
