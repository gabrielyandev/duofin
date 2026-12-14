<!-- Route-Aware Content Skeletons (shown inside <main> during page navigation while chrome stays anchored) -->
<div id="duofin-nav-skeleton" class="hidden" aria-hidden="true">
    <!-- Dashboard Skeleton -->
    <div data-skeleton="dashboard" class="hidden space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-2">
                <div class="sk-shimmer h-3 w-28 rounded-full"></div>
                <div class="sk-shimmer h-7 w-52 rounded-xl"></div>
            </div>
            <div class="sk-shimmer h-10 w-44 rounded-2xl"></div>
        </div>

        <!-- Hero Balance Card -->
        <div class="fin-card p-6 sm:p-7 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-2.5">
                    <div class="sk-shimmer h-3 w-36 rounded-full"></div>
                    <div class="sk-shimmer h-10 w-56 rounded-xl"></div>
                </div>
                <div class="flex items-center gap-2">
                    <div class="sk-shimmer h-10 w-28 rounded-xl"></div>
                    <div class="sk-shimmer h-10 w-28 rounded-xl"></div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-slate-100">
                <div class="p-4 rounded-2xl bg-slate-50/80 space-y-2.5">
                    <div class="sk-shimmer h-3 w-20 rounded-full"></div>
                    <div class="sk-shimmer h-6 w-32 rounded-lg"></div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50/80 space-y-2.5">
                    <div class="sk-shimmer h-3 w-20 rounded-full"></div>
                    <div class="sk-shimmer h-6 w-32 rounded-lg"></div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50/80 space-y-2.5">
                    <div class="sk-shimmer h-3 w-24 rounded-full"></div>
                    <div class="sk-shimmer h-6 w-28 rounded-lg"></div>
                </div>
            </div>
        </div>

        <!-- Two-Column Insights -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 fin-card p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <div class="sk-shimmer h-4 w-40 rounded-lg"></div>
                    <div class="sk-shimmer h-3 w-20 rounded-full"></div>
                </div>
                <div class="flex items-center gap-6 py-2">
                    <div class="sk-shimmer w-36 h-36 rounded-full shrink-0"></div>
                    <div class="flex-1 space-y-3">
                        <div class="sk-shimmer h-4 w-full rounded-lg"></div>
                        <div class="sk-shimmer h-4 w-5/6 rounded-lg"></div>
                        <div class="sk-shimmer h-4 w-4/6 rounded-lg"></div>
                        <div class="sk-shimmer h-4 w-3/4 rounded-lg"></div>
                    </div>
                </div>
            </div>
            <div class="lg:col-span-5 fin-card p-6 space-y-4">
                <div class="sk-shimmer h-4 w-36 rounded-lg"></div>
                <div class="space-y-3 pt-1">
                    <div class="p-3.5 rounded-2xl bg-slate-50/80 flex items-center gap-3">
                        <div class="sk-shimmer w-10 h-10 rounded-full shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="sk-shimmer h-3.5 w-28 rounded-lg"></div>
                            <div class="sk-shimmer h-2 w-full rounded-full"></div>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50/80 flex items-center gap-3">
                        <div class="sk-shimmer w-10 h-10 rounded-full shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="sk-shimmer h-3.5 w-24 rounded-lg"></div>
                            <div class="sk-shimmer h-2 w-4/5 rounded-full"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transactions / Extrato Skeleton -->
    <div data-skeleton="transactions" class="hidden space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-2">
                <div class="sk-shimmer h-3 w-24 rounded-full"></div>
                <div class="sk-shimmer h-7 w-44 rounded-xl"></div>
            </div>
            <div class="flex items-center gap-2">
                <div class="sk-shimmer h-10 w-36 rounded-xl"></div>
                <div class="sk-shimmer h-10 w-32 rounded-xl"></div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="fin-card p-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="sk-shimmer h-10 rounded-xl"></div>
            <div class="sk-shimmer h-10 rounded-xl"></div>
            <div class="sk-shimmer h-10 rounded-xl"></div>
            <div class="sk-shimmer h-10 rounded-xl"></div>
        </div>

        <!-- Transaction Rows -->
        <div class="fin-card divide-y divide-slate-100 overflow-hidden">
            @for ($i = 0; $i < 6; $i++)
                <div class="px-5 py-4 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="sk-shimmer w-10 h-10 rounded-2xl shrink-0"></div>
                        <div class="space-y-2 flex-1 max-w-xs">
                            <div class="sk-shimmer h-3.5 w-4/5 rounded-lg"></div>
                            <div class="sk-shimmer h-2.5 w-1/2 rounded-full"></div>
                        </div>
                    </div>
                    <div class="space-y-2 text-right shrink-0">
                        <div class="sk-shimmer h-4 w-24 rounded-lg ml-auto"></div>
                        <div class="sk-shimmer h-2.5 w-14 rounded-full ml-auto"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <!-- Cards Grid Skeleton (Contas / Categorias) -->
    <div data-skeleton="grid" class="hidden space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-2">
                <div class="sk-shimmer h-3 w-28 rounded-full"></div>
                <div class="sk-shimmer h-7 w-48 rounded-xl"></div>
            </div>
            <div class="sk-shimmer h-10 w-36 rounded-xl"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @for ($i = 0; $i < 6; $i++)
                <div class="fin-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="sk-shimmer w-11 h-11 rounded-2xl"></div>
                            <div class="space-y-2">
                                <div class="sk-shimmer h-4 w-28 rounded-lg"></div>
                                <div class="sk-shimmer h-2.5 w-16 rounded-full"></div>
                            </div>
                        </div>
                        <div class="sk-shimmer w-7 h-7 rounded-lg"></div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="sk-shimmer h-2.5 w-20 rounded-full"></div>
                        <div class="sk-shimmer h-6 w-32 rounded-lg"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <!-- Settings / Panel Skeleton (Casal, Perfil, Importar OFX/CSV) -->
    <div data-skeleton="panel" class="hidden space-y-6">
        <div class="space-y-2">
            <div class="sk-shimmer h-3 w-28 rounded-full"></div>
            <div class="sk-shimmer h-7 w-52 rounded-xl"></div>
        </div>

        <div class="fin-card p-6 sm:p-7 space-y-5">
            <div class="flex items-center gap-4">
                <div class="sk-shimmer w-16 h-16 rounded-full shrink-0"></div>
                <div class="space-y-2.5 flex-1 max-w-sm">
                    <div class="sk-shimmer h-4 w-44 rounded-lg"></div>
                    <div class="sk-shimmer h-3 w-60 rounded-full"></div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                <div class="space-y-2">
                    <div class="sk-shimmer h-3 w-20 rounded-full"></div>
                    <div class="sk-shimmer h-11 w-full rounded-xl"></div>
                </div>
                <div class="space-y-2">
                    <div class="sk-shimmer h-3 w-24 rounded-full"></div>
                    <div class="sk-shimmer h-11 w-full rounded-xl"></div>
                </div>
            </div>
        </div>

        <div class="fin-card p-6 space-y-4">
            <div class="sk-shimmer h-4 w-40 rounded-lg"></div>
            <div class="sk-shimmer h-20 w-full rounded-2xl"></div>
        </div>
    </div>
</div>
