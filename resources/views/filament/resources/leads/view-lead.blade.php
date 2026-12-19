<x-filament-panels::page>
    @php
        $data = $this->getProfileData();
        $lead = $data['lead'];
        $currency = $data['currency'];
        $snippets = $data['snippets'];
        $ringOffset = round(125.6 - (125.6 * min(100, $lead->score) / 100), 1);
    @endphp

    <div
        x-data="{
            copiedId: null,
            copyText(id, text) {
                navigator.clipboard.writeText(text);
                this.copiedId = id;
                window.dispatchEvent(new CustomEvent('volt-toast', {
                    detail: { type: 'info', title: @js(__('crm.messages.snippet_copied')), message: text.slice(0, 70) + '...' }
                }));
                setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 2000);
            }
        }"
        class="flex flex-col gap-6 volt-fade-in"
    >
        {{-- HERO LEAD 360° BANNER --}}
        <div class="volt-glass relative overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r rtl:bg-gradient-to-l from-[#E01B1B] via-[#00A6E0] to-transparent"></div>
            <div class="p-4 sm:p-6 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 min-w-0">
                    <div class="flex h-16 w-16 sm:h-20 sm:w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#E01B1B] to-[#7A0C0C] text-white font-extrabold text-2xl shadow-lg border border-white/15">
                        {{ mb_substr($lead->getTranslation('name', app()->getLocale()), 0, 2) }}
                    </div>
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border border-[#00A6E0]/50 bg-[#00A6E0]/15 text-[#00A6E0]">
                                {{ $lead->stage?->getTranslation('name', app()->getLocale()) }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $lead->temperature->value === 'hot' ? 'bg-[#E01B1B]/20 text-[#FF3B30] border border-[#E01B1B]/40' : ($lead->temperature->value === 'warm' ? 'bg-amber-500/20 text-amber-500 border border-amber-500/40' : 'bg-[#00A6E0]/15 text-[#00A6E0] border border-[#00A6E0]/35') }}">
                                {{ $lead->temperature->getLabel() }}
                            </span>
                            @if ($lead->isRotting())
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E01B1B]/20 text-[#FF3B30]">
                                    ⚠ {{ __('crm.board.rotting_warning') }}
                                </span>
                            @endif
                            @if ($data['memberUrl'])
                                <a href="{{ $data['memberUrl'] }}" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 hover:underline">
                                    ✓ {{ __('crm.fields.converted_member') }} ({{ $lead->convertedMember->member_code }}) ↗
                                </a>
                            @endif
                        </div>

                        <h1 class="volt-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-zinc-900 dark:text-white leading-tight">
                            {{ $lead->getTranslation('name', app()->getLocale()) }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-3 text-xs font-mono text-zinc-500 dark:text-[#AE8883]">
                            <span class="rounded bg-black/20 px-2 py-0.5 text-zinc-900 dark:text-white font-bold">{{ $lead->code }}</span>
                            <span>{{ $lead->phone_e164 }}</span>
                            @if ($lead->email) <span>· {{ $lead->email }}</span> @endif
                            <span>· {{ $lead->owner?->name ?? 'Pool' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Score Radial Ring --}}
                <div class="flex items-center gap-3 rounded-xl bg-black/25 border border-white/10 px-4 py-3">
                    <div class="relative h-16 w-16 flex items-center justify-center shrink-0">
                        <svg class="h-16 w-16 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
                            <circle cx="24" cy="24" r="20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="4" />
                            <circle cx="24" cy="24" r="20" fill="none" stroke="#E01B1B" stroke-width="4" stroke-dasharray="125.6" stroke-dashoffset="{{ $ringOffset }}" stroke-linecap="round" />
                        </svg>
                        <span class="absolute text-sm font-extrabold text-zinc-900 dark:text-white">{{ $lead->score }}</span>
                    </div>
                    <div>
                        <div class="volt-display text-2xl font-extrabold text-zinc-900 dark:text-white leading-none">
                            {{ number_format($lead->expected_value_halalas / 100, 0) }} <span class="text-xs text-[#AE8883]">{{ $currency }}</span>
                        </div>
                        <div class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-[#AE8883] mt-0.5">
                            {{ __('crm.fields.expected_value') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Stage Progress Stepper --}}
            @if ($lead->pipeline?->stages)
                <div class="px-4 sm:px-6 pb-4 flex flex-nowrap overflow-x-auto gap-1.5">
                    @foreach ($lead->pipeline->stages as $st)
                        <div class="shrink-0 flex-1 min-w-[90px] rounded-lg px-2.5 py-1.5 text-center text-[11px] font-bold border {{ $st->id === $lead->stage_id ? 'bg-[#E01B1B] text-white border-[#FF3B30] shadow-md' : ($st->sort_order < ($lead->stage?->sort_order ?? 0) ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30' : 'bg-zinc-100 dark:bg-white/5 text-zinc-500 border-zinc-200 dark:border-white/10') }}">
                            {{ $st->getTranslation('name', app()->getLocale()) }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- TAB SWITCHER --}}
        <div class="flex flex-nowrap overflow-x-auto gap-2 border-b border-zinc-200 dark:border-white/10 pb-3">
            @foreach ([
                'details' => __('crm.tabs.details'),
                'timeline' => __('crm.tabs.timeline').' ('.$lead->activities->count().')',
                'offers' => __('crm.tabs.offers').' ('.$lead->offers->count().')',
                'snippets' => __('crm.tabs.snippets'),
                'ownership' => __('crm.tabs.ownership'),
            ] as $tKey => $tLabel)
                <button
                    type="button"
                    wire:click="setTab('{{ $tKey }}')"
                    class="shrink-0 min-h-10 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === $tKey ? 'bg-[#E01B1B] text-white shadow-md' : 'bg-zinc-100 dark:bg-white/5 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-white/10' }}"
                >
                    {{ $tLabel }}
                </button>
            @endforeach
        </div>

        {{-- TAB 0: FULL LEAD PROFILE DETAILS (SYNCED WITH MEMBER) --}}
        @if ($activeTab === 'details')
            <div class="volt-glass volt-card volt-card-accent-ice p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="volt-display text-xl font-extrabold uppercase text-zinc-900 dark:text-white">
                        {{ __('crm.tabs.details') }}
                    </h2>
                    @if ($lead->converted_member_id)
                        <span class="rounded-full bg-emerald-500/15 border border-emerald-500/40 px-3 py-0.5 text-[11px] font-bold text-emerald-500 dark:text-emerald-400">
                            ⇄ {{ __('crm.messages.synced_with_member') }}
                        </span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.national_id') }}</dt>
                        <dd class="font-mono font-bold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->national_id ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.phone') }}</dt>
                        <dd class="font-mono font-bold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->phone_e164 }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('crm.fields.secondary_phone') }}</dt>
                        <dd class="font-mono font-bold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->secondary_phone ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.email') }}</dt>
                        <dd class="font-semibold text-sm text-zinc-900 dark:text-white mt-1 break-all">{{ $lead->email ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.birth_date') }}</dt>
                        <dd class="font-mono font-semibold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->birth_date?->format('Y-m-d') ?? '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.gender') }}</dt>
                        <dd class="font-semibold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->gender?->getLabel() ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3 rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.address') }}</dt>
                        <dd class="font-semibold text-sm text-zinc-900 dark:text-white mt-1">{{ $lead->address ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.emergency_contact_name') }}</dt>
                        <dd class="font-semibold text-sm text-zinc-900 dark:text-white mt-1">
                            {{ $lead->emergency_contact_name ?: '—' }}
                            @if ($lead->emergency_contact_phone)
                                <span class="font-mono text-xs text-[#AE8883] ms-1">({{ $lead->emergency_contact_phone }})</span>
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('crm.fields.fitness_goal') }}</dt>
                        <dd class="font-semibold text-sm text-[#00A6E0] mt-1">{{ $lead->fitness_goal ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3">
                        <dt class="text-zinc-500 dark:text-[#AE8883]">{{ __('members.fields.health_notes') }}</dt>
                        <dd class="volt-rich-content text-sm text-amber-600 dark:text-amber-400 mt-1">
                            @if (filled($lead->health_notes))
                                {!! \App\Support\SafeHtml::sanitize($lead->health_notes) !!}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        @endif

        {{-- TAB 1: TIMELINE --}}
        @if ($activeTab === 'timeline')
            <div class="volt-glass p-5 space-y-3">
                @forelse ($lead->activities as $act)
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-[#E01B1B]/15 px-2.5 py-0.5 text-[10px] font-bold uppercase text-[#FF3B30]">
                                    {{ $act->type->getLabel() }}
                                </span>
                                @if ($act->channel_label)
                                    <span class="rounded-full bg-[#00A6E0]/15 px-2 py-0.5 text-[10px] font-bold text-[#00A6E0]">{{ $act->channel_label }}</span>
                                @endif
                                @if ($act->outcome)
                                    <span class="text-[11px] font-bold text-emerald-500">{{ $act->outcome }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-zinc-900 dark:text-white">{{ $act->summary }}</p>
                        </div>
                        <div class="text-[11px] font-mono text-zinc-500 dark:text-[#AE8883] shrink-0 text-end">
                            <div>{{ $act->user?->name ?? 'System' }}</div>
                            <div>{{ $act->occurred_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 text-center py-6">—</p>
                @endforelse
            </div>
        @endif

        {{-- TAB 2: OFFERS --}}
        @if ($activeTab === 'offers')
            <div class="volt-glass p-5 space-y-3">
                @forelse ($lead->offers as $offer)
                    <div class="rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-[#00A6E0]">{{ $offer->number }}</span>
                                <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-bold uppercase">{{ $offer->status->getLabel() }}</span>
                            </div>
                            <div class="font-bold text-sm text-zinc-900 dark:text-white mt-1">
                                {{ $offer->plan?->getTranslation('name', app()->getLocale()) }} —
                                <span class="text-emerald-500">{{ number_format($offer->total_halalas / 100, 2) }} {{ $currency }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($offer->status->value === 'pending_approval')
                                <x-filament::button size="xs" color="success" wire:click="approveOffer({{ $offer->id }})">
                                    {{ __('crm.actions.approve_offer') }}
                                </x-filament::button>
                            @endif
                            @if ($offer->status->value === 'approved')
                                <x-filament::button size="xs" color="info" wire:click="markOfferSent({{ $offer->id }})">
                                    {{ __('crm.actions.mark_sent') }}
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 text-center py-6">—</p>
                @endforelse
            </div>
        @endif

        {{-- TAB 3: REPLY SNIPPETS (COPY TO CLIPBOARD ONLY — NO EXTERNAL MESSAGING) --}}
        @if ($activeTab === 'snippets')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($snippets as $snippet)
                    @php
                        $resolved = str_replace(
                            ['{name}', '{plan}'],
                            [$lead->getTranslation('name', app()->getLocale()), $lead->interestPlan?->getTranslation('name', app()->getLocale()) ?? 'VOLT GYM'],
                            (string) $snippet->getTranslation('body', app()->getLocale()),
                        );
                    @endphp
                    <div class="volt-glass p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-bold text-sm text-zinc-900 dark:text-white">{{ $snippet->title }}</h3>
                            <button
                                type="button"
                                @click="copyText({{ $snippet->id }}, @js($resolved))"
                                class="inline-flex min-h-8 items-center rounded-lg bg-[#00A6E0]/15 hover:bg-[#00A6E0] text-[#00A6E0] hover:text-white px-3 py-1 text-xs font-bold transition-colors cursor-pointer"
                            >
                                <span x-show="copiedId !== {{ $snippet->id }}">{{ __('crm.actions.copy_script') }}</span>
                                <span x-show="copiedId === {{ $snippet->id }}">✓ {{ __('crm.actions.copied') }}</span>
                            </button>
                        </div>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line">{{ $resolved }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- TAB 4: OWNERSHIP HISTORY --}}
        @if ($activeTab === 'ownership')
            <div class="volt-glass p-5 space-y-2.5">
                @forelse ($lead->ownerHistories as $h)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-zinc-200 dark:border-white/10 text-xs">
                        <div>
                            <span class="font-bold text-zinc-500">{{ $h->fromUser?->name ?? 'Pool' }}</span>
                            <span class="text-[#00A6E0] mx-1">→</span>
                            <span class="font-bold text-zinc-900 dark:text-white">{{ $h->toUser?->name ?? 'Pool' }}</span>
                            @if ($h->reason) <span class="text-zinc-500 ms-2">({{ $h->reason }})</span> @endif
                        </div>
                        <span class="font-mono text-zinc-500">{{ $h->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 text-center py-6">—</p>
                @endforelse
            </div>
        @endif
    </div>
</x-filament-panels::page>
