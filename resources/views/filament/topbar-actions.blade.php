<div class="flex items-center gap-1.5 sm:gap-2 me-1 sm:me-2">
    <a
        href="{{ \App\Filament\Pages\FrontDesk::getUrl() }}"
        class="hidden sm:inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#E01B1B] hover:bg-[#FF3B30] text-white px-3 py-1.5 text-xs font-bold uppercase tracking-wider transition-colors volt-glow-red"
    >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span>{{ app()->getLocale() === 'ar' ? 'دخول سريع' : 'Action' }}</span>
    </a>

    <a
        href="{{ route('volt.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}"
        class="inline-flex min-h-9 min-w-9 items-center justify-center gap-1 rounded-lg bg-zinc-100 dark:bg-[#1B1B1D] border border-zinc-200 dark:border-[#2A2A2E] hover:border-[#00A6E0] px-2.5 py-1.5 text-xs font-bold uppercase text-zinc-900 dark:text-white transition-colors"
        aria-label="Switch Language"
    >
        <span class="text-[#00A6E0]">{{ app()->getLocale() === 'ar' ? 'EN' : 'AR' }}</span>
    </a>
</div>
