<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Exclusão de Conta e Dados — DuoFin</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <x-pwa-meta />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh font-sans antialiased fintech-canvas text-slate-900 selection:bg-cobalt-600 selection:text-white">
        <div class="sticky top-0 z-30 pt-3 px-3 sm:px-6 lg:px-8 pointer-events-none">
            <header class="max-w-4xl mx-auto liquid-glass-bar rounded-2xl px-4 sm:px-6 h-16 flex items-center justify-between pointer-events-auto">
                <a href="/" class="flex items-center gap-2.5">
                    <x-brand-mark size="sm" />
                    <span class="text-lg font-extrabold text-slate-900">DuoFin</span>
                </a>
                <a href="/" class="text-xs font-bold text-slate-600 hover:text-slate-900 inline-flex items-center gap-1.5 transition">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Voltar ao início</span>
                </a>
            </header>
        </div>

        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <div class="mb-8">
                <span class="fin-label text-coral-600">Gerenciamento de dados</span>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-1.5">Solicitação de Exclusão de Conta e Dados</h1>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Aplicativo: DuoFin &bull; Desenvolvedor: gabrielyandev</p>
            </div>

            <div class="fin-card p-6 sm:p-10 space-y-7 text-sm leading-relaxed text-slate-600">
                <section class="space-y-3">
                    <h2 class="text-base font-extrabold text-slate-900">1. Como excluir sua conta diretamente pelo aplicativo</h2>
                    <ol class="list-decimal list-inside space-y-2 pl-2">
                        <li>Acesse o <strong class="text-slate-900">DuoFin</strong> e faça login com seu e-mail e senha.</li>
                        <li>Clique no seu avatar no canto superior direito e acesse <strong class="text-slate-900">Meu Perfil</strong>.</li>
                        <li>Role até a seção <strong class="text-slate-900">Excluir conta</strong>.</li>
                        <li>Clique em <strong class="text-slate-900">Excluir minha conta</strong>, informe sua senha atual e confirme.</li>
                    </ol>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">2. Dados removidos permanentemente</h2>
                    <ul class="list-disc list-inside space-y-1.5 pl-2">
                        <li><strong class="text-slate-900">Dados cadastrais:</strong> Nome, e-mail e credenciais.</li>
                        <li><strong class="text-slate-900">Registros financeiros individuais:</strong> Transações criadas por você.</li>
                        <li><strong class="text-slate-900">Vínculo de Workspace e sessões ativas:</strong> Encerrados imediatamente.</li>
                    </ul>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">3. Retenção e contato alternativo</h2>
                    <p>A exclusão é <strong class="text-slate-900">imediata</strong>. Caso não consiga acessar sua conta, solicite a remoção em:</p>
                    <p>
                        <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-cobalt-600 hover:text-cobalt-700 font-bold underline underline-offset-2">
                            <span>gabrielyandev.com.br</span>
                            <x-lucide-external-link class="w-3.5 h-3.5" />
                        </a>
                    </p>
                </section>
            </div>
        </main>

        <footer class="border-t border-slate-200/80 py-8 text-xs text-slate-500">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <span class="font-bold text-slate-800">DuoFin &bull; Gestão Financeira para Casais</span>
                <div class="flex items-center gap-4">
                    <a href="{{ route('privacy') }}" class="hover:text-slate-900 transition">Privacidade</a>
                    <a href="/" class="hover:text-slate-900 transition">Início</a>
                    <span>por <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-800 hover:text-cobalt-600 underline underline-offset-2">gabrielyandev</a></span>
                </div>
            </div>
        </footer>
    </body>
</html>
