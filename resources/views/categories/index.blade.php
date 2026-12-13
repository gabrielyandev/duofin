<x-app-layout>
    @php
        $expenseCategories = $categories->where('type', 'expense');
        $incomeCategories = $categories->where('type', 'income');
        $iconChoices = [
            'home' => 'Casa',
            'shopping-cart' => 'Mercado',
            'utensils' => 'Alimentação',
            'car' => 'Transporte',
            'activity' => 'Saúde',
            'film' => 'Lazer',
            'tv' => 'Assinaturas',
            'graduation-cap' => 'Educação',
            'briefcase' => 'Trabalho',
            'trending-up' => 'Investimentos',
            'plane' => 'Viagem',
            'gift' => 'Presentes',
            'zap' => 'Contas',
            'tag' => 'Outros',
        ];
    @endphp

    <div class="space-y-6" x-data="{ createCatModalOpen: false, selectedColor: '#2563EB', selectedIcon: 'tag' }" @keydown.escape.window="createCatModalOpen = false">
        <!-- Header -->
        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Organização do orçamento</p>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-900 mt-0.5 truncate">Categorias</h1>
            </div>
            <button type="button" @click="createCatModalOpen = true" class="btn-primary shrink-0 px-3.5 sm:px-4">
                <x-lucide-plus class="w-4 h-4" />
                <span class="hidden sm:inline">Nova categoria</span>
                <span class="sm:hidden">Nova</span>
            </button>
        </div>

        @if ($categories->count() > 0)
            <div class="space-y-7">
                <!-- Despesas -->
                <section>
                    <div class="flex items-center gap-2 mb-3">
                        <x-lucide-arrow-down-left class="w-4 h-4 text-coral-600" />
                        <h2 class="text-base font-extrabold text-slate-900">Despesas</h2>
                        <span class="text-xs font-bold text-slate-400">({{ $expenseCategories->count() }})</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse ($expenseCategories as $cat)
                            <div class="fin-card p-4 flex items-center justify-between gap-3 hover:shadow-card-hover transition">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background-color: {{ $cat->color }}18; color: {{ $cat->color }}">
                                        <x-category-icon :icon="$cat->icon" class="w-5 h-5" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 truncate">{{ $cat->name }}</div>
                                        <div class="text-xs text-slate-400 font-medium mt-0.5">{{ $cat->transactions()->count() }} lançamentos</div>
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('categories.destroy', $cat) }}" onsubmit="return confirm('Deseja excluir esta categoria?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 active:scale-95 transition" title="Excluir" aria-label="Excluir categoria {{ $cat->name }}">
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="col-span-full fin-card p-6 text-xs text-slate-400">Nenhuma categoria de despesa cadastrada.</div>
                        @endforelse
                    </div>
                </section>

                <!-- Receitas -->
                <section>
                    <div class="flex items-center gap-2 mb-3">
                        <x-lucide-arrow-up-right class="w-4 h-4 text-mint-600" />
                        <h2 class="text-base font-extrabold text-slate-900">Receitas</h2>
                        <span class="text-xs font-bold text-slate-400">({{ $incomeCategories->count() }})</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse ($incomeCategories as $cat)
                            <div class="fin-card p-4 flex items-center justify-between gap-3 hover:shadow-card-hover transition">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background-color: {{ $cat->color }}18; color: {{ $cat->color }}">
                                        <x-category-icon :icon="$cat->icon" class="w-5 h-5" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 truncate">{{ $cat->name }}</div>
                                        <div class="text-xs text-slate-400 font-medium mt-0.5">{{ $cat->transactions()->count() }} lançamentos</div>
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('categories.destroy', $cat) }}" onsubmit="return confirm('Deseja excluir esta categoria?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-coral-600 rounded-xl hover:bg-coral-50 active:scale-95 transition" title="Excluir" aria-label="Excluir categoria {{ $cat->name }}">
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="col-span-full fin-card p-6 text-xs text-slate-400">Nenhuma categoria de receita cadastrada.</div>
                        @endforelse
                    </div>
                </section>
            </div>
        @else
            <div class="fin-card py-14 px-6 text-center">
                <p class="text-base font-extrabold text-slate-800">Nenhuma categoria cadastrada</p>
                <p class="text-xs text-slate-400 mt-1">Crie categorias para organizar receitas e despesas.</p>
                <button type="button" @click="createCatModalOpen = true" class="btn-primary mt-4">
                    <x-lucide-plus class="w-4 h-4" />
                    <span>Criar primeira categoria</span>
                </button>
            </div>
        @endif

        <!-- Create Category Modal (iOS Bottom Sheet + Real Icon Picker) -->
        <div x-show="createCatModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div x-show="createCatModalOpen" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm" @click="createCatModalOpen = false"></div>

                <div x-show="createCatModalOpen" x-transition:enter="ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95" class="relative z-10 w-full max-w-md px-5 pt-4 sm:p-6 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[90dvh] overflow-y-auto">
                    <div class="ios-sheet-handle" aria-hidden="true"></div>

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Nova categoria</h3>
                            <p class="text-xs text-slate-500">Classificação para despesas ou receitas</p>
                        </div>
                        <button type="button" @click="createCatModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('categories.store') }}" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label class="fin-label block mb-1.5">Nome</label>
                            <input type="text" name="name" required placeholder="Ex: Farmácia, Pet, Educação" class="fin-input">
                        </div>

                        <div>
                            <label class="fin-label block mb-1.5">Tipo</label>
                            <select name="type" required class="fin-input">
                                <option value="expense">Despesa</option>
                                <option value="income">Receita</option>
                            </select>
                        </div>

                        <div>
                            <label class="fin-label block mb-2">Ícone</label>
                            <div class="grid grid-cols-7 gap-2">
                                @foreach ($iconChoices as $iconKey => $iconLabel)
                                    <button
                                        type="button"
                                        @click="selectedIcon = '{{ $iconKey }}'"
                                        :class="selectedIcon === '{{ $iconKey }}' ? 'bg-cobalt-600 text-white border-cobalt-600 shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                        class="w-10 h-10 rounded-xl border flex items-center justify-center transition active:scale-95"
                                        title="{{ $iconLabel }}"
                                        aria-label="{{ $iconLabel }}"
                                    >
                                        <x-category-icon :icon="$iconKey" class="w-4 h-4" />
                                    </button>
                                @endforeach
                            </div>
                            <input type="hidden" name="icon" :value="selectedIcon">
                        </div>

                        <div>
                            <label class="fin-label block mb-2">Cor</label>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                @php
                                    $presets = ['#2563EB', '#059669', '#E11D48', '#D97706', '#7C3AED', '#0D9488', '#EC4899', '#0F172A'];
                                @endphp
                                @foreach ($presets as $pColor)
                                    <button type="button" @click="selectedColor = '{{ $pColor }}'" class="w-9 h-9 rounded-full border-2 transition hover:scale-105 active:scale-95" :class="selectedColor === '{{ $pColor }}' ? 'border-slate-900 ring-2 ring-slate-200 scale-105' : 'border-white'" style="background-color: {{ $pColor }}"></button>
                                @endforeach
                            </div>
                            <input type="hidden" name="color" :value="selectedColor">
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="createCatModalOpen = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary px-5">Salvar categoria</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
