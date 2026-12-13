@props(['icon' => 'tag', 'class' => 'w-4 h-4'])

@php
    $allowed = [
        'home',
        'shopping-cart',
        'activity',
        'car',
        'film',
        'tv',
        'briefcase',
        'trending-up',
        'utensils',
        'heart',
        'graduation-cap',
        'plane',
        'smartphone',
        'gift',
        'wallet',
        'credit-card',
        'zap',
        'shirt',
        'paw-print',
        'tag',
    ];

    $resolved = in_array($icon, $allowed, true) ? $icon : 'tag';
@endphp

<x-dynamic-component :component="'lucide-' . $resolved" {{ $attributes->merge(['class' => $class]) }} />
