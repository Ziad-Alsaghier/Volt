<?php

declare(strict_types=1);

return [
    'singular' => 'مكالمة',
    'plural' => 'سجل المكالمات',
    'log_call' => 'تسجيل مكالمة',
    'directions' => [
        'incoming' => 'واردة',
        'outgoing' => 'صادرة',
    ],
    'outcomes' => [
        'answered' => 'تم الرد',
        'no_answer' => 'لا يوجد رد',
        'busy' => 'مشغول',
        'callback_requested' => 'طلب معاودة الاتصال',
        'wrong_number' => 'رقم خاطئ',
    ],
    'fields' => [
        'member' => 'العضو',
        'staff' => 'الموظف الذي أجرى المكالمة',
        'logged_by' => 'سجّلها',
        'direction' => 'الاتجاه',
        'outcome' => 'النتيجة',
        'duration' => 'المدة',
        'duration_seconds' => 'المدة (بالثواني)',
        'subject' => 'الموضوع',
        'notes' => 'ملاحظات المكالمة',
        'called_at' => 'التاريخ والوقت',
    ],
    'actions' => [
        'log' => 'تسجيل مكالمة',
        'create' => 'مكالمة جديدة',
        'view' => 'عرض',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'follow_up' => 'إنشاء متابعة',
    ],
    'filters' => [
        'member' => 'العضو',
        'staff' => 'الموظف',
        'direction' => 'الاتجاه',
        'outcome' => 'النتيجة',
        'period' => 'الفترة',
        'from' => 'من',
        'until' => 'إلى',
        'logged_only_with_followup' => 'لها متابعة',
    ],
    'messages' => [
        'logged' => 'تم تسجيل المكالمة.',
        'updated' => 'تم تحديث المكالمة.',
        'with_followup' => 'تم تسجيل المكالمة وجدولة متابعة.',
    ],
    'profile' => [
        'last_call' => 'آخر مكالمة',
        'no_calls' => 'لا توجد مكالمات مسجلة بعد.',
        'history' => 'سجل المكالمات',
    ],
];
