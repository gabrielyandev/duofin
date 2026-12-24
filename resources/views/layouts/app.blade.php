<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DuoFin') }} — Finanças Compartilhadas</title>

        <!-- Typography: Manrope (Modern Fintech) + JetBrains Mono (Codes & Badges) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- PWA Meta Tags -->
        <x-pwa-meta />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-dvh font-sans antialiased text-slate-900 fintech-canvas selection:bg-cobalt-600 selection:text-white"
        x-data="{
            inviteModalOpen: false,
            createTxModalOpen: false,
            userMenuOpen: false,
            privacyMode: localStorage.getItem('duofin_privacy') === 'true',
            togglePrivacy() {
                this.privacyMode = !this.privacyMode;
                localStorage.setItem('duofin_privacy', this.privacyMode ? 'true' : 'false');
                if (window.haptic) window.haptic('light');
            }
        }"
        x-effect="document.documentElement.classList.toggle('modal-open', inviteModalOpen || createTxModalOpen)"
        @keydown.escape.window="inviteModalOpen = false; createTxModalOpen = false; userMenuOpen = false"
        @duofin:close-sheets.window="inviteModalOpen = false; createTxModalOpen = false"
    >
        <!-- Cold-Launch App Splash & Global Navigation Progress Rail -->
        <x-app-splash />

        <!-- Subtle Pull-to-Refresh Pill Indicator -->
        <div id="duofin-ptr-indicator" class="duofin-ptr-indicator liquid-glass-bar" aria-hidden="true">
            <x-lucide-refresh-cw data-ptr-spinner class="w-3.5 h-3.5 text-cobalt-600 shrink-0" />
            <span data-ptr-label class="text-[11px] font-bold text-slate-700 whitespace-nowrap">Puxe para atualizar</span>
        </div>

        @php
            $currentWorkspace = Auth::user()->currentWorkspace;
            $workspaceMembers = $currentWorkspace ? $currentWorkspace->users()->get() : collect();
            $isOwner = Auth::user()->isOwnerOfCurrentWorkspace();
            $isSoloWorkspace = $currentWorkspace ? $currentWorkspace->isSolo() : false;
            $unreadNotificationsCount = Auth::user()->appNotifications()->whereNull('read_at')->count();
        @endphp

        <!-- Apple Scroll Edge Effect (Top soft atmospheric scrim behind floating bar) -->
        <div class="fixed top-0 inset-x-0 h-20 scroll-edge-top pointer-events-none z-20" aria-hidden="true"></div>

        <!-- Floating Top Liquid Glass Header (Layer z-30) -->
        <div class="sticky top-0 z-30 pt-3 px-3 sm:px-6 lg:px-8 pointer-events-none" style="padding-top: max(0.75rem, env(safe-area-inset-top, 0px));">
            <header class="max-w-6xl mx-auto liquid-glass-bar rounded-2xl px-3 sm:px-5 h-[58px] sm:h-16 flex items-center justify-between gap-2.5 sm:gap-3 pointer-events-auto">
                <!-- Left: Brand + Active Workspace Trigger -->
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-h-[44px] pr-1 shrink-0 group">
                        <x-brand-mark size="sm" />
                        <span class="text-[17px] font-extrabold tracking-tight text-slate-900">DuoFin</span>
                    </a>

                    <span class="hidden sm:block h-5 w-px bg-slate-900/10 shrink-0"></span>

                    @if ($isSoloWorkspace)
                        <a
                            href="{{ route('workspaces.settings') }}"
                            class="hidden sm:inline-flex items-center gap-2 min-h-[38px] px-3 py-1.5 rounded-xl bg-slate-900/[0.04] hover:bg-slate-900/[0.08] text-slate-700 transition min-w-0 max-w-[240px]"
                            title="Configurações do espaço individual"
                        >
                            <x-lucide-user-round class="w-3.5 h-3.5 text-cobalt-600 shrink-0" />
                            <span class="text-xs font-bold truncate">{{ $currentWorkspace->name ?? 'Finanças Pessoais' }}</span>
                        </a>
                    @else
                        <button
                            type="button"
                            @click="inviteModalOpen = true"
                            class="hidden sm:inline-flex items-center gap-2 min-h-[38px] px-3 py-1.5 rounded-xl bg-slate-900/[0.04] hover:bg-slate-900/[0.08] text-slate-700 transition min-w-0 max-w-[240px]"
                            title="Gerenciar workspace e parceiro"
                        >
                            <x-lucide-wallet class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                            <span class="text-xs font-bold truncate">{{ $currentWorkspace->name ?? 'Meu Workspace' }}</span>
                            <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                        </button>
                    @endif
                </div>

                <!-- Right: Mode Badge / Couple Avatars, Privacy Eye, Notifications, Profile Menu -->
                <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                    @if ($isSoloWorkspace)
                        <a
                            href="{{ route('recurring.index') }}"
                            class="hidden md:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/80 hover:bg-white border border-slate-900/[0.06] text-xs font-bold text-slate-700 transition"
                            title="Gerenciar compras e contas recorrentes"
                        >
                            <x-lucide-repeat class="w-3.5 h-3.5 text-cobalt-600" />
                            <span>Recorrentes</span>
                        </a>
                    @else
                        <!-- Couple Avatars (clean spacing, zero initial clipping) -->
                        <button
                            type="button"
                            @click="inviteModalOpen = true"
                            class="hidden md:flex items-center gap-2.5 pl-1.5 pr-3.5 py-1.5 rounded-full bg-white/80 hover:bg-white border border-slate-900/[0.06] transition"
                            title="Membros conectados"
                        >
                            <div class="flex items-center gap-1">
                                @forelse ($workspaceMembers as $member)
                                    <x-user-avatar :user="$member" size="sm" :tone="$loop->first ? 'cobalt' : 'teal'" class="shadow-xs" />
                                @empty
                                    <x-user-avatar :user="Auth::user()" size="sm" tone="cobalt" />
                                @endforelse
                            </div>
                            <span class="text-xs font-bold text-slate-700">
                                {{ $workspaceMembers->count() === 2 ? '2/2 conectados' : 'Convidar par' }}
                            </span>
                        </button>
                    @endif

                    <!-- Mobills-Style Privacy Eye Toggle (44x44pt Apple HIG target) -->
                    <button
                        type="button"
                        @click="togglePrivacy()"
                        class="w-11 h-11 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-900/[0.05] active:scale-95 transition"
                        :title="privacyMode ? 'Mostrar valores' : 'Ocultar valores'"
                        aria-label="Alternar visibilidade dos valores"
                    >
                        <x-lucide-eye x-show="!privacyMode" class="w-5 h-5 sm:w-[18px] sm:h-[18px]" />
                        <x-lucide-eye-off x-show="privacyMode" class="w-5 h-5 sm:w-[18px] sm:h-[18px] text-cobalt-600" style="display: none;" />
                    </button>

                    <!-- Notification Center Bell (In-App + Web Push) -->
                    <div class="relative" x-data="notificationCenter({{ $unreadNotificationsCount }})">
                        <button
                            type="button"
                            @click="toggle()"
                            class="relative w-11 h-11 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-900/[0.05] active:scale-95 transition"
                            title="Notificações"
                            aria-label="Notificações"
                        >
                            <x-lucide-bell class="w-5 h-5 sm:w-[18px] sm:h-[18px]" />
                            <span
                                x-show="unreadCount > 0"
                                x-cloak
                                x-text="unreadCount > 9 ? '9+' : unreadCount"
                                class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-coral-600 text-white text-[10px] font-extrabold leading-4 text-center num shadow-xs"
                            ></span>
                        </button>

                        <div
                            x-show="open"
                            @click.away="open = false"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2.5 w-[310px] sm:w-80 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-popover border border-slate-900/[0.08] overflow-hidden z-50 origin-top-right"
                            style="display: none;"
                        >
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-900">Notificações</span>
                                <button
                                    type="button"
                                    x-show="unreadCount > 0"
                                    @click="markAllRead()"
                                    class="text-[11px] font-bold text-cobalt-600 hover:text-cobalt-700 transition"
                                >
                                    Marcar lidas
                                </button>
                            </div>

                            <!-- 1-Tap Push Enable Bar -->
                            <div x-show="pushSupported && !pushEnabled" class="px-4 py-2.5 bg-cobalt-50/70 border-b border-cobalt-100 flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-cobalt-800">Receba alertas no celular</span>
                                <button
                                    type="button"
                                    @click="enablePush()"
                                    :disabled="pushBusy"
                                    class="px-2.5 py-1 rounded-lg bg-cobalt-600 text-white text-[11px] font-bold hover:bg-cobalt-700 active:scale-95 transition shrink-0"
                                    x-text="pushBusy ? 'Ativando...' : 'Ativar push'"
                                ></button>
                            </div>

                            <div x-show="feedback" class="px-4 py-2 bg-slate-50 border-b border-slate-100 text-[11px] font-semibold text-slate-600" x-text="feedback"></div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="loading && items.length === 0">
                                    <div class="p-4 space-y-3">
                                        <div class="sk-shimmer h-3.5 w-3/4 rounded-md"></div>
                                        <div class="sk-shimmer h-3 w-full rounded-md"></div>
                                        <div class="sk-shimmer h-3.5 w-2/3 rounded-md mt-4"></div>
                                    </div>
                                </template>

                                <template x-if="!loading && items.length === 0">
                                    <div class="px-4 py-8 text-center">
                                        <p class="text-xs font-bold text-slate-700">Tudo tranquilo por aqui</p>
                                        <p class="text-[11px] text-slate-400 mt-1">Avisaremos sobre lançamentos do parceiro e contas próximas.</p>
                                    </div>
                                </template>

                                <template x-for="item in items" :key="item.id">
                                    <button
                                        type="button"
                                        @click="openNotification(item)"
                                        class="w-full text-left px-4 py-3 hover:bg-slate-50 transition flex items-start gap-2.5"
                                        :class="!item.read ? 'bg-cobalt-50/35' : ''"
                                    >
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 mt-0.5"
                                             :class="item.type === 'due_reminder' ? 'bg-amberfin-50 text-amberfin-600' : (item.type === 'partner_paid' ? 'bg-mint-50 text-mint-600' : 'bg-cobalt-50 text-cobalt-600')">
                                            <x-lucide-bell class="w-4 h-4" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></span>
                                                <span class="text-[10px] text-slate-400 shrink-0" x-text="item.time_ago"></span>
                                            </div>
                                            <p class="text-[11px] text-slate-600 mt-0.5 leading-snug" x-text="item.body"></p>
                                        </div>
                                    </button>
                                </template>
                            </div>

                            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-100 text-center">
                                <a href="{{ route('profile.edit') }}" class="text-[11px] font-bold text-slate-600 hover:text-cobalt-600 transition">
                                    Configurar alertas e biometria
                                </a>
                            </div>
                        </div>
                    </div>

                    @if (! $isSoloWorkspace)
                        <!-- Quick Invite Icon (Mobile/Tablet — 44x44pt target) -->
                        <button
                            type="button"
                            @click="inviteModalOpen = true"
                            class="md:hidden w-11 h-11 rounded-xl flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-900/[0.05] active:scale-95 transition"
                            title="Conectar parceiro"
                            aria-label="Conectar parceiro"
                        >
                            <x-lucide-users class="w-5 h-5" />
                        </button>
                    @endif

                    <!-- User Profile Dropdown (perfect symmetrical circle on mobile, pill on sm+) -->
                    <div class="relative">
                        <button
                            type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            class="flex items-center justify-center sm:justify-start gap-2 w-11 h-11 sm:w-auto sm:h-10 p-0 sm:pl-1.5 sm:pr-3 rounded-full bg-transparent sm:bg-white/85 sm:hover:bg-white sm:border sm:border-slate-900/[0.07] active:scale-95 transition"
                            aria-label="Menu da conta"
                        >
                            <x-user-avatar :user="Auth::user()" size="sm" tone="dark" class="w-9 h-9 sm:w-7 sm:h-7 text-xs sm:text-[11px] ring-2 ring-white shadow-xs" />
                            <span class="hidden sm:inline text-xs font-bold text-slate-800 max-w-[110px] truncate">
                                {{ explode(' ', trim(Auth::user()->name))[0] }}
                            </span>
                            <x-lucide-chevron-down class="hidden sm:block w-3.5 h-3.5 text-slate-400" />
                        </button>

                        <!-- Dropdown Panel -->
                        <div
                            x-show="userMenuOpen"
                            @click.away="userMenuOpen = false"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2.5 w-60 bg-white rounded-2xl shadow-popover border border-slate-900/[0.08] p-2 z-50 origin-top-right"
                            style="display: none;"
                        >
                            <div class="px-3 py-2.5 border-b border-slate-100">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()->name }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ Auth::user()->email }}</div>
                            </div>

                            <div class="py-1.5 space-y-0.5">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    <x-lucide-user-round class="w-4 h-4 text-slate-400" />
                                    <span>Meu Perfil</span>
                                </a>
                                <a href="{{ route('recurring.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    <x-lucide-repeat class="w-4 h-4 text-slate-400" />
                                    <span>Recorrentes & Fixos</span>
                                </a>
                                <a href="{{ route('workspaces.settings') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    @if ($isSoloWorkspace)
                                        <x-lucide-sliders-horizontal class="w-4 h-4 text-slate-400" />
                                        <span>Meu Espaço & Modo</span>
                                    @else
                                        <x-lucide-users-round class="w-4 h-4 text-slate-400" />
                                        <span>Workspace & Casal</span>
                                    @endif
                                </a>
                                @if (! $isSoloWorkspace)
                                    <button type="button" @click="userMenuOpen = false; inviteModalOpen = true" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-cobalt-600 hover:bg-cobalt-50 transition">
                                        <x-lucide-link-2 class="w-4 h-4" />
                                        <span>Código de Convite</span>
                                    </button>
                                @endif
                            </div>

                            <div class="pt-1.5 border-t border-slate-100">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-coral-600 hover:bg-coral-50 transition">
                                        <x-lucide-log-out class="w-4 h-4" />
                                        <span>Sair da conta</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
        </div>

        <!-- Flash Notifications -->
        @if (session('success') || (isset($errors) && $errors->any()))
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2 relative z-20">
                @if (session('success'))
                    <div
                        x-data="{ open: true }"
                        x-show="open"
                        x-transition
                        class="px-4 py-3 rounded-2xl bg-mint-50 border border-mint-200 text-mint-700 flex items-center justify-between gap-3 shadow-xs"
                    >
                        <div class="flex items-center gap-2.5 text-xs font-bold">
                            <x-lucide-check-circle-2 class="w-4 h-4 text-mint-600 shrink-0" />
                            <span>{{ session('success') }}</span>
                        </div>
                        <button @click="open = false" class="text-mint-600/70 hover:text-mint-700 p-1.5 rounded-lg" aria-label="Fechar aviso">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>
                @endif

                @if (isset($errors) && $errors->any())
                    <div
                        x-data="{ open: true }"
                        x-show="open"
                        x-transition
                        class="px-4 py-3 rounded-2xl bg-coral-50 border border-coral-200 text-coral-700 shadow-xs"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 font-bold text-xs mb-1">
                                    <x-lucide-alert-circle class="w-4 h-4 text-coral-600 shrink-0" />
                                    <span>Verifique os dados informados:</span>
                                </div>
                                <ul class="list-disc list-inside text-xs space-y-0.5 text-coral-700/90">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button @click="open = false" class="text-coral-600/70 hover:text-coral-700 p-1.5 rounded-lg" aria-label="Fechar aviso">
                                <x-lucide-x class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Main Page Content (Generous bottom clearance for Floating Liquid Glass Dock + Scroll Edge) -->
        <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-36 sm:pb-36">
            <div id="duofin-page-content" class="page-enter">
                {{ $slot }}
            </div>
            <x-nav-skeleton />
        </main>

        <!-- Quiet Footer Credit -->
        <footer class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-32 sm:pb-32 text-center text-[11px] text-slate-400">
            <span>DuoFin &bull; Finanças Compartilhadas &bull;</span>
            <a href="{{ route('privacy') }}" class="hover:text-slate-700 transition mx-1">Privacidade</a>
            <span>&bull; por <a href="https://gabrielyandev.com.br" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-600 hover:text-cobalt-600 transition">gabrielyandev</a></span>
        </footer>

        <!-- Apple Scroll Edge Effect (Bottom soft atmospheric scrim behind floating dock) -->
        <div class="fixed bottom-0 inset-x-0 h-28 scroll-edge-bottom pointer-events-none z-30" aria-hidden="true"></div>

        <!-- Floating iOS 26 Liquid Glass Bottom Dock + Detached Action Orb (Layer z-40) -->
        <nav
            class="fixed bottom-0 inset-x-0 z-40 px-3 pointer-events-none"
            style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom, 0px));"
            aria-label="Navegação principal"
        >
            <div class="flex items-center justify-center gap-2.5 sm:gap-3 max-w-xl mx-auto">
                <!-- Liquid Glass Capsule Bar (44x44pt minimum targets + active expanding label on mobile) -->
                <div class="liquid-glass rounded-full p-1.5 flex items-center gap-0.5 sm:gap-1 pointer-events-auto" data-nav-dock>
                    <a
                        href="{{ route('dashboard') }}"
                        data-nav-key="dashboard"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center gap-1.5 rounded-full text-xs font-bold transition-colors duration-200 active:scale-95 {{ request()->routeIs('dashboard') ? 'liquid-glass-pill-active text-cobalt-600 px-3.5 sm:px-4' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50 px-2.5 sm:px-4' }}"
                        title="Início"
                        aria-label="Início"
                    >
                        <x-lucide-layout-grid class="w-[19px] h-[19px] shrink-0" />
                        <span data-nav-label class="{{ request()->routeIs('dashboard') ? 'inline' : 'hidden sm:inline' }}">Início</span>
                    </a>

                    <a
                        href="{{ route('transactions.index') }}"
                        data-nav-key="transactions"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center gap-1.5 rounded-full text-xs font-bold transition-colors duration-200 active:scale-95 {{ request()->routeIs('transactions.*') ? 'liquid-glass-pill-active text-cobalt-600 px-3.5 sm:px-4' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50 px-2.5 sm:px-4' }}"
                        title="Extrato"
                        aria-label="Extrato"
                    >
                        <x-lucide-arrow-left-right class="w-[19px] h-[19px] shrink-0" />
                        <span data-nav-label class="{{ request()->routeIs('transactions.*') ? 'inline' : 'hidden sm:inline' }}">Extrato</span>
                    </a>

                    <a
                        href="{{ route('accounts.index') }}"
                        data-nav-key="accounts"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center gap-1.5 rounded-full text-xs font-bold transition-colors duration-200 active:scale-95 {{ request()->routeIs('accounts.*') ? 'liquid-glass-pill-active text-cobalt-600 px-3.5 sm:px-4' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50 px-2.5 sm:px-4' }}"
                        title="Contas"
                        aria-label="Contas"
                    >
                        <x-lucide-landmark class="w-[19px] h-[19px] shrink-0" />
                        <span data-nav-label class="{{ request()->routeIs('accounts.*') ? 'inline' : 'hidden sm:inline' }}">Contas</span>
                    </a>

                    <a
                        href="{{ route('categories.index') }}"
                        data-nav-key="categories"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center gap-1.5 rounded-full text-xs font-bold transition-colors duration-200 active:scale-95 {{ request()->routeIs('categories.*') ? 'liquid-glass-pill-active text-cobalt-600 px-3.5 sm:px-4' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50 px-2.5 sm:px-4' }}"
                        title="Categorias"
                        aria-label="Categorias"
                    >
                        <x-lucide-tag class="w-[19px] h-[19px] shrink-0" />
                        <span data-nav-label class="{{ request()->routeIs('categories.*') ? 'inline' : 'hidden sm:inline' }}">Categorias</span>
                    </a>

                    <a
                        href="{{ route('workspaces.settings') }}"
                        data-nav-key="workspaces"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center gap-1.5 rounded-full text-xs font-bold transition-colors duration-200 active:scale-95 {{ request()->routeIs('workspaces.*') ? 'liquid-glass-pill-active text-cobalt-600 px-3.5 sm:px-4' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50 px-2.5 sm:px-4' }}"
                        title="{{ $isSoloWorkspace ? 'Espaço' : 'Casal' }}"
                        aria-label="{{ $isSoloWorkspace ? 'Espaço' : 'Casal' }}"
                    >
                        @if ($isSoloWorkspace)
                            <x-lucide-sliders-horizontal class="w-[19px] h-[19px] shrink-0" />
                            <span data-nav-label class="{{ request()->routeIs('workspaces.*') ? 'inline' : 'hidden sm:inline' }}">Espaço</span>
                        @else
                            <x-lucide-users-round class="w-[19px] h-[19px] shrink-0" />
                            <span data-nav-label class="{{ request()->routeIs('workspaces.*') ? 'inline' : 'hidden sm:inline' }}">Casal</span>
                        @endif
                    </a>
                </div>

                <!-- Detached Liquid Glass Action Orb (+ Novo Lançamento) -->
                <button
                    type="button"
                    @click="createTxModalOpen = true"
                    class="liquid-glass-fab w-14 h-14 rounded-full text-white flex items-center justify-center pointer-events-auto hover:scale-105 active:scale-90 transition duration-150 shrink-0"
                    title="Novo Lançamento"
                    aria-label="Novo Lançamento"
                >
                    <x-lucide-plus class="w-6 h-6 stroke-[2.4]" />
                </button>
            </div>
        </nav>

        <!-- Global Invite Partner Modal (iOS Bottom Sheet on mobile, centered modal on sm+) -->
        <div
            x-show="inviteModalOpen"
            class="fixed inset-0 z-50 overflow-y-auto"
            style="display: none;"
            x-cloak
        >
            <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:px-4 sm:py-8">
                <div
                    x-show="inviteModalOpen"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm"
                    @click="inviteModalOpen = false"
                ></div>

                <div
                    x-show="inviteModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                    class="relative z-10 w-full max-w-lg px-5 pt-4 sm:p-7 bg-white rounded-t-[28px] sm:rounded-3xl shadow-modal border border-slate-900/[0.06] ios-sheet max-h-[90dvh] overflow-y-auto"
                >
                    <div class="ios-sheet-handle" aria-hidden="true"></div>

                    <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-cobalt-50 text-cobalt-600 flex items-center justify-center">
                                <x-lucide-users-round class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Conexão do Casal</h3>
                                <p class="text-xs text-slate-500">Compartilhe este workspace com seu parceiro(a)</p>
                            </div>
                        </div>
                        <button @click="inviteModalOpen = false" aria-label="Fechar" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Members List -->
                    <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between mb-3">
                            <span class="fin-label">Membros ativos</span>
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-full bg-white text-slate-700 border border-slate-200">{{ $workspaceMembers->count() }}/2</span>
                        </div>
                        <div class="space-y-2.5">
                            @forelse ($workspaceMembers as $member)
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <x-user-avatar :user="$member" size="md" :tone="$loop->first ? 'cobalt' : 'teal'" />
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-slate-900 truncate">{{ $member->name }}</div>
                                            <div class="text-[11px] text-slate-500 truncate">{{ $member->email }}</div>
                                        </div>
                                    </div>
                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full shrink-0 {{ $member->pivot->role === 'owner' ? 'bg-slate-200/70 text-slate-700' : 'bg-mint-100 text-mint-700' }}">
                                        {{ $member->pivot->role === 'owner' ? 'Proprietário' : 'Parceiro(a)' }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-xs text-slate-500">Nenhum membro listado.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Invite Code -->
                    <div class="mt-5" x-data="{ copied: false }">
                        <label class="fin-label block mb-2">Seu código de convite</label>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-base font-bold tracking-[0.2em] text-center text-slate-900 select-all">
                                {{ $currentWorkspace->invite_code ?? '--------' }}
                            </div>
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $currentWorkspace->invite_code ?? '' }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="btn-dark shrink-0"
                            >
                                <span x-show="!copied" class="flex items-center gap-1.5">
                                    <x-lucide-copy class="w-3.5 h-3.5" />
                                    Copiar
                                </span>
                                <span x-show="copied" class="flex items-center gap-1.5 text-mint-200" style="display: none;">
                                    <x-lucide-check class="w-3.5 h-3.5" />
                                    Copiado
                                </span>
                            </button>
                        </div>

                        @if ($isOwner)
                            <form method="POST" action="{{ route('workspaces.regenerate-code') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="text-xs text-slate-500 hover:text-slate-800 underline underline-offset-2 font-semibold transition">
                                    Gerar novo código
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="relative my-5">
                        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-100"></div></div>
                        <div class="relative flex justify-center text-[11px] uppercase tracking-widest"><span class="bg-white px-3 text-slate-400 font-bold">ou</span></div>
                    </div>

                    <!-- Join Partner Workspace -->
                    <form method="POST" action="{{ route('workspaces.join') }}">
                        @csrf
                        <label for="invite_code" class="fin-label block mb-2">Entrar no workspace do parceiro</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                name="invite_code"
                                id="invite_code"
                                placeholder="Ex: DUOFIN01"
                                maxlength="8"
                                autocapitalize="characters"
                                autocorrect="off"
                                class="fin-input flex-1 uppercase font-mono tracking-[0.18em]"
                                required
                            />
                            <button type="submit" class="btn-primary shrink-0">
                                <span>Entrar</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </button>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-400">
                            Limite estrito de 2 membros por workspace.
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- Global Create Transaction Modal (Layer z-50) -->
        @include('transactions.create-modal')

        <!-- PWA Install Prompt & Network Status Banner -->
        <x-pwa-install-banner />
    </body>
</html>
