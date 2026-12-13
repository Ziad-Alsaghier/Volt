<x-filament-panels::page>
    @php
        $isAr = app()->getLocale() === 'ar';
        $currencyLabel = $isAr ? config('volt.currency_symbol', 'ج.م') : config('volt.currency', 'EGP');
        $groups = $category === 'all'
            ? [
                'ladies' => $this->showcasePlans->where('category', 'ladies'),
                'mix' => $this->showcasePlans->where('category', 'mix'),
            ]
            : [
                $category => $this->showcasePlans,
            ];
    @endphp

    <div class="flex flex-col gap-6 volt-fade-in">
        {{-- ATHLETIC SHOWCASE HEADER & CONTROLS --}}
        <div class="volt-glass volt-card volt-card-accent-red p-4 sm:p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-[#121215] ring-1 ring-[#E01B1B]/60 shadow-[0_0_24px_-4px_rgba(224,27,27,0.7)]">
                    <picture>
                        <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                        <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                    </picture>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B]">
                        VOLT GYM // {{ __('plans.showcase.tagline') }}
                    </div>
                    <h2 class="volt-display text-2xl sm:text-3xl font-extrabold uppercase tracking-wider text-zinc-900 dark:text-white leading-tight">
                        {{ $category === 'ladies' ? __('plans.categories.ladies') : ($category === 'mix' ? __('plans.categories.mix') : __('plans.plural')) }}
                    </h2>
                </div>
            </div>

            <div class="w-full lg:w-auto flex flex-wrap items-center justify-between lg:justify-end gap-2.5">
                {{-- Category Filter Tabs --}}
                <div class="flex flex-nowrap overflow-x-auto items-center gap-1 rounded-xl bg-zinc-100 dark:bg-[#0D0D11] border border-zinc-200 dark:border-white/10 p-1">
                    @foreach (['all' => __('plans.categories.all'), 'ladies' => __('plans.categories.ladies'), 'mix' => __('plans.categories.mix')] as $catKey => $catLabel)
                        <button
                            type="button"
                            wire:click="setCategory('{{ $catKey }}')"
                            class="shrink-0 min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition-all cursor-pointer {{ $category === $catKey ? 'bg-[#E01B1B] text-white shadow-[0_4px_16px_-2px_rgba(224,27,27,0.65)]' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white' }}"
                        >
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>

                {{-- View Mode Toggle (Showcase Cards vs Filament Table) --}}
                <div class="flex items-center gap-1 rounded-xl bg-zinc-100 dark:bg-[#0D0D11] border border-zinc-200 dark:border-white/10 p-1">
                    <button
                        type="button"
                        wire:click="setViewMode('cards')"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $viewMode === 'cards' ? 'bg-zinc-900 dark:bg-white/15 text-white' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}"
                    >
                        {{ __('plans.showcase.cards_view') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setViewMode('table')"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $viewMode === 'table' ? 'bg-zinc-900 dark:bg-white/15 text-white' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}"
                    >
                        {{ __('plans.showcase.table_view') }}
                    </button>
                </div>
            </div>
        </div>

        @if ($viewMode === 'table')
            {{ $this->table }}
        @else
            @foreach ($groups as $groupKey => $plans)
                @if ($plans->isNotEmpty())
                    <section class="space-y-4">
                        {{-- Section Banner --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 dark:border-white/10 pb-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="h-3 w-1.5 rounded-full {{ $groupKey === 'ladies' ? 'bg-[#FF3B30]' : 'bg-[#00A6E0]' }}"></span>
                                <h3 class="volt-display text-2xl sm:text-3xl font-extrabold uppercase tracking-wider text-zinc-900 dark:text-white">
                                    {{ $groupKey === 'ladies' ? __('plans.categories.ladies') : __('plans.categories.mix') }}
                                </h3>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                                {{ $groupKey === 'ladies' ? __('plans.showcase.footer_ladies') : __('plans.showcase.footer_mix') }}
                            </span>
                        </div>

                        {{-- 3-Column Official VOLT GYM Poster Cards --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 items-stretch volt-stagger" wire:key="plans-{{ $groupKey }}-{{ $category }}">
                            @foreach ($plans as $plan)
                                @php
                                    $priceVal = (int) round($plan->price_halalas / 100);
                                    $wasVal = $plan->compare_at_price_halalas ? (int) round($plan->compare_at_price_halalas / 100) : null;
                                    $savePct = ($wasVal && $wasVal > $priceVal) ? (int) round((($wasVal - $priceVal) / $wasVal) * 100) : null;
                                    $badge = strtoupper((string) ($plan->badge_label ?: 'PACKAGE'));
                                    $isPopular = $plan->is_featured || $badge === 'MOST POPULAR';
                                    $isBestValue = $badge === 'BEST VALUE';
                                    $freezePolicy = is_array($plan->freeze_policy) ? $plan->freeze_policy : [];
                                    $freezeLabel = $isAr
                                        ? ($freezePolicy['label_ar'] ?? (($freezePolicy['max_total_days'] ?? 0).' يوماً'))
                                        : ($freezePolicy['label_en'] ?? (($freezePolicy['max_total_days'] ?? 0).' DAYS'));
                                    $giftText = $plan->getTranslation('gift_text', app()->getLocale(), false);
                                @endphp

                                <article
                                    class="relative flex flex-col justify-between rounded-2xl overflow-hidden transition-all duration-500 {{ $isPopular
                                        ? 'bg-gradient-to-b from-[#17090A] via-[#10090B] to-[#0B0B0F] ring-2 ring-[#FF3B30] shadow-[0_0_48px_-10px_rgba(224,27,27,0.85)] xl:-translate-y-2'
                                        : 'bg-white dark:bg-gradient-to-b dark:from-[#16161B] dark:to-[#0C0C10] border border-zinc-200 dark:border-white/12 shadow-xl hover:border-[#E01B1B]/50' }}"
                                >
                                    {{-- Top Kinetic Glow Line --}}
                                    <div class="h-1.5 w-full {{ $isPopular ? 'bg-gradient-to-r from-[#FF3B30] via-[#FFB4AA] to-[#E01B1B]' : ($isBestValue ? 'bg-gradient-to-r from-[#D97706] via-[#FDE68A] to-[#B45309]' : 'bg-gradient-to-r from-[#E01B1B]/80 to-transparent') }}"></div>

                                    <div class="p-5 sm:p-6 flex-1 flex flex-col">
                                        {{-- Top Ribbon Badge --}}
                                        <div class="flex items-center justify-between gap-2 mb-4">
                                            @if ($isPopular)
                                                <span class="inline-flex items-center gap-1.5 rounded-md bg-white px-3 py-1 text-[11px] font-black uppercase tracking-widest text-[#111115] -skew-x-6 shadow-md">
                                                    ⚡ MOST POPULAR
                                                </span>
                                            @elseif ($isBestValue)
                                                <span class="inline-flex items-center gap-1.5 rounded-md bg-gradient-to-r from-[#D97706] via-[#FCD34D] to-[#B45309] px-3 py-1 text-[11px] font-black uppercase tracking-widest text-zinc-950 -skew-x-6 shadow-md">
                                                    ★ BEST VALUE
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-md bg-[#E01B1B]/20 border border-[#E01B1B]/40 px-3 py-1 text-[11px] font-black uppercase tracking-widest text-[#FFB4AA]">
                                                    {{ $badge }}
                                                </span>
                                            @endif

                                            <span class="rounded-full bg-zinc-100 dark:bg-white/8 px-2.5 py-0.5 text-[11px] font-mono font-bold text-zinc-600 dark:text-zinc-300">
                                                {{ $plan->subscriptions_count }} {{ __('plans.showcase.subscribers') }}
                                            </span>
                                        </div>

                                        {{-- Package Title --}}
                                        <div class="text-center space-y-1">
                                            <h4 class="volt-display text-3xl sm:text-4xl font-extrabold uppercase tracking-wide {{ $isPopular ? 'text-white' : 'text-zinc-900 dark:text-white' }}">
                                                {{ $plan->getTranslation('name', app()->getLocale()) }}
                                            </h4>
                                            <div class="text-xs font-black uppercase tracking-[0.22em] text-[#FF3B30] italic">
                                                {{ $plan->category === 'ladies' ? 'LADIES' : 'MIX' }}
                                            </div>
                                        </div>

                                        {{-- Price + Crossed-Out WAS Price --}}
                                        <div class="mt-5 mb-6 text-center rounded-xl py-4 px-3 {{ $isPopular ? 'bg-black/45 border border-[#E01B1B]/30' : 'bg-zinc-50 dark:bg-black/35 border border-zinc-200 dark:border-white/8' }}">
                                            <div class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B] mb-1">
                                                {{ __('plans.showcase.price_label') }}
                                            </div>
                                            <div class="flex items-baseline justify-center gap-1.5">
                                                <span class="volt-display text-5xl sm:text-6xl font-black tracking-tight {{ $isPopular ? 'text-white' : 'text-zinc-900 dark:text-white' }} tabular-nums">
                                                    {{ number_format($priceVal) }}
                                                </span>
                                                <span class="text-sm font-extrabold uppercase text-zinc-500 dark:text-zinc-400">
                                                    {{ $currencyLabel }}
                                                </span>
                                            </div>

                                            @if ($wasVal)
                                                <div class="mt-2 flex items-center justify-center gap-2 text-sm">
                                                    <span class="text-xs font-bold uppercase text-zinc-500 dark:text-zinc-400">{{ __('plans.showcase.was_label') }}</span>
                                                    <span class="relative inline-block font-mono font-extrabold text-zinc-500 dark:text-zinc-300 px-1 after:content-[''] after:absolute after:inset-x-0 after:top-1/2 after:h-0.5 after:-rotate-6 after:bg-[#FF3B30]">
                                                        {{ number_format($wasVal) }} {{ $currencyLabel }}
                                                    </span>
                                                    @if ($savePct)
                                                        <span class="rounded-full bg-[#E01B1B]/20 border border-[#E01B1B]/40 px-2 py-0.5 text-[10px] font-black text-[#FF3B30]">
                                                            -{{ $savePct }}%
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Feature Rows (D.NUTRITION, P.T, CLASSES, INVITATION) --}}
                                        <div class="divide-y divide-zinc-200 dark:divide-white/10 text-sm flex-1">
                                            @foreach ($plan->features as $feature)
                                                <div class="py-2.5 flex items-center justify-between gap-3">
                                                    <span class="font-bold uppercase tracking-wide {{ $isPopular ? 'text-zinc-200' : 'text-zinc-700 dark:text-zinc-200' }}">
                                                        {{ $feature->getTranslation('name', app()->getLocale()) }}
                                                    </span>
                                                    <span class="volt-display text-2xl font-black text-[#FF3B30] tabular-nums">
                                                        {{ $feature->pivot?->limit_value ?? '✓' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- FREEZING Strip (Snowflake + Duration) --}}
                                        <div class="mt-5 rounded-xl bg-[#00A6E0]/10 dark:bg-[#E01B1B]/10 border border-[#00A6E0]/30 dark:border-[#E01B1B]/30 px-4 py-3 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.5">
                                                <svg class="h-6 w-6 text-[#FF3B30] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m0-18l-2.5 2.5M12 3l2.5 2.5M12 21l-2.5-2.5M12 21l2.5-2.5M3 12h18M3 12l2.5-2.5M3 12l2.5 2.5M21 12l-2.5-2.5M21 12l-2.5 2.5" />
                                                </svg>
                                                <span class="text-xs font-extrabold uppercase tracking-widest {{ $isPopular ? 'text-zinc-200' : 'text-zinc-700 dark:text-zinc-200' }}">
                                                    {{ __('plans.showcase.freezing_label') }}
                                                </span>
                                            </div>
                                            <span class="volt-display text-xl font-black uppercase text-[#FF3B30]">
                                                {{ $freezeLabel }}
                                            </span>
                                        </div>

                                        {{-- GIFT Strip (1-Year Packages) --}}
                                        @if (filled($giftText))
                                            <div class="mt-3 rounded-xl bg-amber-500/12 border border-amber-500/40 px-4 py-3 flex items-center gap-3">
                                                <svg class="h-7 w-7 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 109.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1114.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                                </svg>
                                                <div class="min-w-0">
                                                    <div class="text-[10px] font-black uppercase tracking-widest text-amber-400">
                                                        {{ __('plans.showcase.gift_label') }}
                                                    </div>
                                                    <div class="text-xs font-extrabold uppercase text-amber-300 leading-snug">
                                                        {{ $giftText }}
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Card Actions --}}
                                    <div class="p-4 border-t {{ $isPopular ? 'border-white/10 bg-black/40' : 'border-zinc-200 dark:border-white/10 bg-zinc-50/70 dark:bg-black/30' }} grid grid-cols-2 gap-2.5">
                                        <a
                                            href="{{ \App\Filament\Resources\Plans\PlanResource::getUrl('edit', ['record' => $plan]) }}"
                                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-zinc-300 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-zinc-100 dark:hover:bg-white/12 px-3 py-2 text-xs font-bold text-zinc-800 dark:text-white transition-colors"
                                        >
                                            {{ __('plans.showcase.edit') }}
                                        </a>
                                        <a
                                            href="{{ \App\Filament\Resources\Subscriptions\SubscriptionResource::getUrl('create', ['plan_id' => $plan->id]) }}"
                                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-gradient-to-r from-[#E01B1B] to-[#B40E0E] hover:from-[#FF3B30] hover:to-[#CF1212] px-3 py-2 text-xs font-bold text-white shadow-md transition-all"
                                        >
                                            {{ __('plans.showcase.subscribe') }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
