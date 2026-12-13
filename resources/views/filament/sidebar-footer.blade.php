@php
    $branchCode = auth()->user()?->branch?->code ?? 'RYD-01';
@endphp
<div class="p-3 border-t border-zinc-200 dark:border-[#E01B1B]/20 bg-zinc-50 dark:bg-[#0E0E10]">
    <div class="flex items-center justify-between bg-white dark:bg-[#1B1B1D] border border-zinc-200 dark:border-[#2A2A2E] px-3 py-2">
        <div class="flex flex-col leading-tight">
            <span class="text-[10px] font-semibold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                Terminal ID
            </span>
            <span class="volt-display text-base font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                {{ $branchCode }}
            </span>
        </div>
        <span class="h-2.5 w-2.5 bg-[#E01B1B] volt-glow-red" aria-label="Online"></span>
    </div>
</div>
