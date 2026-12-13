@props([
    'filled' => 0,
    'total' => 15,
    'tone' => 'ice',
    'label' => 'Progress',
])

@php
$safeTotal = max(1, (int) $total);
$safeFilled = max(0, min($safeTotal, (int) $filled));
$percent = (int) round(($safeFilled / $safeTotal) * 100);

$tones = [
    'ice' => 'bg-secondary-container',
    'red' => 'bg-primary-container',
    'emerald' => 'bg-emerald-400',
];

$fillClass = $tones[$tone] ?? $tones['ice'];
@endphp

<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuemin="0"
    aria-valuemax="{{ $safeTotal }}"
    aria-valuenow="{{ $safeFilled }}"
    aria-valuetext="{{ $percent }}%"
    {{ $attributes->merge(['class' => 'grid gap-1 h-2.5 w-full bg-surface-lowest p-0.5']) }}
    style="grid-template-columns: repeat({{ $safeTotal }}, minmax(0, 1fr));"
>
    @for ($i = 0; $i < $safeTotal; $i++)
        <div class="h-full {{ $i < $safeFilled ? $fillClass : 'bg-surface-highest' }}"></div>
    @endfor
</div>
