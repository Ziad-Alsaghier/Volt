<div class="space-y-4">
    {{-- Header + Filter Chips --}}
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-zinc-700 dark:text-zinc-200">
                {{ __('addons.sections.usage_history') }}
            </span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-zinc-200 dark:bg-white/10 text-zinc-800 dark:text-white">
                {{ $addon->sessions_total !== null ? $addon->remainingSessions().' / '.$addon->sessions_total : __('addons.fields.unlimited') }}
            </span>
        </div>

        <div class="flex items-center gap-1.5 text-[11px]">
            @php
                $filters = [
                    'all' => __('addons.history.filter_all')." ({$totalCount})",
                    'active' => __('addons.history.filter_active')." ({$activeCount})",
                    'reversed' => __('addons.history.filter_reversed')." ({$reversedCount})",
                ];
            @endphp
            @foreach ($filters as $fk => $fl)
                <button
                    type="button"
                    wire:click="setFilter('{{ $fk }}')"
                    class="px-2.5 py-1 rounded-lg font-bold transition-all cursor-pointer {{ $filter === $fk ? 'bg-[#E01B1B] text-white' : 'bg-zinc-100 dark:bg-white/5 text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-white/10 hover:bg-zinc-200 dark:hover:bg-white/10' }}"
                >
                    {{ $fl }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Timeline Rows --}}
    <div class="space-y-2.5 max-h-[26rem] overflow-y-auto pe-1">
        @forelse ($usages as $usage)
            @php
                $isReversed = $usage->isReversed();
                $isToday = $usage->used_at?->isToday() ?? false;
            @endphp
            <div
                wire:key="usage-row-{{ $usage->id }}"
                class="rounded-xl border p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs transition-colors {{ $isReversed ? 'border-amber-500/40 bg-amber-500/5' : 'border-zinc-200 dark:border-white/10 bg-white dark:bg-black/25 hover:border-zinc-300 dark:hover:border-white/20' }}"
            >
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isReversed)
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-700 dark:text-amber-400 font-bold text-[11px]">
                                +{{ $usage->quantity }} {{ __('addons.fields.reversed_badge') }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-[#E01B1B]/15 text-[#E01B1B] dark:text-[#FFB4AA] font-mono font-bold text-[11px]">
                                -{{ $usage->quantity }} {{ __('addons.fields.session_unit') }}
                            </span>
                        @endif

                        @if ($usage->gymClass)
                            <span class="px-2 py-0.5 rounded-full bg-[#00A6E0]/15 text-[#00A6E0] font-semibold text-[11px]">
                                {{ $usage->gymClass->getTranslation('name', app()->getLocale()) }}
                            </span>
                        @endif

                        <span class="font-mono text-zinc-500 dark:text-zinc-400">
                            {{ $usage->used_at?->format('Y-m-d H:i') }}
                        </span>

                        @if (! $isReversed && $isToday)
                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-bold">
                                {{ __('addons.history.today_badge') }}
                            </span>
                        @endif
                    </div>

                    @if ($usage->notes)
                        <div class="volt-rich-content text-zinc-700 dark:text-zinc-200">
                            {!! \App\Support\SafeHtml::sanitize($usage->notes) !!}
                        </div>
                    @endif

                    @if (is_array($usage->metrics) && $usage->metrics !== [])
                        <div class="flex flex-wrap gap-2 text-emerald-600 dark:text-emerald-400 font-mono text-[11px]">
                            @foreach ($usage->metrics as $mk => $mv)
                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20">
                                    {{ __('addons.detail_keys.'.$mk) !== 'addons.detail_keys.'.$mk ? __('addons.detail_keys.'.$mk) : $mk }}: {{ $mv }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                        <span>{{ __('addons.history.deducted_by') }}: <strong class="text-zinc-700 dark:text-zinc-200">{{ $usage->performer?->name ?? '—' }}</strong></span>
                        @if ($isReversed)
                            <span class="text-amber-700 dark:text-amber-400">
                                · {{ __('addons.history.returned_by') }}: <strong>{{ $usage->reverser?->name ?? '—' }}</strong> ({{ $usage->reversed_at?->format('Y-m-d H:i') }})
                            </span>
                        @endif
                    </div>

                    @if ($isReversed && $usage->reversal_reason)
                        <div class="rounded-lg bg-amber-500/10 border border-amber-500/25 px-2.5 py-1.5 text-[11px] text-amber-800 dark:text-amber-300">
                            <strong>{{ __('addons.fields.reversal_reason') }}:</strong> {{ $usage->reversal_reason }}
                        </div>
                    @endif
                </div>

                @if (! $isReversed && $canInitiateReturn)
                    <div class="shrink-0">
                        <x-filament::button
                            type="button"
                            size="xs"
                            color="warning"
                            outlined
                            icon="heroicon-o-arrow-uturn-left"
                            wire:click="openReturnModal({{ $usage->id }})"
                        >
                            {{ __('addons.actions.return_session') }}
                        </x-filament::button>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 dark:border-white/15 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('addons.messages.no_usages_yet') }}
            </div>
        @endforelse
    </div>

    {{-- INLINE CONFIRMATION POPUP FOR RETURNING A SESSION --}}
    @if ($returningUsage)
        @php
            $beforeBal = $addon->remainingSessions();
            $afterBal = $beforeBal !== null ? $beforeBal + $returningUsage->quantity : null;
        @endphp
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            x-data
            x-on:keydown.escape.window="$wire.closeReturnModal()"
        >
            <div class="w-full max-w-md rounded-2xl border border-amber-500/40 bg-white dark:bg-[#141418] p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-widest text-amber-600 dark:text-amber-400">
                            ↩ {{ __('addons.modals.return_title') }}
                        </span>
                        <h3 class="text-base font-extrabold text-zinc-900 dark:text-white mt-1">
                            {{ $addon->addon?->getTranslation('name', app()->getLocale()) }}
                        </h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $addon->member?->getTranslation('name', app()->getLocale()) }} · {{ $returningUsage->used_at?->format('Y-m-d H:i') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeReturnModal"
                        class="rounded-lg p-1.5 text-zinc-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                        aria-label="{{ __('addons.actions.cancel') }}"
                    >
                        ✕
                    </button>
                </div>

                {{-- Before → After Balance Preview --}}
                <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-3.5 flex items-center justify-between text-xs">
                    <div>
                        <div class="text-zinc-500 dark:text-zinc-400">{{ __('addons.modals.balance_before') }}</div>
                        <div class="font-mono text-lg font-extrabold text-zinc-900 dark:text-white">{{ $beforeBal ?? '∞' }}</div>
                    </div>
                    <span class="text-amber-500 font-bold text-lg">→</span>
                    <div class="text-end">
                        <div class="text-zinc-500 dark:text-zinc-400">{{ __('addons.modals.balance_after') }}</div>
                        <div class="font-mono text-lg font-extrabold text-emerald-500 dark:text-emerald-400">{{ $afterBal ?? '∞' }} (+{{ $returningUsage->quantity }})</div>
                    </div>
                </div>

                <form wire:submit="confirmReturn" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-zinc-700 dark:text-zinc-200 mb-1">
                            {{ __('addons.fields.reversal_reason') }} <span class="text-[#E01B1B]">*</span>
                        </label>
                        <textarea
                            wire:model="returnReason"
                            rows="2"
                            placeholder="{{ __('addons.modals.return_reason_placeholder') }}"
                            class="w-full px-3 py-2 rounded-xl bg-zinc-50 dark:bg-[#0B0B0E] border border-zinc-300 dark:border-white/15 text-sm text-zinc-900 dark:text-white focus:border-amber-500 focus:outline-none"
                        ></textarea>
                        @error('returnReason')
                            <p class="text-xs text-[#E01B1B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($requiresManagerPin)
                        <div class="rounded-xl bg-[#E01B1B]/10 border border-[#E01B1B]/35 p-3 space-y-2">
                            <p class="text-[11px] font-bold text-[#E01B1B] dark:text-[#FFB4AA]">
                                {{ __('addons.modals.pin_required_hint') }}
                            </p>
                            <input
                                type="password"
                                wire:model="managerPin"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                placeholder="{{ __('addons.modals.manager_pin_placeholder') }}"
                                class="w-full min-h-10 px-3 rounded-xl bg-white dark:bg-[#0B0B0E] border border-[#E01B1B]/40 text-sm text-zinc-900 dark:text-white font-mono tracking-widest"
                            />
                            @error('managerPin')
                                <p class="text-xs text-[#E01B1B]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <x-filament::button type="button" color="gray" wire:click="closeReturnModal">
                            {{ __('addons.actions.close') }}
                        </x-filament::button>
                        <x-filament::button type="submit" color="warning" icon="heroicon-o-arrow-uturn-left" wire:loading.attr="disabled">
                            {{ __('addons.modals.confirm_return') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
