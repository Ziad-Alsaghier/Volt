<x-filament-panels::page>
    @php
        $currency = config('volt.currency_symbol', 'ر.س');
        $periods = [
            'today' => __('dashboard.filters.today'),
            '7d' => __('dashboard.filters.7d'),
            '30d' => __('dashboard.filters.30d'),
            'month' => __('dashboard.filters.month'),
            'year' => __('dashboard.filters.year'),
        ];
        $canSwitchBranch = auth()->user()?->hasAnyRole(['Super Admin', 'Owner']) ?? false;
    @endphp

    <div
        x-data="{
            animateNum(el, target, decimals = 0) {
                const startVal = 0;
                const duration = 1850;
                const startTime = performance.now();
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduce) {
                    el.textContent = Number(target).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                    return;
                }
                const step = (now) => {
                    const progress = Math.min(1, (now - startTime) / duration);
                    const eased = 1 - Math.pow(1 - progress, 4);
                    const current = startVal + (target - startVal) * eased;
                    el.textContent = current.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                    if (progress < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            },
            trackSpotlight(e) {
                const rect = e.currentTarget.getBoundingClientRect();
                e.currentTarget.style.setProperty('--spot-x', (e.clientX - rect.left) + 'px');
                e.currentTarget.style.setProperty('--spot-y', (e.clientY - rect.top) + 'px');
            },
            revealOnScroll(el) {
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduce || !('IntersectionObserver' in window)) {
                    el.classList.add('is-revealed');
                    return;
                }
                const obs = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            el.classList.add('is-revealed');
                            obs.unobserve(el);
                        }
                    });
                }, { threshold: 0.12 });
                obs.observe(el);
            }
        }"
        class="relative flex flex-col gap-5 sm:gap-6 overflow-hidden volt-fade-in"
    >
        {{-- Subtle Obsidian Ambient Glow --}}
        <div class="pointer-events-none absolute -top-24 end-1/4 h-72 w-72 rounded-full bg-[#E01B1B]/10 blur-3xl" aria-hidden="true"></div>

        {{-- EXECUTIVE COMMAND HEADER + LIVE PERIOD & BRANCH FILTERS --}}
        <div class="relative flex flex-col xl:flex-row items-start xl:items-end justify-between gap-4">
            <div class="flex flex-col min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-block h-2 w-2 rounded-full bg-[#E01B1B] animate-pulse" aria-hidden="true"></span>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B]">
                        OPS CENTER // COCKPIT ALPHA-1
                    </span>
                    <span class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-[#AE8883]">
                        | {{ __('dashboard.live_telemetry') }}
                    </span>
                </div>
                <h1 class="volt-display text-2xl sm:text-4xl font-extrabold tracking-tight text-zinc-900 dark:text-white flex flex-wrap items-baseline gap-2">
                    <span>{{ __('dashboard.command_title') }}</span>
                    <span class="text-base sm:text-xl font-semibold text-zinc-500 dark:text-[#AE8883]">{{ $branchName }}</span>
                </h1>
            </div>

            {{-- Compact Filter Toolbar + Quick Check-In CTA --}}
            <div class="w-full xl:w-auto flex flex-wrap items-center gap-2">
                {{-- Period Switcher Pill --}}
                <div class="flex flex-nowrap overflow-x-auto items-center gap-1 rounded-xl bg-white dark:bg-[#141418]/90 border border-zinc-200 dark:border-white/10 p-1 max-w-full">
                    @foreach ($periods as $key => $label)
                        <button
                            type="button"
                            wire:click="setPeriod('{{ $key }}')"
                            class="shrink-0 min-h-9 px-2.5 sm:px-3 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wider transition-all cursor-pointer {{ $period === $key ? 'bg-[#E01B1B] text-white shadow-[0_4px_14px_-2px_rgba(224,27,27,0.6)]' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-white/5' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                {{-- Branch Selector (Owner / Super Admin) --}}
                @if ($canSwitchBranch && $branches->count() > 1)
                    <select
                        wire:model.live="branchId"
                        aria-label="{{ __('dashboard.filters.branch') }}"
                        class="min-h-11 rounded-xl bg-white dark:bg-[#141418]/90 border border-zinc-200 dark:border-white/10 px-3 py-1.5 text-xs font-bold text-zinc-900 dark:text-white focus:border-[#E01B1B] focus:outline-none"
                    >
                        <option value="">{{ __('dashboard.filters.all_branches') }}</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}">
                                {{ $b->getTranslation('name', app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <a
                    href="{{ \App\Filament\Pages\FrontDesk::getUrl() }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#E01B1B] to-[#B40E0E] hover:from-[#FF3B30] hover:to-[#CF1212] text-white px-4 py-2 text-xs font-bold uppercase tracking-wider transition-all volt-glow-red shrink-0"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    <span>{{ __('checkin.front_desk') }}</span>
                </a>
            </div>
        </div>

        {{-- ROW 1: 4 FINANCIAL 21st.dev SPOTLIGHT KPI CARDS (Sales, Expenses, Net Profit, Outstanding) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="fin-kpis-{{ $period }}-{{ $branchId }}">
            {{-- 1. Gross Sales --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-ambient-sheen volt-card volt-card-accent-red p-4 sm:p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.gross_sales') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $salesDelta >= 0 ? 'bg-emerald-500/15 text-emerald-500 dark:text-emerald-400' : 'bg-[#E01B1B]/15 text-[#E01B1B]' }}">
                        {{ $salesDelta >= 0 ? '▲' : '▼' }} {{ abs($salesDelta) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span
                        x-init="animateNum($el, {{ $salesSar }}, 2)"
                        class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums"
                    >{{ number_format($salesSar, 2) }}</span>
                    <span class="text-xs font-bold text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                </div>
                <svg class="h-8 w-full overflow-visible" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $salesSpark }}" fill="none" stroke="#E01B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                </svg>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.sar_vat_included') }}</span>
                    <strong class="text-zinc-900 dark:text-white">ARPU: {{ number_format($arpuSar, 0) }}</strong>
                </div>
            </div>

            {{-- 2. Total Expenses --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-4 sm:p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.total_expenses') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $expensesDelta <= 0 ? 'bg-emerald-500/15 text-emerald-500 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-500 dark:text-amber-400' }}">
                        {{ $expensesDelta >= 0 ? '▲' : '▼' }} {{ abs($expensesDelta) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span
                        x-init="animateNum($el, {{ $expensesSar }}, 2)"
                        class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums"
                    >{{ number_format($expensesSar, 2) }}</span>
                    <span class="text-xs font-bold text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                </div>
                <svg class="h-8 w-full overflow-visible" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $expensesSpark }}" fill="none" stroke="#F59E0B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                </svg>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.operating_costs') }}</span>
                    <a href="{{ \App\Filament\Resources\Expenses\ExpenseResource::getUrl() }}" class="font-bold text-amber-500 hover:underline">
                        {{ __('dashboard.actions.view_all') }}
                    </a>
                </div>
            </div>

            {{-- 3. Net Profit & Margin --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-ambient-sheen volt-card volt-card-accent-emerald p-4 sm:p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.net_profit') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $netProfitDelta >= 0 ? 'bg-emerald-500/15 text-emerald-500 dark:text-emerald-400' : 'bg-[#E01B1B]/15 text-[#E01B1B]' }}">
                        {{ $netProfitDelta >= 0 ? '▲' : '▼' }} {{ abs($netProfitDelta) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span
                        x-init="animateNum($el, {{ $netProfitSar }}, 2)"
                        class="volt-display text-3xl sm:text-4xl font-extrabold {{ $netProfitSar >= 0 ? 'text-emerald-500 dark:text-emerald-400' : 'text-[#E01B1B]' }} tabular-nums"
                    >{{ number_format($netProfitSar, 2) }}</span>
                    <span class="text-xs font-bold text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                </div>
                <svg class="h-8 w-full overflow-visible" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $profitSpark }}" fill="none" stroke="#22C55E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                </svg>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.profit_margin') }}</span>
                    <strong class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-emerald-500 dark:text-emerald-400">{{ $profitMarginPct }}%</strong>
                </div>
            </div>

            {{-- 4. Outstanding Balances --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-4 sm:p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.outstanding_balance') }}
                    </span>
                    <span class="rounded-full bg-[#00A6E0]/15 px-2 py-0.5 text-[10px] font-bold uppercase text-[#00A6E0]">
                        {{ __('dashboard.stats.receivables') }}
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span
                        x-init="animateNum($el, {{ $outstandingSar }}, 2)"
                        class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums"
                    >{{ number_format($outstandingSar, 2) }}</span>
                    <span class="text-xs font-bold text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                </div>
                <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                    @php $collectionPct = ($salesSar + $outstandingSar) > 0 ? round(($salesSar / ($salesSar + $outstandingSar)) * 100) : 100; @endphp
                    <div class="h-full rounded-full bg-gradient-to-r from-[#00A6E0] to-emerald-400 volt-progress-fill" style="width: {{ $collectionPct }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.collection_rate') }}</span>
                    <strong class="text-zinc-900 dark:text-white">{{ $collectionPct }}%</strong>
                </div>
            </div>
        </div>

        {{-- ROW 2: 4 OPERATIONS 21st.dev SPOTLIGHT KPI CARDS (Occupancy, Active Roster, Visits, Queue/Freezes/Invites) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="ops-kpis-{{ $period }}-{{ $branchId }}">
            {{-- 1. Live Occupancy --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-4 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.currently_inside') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/40 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-500 dark:text-emerald-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        LIVE
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span x-init="animateNum($el, {{ $occupancy['current'] }}, 0)" class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums">{{ $occupancy['current'] }}</span>
                    <span class="volt-display text-lg font-semibold text-zinc-500 dark:text-[#AE8883]">/ {{ $occupancy['capacity'] }}</span>
                </div>
                <div class="grid gap-1 h-2 w-full rounded-full bg-zinc-200 dark:bg-[#0E0E10] p-0.5 overflow-hidden" style="grid-template-columns: repeat(15, minmax(0, 1fr));">
                    @for ($i = 0; $i < 15; $i++)
                        <div class="h-full rounded-xs {{ $i < $filledSegments ? 'bg-[#00A6E0]' : 'bg-zinc-300 dark:bg-[#353437]' }}"></div>
                    @endfor
                </div>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.capacity_load') }}: <strong class="text-zinc-900 dark:text-white">{{ $occupancy['percent'] }}%</strong></span>
                    <span class="font-mono text-[#00A6E0] font-semibold">LIVE SYNC</span>
                </div>
            </div>

            {{-- 2. Active Roster & New Members --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-emerald p-4 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.active_members') }}
                    </span>
                    <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-bold text-emerald-500 dark:text-emerald-400">
                        +{{ $newMembers }} {{ __('dashboard.stats.new_badge') }}
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span x-init="animateNum($el, {{ $activeMembers }}, 0)" class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums">{{ number_format($activeMembers) }}</span>
                    <span class="text-xs font-bold text-emerald-500 dark:text-emerald-400">{{ $retentionPct }}%</span>
                </div>
                <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-[#0E0E10] overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-400 volt-progress-fill" style="width: {{ min(100, $retentionPct) }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.retention_rate') }}</span>
                    <strong class="text-zinc-900 dark:text-white">{{ $retentionPct }}%</strong>
                </div>
            </div>

            {{-- 3. Total Visits / Check-Ins --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-4 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('dashboard.stats.total_visits') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $visitsDelta >= 0 ? 'bg-emerald-500/15 text-emerald-500 dark:text-emerald-400' : 'bg-[#E01B1B]/15 text-[#E01B1B]' }}">
                        {{ $visitsDelta >= 0 ? '▲' : '▼' }} {{ abs($visitsDelta) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span x-init="animateNum($el, {{ $visitsCount }}, 0)" class="volt-display text-3xl sm:text-4xl font-extrabold text-zinc-900 dark:text-white tabular-nums">{{ number_format($visitsCount) }}</span>
                    <span class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.checkins_unit') }}</span>
                </div>
                <svg class="h-7 w-full overflow-visible" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $visitsSpark }}" fill="none" stroke="#00A6E0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                </svg>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.denied_attempts') }}</span>
                    <strong class="text-amber-500">{{ $deniedCount }}</strong>
                </div>
            </div>

            {{-- 4. Desk Attention, Freezes & Guest Invitations --}}
            <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-4 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B]">
                        {{ __('dashboard.stats.desk_attention') }}
                    </span>
                    <span class="font-mono text-[10px] font-bold text-[#00A6E0]">
                        {{ __('invitations.plural') }}: {{ $invitationsCount }}
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-zinc-100 dark:bg-[#0E0E10] border border-zinc-200 dark:border-white/10 p-2">
                        <div class="volt-display text-2xl font-extrabold text-amber-500 dark:text-amber-400">{{ $expiringCount }}</div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.expiring_short') }}</div>
                    </div>
                    <div class="rounded-lg bg-zinc-100 dark:bg-[#0E0E10] border border-zinc-200 dark:border-white/10 p-2">
                        <div class="volt-display text-2xl font-extrabold text-[#E01B1B]">{{ $expiredCount }}</div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.expired_short') }}</div>
                    </div>
                    <div class="rounded-lg bg-zinc-100 dark:bg-[#0E0E10] border border-zinc-200 dark:border-white/10 p-2">
                        <div class="volt-display text-2xl font-extrabold text-[#00A6E0]">{{ $activeFreezes + $pendingFreezes }}</div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.freeze_short') }}</div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ __('dashboard.stats.total_queue') }}: <strong class="text-zinc-900 dark:text-white">{{ $totalQueue }}</strong></span>
                    <a href="{{ \App\Filament\Resources\Freezes\FreezeResource::getUrl() }}" class="font-bold uppercase text-[#E01B1B] hover:underline">
                        {{ __('dashboard.actions.manage_all') }}
                    </a>
                </div>
            </div>
        </div>

        {{-- ROW 3: 8-Col Sales vs Expenses Interactive Trajectory + 4-Col Payment Methods Breakdown --}}
        <div x-init="revealOnScroll($el)" class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 volt-reveal" wire:key="fin-charts-{{ $period }}-{{ $branchId }}">
            <div
                x-data="{ activeIdx: null }"
                class="lg:col-span-8 volt-glass p-4 sm:p-5 flex flex-col justify-between gap-4"
            >
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('dashboard.charts.sales_vs_expenses') }}
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-[#AE8883]">
                            {{ __('dashboard.charts.sales_vs_expenses_sub') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-bold uppercase text-zinc-500 dark:text-[#AE8883]">
                        <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-xs bg-[#E01B1B]"></span> {{ __('dashboard.stats.gross_sales') }}</span>
                        <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-xs bg-amber-400"></span> {{ __('dashboard.stats.total_expenses') }}</span>
                    </div>
                </div>

                {{-- Interactive Dual-Bar Trajectory --}}
                <div class="grid grid-cols-7 gap-2 sm:gap-3 items-end h-48 sm:h-56 pt-6">
                    @foreach ($financialSeries as $idx => $point)
                        <div
                            @mouseenter="activeIdx = {{ $idx }}"
                            @mouseleave="activeIdx = null"
                            class="relative flex flex-col items-center justify-end h-full group cursor-pointer"
                        >
                            {{-- Floating Hover Tooltip --}}
                            <div
                                x-show="activeIdx === {{ $idx }}"
                                x-transition.opacity.duration.150ms
                                x-cloak
                                class="pointer-events-none absolute -top-4 z-20 w-36 rounded-xl bg-[#0B0B0E]/95 border border-white/15 p-2.5 text-[11px] text-white shadow-2xl backdrop-blur-md"
                            >
                                <div class="font-mono font-bold text-[#7BD0FF] mb-1">{{ $point['label'] }}</div>
                                <div class="flex justify-between">
                                    <span class="text-zinc-400">{{ __('dashboard.stats.sales_short') }}:</span>
                                    <strong class="text-emerald-400">{{ number_format($point['sales'], 0) }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-zinc-400">{{ __('dashboard.stats.expenses_short') }}:</span>
                                    <strong class="text-amber-400">{{ number_format($point['expenses'], 0) }}</strong>
                                </div>
                                <div class="flex justify-between border-t border-white/10 mt-1 pt-1">
                                    <span class="text-zinc-300">{{ __('dashboard.stats.profit_short') }}:</span>
                                    <strong class="{{ $point['profit'] >= 0 ? 'text-white' : 'text-[#E01B1B]' }}">{{ number_format($point['profit'], 0) }}</strong>
                                </div>
                            </div>

                            <div class="w-full flex items-end justify-center gap-1 sm:gap-1.5 h-full">
                                <div
                                    class="w-2.5 sm:w-4 rounded-t-md bg-gradient-to-t from-[#991111] to-[#FF3B30] transition-all duration-500 group-hover:brightness-125 volt-bar-grow"
                                    style="height: {{ $point['salesPct'] }}%; --bar-idx: {{ $idx }};"
                                ></div>
                                <div
                                    class="w-2.5 sm:w-4 rounded-t-md bg-gradient-to-t from-amber-600/80 to-amber-400 transition-all duration-500 group-hover:brightness-125 volt-bar-grow"
                                    style="height: {{ $point['expensesPct'] }}%; --bar-idx: {{ $idx + 1 }};"
                                ></div>
                            </div>
                            <span class="mt-2 text-[10px] font-mono text-zinc-500 dark:text-[#AE8883] truncate max-w-full">
                                {{ $point['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Payment Methods Breakdown --}}
            <div class="lg:col-span-4 volt-glass p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="flex items-center justify-between">
                    <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                        {{ __('dashboard.charts.payment_methods') }}
                    </h2>
                    <span class="rounded-full bg-zinc-100 dark:bg-white/5 px-2.5 py-0.5 text-[11px] font-bold text-zinc-500 dark:text-[#AE8883]">
                        {{ $currency }}
                    </span>
                </div>

                <div class="flex flex-col gap-3.5 my-auto">
                    @forelse ($paymentMethods as $pm)
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $pm['color'] }}"></span>
                                    <span class="font-bold text-zinc-900 dark:text-white truncate">{{ $pm['label'] }}</span>
                                    <span class="text-[10px] font-mono text-zinc-500">({{ $pm['count'] }})</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0 font-mono">
                                    <span class="font-bold text-zinc-900 dark:text-white">{{ number_format($pm['amount'], 0) }}</span>
                                    <span class="text-[11px] text-zinc-500 dark:text-[#AE8883]">{{ $pm['pct'] }}%</span>
                                </div>
                            </div>
                            <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full volt-progress-fill" style="width: {{ max(4, $pm['pct']) }}%; background-color: {{ $pm['color'] }}"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500 dark:text-[#AE8883] text-center py-8">{{ __('dashboard.empty_period') }}</p>
                    @endforelse
                </div>

                <div class="flex items-center justify-between border-t border-zinc-200 dark:border-white/10 pt-3 text-xs">
                    <span class="text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.gross_sales') }}</span>
                    <strong class="volt-display text-lg font-extrabold text-zinc-900 dark:text-white">{{ number_format($salesSar, 2) }} {{ $currency }}</strong>
                </div>
            </div>
        </div>

        {{-- ROW 4: 8-Col Turnstile Velocity Chart + 4-Col Tier Distribution Donut --}}
        <div x-init="revealOnScroll($el)" class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 volt-reveal">
            <div x-data="{ hoverHour: null }" class="lg:col-span-8 volt-glass p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('dashboard.charts.turnstile_velocity') }}
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-[#AE8883]">
                            {{ __('dashboard.charts.turnstile_velocity_sub') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-bold uppercase text-zinc-500 dark:text-[#AE8883]">
                        <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-3 bg-[#E01B1B]"></span> {{ __('dashboard.stats.checkins_unit') }}</span>
                        <span class="flex items-center gap-1.5"><span class="inline-block h-0.5 w-3 bg-amber-400"></span> 80%</span>
                    </div>
                </div>

                <div class="relative h-44 sm:h-52 w-full flex items-end">
                    <div class="pointer-events-none absolute inset-x-0 top-[20%] z-10 flex justify-end border-b border-dashed border-amber-400/50 pe-2">
                        <span class="text-[10px] font-bold tracking-wider text-amber-500 dark:text-amber-400">MAX THRESHOLD (80%)</span>
                    </div>
                    <svg class="h-full w-full overflow-visible" viewBox="0 0 720 220" preserveAspectRatio="none" role="img" aria-label="24-hour turnstile velocity">
                        <line stroke="#2A2A2E" stroke-width="0.75" x1="0" x2="720" y1="50" y2="50" />
                        <line stroke="#2A2A2E" stroke-width="0.75" x1="0" x2="720" y1="110" y2="110" />
                        <line stroke="#2A2A2E" stroke-width="0.75" x1="0" x2="720" y1="170" y2="170" />
                        @foreach ($hourlyBars as $bar)
                            <rect
                                x="{{ 8 + ($bar['hour'] * 30) }}"
                                y="{{ 220 - $bar['height'] }}"
                                width="18"
                                height="{{ $bar['height'] }}"
                                rx="3"
                                fill="{{ $bar['color'] }}"
                                class="transition-opacity duration-200 hover:opacity-80 cursor-pointer"
                            >
                                <title>{{ $bar['label'] }} — {{ $bar['count'] }} {{ __('dashboard.stats.checkins_unit') }}</title>
                            </rect>
                        @endforeach
                    </svg>
                </div>

                <div class="flex justify-between border-t border-zinc-200 dark:border-white/10 pt-2 text-[10px] sm:text-[11px] font-mono text-zinc-500 dark:text-[#AE8883]">
                    <span>00:00</span>
                    <span class="text-[#E01B1B] font-bold">06:00<span class="hidden sm:inline"> (Rush)</span></span>
                    <span>12:00</span>
                    <span class="text-[#E01B1B] font-extrabold">18:00<span class="hidden sm:inline"> (Peak)</span></span>
                    <span>23:00</span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 border-t border-zinc-200 dark:border-white/10 pt-3">
                    <div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.ingress_24h') }}</div>
                        <div class="volt-display text-lg font-bold text-zinc-900 dark:text-white">{{ $totalIngress24h }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.busiest_hour') }}</div>
                        <div class="volt-display text-lg font-bold text-[#E01B1B]">{{ $busiestHourLabel }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.denied_attempts') }}</div>
                        <div class="volt-display text-lg font-bold text-amber-500">{{ $deniedCount24h }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('dashboard.stats.gate_status') }}</div>
                        <div class="volt-display text-lg font-bold text-emerald-500 dark:text-emerald-400">Nominal</div>
                    </div>
                </div>
            </div>

            {{-- Tier Distribution Donut --}}
            <div class="lg:col-span-4 volt-glass p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="flex items-center justify-between">
                    <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                        {{ __('dashboard.charts.tier_distribution') }}
                    </h2>
                    <span class="rounded-full bg-zinc-100 dark:bg-white/5 px-2.5 py-0.5 text-[11px] font-bold uppercase text-zinc-500 dark:text-[#AE8883]">
                        {{ $totalSubs }} {{ __('dashboard.stats.subs_unit') }}
                    </span>
                </div>

                <div class="relative flex items-center justify-center my-1">
                    <svg class="h-44 w-44 -rotate-90" viewBox="0 0 120 120" role="img" aria-label="Tier distribution chart">
                        <circle cx="60" cy="60" r="46" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="14" />
                        @foreach ($tiers as $tier)
                            <circle
                                cx="60" cy="60" r="46" fill="none"
                                stroke="{{ $tier['color'] }}"
                                stroke-width="14"
                                stroke-dasharray="{{ $tier['dash'] }} 289"
                                stroke-dashoffset="{{ $tier['offset'] }}"
                                class="volt-donut-arc"
                            />
                        @endforeach
                    </svg>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="volt-display text-4xl font-extrabold text-zinc-900 dark:text-white leading-none">{{ $topTierPct }}%</span>
                        <span class="text-[10px] uppercase tracking-widest text-zinc-500 dark:text-[#AE8883] mt-1 px-4 truncate max-w-[115px]">{{ $topTierName }}</span>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    @foreach ($tiers as $tier)
                        <div class="flex items-center justify-between rounded-lg bg-zinc-100 dark:bg-white/5 px-2.5 py-1.5 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $tier['color'] }}"></span>
                                <span class="font-semibold text-zinc-900 dark:text-white truncate">{{ $tier['name'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-zinc-500 dark:text-[#AE8883]">{{ $tier['count'] }}</span>
                                <span class="font-bold text-zinc-900 dark:text-white">{{ $tier['pct'] }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between border-t border-zinc-200 dark:border-white/10 pt-3">
                    <span class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-[#AE8883]">ARPU</span>
                    <span class="volt-display text-xl font-extrabold text-zinc-900 dark:text-white">{{ number_format($arpuSar, 2) }} {{ $currency }}</span>
                </div>
            </div>
        </div>

        {{-- ROW 5: 6-Col Recent Transactions + 6-Col Urgent Front Desk Dispatch --}}
        <div x-init="revealOnScroll($el)" class="grid grid-cols-1 xl:grid-cols-12 gap-4 sm:gap-5 volt-reveal">
            {{-- Recent Paid Transactions --}}
            <div class="xl:col-span-6 volt-glass p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('dashboard.tables.recent_payments') }}
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-[#AE8883]">
                            {{ __('dashboard.tables.recent_payments_sub') }}
                        </p>
                    </div>
                    <a href="{{ \App\Filament\Resources\Payments\PaymentResource::getUrl() }}" class="text-xs font-bold uppercase text-[#E01B1B] hover:underline">
                        {{ __('payments.plural') }} →
                    </a>
                </div>

                <div class="w-full overflow-x-auto -mx-1 px-1">
                    <table class="w-full min-w-[440px] text-start border-collapse">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-zinc-500 dark:text-[#AE8883]">
                                <th class="py-2 pe-3 text-start">{{ __('members.singular') }}</th>
                                <th class="py-2 px-3 text-start">{{ __('payments.fields.method') }}</th>
                                <th class="py-2 ps-3 text-end">{{ __('payments.fields.amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-white/5 text-xs">
                            @forelse ($recentPayments as $payment)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2.5 pe-3">
                                        <div class="font-bold text-zinc-900 dark:text-white">
                                            {{ $payment->member?->getTranslation('name', app()->getLocale()) ?? '—' }}
                                        </div>
                                        <div class="font-mono text-[11px] text-zinc-500 dark:text-[#AE8883]">
                                            {{ $payment->receipt_no }} · {{ $payment->paid_at?->format('Y-m-d') }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-2.5 py-0.5 text-[11px] font-bold text-zinc-700 dark:text-zinc-200">
                                            {{ $payment->method?->getLabel() ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 ps-3 text-end font-mono font-extrabold text-emerald-500 dark:text-emerald-400">
                                        +{{ number_format($payment->amount_halalas / 100, 2) }} {{ $currency }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-zinc-500">—</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Urgent Front Desk Dispatch Table --}}
            <div class="xl:col-span-6 volt-glass p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="volt-display text-lg sm:text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('dashboard.tables.urgent_dispatch') }}
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-[#AE8883]">
                            {{ __('dashboard.tables.urgent_dispatch_sub') }}
                        </p>
                    </div>
                    <a href="{{ \App\Filament\Resources\Members\MemberResource::getUrl() }}" class="text-xs font-bold uppercase text-[#E01B1B] hover:underline">
                        {{ __('members.plural') }} →
                    </a>
                </div>

                <div class="w-full overflow-x-auto -mx-1 px-1">
                    <table class="w-full min-w-[460px] text-start border-collapse">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-zinc-500 dark:text-[#AE8883]">
                                <th class="py-2 pe-3 text-start">{{ __('members.singular') }}</th>
                                <th class="py-2 px-3 text-start">{{ __('members.fields.status') }}</th>
                                <th class="py-2 ps-3 text-end">{{ __('dashboard.tables.action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-white/5 text-xs">
                            @forelse ($urgentMembers as $member)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2.5 pe-3">
                                        <div class="font-bold text-zinc-900 dark:text-white">{{ $member->getTranslation('name', app()->getLocale()) }}</div>
                                        <div class="font-mono text-[11px] text-zinc-500 dark:text-[#AE8883]">
                                            {{ $member->member_code }} · {{ $member->latestSubscription?->plan?->getTranslation('name', app()->getLocale()) ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase border {{ $member->status->value === 'frozen' ? 'border-[#00A6E0]/50 bg-[#00A6E0]/15 text-[#00A6E0]' : ($member->status->value === 'expiring_soon' ? 'border-amber-500/50 bg-amber-500/15 text-amber-500' : 'border-[#E01B1B]/50 bg-[#E01B1B]/15 text-[#E01B1B]') }}">
                                            {{ $member->status->getLabel() }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 ps-3 text-end">
                                        <a
                                            href="{{ \App\Filament\Resources\Members\MemberResource::getUrl('view', ['record' => $member]) }}"
                                            class="inline-flex items-center rounded-lg bg-zinc-900 dark:bg-white/10 hover:bg-[#E01B1B] text-white px-2.5 py-1 text-[11px] font-bold uppercase transition-colors"
                                        >
                                            {{ __('dashboard.actions.review') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-zinc-500">—</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
