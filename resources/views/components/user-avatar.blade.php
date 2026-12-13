@props([
    'user' => null,
    'avatarUrl' => null,
    'initials' => '?',
    'name' => '',
    'size' => 'md',
    'tone' => 'dark',
])

@php
    $resolvedUrl = $avatarUrl ?? $user?->avatar_url;
    $resolvedInitials = $user?->initials ?? $initials;
    $resolvedName = $user?->name ?? $name;

    $sizeClasses = match ($size) {
        'xs' => 'w-6 h-6 text-[10px]',
        'sm' => 'w-7 h-7 text-[10px]',
        'md' => 'w-8 h-8 text-[11px]',
        'lg' => 'w-10 h-10 text-xs',
        'xl' => 'w-12 h-12 text-sm',
        '2xl' => 'w-16 h-16 text-lg',
        default => 'w-8 h-8 text-[11px]',
    };

    $toneClasses = match ($tone) {
        'cobalt' => 'bg-cobalt-600 text-white',
        'teal' => 'bg-teal-600 text-white',
        'light' => 'bg-white text-cobalt-700',
        default => 'bg-slate-900 text-white',
    };
@endphp

<span {{ $attributes->merge(['class' => "{$sizeClasses} {$toneClasses} rounded-full font-extrabold inline-flex items-center justify-center overflow-hidden shrink-0 select-none"]) }}>
    @if ($resolvedUrl)
        <img
            src="{{ $resolvedUrl }}"
            alt="{{ $resolvedName }}"
            class="w-full h-full object-cover"
            loading="lazy"
        />
    @else
        {{ $resolvedInitials }}
    @endif
</span>
