<div class="space-y-5 text-sm">
    {{-- Header Summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rounded-xl bg-black/25 border border-white/10 p-3">
            <div class="text-[11px] text-zinc-400">{{ __('addons.fields.category') }}</div>
            <div class="font-bold text-white mt-0.5">{{ $addon->category->getLabel() }}</div>
        </div>
        <div class="rounded-xl bg-black/25 border border-white/10 p-3">
            <div class="text-[11px] text-zinc-400">{{ __('addons.fields.sessions_balance') }}</div>
            <div class="font-bold text-white mt-0.5">
                {{ $addon->sessions_total !== null ? $addon->remainingSessions().' / '.$addon->sessions_total : __('addons.fields.unlimited') }}
            </div>
        </div>
        <div class="rounded-xl bg-black/25 border border-white/10 p-3">
            <div class="text-[11px] text-zinc-400">{{ __('addons.fields.trainer') }}</div>
            <div class="font-bold text-white mt-0.5">{{ $addon->trainer?->name ?? '—' }}</div>
        </div>
        <div class="rounded-xl bg-black/25 border border-white/10 p-3">
            <div class="text-[11px] text-zinc-400">{{ __('subscriptions.fields.ends_at') }}</div>
            <div class="font-bold text-white mt-0.5">{{ $addon->ends_at?->format('Y-m-d') ?? '—' }}</div>
        </div>
    </div>

    {{-- Progress Bar --}}
    @if ($addon->sessions_total !== null && $addon->sessions_total > 0)
        <div class="space-y-1">
            <div class="flex justify-between text-xs text-zinc-400">
                <span>{{ __('addons.fields.usage_progress') }}</span>
                <span>{{ $addon->sessions_used }} / {{ $addon->sessions_total }} ({{ $addon->usagePercent() }}%)</span>
            </div>
            <div class="h-2 w-full rounded-full bg-white/10 overflow-hidden">
                <div class="h-full bg-gradient-to-r from-[#E01B1B] to-[#00A6E0]" style="width: {{ $addon->usagePercent() }}%"></div>
            </div>
        </div>
    @endif

    {{-- Type-Specific Details --}}
    @if (is_array($addon->details) && $addon->details !== [])
        @php
            $richKeys = ['workout_plan', 'workout_focus', 'diet_notes', 'default_guidelines'];
        @endphp
        <div class="rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-white/5 p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-zinc-700 dark:text-zinc-300">{{ __('addons.sections.specific_details') }}</div>
            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                @foreach ($addon->details as $key => $value)
                    @if (! is_array($value) && filled($value))
                        <div class="{{ in_array($key, $richKeys, true) ? 'col-span-2 sm:col-span-3 pt-2 border-t border-zinc-200 dark:border-white/10' : '' }}">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('addons.detail_keys.'.$key) !== 'addons.detail_keys.'.$key ? __('addons.detail_keys.'.$key) : $key }}</dt>
                            @if (in_array($key, $richKeys, true))
                                <dd class="volt-rich-content text-zinc-800 dark:text-zinc-100 mt-1">{!! \App\Support\SafeHtml::sanitize((string) $value) !!}</dd>
                            @else
                                <dd class="font-semibold text-zinc-900 dark:text-white mt-0.5">{{ is_bool($value) ? ($value ? '✓' : '✕') : $value }}</dd>
                            @endif
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
    @endif

    {{-- Financial Summary --}}
    <div class="grid grid-cols-3 gap-3 text-xs">
        <div class="rounded-xl bg-black/20 border border-white/10 p-3">
            <span class="text-zinc-400">{{ __('subscriptions.fields.total') }}:</span>
            <span class="font-bold text-white ms-1">{{ number_format($addon->total_halalas / 100, 2) }} {{ $currency }}</span>
        </div>
        <div class="rounded-xl bg-black/20 border border-white/10 p-3">
            <span class="text-zinc-400">{{ __('subscriptions.fields.paid') }}:</span>
            <span class="font-bold text-emerald-400 ms-1">{{ number_format($addon->paid_halalas / 100, 2) }} {{ $currency }}</span>
        </div>
        <div class="rounded-xl bg-black/20 border border-white/10 p-3">
            <span class="text-zinc-400">{{ __('subscriptions.fields.balance') }}:</span>
            <span class="font-bold {{ $addon->balance_halalas > 0 ? 'text-[#E01B1B]' : 'text-emerald-400' }} ms-1">{{ number_format($addon->balance_halalas / 100, 2) }} {{ $currency }}</span>
        </div>
    </div>

    {{-- Attachments Count --}}
    @if ($addon->media->isNotEmpty())
        <div class="rounded-xl border border-white/10 bg-white/5 p-3">
            <div class="text-xs font-bold text-zinc-300 mb-2">{{ __('addons.fields.attachments') }} ({{ $addon->media->count() }})</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($addon->media as $media)
                    <span class="px-2.5 py-1 rounded-lg bg-black/30 border border-white/10 text-xs font-mono text-zinc-200">{{ $media->file_name }}</span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Interactive Full Usage & Deduction Audit Log with Inline Return Session --}}
    <livewire:addon-usage-history
        :member-addon-id="$addon->id"
        :key="'modal-addon-hist-'.$addon->id"
    />
</div>
