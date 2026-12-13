<?php

declare(strict_types=1);

return [
    'allowed' => true,
    'max_total_days' => 30,
    'max_count' => 2,
    'min_days' => 7,
    'max_days_per_freeze' => 15,
    'notice_days' => 0,
    'gap_between_freezes_days' => 14,
    'blackout_periods' => [],
    'fee_type' => 'fixed',
    'fee_amount' => 15000, // 150.00 SAR in halalas
    'included_free_days' => 0,
    'requires_approval' => true,
    'allowed_reasons' => ['travel', 'medical', 'injury', 'military', 'other'],
    'require_attachment_for' => ['medical', 'injury'],
    'waive_fee_reasons' => ['medical', 'injury'],
    'auto_unfreeze' => true,
    'early_unfreeze_allowed' => true,
];
