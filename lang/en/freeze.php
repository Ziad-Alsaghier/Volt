<?php

declare(strict_types=1);

return [
    'singular' => 'Freeze Request',
    'plural' => 'Freeze Center',
    'fields' => [
        'days' => 'Days',
        'reason' => 'Reason',
        'fee' => 'Fee (Halalas)',
        'fee_waived' => 'Fee Waived',
        'medical_proof' => 'Medical Proof / Attachment',
    ],
    'reasons' => [
        'medical' => 'Medical (Fee Waived)',
        'travel' => 'Travel',
        'injury' => 'Sports Injury',
        'military' => 'Military Duty',
        'other' => 'Other',
    ],
    'actions' => [
        'approve' => 'Approve Freeze',
        'reject' => 'Reject Request',
        'unfreeze' => 'Unfreeze Now',
        'quick_freeze' => 'Quick Freeze',
    ],
    'notifications' => [
        'approved' => 'Freeze approved and subscription updated.',
        'rejected' => 'Freeze request rejected.',
        'unfrozen' => 'Member unfrozen and subscription end date automatically extended.',
    ],
    'messages' => [
        'requested' => 'Freeze request submitted successfully.',
        'unfrozen' => 'Freeze ended and subscription status recalculated.',
    ],
    'errors' => [
        'not_allowed' => 'Freezing is not allowed on this plan.',
        'subscription_not_freezable' => 'Only active or expiring-soon subscriptions can be frozen.',
        'overlapping_freeze' => 'Another freeze request overlaps with the selected date range.',
        'invalid_range' => 'Invalid freeze date range.',
        'notice_required' => 'Freeze requests require at least :days days advance notice.',
        'gap_required' => 'At least :days days must pass between consecutive freezes.',
        'below_min_days' => 'Minimum freeze duration is :min days.',
        'above_max_days' => 'Maximum single freeze duration is :max days.',
        'exceeds_total_quota' => 'Exceeds annual freeze quota (:remaining days remaining).',
        'exceeds_max_count' => 'Maximum number of freezes (:max) reached.',
    ],
];
