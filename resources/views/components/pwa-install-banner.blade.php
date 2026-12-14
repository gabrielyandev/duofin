<!-- Network Status Alert -->
<div x-data="networkStatus" class="relative z-[60] pointer-events-none">
    <div
        x-show="!isOnline"
        x-transition:enter="transition ease-out duration-200 transform"
        x-transition:enter-start="-translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="-translate-y-full opacity-0"
        class="fixed top-0 inset-x-0 bg-coral-600 text-white text-xs font-semibold py-2.5 px-4 text-center shadow-lg pointer-events-auto flex items-center justify-center gap-2"
        style="display: none;"
    >
        <x-lucide-wifi-off class="w-4 h-4 shrink-0" />
        <span>Sem conexão. As alterações serão sincronizadas ao reconectar.</span>
    </div>

    <div
        x-show="showOnlineAlert"
        x-transition:enter="transition ease-out duration-200 transform"
        x-transition:enter-start="-translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="-translate-y-full opacity-0"
        class="fixed top-0 inset-x-0 bg-mint-600 text-white text-xs font-semibold py-2.5 px-4 text-center shadow-lg pointer-events-auto flex items-center justify-center gap-2"
        style="display: none;"
    >
        <x-lucide-check class="w-4 h-4 shrink-0" />
        <span>Conexão restabelecida.</span>
    </div>
</div>

<!-- Service Worker App Update Banner -->
<div
    x-data="pwaUpdateBanner"
    x-show="updateAvailable"
    x-transition:enter="transition ease-out duration-250 transform"
    x-transition:enter-start="translate-y-8 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150 transform"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="translate-y-8 opacity-0"
    class="fixed bottom-24 left-4 right-4 sm:left-auto sm:right-6 sm:max-w-sm z-[46] liquid-glass rounded-2xl p-3.5"
    style="display: none;"
>
    <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center shrink-0">
            <x-lucide-refresh-cw class="w-4 h-4" />
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-extrabold text-slate-900">Nova versão pronta</p>
            <p class="text-[11px] text-slate-500">Atualize para usar as novidades do DuoFin.</p>
        </div>
        <button type="button" @click="applyUpdate" class="btn-primary min-h-[36px] px-3 py-1.5 rounded-lg shrink-0">
            Atualizar
        </button>
    </div>
</div>

<!-- PWA Install Prompt (hidden inside installed TWA/standalone apps; includes iOS Safari guide) -->
<div x-data="pwaInstallPrompt">
    <div
        x-show="canInstall"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-8 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-8 opacity-0"
        class="fixed bottom-24 left-4 right-4 sm:left-auto sm:right-6 sm:max-w-sm z-[45] liquid-glass rounded-2xl p-4"
        style="display: none;"
    >
        <div class="flex items-center gap-3">
            <x-brand-mark size="md" />
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-slate-900">Instalar o DuoFin</p>
                <p class="text-xs text-slate-500 truncate">Acesse rápido direto da tela inicial.</p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" @click="dismiss" class="px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
                    Depois
                </button>
                <button type="button" @click="install" class="btn-primary px-3 py-1.5 rounded-lg">
                    Instalar
                </button>
            </div>
        </div>
    </div>

    <!-- iOS Safari Install Guide -->
    <div
        x-show="showIosGuide"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-8 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-8 opacity-0"
        class="fixed bottom-24 left-4 right-4 sm:hidden z-[45] liquid-glass rounded-2xl p-4"
        style="display: none;"
    >
        <div class="flex items-start gap-3">
            <x-brand-mark size="md" class="shrink-0 mt-0.5" />
            <div class="flex-1 min-w-0">
                <p class="text-xs font-extrabold text-slate-900">Adicione o DuoFin no iPhone</p>
                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
                    Toque em <span class="font-bold text-slate-900">Compartilhar</span> na barra do Safari e escolha <span class="font-bold text-slate-900">Adicionar à Tela de Início</span> para ativar tela cheia e notificações.
                </p>
            </div>
            <button type="button" @click="dismiss" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg shrink-0" aria-label="Fechar dica">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
    </div>
</div>
