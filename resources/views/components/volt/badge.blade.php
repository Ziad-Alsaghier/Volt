@props([
    'variant' => 'neutral',
    'pulse' => false,
])

@php
$variants = [
    'active' => [
        'wrap' => 'border-emerald-500/50 bg-emerald-500/10 text-emerald-500 dark:text-emerald-400',
        'dot' => 'bg-emerald-400',
    ],
    'frozen' => [
        'wrap' => 'border-secondary-container/60 bg-secondary-container/15 text-sky-700 dark:text-secondary',
        'dot' => 'bg-secondary-container',
    ],
    'delinquent' => [
        'wrap' => 'border-primary-container/60 bg-primary-container/15 text-primary-container dark:text-primary',
        'dot' => 'bg-primary-container',
    ],
    'warning' => [
        'wrap' => 'border-amber-500/60 bg-amber-500/15 text-amber-700 dark:text-amber-400',
        'dot' => 'bg-amber-400',
    ],
    'neutral' => [
        'wrap' => 'border-volt-border bg-surface-container text-outline',
        'dot' => 'bg-outline',
    ],
];

$style = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 border px-2 py-0.5 font-display text-[11px] font-bold uppercase tracking-wider {$style['wrap']}"]) }}>
    @if ($pulse)
        <span class="h-1.5 w-1.5 {{ $style['dot'] }} animate-pulse" aria-hidden="true"></span>
    @endif
    <span>{{ $slot }}</span>
</span>
