<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-slate-900 transition mb-1.5">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Voltar para lançamentos</span>
                </a>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900">Importar extrato bancário</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Envie arquivos <strong class="text-slate-700">.OFX</strong> ou <strong class="text-slate-700">.CSV</strong> do Bradesco, Nubank, Itaú, Inter, Santander ou Banco do Brasil.</p>
            </div>
        </div>

        @if ($previewRows === null)
            <!-- STEP 1: Upload Form + Bank Export Guide -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Upload Card -->
                <div class="lg:col-span-7 fin-card p-6 sm:p-7">
                    @if ($accounts->isEmpty() || $categories->isEmpty())
                        <div class="py-8 text-center space-y-3">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-amberfin-50 text-amberfin-600 flex items-center justify-center">
                                <x-lucide-alert-triangle class="w-6 h-6" />
                            </div>
                            <h2 class="text-base font-extrabold text-slate-900">Antes de importar</h2>
                            <p class="text-xs text-slate-500 max-w-sm mx-auto">
                                Cadastre pelo menos uma conta bancária e uma categoria para vincular os lançamentos do seu extrato.
                            </p>
                            <div class="flex items-center justify-center gap-2 pt-2">
                                <a href="{{ route('accounts.index') }}" class="btn-secondary">Ir para Contas</a>
                                <a href="{{ route('categories.index') }}" class="btn-primary">Ir para Categorias</a>
                            </div>
                        </div>
                    @else
                        <form
                            method="POST"
                            action="{{ route('transactions.import.preview') }}"
                            enctype="multipart/form-data"
                            class="space-y-5"
                            x-data="{
                                fileName: '',
                                dragging: false,
                                handleFile(e) {
                                    const file = e.target.files?.[0];
                                    if (file) this.fileName = file.name;
                                },
                                handleDrop(e) {
                                    this.dragging = false;
                                    const file = e.dataTransfer?.files?.[0];
                                    if (file) {
                                        this.$refs.fileInput.files = e.dataTransfer.files;
                                        this.fileName = file.name;
                                    }
                                }
                            }"
                        >
                            @csrf

                            <!-- Account Destination -->
                            <div>
                                <label for="account_id" class="fin-label block mb-1.5">Conta bancária de destino</label>
                                <select name="account_id" id="account_id" required class="fin-input">
                                    @foreach ($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Saldo atual: {{ $acc->formatted_current_balance }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Drag & Drop File Zone -->
                            <div>
                                <label class="fin-label block mb-1.5">Arquivo do extrato (.OFX ou .CSV)</label>
                                <div
                                    @dragover.prevent="dragging = true"
                                    @dragleave.prevent="dragging = false"
                                    @drop.prevent="handleDrop($event)"
                                    @click="$refs.fileInput.click()"
                                    :class="dragging ? 'border-cobalt-600 bg-cobalt-50/50' : 'border-slate-300 bg-slate-50/70 hover:bg-slate-50 hover:border-slate-400'"
                                    class="border-2 border-dashed rounded-2xl p-8 text-center cursor-pointer transition"
                                >
                                    <input
                                        x-ref="fileInput"
                                        type="file"
                                        name="statement_file"
                                        accept=".ofx,.csv,.txt"
                                        required
                                        @change="handleFile($event)"
                                        class="hidden"
                                    />

                                    <div class="w-12 h-12 mx-auto rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center mb-3">
                                        <x-lucide-file-spreadsheet class="w-6 h-6" />
                                    </div>

                                    <template x-if="!fileName">
                                        <div>
                                            <p class="text-sm font-extrabold text-slate-900">Clique para selecionar ou arraste o arquivo</p>
                                            <p class="text-xs text-slate-500 mt-1">Formatos aceitos: <strong class="font-mono">.OFX</strong> (recomendado) e <strong class="font-mono">.CSV</strong> · até 5 MB</p>
                                        </div>
                                    </template>

                                    <template x-if="fileName">
                                        <div>
                                            <p class="text-sm font-extrabold text-cobalt-700 break-all" x-text="fileName"></p>
                                            <p class="text-xs text-slate-500 mt-1">Arquivo pronto para leitura. Clique para trocar se desejar.</p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="pt-2 flex items-center justify-between gap-3">
                                <span class="text-xs text-slate-500">Você revisa tudo antes de salvar.</span>
                                <button type="submit" class="btn-primary px-6">
                                    <span>Analisar extrato</span>
                                    <x-lucide-arrow-right class="w-4 h-4" />
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                <!-- Concise Bank Export Guide -->
                <aside class="lg:col-span-5 fin-card p-6 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                            <x-lucide-help-circle class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Como baixar o extrato do banco</h2>
                            <p class="text-[11px] text-slate-500">Sem informar senhas bancárias</p>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100 text-xs text-slate-600">
                        <div class="py-3 first:pt-1">
                            <strong class="text-slate-900 block mb-0.5">Bradesco</strong>
                            <span>Internet Banking &rarr; Saldos e Extratos &rarr; Extrato Mensal &rarr; Salvar como <strong>OFX</strong> (ou CSV).</span>
                        </div>
                        <div class="py-3">
                            <strong class="text-slate-900 block mb-0.5">Nubank</strong>
                            <span>App ou Web &rarr; Conta / Cartão &rarr; Exportar extrato em <strong>OFX</strong> ou <strong>CSV</strong>.</span>
                        </div>
                        <div class="py-3">
                            <strong class="text-slate-900 block mb-0.5">Itaú, Inter, Santander &amp; BB</strong>
                            <span>Extrato do período &rarr; Exportar / Salvar arquivo &rarr; escolha <strong>OFX (Money)</strong> ou <strong>CSV</strong>.</span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] text-slate-600 leading-relaxed">
                        <strong class="text-slate-800">Proteção contra duplicidade:</strong> se algum lançamento do arquivo já existir na conta com mesma data e valor, ele virá desmarcado automaticamente.
                    </div>
                </aside>
            </div>
        @else
            <!-- STEP 2: Interactive Preview & Review Table -->
            @php
                $totalCount = count($previewRows);
                $duplicateCount = count(array_filter($previewRows, fn (array $r): bool => $r['is_duplicate']));
                $initialSelectedCount = $totalCount - $duplicateCount;
            @endphp

            <form
                method="POST"
                action="{{ route('transactions.import.store') }}"
                class="space-y-5"
                x-data="{
                    rows: @js($previewRows),
                    get selectedCount() {
                        return this.rows.filter(r => r.selected).length;
                    },
                    get selectedExpenseTotal() {
                        return this.rows
                            .filter(r => r.selected && r.type === 'expense')
                            .reduce((sum, r) => sum + Number(r.amount || 0), 0);
                    },
                    get selectedIncomeTotal() {
                        return this.rows
                            .filter(r => r.selected && r.type === 'income')
                            .reduce((sum, r) => sum + Number(r.amount || 0), 0);
                    },
                    toggleAll(checked) {
                        this.rows.forEach(r => r.selected = checked);
                    },
                    formatBrl(val) {
                        return Number(val || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                    }
                }"
            >
                @csrf
                <input type="hidden" name="account_id" value="{{ $selectedAccount->id }}">

                <!-- Review Summary Strip -->
                <section class="fin-card p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs">
                        <div>
                            <span class="text-slate-400 font-semibold block">Arquivo</span>
                            <span class="font-extrabold text-slate-900">{{ $uploadedFileName }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold block">Conta de destino</span>
                            <span class="font-extrabold text-slate-900">{{ $selectedAccount->name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold block">Selecionados</span>
                            <span class="font-extrabold text-cobalt-600 num" x-text="selectedCount + ' de ' + rows.length"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold block">Entradas</span>
                            <span class="font-extrabold text-mint-600 num" x-text="formatBrl(selectedIncomeTotal)"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold block">Despesas</span>
                            <span class="font-extrabold text-coral-600 num" x-text="formatBrl(selectedExpenseTotal)"></span>
                        </div>
                        @if ($duplicateCount > 0)
                            <div>
                                <span class="text-slate-400 font-semibold block">Duplicadas detectadas</span>
                                <span class="font-extrabold text-amberfin-600 num">{{ $duplicateCount }} desmarcada(s)</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('transactions.import.create') }}" class="btn-secondary">Trocar arquivo</a>
                        <button type="submit" :disabled="selectedCount === 0" class="btn-primary px-5 disabled:opacity-40">
                            <x-lucide-check class="w-4 h-4" />
                            <span x-text="'Importar ' + selectedCount + ' lançamento(s)'"></span>
                        </button>
                    </div>
                </section>

                <!-- Interactive Review Table / Cards -->
                <section class="fin-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 text-xs font-bold text-slate-600">
                            <button type="button" @click="toggleAll(true)" class="text-cobalt-600 hover:text-cobalt-700 transition">Selecionar todos</button>
                            <span class="text-slate-300">&bull;</span>
                            <button type="button" @click="toggleAll(false)" class="text-slate-500 hover:text-slate-900 transition">Desmarcar todos</button>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium hidden sm:inline">Você pode ajustar descrição, categoria ou tipo antes de confirmar</span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($previewRows as $idx => $row)
                            <div
                                class="p-4 sm:px-5 sm:py-3.5 transition"
                                :class="rows[{{ $idx }}].selected ? 'bg-white' : 'bg-slate-50/70 opacity-65'"
                            >
                                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                                    <!-- Checkbox + Date + Duplicate Flag -->
                                    <div class="lg:col-span-2 flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            name="rows[{{ $idx }}][selected]"
                                            value="1"
                                            x-model="rows[{{ $idx }}].selected"
                                            class="w-4 h-4 rounded border-slate-300 text-cobalt-600 focus:ring-cobalt-600"
                                        />
                                        <div class="min-w-0">
                                            <input type="hidden" name="rows[{{ $idx }}][date]" value="{{ $row['date'] }}">
                                            <div class="text-xs font-extrabold text-slate-900 num">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</div>
                                            @if ($row['is_duplicate'])
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amberfin-700 bg-amberfin-50 px-1.5 py-0.5 rounded mt-0.5">
                                                    <x-lucide-copy-check class="w-3 h-3" />
                                                    Possível duplicada
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Editable Description -->
                                    <div class="lg:col-span-3">
                                        <input
                                            type="text"
                                            name="rows[{{ $idx }}][description]"
                                            x-model="rows[{{ $idx }}].description"
                                            required
                                            class="fin-input text-xs py-2"
                                        />
                                    </div>

                                    <!-- Category Selector -->
                                    <div class="lg:col-span-2">
                                        <select name="rows[{{ $idx }}][category_id]" x-model="rows[{{ $idx }}].category_id" required class="fin-input text-xs py-2">
                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat->id }}" {{ $row['category_id'] == $cat->id ? 'selected' : '' }}>
                                                    {{ $cat->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Payment Method -->
                                    <div class="lg:col-span-2">
                                        <select name="rows[{{ $idx }}][payment_method]" x-model="rows[{{ $idx }}].payment_method" required class="fin-input text-xs py-2">
                                            <option value="pix">PIX</option>
                                            <option value="credit_card">Crédito</option>
                                            <option value="debit">Débito</option>
                                            <option value="bank_transfer">Transferência</option>
                                            <option value="cash">Dinheiro</option>
                                        </select>
                                    </div>

                                    <!-- Type & Status -->
                                    <div class="lg:col-span-1">
                                        <select name="rows[{{ $idx }}][type]" x-model="rows[{{ $idx }}].type" required class="fin-input text-xs py-2">
                                            <option value="expense">Saída</option>
                                            <option value="income">Entrada</option>
                                        </select>
                                        <input type="hidden" name="rows[{{ $idx }}][status]" value="paid">
                                    </div>

                                    <!-- Amount -->
                                    <div class="lg:col-span-2 text-left lg:text-right">
                                        <input type="hidden" name="rows[{{ $idx }}][amount]" value="{{ number_format($row['amount'], 2, '.', '') }}">
                                        <span
                                            class="text-sm font-extrabold num whitespace-nowrap"
                                            :class="rows[{{ $idx }}].type === 'income' ? 'text-mint-600' : 'text-slate-900'"
                                            x-text="(rows[{{ $idx }}].type === 'income' ? '+ ' : '- ') + formatBrl(rows[{{ $idx }}].amount)"
                                        ></span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-slate-500">
                            Os lançamentos importados são registrados como <strong class="text-slate-800">Pagos / Recebidos</strong> na data do extrato.
                        </span>
                        <button type="submit" :disabled="selectedCount === 0" class="btn-primary px-6 disabled:opacity-40">
                            <x-lucide-check class="w-4 h-4" />
                            <span x-text="'Confirmar e importar (' + selectedCount + ')'"></span>
                        </button>
                    </div>
                </section>
            </form>
        @endif
    </div>
</x-app-layout>
