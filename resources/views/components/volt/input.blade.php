@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'icon' => null,
    'error' => null,
])

@php
$inputId = $id ?? $name ?? 'volt-input-' . uniqid();
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="font-display text-xs font-semibold uppercase tracking-wider text-outline">
            {{ $label }}
        </label>
    @endif

    <div class="relative flex items-center">
        @if ($icon)
            <span class="material-symbols-outlined pointer-events-none absolute start-3 text-base text-outline" aria-hidden="true">{{ $icon }}</span>
        @endif

        <input
            id="{{ $inputId }}"
            @if ($name) name="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => 'w-full min-h-10 bg-surface-lowest border border-volt-border text-sm text-on-surface placeholder:text-outline rounded-none transition-colors focus:border-primary-container focus:outline-none focus:ring-1 focus:ring-primary-container ' . ($icon ? 'ps-10 pe-3' : 'px-3'),
            ]) }}
        />
    </div>

    @if ($error)
        <p class="text-xs font-medium text-primary-container" role="alert">{{ $error }}</p>
    @endif
</div>
