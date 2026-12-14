<!-- Top Navigation Progress Rail (GPU scaleX, always above floating bars) -->
<div
    id="duofin-top-progress"
    class="duofin-top-progress"
    role="progressbar"
    aria-label="Carregando página"
    aria-hidden="true"
>
    <div class="duofin-top-progress-bar"></div>
</div>

<!-- Cold-Launch App Splash Screen (shown once per session on first paint) -->
<div
    id="duofin-splash"
    class="duofin-splash"
    role="status"
    aria-live="polite"
    aria-label="Abrindo DuoFin"
>
    <div class="duofin-splash-inner">
        <div class="duofin-splash-logo">
            <x-brand-mark size="lg" class="w-16 h-16 rounded-[20px] shadow-lg shadow-cobalt-600/25" />
        </div>

        <div class="mt-4 text-center">
            <div class="text-[22px] font-extrabold tracking-tight text-slate-900 leading-none">
                DuoFin
            </div>
            <div class="mt-1.5 text-xs font-semibold text-slate-500 tracking-wide">
                Finanças Compartilhadas
            </div>
        </div>

        <div class="mt-7 w-32 h-[3px] rounded-full bg-slate-200/90 overflow-hidden" aria-hidden="true">
            <div class="duofin-splash-bar h-full w-full rounded-full bg-gradient-to-r from-cobalt-500 via-cobalt-600 to-cobalt-500"></div>
        </div>
    </div>
</div>
