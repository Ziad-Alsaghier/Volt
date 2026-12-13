<x-volt.layout title="VOLT GYM — Executive Command" active="dashboard">
    {{-- Executive Command Header --}}
    <div class="flex flex-col md:flex-row items-start md:items-end justify-between gap-4">
        <div class="flex flex-col">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-block h-2 w-2 bg-primary-container" aria-hidden="true"></span>
                <span class="font-display text-xs font-bold uppercase tracking-widest text-primary-container">
                    OPS CENTER // COCKPIT ALPHA-1
                </span>
                <span class="font-display text-xs uppercase tracking-wider text-outline">
                    | LAST TELEMETRY: REALTIME
                </span>
            </div>
            <h1 class="font-display text-3xl sm:text-4xl font-extrabold uppercase tracking-tight text-on-surface flex flex-wrap items-baseline gap-2">
                <span>Executive Command</span>
                <span class="font-display text-lg sm:text-xl font-semibold text-outline">Riyadh Flagship</span>
            </h1>
        </div>

        {{-- Context Control Bar --}}
        <div class="flex flex-wrap items-center gap-2 bg-surface-low border border-volt-border p-1.5">
            <x-volt.badge variant="frozen" :pulse="true">Turnstiles: Live Sync</x-volt.badge>
            <x-volt.button variant="ghost" size="sm">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">tune</span>
                <span>Filter</span>
            </x-volt.button>
            <x-volt.button variant="primary" size="sm">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">broadcast_on_personal</span>
                <span>Broadcast Desk</span>
            </x-volt.button>
        </div>
    </div>

    {{-- Top 4 KPI Tiles (1-col mobile, 2-col tablet, 4-col desktop) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- 1. Real-Time Occupancy --}}
        <x-volt.kpi-card label="Real-Time Occupancy" value="74" unit="/ 150 Athletes" accent="ice" :chamfer="true">
            <x-slot:badge>
                <x-volt.badge variant="active" :pulse="true">Live</x-volt.badge>
            </x-slot:badge>

            <div class="flex items-center justify-between text-xs text-outline mb-2">
                <span>Current Load: <strong class="text-on-surface">49.3%</strong></span>
                <span>Peak Est: <strong class="text-secondary-container dark:text-secondary">18:45 (92%)</strong></span>
            </div>

            <x-volt.segmented-bar :filled="7" :total="15" tone="ice" label="Facility occupancy 49.3%" />
        </x-volt.kpi-card>

        {{-- 2. Active Roster --}}
        <x-volt.kpi-card label="Active Roster" value="1,284" accent="red">
            <x-slot:badge>
                <x-volt.badge variant="active">+42 MTD</x-volt.badge>
            </x-slot:badge>

            <div class="flex items-center justify-between text-xs text-outline mb-2">
                <span>Retention Benchmark</span>
                <strong class="font-display text-sm text-on-surface">94.2%</strong>
            </div>

            <div class="h-2 w-full bg-surface-lowest overflow-hidden">
                <div class="h-full bg-emerald-400" style="width: 94.2%"></div>
            </div>
        </x-volt.kpi-card>

        {{-- 3. Gross Revenue (MTD) --}}
        <x-volt.kpi-card label="Gross Revenue (MTD)" value="$48,250" unit=".00" accent="red">
            <x-slot:badge>
                <x-volt.badge variant="delinquent">+12.4% vs L/M</x-volt.badge>
            </x-slot:badge>

            <div class="flex items-center justify-between text-xs text-outline mb-2">
                <span>Renewals: <strong class="text-on-surface">$37,100</strong></span>
                <span>POS/Supps: <strong class="text-on-surface">$11,150</strong></span>
            </div>

            <div class="flex h-2 w-full gap-0.5 bg-surface-lowest">
                <div class="h-full bg-primary-container" style="width: 77%"></div>
                <div class="h-full bg-primary" style="width: 23%"></div>
            </div>
        </x-volt.kpi-card>

        {{-- 4. Desk Attention Required --}}
        <x-volt.card accent="red" class="flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="font-display text-xs font-bold uppercase tracking-widest text-primary-container">
                    Desk Attention Required
                </span>
                <span class="h-2 w-2 bg-primary-container" aria-hidden="true"></span>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-surface-lowest border border-volt-border p-2">
                    <div class="font-display text-xl font-bold text-amber-500 dark:text-amber-400">14</div>
                    <div class="font-display text-[11px] uppercase text-outline">Exp. 48h</div>
                </div>
                <div class="bg-surface-lowest border border-volt-border p-2">
                    <div class="font-display text-xl font-bold text-primary-container">06</div>
                    <div class="font-display text-[11px] uppercase text-outline">Overdue</div>
                </div>
                <div class="bg-surface-lowest border border-volt-border p-2">
                    <div class="font-display text-xl font-bold text-secondary-container dark:text-secondary">03</div>
                    <div class="font-display text-[11px] uppercase text-outline">Freeze Req</div>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs text-outline">
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm text-primary-container" aria-hidden="true">warning</span>
                    Total Queue: 23
                </span>
                <a href="#urgent-queue" class="font-display text-xs font-bold uppercase text-primary-container hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                    Manage All &rarr;
                </a>
            </div>
        </x-volt.card>
    </div>

    {{-- Middle Telemetry Row: 8-Col Turnstile Velocity + 4-Col Tier Distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- 24-Hour Turnstile Velocity Chart --}}
        <x-volt.card padding="lg" class="lg:col-span-8 flex flex-col justify-between gap-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-base text-primary-container" aria-hidden="true">timelapse</span>
                        <h2 class="font-display text-xl font-bold uppercase tracking-wider text-on-surface">
                            24-Hour Turnstile Velocity &amp; Capacity Thresholds
                        </h2>
                    </div>
                    <p class="text-xs text-outline">
                        Live hourly check-in clusters vs. high-load capacity line (120 athletes threshold)
                    </p>
                </div>

                <div class="flex items-center gap-3 font-display text-xs uppercase text-outline">
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block h-2 w-3 bg-primary-container"></span> Check-ins
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block h-0.5 w-3 bg-amber-400"></span> High Cap (80%)
                    </span>
                </div>
            </div>

            {{-- Responsive SVG Bar Chart --}}
            <div class="relative h-56 sm:h-64 w-full flex items-end">
                <div class="pointer-events-none absolute inset-x-0 top-[20%] z-10 flex justify-end border-b border-dashed border-amber-400/50 pe-2">
                    <span class="font-display text-[11px] font-semibold tracking-wider text-amber-500 dark:text-amber-400">
                        MAX THRESHOLD (120)
                    </span>
                </div>
                <svg class="h-full w-full overflow-visible" viewBox="0 0 720 220" preserveAspectRatio="none" role="img" aria-label="24-hour turnstile check-in velocity bar chart">
                    <line stroke="currentColor" class="text-volt-border" stroke-width="0.75" x1="0" x2="720" y1="50" y2="50" />
                    <line stroke="currentColor" class="text-volt-border" stroke-width="0.75" x1="0" x2="720" y1="110" y2="110" />
                    <line stroke="currentColor" class="text-volt-border" stroke-width="0.75" x1="0" x2="720" y1="170" y2="170" />
                    @foreach ($hourlyVelocity as $index => $bar)
                        <rect
                            x="{{ 8 + ($index * 30) }}"
                            y="{{ 220 - $bar['height'] }}"
                            width="18"
                            height="{{ $bar['height'] }}"
                            fill="{{ $bar['color'] }}"
                        />
                    @endforeach
                </svg>
            </div>

            <div class="flex justify-between border-t border-volt-border pt-2 font-display text-[11px] uppercase text-outline">
                <span>00:00</span>
                <span class="hidden sm:inline">03:00</span>
                <span class="font-bold text-primary-container">06:00 (Rush)</span>
                <span class="hidden sm:inline">09:00</span>
                <span>12:00</span>
                <span class="hidden sm:inline">15:00</span>
                <span class="font-extrabold text-primary-container">18:00 (Peak)</span>
                <span>23:00</span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 border-t border-volt-border pt-3">
                <div>
                    <div class="font-display text-[11px] uppercase text-outline">Total Ingress (24h)</div>
                    <div class="font-display text-lg font-bold text-on-surface">1,048 Swipes</div>
                </div>
                <div>
                    <div class="font-display text-[11px] uppercase text-outline">Busiest Hour</div>
                    <div class="font-display text-lg font-bold text-primary-container">18:00 - 19:00 (138)</div>
                </div>
                <div>
                    <div class="font-display text-[11px] uppercase text-outline">Avg Dwell Duration</div>
                    <div class="font-display text-lg font-bold text-on-surface">71 Minutes</div>
                </div>
                <div>
                    <div class="font-display text-[11px] uppercase text-outline">Gate Malfunctions</div>
                    <div class="font-display text-lg font-bold text-emerald-500 dark:text-emerald-400">0 (Nominal)</div>
                </div>
            </div>
        </x-volt.card>

        {{-- Membership Tier Distribution --}}
        <x-volt.card padding="lg" class="lg:col-span-4 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-secondary-container dark:text-secondary" aria-hidden="true">pie_chart</span>
                    <h2 class="font-display text-xl font-bold uppercase tracking-wider text-on-surface">Tier Distribution</h2>
                </div>
                <x-volt.badge variant="neutral">1,284 Active</x-volt.badge>
            </div>

            <div class="relative flex items-center justify-center my-1">
                <svg class="h-44 w-44 -rotate-90" viewBox="0 0 120 120" role="img" aria-label="Membership tier distribution donut chart">
                    <circle cx="60" cy="60" r="46" fill="none" stroke="var(--volt-surface-container)" stroke-width="14" />
                    <circle cx="60" cy="60" r="46" fill="none" stroke="#E01B1B" stroke-width="14" stroke-dasharray="127 289" stroke-dashoffset="0" />
                    <circle cx="60" cy="60" r="46" fill="none" stroke="#00A6E0" stroke-width="14" stroke-dasharray="81 289" stroke-dashoffset="-127" />
                    <circle cx="60" cy="60" r="46" fill="none" stroke="#AE8883" stroke-width="14" stroke-dasharray="52 289" stroke-dashoffset="-208" />
                    <circle cx="60" cy="60" r="46" fill="none" stroke="#E7BDB7" stroke-width="14" stroke-dasharray="29 289" stroke-dashoffset="-260" />
                </svg>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="font-display text-4xl font-extrabold text-on-surface leading-none">44%</span>
                    <span class="font-display text-[11px] uppercase tracking-widest text-outline">Gold Core</span>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                @foreach ($tiers as $tier)
                    <div class="flex items-center justify-between bg-surface-container px-2.5 py-1.5 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 {{ $tier['swatch'] }}" aria-hidden="true"></span>
                            <span class="font-display text-sm font-semibold uppercase text-on-surface">{{ $tier['name'] }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-outline">{{ $tier['members'] }} mbrs</span>
                            <span class="font-display text-sm font-bold text-on-surface">{{ $tier['share'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between border-t border-volt-border pt-3">
                <span class="font-display text-xs uppercase tracking-wider text-outline">Avg Rev / Member (ARPU)</span>
                <span class="font-display text-xl font-extrabold text-on-surface">$184.20<span class="text-xs font-normal text-outline">/mo</span></span>
            </div>
        </x-volt.card>
    </div>

    {{-- Bottom Row: Responsive Urgent Attention Table + Zone Capacity Telemetry --}}
    <div id="urgent-queue" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <x-volt.card padding="lg" class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-primary-container" aria-hidden="true">priority_high</span>
                    <h2 class="font-display text-xl font-bold uppercase tracking-wider text-on-surface">
                        Urgent Front Desk Attention
                    </h2>
                </div>
                <x-volt.badge variant="delinquent">4 Priority</x-volt.badge>
            </div>

            <div class="w-full overflow-x-auto">
                <table class="w-full text-start border-collapse">
                    <thead>
                        <tr class="border-b border-volt-border font-display text-[11px] uppercase tracking-wider text-outline">
                            <th class="py-2 pe-3 text-start">Athlete</th>
                            <th class="py-2 px-3 text-start">Status</th>
                            <th class="py-2 px-3 text-start">Queue Item</th>
                            <th class="py-2 ps-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-volt-border text-xs">
                        @foreach ($urgentQueue as $item)
                            <tr class="hover:bg-surface-container transition-colors">
                                <td class="py-2.5 pe-3 whitespace-nowrap">
                                    <div class="font-semibold text-on-surface">{{ $item['name'] }}</div>
                                    <div class="font-mono text-[11px] text-outline">{{ $item['code'] }}</div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <x-volt.badge :variant="$item['badge']">{{ $item['status'] }}</x-volt.badge>
                                </td>
                                <td class="py-2.5 px-3 text-on-surface-variant">{{ $item['detail'] }}</td>
                                <td class="py-2.5 ps-3 text-end whitespace-nowrap">
                                    <x-volt.button :variant="$item['actionVariant']" size="sm">{{ $item['action'] }}</x-volt.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-volt.card>

        <x-volt.card padding="lg" class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-secondary-container dark:text-secondary" aria-hidden="true">fitness_center</span>
                    <h2 class="font-display text-xl font-bold uppercase tracking-wider text-on-surface">
                        Floor &amp; Zone Utilization
                    </h2>
                </div>
                <x-volt.badge variant="active" :pulse="true">Sensors Nominal</x-volt.badge>
            </div>

            <div class="flex flex-col gap-4">
                @foreach ($zones as $zone)
                    <div class="flex flex-col gap-1.5 bg-surface-container p-3 border border-volt-border">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-display text-sm font-bold uppercase tracking-wider text-on-surface">{{ $zone['name'] }}</span>
                            <span class="font-mono text-xs text-outline">
                                <strong class="text-on-surface">{{ $zone['current'] }}</strong> / {{ $zone['capacity'] }}
                            </span>
                        </div>
                        <x-volt.segmented-bar
                            :filled="$zone['filled']"
                            :total="15"
                            :tone="$zone['tone']"
                            :label="$zone['name'] . ' utilization'"
                        />
                    </div>
                @endforeach
            </div>
        </x-volt.card>
    </div>
</x-volt.layout>
