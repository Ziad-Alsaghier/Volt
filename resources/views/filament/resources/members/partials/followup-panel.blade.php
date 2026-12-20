{{--
    Follow-up cockpit: the last call, the open follow-ups with their owners,
    the sales owner, and the chronological timeline of calls, notes, follow-ups
    and hand-overs. Data comes from ViewMember::getProfileSummary().
--}}
@php
    $nextFollowup = $summary['nextFollowup'] ?? null;
    $lastCall = $summary['lastCall'] ?? null;
    $openFollowups = $summary['openFollowups'] ?? collect();
    $salesOwner = $summary['salesOwner'] ?? null;
    $timeline = $summary['timeline'] ?? [];
    $overdueCount = (int) ($summary['overdueCount'] ?? 0);
    $canLogCall = auth()->user()?->can('create', \App\Models\MemberCall::class) === true;
    $canAssignOwner = auth()->user()?->can('assignSalesOwner', $member) === true;
    $dueScreenUrl = \App\Filament\Resources\MemberFollowups\MemberFollowupResource::getUrl();
@endphp

<div class="volt-glass p-5 space-y-5" data-volt-followup-panel>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#E01B1B]/15 border border-[#E01B1B]/40">
                <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5 text-[#FF3B30]" />
            </span>
            <h2 class="volt-display text-lg font-bold uppercase tracking-wider text-zinc-900 dark:text-white">
                {{ __('followups.profile.panel_title') }}
            </h2>
            @if ($overdueCount > 0)
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#E01B1B]/20 text-[#FFB4AA] border border-[#E01B1B]/40">
                    {{ $overdueCount }} {{ __('followups.profile.overdue_badge') }}
                </span>
            @endif
        </div>

        <a
            href="{{ $dueScreenUrl }}"
            class="inline-flex items-center gap-1.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-bold text-zinc-700 dark:text-zinc-200 transition-colors focus-visible:ring-2 focus-visible:ring-[#E01B1B]"
        >
            {{ __('followups.due_screen') }}
            <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="h-3.5 w-3.5" />
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- NEXT FOLLOW-UP --}}
        <div class="rounded-xl border {{ $nextFollowup && $nextFollowup->isOverdue() ? 'border-[#E01B1B]/60 bg-[#E01B1B]/8' : 'border-[#00A6E0]/40 bg-[#00A6E0]/5' }} p-4 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                    {{ __('followups.profile.next_due') }}
                </span>
                @if ($nextFollowup)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border border-white/15 bg-black/25 text-white">
                        {{ $nextFollowup->state->getLabel() }}
                    </span>
                @endif
            </div>

            @if ($nextFollowup)
                <div class="volt-display text-xl font-extrabold text-zinc-900 dark:text-white">
                    {{ $nextFollowup->due_at?->format('Y-m-d H:i') ?? '—' }}
                </div>
                <div class="text-xs font-semibold text-zinc-700 dark:text-zinc-200 truncate">
                    {{ $nextFollowup->subject }}
                </div>
                <div class="flex items-center justify-between gap-2 text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span class="inline-flex items-center gap-1">
                        <x-filament::icon icon="heroicon-o-user" class="h-3.5 w-3.5" />
                        {{ $nextFollowup->owner?->name ?? __('followups.fields.unassigned') }}
                    </span>
                    <span>{{ $openFollowups->count() }} {{ __('followups.profile.open_count') }}</span>
                </div>
            @else
                <div class="volt-display text-lg font-bold text-emerald-500">{{ __('followups.profile.no_open') }}</div>
                <div class="text-[11px] text-zinc-500 dark:text-[#AE8883]">{{ __('followups.fields.no_due') }}</div>
            @endif
        </div>

        {{-- LAST CALL --}}
        <div class="rounded-xl border border-white/10 bg-white/5 p-4 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                    {{ __('followups.profile.last_call') }}
                </span>
                @if ($lastCall)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border border-white/15 bg-black/25 text-white">
                        {{ $lastCall->outcome->getLabel() }}
                    </span>
                @endif
            </div>

            @if ($lastCall)
                <div class="volt-display text-xl font-extrabold text-zinc-900 dark:text-white">
                    {{ $lastCall->called_at?->format('Y-m-d H:i') ?? '—' }}
                </div>
                <div class="text-xs font-semibold text-zinc-700 dark:text-zinc-200 truncate">{{ $lastCall->subject }}</div>
                <div class="flex items-center justify-between gap-2 text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    <span>{{ $lastCall->direction->getLabel() }}</span>
                    <span>{{ $lastCall->durationLabel() }}</span>
                </div>
            @else
                <div class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ __('calls.profile.no_calls') }}</div>
            @endif
        </div>

        {{-- SALES OWNER --}}
        <div class="rounded-xl border border-white/10 bg-white/5 p-4 space-y-2">
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                {{ __('members.fields.sales_owner') }}
            </span>
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-[#E01B1B] to-[#7A0C0C] text-white text-xs font-extrabold">
                    {{ $salesOwner ? mb_substr($salesOwner->name, 0, 2) : '—' }}
                </span>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                        {{ $salesOwner?->name ?? __('followups.fields.unassigned') }}
                    </div>
                    <div class="text-[11px] text-zinc-500 dark:text-[#AE8883]">
                        {{ $salesOwner?->email ?? ($canAssignOwner ? __('members.profile.actions.assign_owner') : '') }}
                    </div>
                </div>
            </div>
            @if ($canAssignOwner)
                <div class="text-[11px] text-zinc-500 dark:text-[#AE8883]">
                    {{ __('members.profile.actions.assign_owner') }}
                </div>
            @endif
        </div>
    </div>

    {{-- OPEN FOLLOW-UPS --}}
    @if ($openFollowups->isNotEmpty())
        <div class="space-y-2">
            <h3 class="text-[11px] font-extrabold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
                {{ __('followups.profile.open_count') }} ({{ $openFollowups->count() }})
            </h3>
            <ul class="divide-y divide-zinc-200/70 dark:divide-white/10 rounded-xl border border-zinc-200 dark:border-white/10 overflow-hidden">
                @foreach ($openFollowups as $followup)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 text-xs {{ $followup->isOverdue() ? 'bg-[#E01B1B]/8' : 'bg-white/40 dark:bg-white/5' }}">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-1.5 w-1.5 rounded-full {{ $followup->isOverdue() ? 'bg-[#E01B1B]' : 'bg-[#00A6E0]' }} shrink-0"></span>
                            <span class="font-semibold text-zinc-900 dark:text-white truncate">{{ $followup->subject }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-zinc-600 dark:text-zinc-300">
                            <span class="font-mono">{{ $followup->due_at?->format('Y-m-d H:i') ?? '—' }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-black/10 dark:bg-black/30">{{ $followup->owner?->name ?? __('followups.fields.unassigned') }}</span>
                            <span class="px-1.5 py-0.5 rounded border border-white/15">{{ $followup->state->getLabel() }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TIMELINE --}}
    <div class="space-y-2">
        <h3 class="text-[11px] font-extrabold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883]">
            {{ __('followups.profile.timeline') }}
        </h3>

        @if (empty($timeline))
            <p class="text-xs text-zinc-500 dark:text-[#AE8883]">{{ __('followups.profile.timeline_empty') }}</p>
        @else
            <ol class="relative border-s-2 border-zinc-200 dark:border-white/10 ms-2 space-y-3">
                @foreach ($timeline as $item)
                    <li class="ms-4">
                        <span class="absolute -start-[7px] mt-1.5 flex h-3 w-3 items-center justify-center rounded-full border border-white/20 bg-[#0B0B0E]"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider
                                {{ $item['type'] === 'call' ? 'bg-[#00A6E0]/15 text-[#00A6E0] border border-[#00A6E0]/40' : '' }}
                                {{ $item['type'] === 'followup' ? 'bg-[#E01B1B]/15 text-[#FFB4AA] border border-[#E01B1B]/40' : '' }}
                                {{ $item['type'] === 'note' ? 'bg-emerald-500/15 text-emerald-500 border border-emerald-500/40' : '' }}
                                {{ $item['type'] === 'owner_change' ? 'bg-amber-500/15 text-amber-500 border border-amber-500/40' : '' }}">
                                {{ __('followups.timeline.'.$item['type']) }}
                            </span>
                            <span class="text-xs font-bold text-zinc-900 dark:text-white">{{ $item['title'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="text-[10px] font-semibold text-zinc-500 dark:text-[#AE8883]">{{ $item['badge'] }}</span>
                            @endif
                            <span class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono">
                                {{ $item['at']?->format('Y-m-d H:i') ?? '—' }}
                            </span>
                        </div>
                        @if (! empty($item['body']))
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-300 mt-0.5">{{ $item['body'] }}</p>
                        @endif
                        @if (! empty($item['actor']) || ! empty($item['meta']))
                            <p class="text-[10px] text-zinc-500 dark:text-zinc-400 mt-0.5">
                                @if (! empty($item['actor']))
                                    {{ __('followups.timeline.by', ['name' => $item['actor']]) }}
                                @endif
                                @if (! empty($item['meta']))
                                    · {{ $item['meta'] }}
                                @endif
                            </p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
