<x-filament-panels::page>
    @php
        $summary = $this->getProfileSummary();
        $member = $summary['member'];
        $sub = $summary['sub'];
        $plan = $summary['plan'];
        $activeFreeze = $summary['activeFreeze'];
        $pendingFreeze = $summary['pendingFreeze'];
    @endphp

    <div class="flex flex-col gap-6 volt-fade-in">
        {{-- HERO COMMAND COCKPIT CARD --}}
        <div class="volt-glass relative overflow-hidden">
            {{-- Top Kinetic Red-to-Ice Bevel Strip --}}
            <div class="h-1 w-full bg-gradient-to-r rtl:bg-gradient-to-l from-[#E01B1B] via-[#00A6E0] to-transparent" aria-hidden="true"></div>

            <div class="p-4 sm:p-6 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-5 sm:gap-6">
                {{-- Identity Block --}}
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-5 min-w-0 w-full xl:w-auto">
                    <div class="relative shrink-0">
                        <div class="flex h-16 w-16 sm:h-24 sm:w-24 items-center justify-center rounded-2xl bg-gradient-to-br from-[#E01B1B] to-[#7A0C0C] text-white font-extrabold text-xl sm:text-3xl shadow-[0_10px_28px_-6px_rgba(224,27,27,0.55)] border border-white/15">
                            {{ mb_substr($member->getTranslation('name', app()->getLocale()), 0, 2) }}
                        </div>
                        <span class="absolute -bottom-1.5 -end-1.5 flex h-7 w-7 items-center justify-center rounded-lg bg-[#0B0B0E] border border-white/15 text-xs font-bold">
                            @if ($member->status->value === 'frozen')
                                <span class="h-2.5 w-2.5 rounded-full bg-[#00A6E0] animate-pulse"></span>
                            @elseif ($member->status->value === 'blocked' || $member->status->value === 'expired')
                                <span class="h-2.5 w-2.5 rounded-full bg-[#E01B1B]"></span>
                            @else
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            @endif
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#E01B1B]/20 text-[#FFB4AA] border border-[#E01B1B]/40">
                                {{ $plan?->getTranslation('name', app()->getLocale()) ?? __('members.profile.no_plan') }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border {{ $member->status->value === 'frozen' ? 'border-[#00A6E0]/50 bg-[#00A6E0]/15 text-[#00A6E0]' : ($member->status->value === 'active' ? 'border-emerald-500/50 bg-emerald-500/15 text-emerald-400' : 'border-[#E01B1B]/50 bg-[#E01B1B]/15 text-[#E01B1B]') }}">
                                {{ $member->status->getLabel() }}
                            </span>
                            <span class="text-xs text-zinc-500 dark:text-[#AE8883]">
                                {{ $member->branch?->getTranslation('name', app()->getLocale()) }}
                            </span>
                        </div>

                        <h1 class="volt-display text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-zinc-900 dark:text-white leading-tight break-words">
                            {{ $member->getTranslation('name', app()->getLocale()) }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-3 text-xs text-zinc-600 dark:text-zinc-300">
                            <span class="font-mono font-bold px-2 py-0.5 rounded bg-black/25 border border-white/10 text-zinc-900 dark:text-white">
                                {{ $member->member_code }}
                            </span>
                            <span>{{ $member->phone }}</span>
                            @if ($member->email)
                                <span>· {{ $member->email }}</span>
                            @endif
                            @if ($summary['whatsappUrl'])
                                <a
                                    href="{{ $summary['whatsappUrl'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/40 px-2.5 py-0.5 text-[11px] font-bold text-emerald-400 transition-colors"
                                >
                                    WhatsApp ↗
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Radial Days Remaining Ring + Scannable Local QR Code --}}
                <div class="flex flex-wrap items-center gap-3 sm:gap-4 w-full xl:w-auto justify-between xl:justify-end">
                    <div class="flex flex-1 sm:flex-initial items-center gap-3 rounded-xl bg-black/25 border border-white/10 px-3.5 sm:px-4 py-2.5 sm:py-3">
                        <div class="relative h-16 w-16 flex items-center justify-center shrink-0">
                            <svg class="h-16 w-16 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
                                <circle cx="24" cy="24" r="20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="4" />
                                <circle
                                    cx="24" cy="24" r="20" fill="none"
                                    stroke="{{ $member->status->value === 'frozen' ? '#00A6E0' : '#E01B1B' }}"
                                    stroke-width="4"
                                    stroke-dasharray="125.6"
                                    stroke-dashoffset="{{ $summary['ringOffset'] }}"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <span class="absolute text-xs font-extrabold text-zinc-900 dark:text-white">{{ $summary['daysPct'] }}%</span>
                        </div>
                        <div>
                            <div class="volt-display text-2xl font-extrabold text-zinc-900 dark:text-white leading-none">
                                {{ $summary['daysLeft'] }}
                            </div>
                            <div class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-[#AE8883] mt-0.5">
                                {{ __('checkin.days_left') }}
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-2 border border-white/15 shadow-lg" title="{{ $member->member_code }}">
                        <div class="h-16 w-16 [&>svg]:h-full [&>svg]:w-full">
                            {!! $summary['qrSvg'] !!}
                        </div>
                    </div>

                    @if (config('zetech.character_3d.enabled'))
                    <button
                        type="button"
                        x-data="{ payload: @js(\App\Support\VoltCharacter3D::forMember($member)) }"
                        @click="$dispatch('open-volt-3d', { payload })"
                        class="inline-flex min-h-16 flex-col items-center justify-center gap-1 rounded-xl border border-red-500/40 bg-gradient-to-br from-[#E01B1B]/25 to-[#00A6E0]/15 px-3.5 py-2 text-xs font-extrabold text-white shadow-lg transition hover:scale-105 hover:border-red-400 hover:from-[#E01B1B]/40"
                        title="{{ __('character3d.open_modal') }}"
                    >
                        <x-filament::icon icon="heroicon-o-cube-transparent" class="h-5 w-5 text-[#FF3B30]" />
                        <span class="font-mono text-[10px] tracking-widest">3D</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>

        @if (config('zetech.character_3d.enabled'))
        {{-- LIVE 3D MEMBER CHARACTER STUDIO --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <div class="lg:col-span-5">
                <x-volt-3d-card :payload="\App\Support\VoltCharacter3D::forMember($member)" height="320px" />
            </div>
            <div class="lg:col-span-7 volt-glass p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-red-500/35 bg-red-500/12 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-red-400">
                            {{ __('character3d.title') }}
                        </span>
                        <span class="rounded-full border border-sky-500/35 bg-sky-500/12 px-2.5 py-0.5 text-[10px] font-bold text-sky-400">
                            {{ $member->gender?->value === 'female' ? __('character3d.gender.female') : __('character3d.gender.male') }}
                        </span>
                    </div>
                    <h2 class="mt-2 volt-display text-2xl font-extrabold text-zinc-900 dark:text-white">
                        {{ $member->getTranslation('name', app()->getLocale()) }}
                    </h2>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-[#AE8883]">
                        {{ __('character3d.drag_hint') }}
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach (\App\Support\VoltCharacter3D::forMember($member)['stats'] as $st)
                        <div class="rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-black/30 p-3">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $st['label'] }}</div>
                            <div class="mt-1 truncate text-sm font-extrabold text-zinc-900 dark:text-white">{{ $st['value'] }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        x-data="{ payload: @js(\App\Support\VoltCharacter3D::forMember($member)) }"
                        @click="$dispatch('open-volt-3d', { payload })"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#E01B1B] hover:bg-[#FF3B30] px-4 py-2 text-xs font-extrabold text-white shadow-lg shadow-red-600/25 transition"
                    >
                        <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
                        <span>{{ __('character3d.open_modal') }}</span>
                    </button>
                </div>
            </div>
        </div>

        @endif

        {{-- BODY MEASUREMENTS (member data, independent of the 3D studio) --}}
        @php
            $measureFields = [
                'height_cm' => __('character3d.measurements.height_cm'),
                'weight_kg' => __('character3d.measurements.weight_kg'),
                'body_fat_pct' => __('character3d.measurements.body_fat_pct'),
                'muscle_mass_kg' => __('character3d.measurements.muscle_mass_kg'),
                'neck_cm' => __('character3d.measurements.neck_cm'),
                'shoulder_cm' => __('character3d.measurements.shoulder_cm'),
                'chest_cm' => __('character3d.measurements.chest_cm'),
                'waist_cm' => __('character3d.measurements.waist_cm'),
                'hips_cm' => __('character3d.measurements.hips_cm'),
                'thigh_cm' => __('character3d.measurements.thigh_cm'),
                'calf_cm' => __('character3d.measurements.calf_cm'),
            ];
        @endphp
        <div class="volt-glass p-5" dusk="member-measurements">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="volt-display text-lg font-extrabold text-zinc-900 dark:text-white">
                        {{ __('members.sections.measurements') }}
                    </h2>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-[#AE8883]">
                        {{ __('members.sections.measurements_desc') }}
                    </p>
                </div>
                <a
                    href="{{ \App\Filament\Resources\Members\MemberResource::getUrl('edit', ['record' => $member]) }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-zinc-900 transition hover:bg-white/15 dark:text-white"
                >
                    <x-filament::icon icon="heroicon-o-pencil-square" class="h-4 w-4" />
                    <span>{{ __('members.profile.actions.edit') }}</span>
                </a>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($measureFields as $field => $label)
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-white/10 dark:bg-black/30">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
                        <div class="mt-1 font-mono text-sm font-extrabold text-zinc-900 dark:text-white">
                            {{ $member->{$field} !== null ? rtrim(rtrim(number_format((float) $member->{$field}, 1), '0'), '.') : '—' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- STATUS BANNERS (Blocked or Frozen) --}}
        @if ($member->status->value === 'blocked')
            <div class="rounded-xl border-2 border-[#E01B1B]/70 bg-[#E01B1B]/12 p-4 flex items-center justify-between gap-3 volt-slide-up">
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-widest text-[#E01B1B]">{{ __('enums.member_status.blocked') }}</div>
                    <div class="text-sm font-semibold text-white mt-0.5">{{ $member->blocked_reason ?: __('enums.denial_reason.blocked') }}</div>
                </div>
            </div>
        @endif

        @if ($activeFreeze || $pendingFreeze)
            @php $bannerFreeze = $activeFreeze ?? $pendingFreeze; @endphp
            <div class="rounded-xl border border-[#00A6E0]/60 bg-[#00A6E0]/12 p-4 flex flex-wrap items-center justify-between gap-3 volt-slide-up">
                <div class="flex items-center gap-3">
                    <span class="h-3 w-3 rounded-full bg-[#00A6E0] animate-pulse"></span>
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-widest text-[#00A6E0]">
                            {{ $bannerFreeze->status->getLabel() }}
                        </div>
                        <div class="text-sm font-semibold text-zinc-900 dark:text-white">
                            {{ $bannerFreeze->starts_at->format('Y-m-d') }} → {{ $bannerFreeze->ends_at->format('Y-m-d') }} ({{ $bannerFreeze->days }} {{ __('enums.duration_unit.days') }})
                        </div>
                    </div>
                </div>
                <span class="font-mono text-xs px-3 py-1 rounded-full bg-black/30 text-[#7BD0FF]">
                    {{ $bannerFreeze->fee_waived ? __('freeze.fields.fee_waived') : number_format($bannerFreeze->fee_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م') }}
                </span>
            </div>
        @endif

        {{-- 4 GLASS TELEMETRY CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 volt-stagger">
            <div class="volt-glass volt-card volt-card-accent-red p-4 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('subscriptions.singular') }}</div>
                <div class="font-bold text-base text-zinc-900 dark:text-white">{{ $plan?->getTranslation('name', app()->getLocale()) ?? '—' }}</div>
                <div class="text-xs text-zinc-500 dark:text-[#AE8883]">
                    {{ $sub?->ends_at ? __('subscriptions.fields.ends_at').': '.$sub->ends_at->format('Y-m-d') : '—' }}
                </div>
                @if ($sub && $sub->sessions_total !== null)
                    <div class="text-xs font-bold text-emerald-400">
                        {{ __('plans.fields.sessions_count') }}: {{ $sub->remainingSessions() }} / {{ $sub->sessions_total }}
                    </div>
                @endif
            </div>

            <div class="volt-glass volt-card volt-card-accent-ice p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-widest text-[#00A6E0]">{{ __('invitations.plural') }}</div>
                <div class="flex items-baseline gap-2">
                    <span class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $summary['remainingInvites'] }}</span>
                    <span class="text-xs text-zinc-500 dark:text-[#AE8883]">/ {{ $summary['totalInvites'] }} {{ __('invitations.remaining') }}</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                    <div class="h-full bg-[#00A6E0]" style="width: {{ $summary['totalInvites'] > 0 ? round(($summary['remainingInvites'] / $summary['totalInvites']) * 100) : 0 }}%"></div>
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-red p-4 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('payments.plural') }}</div>
                <div class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $summary['totalPaidSar'] }} <span class="text-sm font-normal text-[#AE8883]">{{ config('volt.currency_symbol', 'ج.م') }}</span></div>
                <div class="text-xs {{ ($sub?->balance_halalas ?? 0) > 0 ? 'text-[#E01B1B] font-bold' : 'text-emerald-400' }}">
                    {{ __('subscriptions.fields.balance') }}: {{ $summary['balanceSar'] }} {{ config('volt.currency_symbol', 'ج.م') }}
                </div>
            </div>

            <div class="volt-glass volt-card volt-card-accent-ice p-4 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">{{ __('checkin.plural') }}</div>
                <div class="volt-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $summary['totalVisits'] }}</div>
                <div class="text-xs text-zinc-500 dark:text-[#AE8883]">
                    {{ __('members.profile.joined') }}: {{ $member->created_at?->format('Y-m-d') }}
                </div>
            </div>
        </div>

        {{-- FOLLOW-UP COCKPIT: last call, open follow-ups, owner, timeline --}}
        @include('filament.resources.members.partials.followup-panel', ['summary' => $summary, 'member' => $member])

        {{-- ACTIVE ADD-ONS COCKPIT (Classes / Coaching / Nutrition) --}}
        @if ($summary['memberAddons']->isNotEmpty())
            <div class="volt-glass p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                        {{ __('addons.plural') }} ({{ $summary['memberAddons']->count() }})
                    </h2>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#00A6E0]">
                        Classes · Coaching · Nutrition
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($summary['memberAddons'] as $ma)
                        @php
                            $rem = $ma->remainingSessions();
                            $pct = $ma->sessions_total ? (int) round((($rem ?? 0) / max(1, $ma->sessions_total)) * 100) : 100;
                            $accent = match ($ma->category->value) {
                                'coaching' => 'border-[#E01B1B]/40 bg-[#E01B1B]/5',
                                'nutrition' => 'border-emerald-500/40 bg-emerald-500/5',
                                'classes' => 'border-[#00A6E0]/40 bg-[#00A6E0]/5',
                                default => 'border-white/10 bg-white/5',
                            };
                        @endphp
                        <div class="rounded-xl border {{ $accent }} p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-400">
                                        {{ $ma->category->getLabel() }} · {{ $ma->code }}
                                    </div>
                                    <div class="font-bold text-sm text-zinc-900 dark:text-white truncate">
                                        {{ $ma->addon?->getTranslation('name', app()->getLocale()) }}
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border border-white/15 bg-black/25 text-white shrink-0">
                                    {{ $ma->status->getLabel() }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="text-zinc-400">{{ $ma->trainer?->name ?? __('addons.fields.no_trainer') }}</span>
                                <span class="font-mono font-bold text-zinc-900 dark:text-white">
                                    {{ $ma->sessions_total !== null ? "{$rem} / {$ma->sessions_total}" : __('addons.fields.unlimited') }}
                                </span>
                            </div>

                            <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                                <div class="h-full {{ $ma->category->value === 'nutrition' ? 'bg-emerald-400' : ($ma->category->value === 'classes' ? 'bg-[#00A6E0]' : 'bg-[#E01B1B]') }}" style="width: {{ $pct }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-zinc-400">
                                <span>{{ __('subscriptions.fields.ends_at') }}: {{ $ma->ends_at?->format('Y-m-d') ?? '—' }}</span>
                                @if ($ma->balance_halalas > 0)
                                    <span class="text-[#E01B1B] font-bold">{{ __('subscriptions.fields.balance') }}: {{ number_format($ma->balance_halalas / 100, 2) }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- TYPED RICH NOTES & GUIDELINES (Nutrition / Workout / Health / Alerts) --}}
        @if ($summary['richNotes']->isNotEmpty())
            <div class="volt-glass p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                        {{ __('notes.plural') }} ({{ $summary['richNotes']->count() }})
                    </h2>
                    <span class="text-[11px] font-semibold text-zinc-500 dark:text-[#AE8883]">
                        {{ __('notes.pinned_first_hint') }}
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($summary['richNotes'] as $note)
                        <div class="rounded-xl border {{ $note->type->value === 'reception_alert' ? 'border-[#E01B1B]/60 bg-[#E01B1B]/8' : ($note->type->value === 'nutrition_guidelines' ? 'border-emerald-500/40 bg-emerald-500/5' : ($note->is_pinned ? 'border-amber-500/40 bg-amber-500/5' : 'border-zinc-200 dark:border-white/10 bg-zinc-50/70 dark:bg-white/5')) }} p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-wider">
                                        <span class="px-2 py-0.5 rounded-full bg-black/15 dark:bg-black/30 text-zinc-700 dark:text-zinc-200">
                                            {{ $note->type->getLabel() }}
                                        </span>
                                        @if ($note->is_pinned)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-600 dark:text-amber-400">
                                                {{ __('notes.fields.pinned_badge') }}
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="font-bold text-sm text-zinc-900 dark:text-white mt-1.5">{{ $note->title }}</h3>
                                </div>
                                <span class="text-[10px] text-zinc-500 dark:text-zinc-400 shrink-0">{{ $note->created_at?->format('Y-m-d') }}</span>
                            </div>
                            <div class="volt-rich-content text-zinc-800 dark:text-zinc-200 border-t border-zinc-200 dark:border-white/10 pt-2">
                                {!! $note->safeContent() !!}
                            </div>
                            <div class="text-[10px] text-zinc-500 dark:text-zinc-400 flex items-center justify-between pt-1">
                                <span>{{ $note->author?->name ?? '—' }}</span>
                                @if ($note->memberAddon)
                                    <span class="font-mono">{{ $note->memberAddon->code }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- PACKAGE FEATURES & PERSONAL DETAILS GRID --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-5 volt-glass p-5 space-y-4">
                <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                    {{ __('plans.feature_plural') }}
                </h2>
                @if ($plan && $plan->features->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($plan->features as $feature)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-white/5 border border-white/10 text-zinc-900 dark:text-zinc-100">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                {{ $feature->getTranslation('name', app()->getLocale()) }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-zinc-500 dark:text-[#AE8883]">—</p>
                @endif
            </div>

            <div class="lg:col-span-7 volt-glass p-5 space-y-4">
                <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                    {{ __('members.sections.identity') }} &amp; {{ __('members.sections.contact') }}
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-xs">
                    <div>
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.gender') }}</dt>
                        <dd class="font-semibold text-zinc-900 dark:text-white mt-0.5">{{ $member->gender?->getLabel() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.birth_date') }}</dt>
                        <dd class="font-semibold text-zinc-900 dark:text-white mt-0.5">{{ $member->birth_date?->format('Y-m-d') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.national_id') }}</dt>
                        <dd class="font-mono font-semibold text-zinc-900 dark:text-white mt-0.5">{{ $member->national_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.emergency_contact_name') }}</dt>
                        <dd class="font-semibold text-zinc-900 dark:text-white mt-0.5">
                            {{ $member->emergency_contact_name ?: '—' }}
                            @if ($member->emergency_contact_phone)
                                <span class="font-mono text-[#AE8883]">({{ $member->emergency_contact_phone }})</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.health_notes') }}</dt>
                        <dd class="volt-rich-content text-amber-600 dark:text-amber-400 mt-1">
                            @if (filled($member->health_notes))
                                {!! \App\Support\SafeHtml::sanitize($member->health_notes) !!}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.notes') }}</dt>
                        <dd class="volt-rich-content text-zinc-700 dark:text-zinc-200 mt-1">
                            @if (filled($member->notes))
                                {!! \App\Support\SafeHtml::sanitize($member->notes) !!}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- 5 RELATION MANAGER TABS (Subscriptions, Freezes, Invitations, Payments, Check-Ins) --}}
        {{ $this->content }}
    </div>
</x-filament-panels::page>
