@props([
    'accent' => 'none',
    'chamfer' => false,
    'padding' => 'md',
])

@php
$paddings = [
    'none' => '',
    'sm' => 'p-3',
    'md' => 'p-4 sm:p-5',
    'lg' => 'p-5 sm:p-6',
];

$accents = [
    'red' => 'from-primary-container to-transparent',
    'ice' => 'from-secondary-container to-transparent',
    'emerald' => 'from-emerald-400 to-transparent',
    'none' => '',
];

$padClass = $paddings[$padding] ?? $paddings['md'];
$accentClass = $accents[$accent] ?? '';
$chamferClass = $chamfer ? 'volt-chamfer' : '';
@endphp

<section {{ $attributes->merge(['class' => "relative bg-surface-low border border-volt-border overflow-hidden transition-colors {$padClass} {$chamferClass}"]) }}>
    @if ($accentClass !== '')
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r rtl:bg-gradient-to-l {{ $accentClass }}" aria-hidden="true"></div>
    @endif

    {{ $slot }}
</section>
