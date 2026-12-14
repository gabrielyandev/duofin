<section x-data="pushSettings(@js($vapidPublicKey), {{ (int) $pushSubscriptionsCount }})" class="space-y-5">
    <header class="flex items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-mint-50 text-mint-600 flex items-center justify-center shrink-0">
                <x-lucide-bell-ring class="w-5 h-5" />
            </div>
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Notificações no Celular</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Receba alertas quando seu par lançar despesas, quitar contas ou quando um vencimento estiver próximo.
                </p>
            </div>
        </div>
    </header>

    <div x-show="statusMessage" x-cloak class="px-4 py-3 rounded-2xl bg-mint-50 border border-mint-200 text-mint-700 text-xs font-bold flex items-center gap-2">
        <x-lucide-check-circle-2 class="w-4 h-4 text-mint-600 shrink-0" />
        <span x-text="statusMessage"></span>
    </div>

    <div x-show="errorMessage" x-cloak class="px-4 py-3 rounded-2xl bg-coral-50 border border-coral-200 text-coral-700 text-xs font-bold flex items-center gap-2">
        <x-lucide-alert-circle class="w-4 h-4 text-coral-600 shrink-0" />
        <span x-text="errorMessage"></span>
    </div>

    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs font-extrabold text-slate-900">
                <span x-show="!supported">Notificações push indisponíveis neste navegador</span>
                <span x-show="supported && subscribed" x-cloak class="text-mint-700">Ativadas neste dispositivo</span>
                <span x-show="supported && !subscribed && permission === 'denied'" x-cloak class="text-coral-600">Bloqueadas nas permissões do aparelho</span>
                <span x-show="supported && !subscribed && permission !== 'denied'" x-cloak>Desativadas neste dispositivo</span>
            </div>
            <p class="text-[11px] text-slate-500">
                <span x-show="supported">
                    Aparelhos conectados na conta: <strong class="font-mono text-slate-700" x-text="devicesCount"></strong>
                </span>
                <span x-show="!supported">
                    No iPhone, adicione o DuoFin à Tela de Início (iOS 16.4+) para receber push nativo.
                </span>
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button
                type="button"
                x-show="supported"
                x-cloak
                @click="togglePush()"
                :disabled="busy"
                :class="subscribed ? 'btn-secondary' : 'btn-primary'"
            >
                <x-lucide-bell x-show="!subscribed" class="w-4 h-4" />
                <x-lucide-bell-off x-show="subscribed" class="w-4 h-4" style="display: none;" />
                <span x-text="busy ? 'Aguarde...' : (subscribed ? 'Desativar' : 'Ativar alertas')"></span>
            </button>

            <button
                type="button"
                @click="sendTest()"
                :disabled="testing"
                class="btn-secondary"
            >
                <x-lucide-send class="w-3.5 h-3.5" />
                <span x-text="testing ? 'Enviando...' : 'Testar alerta'"></span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-[11px] text-slate-600">
        <div class="p-3 rounded-xl bg-white border border-slate-100 flex items-center gap-2.5">
            <x-lucide-users-round class="w-4 h-4 text-cobalt-600 shrink-0" />
            <span class="font-semibold">Novos gastos do parceiro</span>
        </div>
        <div class="p-3 rounded-xl bg-white border border-slate-100 flex items-center gap-2.5">
            <x-lucide-check-circle-2 class="w-4 h-4 text-mint-600 shrink-0" />
            <span class="font-semibold">Contas marcadas como pagas</span>
        </div>
        <div class="p-3 rounded-xl bg-white border border-slate-100 flex items-center gap-2.5">
            <x-lucide-calendar-clock class="w-4 h-4 text-amberfin-600 shrink-0" />
            <span class="font-semibold">Vencimentos hoje e amanhã</span>
        </div>
    </div>
</section>
