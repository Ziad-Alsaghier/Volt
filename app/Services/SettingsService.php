<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SettingsService
{
    private const GLOBAL_BUNDLE_KEY = 'volt_settings:global_bundle';

    /** @var array<string, mixed> */
    private array $runtimeCache = [];

    /**
     * Supported currency presets (ISO code -> [symbol_ar, symbol_en, label_ar, label_en]).
     *
     * @return array<string, array{symbol_ar: string, symbol_en: string, label_ar: string, label_en: string}>
     */
    public static function currencyPresets(): array
    {
        return [
            'EGP' => ['symbol_ar' => 'ج.م', 'symbol_en' => 'EGP', 'label_ar' => 'جنيه مصري (EGP / ج.م)', 'label_en' => 'Egyptian Pound (EGP)'],
            'SAR' => ['symbol_ar' => 'ر.س', 'symbol_en' => 'SAR', 'label_ar' => 'ريال سعودي (SAR / ر.س)', 'label_en' => 'Saudi Riyal (SAR)'],
            'AED' => ['symbol_ar' => 'د.إ', 'symbol_en' => 'AED', 'label_ar' => 'درهم إماراتي (AED / د.إ)', 'label_en' => 'UAE Dirham (AED)'],
            'USD' => ['symbol_ar' => '$', 'symbol_en' => 'USD', 'label_ar' => 'دولار أمريكي (USD / $)', 'label_en' => 'US Dollar (USD)'],
            'KWD' => ['symbol_ar' => 'د.ك', 'symbol_en' => 'KWD', 'label_ar' => 'دينار كويتي (KWD / د.ك)', 'label_en' => 'Kuwaiti Dinar (KWD)'],
            'QAR' => ['symbol_ar' => 'ر.ق', 'symbol_en' => 'QAR', 'label_ar' => 'ريال قطري (QAR / ر.ق)', 'label_en' => 'Qatari Riyal (QAR)'],
        ];
    }

    public function get(string $group, string $key, mixed $default = null, ?int $branchId = null): mixed
    {
        $cacheKey = "volt_setting:{$branchId}:{$group}:{$key}";

        if (array_key_exists($cacheKey, $this->runtimeCache)) {
            return $this->runtimeCache[$cacheKey];
        }

        if ($branchId === null) {
            $bundle = $this->globalBundle();
            $bundleKey = "{$group}.{$key}";
            if (array_key_exists($bundleKey, $bundle)) {
                return $this->runtimeCache[$cacheKey] = $bundle[$bundleKey];
            }

            return $this->runtimeCache[$cacheKey] = $default;
        }

        $value = Cache::remember($cacheKey, 300, function () use ($group, $key, $default, $branchId): mixed {
            $branchSetting = Setting::query()
                ->where('branch_id', $branchId)
                ->where('group', $group)
                ->where('key', $key)
                ->first();

            if ($branchSetting !== null) {
                return $branchSetting->value['v'] ?? $branchSetting->value;
            }

            $bundle = $this->globalBundle();
            $bundleKey = "{$group}.{$key}";

            return array_key_exists($bundleKey, $bundle) ? $bundle[$bundleKey] : $default;
        });

        $this->runtimeCache[$cacheKey] = $value;

        return $value;
    }

    public function set(string $group, string $key, mixed $value, string $type = 'string', ?int $branchId = null): void
    {
        Setting::query()->updateOrCreate(
            ['branch_id' => $branchId, 'group' => $group, 'key' => $key],
            ['value' => ['v' => $value], 'type' => $type],
        );

        $cacheKey = "volt_setting:{$branchId}:{$group}:{$key}";
        Cache::forget($cacheKey);
        Cache::forget(self::GLOBAL_BUNDLE_KEY);
        unset($this->runtimeCache[$cacheKey]);
    }

    /**
     * Synchronize all persisted global settings into Laravel's live runtime config.
     */
    public function syncRuntimeConfig(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $bundle = $this->globalBundle();
        if ($bundle === []) {
            return;
        }

        $map = [
            // General / Brand Profile
            'general.brand_name' => 'volt.brand_name',
            'general.phone' => 'volt.gym_phone',
            'general.email' => 'volt.gym_email',
            'general.address' => 'volt.gym_address',
            'general.working_hours' => 'volt.working_hours',
            // Finance & Localization
            'finance.currency' => 'volt.currency',
            'finance.currency_symbol' => 'volt.currency_symbol',
            'finance.vat_rate' => 'volt.vat_rate',
            'localization.default_locale' => 'volt.default_locale',
            'localization.timezone' => 'volt.timezone',
            // Subscriptions
            'subscription.expiring_soon_days' => 'volt-subscription.expiring_soon_days',
            'subscription.grace_period_days' => 'volt-subscription.grace_period_days',
            'subscription.auto_renew_default' => 'volt-subscription.auto_renew_default',
            // Freeze Policy
            'freeze.max_total_days' => 'volt-freeze.max_total_days',
            'freeze.max_count' => 'volt-freeze.max_count',
            'freeze.min_days' => 'volt-freeze.min_days',
            'freeze.max_days_per_freeze' => 'volt-freeze.max_days_per_freeze',
            'freeze.fee_amount' => 'volt-freeze.fee_amount',
            'freeze.requires_approval' => 'volt-freeze.requires_approval',
            'freeze.medical_waiver_enabled' => 'volt-freeze.medical_waiver_enabled',
            // Check-In
            'checkin.cooldown_minutes' => 'volt-checkin.cooldown_minutes',
            'checkin.auto_checkout_hours' => 'volt-checkin.auto_checkout_hours',
            'checkin.allow_multiple_per_day' => 'volt-checkin.allow_multiple_per_day',
            'checkin.require_manager_pin' => 'volt-checkin.require_manager_pin',
            'checkin.ladies_only_enabled' => 'volt-checkin.ladies_only_hours.enabled',
            'checkin.ladies_only_start' => 'volt-checkin.ladies_only_hours.start',
            'checkin.ladies_only_end' => 'volt-checkin.ladies_only_hours.end',
            // Notifications
            'notifications.whatsapp_enabled' => 'volt-notifications.whatsapp_enabled',
            'notifications.email_enabled' => 'volt-notifications.email_enabled',
            'notifications.remind_7d' => 'volt-notifications.remind_7d',
            'notifications.remind_3d' => 'volt-notifications.remind_3d',
            'notifications.remind_1d' => 'volt-notifications.remind_1d',
        ];

        $overrides = [];
        foreach ($map as $settingKey => $configKey) {
            if (array_key_exists($settingKey, $bundle)) {
                $overrides[$configKey] = $bundle[$settingKey];
            }
        }

        if (isset($overrides['volt.timezone']) && is_string($overrides['volt.timezone'])) {
            $overrides['app.timezone'] = $overrides['volt.timezone'];
        }

        if ($overrides !== []) {
            config($overrides);
        }
    }

    public function reset(): void
    {
        $this->runtimeCache = [];
        Cache::forget(self::GLOBAL_BUNDLE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function globalBundle(): array
    {
        if (app()->runningUnitTests()) {
            return $this->loadGlobalBundleFromDb();
        }

        return Cache::remember(self::GLOBAL_BUNDLE_KEY, 300, fn (): array => $this->loadGlobalBundleFromDb());
    }

    /**
     * @return array<string, mixed>
     */
    private function loadGlobalBundleFromDb(): array
    {
        $rows = Setting::query()->whereNull('branch_id')->get(['group', 'key', 'value']);
        $bundle = [];

        foreach ($rows as $row) {
            $bundle["{$row->group}.{$row->key}"] = is_array($row->value) && array_key_exists('v', $row->value)
                ? $row->value['v']
                : $row->value;
        }

        return $bundle;
    }
}
