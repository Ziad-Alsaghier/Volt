<?php

declare(strict_types=1);

return [
    'singular' => 'Subscription',
    'plural' => 'Subscriptions',
    'sections' => [
        'member_plan' => 'Member & Package',
        'member_plan_desc' => 'Selecting a member auto-fills their branch; selecting a package auto-calculates price, duration, and quotas.',
        'schedule_quotas' => 'Schedule & Quotas',
        'financial_checkout' => 'Financial Checkout (EGP)',
        'financial_checkout_desc' => 'VAT, grand total, and remaining balance calculate live; a payment receipt is issued automatically when paid > 0.',
    ],
    'summary' => [
        'title' => 'Live Order & Receipt Summary',
        'select_member_hint' => 'Select a member to preview their identity here',
        'select_plan_hint' => 'Select a package to preview features, freezing & gifts',
    ],
    'fields' => [
        'starts_at' => 'Starts At',
        'ends_at' => 'Ends At',
        'price_egp' => 'Package Price',
        'discount_egp' => 'Discount',
        'tax_egp' => 'VAT Tax',
        'total_egp' => 'Grand Total',
        'paid_egp' => 'Paid Now',
        'total' => 'Total',
        'paid' => 'Paid',
        'balance' => 'Balance Due',
        'auto_renew' => 'Auto Renew',
        'extend_days' => 'Extension Days',
        'cancel_reason' => 'Cancellation Reason',
    ],
    'actions' => [
        'extend' => 'Extend Days',
        'cancel' => 'Cancel Subscription',
    ],
    'messages' => [
        'extended' => 'Subscription extended by :days days.',
        'cancelled' => 'Subscription cancelled and recorded in audit log.',
    ],
    'errors' => [
        'invalid_discount' => 'Discount must be between zero and the plan gross total.',
        'cancel_reason_required' => 'Cancellation reason is required.',
        'invalid_extend_days' => 'Extension days must be between 1 and 365.',
        'cannot_extend_cancelled' => 'A cancelled subscription cannot be extended.',
    ],
];
