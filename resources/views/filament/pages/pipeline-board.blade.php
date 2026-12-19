<x-filament-panels::page>
    @php
        $currency = config('volt.currency_symbol', 'ج.م');
        $pipeline = $this->activePipeline;
    @endphp

    <div
        x-data="{
            draggingLeadId: null,
            dragOverStageId: null,
            startDrag(id) { this.draggingLeadId = id; },
            endDrag() { this.draggingLeadId = null; this.dragOverStageId = null; },
            dropOn(stageId) {
                if (this.draggingLeadId) {
                    $wire.moveCard(this.draggingLeadId, stageId);
                }
                this.endDrag();
            }
        }"
        class="flex flex-col gap-5 volt-fade-in"
    >
        {{-- TOP PIPELINE SWITCHER & FILTER BAR --}}
        <div class="volt-glass volt-card volt-card-accent-red p-4 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-3">
            <div class="flex flex-nowrap overflow-x-auto items-center gap-1.5 max-w-full">
                @foreach ($this->pipelines as $p)
                    <button
                        type="button"
                        wire:click="selectPipeline({{ $p->id }})"
                        class="shrink-0 min-h-10 px-3.5 py-1.5 rounded-xl text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer {{ $pipelineId === $p->id ? 'bg-[#E01B1B] text-white shadow-[0_6px_18px_-4px_rgba(224,27,27,0.65)]' : 'bg-zinc-100 dark:bg-white/5 text-zinc-700 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-white/10' }}"
                    >
                        {{ $p->getTranslation('name', app()->getLocale()) }}
                    </button>
                @endforeach
            </div>

            <div class="w-full xl:w-auto flex flex-wrap items-center gap-2">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('crm.board.search_placeholder') }}"
                    class="min-h-10 flex-1 sm:w-56 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-xs text-zinc-900 dark:text-white"
                />
                <select
                    wire:model.live="temperature"
                    class="min-h-10 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-xs font-bold text-zinc-900 dark:text-white"
                >
                    <option value="">{{ __('crm.board.all_temperatures') }}</option>
                    @foreach ($this->temperatureOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button
                    type="button"
                    wire:click="$set('showQuickLeadModal', true)"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#E01B1B] to-[#B40E0E] hover:from-[#FF3B30] hover:to-[#CF1212] px-4 py-2 text-xs font-bold text-white shadow-md cursor-pointer"
                >
                    + {{ __('crm.actions.quick_lead') }}
                </button>
            </div>
        </div>

        {{-- HORIZONTAL DRAG & DROP KANBAN BOARD --}}
        @if ($pipeline)
            <div class="flex gap-4 overflow-x-auto pb-4 snap-x snap-mandatory">
                @foreach ($pipeline->stages as $stage)
                    @php
                        $cards = $this->leadsByStage[$stage->id] ?? [];
                        $stageTotal = array_sum(array_map(fn ($l) => (int) $l->expected_value_halalas, $cards));
                        $weighted = (int) round($stageTotal * ($stage->probability / 100));
                        $wipExceeded = $stage->wip_limit && count($cards) >= $stage->wip_limit;
                    @endphp

                    <div
                        @dragover.prevent="dragOverStageId = {{ $stage->id }}"
                        @dragleave="if (dragOverStageId === {{ $stage->id }}) dragOverStageId = null"
                        @drop.prevent="dropOn({{ $stage->id }})"
                        :class="dragOverStageId === {{ $stage->id }} ? 'ring-2 ring-[#E01B1B] bg-[#E01B1B]/5' : ''"
                        class="volt-glass w-80 shrink-0 snap-start flex flex-col max-h-[72vh] transition-all"
                    >
                        {{-- Column Header --}}
                        <div class="p-3.5 border-b border-zinc-200 dark:border-white/10 space-y-1.5">
                            <div class="h-1 w-full rounded-full" style="background-color: {{ $stage->color }}"></div>
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <h3 class="text-sm font-extrabold text-zinc-900 dark:text-white truncate">
                                    {{ $stage->getTranslation('name', app()->getLocale()) }}
                                </h3>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-mono font-bold {{ $wipExceeded ? 'bg-[#E01B1B]/20 text-[#FF3B30]' : 'bg-zinc-200 dark:bg-white/10 text-zinc-700 dark:text-zinc-200' }}">
                                    {{ count($cards) }}@if ($stage->wip_limit)/{{ $stage->wip_limit }}@endif
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] font-mono text-zinc-500 dark:text-[#AE8883]">
                                <span>{{ number_format($stageTotal / 100, 0) }} {{ $currency }}</span>
                                <span class="text-[#00A6E0]">{{ $stage->probability }}% · {{ number_format($weighted / 100, 0) }}</span>
                            </div>
                        </div>

                        {{-- Cards List --}}
                        <div class="p-2.5 space-y-2.5 overflow-y-auto flex-1">
                            @forelse ($cards as $lead)
                                @php $rotting = $lead->isRotting(); @endphp
                                <div
                                    draggable="true"
                                    @dragstart="startDrag({{ $lead->id }})"
                                    @dragend="endDrag()"
                                    class="group rounded-xl p-3 bg-white dark:bg-[#14141A] border {{ $rotting ? 'border-[#E01B1B]/70 shadow-[0_0_16px_-6px_rgba(224,27,27,0.6)]' : 'border-zinc-200 dark:border-white/10 hover:border-[#00A6E0]/50' }} cursor-grab active:cursor-grabbing transition-all space-y-2"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <a
                                            href="{{ \App\Filament\Resources\Leads\LeadResource::getUrl('view', ['record' => $lead->id]) }}"
                                            class="font-bold text-sm text-zinc-900 dark:text-white hover:text-[#E01B1B] transition-colors leading-snug"
                                        >
                                            {{ $lead->getTranslation('name', app()->getLocale()) }}
                                        </a>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-black uppercase {{ $lead->temperature->value === 'hot' ? 'bg-[#E01B1B]/20 text-[#FF3B30]' : ($lead->temperature->value === 'warm' ? 'bg-amber-500/20 text-amber-500' : 'bg-[#00A6E0]/20 text-[#00A6E0]') }}">
                                            {{ $lead->score }}
                                        </span>
                                    </div>

                                    <div class="text-[11px] font-mono text-zinc-500 dark:text-[#AE8883]">
                                        {{ $lead->code }} · {{ $lead->phone_e164 }}
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-1.5 pt-1 border-t border-zinc-100 dark:border-white/8 text-[11px]">
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                                            {{ number_format($lead->expected_value_halalas / 100, 0) }} {{ $currency }}
                                        </span>
                                        <span class="text-zinc-500 dark:text-zinc-400 truncate max-w-[120px]">
                                            {{ $lead->owner?->name ?? 'Pool' }}
                                        </span>
                                    </div>

                                    @if ($rotting)
                                        <div class="rounded-lg bg-[#E01B1B]/15 px-2 py-1 text-[10px] font-bold text-[#FF3B30]">
                                            ⚠ {{ __('crm.board.rotting_warning') }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-zinc-300 dark:border-white/10 p-6 text-center text-xs text-zinc-400">
                                    {{ __('crm.board.drop_here') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- QUICK LEAD MODAL (FULL DETAILS) --}}
        @if ($showQuickLeadModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 overflow-y-auto">
                <form wire:submit="createQuickLead" class="volt-glass w-full max-w-xl p-5 sm:p-6 space-y-4 volt-slide-up my-auto">
                    <div class="flex items-center justify-between gap-2 border-b border-zinc-200 dark:border-white/10 pb-3">
                        <h3 class="volt-display text-2xl font-extrabold text-zinc-900 dark:text-white">
                            {{ __('crm.actions.quick_lead') }}
                        </h3>
                        <button type="button" wire:click="$set('showQuickLeadModal', false)" class="text-zinc-400 hover:text-white cursor-pointer" aria-label="Close">✕</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.name_ar') }} *</label>
                            <input type="text" wire:model="quickNameAr" required class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.name_en') }}</label>
                            <input type="text" wire:model="quickNameEn" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.phone') }} *</label>
                            <input type="tel" wire:model="quickPhone" required placeholder="+2010..." class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.national_id') }}</label>
                            <input type="text" wire:model="quickNationalId" placeholder="2990101..." class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm font-mono text-zinc-900 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.email') }}</label>
                            <input type="email" wire:model="quickEmail" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('plans.singular') }}</label>
                            <select wire:model="quickPlanId" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white">
                                <option value="">—</option>
                                @foreach ($this->plans as $plan)
                                    <option value="{{ $plan->id }}">
                                        {{ $plan->getTranslation('name', app()->getLocale()) }} — {{ number_format($plan->price_halalas / 100, 0) }} {{ $currency }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.address') }}</label>
                            <input type="text" wire:model="quickAddress" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('crm.fields.fitness_goal') }}</label>
                            <input type="text" wire:model="quickFitnessGoal" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showQuickLeadModal', false)" class="min-h-10 rounded-xl border border-zinc-300 dark:border-white/15 px-4 text-xs font-bold text-zinc-700 dark:text-zinc-200 cursor-pointer">
                            {{ __('crm.actions.cancel') }}
                        </button>
                        <x-filament::button type="submit" color="primary">
                            {{ __('crm.actions.save_lead') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        @endif

        {{-- MANDATORY LOST REASON MODAL --}}
        @if ($pendingLostLeadId)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
                <form wire:submit="confirmLostMove" class="volt-glass w-full max-w-md p-6 space-y-4 volt-slide-up">
                    <h3 class="volt-display text-2xl font-extrabold text-[#FF3B30]">
                        {{ __('crm.actions.mark_lost') }}
                    </h3>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('crm.fields.lost_reason') }}</label>
                            <select wire:model="selectedLostReasonId" required class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3 text-sm text-zinc-900 dark:text-white">
                                @foreach ($this->lostReasons as $reason)
                                    <option value="{{ $reason->id }}">{{ $reason->getTranslation('name', app()->getLocale()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 dark:text-[#AE8883] mb-1">{{ __('members.fields.notes') }}</label>
                            <textarea wire:model="lostNote" rows="2" class="w-full rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 p-3 text-sm text-zinc-900 dark:text-white"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="cancelLostMove" class="min-h-10 rounded-xl border border-zinc-300 dark:border-white/15 px-4 text-xs font-bold text-zinc-700 dark:text-zinc-200 cursor-pointer">
                            {{ __('crm.actions.cancel') }}
                        </button>
                        <x-filament::button type="submit" color="danger">
                            {{ __('crm.actions.confirm_lost') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-filament-panels::page>
