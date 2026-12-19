@php
    $cards = $cards ?? [];
@endphp

<div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($cards as $card)
        @php
            $tone = $card['tone'] ?? 'red';
            $toneClasses = match ($tone) {
                'cyan' => 'border-sky-500/25 bg-sky-500/8 text-sky-600 dark:text-sky-400',
                'emerald' => 'border-emerald-500/25 bg-emerald-500/8 text-emerald-600 dark:text-emerald-400',
                'amber' => 'border-amber-500/25 bg-amber-500/8 text-amber-600 dark:text-amber-400',
                default => 'border-red-500/25 bg-red-500/10 text-red-600 dark:text-red-400',
            };
        @endphp
        <div class="group relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white/90 p-4 shadow-sm backdrop-blur-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-red-500/35 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900/80">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-gray-500 dark:text-zinc-400">{{ $card['label'] ?? '' }}</p>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="font-mono text-2xl font-black tracking-tight text-gray-900 dark:text-white">{{ $card['value'] ?? 0 }}</span>
                        @if (! empty($card['sub']))
                            <span class="text-[11px] font-semibold text-gray-500 dark:text-zinc-400">{{ $card['sub'] }}</span>
                        @endif
                    </div>
                </div>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border {{ $toneClasses }}">
                    <x-filament::icon :icon="$card['icon'] ?? 'heroicon-o-shield-check'" class="h-5 w-5" />
                </div>
            </div>
        </div>
    @endforeach
</div>
