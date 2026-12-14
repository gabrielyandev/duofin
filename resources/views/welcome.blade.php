<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>DuoFin — Controle Financeiro para Casais</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <x-pwa-meta />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh font-sans antialiased fintech-canvas text-slate-900 selection:bg-cobalt-600 selection:text-white">
        <x-app-splash />
        <!-- Floating Liquid Glass Header -->
        <div class="sticky top-0 z-30 pt-3 px-3 sm:px-6 lg:px-8 pointer-events-none">
            <header class="max-w-6xl mx-auto liquid-glass-bar rounded-2xl px-4 sm:px-6 h-16 flex items-center justify-between pointer-events-auto">
                <a href="/" class="flex items-center gap-2.5">
                    <x-brand-mark size="sm" />
                    <div>
                        <span class="text-lg font-extrabold tracking-tight text-slate-900 block leading-none">DuoFin</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-cobalt-600 block mt-0.5">Finanças a dois</span>
                    </div>
                </a>

                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-900/[0.04] transition">
                        Entrar
                    </a>
                    <a href="{{ route('register') }}" class="btn-primary px-4 sm:px-5 py-2.5">
                        <span>Começar grátis</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </a>
                </div>
            </header>
        </div>

        <!-- Hero Section (Mobills clarity + authentic product preview) -->
        <section class="pt-10 pb-16 sm:pt-16 sm:pb-24">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <!-- Left Copy -->
                    <div class="lg:col-span-6">
                        <p class="text-xs font-extrabold uppercase tracking-[0.12em] text-cobalt-600 mb-3">
                            Controle financeiro para 2 pessoas
                        </p>

                        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-[1.08]">
                            Organize as finanças do casal em um só lugar.
                        </h1>

                        <p class="mt-5 text-base sm:text-lg text-slate-600 leading-relaxed max-w-xl">
                            Acompanhe contas bancárias, categorias em gráfico de rosca, parcelamentos com precisão de centavos e a previsão dos próximos 6 meses sem precisar de planilhas.
                        </p>

                        <div class="mt-8 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <a href="{{ route('register') }}" class="btn-primary px-6 py-3.5 text-sm">
                                <span>Criar workspace gratuito</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                            <a href="{{ route('login') }}" class="btn-secondary px-6 py-3.5 text-sm">
                                <span>Já tenho conta</span>
                            </a>
                        </div>

                        <div class="mt-8 pt-6 border-t border-slate-200/80 grid grid-cols-3 gap-4 max-w-md">
                            <div>
                                <div class="text-sm font-extrabold text-slate-900">Máx. 2</div>
                                <div class="text-xs text-slate-500 mt-0.5">Membros privados</div>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-slate-900">6 meses</div>
                                <div class="text-xs text-slate-500 mt-0.5">Radar de parcelas</div>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-slate-900">100% Web</div>
                                <div class="text-xs text-slate-500 mt-0.5">Instalável (PWA)</div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Product Showcase Card (Clean Mobills-style widget + Liquid Glass dock preview) -->
                    <div class="lg:col-span-6">
                        <div class="fin-card p-5 sm:p-6 space-y-5 relative">
                            <!-- Top Balance & Avatars -->
                            <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                                <div>
                                    <span class="text-xs font-bold text-slate-500">Saldo consolidado</span>
                                    <div class="text-3xl font-extrabold text-slate-900 tracking-tight num mt-0.5">R$ 7.700,00</div>
                                </div>
                                <div class="flex items-center -space-x-2">
                                    <span class="w-9 h-9 rounded-full bg-cobalt-600 text-white text-xs font-extrabold flex items-center justify-center ring-2 ring-white">GD</span>
                                    <span class="w-9 h-9 rounded-full bg-teal-600 text-white text-xs font-extrabold flex items-center justify-center ring-2 ring-white">MS</span>
                                </div>
                            </div>

                            <!-- Receitas / Despesas Mini Row -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3.5 rounded-2xl bg-mint-50/70 border border-mint-100 flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-mint-600 text-white flex items-center justify-center shrink-0">
                                        <x-lucide-arrow-up class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-bold text-slate-500 block">Receitas</span>
                                        <span class="text-sm sm:text-base font-extrabold text-mint-700 num">R$ 14.300,00</span>
                                    </div>
                                </div>

                                <div class="p-3.5 rounded-2xl bg-coral-50/70 border border-coral-100 flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-coral-600 text-white flex items-center justify-center shrink-0">
                                        <x-lucide-arrow-down class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-bold text-slate-500 block">Despesas</span>
                                        <span class="text-sm sm:text-base font-extrabold text-coral-700 num">R$ 4.885,30</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Donut + Couple Split Preview -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center p-4 rounded-2xl bg-slate-50/90 border border-slate-100">
                                <div class="sm:col-span-5 flex justify-center">
                                    <div class="relative w-32 h-32">
                                        <svg viewBox="0 0 132 132" class="w-full h-full -rotate-90" aria-hidden="true">
                                            <circle cx="66" cy="66" r="52" fill="none" stroke="#E2E8F0" stroke-width="11" />
                                            <circle cx="66" cy="66" r="52" fill="none" stroke="#2563EB" stroke-width="11" stroke-linecap="round" stroke-dasharray="155 327" stroke-dashoffset="0" />
                                            <circle cx="66" cy="66" r="52" fill="none" stroke="#059669" stroke-width="11" stroke-linecap="round" stroke-dasharray="84 327" stroke-dashoffset="-162" />
                                            <circle cx="66" cy="66" r="52" fill="none" stroke="#F59E0B" stroke-width="11" stroke-linecap="round" stroke-dasharray="68 327" stroke-dashoffset="-252" />
                                        </svg>
                                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-3">
                                            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Mês</span>
                                            <span class="text-xs font-extrabold text-slate-900 mt-0.5">5 cat.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="sm:col-span-7 space-y-2.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 font-bold text-slate-700">
                                            <span class="w-6 h-6 rounded-lg bg-cobalt-50 text-cobalt-600 inline-flex items-center justify-center"><x-lucide-home class="w-3.5 h-3.5" /></span>
                                            Moradia
                                        </span>
                                        <span class="font-extrabold text-slate-900 num">R$ 2.400,00</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 font-bold text-slate-700">
                                            <span class="w-6 h-6 rounded-lg bg-mint-50 text-mint-600 inline-flex items-center justify-center"><x-lucide-shopping-cart class="w-3.5 h-3.5" /></span>
                                            Mercado
                                        </span>
                                        <span class="font-extrabold text-slate-900 num">R$ 850,40</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 font-bold text-slate-700">
                                            <span class="w-6 h-6 rounded-lg bg-amberfin-50 text-amberfin-600 inline-flex items-center justify-center"><x-lucide-layers class="w-3.5 h-3.5" /></span>
                                            Parcelas
                                        </span>
                                        <span class="font-extrabold text-slate-900 num">R$ 950,00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Mini Floating Liquid Glass Dock Preview -->
                            <div class="flex items-center justify-center gap-2 pt-1">
                                <div class="liquid-glass rounded-full px-3 py-1.5 flex items-center gap-2 text-[11px] font-bold text-slate-600">
                                    <span class="liquid-glass-pill-active text-cobalt-600 px-3 py-1 rounded-full">Início</span>
                                    <span class="px-2 py-1">Extrato</span>
                                    <span class="px-2 py-1">Contas</span>
                                    <span class="px-2 py-1">Casal</span>
                                </div>
                                <div class="liquid-glass-fab w-9 h-9 rounded-full text-white flex items-center justify-center">
                                    <x-lucide-plus class="w-4 h-4" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Feature Pillars -->
        <section class="py-16 sm:py-20 bg-white border-y border-slate-200/70">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-12">
                    <span class="fin-label text-cobalt-600">Recursos essenciais</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mt-1.5">
                        Tudo o que um casal precisa para manter as contas claras.
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="p-6 rounded-3xl bg-slate-50/80 border border-slate-100">
                        <div class="w-11 h-11 rounded-2xl bg-amberfin-100 text-amberfin-700 flex items-center justify-center mb-4">
                            <x-lucide-calendar-days class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">Parcelas com centavos exatos</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            Cadastre compras parceladas uma única vez. O DuoFin distribui os vencimentos nos próximos meses e ajusta o resto de centavos na primeira parcela.
                        </p>
                    </div>

                    <div class="p-6 rounded-3xl bg-slate-50/80 border border-slate-100">
                        <div class="w-11 h-11 rounded-2xl bg-cobalt-100 text-cobalt-700 flex items-center justify-center mb-4">
                            <x-lucide-users-round class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">Espaço privado para dois</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            Cada workspace aceita estritamente 2 membros. Conecte seu parceiro com um código de convite e acompanhe o equilíbrio de gastos sem ruído.
                        </p>
                    </div>

                    <div class="p-6 rounded-3xl bg-slate-50/80 border border-slate-100">
                        <div class="w-11 h-11 rounded-2xl bg-mint-100 text-mint-700 flex items-center justify-center mb-4">
                            <x-lucide-pie-chart class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">Visão clara em segundos</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            Gráfico de rosca por categoria, vencimentos dos próximos 7 dias com baixa em 1 clique e modo privacidade para ocultar valores em público.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Closing CTA -->
        <section class="py-16 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="p-8 sm:p-12 rounded-3xl bg-gradient-to-br from-cobalt-600 to-cobalt-800 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-8 shadow-card-hover">
                    <div class="max-w-xl">
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Pronto para organizar as contas a dois?</h2>
                        <p class="text-sm sm:text-base text-cobalt-100 mt-2 leading-relaxed">
                            Crie sua conta gratuitamente, gere seu código de convite e compartilhe o painel com seu parceiro(a) hoje mesmo.
                        </p>
                    </div>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-slate-50 text-cobalt-700 font-extrabold text-sm shadow-sm transition shrink-0">
                        <span>Criar conta gratuita</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-slate-200/80 py-8 text-xs text-slate-500">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2.5">
                    <x-brand-mark size="sm" />
                    <span class="font-extrabold text-slate-900">DuoFin</span>
                    <span>&bull; Finanças para Casais</span>
                </div>
                <div class="flex items-center flex-wrap justify-center gap-4">
                    <span>&copy; {{ date('Y') }} DuoFin</span>
                    <a href="{{ route('privacy') }}" class="hover:text-slate-900 transition">Privacidade</a>
                    <a href="{{ route('delete-account') }}" class="hover:text-slate-900 transition">Exclusão de conta</a>
                    <span>Desenvolvido por <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-800 hover:text-cobalt-600 transition underline underline-offset-2">gabrielyandev</a></span>
                </div>
            </div>
        </footer>

        <x-pwa-install-banner />
    </body>
</html>
