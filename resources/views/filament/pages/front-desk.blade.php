<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 volt-fade-in">
        {{-- Left/Main 8 Cols: Rapid Scan Terminal + Tabbed 360° Member Command Center --}}
        <div class="lg:col-span-8 flex flex-col gap-5">
            {{-- Scan Bar Card --}}
            <div class="volt-glass volt-card volt-card-accent-red p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-widest text-[#E01B1B] mb-0.5">
                            RFID / QR // TURNSTILE TERMINAL
                        </div>
                        <h2 class="volt-display text-xl font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                            {{ __('checkin.scan_terminal') }}
                        </h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-mono font-bold uppercase px-3 py-1 rounded-full bg-[#00A6E0]/15 text-[#00A6E0] border border-[#00A6E0]/40">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#00A6E0] animate-pulse"></span>
                        {{ __('checkin.live_ready') }}
                    </span>
                </div>

                <form wire:submit="scan" class="flex flex-col sm:flex-row gap-3">
                    <input
                        type="text"
                        wire:model="identifier"
                        x-init="$nextTick(() => { if (! document.activeElement || document.activeElement === document.body) $el.focus({ preventScroll: true }); })"
                        placeholder="{{ __('checkin.scan_placeholder') }}"
                        aria-label="{{ __('checkin.scan_placeholder') }}"
                        class="flex-1 min-h-12 px-4 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E]/80 border border-zinc-300 dark:border-white/10 text-base text-zinc-900 dark:text-white placeholder:text-zinc-500 focus:border-[#E01B1B] focus:outline-none focus:ring-2 focus:ring-[#E01B1B]/40 transition-all"
                    />
                    <x-filament::button type="submit" size="lg" color="primary" icon="heroicon-o-bolt">
                        {{ __('checkin.actions.check_in') }}
                    </x-filament::button>
                </form>
            </div>

            {{-- Instant Validation Status Banner --}}
            @if ($lastResult)
                @php
                    $isDenied = $lastResult['status'] === 'denied';
                    $isWarning = $lastResult['status'] === 'warning';
                    $isAlreadyInside = in_array('already_inside', $lastResult['reasons'] ?? [], true);
                    $bannerStyle = $isDenied
                        ? 'border-[#E01B1B]/70 bg-[#E01B1B]/12 shadow-[0_0_24px_-6px_rgba(224,27,27,0.45)]'
                        : ($isWarning
                            ? 'border-amber-500/70 bg-amber-500/12 shadow-[0_0_24px_-6px_rgba(245,158,11,0.35)]'
                            : 'border-emerald-500/70 bg-emerald-500/12 shadow-[0_0_24px_-6px_rgba(34,197,94,0.35)]');
                @endphp

                <div class="rounded-2xl border-2 p-5 backdrop-blur-xl transition-all volt-slide-up {{ $bannerStyle }}" role="status" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase tracking-widest opacity-80">
                                {{ strtoupper($lastResult['status']) }}
                            </span>
                            <h3 class="volt-display text-2xl sm:text-3xl font-extrabold mt-0.5 text-zinc-900 dark:text-white">
                                {{ $lastResult['message'] }}
                            </h3>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($isAlreadyInside)
                                <x-filament::button size="sm" color="warning" icon="heroicon-o-arrow-right-on-rectangle" wire:click="checkOutScannedMember">
                                    {{ __('checkin.actions.checkout') }}
                                </x-filament::button>
                            @endif
                            @if ($lastResult['member_code'])
                                <span class="font-mono text-sm font-bold px-3 py-1 rounded-full bg-black/25 border border-white/15">
                                    {{ $lastResult['member_code'] }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if (! empty($lastResult['warnings']))
                        <ul class="mt-3 space-y-1 text-sm text-amber-500 dark:text-amber-300">
                            @foreach ($lastResult['warnings'] as $warning)
                                <li>• {{ $warning }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($isDenied && ! $isAlreadyInside && $lastResult['member_code'])
                        <form wire:submit="overrideEntry" class="mt-4 pt-4 border-t border-white/15 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <input type="password" wire:model="overridePin" placeholder="{{ __('checkin.manager_pin') }}" class="min-h-11 px-3 rounded-lg bg-[#0B0B0E]/80 border border-white/15 text-sm text-white" />
                            <input type="text" wire:model="overrideReason" placeholder="{{ __('checkin.override_reason') }}" class="min-h-11 px-3 rounded-lg bg-[#0B0B0E]/80 border border-white/15 text-sm text-white" />
                            <x-filament::button type="submit" color="warning" icon="heroicon-o-key">
                                {{ __('checkin.actions.override') }}
                            </x-filament::button>
                        </form>
                    @endif
                </div>
            @endif

            {{-- FULL 360° SCANNED MEMBER COMMAND CENTER --}}
            @if ($this->scannedMember)
                @php
                    $member = $this->scannedMember;
                    $sub = $member->latestSubscription;
                    $plan = $sub?->plan;
                    $activeFreeze = $member->freezes->firstWhere('status', \App\Enums\FreezeStatus::Active);
                    $pendingFreeze = $member->freezes->firstWhere('status', \App\Enums\FreezeStatus::Pending);
                    $remainingInvites = $sub?->remainingInvitations() ?? 0;
                    $totalInvites = $sub?->invitations_total ?? 0;
                    $preview = $this->freezePreview;
                @endphp

                <div class="volt-glass volt-card volt-card-accent-ice p-4 sm:p-6 space-y-5 volt-slide-up">
                    {{-- Member Header --}}
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-zinc-200 dark:border-white/10 pb-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-12 w-12 sm:h-14 sm:w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#E01B1B] to-[#8A0F0F] text-white font-extrabold text-base sm:text-lg shadow-lg">
                                {{ mb_substr($member->getTranslation('name', app()->getLocale()), 0, 2) }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="volt-display text-xl sm:text-2xl font-extrabold text-zinc-900 dark:text-white truncate">
                                        {{ $member->getTranslation('name', app()->getLocale()) }}
                                    </h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border border-white/15 bg-white/10">
                                        {{ $member->status->getLabel() }}
                                    </span>
                                </div>
                                <div class="text-xs font-mono text-zinc-500 dark:text-[#AE8883] mt-1 break-words">
                                    {{ $member->member_code }} · {{ $member->phone }} · {{ $member->branch?->getTranslation('name', app()->getLocale()) }}
                                </div>
                            </div>
                        </div>

                        <div class="flex w-full sm:w-auto items-center gap-2 shrink-0">
                            @if (config('zetech.character_3d.enabled'))
                            <button
                                type="button"
                                x-data="{ payload: @js(\App\Support\VoltCharacter3D::forMember($member)) }"
                                @click="$dispatch('open-volt-3d', { payload })"
                                class="inline-flex min-h-11 sm:min-h-0 items-center justify-center gap-1.5 rounded-xl border border-red-500/40 bg-red-600/20 hover:bg-red-600 px-3.5 py-2 text-xs font-extrabold text-white transition-all cursor-pointer shrink-0"
                                title="{{ __('character3d.open_modal') }}"
                            >
                                <x-filament::icon icon="heroicon-o-cube-transparent" class="h-4 w-4" />
                                <span>3D</span>
                            </button>
                            @endif

                            <a
                                href="{{ \App\Filament\Resources\Members\MemberResource::getUrl('view', ['record' => $member]) }}"
                                class="inline-flex min-h-11 sm:min-h-0 flex-1 sm:flex-initial items-center justify-center gap-1.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/15 px-3.5 py-2 text-xs font-bold uppercase transition-all shrink-0"
                            >
                                {{ app()->getLocale() === 'ar' ? 'فتح البروفايل 360°' : 'Open 360° Profile' }} →
                            </a>
                        </div>
                    </div>

                    {{-- Action Switcher Tabs (Horizontal Scroll Strip on Mobile) --}}
                    <div class="flex flex-nowrap overflow-x-auto sm:flex-wrap gap-2 border-b border-zinc-200 dark:border-white/10 pb-3 -mx-1 px-1" role="tablist">
                        @php
                            $tabs = [
                                'overview' => __('checkin.tabs.overview'),
                                'addons' => __('checkin.tabs.addons').($member->memberAddons->isNotEmpty() ? " ({$member->memberAddons->count()})" : ''),
                                'invitation' => __('checkin.tabs.invitation')." ({$remainingInvites})",
                                'freeze' => __('checkin.tabs.freeze'),
                                'renew_pay' => __('checkin.tabs.renew_pay'),
                                'status' => __('checkin.tabs.status'),
                            ];
                        @endphp
                        @foreach ($tabs as $tabKey => $tabLabel)
                            <button
                                type="button"
                                role="tab"
                                wire:click="setTab('{{ $tabKey }}')"
                                class="shrink-0 min-h-11 sm:min-h-0 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all cursor-pointer {{ $activeTab === $tabKey ? 'bg-[#E01B1B] text-white shadow-[0_6px_18px_-4px_rgba(224,27,27,0.55)]' : 'bg-white/5 text-zinc-400 hover:bg-white/10 hover:text-white border border-white/10' }}"
                            >
                                {{ $tabLabel }}
                            </button>
                        @endforeach
                    </div>

                    {{-- TAB 1: OVERVIEW & PACKAGE QUOTAS --}}
                    @if ($activeTab === 'overview')
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="rounded-xl bg-black/30 border border-white/10 p-4 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#AE8883]">{{ __('plans.singular') }}</div>
                                <div class="font-bold text-base text-white">{{ $plan?->getTranslation('name', app()->getLocale()) ?? '—' }}</div>
                                @if ($sub)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-[#AE8883]">{{ __('checkin.days_left') }}</span>
                                        <strong class="text-lg font-extrabold text-[#E01B1B]">{{ $sub->daysRemaining() }}</strong>
                                    </div>
                                    <div class="text-[11px] text-zinc-400">{{ __('subscriptions.fields.ends_at') }}: {{ $sub->ends_at?->format('Y-m-d') ?? '—' }}</div>
                                @endif
                            </div>

                            <div class="rounded-xl bg-black/30 border border-white/10 p-4 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#00A6E0]">{{ __('invitations.plural') }}</div>
                                <div class="flex items-baseline gap-2">
                                    <span class="volt-display text-3xl font-extrabold text-white">{{ $remainingInvites }}</span>
                                    <span class="text-xs text-[#AE8883]">/ {{ $totalInvites }} {{ __('invitations.remaining') }}</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                                    <div class="h-full bg-[#00A6E0]" style="width: {{ $totalInvites > 0 ? round(($remainingInvites / $totalInvites) * 100) : 0 }}%"></div>
                                </div>
                            </div>

                            <div class="rounded-xl bg-black/30 border border-white/10 p-4 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#00A6E0]">{{ __('freeze.plural') }}</div>
                                @if ($preview)
                                    <div class="flex items-baseline gap-2">
                                        <span class="volt-display text-3xl font-extrabold text-white">{{ max(0, $preview->maxTotalDays - $preview->usedDays) }}</span>
                                        <span class="text-xs text-[#AE8883]">/ {{ $preview->maxTotalDays }} {{ __('enums.duration_unit.days') }}</span>
                                    </div>
                                    <div class="text-[11px] text-zinc-400">
                                        {{ __('checkin.freeze_times_left') }}: <strong>{{ max(0, $preview->maxCount - $preview->usedCount) }} / {{ $preview->maxCount }}</strong>
                                    </div>
                                @else
                                    <div class="text-xs text-zinc-400">—</div>
                                @endif
                            </div>
                        </div>

                        @if ($plan && $plan->features->isNotEmpty())
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#AE8883] mb-2">{{ __('plans.feature_plural') }}</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($plan->features as $feature)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/5 border border-white/10 text-zinc-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                            {{ $feature->getTranslation('name', app()->getLocale()) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Pinned Reception Alert Notes --}}
                        @if ($member->richNotes->isNotEmpty())
                            <div class="space-y-2">
                                @foreach ($member->richNotes as $alertNote)
                                    <div class="rounded-xl border border-[#E01B1B]/60 bg-[#E01B1B]/12 p-3 text-xs space-y-1">
                                        <div class="font-extrabold text-[#FFB4AA]">⚠ {{ $alertNote->title }}</div>
                                        <div class="volt-rich-content text-white">{!! $alertNote->safeContent() !!}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Quick Member Add-ons Strip (Confirmed Deduct + Full History) --}}
                        @if ($member->memberAddons->isNotEmpty())
                            <div class="pt-2 border-t border-white/10 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#AE8883]">{{ __('addons.plural') }}</div>
                                    <button
                                        type="button"
                                        wire:click="setTab('addons')"
                                        class="text-[11px] font-bold text-[#00A6E0] hover:underline cursor-pointer"
                                    >
                                        {{ __('addons.actions.view_full_history') }} →
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach ($member->memberAddons as $ma)
                                        <div class="rounded-xl bg-white/5 border border-white/10 px-3 py-2.5 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-white truncate">{{ $ma->addon?->getTranslation('name', app()->getLocale()) }}</div>
                                                <div class="text-[11px] text-[#AE8883]">
                                                    {{ $ma->category->getLabel() }} ·
                                                    <span class="font-mono font-bold text-zinc-200">{{ $ma->sessions_total !== null ? $ma->remainingSessions().'/'.$ma->sessions_total : __('addons.fields.unlimited') }}</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <x-filament::button size="xs" color="gray" outlined icon="heroicon-o-clock" wire:click="openAddonHistory({{ $ma->id }})">
                                                    {{ __('addons.actions.history') }}
                                                </x-filament::button>
                                                @if ($ma->isDeductible())
                                                    <x-filament::button size="xs" color="primary" wire:click="openDeductModal({{ $ma->id }})">
                                                        -1 {{ __('addons.fields.session_unit') }}
                                                    </x-filament::button>
                                                @else
                                                    <span class="text-[10px] font-bold text-zinc-400">{{ $ma->status->getLabel() }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Quick History Strip --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-white/10 text-xs">
                            <div>
                                <div class="font-bold uppercase text-[#AE8883] mb-2">{{ __('checkin.plural') }}</div>
                                @forelse ($member->checkIns->take(3) as $visit)
                                    <div class="flex justify-between py-1 border-b border-white/5">
                                        <span class="font-mono text-zinc-300">{{ $visit->checked_in_at->format('Y-m-d H:i') }}</span>
                                        <span class="font-bold">{{ $visit->status->getLabel() }}</span>
                                    </div>
                                @empty
                                    <p class="text-zinc-500">—</p>
                                @endforelse
                            </div>
                            <div>
                                <div class="font-bold uppercase text-[#AE8883] mb-2">{{ __('payments.plural') }}</div>
                                @forelse ($member->payments->take(3) as $pay)
                                    <div class="flex justify-between py-1 border-b border-white/5">
                                        <span class="font-mono text-zinc-300">{{ $pay->receipt_no }}</span>
                                        <span class="font-bold text-emerald-400">{{ number_format($pay->amount_halalas / 100, 2) }} {{ config('volt.currency_symbol', 'ج.م') }}</span>
                                    </div>
                                @empty
                                    <p class="text-zinc-500">—</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    {{-- TAB: ADD-ONS & FULL USAGE HISTORY (with Return Session) --}}
                    @if ($activeTab === 'addons')
                        @php
                            $activeAddon = $member->memberAddons->firstWhere('id', $selectedHistoryAddonId)
                                ?? $member->memberAddons->first();
                        @endphp
                        <div class="space-y-4">
                            @if ($member->memberAddons->isEmpty())
                                <div class="rounded-xl border border-dashed border-white/15 py-8 text-center text-xs text-zinc-400">
                                    {{ __('addons.history.no_addons_assigned') }}
                                </div>
                            @else
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($member->memberAddons as $ma)
                                        <button
                                            type="button"
                                            wire:click="openAddonHistory({{ $ma->id }})"
                                            class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer border {{ $activeAddon?->id === $ma->id ? 'bg-[#00A6E0]/20 border-[#00A6E0] text-white' : 'bg-white/5 border-white/10 text-zinc-300 hover:bg-white/10' }}"
                                        >
                                            <span>{{ $ma->addon?->getTranslation('name', app()->getLocale()) }}</span>
                                            <span class="font-mono ms-1.5 opacity-80">
                                                ({{ $ma->sessions_total !== null ? $ma->remainingSessions().'/'.$ma->sessions_total : '∞' }})
                                            </span>
                                        </button>
                                    @endforeach
                                </div>

                                @if ($activeAddon)
                                    <div class="rounded-xl bg-black/30 border border-white/10 p-4 flex flex-wrap items-center justify-between gap-3">
                                        <div class="space-y-0.5 text-xs">
                                            <div class="font-extrabold text-sm text-white">
                                                {{ $activeAddon->addon?->getTranslation('name', app()->getLocale()) }}
                                                <span class="font-mono text-zinc-400 ms-1.5">{{ $activeAddon->code }}</span>
                                            </div>
                                            <div class="text-zinc-400">
                                                {{ $activeAddon->category->getLabel() }}
                                                · {{ $activeAddon->trainer?->name ?? __('addons.fields.no_trainer') }}
                                                · {{ __('subscriptions.fields.ends_at') }}: {{ $activeAddon->ends_at?->format('Y-m-d') ?? '—' }}
                                            </div>
                                        </div>
                                        @if ($activeAddon->isDeductible())
                                            <x-filament::button size="sm" color="primary" icon="heroicon-o-minus-circle" wire:click="openDeductModal({{ $activeAddon->id }})">
                                                {{ __('addons.actions.deduct') }}
                                            </x-filament::button>
                                        @endif
                                    </div>

                                    <livewire:addon-usage-history
                                        :member-addon-id="$activeAddon->id"
                                        :key="'fd-addon-hist-'.$activeAddon->id"
                                    />
                                @endif
                            @endif
                        </div>
                    @endif

                    {{-- TAB 2: GUEST INVITATION WITH FULL VALIDATION --}}
                    @if ($activeTab === 'invitation')
                        <div class="space-y-4">
                            <div class="flex items-center justify-between rounded-xl bg-[#00A6E0]/10 border border-[#00A6E0]/30 p-3.5 text-xs">
                                <span class="font-bold text-[#7BD0FF]">{{ __('invitations.plural') }} ({{ $plan?->getTranslation('name', app()->getLocale()) }})</span>
                                <span class="font-mono font-extrabold text-white">{{ $remainingInvites }} / {{ $totalInvites }} {{ __('invitations.remaining') }}</span>
                            </div>

                            <form wire:submit="redeemGuestInvitation" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-[#AE8883] mb-1">{{ __('invitations.fields.guest_name') }}</label>
                                    <input type="text" wire:model="guestName" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white" />
                                    @error('guestName') <p class="text-xs text-[#E01B1B] mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs text-[#AE8883] mb-1">{{ __('invitations.fields.guest_phone') }}</label>
                                    <input type="tel" wire:model="guestPhone" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white" />
                                    @error('guestPhone') <p class="text-xs text-[#E01B1B] mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <x-filament::button type="submit" color="info" icon="heroicon-o-ticket" :disabled="$remainingInvites <= 0" class="w-full">
                                        {{ $remainingInvites > 0 ? __('invitations.actions.redeem_now') : __('invitations.errors.quota_exhausted') }}
                                    </x-filament::button>
                                </div>
                            </form>

                            @if ($member->guestInvitations->isNotEmpty())
                                <div class="pt-3 border-t border-white/10 space-y-1.5 text-xs">
                                    <div class="font-bold uppercase text-[#AE8883]">{{ __('invitations.plural') }}</div>
                                    @foreach ($member->guestInvitations as $inv)
                                        <div class="flex items-center justify-between py-1.5 px-2.5 rounded-lg bg-white/5">
                                            <div>
                                                <span class="font-bold text-white">{{ $inv->guest_name }}</span>
                                                <span class="font-mono text-[#AE8883] ms-2">{{ $inv->guest_phone }}</span>
                                            </div>
                                            <span class="font-mono text-[#7BD0FF]">{{ $inv->code }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- TAB 3: FULL FREEZING COCKPIT WITH LIVE REAL-TIME IMPACT DETAILS --}}
                    @if ($activeTab === 'freeze')
                        <div class="space-y-4">
                            @if ($activeFreeze)
                                <div class="rounded-xl border border-[#00A6E0]/60 bg-[#00A6E0]/12 p-4 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-extrabold uppercase text-[#00A6E0]">{{ __('enums.freeze_status.active') }}</div>
                                        <div class="text-sm font-bold text-white">{{ $activeFreeze->starts_at->format('Y-m-d') }} → {{ $activeFreeze->ends_at->format('Y-m-d') }} ({{ $activeFreeze->days }} {{ __('enums.duration_unit.days') }})</div>
                                    </div>
                                    <x-filament::button size="sm" color="info" wire:click="quickUnfreeze({{ $activeFreeze->id }})">
                                        {{ __('freeze.actions.unfreeze') }}
                                    </x-filament::button>
                                </div>
                            @elseif ($pendingFreeze)
                                <div class="rounded-xl border border-amber-500/60 bg-amber-500/12 p-4 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-extrabold uppercase text-amber-400">{{ __('enums.freeze_status.pending') }}</div>
                                        <div class="text-sm font-bold text-white">{{ $pendingFreeze->starts_at->format('Y-m-d') }} → {{ $pendingFreeze->ends_at->format('Y-m-d') }} ({{ $pendingFreeze->days }} {{ __('enums.duration_unit.days') }})</div>
                                    </div>
                                    <x-filament::button size="sm" color="success" wire:click="approveFreeze({{ $pendingFreeze->id }})">
                                        {{ __('freeze.actions.approve') }}
                                    </x-filament::button>
                                </div>
                            @endif

                            {{-- Freeze Form with Live Impact Preview --}}
                            <form wire:submit="quickFreeze" class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs text-[#AE8883] mb-1">{{ __('subscriptions.fields.starts_at') }}</label>
                                        <input type="date" wire:model.live="freezeStartsAt" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-[#AE8883] mb-1">{{ __('subscriptions.fields.ends_at') }}</label>
                                        <input type="date" wire:model.live="freezeEndsAt" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-[#AE8883] mb-1">{{ __('freeze.fields.reason') }}</label>
                                        <select wire:model.live="freezeReason" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white">
                                            <option value="travel">{{ __('freeze.reasons.travel') }}</option>
                                            <option value="medical">{{ __('freeze.reasons.medical') }}</option>
                                            <option value="injury">{{ __('freeze.reasons.injury') }}</option>
                                            <option value="military">{{ __('freeze.reasons.military') }}</option>
                                            <option value="other">{{ __('freeze.reasons.other') }}</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs text-[#AE8883] mb-1">{{ __('members.fields.notes') }}</label>
                                    <input type="text" wire:model="freezeNotes" placeholder="{{ __('checkin.freeze_notes_placeholder') }}" class="w-full min-h-10 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-xs text-white" />
                                </div>

                                {{-- LIVE FREEZE IMPACT DETAILS PANEL --}}
                                @if ($preview)
                                    <div class="rounded-xl border {{ $preview->eligible ? 'border-[#00A6E0]/50 bg-[#00A6E0]/8' : 'border-[#E01B1B]/60 bg-[#E01B1B]/10' }} p-4 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-extrabold uppercase tracking-wider {{ $preview->eligible ? 'text-[#7BD0FF]' : 'text-[#E01B1B]' }}">
                                                {{ __('checkin.freeze_impact_title') }}
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $preview->eligible ? 'bg-emerald-500/20 text-emerald-400' : 'bg-[#E01B1B]/25 text-[#FFB4AA]' }}">
                                                {{ $preview->eligible ? __('checkin.freeze_eligible') : __('checkin.freeze_not_eligible') }}
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                            <div class="rounded-lg bg-black/30 p-2.5">
                                                <div class="text-[#AE8883]">{{ __('freeze.fields.days') }}</div>
                                                <div class="text-lg font-extrabold text-white">{{ $preview->requestedDays }}</div>
                                            </div>
                                            <div class="rounded-lg bg-black/30 p-2.5">
                                                <div class="text-[#AE8883]">{{ __('checkin.remaining_days_after') }}</div>
                                                <div class="text-lg font-extrabold text-[#7BD0FF]">{{ $preview->remainingDaysAfter }} / {{ $preview->maxTotalDays }}</div>
                                            </div>
                                            <div class="rounded-lg bg-black/30 p-2.5">
                                                <div class="text-[#AE8883]">{{ __('checkin.remaining_times_after') }}</div>
                                                <div class="text-lg font-extrabold text-white">{{ $preview->remainingCountAfter }} / {{ $preview->maxCount }}</div>
                                            </div>
                                            <div class="rounded-lg bg-black/30 p-2.5">
                                                <div class="text-[#AE8883]">{{ __('freeze.fields.fee') }}</div>
                                                <div class="text-lg font-extrabold {{ $preview->feeWaived ? 'text-emerald-400' : 'text-amber-400' }}">
                                                    {{ $preview->feeWaived ? '0.00 '.config('volt.currency_symbol', 'ج.م') : number_format($preview->feeHalalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م') }}
                                                </div>
                                            </div>
                                        </div>

                                        @if ($preview->currentEndsAt && $preview->projectedEndsAt)
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-black/25 rounded-lg px-3 py-2">
                                                <span class="text-[#AE8883]">{{ __('checkin.end_date_impact') }}:</span>
                                                <span class="font-mono font-bold text-white">
                                                    {{ $preview->currentEndsAt->format('Y-m-d') }}
                                                    <span class="text-[#00A6E0] mx-1">→</span>
                                                    <span class="text-emerald-400">{{ $preview->projectedEndsAt->format('Y-m-d') }}</span>
                                                </span>
                                            </div>
                                        @endif

                                        @if ($preview->requiresAttachment)
                                            <p class="text-xs text-amber-400">• {{ __('checkin.medical_proof_hint') }}</p>
                                        @endif

                                        @if (! empty($preview->errors))
                                            <ul class="space-y-1 text-xs font-semibold text-[#FFB4AA]">
                                                @foreach ($preview->errors as $err)
                                                    <li>✕ {{ $err }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endif

                                <x-filament::button type="submit" color="primary" icon="heroicon-o-sparkles" :disabled="! ($preview?->eligible ?? false)" class="w-full">
                                    {{ __('freeze.actions.quick_freeze') }}
                                </x-filament::button>
                            </form>
                        </div>
                    @endif

                    {{-- TAB 4: RENEW SUBSCRIPTION & COLLECT PAYMENT --}}
                    @if ($activeTab === 'renew_pay')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <form wire:submit="renewSubscription" class="rounded-xl bg-black/25 border border-white/10 p-4 space-y-3">
                                <div class="text-xs font-bold uppercase text-emerald-400">{{ __('members.profile.actions.renew') }}</div>
                                <select wire:model="renewPlanId" class="w-full min-h-10 px-3 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white">
                                    @foreach ($this->availablePlans as $p)
                                        <option value="{{ $p->id }}">
                                            {{ $p->getTranslation('name', app()->getLocale()) }} — {{ number_format($p->price_halalas / 100, 2) }} {{ config('volt.currency_symbol', 'ج.م') }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <select wire:model="renewPaymentMethod" class="w-full min-h-11 px-2 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white">
                                        @foreach (\App\Enums\PaymentMethod::cases() as $m)
                                            <option value="{{ $m->value }}">{{ $m->getLabel() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="0.01" wire:model="renewDiscountSar" placeholder="{{ __('members.profile.fields.discount_sar') }}" class="w-full min-h-11 px-2 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white" />
                                </div>
                                <x-filament::button type="submit" size="sm" color="success" icon="heroicon-o-credit-card" class="w-full">
                                    {{ __('members.profile.actions.renew') }}
                                </x-filament::button>
                            </form>

                            <form wire:submit="collectPayment" class="rounded-xl bg-black/25 border border-white/10 p-4 space-y-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold uppercase text-amber-400">{{ __('members.profile.actions.record_payment') }}</span>
                                    <span class="font-mono text-zinc-300">{{ __('subscriptions.fields.balance') }}: {{ number_format((($sub?->balance_halalas ?? 0) / 100), 2) }} {{ config('volt.currency_symbol', 'ج.م') }}</span>
                                </div>
                                <input type="number" step="0.01" wire:model="collectAmountSar" placeholder="{{ __('members.profile.fields.amount_sar') }}" class="w-full min-h-10 px-3 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white" />
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <select wire:model="collectMethod" class="w-full min-h-11 px-2 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white">
                                        @foreach (\App\Enums\PaymentMethod::cases() as $m)
                                            <option value="{{ $m->value }}">{{ $m->getLabel() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" wire:model="collectReference" placeholder="{{ __('payments.fields.reference') }}" class="w-full min-h-11 px-2 rounded-lg bg-[#0B0B0E]/80 border border-white/10 text-xs text-white" />
                                </div>
                                <x-filament::button type="submit" size="sm" color="primary" icon="heroicon-o-banknotes" class="w-full">
                                    {{ __('members.profile.actions.record_payment') }}
                                </x-filament::button>
                            </form>
                        </div>
                    @endif

                    {{-- TAB 5: BLOCK / UNBLOCK MEMBER --}}
                    @if ($activeTab === 'status')
                        <form wire:submit="toggleBlock" class="rounded-xl bg-black/25 border border-white/10 p-4 space-y-3">
                            @if ($member->status === \App\Enums\MemberStatus::Blocked)
                                <p class="text-sm text-[#FFB4AA]">{{ __('enums.member_status.blocked') }}: <strong>{{ $member->blocked_reason }}</strong></p>
                                <x-filament::button type="submit" color="success" icon="heroicon-o-lock-open">
                                    {{ __('members.profile.actions.unblock') }}
                                </x-filament::button>
                            @else
                                <label class="block text-xs text-[#AE8883]">{{ __('members.profile.fields.block_reason') }}</label>
                                <input type="text" wire:model="blockReason" class="w-full min-h-11 px-3 rounded-xl bg-[#0B0B0E]/80 border border-white/10 text-sm text-white" />
                                @error('blockReason') <p class="text-xs text-[#E01B1B]">{{ $message }}</p> @enderror
                                <x-filament::button type="submit" color="danger" icon="heroicon-o-lock-closed">
                                    {{ __('members.profile.actions.block') }}
                                </x-filament::button>
                            @endif
                        </form>
                    @endif
                </div>
            @endif
        </div>

        {{-- Right 4 Cols: Live Occupancy Gauge + Currently Inside --}}
        <div class="lg:col-span-4 flex flex-col gap-5">
            @php
                $filledSeg = max(1, min(15, (int) round(($this->occupancy['percent'] / 100) * 15)));
            @endphp
            <div class="volt-glass volt-card volt-card-accent-ice p-5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                        {{ __('checkin.currently_inside') }}
                    </span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase text-emerald-500 dark:text-emerald-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span> LIVE
                    </span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="volt-display text-4xl font-extrabold text-zinc-900 dark:text-white">{{ $this->occupancy['current'] }}</span>
                    <span class="text-sm text-zinc-500 dark:text-[#AE8883]">/ {{ $this->occupancy['capacity'] }} ({{ $this->occupancy['percent'] }}%)</span>
                </div>
                <div class="mt-3 grid gap-1 h-2.5 w-full rounded-full bg-zinc-200 dark:bg-[#0B0B0E]/80 p-0.5 overflow-hidden" style="grid-template-columns: repeat(15, minmax(0, 1fr));">
                    @for ($i = 0; $i < 15; $i++)
                        <div class="h-full rounded-xs transition-all duration-300 {{ $i < $filledSeg ? 'bg-[#00A6E0]' : 'bg-zinc-300 dark:bg-white/10' }}"></div>
                    @endfor
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-red p-5">
                <h3 class="volt-display text-base font-bold uppercase tracking-wider mb-3 text-zinc-900 dark:text-white">
                    {{ __('checkin.active_floor_list') }}
                </h3>
                <div class="divide-y divide-zinc-200 dark:divide-white/10 max-h-96 overflow-y-auto">
                    @forelse ($this->currentlyInside as $entry)
                        <div class="py-2.5 flex items-center justify-between gap-3 hover:bg-white/5 px-2 rounded-lg transition-colors">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-zinc-900 dark:text-white truncate">
                                    {{ $entry->member?->getTranslation('name', app()->getLocale()) }}
                                </div>
                                <div class="text-xs font-mono text-zinc-500 dark:text-[#AE8883]">
                                    {{ $entry->member?->member_code }} · {{ $entry->checked_in_at->format('H:i') }}
                                </div>
                            </div>
                            <x-filament::button size="xs" color="gray" wire:click="checkOut({{ $entry->id }})">
                                {{ __('checkin.actions.checkout') }}
                            </x-filament::button>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 py-4">{{ __('checkin.none_inside') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- CONFIRMATION POPUP: DEDUCT SESSION FROM ADD-ON --}}
    @if ($this->deductAddon)
        @php
            $da = $this->deductAddon;
            $daBefore = $da->remainingSessions();
            $daQty = max(1, (int) $deductQuantity);
            $daAfter = $daBefore !== null ? max(0, $daBefore - $daQty) : null;
        @endphp
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            x-data
            x-on:keydown.escape.window="$wire.closeDeductModal()"
        >
            <div class="w-full max-w-lg rounded-2xl border border-[#E01B1B]/45 bg-white dark:bg-[#141418] p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-widest text-[#E01B1B]">
                            ⚡ {{ __('addons.modals.deduct_title') }}
                        </span>
                        <h3 class="text-lg font-extrabold text-zinc-900 dark:text-white mt-1">
                            {{ $da->addon?->getTranslation('name', app()->getLocale()) }}
                        </h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $da->member?->getTranslation('name', app()->getLocale()) }} · <span class="font-mono">{{ $da->member?->member_code }}</span> · {{ $da->category->getLabel() }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeDeductModal"
                        class="rounded-lg p-1.5 text-zinc-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                        aria-label="{{ __('addons.actions.close') }}"
                    >
                        ✕
                    </button>
                </div>

                {{-- Live Before → After Balance Preview --}}
                <div class="rounded-xl bg-[#E01B1B]/10 border border-[#E01B1B]/30 p-3.5 flex items-center justify-between text-xs">
                    <div>
                        <div class="text-zinc-500 dark:text-zinc-400">{{ __('addons.modals.balance_before') }}</div>
                        <div class="font-mono text-xl font-extrabold text-zinc-900 dark:text-white">
                            {{ $daBefore !== null ? $daBefore.' / '.$da->sessions_total : '∞' }}
                        </div>
                    </div>
                    <span class="text-[#E01B1B] font-bold text-xl">→</span>
                    <div class="text-end">
                        <div class="text-zinc-500 dark:text-zinc-400">{{ __('addons.modals.balance_after') }}</div>
                        <div class="font-mono text-xl font-extrabold {{ $daAfter === 0 ? 'text-amber-500' : 'text-emerald-500 dark:text-emerald-400' }}">
                            {{ $daAfter !== null ? $daAfter.' / '.$da->sessions_total : '∞' }}
                        </div>
                    </div>
                </div>

                <form wire:submit="confirmDeductAddon" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-zinc-700 dark:text-zinc-200 mb-1">
                                {{ __('addons.fields.deduct_quantity') }}
                            </label>
                            <input
                                type="number"
                                wire:model.live="deductQuantity"
                                min="1"
                                max="{{ $daBefore ?? 50 }}"
                                class="w-full min-h-10 px-3 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-sm text-zinc-900 dark:text-white font-mono"
                            />
                            @error('deductQuantity') <p class="text-xs text-[#E01B1B] mt-1">{{ $message }}</p> @enderror
                        </div>

                        @if ($da->category->value === 'classes')
                            <div>
                                <label class="block text-xs font-bold text-zinc-700 dark:text-zinc-200 mb-1">
                                    {{ __('addons.details.select_class') }}
                                </label>
                                <select
                                    wire:model="deductClassId"
                                    class="w-full min-h-10 px-3 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-sm text-zinc-900 dark:text-white"
                                >
                                    <option value="">—</option>
                                    @foreach ($this->availableClasses as $cls)
                                        <option value="{{ $cls->id }}">{{ $cls->getTranslation('name', app()->getLocale()) }} ({{ $cls->starts_at }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    @if ($da->category->value === 'nutrition')
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-600 dark:text-zinc-300 mb-1">{{ __('addons.details.current_weight') }}</label>
                                <input type="number" step="0.1" wire:model="deductWeightKg" class="w-full min-h-10 px-2.5 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-xs text-zinc-900 dark:text-white font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-600 dark:text-zinc-300 mb-1">{{ __('addons.details.body_fat_pct') }}</label>
                                <input type="number" step="0.1" wire:model="deductBodyFatPct" class="w-full min-h-10 px-2.5 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-xs text-zinc-900 dark:text-white font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-600 dark:text-zinc-300 mb-1">{{ __('addons.details.daily_calories') }}</label>
                                <input type="number" wire:model="deductCalories" class="w-full min-h-10 px-2.5 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-xs text-zinc-900 dark:text-white font-mono" />
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-zinc-700 dark:text-zinc-200 mb-1">
                            {{ __('members.fields.notes') }}
                        </label>
                        <textarea
                            wire:model="deductNotes"
                            rows="2"
                            placeholder="{{ __('addons.modals.deduct_notes_placeholder') }}"
                            class="w-full px-3 py-2 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-sm text-zinc-900 dark:text-white"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <x-filament::button type="button" color="gray" wire:click="closeDeductModal">
                            {{ __('addons.actions.close') }}
                        </x-filament::button>
                        <x-filament::button type="submit" color="primary" icon="heroicon-o-check-circle" wire:loading.attr="disabled">
                            {{ __('addons.modals.confirm_deduct') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
