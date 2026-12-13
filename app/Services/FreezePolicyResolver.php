<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Plan;

class FreezePolicyResolver
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * Merge global config <- DB settings <- per-plan override.
     *
     * @return array<string, mixed>
     */
    public function resolve(?Plan $plan = null, ?int $branchId = null): array
    {
        $defaults = config('volt-freeze', []);

        $resolved = [
            'allowed' => (bool) $this->settings->get('freeze', 'allowed', $defaults['allowed'] ?? true, $branchId),
            'max_total_days' => (int) $this->settings->get('freeze', 'max_total_days', $defaults['max_total_days'] ?? 30, $branchId),
            'max_count' => (int) $this->settings->get('freeze', 'max_count', $defaults['max_count'] ?? 2, $branchId),
            'min_days' => (int) $this->settings->get('freeze', 'min_days', $defaults['min_days'] ?? 7, $branchId),
            'max_days_per_freeze' => (int) $this->settings->get('freeze', 'max_days_per_freeze', $defaults['max_days_per_freeze'] ?? 15, $branchId),
            'notice_days' => (int) $this->settings->get('freeze', 'notice_days', $defaults['notice_days'] ?? 0, $branchId),
            'gap_between_freezes_days' => (int) $this->settings->get('freeze', 'gap_between_freezes_days', $defaults['gap_between_freezes_days'] ?? 14, $branchId),
            'fee_amount' => (int) $this->settings->get('freeze', 'fee_amount', $defaults['fee_amount'] ?? 15000, $branchId),
            'requires_approval' => (bool) $this->settings->get('freeze', 'requires_approval', $defaults['requires_approval'] ?? true, $branchId),
            'require_attachment_for' => (array) $this->settings->get('freeze', 'require_attachment_for', $defaults['require_attachment_for'] ?? ['medical', 'injury'], $branchId),
            'waive_fee_reasons' => (array) $this->settings->get('freeze', 'waive_fee_reasons', $defaults['waive_fee_reasons'] ?? ['medical', 'injury'], $branchId),
            'auto_unfreeze' => (bool) $this->settings->get('freeze', 'auto_unfreeze', $defaults['auto_unfreeze'] ?? true, $branchId),
            'early_unfreeze_allowed' => (bool) $this->settings->get('freeze', 'early_unfreeze_allowed', $defaults['early_unfreeze_allowed'] ?? true, $branchId),
        ];

        if ($plan !== null && is_array($plan->freeze_policy)) {
            $resolved = array_merge($resolved, array_filter(
                $plan->freeze_policy,
                static fn (mixed $v): bool => $v !== null,
            ));
        }

        return $resolved;
    }
}
