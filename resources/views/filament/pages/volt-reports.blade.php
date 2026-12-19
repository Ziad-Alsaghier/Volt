<x-filament-panels::page>
    @php
        $currency = config('volt.currency_symbol', 'ج.م');
        $data = $this->reportData;
        $presets = [
            'today' => __('dashboard.filters.today'),
            '7d' => __('dashboard.filters.7d'),
            '30d' => __('dashboard.filters.30d'),
            'month' => __('dashboard.filters.month'),
            'year' => __('dashboard.filters.year'),
        ];
        $allTabs = [
            'finance' => ['label' => __('reports.tabs.finance'), 'icon' => 'heroicon-o-banknotes'],
            'members' => ['label' => __('reports.tabs.members'), 'icon' => 'heroicon-o-users'],
            'addons' => ['label' => __('reports.tabs.addons'), 'icon' => 'heroicon-o-sparkles'],
            'attendance' => ['label' => __('reports.tabs.attendance'), 'icon' => 'heroicon-o-clock'],
            'crm' => ['label' => __('reports.tabs.crm'), 'icon' => 'heroicon-o-funnel'],
        ];
        $allowedTabKeys = $this->allowedTabs;
        $tabs = array_intersect_key($allTabs, array_flip($allowedTabKeys));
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
                }, { threshold: 0.08 });
                obs.observe(el);
            }
        }"
        class="relative flex flex-col gap-5 sm:gap-6 overflow-hidden volt-fade-in volt-print-surface"
    >
        {{-- Ambient Obsidian Glow --}}
        <div class="pointer-events-none absolute -top-24 end-1/4 h-72 w-72 rounded-full bg-[#E01B1B]/10 blur-3xl volt-no-print" aria-hidden="true"></div>

        {{-- HEADER & ACTION BAR --}}
        <div class="flex flex-col gap-4 border-b border-zinc-200 dark:border-white/10 pb-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B]">
                        {{ __('reports.subtitle') }}
                    </div>
                    <h1 class="volt-display text-2xl sm:text-4xl font-extrabold tracking-tight text-zinc-900 dark:text-white mt-0.5">
                        {{ __('modules.reports.title') }}
                    </h1>
                    <p class="text-xs text-zinc-500 dark:text-[#AE8883] mt-1 font-mono">
                        {{ $startDate }} → {{ $endDate }}
                    </p>
                </div>

                {{-- Export & Print Actions --}}
                <div class="flex flex-wrap items-center gap-2.5 volt-no-print">
                    @if ($this->canPrint)
                        <x-filament::button
                            type="button"
                            color="gray"
                            outlined
                            icon="heroicon-o-printer"
                            x-on:click="window.print()"
                        >
                            {{ __('reports.actions.print_pdf') }}
                        </x-filament::button>
                    @endif
                    @if ($this->canExport)
                        <x-filament::button
                            type="button"
                            color="primary"
                            icon="heroicon-o-arrow-down-tray"
                            wire:click="exportCsv"
                            class="volt-glow-red"
                        >
                            {{ __('reports.actions.export_tab_csv') }}
                        </x-filament::button>
                    @endif
                </div>
            </div>

            {{-- Filter Toolbar (Quick Presets + Custom Dates + Branch Scope) --}}
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 volt-no-print">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($presets as $pKey => $pLabel)
                        <button
                            type="button"
                            wire:click="applyPreset('{{ $pKey }}')"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $preset === $pKey ? 'bg-[#E01B1B] text-white shadow-[0_6px_18px_-4px_rgba(224,27,27,0.55)]' : 'bg-zinc-100 dark:bg-white/5 text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-white/10 hover:bg-zinc-200 dark:hover:bg-white/10' }}"
                        >
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <input
                        type="date"
                        wire:model.live="startDate"
                        aria-label="{{ __('reports.filters.from') }}"
                        class="min-h-9 px-3 rounded-xl bg-white dark:bg-[#141418] border border-zinc-300 dark:border-white/15 text-zinc-900 dark:text-white font-mono"
                    />
                    <span class="text-zinc-400">→</span>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        aria-label="{{ __('reports.filters.to') }}"
                        class="min-h-9 px-3 rounded-xl bg-white dark:bg-[#141418] border border-zinc-300 dark:border-white/15 text-zinc-900 dark:text-white font-mono"
                    />

                    <select
                        wire:model.live="branchId"
                        aria-label="{{ __('members.fields.branch') }}"
                        class="min-h-9 px-3 rounded-xl bg-white dark:bg-[#141418] border border-zinc-300 dark:border-white/15 text-zinc-900 dark:text-white font-semibold"
                    >
                        @if ($this->canSelectAllBranches)
                            <option value="">{{ __('dashboard.filters.all_branches') }}</option>
                        @endif
                        @foreach ($this->branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->getTranslation('name', app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- 5 Analytics Module Tabs --}}
            <div class="flex flex-nowrap overflow-x-auto gap-2 pt-1 -mx-1 px-1 volt-no-print" role="tablist">
                @foreach ($tabs as $tKey => $tMeta)
                    <button
                        type="button"
                        role="tab"
                        wire:click="setTab('{{ $tKey }}')"
                        class="inline-flex items-center gap-2 shrink-0 min-h-10 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all cursor-pointer {{ $activeTab === $tKey ? 'bg-gradient-to-r from-[#E01B1B] to-[#B40E0E] text-white shadow-[0_8px_22px_-6px_rgba(224,27,27,0.55)]' : 'bg-zinc-100 dark:bg-white/5 text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-white/10 hover:bg-zinc-200 dark:hover:bg-white/10' }}"
                    >
                        <x-filament::icon :icon="$tMeta['icon']" class="h-4 w-4" />
                        <span>{{ $tMeta['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ================================================================
             TAB 1: FINANCE & PROFITS
             ================================================================ --}}
        @if ($activeTab === 'finance')
            @php $kpis = $data['kpis']; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="rep-fin-kpis-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-ambient-sheen volt-card volt-card-accent-red p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        <span>{{ __('reports.finance.revenue') }}</span>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $kpis['sales_delta'] >= 0 ? 'bg-emerald-500/15 text-emerald-500' : 'bg-[#E01B1B]/15 text-[#E01B1B]' }}">
                            {{ $kpis['sales_delta'] >= 0 ? '+' : '' }}{{ $kpis['sales_delta'] }}%
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span x-init="animateNum($el, {{ $kpis['sales'] }}, 2)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white tabular-nums">{{ number_format($kpis['sales'], 2) }}</span>
                        <span class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                    </div>
                    <svg viewBox="0 0 120 32" class="w-full h-8 overflow-visible" aria-hidden="true">
                        <path d="{{ $data['sparks']['sales'] }}" fill="none" stroke="#E01B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                    </svg>
                </div>

                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        <span>{{ __('reports.finance.expenses') }}</span>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] bg-amber-500/15 text-amber-500">
                            {{ $kpis['expenses_delta'] >= 0 ? '+' : '' }}{{ $kpis['expenses_delta'] }}%
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span x-init="animateNum($el, {{ $kpis['expenses'] }}, 2)" class="volt-display text-3xl font-extrabold text-amber-500 tabular-nums">{{ number_format($kpis['expenses'], 2) }}</span>
                        <span class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                    </div>
                    <svg viewBox="0 0 120 32" class="w-full h-8 overflow-visible" aria-hidden="true">
                        <path d="{{ $data['sparks']['expenses'] }}" fill="none" stroke="#F59E0B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                    </svg>
                </div>

                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-ambient-sheen volt-card volt-card-accent-emerald p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        <span>{{ __('reports.finance.net_profit') }}</span>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] bg-emerald-500/15 text-emerald-500">
                            {{ __('reports.finance.margin') }}: {{ $kpis['margin_pct'] }}%
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span x-init="animateNum($el, {{ $kpis['net_profit'] }}, 2)" class="volt-display text-3xl font-extrabold {{ $kpis['net_profit'] >= 0 ? 'text-emerald-500' : 'text-[#E01B1B]' }} tabular-nums">{{ number_format($kpis['net_profit'], 2) }}</span>
                        <span class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                    </div>
                    <svg viewBox="0 0 120 32" class="w-full h-8 overflow-visible" aria-hidden="true">
                        <path d="{{ $data['sparks']['profit'] }}" fill="none" stroke="#22C55E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="volt-sparkline-path" />
                    </svg>
                </div>

                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-5 flex flex-col justify-between gap-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.finance.outstanding') }}</div>
                    <div class="flex items-baseline gap-1.5">
                        <span x-init="animateNum($el, {{ $kpis['outstanding'] }}, 2)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white tabular-nums">{{ number_format($kpis['outstanding'], 2) }}</span>
                        <span class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ $currency }}</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400 pt-1 border-t border-zinc-200 dark:border-white/10">
                        <span>{{ __('reports.finance.tax') }}: <strong class="font-mono text-zinc-900 dark:text-white">{{ number_format($kpis['tax_total'], 2) }}</strong></span>
                        <span>{{ __('reports.finance.refunded') }}: <strong class="font-mono text-[#E01B1B]">{{ number_format($kpis['refunded'], 2) }}</strong></span>
                    </div>
                </div>
            </div>

            {{-- Charts Row --}}
            <div x-init="revealOnScroll($el)" class="grid grid-cols-1 lg:grid-cols-12 gap-5 volt-reveal" wire:key="rep-fin-charts-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div x-data="{ hoverIdx: null }" class="lg:col-span-8 volt-glass p-5 flex flex-col justify-between gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('reports.finance.cashflow_chart') }}
                        </h2>
                        <div class="flex items-center gap-3 text-[11px] font-bold">
                            <span class="inline-flex items-center gap-1.5 text-zinc-500 dark:text-zinc-300"><span class="h-2.5 w-2.5 rounded-xs bg-[#E01B1B]"></span>{{ __('reports.finance.revenue') }}</span>
                            <span class="inline-flex items-center gap-1.5 text-zinc-500 dark:text-zinc-300"><span class="h-2.5 w-2.5 rounded-xs bg-amber-400"></span>{{ __('reports.finance.expenses') }}</span>
                        </div>
                    </div>

                    <div class="relative flex items-end justify-between gap-2 sm:gap-4 h-56 pt-8 pb-2 border-b border-zinc-200 dark:border-white/10">
                        @foreach ($data['series'] as $idx => $point)
                            <div
                                @mouseenter="hoverIdx = {{ $idx }}"
                                @mouseleave="hoverIdx = null"
                                class="relative flex-1 flex flex-col items-center justify-end h-full group"
                            >
                                <div
                                    x-show="hoverIdx === {{ $idx }}"
                                    x-cloak
                                    class="absolute -top-2 z-20 rounded-xl bg-zinc-900 dark:bg-[#0B0B0E] border border-white/15 px-3 py-1.5 text-[10px] font-mono text-white shadow-xl whitespace-nowrap pointer-events-none"
                                >
                                    <div class="font-bold text-[#FFB4AA]">{{ $point['label'] }}</div>
                                    <div>+ {{ number_format($point['sales'], 2) }}</div>
                                    <div class="text-amber-400">- {{ number_format($point['expenses'], 2) }}</div>
                                    <div class="text-emerald-400">= {{ number_format($point['profit'], 2) }}</div>
                                </div>
                                <div class="flex items-end justify-center gap-1 h-full w-full">
                                    <div
                                        class="w-3 sm:w-5 rounded-t-md bg-gradient-to-t from-[#991111] to-[#FF3B30] transition-all duration-500 group-hover:brightness-125 volt-bar-grow"
                                        style="height: {{ $point['sales_pct'] }}%; animation-delay: {{ $idx * 70 }}ms"
                                    ></div>
                                    <div
                                        class="w-3 sm:w-5 rounded-t-md bg-gradient-to-t from-amber-600/80 to-amber-400 transition-all duration-500 group-hover:brightness-125 volt-bar-grow"
                                        style="height: {{ $point['expenses_pct'] }}%; animation-delay: {{ $idx * 70 + 60 }}ms"
                                    ></div>
                                </div>
                                <span class="text-[10px] font-mono text-zinc-500 dark:text-[#AE8883] mt-2">{{ $point['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-4 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                        {{ __('reports.finance.payment_methods') }}
                    </h2>
                    <div class="space-y-3">
                        @forelse ($data['payment_methods'] as $pm)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $pm['label'] }} <span class="text-zinc-400 font-mono">({{ $pm['count'] }})</span></span>
                                    <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ number_format($pm['amount'], 2) }} <span class="text-zinc-400">({{ $pm['pct'] }}%)</span></span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full volt-progress-fill" style="width: {{ max(4, $pm['pct']) }}%; background-color: {{ $pm['color'] }}"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">{{ __('reports.empty') }}</p>
                        @endforelse
                    </div>

                    @if ($data['expense_categories'] !== [])
                        <div class="pt-3 border-t border-zinc-200 dark:border-white/10 space-y-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-500">{{ __('reports.finance.expense_categories') }}</div>
                            @foreach ($data['expense_categories'] as $ec)
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-zinc-600 dark:text-zinc-300">{{ $ec['label'] }}</span>
                                    <span class="font-mono font-bold text-amber-500">{{ number_format($ec['amount'], 2) }} {{ $currency }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Recent Payments Table --}}
            <div x-init="revealOnScroll($el)" class="volt-glass p-5 volt-reveal overflow-x-auto">
                <h2 class="volt-display text-base font-bold uppercase tracking-wider text-zinc-900 dark:text-white mb-3">
                    {{ __('reports.finance.recent_payments') }}
                </h2>
                <table class="w-full text-xs text-start">
                    <thead class="text-[11px] uppercase text-zinc-500 dark:text-[#AE8883] border-b border-zinc-200 dark:border-white/10">
                        <tr>
                            <th class="py-2 text-start">{{ __('payments.fields.receipt_no') }}</th>
                            <th class="py-2 text-start">{{ __('members.singular') }}</th>
                            <th class="py-2 text-start">{{ __('reports.finance.source') }}</th>
                            <th class="py-2 text-start">{{ __('payments.fields.method') }}</th>
                            <th class="py-2 text-start">{{ __('payments.fields.amount') }}</th>
                            <th class="py-2 text-start">{{ __('payments.fields.paid_at') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-white/5">
                        @forelse ($data['recent_payments'] as $rp)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 font-mono font-bold text-zinc-900 dark:text-white">{{ $rp['receipt'] }}</td>
                                <td class="py-2.5 text-zinc-700 dark:text-zinc-200">{{ $rp['member'] }}</td>
                                <td class="py-2.5"><span class="px-2 py-0.5 rounded-full bg-white/10 text-[10px] font-bold">{{ $rp['source'] }}</span></td>
                                <td class="py-2.5 text-zinc-500 dark:text-zinc-300">{{ $rp['method'] }}</td>
                                <td class="py-2.5 font-mono font-bold text-emerald-500">{{ number_format($rp['amount'], 2) }} {{ $currency }}</td>
                                <td class="py-2.5 font-mono text-zinc-400">{{ $rp['date'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-zinc-500">{{ __('reports.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        {{-- ================================================================
             TAB 2: MEMBERS & SUBSCRIPTIONS
             ================================================================ --}}
        @if ($activeTab === 'members')
            @php $mk = $data['kpis']; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="rep-mem-kpis-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-emerald p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.members.active') }}</div>
                    <div x-init="animateNum($el, {{ $mk['active'] }}, 0)" class="volt-display text-3xl font-extrabold text-emerald-500 mt-2">{{ $mk['active'] }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ __('reports.members.total') }}: {{ $mk['total'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.members.expiring') }}</div>
                    <div x-init="animateNum($el, {{ $mk['expiring'] }}, 0)" class="volt-display text-3xl font-extrabold text-amber-500 mt-2">{{ $mk['expiring'] }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ __('reports.members.expired') }}: {{ $mk['expired'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.members.frozen') }}</div>
                    <div x-init="animateNum($el, {{ $mk['frozen'] }}, 0)" class="volt-display text-3xl font-extrabold text-[#00A6E0] mt-2">{{ $mk['frozen'] }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ __('reports.members.freeze_days') }}: {{ $data['freeze_stats']['total_days'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.members.retention_rate') }}</div>
                    <div class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white mt-2">{{ $mk['retention_pct'] }}%</div>
                    <div class="h-1.5 w-full rounded-full bg-zinc-200 dark:bg-white/10 mt-2 overflow-hidden">
                        <div class="h-full bg-emerald-400 volt-progress-fill" style="width: {{ min(100, $mk['retention_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-5 volt-glass p-5 flex flex-col items-center gap-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white self-start">{{ __('reports.members.status_donut') }}</h2>
                    <div class="relative h-48 w-48 flex items-center justify-center">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                            <circle cx="50" cy="50" r="42" fill="none" stroke="rgba(161,161,170,0.18)" stroke-width="11" />
                            @foreach ($data['donut'] as $arc)
                                <circle
                                    cx="50" cy="50" r="42" fill="none"
                                    stroke="{{ $arc['color'] }}"
                                    stroke-width="11"
                                    stroke-dasharray="{{ $arc['dasharray'] }}"
                                    stroke-dashoffset="{{ $arc['dashoffset'] }}"
                                    class="volt-donut-arc"
                                />
                            @endforeach
                        </svg>
                        <div class="absolute text-center">
                            <div class="volt-display text-2xl font-extrabold text-zinc-900 dark:text-white">{{ $mk['retention_pct'] }}%</div>
                            <div class="text-[10px] uppercase text-zinc-500 dark:text-[#AE8883]">{{ __('reports.members.retention_short') }}</div>
                        </div>
                    </div>
                    <div class="w-full space-y-2 text-xs">
                        @foreach ($data['donut'] as $arc)
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-xs" style="background: {{ $arc['color'] }}"></span>{{ $arc['label'] }}</span>
                                <span class="font-mono font-bold">{{ $arc['count'] }} ({{ $arc['pct'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-7 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.members.plans_share') }}</h2>
                    <div class="space-y-3">
                        @forelse ($data['plans'] as $pl)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $pl['label'] }} <span class="font-mono text-zinc-400">({{ $pl['count'] }})</span></span>
                                    <span class="font-mono font-bold">{{ number_format($pl['revenue'], 2) }} {{ $currency }} ({{ $pl['pct'] }}%)</span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full volt-progress-fill" style="width: {{ max(4, $pl['pct']) }}%; background-color: {{ $pl['color'] }}"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">{{ __('reports.empty') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- ================================================================
             TAB 3: ADD-ONS & TRAINERS
             ================================================================ --}}
        @if ($activeTab === 'addons')
            @php $ak = $data['kpis']; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="rep-add-kpis-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.addons.revenue') }}</div>
                    <div x-init="animateNum($el, {{ $ak['revenue'] }}, 2)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white mt-2">{{ number_format($ak['revenue'], 2) }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ $currency }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.addons.assigned') }}</div>
                    <div x-init="animateNum($el, {{ $ak['assigned'] }}, 0)" class="volt-display text-3xl font-extrabold text-[#00A6E0] mt-2">{{ $ak['assigned'] }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ __('reports.addons.active_now') }}: {{ $ak['active_total'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-emerald p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.addons.used_sessions') }}</div>
                    <div x-init="animateNum($el, {{ $ak['deducted_qty'] }}, 0)" class="volt-display text-3xl font-extrabold text-emerald-500 mt-2">{{ $ak['deducted_qty'] }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ __('reports.addons.reversed_qty') }}: {{ $ak['reversed_qty'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.addons.utilization') }}</div>
                    <div class="volt-display text-3xl font-extrabold text-amber-500 mt-2">{{ $ak['utilization_pct'] }}%</div>
                    <div class="h-1.5 w-full rounded-full bg-zinc-200 dark:bg-white/10 mt-2 overflow-hidden">
                        <div class="h-full bg-amber-400 volt-progress-fill" style="width: {{ min(100, $ak['utilization_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-6 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.addons.by_category') }}</h2>
                    <div class="space-y-3">
                        @foreach ($data['categories'] as $cat)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ $cat['label'] }} ({{ $cat['count'] }})</span>
                                    <span class="font-mono font-bold">{{ number_format($cat['revenue'], 2) }} {{ $currency }} · {{ $cat['used'] }}/{{ $cat['total'] }}</span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full volt-progress-fill" style="width: {{ max(4, $cat['pct']) }}%; background-color: {{ $cat['color'] }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-6 volt-glass p-5 space-y-3 overflow-x-auto">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.addons.trainers_leaderboard') }}</h2>
                    <table class="w-full text-xs">
                        <thead class="text-[11px] uppercase text-zinc-500 border-b border-zinc-200 dark:border-white/10">
                            <tr>
                                <th class="py-2 text-start">{{ __('addons.fields.trainer') }}</th>
                                <th class="py-2 text-start">{{ __('reports.addons.assigned') }}</th>
                                <th class="py-2 text-start">{{ __('reports.addons.used_sessions') }}</th>
                                <th class="py-2 text-start">{{ __('reports.addons.revenue') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-white/5">
                            @forelse ($data['trainers'] as $tr)
                                <tr>
                                    <td class="py-2.5 font-semibold text-zinc-900 dark:text-white">{{ $tr['name'] }}</td>
                                    <td class="py-2.5 font-mono">{{ $tr['count'] }}</td>
                                    <td class="py-2.5 font-mono">{{ $tr['used'] }}/{{ $tr['total'] }} ({{ $tr['pct'] }}%)</td>
                                    <td class="py-2.5 font-mono font-bold text-emerald-500">{{ number_format($tr['revenue'], 2) }} {{ $currency }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-zinc-500">{{ __('reports.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ================================================================
             TAB 4: ATTENDANCE & PEAK HOURS
             ================================================================ --}}
        @if ($activeTab === 'attendance')
            @php $atk = $data['kpis']; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="rep-att-kpis-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.attendance.visits') }}</div>
                    <div x-init="animateNum($el, {{ $atk['total'] }}, 0)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white mt-2">{{ $atk['total'] }}</div>
                    <div class="text-xs text-emerald-500 mt-1">{{ __('reports.attendance.approval_rate') }}: {{ $atk['approval_rate'] }}%</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.attendance.denied') }}</div>
                    <div x-init="animateNum($el, {{ $atk['denied'] }}, 0)" class="volt-display text-3xl font-extrabold text-[#E01B1B] mt-2">{{ $atk['denied'] }}</div>
                    <div class="text-xs text-amber-500 mt-1">{{ __('reports.attendance.overrides') }}: {{ $atk['overrides'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.attendance.peak_hour') }}</div>
                    <div class="volt-display text-3xl font-extrabold text-amber-500 font-mono mt-2">{{ $atk['peak_hour'] }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ __('reports.attendance.avg_duration') }}: {{ $atk['avg_duration'] }}m</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-emerald p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.attendance.live_occupancy') }}</div>
                    <div class="volt-display text-3xl font-extrabold text-emerald-500 mt-2">{{ $atk['occupancy_pct'] }}%</div>
                    <div class="h-1.5 w-full rounded-full bg-zinc-200 dark:bg-white/10 mt-2 overflow-hidden">
                        <div class="h-full bg-[#00A6E0] volt-progress-fill" style="width: {{ min(100, $atk['occupancy_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div x-data="{ hoverH: null }" class="lg:col-span-8 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.attendance.hourly_velocity') }}</h2>
                    <div class="flex items-end justify-between gap-1 h-52 pt-6 border-b border-zinc-200 dark:border-white/10">
                        @foreach ($data['hourly'] as $idx => $h)
                            <div @mouseenter="hoverH = {{ $idx }}" @mouseleave="hoverH = null" class="relative flex-1 flex flex-col items-center justify-end h-full">
                                <div x-show="hoverH === {{ $idx }}" x-cloak class="absolute -top-2 z-20 rounded-lg bg-zinc-900 px-2 py-1 text-[10px] font-mono text-white whitespace-nowrap">
                                    {{ $h['label'] }}: {{ $h['count'] }}
                                </div>
                                <div
                                    class="w-full rounded-t-xs volt-bar-grow {{ $h['is_peak'] ? 'bg-[#FFB4AA]' : ($h['count'] > 0 ? 'bg-gradient-to-t from-[#991111] to-[#E01B1B]' : 'bg-zinc-300 dark:bg-white/10') }}"
                                    style="height: {{ $h['pct'] }}%; animation-delay: {{ $idx * 30 }}ms"
                                ></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between text-[10px] font-mono text-zinc-500">
                        <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span>
                    </div>
                </div>

                <div class="lg:col-span-4 volt-glass p-5 space-y-3">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.attendance.denial_reasons') }}</h2>
                    @forelse ($data['denials'] as $d)
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs">
                                <span>{{ $d['label'] }}</span>
                                <span class="font-mono font-bold text-[#E01B1B]">{{ $d['count'] }} ({{ $d['pct'] }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                <div class="h-full bg-[#E01B1B] volt-progress-fill" style="width: {{ max(5, $d['pct']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500">{{ __('reports.empty') }}</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ================================================================
             TAB 5: SALES & CRM FUNNEL
             ================================================================ --}}
        @if ($activeTab === 'crm')
            @php $ck = $data['kpis']; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger" wire:key="rep-crm-kpis-{{ $startDate }}-{{ $endDate }}-{{ $branchId }}">
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-ice p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.crm.leads_count') }}</div>
                    <div x-init="animateNum($el, {{ $ck['total'] }}, 0)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white mt-2">{{ $ck['total'] }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ __('reports.crm.open') }}: {{ $ck['open'] }} · {{ __('reports.crm.lost') }}: {{ $ck['lost'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-emerald p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.crm.conversion_rate') }}</div>
                    <div class="volt-display text-3xl font-extrabold text-emerald-500 mt-2">{{ $ck['conversion_pct'] }}%</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ __('reports.crm.won') }}: {{ $ck['won'] }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-red p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.crm.expected_value') }}</div>
                    <div x-init="animateNum($el, {{ $ck['pipeline_value'] }}, 2)" class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white mt-2">{{ number_format($ck['pipeline_value'], 2) }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ $currency }}</div>
                </div>
                <div @mousemove="trackSpotlight($event)" class="volt-glass volt-spotlight-card volt-card volt-card-accent-amber p-5">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('reports.crm.approved_offers') }}</div>
                    <div x-init="animateNum($el, {{ $ck['approved_offers_value'] }}, 2)" class="volt-display text-3xl font-extrabold text-amber-500 mt-2">{{ number_format($ck['approved_offers_value'], 2) }}</div>
                    <div class="text-xs text-zinc-500 mt-1">{{ $currency }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-7 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.crm.funnel_title') }}</h2>
                    <div class="space-y-3">
                        @forelse ($data['funnel'] as $st)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ $st['label'] }}</span>
                                    <span class="font-mono font-bold">{{ $st['count'] }} ({{ $st['pct'] }}%) · {{ number_format($st['value'], 0) }} {{ $currency }}</span>
                                </div>
                                <div class="h-3 w-full rounded-full bg-zinc-200 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full volt-progress-fill" style="width: {{ max(6, $st['pct']) }}%; background-color: {{ $st['color'] }}"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">{{ __('reports.empty') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="lg:col-span-5 volt-glass p-5 space-y-4">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">{{ __('reports.crm.temperature') }}</h2>
                    <div class="flex items-center justify-center">
                        <svg viewBox="0 0 100 100" class="h-40 w-40 -rotate-90">
                            <circle cx="50" cy="50" r="42" fill="none" stroke="rgba(161,161,170,0.18)" stroke-width="11" />
                            @foreach ($data['temperature_donut'] as $arc)
                                <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $arc['color'] }}" stroke-width="11" stroke-dasharray="{{ $arc['dasharray'] }}" stroke-dashoffset="{{ $arc['dashoffset'] }}" class="volt-donut-arc" />
                            @endforeach
                        </svg>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        @foreach ($data['temperature_donut'] as $arc)
                            <div class="flex justify-between">
                                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-xs" style="background: {{ $arc['color'] }}"></span>{{ $arc['label'] }}</span>
                                <span class="font-mono font-bold">{{ $arc['count'] }} ({{ $arc['pct'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
