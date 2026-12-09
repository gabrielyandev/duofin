@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-slate-200 bg-slate-50/70 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-cobalt-600 focus:ring-2 focus:ring-cobalt-600/15 transition duration-150']) }}>
