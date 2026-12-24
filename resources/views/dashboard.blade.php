<x-app-layout>
    @php
        $prevDate = \Carbon\Carbon::create($currentYear, $currentMonth, 1)->subMonth();
        $nextDate = \Carbon\Carbon::create($currentYear, $currentMonth, 1)->addMonth();
        $isCurrentMonth = ($currentYear === (int) now()->year && $currentMonth === (int) now()->month);
        $savingsRate = $metrics['month_income_paid'] > 0
            ? round(($metrics['month_net_balance'] / $metrics['month_income_paid']) * 100)
            : null;
        $paymentLabels = [
            'pix' => 'PIX',
            'credit_card' => 'Crédito',
            'debit' => 'Débito',
            'debit_card' => 'Débito',
            'cash' => 'Dinheiro',
            'bank_transfer' => 'Transferência',
        ];

        // Keep Donut Chart and Legend 100% synchronized (show up to 6, group overflow into "Outros")
        $rawCategories = $metrics['category_expenses'];
        if (count($rawCategories) > 6) {
            $chartCategories = array_slice($rawCategories, 0, 5);
            $overflow = array_slice($rawCategories, 5);
            $overflowTotal = array_sum(array_column($overflow, 'total'));
            $overflowPct = round(array_sum(array_column($overflow, 'percentage')), 1);
            $chartCategories[] = [
                'name' => 'Outros',
                'color' => '#94A3B8',
                'icon' => 'tag',
                'total' => $overflowTotal,
                'percentage' => $overflowPct,
                'formatted_total' => 'R$ '.number_format($overflowTotal, 2, ',', '.'),
            ];
        } else {
            $chartCategories = $rawCategories;
        }

        // Pure SVG Donut Chart geometry
        $donutRadius = 52;
        $donutCircumference = 2 * pi() * $donutRadius;
        $donutOffset = 0.0;
        $donutSegments = [];
        foreach ($chartCategories as $cat) {
            $fraction = max(0, min(1, ((float) $cat['percentage']) / 100));
            $length = $fraction * $donutCircumference;
            $donutSegments[] = [
                'name' => $cat['name'],
                'color' => $cat['color'],
                'icon' => $cat['icon'] ?? 'tag',
                'percentage' => $cat['percentage'],
                'formatted_total' => $cat['formatted_total'],
                'dash' => max(0, $length - 2.0),
                'gap' => $donutCircumference,
                'offset' => -$donutOffset,
            ];
            $donutOffset += $length;
        }
    @endphp

    <div
        x-data="{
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
        @keydown.escape.window="editAccountModalOpen = false; editTxModalOpen = false"
        class="space-y-5"
    >
        <!-- Header Row: Greeting + Month Navigator (Layer z-20) -->
        <div class="relative z-20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Visão geral</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5">
                    Olá, {{ explode(' ', trim(Auth::user()->name))[0] }}
                </h1>
            </div>

            <!-- Month Selector Pill -->
            <div class="flex items-center gap-2 self-start sm:self-auto" x-data="{ monthPickerOpen: false }">
                @if (! $isCurrentMonth)
                    <a
                        href="{{ route('dashboard') }}"
                        class="min-h-[42px] inline-flex items-center px-3.5 text-xs font-bold text-cobalt-700 bg-cobalt-50 hover:bg-cobalt-100 rounded-full transition active:scale-95"
                    >
                        Hoje
                    </a>
                @endif

                <div class="relative inline-flex items-center liquid-glass-bar rounded-full p-1">
                    <a
                        href="{{ route('dashboard', ['year' => $prevDate->year, 'month' => $prevDate->month]) }}"
                        class="w-10 h-10 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-900/[0.05] active:scale-90 transition"
                        title="Mês anterior"
                        aria-label="Mês anterior"
                    >
                        <x-lucide-chevron-left class="w-4 h-4" />
                    </a>

                    <button
                        type="button"
                        @click="monthPickerOpen = !monthPickerOpen"
                        class="min-h-[40px] sm:min-h-[36px] px-3.5 text-xs font-extrabold text-slate-800 flex items-center gap-1.5 hover:bg-slate-900/[0.04] rounded-full transition"
                    >
                        <x-lucide-calendar class="w-3.5 h-3.5 text-cobalt-600" />
                        <span>{{ $metrics['month_label'] }}</span>
                        <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400" />
                    </button>

                    <a
                        href="{{ route('dashboard', ['year' => $nextDate->year, 'month' => $nextDate->month]) }}"
                        class="w-10 h-10 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-900/[0.05] active:scale-90 transition"
                        title="Próximo mês"
                        aria-label="Próximo mês"
                    >
                        <x-lucide-chevron-right class="w-4 h-4" />
                    </a>

                    <!-- Month Picker Popover -->
                    <div
                        x-show="monthPickerOpen"
                        @click.away="monthPickerOpen = false"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute left-0 sm:left-auto sm:right-0 top-full mt-2.5 w-64 bg-white rounded-2xl shadow-popover border border-slate-900/[0.08] p-3.5 z-50 origin-top-left sm:origin-top-right"
                        style="display: none;"
                    >
                        <div class="flex items-center justify-between px-1 mb-2.5">
                            <span class="fin-label">Competência · {{ $currentYear }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            @php
                                $allMonths = [
                                    1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
                                    5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
                                    9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'
                                ];
                            @endphp
                            @foreach ($allMonths as $num => $shortName)
                                <a
                                    href="{{ route('dashboard', ['year' => $currentYear, 'month' => $num]) }}"
                                    class="min-h-[38px] flex items-center justify-center px-2 text-center text-xs font-bold rounded-xl transition {{ $currentMonth == $num ? 'bg-cobalt-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    {{ $shortName }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Organizze / Minhas Economias Unified Financial Overview Panel -->
        <section class="relative z-10 fin-card overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Left Anchor: Saldo Geral -->
                <div class="lg:col-span-4 p-6 flex flex-col justify-between bg-slate-50/45">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500">Saldo geral</span>
                        <a href="{{ route('accounts.index') }}" class="text-xs font-bold text-cobalt-600 hover:text-cobalt-700 inline-flex items-center gap-0.5 transition">
                            <span>Contas</span>
                            <x-lucide-chevron-right class="w-3.5 h-3.5" />
                        </a>
                    </div>
                    <div
                        class="mt-3 text-3xl font-extrabold text-slate-900 tracking-tight num whitespace-nowrap transition duration-200"
                        :class="privacyMode ? 'blur-md select-none' : ''"
                    >
                        {{ $metrics['formatted_account_balance'] }}
                    </div>
                    <div class="mt-3 text-xs text-slate-500 font-medium">
                        Consolidado em {{ $accounts->count() }} {{ $accounts->count() === 1 ? 'conta bancária' : 'contas bancárias' }}
                    </div>
                </div>

                <!-- Right 3-Column Cashflow Summary (Receitas / Despesas / Balanço Previsto) -->
                <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                    <!-- Receitas -->
                    <div class="p-6 flex flex-col justify-between">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                            <x-lucide-arrow-up-right class="w-4 h-4 text-mint-600 shrink-0" />
                            <span>Receitas do mês</span>
                        </div>
                        <div
                            class="mt-3 text-2xl font-extrabold text-mint-600 tracking-tight num whitespace-nowrap transition duration-200"
                            :class="privacyMode ? 'blur-md select-none' : ''"
                        >
                            {{ $metrics['formatted_month_income_paid'] }}
                        </div>
                        <div class="mt-3 text-xs text-slate-400 font-medium">
                            Entradas realizadas
                        </div>
                    </div>

                    <!-- Despesas -->
                    <div class="p-6 flex flex-col justify-between">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                            <x-lucide-arrow-down-left class="w-4 h-4 text-coral-600 shrink-0" />
                            <span>Despesas do mês</span>
                        </div>
                        <div
                            class="mt-3 text-2xl font-extrabold text-coral-600 tracking-tight num whitespace-nowrap transition duration-200"
                            :class="privacyMode ? 'blur-md select-none' : ''"
                        >
                            {{ $metrics['formatted_month_expenses'] }}
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] font-semibold num">
                            <span class="whitespace-nowrap text-slate-500">
                                Pago <strong class="text-slate-800" :class="privacyMode ? 'blur-sm select-none' : ''">{{ $metrics['formatted_month_expenses_paid'] }}</strong>
                            </span>
                            <span class="whitespace-nowrap text-amberfin-600">
                                A pagar <strong :class="privacyMode ? 'blur-sm select-none' : ''">{{ $metrics['formatted_month_expenses_pending'] }}</strong>
                            </span>
                        </div>
                    </div>

                    <!-- Balanço Previsto -->
                    <div class="p-6 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                                <x-lucide-scale class="w-4 h-4 text-slate-500 shrink-0" />
                                <span>Balanço previsto</span>
                            </div>
                        </div>
                        <div
                            class="mt-3 text-2xl font-extrabold tracking-tight num whitespace-nowrap transition duration-200 {{ $metrics['month_net_balance'] >= 0 ? 'text-slate-900' : 'text-coral-600' }}"
                            :class="privacyMode ? 'blur-md select-none' : ''"
                        >
                            {{ $metrics['formatted_month_net_balance'] }}
                        </div>
                        <div class="mt-3 text-xs font-semibold">
                            @if ($savingsRate !== null)
                                <span class="{{ $savingsRate >= 0 ? 'text-mint-700' : 'text-coral-600' }}">
                                    {{ $savingsRate >= 0 ? 'Economia de '.$savingsRate.'%' : 'Déficit de '.abs($savingsRate).'%' }}
                                </span>
                            @else
                                <span class="text-slate-400 font-medium">Receitas &minus; despesas</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Charts Row: Organizze/Mobills Category Breakdown + Meu Dinheiro 6-Month Cashflow -->
        <section class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left 6 Cols: Despesas por Categoria (Real Icons + Donut Chart) -->
            <div class="lg:col-span-6 fin-card p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Despesas por categoria</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Distribuição de gastos em {{ $metrics['month_label'] }}</p>
                    </div>
                    <a href="{{ route('categories.index') }}" class="min-h-[38px] px-2.5 -mr-2.5 rounded-xl text-xs font-bold text-cobalt-600 hover:text-cobalt-700 hover:bg-cobalt-50/70 inline-flex items-center gap-1 transition">
                        <span>Categorias</span>
                        <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                @if (count($donutSegments) > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-center my-auto">
                        <!-- Donut Ring -->
                        <div class="sm:col-span-5 flex items-center justify-center">
                            <div class="relative w-40 h-40">
                                <svg viewBox="0 0 132 132" class="w-full h-full -rotate-90" aria-label="Gráfico de despesas por categoria">
                                    <circle cx="66" cy="66" r="{{ $donutRadius }}" fill="none" stroke="#EEF0F4" stroke-width="14" />
                                    @foreach ($donutSegments as $seg)
                                        <circle
                                            cx="66"
                                            cy="66"
                                            r="{{ $donutRadius }}"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="14"
                                            stroke-linecap="butt"
                                            stroke-dasharray="{{ number_format($seg['dash'], 2, '.', '') }} {{ number_format($seg['gap'], 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format($seg['offset'], 2, '.', '') }}"
                                        />
                                    @endforeach
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-3">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</span>
                                    <span
                                        class="text-sm font-extrabold text-slate-900 num mt-0.5 transition"
                                        :class="privacyMode ? 'blur-sm select-none' : ''"
                                    >
                                        {{ $metrics['formatted_month_expenses'] }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Organizze-Style Icon Category Legend -->
                        <div class="sm:col-span-7 space-y-3">
                            @foreach ($chartCategories as $cat)
                                <div>
                                    <div class="flex items-center justify-between gap-2 text-xs mb-1">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span
                                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                                                style="background-color: {{ $cat['color'] }}18; color: {{ $cat['color'] }}"
                                            >
                                                <x-category-icon :icon="$cat['icon'] ?? 'tag'" class="w-3.5 h-3.5" />
                                            </span>
                                            <span class="font-bold text-slate-800 truncate">{{ $cat['name'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 num">
                                            <span class="font-extrabold text-slate-900 whitespace-nowrap" :class="privacyMode ? 'blur-sm select-none' : ''">{{ $cat['formatted_total'] }}</span>
                                            <span class="text-[11px] font-semibold text-slate-400 w-10 text-right">{{ $cat['percentage'] }}%</span>
                                        </div>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full" style="width: {{ $cat['percentage'] }}%; background-color: {{ $cat['color'] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="py-10 text-center my-auto">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-2.5">
                            <x-lucide-pie-chart class="w-5 h-5" />
                        </div>
                        <p class="text-sm font-bold text-slate-700">Sem despesas registradas</p>
                        <p class="text-xs text-slate-400 mt-1">Toque no botão <strong class="text-cobalt-600">+</strong> para lançar a primeira.</p>
                    </div>
                @endif
            </div>

            <!-- Right 6 Cols: Meu Dinheiro / Minhas Economias 6-Month Cashflow Bars -->
            <div class="lg:col-span-6 fin-card p-6 flex flex-col justify-between">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Fluxo dos próximos 6 meses</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Despesas previstas e parcelas já comprometidas</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-3 h-1.5 rounded-sm bg-cobalt-600"></span>
                            Avulsas
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-3 h-1.5 rounded-sm bg-amberfin-500"></span>
                            Parcelas
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                    @foreach ($metrics['projections'] as $proj)
                        @php
                            $instRatio = $proj['total_expense'] > 0
                                ? min(100, round(($proj['installment_expense'] / $proj['total_expense']) * 100))
                                : 0;
                            $singleRatio = 100 - $instRatio;
                            $barHeight = $proj['total_expense'] > 0 ? max(14, $proj['bar_percentage']) : 6;
                            $isOnlyInstallments = $proj['installment_expense'] > 0 && abs($proj['total_expense'] - $proj['installment_expense']) < 0.01;
                        @endphp
                        <a
                            href="{{ route('dashboard', ['year' => $proj['year'], 'month' => $proj['month']]) }}"
                            class="group p-2.5 rounded-2xl border transition flex flex-col justify-between text-center active:scale-95 {{ $proj['is_selected'] ? 'bg-cobalt-50/70 border-cobalt-300' : 'bg-slate-50/60 border-slate-100 hover:bg-slate-50 hover:border-slate-200' }}"
                        >
                            <div class="text-[10px] font-extrabold uppercase tracking-wider {{ $proj['is_selected'] ? 'text-cobalt-700' : 'text-slate-500' }}">
                                {{ $proj['label'] }}
                            </div>

                            <!-- Crisp Rectangular Financial Bar -->
                            <div class="h-24 flex items-end justify-center my-3 px-1 border-b border-slate-200/70">
                                <div class="w-full max-w-[26px] bg-slate-200/50 rounded-t-md h-full flex items-end overflow-hidden">
                                    <div class="w-full flex flex-col justify-end rounded-t-md overflow-hidden transition-all duration-500" style="height: {{ $barHeight }}%">
                                        @if ($proj['total_expense'] > 0)
                                            @if ($singleRatio > 0)
                                                <div class="w-full bg-cobalt-600" style="height: {{ $singleRatio }}%"></div>
                                            @endif
                                            @if ($instRatio > 0)
                                                <div class="w-full bg-amberfin-500" style="height: {{ $instRatio }}%"></div>
                                            @endif
                                        @else
                                            <div class="w-full h-full bg-slate-300/60"></div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="text-[11px] font-extrabold text-slate-900 num truncate" :class="privacyMode ? 'blur-sm select-none' : ''">
                                    R$ {{ number_format($proj['total_expense'], 0, ',', '.') }}
                                </div>
                                <div class="text-[10px] font-bold text-amberfin-600 num truncate mt-0.5">
                                    @if ($isOnlyInstallments)
                                        <span>Parcelas</span>
                                    @elseif ($proj['installment_expense'] > 0)
                                        <span :class="privacyMode ? 'blur-sm select-none' : ''">R$ {{ number_format($proj['installment_expense'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Operational Row: Contas a Pagar + Minhas Contas & Equilíbrio do Casal -->
        <section class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left 7 Cols: Minhas Contas + Equilíbrio do Casal -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Minhas Contas (Organizze clean bank list) -->
                <div class="fin-card p-6">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Minhas contas</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Saldos atualizados conforme lançamentos pagos</p>
                        </div>
                        <a href="{{ route('accounts.index') }}" class="min-h-[38px] px-2.5 -mr-2.5 rounded-xl text-xs font-bold text-cobalt-600 hover:text-cobalt-700 hover:bg-cobalt-50/70 inline-flex items-center gap-1 transition">
                            <span>Gerenciar</span>
                            <x-lucide-chevron-right class="w-3.5 h-3.5" />
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse ($accounts as $acc)
                            <div class="py-3 first:pt-1 last:pb-1 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white shrink-0" style="background-color: {{ $acc->color }}">
                                        <x-lucide-landmark class="w-4 h-4" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 truncate">{{ $acc->name }}</div>
                                        <div class="text-[11px] text-slate-400 font-medium">Conta bancária</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="text-sm font-extrabold text-slate-900 num whitespace-nowrap" :class="privacyMode ? 'blur-sm select-none' : ''">
                                        {{ $acc->formatted_current_balance }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="openEditAccount({{ json_encode($acc) }})"
                                        class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 active:scale-95 transition"
                                        title="Editar conta"
                                        aria-label="Editar conta {{ $acc->name }}"
                                    >
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-slate-400">Nenhuma conta cadastrada.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Equilíbrio do Casal -->
                <div class="fin-card p-6">
                    @if (isset($workspace) && $workspace->isSolo())
                        <!-- Solo Mode: Compromissos Fixos & Recorrentes -->
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900">Compromissos fixos & recorrentes</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Assinaturas e contas que repetem automaticamente</p>
                            </div>
                            <a href="{{ route('recurring.index') }}" class="min-h-[38px] px-2.5 -mr-2.5 rounded-xl text-xs font-bold text-cobalt-600 hover:text-cobalt-700 hover:bg-cobalt-50/70 inline-flex items-center gap-1 transition">
                                <span>Gerenciar</span>
                                <x-lucide-chevron-right class="w-3.5 h-3.5" />
                            </a>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
                                <span class="text-[11px] font-bold text-slate-500">Fixos / mês</span>
                                <div class="text-base font-extrabold text-coral-600 mt-1 num" :class="privacyMode ? 'blur-sm select-none' : ''">
                                    {{ $recurringSummary['formatted_monthly_expenses'] ?? 'R$ 0,00' }}
                                </div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
                                <span class="text-[11px] font-bold text-slate-500">Regras ativas</span>
                                <div class="text-base font-extrabold text-slate-900 mt-1 num">
                                    {{ $recurringSummary['active_count'] ?? 0 }}
                                </div>
                            </div>
                        </div>

                        @if (($recurringSummary['items'] ?? collect())->count() > 0)
                            <div class="divide-y divide-slate-100">
                                @foreach ($recurringSummary['items'] as $rec)
                                    <div class="py-2.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 truncate">{{ $rec->description }}</div>
                                            <div class="text-[11px] text-slate-400">
                                                {{ $rec->frequency_label }} &bull; Próximo em {{ $rec->next_run_date?->format('d/m') }}
                                            </div>
                                        </div>
                                        <div class="text-xs font-extrabold num whitespace-nowrap {{ $rec->type === 'income' ? 'text-mint-600' : 'text-slate-900' }}" :class="privacyMode ? 'blur-sm select-none' : ''">
                                            {{ $rec->type === 'income' ? '+' : '-' }} {{ $rec->formatted_amount }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="py-5 text-center">
                                <p class="text-xs text-slate-400">Nenhuma conta fixa cadastrada ainda.</p>
                                <a href="{{ route('recurring.index') }}" class="inline-flex items-center gap-1.5 mt-2.5 text-xs font-bold text-cobalt-600 hover:text-cobalt-700">
                                    <x-lucide-repeat class="w-3.5 h-3.5" />
                                    <span>Cadastrar compra recorrente</span>
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900">Equilíbrio do casal</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Proporção de despesas registradas por cada um</p>
                            </div>
                            <a href="{{ route('workspaces.settings') }}" class="min-h-[38px] px-2.5 -mr-2.5 rounded-xl text-xs font-bold text-cobalt-600 hover:text-cobalt-700 hover:bg-cobalt-50/70 inline-flex items-center gap-1 transition">
                                <span>Detalhes</span>
                                <x-lucide-chevron-right class="w-3.5 h-3.5" />
                            </a>
                        </div>

                        @if (count($metrics['spending_by_member']) > 0)
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex gap-0.5">
                                @foreach ($metrics['spending_by_member'] as $index => $memberData)
                                    <div
                                        class="{{ $index === 0 ? 'bg-cobalt-600' : 'bg-teal-600' }} h-full first:rounded-l-full last:rounded-r-full transition-all duration-500"
                                        style="width: {{ $memberData['percentage'] }}%"
                                        title="{{ $memberData['name'] }}: {{ $memberData['percentage'] }}%"
                                    ></div>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                                @foreach ($metrics['spending_by_member'] as $index => $memberData)
                                    <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <x-user-avatar
                                                :avatar-url="$memberData['avatar_url'] ?? null"
                                                :initials="$memberData['initials']"
                                                :name="$memberData['name']"
                                                size="lg"
                                                :tone="$index === 0 ? 'cobalt' : 'teal'"
                                            />
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-slate-900 truncate">{{ $memberData['name'] }}</div>
                                                <div class="text-[11px] text-slate-400 font-medium">{{ $memberData['role'] === 'owner' ? 'Proprietário' : 'Parceiro(a)' }}</div>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0 num">
                                            <div class="text-sm font-extrabold text-slate-900 whitespace-nowrap" :class="privacyMode ? 'blur-sm select-none' : ''">{{ $memberData['formatted_total'] }}</div>
                                            <div class="text-xs font-extrabold {{ $index === 0 ? 'text-cobalt-600' : 'text-teal-600' }}">{{ $memberData['percentage'] }}%</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if (count($metrics['spending_by_member']) === 2)
                                @php
                                    $m0 = $metrics['spending_by_member'][0];
                                    $m1 = $metrics['spending_by_member'][1];
                                    $diff = abs($m0['total'] - $m1['total']);
                                    $leader = $m0['total'] >= $m1['total'] ? explode(' ', trim($m0['name']))[0] : explode(' ', trim($m1['name']))[0];
                                @endphp
                                @if ($diff > 0)
                                    <p class="mt-3.5 text-xs text-slate-500">
                                        <strong class="text-slate-800">{{ $leader }}</strong> lançou <span class="font-bold text-slate-900 num whitespace-nowrap" :class="privacyMode ? 'blur-sm select-none' : ''">R$ {{ number_format($diff, 2, ',', '.') }}</span> a mais em despesas neste mês.
                                    </p>
                                @endif
                            @endif
                        @else
                            <p class="py-6 text-center text-xs text-slate-400">Nenhuma informação de membros disponível.</p>
                        @endif

                        <!-- Compact Recurring Summary Strip -->
                        <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 text-slate-600 min-w-0">
                                <x-lucide-repeat class="w-4 h-4 text-cobalt-600 shrink-0" />
                                <span class="truncate">
                                    <strong class="text-slate-900">{{ $recurringSummary['active_count'] ?? 0 }}</strong> recorrentes ·
                                    <strong class="text-slate-900 num" :class="privacyMode ? 'blur-sm select-none' : ''">{{ $recurringSummary['formatted_monthly_expenses'] ?? 'R$ 0,00' }}</strong>/mês
                                </span>
                            </div>
                            <a href="{{ route('recurring.index') }}" class="font-bold text-cobalt-600 hover:text-cobalt-700 shrink-0 transition">
                                Gerenciar
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right 5 Cols: Contas a Pagar (Próximos 7 dias) -->
            <div class="lg:col-span-5 fin-card p-6 flex flex-col">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Contas a pagar</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Vencimentos nos próximos 7 dias</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold {{ $metrics['upcoming_bills']->count() > 0 ? 'bg-amberfin-50 text-amberfin-700 border border-amberfin-200/70' : 'bg-mint-50 text-mint-700 border border-mint-200/70' }}">
                        {{ $metrics['upcoming_bills']->count() }} pend.
                    </span>
                </div>

                @if ($metrics['upcoming_bills']->count() > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach ($metrics['upcoming_bills'] as $bill)
                            @php
                                $due = \Carbon\Carbon::parse($bill->due_date);
                                $isToday = $due->isToday();
                                $isTomorrow = $due->isTomorrow();
                            @endphp
                            <div class="py-3.5 first:pt-1 last:pb-1 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-11 h-11 rounded-xl flex flex-col items-center justify-center shrink-0 {{ $isToday ? 'bg-coral-50 text-coral-700 border border-coral-200/70' : ($isTomorrow ? 'bg-amberfin-50 text-amberfin-700 border border-amberfin-200/70' : 'bg-slate-50 border border-slate-200/70 text-slate-700') }}">
                                        @if ($isToday)
                                            <span class="text-[9px] font-extrabold uppercase">Hoje</span>
                                        @elseif ($isTomorrow)
                                            <span class="text-[9px] font-extrabold uppercase">Amanhã</span>
                                        @else
                                            <span class="text-sm font-extrabold leading-none num">{{ $due->format('d') }}</span>
                                            <span class="text-[9px] font-bold uppercase mt-0.5">{{ $due->translatedFormat('M') }}</span>
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm font-bold text-slate-900 truncate">{{ $bill->description }}</span>
                                            @if ($bill->isInstallment())
                                                <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-amberfin-50 text-amberfin-700 shrink-0">
                                                    {{ $bill->installment_number }}/{{ $bill->total_installments }}
                                                </span>
                                            @elseif ($bill->isRecurring())
                                                <span class="inline-flex items-center gap-0.5 text-[10px] font-bold px-1.5 py-0.5 rounded bg-cobalt-50 text-cobalt-700 shrink-0">
                                                    <x-lucide-repeat class="w-2.5 h-2.5" />
                                                    <span>Fixo</span>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                            {{ $bill->category?->name ?? 'Geral' }} &bull; {{ $bill->account?->name ?? 'Conta' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-sm font-extrabold text-coral-600 num whitespace-nowrap" :class="privacyMode ? 'blur-sm select-none' : ''">
                                        {{ $bill->formatted_amount }}
                                    </div>
                                    <div class="flex items-center justify-end gap-1.5 mt-2">
                                        <button
                                            type="button"
                                            @click="openEditTx({{ json_encode($bill) }})"
                                            class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-slate-700 bg-slate-50 hover:bg-slate-100 active:scale-95 transition"
                                            title="Editar"
                                            aria-label="Editar {{ $bill->description }}"
                                        >
                                            <x-lucide-pencil class="w-3.5 h-3.5" />
                                        </button>
                                        <form method="POST" action="{{ route('transactions.update-status', $bill) }}" onsubmit="window.haptic('success')">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="min-h-[36px] inline-flex items-center gap-1 px-3 rounded-xl text-xs font-bold bg-mint-600 hover:bg-mint-700 text-white active:scale-95 transition"
                                                title="Marcar como pago"
                                            >
                                                <x-lucide-check class="w-3.5 h-3.5" />
                                                <span>Pagar</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-12 text-center my-auto">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-mint-50 text-mint-600 flex items-center justify-center mb-3">
                            <x-lucide-check-circle-2 class="w-6 h-6" />
                        </div>
                        <p class="text-sm font-extrabold text-slate-800">Nenhuma conta vencendo</p>
                        <p class="text-xs text-slate-400 mt-1">Tudo em dia nos próximos 7 dias.</p>
                    </div>
                @endif
            </div>
        </section>

        <!-- Monthly Transactions List (Organizze real category icons + check-circle status toggle) -->
        <section class="relative z-10 fin-card overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Lançamentos de {{ $metrics['month_label'] }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Toque no status para efetivar ou editar rapidamente</p>
                </div>
                <a href="{{ route('transactions.index', ['year' => $currentYear, 'month' => $currentMonth]) }}" class="min-h-[38px] px-2.5 -ml-2.5 sm:ml-0 sm:-mr-2.5 rounded-xl text-xs font-bold text-cobalt-600 hover:text-cobalt-700 hover:bg-cobalt-50/70 inline-flex items-center gap-1 transition self-start sm:self-auto">
                    <span>Ver extrato completo</span>
                    <x-lucide-chevron-right class="w-3.5 h-3.5" />
                </a>
            </div>

            @if ($metrics['month_transactions']->count() > 0)
                <div class="divide-y divide-slate-100">
                    @foreach ($metrics['month_transactions'] as $tx)
                        @php
                            $isExpense = $tx->type === 'expense';
                            $isPaid = $tx->status === 'paid';
                            $txDueDate = \Carbon\Carbon::parse($tx->due_date);
                            $methodLabel = $paymentLabels[$tx->payment_method] ?? $tx->payment_method;
                        @endphp
                        <div class="px-5 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                    style="background-color: {{ ($tx->category?->color ?? '#64748B') }}18; color: {{ $tx->category?->color ?? '#64748B' }}"
                                >
                                    <x-category-icon :icon="$tx->category?->icon ?? 'tag'" class="w-4 h-4" />
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-bold text-slate-900 truncate">{{ $tx->description }}</span>
                                        @if ($tx->isInstallment())
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-amberfin-50 text-amberfin-700">
                                                {{ $tx->installment_number }}/{{ $tx->total_installments }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        <span class="font-semibold text-slate-600 num">{{ $txDueDate->format('d/m') }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span>{{ $tx->category?->name ?? 'Sem categoria' }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span>{{ $tx->account?->name ?? 'Conta' }}</span>
                                        @if ($methodLabel)
                                            <span class="text-slate-300">&bull;</span>
                                            <span>{{ $methodLabel }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pl-14 sm:pl-0">
                                <span
                                    class="text-sm font-extrabold num whitespace-nowrap {{ $isExpense ? 'text-slate-900' : 'text-mint-600' }}"
                                    :class="privacyMode ? 'blur-sm select-none' : ''"
                                >
                                    {{ $isExpense ? '-' : '+' }} {{ $tx->formatted_amount }}
                                </span>

                                <div class="flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('transactions.update-status', $tx) }}" onsubmit="window.haptic('success')">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="min-h-[34px] inline-flex items-center gap-1.5 px-3 rounded-xl text-[11px] font-bold transition active:scale-95 {{ $isPaid ? 'bg-mint-50 text-mint-700 hover:bg-mint-100' : 'bg-amberfin-50 text-amberfin-700 hover:bg-amberfin-100' }}"
                                            title="{{ $isPaid ? 'Marcar como pendente' : 'Marcar como pago' }}"
                                        >
                                            @if ($isPaid)
                                                <x-lucide-check-circle-2 class="w-3.5 h-3.5 text-mint-600" />
                                                <span>Pago</span>
                                            @else
                                                <x-lucide-clock class="w-3.5 h-3.5 text-amberfin-600" />
                                                <span>Pendente</span>
                                            @endif
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        @click="openEditTx({{ json_encode($tx) }})"
                                        class="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-slate-800 hover:bg-slate-100 active:scale-95 transition"
                                        title="Editar lançamento"
                                        aria-label="Editar {{ $tx->description }}"
                                    >
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-12 px-6 text-center">
                    <p class="text-sm font-bold text-slate-700">Nenhum lançamento em {{ $metrics['month_label'] }}</p>
                    <p class="text-xs text-slate-400 mt-1">Toque no botão <strong class="text-cobalt-600">+</strong> no menu inferior para registrar.</p>
                </div>
            @endif
        </section>

        @include('accounts.edit-modal')
        @include('transactions.edit-modal')
    </div>
</x-app-layout>
