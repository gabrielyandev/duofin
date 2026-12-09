<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Política de Privacidade — DuoFin</title>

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
                <span class="fin-label text-cobalt-600">Transparência e LGPD</span>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-1.5">Política de Privacidade</h1>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Última atualização: 5 de outubro de 2026</p>
            </div>

            <div class="fin-card p-6 sm:p-10 space-y-7 text-sm leading-relaxed text-slate-600">
                <section class="space-y-3">
                    <h2 class="text-base font-extrabold text-slate-900">1. Visão Geral</h2>
                    <p>O aplicativo <strong class="text-slate-900">DuoFin</strong> (disponível via web e aplicativo Android em <a href="https://duofin.gabrielyandev.com.br" class="text-cobalt-600 hover:underline">https://duofin.gabrielyandev.com.br</a>), desenvolvido por <strong class="text-slate-900">gabrielyandev</strong>, auxilia casais e parceiros a organizarem suas finanças compartilhadas de forma colaborativa, transparente e segura.</p>
                    <p>Esta Política de Privacidade descreve como coletamos, usamos, armazenamos e protegemos as suas informações, em conformidade com a <strong class="text-slate-900">LGPD (Lei nº 13.709/2018)</strong> e com as diretrizes do <strong class="text-slate-900">Google Play</strong>.</p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">2. Dados que Coletamos</h2>
                    <ul class="list-disc list-inside space-y-1.5 pl-2">
                        <li><strong class="text-slate-900">Dados de Cadastro e Autenticação:</strong> Nome, e-mail e senha (armazenada com hash criptográfico irreversível).</li>
                        <li><strong class="text-slate-900">Dados Financeiros Inseridos Manualmente:</strong> Descrições, valores, datas, categorias e nomes de contas bancárias.</li>
                        <li><strong class="text-slate-900">Dados do Workspace:</strong> Vínculo de convite entre os 2 membros do casal.</li>
                    </ul>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600">
                        <strong class="text-slate-900">Nota de segurança:</strong> O DuoFin <strong class="text-slate-900">NÃO</strong> solicita, não coleta e não tem acesso a senhas bancárias, CVV/números de cartão ou tokens bancários.
                    </div>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">3. Finalidade do Tratamento</h2>
                    <ul class="list-disc list-inside space-y-1.5 pl-2">
                        <li>Gerenciar sua conta de usuário e o espaço financeiro compartilhado;</li>
                        <li>Calcular automaticamente saldos, receitas, despesas e parcelamentos do casal;</li>
                        <li>Oferecer desempenho rápido e suporte offline via PWA;</li>
                        <li>Garantir a segurança da plataforma.</li>
                    </ul>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">4. Compartilhamento de Dados</h2>
                    <p><strong class="text-slate-900">Com seu parceiro(a):</strong> Ao ingressar ou convidar seu parceiro para o mesmo Workspace, os registros financeiros desse espaço são compartilhados entre os dois membros.</p>
                    <p><strong class="text-slate-900">Terceiros:</strong> O DuoFin <strong class="text-slate-900">NÃO</strong> comercializa nem compartilha seus dados com terceiros ou anunciantes.</p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">5. Armazenamento e Segurança</h2>
                    <p>Todo tráfego é criptografado via HTTPS/TLS e as senhas utilizam algoritmos modernos de hash. Os dados permanecem armazenados enquanto sua conta estiver ativa.</p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">6. Direitos do Usuário e Exclusão de Conta (LGPD)</h2>
                    <p>Você pode atualizar seus dados ou excluir permanentemente sua conta a qualquer momento diretamente em <em>Meu Perfil &gt; Excluir conta</em>.</p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">7. Contato do Desenvolvedor</h2>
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
                    <a href="/" class="hover:text-slate-900 transition">Início</a>
                    <span>por <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-800 hover:text-cobalt-600 underline underline-offset-2">gabrielyandev</a></span>
                </div>
            </div>
        </footer>
    </body>
</html>
