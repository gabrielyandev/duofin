<!-- Edit Account Modal (iOS Bottom Sheet on mobile) -->
<div x-show="editAccountModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-cloak>
    <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
        <div
            x-show="editAccountModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm"
            @click="editAccountModalOpen = false; window.haptic('light')"
        ></div>

        <div
            x-show="editAccountModalOpen"
            x-transition:enter="ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            class="relative z-10 w-full max-w-md px-5 pt-4 sm:p-6 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[90dvh] overflow-y-auto"
        >
            <div class="ios-sheet-handle" aria-hidden="true"></div>

            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center">
                        <x-lucide-landmark class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Editar conta</h3>
                        <p class="text-xs text-slate-500">Atualize nome, saldo inicial ou cor</p>
                    </div>
                </div>
                <button type="button" @click="editAccountModalOpen = false; window.haptic('light')" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <form :action="editAccountAction" method="POST" class="mt-5 space-y-4" onsubmit="window.haptic('success')">
                @csrf
                @method('PUT')

                <div>
                    <label class="fin-label block mb-1.5">Nome da conta / banco</label>
                    <input type="text" name="name" x-model="editAccountData.name" required class="fin-input" placeholder="Ex: Nubank, Itaú">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="fin-label">Saldo inicial / base</label>
                        <span class="text-[10px] font-bold text-cobalt-700 bg-cobalt-50 px-2 py-0.5 rounded-full">Recalcula saldo</span>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 font-bold text-xs">R$</span>
                        <input type="number" step="0.01" inputmode="decimal" name="initial_balance" x-model="editAccountData.initial_balance" required class="fin-input pl-10 font-extrabold num" placeholder="0,00">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">O saldo atual soma este valor inicial com receitas e deduz despesas pagas.</p>
                </div>

                <div>
                    <label class="fin-label block mb-2">Cor de identificação</label>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        @php
                            $colors = ['#2563EB', '#820AD1', '#EC7000', '#059669', '#E11D48', '#0F172A', '#0D9488', '#D97706'];
                        @endphp
                        @foreach ($colors as $c)
                            <button
                                type="button"
                                @click="editAccountData.color = '{{ $c }}'; window.haptic('light')"
                                class="w-9 h-9 rounded-full transition hover:scale-105 active:scale-95 flex items-center justify-center shrink-0 border-2"
                                :class="editAccountData.color === '{{ $c }}' ? 'border-slate-900 scale-105 ring-2 ring-slate-200' : 'border-white'"
                                style="background-color: {{ $c }}"
                            >
                                <span x-show="editAccountData.color === '{{ $c }}'" class="text-white text-xs font-bold">✓</span>
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="color" :value="editAccountData.color">
                </div>

                <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="editAccountModalOpen = false; window.haptic('light')" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary px-5">
                        <x-lucide-check class="w-4 h-4" />
                        <span>Salvar saldo</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
