<x-filament-panels::page>
    @php
        $tabs = [
            'general' => ['label' => __('modules.settings.tabs.general'), 'desc' => __('modules.settings.tabs.general_desc')],
            'finance' => ['label' => __('modules.settings.tabs.finance'), 'desc' => __('modules.settings.tabs.finance_desc')],
            'subscription' => ['label' => __('modules.settings.tabs.subscription'), 'desc' => __('modules.settings.tabs.subscription_desc')],
            'checkin' => ['label' => __('modules.settings.tabs.checkin'), 'desc' => __('modules.settings.tabs.checkin_desc')],
            'freeze' => ['label' => __('modules.settings.tabs.freeze'), 'desc' => __('modules.settings.tabs.freeze_desc')],
            'notifications' => ['label' => __('modules.settings.tabs.notifications'), 'desc' => __('modules.settings.tabs.notifications_desc')],
        ];
        $currencyPresets = \App\Services\SettingsService::currencyPresets();
        $timezones = ['Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Kuwait', 'Asia/Qatar', 'UTC'];
    @endphp

    <form wire:submit="save" class="flex flex-col gap-6 volt-fade-in">
        {{-- Top Live Sync Banner --}}
        <div class="volt-glass volt-card volt-card-accent-ice p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-widest text-[#00A6E0]">
                    VOLT OS // RUNTIME CONFIGURATION ENGINE
                </div>
                <p class="text-xs sm:text-sm text-zinc-600 dark:text-zinc-300 mt-0.5">
                    {{ __('modules.settings.sync_notice') }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/40 px-3 py-1 text-[11px] font-mono font-bold text-emerald-500 dark:text-emerald-400">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ $currency }} ({{ $currencySymbol }}) · VAT {{ $vatRate }}%
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left/Start 3 Cols: Vertical Tab Navigation (Horizontal Strip on Mobile) --}}
            <aside class="lg:col-span-3 volt-glass p-2 sm:p-3 lg:sticky lg:top-24">
                <nav class="flex flex-nowrap overflow-x-auto lg:flex-col gap-1.5" role="tablist">
                    @foreach ($tabs as $key => $tab)
                        <button
                            type="button"
                            role="tab"
                            wire:click="setTab('{{ $key }}')"
                            class="shrink-0 min-h-11 text-start px-3.5 py-2.5 rounded-xl transition-all cursor-pointer {{ $activeTab === $key ? 'bg-[#E01B1B] text-white shadow-[0_6px_18px_-4px_rgba(224,27,27,0.6)]' : 'text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-white/8' }}"
                        >
                            <div class="text-xs font-extrabold whitespace-nowrap lg:whitespace-normal">{{ $tab['label'] }}</div>
                            <div class="hidden lg:block text-[11px] mt-0.5 {{ $activeTab === $key ? 'text-white/80' : 'text-zinc-500 dark:text-[#AE8883]' }}">
                                {{ $tab['desc'] }}
                            </div>
                        </button>
                    @endforeach
                </nav>
            </aside>

            {{-- Right/End 9 Cols: Active Configuration Panel --}}
            <div class="lg:col-span-9 space-y-5">
                {{-- TAB 1: BRAND & GYM PROFILE --}}
                @if ($activeTab === 'general')
                    <div class="volt-glass volt-card volt-card-accent-red p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.tabs.general') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.brand_name') }}</label>
                                <input type="text" wire:model="brandName" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.working_hours') }}</label>
                                <input type="text" wire:model="workingHours" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('members.fields.phone') }}</label>
                                <input type="tel" wire:model="gymPhone" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('members.fields.email') }}</label>
                                <input type="email" wire:model="gymEmail" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('members.fields.address') }}</label>
                                <input type="text" wire:model="gymAddress" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                        </div>
                    </div>
                @endif

                {{-- TAB 2: CURRENCY, TAX & LOCALIZATION --}}
                @if ($activeTab === 'finance')
                    <div class="volt-glass volt-card volt-card-accent-emerald p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.tabs.finance') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.currency') }}</label>
                                <select wire:model.live="currency" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm font-bold text-zinc-900 dark:text-white">
                                    @foreach ($currencyPresets as $code => $preset)
                                        <option value="{{ $code }}">
                                            {{ app()->getLocale() === 'ar' ? $preset['label_ar'] : $preset['label_en'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.currency_symbol') }}</label>
                                <input type="text" wire:model="currencySymbol" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm font-mono font-bold text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('plans.fields.tax_rate') }}</label>
                                <input type="number" step="0.01" wire:model="vatRate" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.default_locale') }}</label>
                                <select wire:model="defaultLocale" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white">
                                    <option value="ar">العربية (RTL)</option>
                                    <option value="en">English (LTR)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.timezone') }}</label>
                                <select wire:model="timezone" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm font-mono text-zinc-900 dark:text-white">
                                    @foreach ($timezones as $tz)
                                        <option value="{{ $tz }}">{{ $tz }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- TAB 3: SUBSCRIPTIONS DEFAULTS --}}
                @if ($activeTab === 'subscription')
                    <div class="volt-glass volt-card volt-card-accent-red p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.tabs.subscription') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.fields.expiring_soon_days') }}</label>
                                <input type="number" wire:model="expiringSoonDays" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('plans.fields.grace_days') }}</label>
                                <input type="number" wire:model="gracePeriodDays" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <label class="sm:col-span-2 flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="autoRenewDefault" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.fields.auto_renew_default') }}</span>
                            </label>
                        </div>
                    </div>
                @endif

                {{-- TAB 4: CHECK-IN & FRONT DESK RULES --}}
                @if ($activeTab === 'checkin')
                    <div class="volt-glass volt-card volt-card-accent-red p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.checkin_section') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.checkin_cooldown') }}</label>
                                <input type="number" wire:model="checkinCooldownMinutes" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.checkin_auto_checkout') }}</label>
                                <input type="number" wire:model="checkinAutoCheckoutHours" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.ladies_only_start') }}</label>
                                <input type="time" wire:model="ladiesOnlyStart" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.ladies_only_end') }}</label>
                                <input type="time" wire:model="ladiesOnlyEnd" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="ladiesOnlyEnabled" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.ladies_only_enabled') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="requireManagerPin" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.fields.require_manager_pin') }}</span>
                            </label>
                        </div>
                    </div>
                @endif

                {{-- TAB 5: FREEZE POLICY DEFAULTS --}}
                @if ($activeTab === 'freeze')
                    <div class="volt-glass volt-card volt-card-accent-ice p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.freeze_section') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.freeze_max_total_days') }}</label>
                                <input type="number" wire:model="freezeMaxTotalDays" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('plans.fields.freeze_max_count') }}</label>
                                <input type="number" wire:model="freezeMaxCount" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.freeze_min_days') }}</label>
                                <input type="number" wire:model="freezeMinDays" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">{{ __('modules.settings.freeze_max_single_days') }}</label>
                                <input type="number" wire:model="freezeMaxDaysPerFreeze" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-zinc-600 dark:text-[#AE8883] mb-1.5">
                                    {{ __('modules.settings.fields.freeze_fee_currency') }} ({{ $currencySymbol }})
                                </label>
                                <input type="number" step="0.01" wire:model="freezeFeeAmount" class="w-full min-h-11 rounded-xl bg-zinc-50 dark:bg-[#0D0D11] border border-zinc-300 dark:border-white/10 px-3.5 text-sm text-zinc-900 dark:text-white" />
                            </div>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="freezeRequiresApproval" class="h-4 w-4 accent-[#00A6E0]" />
                                <span>{{ __('modules.settings.freeze_requires_approval') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="freezeMedicalWaiver" class="h-4 w-4 accent-[#00A6E0]" />
                                <span>{{ __('modules.settings.fields.freeze_medical_waiver') }}</span>
                            </label>
                        </div>
                    </div>
                @endif

                {{-- TAB 6: NOTIFICATIONS & REMINDERS --}}
                @if ($activeTab === 'notifications')
                    <div class="volt-glass volt-card volt-card-accent-amber p-5 sm:p-6 space-y-5 volt-slide-up">
                        <h2 class="volt-display text-2xl font-extrabold uppercase text-zinc-900 dark:text-white">{{ __('modules.settings.tabs.notifications') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="whatsappEnabled" class="h-4 w-4 accent-emerald-500" />
                                <span>{{ __('modules.settings.fields.whatsapp_enabled') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="emailEnabled" class="h-4 w-4 accent-emerald-500" />
                                <span>{{ __('modules.settings.fields.email_enabled') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="remind7d" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.fields.remind_7d') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="remind3d" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.fields.remind_3d') }}</span>
                            </label>
                            <label class="sm:col-span-2 flex items-center gap-3 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white cursor-pointer">
                                <input type="checkbox" wire:model="remind1d" class="h-4 w-4 accent-[#E01B1B]" />
                                <span>{{ __('modules.settings.fields.remind_1d') }}</span>
                            </label>
                        </div>
                    </div>
                @endif

                {{-- Save Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <span class="text-xs text-zinc-500 dark:text-[#AE8883]">
                        {{ __('modules.settings.save_hint') }}
                    </span>
                    <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-check-circle">
                        {{ __('modules.settings.save') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </form>
</x-filament-panels::page>
