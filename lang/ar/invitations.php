<?php

declare(strict_types=1);

return [
    'singular' => 'دعوة ضيف',
    'plural' => 'دعوات الضيوف',
    'remaining' => 'متبقية',
    'fields' => [
        'code' => 'كود الدعوة',
        'guest_name' => 'اسم الضيف',
        'guest_phone' => 'جوال الضيف',
        'expires_at' => 'تنتهي في',
        'redeemed_at' => 'تاريخ الاستخدام',
        'plan_invitations' => 'عدد دعوات الضيوف بالباقة',
    ],
    'status' => [
        'pending' => 'جاهزة للاستخدام',
        'redeemed' => 'تم الاستخدام',
        'expired' => 'منتهية',
        'cancelled' => 'ملغاة',
    ],
    'actions' => [
        'redeem' => 'تفعيل دخول الضيف',
        'redeem_now' => 'استخدام دعوة ضيف الآن',
    ],
    'notifications' => [
        'redeemed' => 'تم تسجيل دخول الضيف وخصم دعوة واحدة من رصيد الاشتراك.',
    ],
    'messages' => [
        'redeemed' => 'تم إصدار واستخدام دعوة الضيف بنجاح (:code).',
    ],
    'errors' => [
        'subscription_inactive' => 'لا يمكن استخدام الدعوات إلا مع اشتراك نشط.',
        'member_blocked' => 'لا يمكن إصدار أو استخدام دعوة لعضو محظور.',
        'invalid_guest_name' => 'يرجى إدخال اسم الضيف بشكل صحيح.',
        'invitation_expired' => 'انتهت صلاحية هذه الدعوة.',
        'quota_exhausted' => 'تم استنفاد جميع دعوات الضيوف المتاحة في هذا الاشتراك.',
        'duplicate_guest_today' => 'هذا الضيف مسجل بدعوة أخرى اليوم بالفعل.',
        'already_used' => 'هذه الدعوة تم استخدامها مسبقاً أو لم تعد صالحة.',
    ],
];
