@php
    $isAr = app()->getLocale() === 'ar';
    $freezePolicy = is_array($plan?->freeze_policy) ? $plan->freeze_policy : [];
    $freezeLabel = $isAr
        ? ($freezePolicy['label_ar'] ?? (($freezePolicy['max_total_days'] ?? 0).' يوماً'))
        : ($freezePolicy['label_en'] ?? (($freezePolicy['max_total_days'] ?? 0).' DAYS'));
    $giftText = $plan?->getTranslation('gift_text', app()->getLocale(), false);
@endphp

<div class="volt-glass volt-card volt-card-accent-red p-5 space-y-5 lg:sticky lg:top-24 volt-slide-up">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 border-b border-zinc-200 dark:border-white/10 pb-3">
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-[#E01B1B]">
                VOLT CHECKOUT // LIVE RECEIPT
            </div>
            <h3 class="volt-display text-xl font-extrabold uppercase text-zinc-900 dark:text-white">
                {{ __('subscriptions.summary.title') }}
            </h3>
        </div>
        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 animate-pulse" aria-hidden="true"></span>
    </div>

    {{-- Member Preview --}}
    @if ($member)
        <div class="rounded-xl bg-zinc-100 dark:bg-black/35 border border-zinc-200 dark:border-white/10 p-3 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#E01B1B] to-[#8A0F0F] text-white font-extrabold text-sm">
                {{ mb_substr($member->getTranslation('name', app()->getLocale()), 0, 2) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="font-bold text-sm text-zinc-900 dark:text-white truncate">
                    {{ $member->getTranslation('name', app()->getLocale()) }}
                </div>
                <div class="text-[11px] font-mono text-zinc-500 dark:text-[#AE8883]">
                    {{ $member->member_code }} · {{ $member->phone }}
                </div>
            </div>
            @if (config('zetech.character_3d.enabled'))
            <button
                type="button"
                x-data="{ payload: @js(\App\Support\VoltCharacter3D::forMember($member)) }"
                @click="$dispatch('open-volt-3d', { payload })"
                class="inline-flex h-9 items-center gap-1 rounded-lg border border-red-500/40 bg-red-600/20 hover:bg-red-600 px-2.5 text-[11px] font-extrabold text-white transition shrink-0"
                title="{{ __('character3d.open_modal') }}"
            >
                <x-filament::icon icon="heroicon-o-cube-transparent" class="h-3.5 w-3.5" />
                <span>3D</span>
            </button>
            @endif
        </div>
    @else
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-white/15 p-3 text-center text-xs text-zinc-500 dark:text-[#AE8883]">
            {{ __('subscriptions.summary.select_member_hint') }}
        </div>
    @endif

    {{-- Selected Package Card --}}
    @if ($plan)
        <div class="rounded-xl bg-gradient-to-b from-[#17090A] to-[#0D0D11] border border-[#E01B1B]/45 p-4 text-white space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-black uppercase tracking-widest text-[#FF3B30]">
                    {{ $plan->category === 'ladies' ? 'LADIES MEMBERSHIP' : 'MIX MEMBERSHIP' }}
                </span>
                @if ($plan->badge_label)
                    <span class="rounded bg-white/10 px-2 py-0.5 text-[10px] font-black uppercase text-amber-300">
                        {{ $plan->badge_label }}
                    </span>
                @endif
            </div>

            <div class="volt-display text-2xl font-extrabold uppercase">
                {{ $plan->getTranslation('name', app()->getLocale()) }}
            </div>

            @if ($startsAt && $endsAt)
                <div class="flex items-center justify-between text-[11px] font-mono bg-black/40 rounded-lg px-2.5 py-1.5 text-zinc-300">
                    <span>{{ \Illuminate\Support\Carbon::parse($startsAt)->format('Y-m-d') }}</span>
                    <span class="text-[#00A6E0]">→</span>
                    <span class="text-emerald-400 font-bold">{{ \Illuminate\Support\Carbon::parse($endsAt)->format('Y-m-d') }}</span>
                </div>
            @endif

            @if ($plan->features->isNotEmpty())
                <div class="divide-y divide-white/10 text-xs">
                    @foreach ($plan->features as $feature)
                        <div class="py-1.5 flex items-center justify-between">
                            <span class="text-zinc-300">{{ $feature->getTranslation('name', app()->getLocale()) }}</span>
                            <strong class="font-mono text-[#FF3B30]">{{ $feature->pivot?->limit_value ?? '✓' }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-between text-xs pt-1 border-t border-white/10">
                <span class="text-[#7BD0FF] font-bold">❄ {{ __('plans.showcase.freezing_label') }}</span>
                <strong class="text-white">{{ $freezeLabel }}</strong>
            </div>

            @if (filled($giftText))
                <div class="rounded-lg bg-amber-500/15 border border-amber-500/40 px-2.5 py-1.5 text-[11px] font-bold text-amber-300">
                    🎁 {{ $giftText }}
                </div>
            @endif
        </div>
    @else
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-white/15 p-4 text-center text-xs text-zinc-500 dark:text-[#AE8883]">
            {{ __('subscriptions.summary.select_plan_hint') }}
        </div>
    @endif

    {{-- Live Financial Receipt Breakdown --}}
    <div class="space-y-2 text-xs border-t border-zinc-200 dark:border-white/10 pt-4">
        <div class="flex items-center justify-between">
            <span class="text-zinc-500 dark:text-[#AE8883]">{{ __('subscriptions.fields.price_egp') }}</span>
            <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ number_format($priceEgp, 2) }} {{ $currency }}</span>
        </div>
        @if ($discountEgp > 0)
            <div class="flex items-center justify-between text-emerald-500 dark:text-emerald-400">
                <span>{{ __('subscriptions.fields.discount_egp') }}</span>
                <span class="font-mono font-bold">-{{ number_format($discountEgp, 2) }} {{ $currency }}</span>
            </div>
        @endif
        <div class="flex items-center justify-between">
            <span class="text-zinc-500 dark:text-[#AE8883]">{{ __('subscriptions.fields.tax_egp') }} ({{ $taxRate }}%)</span>
            <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ number_format($taxEgp, 2) }} {{ $currency }}</span>
        </div>

        <div class="flex items-center justify-between border-t border-zinc-200 dark:border-white/10 pt-2.5 text-sm">
            <span class="font-extrabold text-zinc-900 dark:text-white">{{ __('subscriptions.fields.total_egp') }}</span>
            <span class="volt-display text-2xl font-black text-zinc-900 dark:text-white tabular-nums">
                {{ number_format($totalEgp, 2) }} <span class="text-xs font-bold text-[#AE8883]">{{ $currency }}</span>
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2">
            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold uppercase text-emerald-500 dark:text-emerald-400">{{ __('subscriptions.fields.paid_egp') }}</div>
                <div class="font-mono text-sm font-extrabold text-emerald-500 dark:text-emerald-400">{{ number_format($paidEgp, 2) }}</div>
            </div>
            <div class="rounded-xl {{ $balanceEgp > 0 ? 'bg-[#E01B1B]/12 border-[#E01B1B]/40' : 'bg-zinc-100 dark:bg-white/5 border-zinc-200 dark:border-white/10' }} border p-2.5 text-center">
                <div class="text-[10px] font-bold uppercase {{ $balanceEgp > 0 ? 'text-[#E01B1B]' : 'text-zinc-500 dark:text-[#AE8883]' }}">{{ __('subscriptions.fields.balance') }}</div>
                <div class="font-mono text-sm font-extrabold {{ $balanceEgp > 0 ? 'text-[#E01B1B]' : 'text-zinc-900 dark:text-white' }}">{{ number_format($balanceEgp, 2) }}</div>
            </div>
        </div>
    </div>
</div>
