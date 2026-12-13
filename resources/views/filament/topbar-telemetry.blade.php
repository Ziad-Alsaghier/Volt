@php
    $branchName = auth()->user()?->branch?->getTranslation('name', app()->getLocale())
        ?? (app()->getLocale() === 'ar' ? 'الفرع الرئيسي - الرياض (العليا)' : 'Riyadh Flagship - Al Olaya');
@endphp
<div class="hidden md:flex items-center gap-2 ms-2">
    <div class="flex items-center gap-1.5 bg-zinc-100 dark:bg-[#1B1B1D] border border-zinc-200 dark:border-[#2A2A2E] px-2.5 py-1.5 text-xs font-semibold">
        <span class="h-2 w-2 bg-[#E01B1B]" aria-hidden="true"></span>
        <span class="text-zinc-900 dark:text-[#E5E1E4] truncate max-w-[200px]">{{ $branchName }}</span>
    </div>
    <div class="hidden xl:flex items-center gap-1.5 bg-zinc-100 dark:bg-[#1B1B1D] border border-zinc-200 dark:border-[#2A2A2E] px-2.5 py-1.5 text-[11px] font-semibold uppercase tracking-wider">
        <span class="h-2 w-2 rounded-full bg-[#00A6E0] animate-pulse" aria-hidden="true"></span>
        <span class="text-zinc-700 dark:text-[#E5E1E4]">
            {{ app()->getLocale() === 'ar' ? 'متصل — جميع البوابات متزامنة' : 'Online — All Syncs Current' }}
        </span>
    </div>
</div>
