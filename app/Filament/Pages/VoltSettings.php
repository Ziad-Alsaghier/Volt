<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\DashboardCacheInvalidator;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class VoltSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.volt-settings';

    public string $activeTab = 'general';

    // Tab 1: General & Brand Profile
    public string $brandName = 'VOLT GYM';

    public string $gymPhone = '+201000000000';

    public string $gymEmail = 'info@voltgym.test';

    public string $gymAddress = 'Cairo, Egypt';

    public string $workingHours = '06:00 - 23:59';

    // Tab 2: Currency, Tax & Localization
    public string $currency = 'EGP';

    public string $currencySymbol = 'ج.م';

    public float $vatRate = 15.0;

    public string $defaultLocale = 'ar';

    public string $timezone = 'Africa/Cairo';

    // Tab 3: Subscriptions & Plans Defaults
    public int $expiringSoonDays = 7;

    public int $gracePeriodDays = 3;

    public bool $autoRenewDefault = false;

    // Tab 4: Check-In & Front Desk Rules
    public int $checkinCooldownMinutes = 30;

    public int $checkinAutoCheckoutHours = 3;

    public bool $allowMultiplePerDay = true;

    public bool $requireManagerPin = true;

    public bool $ladiesOnlyEnabled = false;

    public string $ladiesOnlyStart = '09:00';

    public string $ladiesOnlyEnd = '13:00';

    // Tab 5: Freeze Policy Defaults
    public int $freezeMaxTotalDays = 30;

    public int $freezeMaxCount = 2;

    public int $freezeMinDays = 7;

    public int $freezeMaxDaysPerFreeze = 15;

    public float $freezeFeeAmount = 150.0;

    public bool $freezeRequiresApproval = true;

    public bool $freezeMedicalWaiver = true;

    // Tab 6: Notifications & Reminders
    public bool $whatsappEnabled = true;

    public bool $emailEnabled = true;

    public bool $remind7d = true;

    public bool $remind3d = true;

    public bool $remind1d = true;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('modules.settings.title');
    }

    public function getTitle(): string
    {
        return __('modules.settings.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('settings.view') || $user->can('settings.update'));
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['general', 'finance', 'subscription', 'checkin', 'freeze', 'notifications'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function updatedCurrency(string $value): void
    {
        $presets = SettingsService::currencyPresets();
        if (isset($presets[$value])) {
            $this->currencySymbol = app()->getLocale() === 'ar'
                ? $presets[$value]['symbol_ar']
                : $presets[$value]['symbol_en'];
        }
    }

    public function mount(SettingsService $settings): void
    {
        // General
        $this->brandName = (string) $settings->get('general', 'brand_name', config('volt.brand_name', 'VOLT GYM'));
        $this->gymPhone = (string) $settings->get('general', 'phone', config('volt.gym_phone', '+201000000000'));
        $this->gymEmail = (string) $settings->get('general', 'email', config('volt.gym_email', 'info@voltgym.test'));
        $this->gymAddress = (string) $settings->get('general', 'address', config('volt.gym_address', 'Cairo, Egypt'));
        $this->workingHours = (string) $settings->get('general', 'working_hours', config('volt.working_hours', '06:00 - 23:59'));

        // Finance & Localization
        $this->currency = (string) $settings->get('finance', 'currency', config('volt.currency', 'EGP'));
        $this->currencySymbol = (string) $settings->get('finance', 'currency_symbol', config('volt.currency_symbol', 'ج.م'));
        $this->vatRate = (float) $settings->get('finance', 'vat_rate', config('volt.vat_rate', 15.0));
        $this->defaultLocale = (string) $settings->get('localization', 'default_locale', config('volt.default_locale', 'ar'));
        $this->timezone = (string) $settings->get('localization', 'timezone', config('volt.timezone', 'Africa/Cairo'));

        // Subscriptions
        $this->expiringSoonDays = (int) $settings->get('subscription', 'expiring_soon_days', config('volt-subscription.expiring_soon_days', 7));
        $this->gracePeriodDays = (int) $settings->get('subscription', 'grace_period_days', config('volt-subscription.grace_period_days', 3));
        $this->autoRenewDefault = (bool) $settings->get('subscription', 'auto_renew_default', config('volt-subscription.auto_renew_default', false));

        // Check-In
        $this->checkinCooldownMinutes = (int) $settings->get('checkin', 'cooldown_minutes', config('volt-checkin.cooldown_minutes', 30));
        $this->checkinAutoCheckoutHours = (int) $settings->get('checkin', 'auto_checkout_hours', config('volt-checkin.auto_checkout_hours', 3));
        $this->allowMultiplePerDay = (bool) $settings->get('checkin', 'allow_multiple_per_day', config('volt-checkin.allow_multiple_per_day', true));
        $this->requireManagerPin = (bool) $settings->get('checkin', 'require_manager_pin', config('volt-checkin.require_manager_pin', true));
        $this->ladiesOnlyEnabled = (bool) $settings->get('checkin', 'ladies_only_enabled', config('volt-checkin.ladies_only_hours.enabled', false));
        $this->ladiesOnlyStart = (string) $settings->get('checkin', 'ladies_only_start', config('volt-checkin.ladies_only_hours.start', '09:00'));
        $this->ladiesOnlyEnd = (string) $settings->get('checkin', 'ladies_only_end', config('volt-checkin.ladies_only_hours.end', '13:00'));

        // Freeze Policy
        $this->freezeMaxTotalDays = (int) $settings->get('freeze', 'max_total_days', config('volt-freeze.max_total_days', 30));
        $this->freezeMaxCount = (int) $settings->get('freeze', 'max_count', config('volt-freeze.max_count', 2));
        $this->freezeMinDays = (int) $settings->get('freeze', 'min_days', config('volt-freeze.min_days', 7));
        $this->freezeMaxDaysPerFreeze = (int) $settings->get('freeze', 'max_days_per_freeze', config('volt-freeze.max_days_per_freeze', 15));
        $this->freezeFeeAmount = round(((int) $settings->get('freeze', 'fee_amount', config('volt-freeze.fee_amount', 15000))) / 100, 2);
        $this->freezeRequiresApproval = (bool) $settings->get('freeze', 'requires_approval', config('volt-freeze.requires_approval', true));
        $this->freezeMedicalWaiver = (bool) $settings->get('freeze', 'medical_waiver_enabled', config('volt-freeze.medical_waiver_enabled', true));

        // Notifications
        $this->whatsappEnabled = (bool) $settings->get('notifications', 'whatsapp_enabled', config('volt-notifications.whatsapp_enabled', true));
        $this->emailEnabled = (bool) $settings->get('notifications', 'email_enabled', config('volt-notifications.email_enabled', true));
        $this->remind7d = (bool) $settings->get('notifications', 'remind_7d', config('volt-notifications.remind_7d', true));
        $this->remind3d = (bool) $settings->get('notifications', 'remind_3d', config('volt-notifications.remind_3d', true));
        $this->remind1d = (bool) $settings->get('notifications', 'remind_1d', config('volt-notifications.remind_1d', true));
    }

    public function save(SettingsService $settings): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('settings.update')), 403);

        $this->validate([
            'brandName' => ['required', 'string', 'max:80'],
            'gymPhone' => ['nullable', 'string', 'max:32'],
            'gymEmail' => ['nullable', 'email', 'max:120'],
            'gymAddress' => ['nullable', 'string', 'max:255'],
            'workingHours' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'in:EGP,SAR,AED,USD,KWD,QAR'],
            'currencySymbol' => ['required', 'string', 'max:10'],
            'vatRate' => ['required', 'numeric', 'min:0', 'max:50'],
            'defaultLocale' => ['required', 'in:ar,en'],
            'timezone' => ['required', 'timezone'],
            'expiringSoonDays' => ['required', 'integer', 'min:1', 'max:60'],
            'gracePeriodDays' => ['required', 'integer', 'min:0', 'max:30'],
            'checkinCooldownMinutes' => ['required', 'integer', 'min:0', 'max:240'],
            'checkinAutoCheckoutHours' => ['required', 'integer', 'min:1', 'max:24'],
            'ladiesOnlyStart' => ['required', 'date_format:H:i'],
            'ladiesOnlyEnd' => ['required', 'date_format:H:i', 'after:ladiesOnlyStart'],
            'freezeMaxTotalDays' => ['required', 'integer', 'min:1', 'max:365'],
            'freezeMaxCount' => ['required', 'integer', 'min:1', 'max:20'],
            'freezeMinDays' => ['required', 'integer', 'min:1', 'max:60', 'lte:freezeMaxDaysPerFreeze'],
            'freezeMaxDaysPerFreeze' => ['required', 'integer', 'min:1', 'max:180', 'lte:freezeMaxTotalDays'],
            'freezeFeeAmount' => ['required', 'numeric', 'min:0'],
        ]);

        // Persist all 6 groups
        $settings->set('general', 'brand_name', $this->brandName);
        $settings->set('general', 'phone', $this->gymPhone);
        $settings->set('general', 'email', $this->gymEmail);
        $settings->set('general', 'address', $this->gymAddress);
        $settings->set('general', 'working_hours', $this->workingHours);

        $settings->set('finance', 'currency', $this->currency);
        $settings->set('finance', 'currency_symbol', $this->currencySymbol);
        $settings->set('finance', 'vat_rate', $this->vatRate, 'float');
        $settings->set('localization', 'default_locale', $this->defaultLocale);
        $settings->set('localization', 'timezone', $this->timezone);

        $settings->set('subscription', 'expiring_soon_days', $this->expiringSoonDays, 'integer');
        $settings->set('subscription', 'grace_period_days', $this->gracePeriodDays, 'integer');
        $settings->set('subscription', 'auto_renew_default', $this->autoRenewDefault, 'boolean');

        $settings->set('checkin', 'cooldown_minutes', $this->checkinCooldownMinutes, 'integer');
        $settings->set('checkin', 'auto_checkout_hours', $this->checkinAutoCheckoutHours, 'integer');
        $settings->set('checkin', 'allow_multiple_per_day', $this->allowMultiplePerDay, 'boolean');
        $settings->set('checkin', 'require_manager_pin', $this->requireManagerPin, 'boolean');
        $settings->set('checkin', 'ladies_only_enabled', $this->ladiesOnlyEnabled, 'boolean');
        $settings->set('checkin', 'ladies_only_start', $this->ladiesOnlyStart);
        $settings->set('checkin', 'ladies_only_end', $this->ladiesOnlyEnd);

        $settings->set('freeze', 'max_total_days', $this->freezeMaxTotalDays, 'integer');
        $settings->set('freeze', 'max_count', $this->freezeMaxCount, 'integer');
        $settings->set('freeze', 'min_days', $this->freezeMinDays, 'integer');
        $settings->set('freeze', 'max_days_per_freeze', $this->freezeMaxDaysPerFreeze, 'integer');
        $settings->set('freeze', 'fee_amount', (int) round($this->freezeFeeAmount * 100), 'integer');
        $settings->set('freeze', 'requires_approval', $this->freezeRequiresApproval, 'boolean');
        $settings->set('freeze', 'medical_waiver_enabled', $this->freezeMedicalWaiver, 'boolean');

        $settings->set('notifications', 'whatsapp_enabled', $this->whatsappEnabled, 'boolean');
        $settings->set('notifications', 'email_enabled', $this->emailEnabled, 'boolean');
        $settings->set('notifications', 'remind_7d', $this->remind7d, 'boolean');
        $settings->set('notifications', 'remind_3d', $this->remind3d, 'boolean');
        $settings->set('notifications', 'remind_1d', $this->remind1d, 'boolean');

        // Immediately propagate into live runtime config + targeted dashboard cache invalidation
        $settings->reset();
        $settings->syncRuntimeConfig();
        app(DashboardCacheInvalidator::class)->forgetAll();

        Notification::make()
            ->title(__('modules.settings.saved_synced'))
            ->success()
            ->send();
    }
}
