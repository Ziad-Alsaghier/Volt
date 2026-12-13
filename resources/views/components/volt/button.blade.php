@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
$baseClasses = 'inline-flex items-center justify-center gap-1.5 font-display font-bold uppercase tracking-wider transition-all rounded-none cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-50 disabled:pointer-events-none';

$variants = [
    'primary' => 'bg-primary-container text-on-primary-container hover:bg-primary-glow volt-glow-red',
    'secondary' => 'bg-surface-container text-on-surface border border-volt-border hover:border-primary-container hover:bg-surface-high',
    'freeze' => 'bg-transparent text-secondary border border-secondary-container hover:bg-secondary-container/15',
    'ghost' => 'bg-transparent text-on-surface-variant hover:text-on-surface hover:bg-surface-container',
];

$sizes = [
    'sm' => 'min-h-8 px-3 text-xs',
    'md' => 'min-h-10 px-4 text-sm',
    'lg' => 'min-h-11 px-5 text-base',
];

$variantClasses = $variants[$variant] ?? $variants['primary'];
$sizeClasses = $sizes[$size] ?? $sizes['md'];
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => "{$baseClasses} {$variantClasses} {$sizeClasses}"]) }}
>
    {{ $slot }}
</button>
