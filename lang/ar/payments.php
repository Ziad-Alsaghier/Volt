<?php

declare(strict_types=1);

return [
    'singular' => 'دفعة',
    'plural' => 'المدفوعات والفواتير',
    'fields' => [
        'receipt_no' => 'رقم الإيصال',
        'amount' => 'المبلغ',
        'method' => 'طريقة الدفع',
        'reference' => 'المرجع',
        'paid_at' => 'تاريخ الدفع',
    ],
    'messages' => [
        'recorded' => 'تم تسجيل الدفعة وتحديث رصيد الاشتراك بنجاح.',
        'refunded' => 'تم استرداد الدفعة وإعادة احتساب رصيد الاشتراك.',
    ],
    'errors' => [
        'invalid_amount' => 'مبلغ الدفع يجب أن يكون أكبر من صفر.',
        'subscription_cancelled' => 'لا يمكن تحصيل دفعة على اشتراك ملغى.',
        'no_balance_due' => 'لا يوجد رصيد متبقٍ مستحق على هذا الاشتراك.',
        'exceeds_balance' => 'المبلغ المدخل يتجاوز الرصيد المتبقي (:balance).',
        'already_refunded' => 'لا يمكن تحصيل دفعة تم استردادها مسبقاً.',
        'cannot_refund_unpaid' => 'لا يمكن استرداد دفعة غير مدفوعة.',
    ],
];
