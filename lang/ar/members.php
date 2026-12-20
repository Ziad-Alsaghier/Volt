<?php

declare(strict_types=1);

return [
    'singular' => 'عضو',
    'plural' => 'الأعضاء',
    'sections' => [
        'measurements' => 'قياسات الجسم',
        'measurements_desc' => 'الطول والبنية ومحيطات الجسم. المجسم ثلاثي الأبعاد، عند تفعيله، يُبنى من هذه القيم.',
        'identity' => 'الهوية وبيانات العضوية',
        'contact' => 'التواصل والطوارئ',
    ],
    'fields' => [
        'avatar' => 'الصورة الشخصية',
        'name' => 'الاسم',
        'name_ar' => 'الاسم بالعربية',
        'name_en' => 'الاسم بالإنجليزية',
        'member_code' => 'رقم العضوية',
        'branch' => 'الفرع',
        'gender' => 'الجنس',
        'birth_date' => 'تاريخ الميلاد',
        'status' => 'الحالة',
        'national_id' => 'رقم الهوية / الإقامة',
        'phone' => 'رقم الجوال',
        'email' => 'البريد الإلكتروني',
        'whatsapp_enabled' => 'تفعيل إشعارات واتساب',
        'address' => 'العنوان',
        'emergency_contact_name' => 'جهة اتصال الطوارئ',
        'emergency_contact_phone' => 'رقم الطوارئ',
        'health_notes' => 'ملاحظات صحية',
        'notes' => 'ملاحظات',
    ],
    'profile' => [
        'no_plan' => 'بدون باقة نشطة',
        'joined' => 'تاريخ الانضمام',
        'actions' => [
            'edit' => 'تعديل',
            'renew' => 'تجديد / اشتراك جديد',
            'record_payment' => 'تحصيل دفعة',
            'block' => 'حظر العضو',
            'unblock' => 'إلغاء الحظر',
        ],
        'fields' => [
            'discount_sar' => 'الخصم (ر.س)',
            'amount_sar' => 'المبلغ المدفوع (ر.س)',
            'block_reason' => 'سبب الحظر',
        ],
        'notifications' => [
            'renewed' => 'تم تفعيل / تجديد الاشتراك بنجاح.',
            'payment_recorded' => 'تم تسجيل الدفعة وتحديث الرصيد.',
            'blocked' => 'تم حظر العضو من الدخول.',
            'unblocked' => 'تم إلغاء الحظر وتفعيل العضو.',
        ],
    ],
];
