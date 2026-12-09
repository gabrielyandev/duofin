<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white border border-slate-200 rounded-xl font-semibold text-xs text-slate-700 tracking-wide hover:bg-slate-50 hover:border-slate-300 active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-cobalt-600 focus:ring-offset-2 disabled:opacity-25 transition ease-out duration-150']) }}>
    {{ $slot }}
</button>
