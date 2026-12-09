<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-cobalt-600 border border-transparent rounded-xl font-bold text-xs text-white tracking-wide hover:bg-cobalt-700 active:scale-[0.97] shadow-sm shadow-cobalt-600/20 focus:outline-none focus:ring-2 focus:ring-cobalt-600 focus:ring-offset-2 transition ease-out duration-150']) }}>
    {{ $slot }}
</button>
