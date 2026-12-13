<x-filament-panels::page>
    <div class="flex justify-end mb-4">
        <x-filament::button wire:click="exportCsv" color="primary" icon="heroicon-o-arrow-down-tray">
            {{ __('modules.reports.export_csv') }}
        </x-filament::button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="volt-glass volt-card volt-card-accent-red p-5">
            <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('modules.reports.total_revenue') }}</div>
            <div class="volt-display text-3xl font-extrabold mt-2 text-zinc-900 dark:text-white">{{ $this->metrics['revenue_sar'] }} {{ config('volt.currency_symbol', 'ج.م') }}</div>
        </div>
        <div class="volt-glass volt-card volt-card-accent-red p-5">
            <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('modules.reports.total_expenses') }}</div>
            <div class="volt-display text-3xl font-extrabold mt-2 text-amber-500">{{ $this->metrics['expenses_sar'] }} {{ config('volt.currency_symbol', 'ج.م') }}</div>
        </div>
        <div class="volt-glass volt-card volt-card-accent-ice p-5">
            <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('modules.reports.net_profit') }}</div>
            <div class="volt-display text-3xl font-extrabold mt-2 text-emerald-500">{{ $this->metrics['net_sar'] }} {{ config('volt.currency_symbol', 'ج.م') }}</div>
        </div>
        <div class="volt-card volt-card-accent-ice bg-white dark:bg-[#1B1B1D] border border-zinc-200 dark:border-[#2A2A2E] p-5">
            <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('modules.reports.checkins_summary') }}</div>
            <div class="volt-display text-3xl font-extrabold mt-2 text-zinc-900 dark:text-white">
                {{ $this->metrics['total_checkins'] }}
                <span class="text-sm text-[#E01B1B]">({{ $this->metrics['denied_checkins'] }} denied)</span>
            </div>
        </div>
    </div>
</x-filament-panels::page>
