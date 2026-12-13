@props([
    'label',
    'value',
    'unit' => null,
    'accent' => 'red',
])

<x-volt.card :accent="$accent" {{ $attributes->merge(['class' => 'flex flex-col justify-between gap-3 hover:bg-surface-container']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="font-display text-xs font-semibold uppercase tracking-widest text-outline">{{ $label }}</span>
        @isset($badge)
            {{ $badge }}
        @endisset
    </div>

    <div class="flex items-baseline gap-2 flex-wrap">
        <span class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-on-surface leading-none">{{ $value }}</span>
        @if ($unit)
            <span class="font-display text-base sm:text-lg font-semibold uppercase text-outline leading-none">{{ $unit }}</span>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="pt-1">
            {{ $slot }}
        </div>
    @endif
</x-volt.card>
