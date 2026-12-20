<x-filament-panels::page>
    @php
        $data = $this->getProfileData();
        $sub = $data['sub'];
        $member = $data['member'];
        $plan = $data['plan'];
        $currency = $data['currency'];
        $freezePreview = $data['freezePreview'];
    @endphp

    <div class="flex flex-col gap-6 volt-fade-in">
        {{-- HERO SUBSCRIPTION COCKPIT CARD --}}
        <div class="volt-glass relative overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r rtl:bg-gradient-to-l from-[#E01B1B] via-[#00A6E0] to-transparent" aria-hidden="true"></div>

            <div class="p-4 sm:p-6 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 min-w-0">
                    <div class="flex h-16 w-16 sm:h-20 sm:w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#E01B1B] to-[#7A0C0C] text-white font-extrabold text-2xl shadow-lg border border-white/15">
                        {{ $member ? mb_substr($member->getTranslation('name', app()->getLocale()), 0, 2) : 'VG' }}
                    </div>

                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border {{ $sub->status->value === 'frozen' ? 'border-[#00A6E0]/50 bg-[#00A6E0]/15 text-[#00A6E0]' : ($sub->status->value === 'active' ? 'border-emerald-500/50 bg-emerald-500/15 text-emerald-400' : 'border-[#E01B1B]/50 bg-[#E01B1B]/15 text-[#E01B1B]') }}">
                                {{ $sub->status->getLabel() }}
                            </span>
                            @if ($plan?->badge_label)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-amber-500/15 text-amber-400 border border-amber-500/35">
                                    {{ $plan->badge_label }}
                                </span>
                            @endif
                            <span class="text-xs text-zinc-500 dark:text-[#AE8883]">
                                {{ $sub->branch?->getTranslation('name', app()->getLocale()) }}
                            </span>
                        </div>

                        <h1 class="volt-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-zinc-900 dark:text-white leading-tight">
                            {{ $plan?->getTranslation('name', app()->getLocale()) ?? __('subscriptions.singular') }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-3 text-xs text-zinc-600 dark:text-zinc-300">
                            @if ($member)
                                <a href="{{ $data['memberProfileUrl'] }}" class="font-bold text-[#00A6E0] hover:underline">
                                    {{ $member->getTranslation('name', app()->getLocale()) }} ({{ $member->member_code }}) ↗
                                </a>
                            @endif
                            <span class="font-mono text-zinc-500 dark:text-[#AE8883]">
                                {{ $sub->starts_at?->format('Y-m-d') ?? '—' }} → {{ $sub->ends_at?->format('Y-m-d') ?? '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Radial Days Remaining Ring --}}
                <div class="flex items-center gap-3 self-stretch sm:self-auto">
                    <div class="flex flex-1 sm:flex-initial items-center gap-3 rounded-xl bg-black/25 border border-white/10 px-4 py-3">
                        <div class="relative h-16 w-16 flex items-center justify-center shrink-0">
                            <svg class="h-16 w-16 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
                                <circle cx="24" cy="24" r="20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="4" />
                                <circle
                                    cx="24" cy="24" r="20" fill="none"
                                    stroke="{{ $sub->status->value === 'frozen' ? '#00A6E0' : '#E01B1B' }}"
                                    stroke-width="4"
                                    stroke-dasharray="125.6"
                                    stroke-dashoffset="{{ $data['ringOffset'] }}"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <span class="absolute text-xs font-extrabold text-zinc-900 dark:text-white">{{ $data['daysPct'] }}%</span>
                        </div>
                        <div>
                            <div class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white leading-none">{{ $data['daysLeft'] }}</div>
                            <div class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-[#AE8883] mt-0.5">{{ __('checkin.days_left') }}</div>
                        </div>
                    </div>

                    @if (config('zetech.character_3d.enabled'))
                    <button
                        type="button"
                        x-data="{ payload: @js(\App\Support\VoltCharacter3D::forSubscription($sub)) }"
                        @click="$dispatch('open-volt-3d', { payload })"
                        class="inline-flex min-h-16 flex-col items-center justify-center gap-1 rounded-xl border border-red-500/40 bg-gradient-to-br from-[#E01B1B]/25 to-[#00A6E0]/15 px-3.5 py-2 text-xs font-extrabold text-white shadow-lg transition hover:scale-105 hover:border-red-400"
                        title="{{ __('character3d.open_modal') }}"
                    >
                        <x-filament::icon icon="heroicon-o-cube-transparent" class="h-5 w-5 text-[#FF3B30]" />
                        <span class="font-mono text-[10px] tracking-widest">3D</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- STATUS-REACTIVE 3D SUBSCRIPTION CHARACTER --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <div class="lg:col-span-4">
                <x-volt-3d-card :payload="\App\Support\VoltCharacter3D::forSubscription($sub)" height="290px" />
            </div>
            <div class="lg:col-span-8 volt-glass p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-red-500/35 bg-red-500/12 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-red-400">
                            {{ __('character3d.title') }}
                        </span>
                        <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[10px] font-bold text-zinc-900 dark:text-white">
                            {{ $sub->status->getLabel() }}
                        </span>
                    </div>
                    <h2 class="mt-2 volt-display text-2xl font-extrabold text-zinc-900 dark:text-white">
                        {{ $plan?->getTranslation('name', app()->getLocale()) ?? __('subscriptions.singular') }}
                    </h2>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-[#AE8883]">
                        {{ __('character3d.drag_hint') }}
                    </p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach (\App\Support\VoltCharacter3D::forSubscription($sub)['stats'] as $st)
                        <div class="rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-black/30 p-3">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $st['label'] }}</div>
                            <div class="mt-1 truncate text-sm font-extrabold text-zinc-900 dark:text-white">{{ $st['value'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 4 GLASS TELEMETRY CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger">
            <div class="volt-glass volt-card volt-card-accent-emerald p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('subscriptions.fields.total_egp') }}</div>
                <div class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">
                    {{ number_format($sub->total_halalas / 100, 2) }} <span class="text-xs text-[#AE8883]">{{ $currency }}</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-400 volt-progress-fill" style="width: {{ $data['collectionPct'] }}%"></div>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-emerald-400">{{ __('subscriptions.fields.paid_egp') }}: {{ number_format($sub->paid_halalas / 100, 2) }}</span>
                    <span class="{{ $sub->balance_halalas > 0 ? 'text-[#E01B1B] font-bold' : 'text-zinc-400' }}">{{ __('subscriptions.fields.balance') }}: {{ number_format($sub->balance_halalas / 100, 2) }}</span>
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-ice p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-widest text-[#00A6E0]">{{ __('invitations.plural') }}</div>
                <div class="flex items-baseline gap-2">
                    <span class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $sub->remainingInvitations() }}</span>
                    <span class="text-xs text-[#AE8883]">/ {{ $sub->invitations_total }} {{ __('invitations.remaining') }}</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full bg-[#00A6E0] volt-progress-fill" style="width: {{ $sub->invitations_total > 0 ? round(($sub->remainingInvitations() / $sub->invitations_total) * 100) : 0 }}%"></div>
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-ice p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-widest text-[#00A6E0]">{{ __('freeze.plural') }}</div>
                <div class="flex items-baseline gap-2">
                    <span class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ max(0, $freezePreview->maxTotalDays - $freezePreview->usedDays) }}</span>
                    <span class="text-xs text-[#AE8883]">/ {{ $freezePreview->maxTotalDays }} {{ __('enums.duration_unit.days') }}</span>
                </div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('checkin.freeze_times_left') }}: <strong class="text-zinc-900 dark:text-white">{{ max(0, $freezePreview->maxCount - $freezePreview->usedCount) }} / {{ $freezePreview->maxCount }}</strong>
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-red p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('plans.feature_plural') }}</div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($plan?->features ?? [] as $feature)
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/5 border border-white/10 px-2.5 py-0.5 text-[11px] font-bold text-zinc-900 dark:text-zinc-200">
                            <span>{{ $feature->getTranslation('name', app()->getLocale()) }}</span>
                            @if ($feature->pivot?->limit_value)
                                <strong class="text-[#FF3B30]">{{ $feature->pivot->limit_value }}</strong>
                            @endif
                        </span>
                    @empty
                        <span class="text-xs text-zinc-500">—</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 3 HISTORY PANELS (Payments, Freezes, Invitations) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Payments --}}
            <div class="volt-glass p-4 sm:p-5 space-y-3">
                <h2 class="volt-display text-lg font-bold uppercase text-zinc-900 dark:text-white">{{ __('payments.plural') }}</h2>
                <div class="divide-y divide-zinc-200 dark:divide-white/10 text-xs">
                    @forelse ($sub->payments as $pay)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-mono font-bold text-zinc-900 dark:text-white">{{ $pay->receipt_no }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-[#AE8883]">{{ $pay->method?->getLabel() }} · {{ $pay->paid_at?->format('Y-m-d') }}</div>
                            </div>
                            <strong class="font-mono text-emerald-500 dark:text-emerald-400">+{{ number_format($pay->amount_halalas / 100, 2) }} {{ $currency }}</strong>
                        </div>
                    @empty
                        <p class="py-4 text-zinc-500">—</p>
                    @endforelse
                </div>
            </div>

            {{-- Freezes --}}
            <div class="volt-glass p-4 sm:p-5 space-y-3">
                <h2 class="volt-display text-lg font-bold uppercase text-zinc-900 dark:text-white">{{ __('freeze.plural') }}</h2>
                <div class="divide-y divide-zinc-200 dark:divide-white/10 text-xs">
                    @forelse ($sub->freezes as $fr)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-mono font-bold text-zinc-900 dark:text-white">{{ $fr->starts_at->format('Y-m-d') }} → {{ $fr->ends_at->format('Y-m-d') }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-[#AE8883]">{{ $fr->days }} {{ __('enums.duration_unit.days') }} · {{ $fr->reason }}</div>
                            </div>
                            <span class="rounded-full bg-[#00A6E0]/15 px-2.5 py-0.5 text-[10px] font-bold uppercase text-[#00A6E0]">{{ $fr->status->getLabel() }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-zinc-500">—</p>
                    @endforelse
                </div>
            </div>

            {{-- Invitations --}}
            <div class="volt-glass p-4 sm:p-5 space-y-3">
                <h2 class="volt-display text-lg font-bold uppercase text-zinc-900 dark:text-white">{{ __('invitations.plural') }}</h2>
                <div class="divide-y divide-zinc-200 dark:divide-white/10 text-xs">
                    @forelse ($sub->guestInvitations as $inv)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-zinc-900 dark:text-white">{{ $inv->guest_name }}</div>
                                <div class="font-mono text-[11px] text-zinc-500 dark:text-[#AE8883]">{{ $inv->guest_phone }}</div>
                            </div>
                            <span class="font-mono text-[#7BD0FF] font-bold">{{ $inv->code }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-zinc-500">—</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
