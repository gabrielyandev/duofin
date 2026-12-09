@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-[11px] font-bold uppercase tracking-[0.07em] text-slate-500']) }}>
    {{ $value ?? $slot }}
</label>
