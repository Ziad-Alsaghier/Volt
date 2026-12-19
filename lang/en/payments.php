<?php

declare(strict_types=1);

return [
    'singular' => 'Payment',
    'plural' => 'Payments & Invoices',
    'fields' => [
        'receipt_no' => 'Receipt #',
        'amount' => 'Amount',
        'method' => 'Method',
        'reference' => 'Reference',
        'paid_at' => 'Paid At',
    ],
    'messages' => [
        'recorded' => 'Payment recorded and subscription balance updated.',
        'refunded' => 'Payment refunded and subscription balance recalculated.',
    ],
    'errors' => [
        'invalid_amount' => 'Payment amount must be greater than zero.',
        'subscription_cancelled' => 'Cannot record payment for a cancelled subscription.',
        'no_balance_due' => 'There is no remaining balance due on this subscription.',
        'exceeds_balance' => 'Entered amount exceeds the remaining balance (:balance).',
        'already_refunded' => 'A refunded payment cannot be marked as paid.',
        'cannot_refund_unpaid' => 'Only paid payments can be refunded.',
    ],
];
