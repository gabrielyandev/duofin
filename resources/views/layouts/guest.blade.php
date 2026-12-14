<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DuoFin') }} — Acesso</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <x-pwa-meta />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh font-sans antialiased fintech-canvas text-slate-900 selection:bg-cobalt-600 selection:text-white">
        <x-app-splash />
        <div class="min-h-dvh grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Cobalt Brand Panel (Desktop) -->
            <aside class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-cobalt-600 via-cobalt-700 to-slate-900 text-white p-12 flex-col justify-between relative overflow-hidden">
                <div class="relative z-10">
                    <a href="/" class="inline-flex items-center gap-3">
                        <x-brand-mark size="md" variant="light" />
                        <div class="leading-none">
                            <span class="text-2xl font-extrabold tracking-tight text-white block">DuoFin</span>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-cobalt-200 block mt-1">Finanças do Casal</span>
                        </div>
                    </a>
                </div>

                <div class="relative z-10 max-w-sm">
                    <h2 class="text-3xl font-extrabold leading-tight tracking-tight">
                        Mais clareza e menos planilhas na rotina financeira a dois.
                    </h2>
                    <p class="mt-4 text-sm text-cobalt-100/85 leading-relaxed">
                        Acompanhe o saldo combinado, divida compras parceladas com precisão de centavos e saiba exatamente o que vence nos próximos dias.
                    </p>
                </div>

                <div class="relative z-10 border-t border-white/15 pt-6 flex items-center justify-between text-xs text-cobalt-100/80">
                    <span class="font-semibold">Workspace privado · Máx. 2 membros</span>
                    <a href="{{ route('privacy') }}" class="hover:text-white underline underline-offset-4 transition">Privacidade</a>
                </div>
            </aside>

            <!-- Right Form Column -->
            <main class="lg:col-span-7 flex flex-col justify-between px-5 py-8 sm:px-12 lg:px-16">
                <div class="flex items-center justify-between max-w-md w-full mx-auto">
                    <a href="/" class="inline-flex items-center gap-2.5 lg:hidden">
                        <x-brand-mark size="sm" />
                        <span class="text-lg font-extrabold text-slate-900">DuoFin</span>
                    </a>
                    <a href="/" class="text-xs font-bold text-slate-500 hover:text-slate-900 inline-flex items-center gap-1.5 ml-auto transition">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" />
                        <span>Voltar ao início</span>
                    </a>
                </div>

                <div class="my-auto py-8 w-full max-w-md mx-auto">
                    <div class="liquid-glass-card rounded-[24px] p-7 sm:p-9">
                        {{ $slot }}
                    </div>
                </div>

                <footer class="max-w-md w-full mx-auto flex items-center justify-between text-[11px] text-slate-400 pt-4">
                    <span>por <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-600 hover:text-cobalt-600 transition">gabrielyandev</a></span>
                    <a href="{{ route('privacy') }}" class="font-semibold text-slate-500 hover:text-slate-900 transition">Privacidade</a>
                </footer>
            </main>
        </div>

        <x-pwa-install-banner />
    </body>
</html>
