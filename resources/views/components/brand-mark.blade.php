@props(['size' => 'md', 'variant' => 'cobalt'])

@php
    $sizes = [
        'sm' => 'w-8 h-8 rounded-[10px]',
        'md' => 'w-10 h-10 rounded-xl',
        'lg' => 'w-12 h-12 rounded-2xl',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];

    $styleClass = match($variant) {
        'light' => 'bg-white/95 text-cobalt-600 shadow-sm',
        'dark' => 'bg-slate-900 text-white shadow-sm',
        default => 'bg-gradient-to-br from-cobalt-500 to-cobalt-700 text-white shadow-md shadow-cobalt-600/25',
    };
@endphp

<div {{ $attributes->merge(['class' => "$sizeClass $styleClass inline-flex items-center justify-center shrink-0"]) }}>
    <svg viewBox="0 0 28 28" fill="none" class="w-[64%] h-[64%]" aria-hidden="true">
        <circle cx="10.75" cy="14" r="6" stroke="currentColor" stroke-width="2.2" />
        <circle cx="17.25" cy="14" r="6" stroke="currentColor" stroke-width="2.2" stroke-opacity="0.58" />
        <circle cx="14" cy="14" r="1.6" fill="currentColor" />
    </svg>
</div>
