<?php

declare(strict_types=1);

return [
    'singular' => 'ملاحظة',
    'plural' => 'الملاحظات والإرشادات المتخصصة',
    'pinned_first_hint' => 'تُعرض الملاحظات المثبتة أولاً',
    'types' => [
        'nutrition_guidelines' => 'إرشادات غذائية عامة',
        'workout_plan' => 'خطة تمرين',
        'health_note' => 'ملاحظة صحية / طبية',
        'coach_followup' => 'متابعة مدرب',
        'reception_alert' => 'تحذير استقبال',
        'general' => 'ملاحظة عامة',
    ],
    'fields' => [
        'type' => 'نوع الملاحظة',
        'title' => 'العنوان',
        'content' => 'المحتوى المنسّق',
        'linked_addon' => 'ربط بإضافة (اختياري)',
        'no_addon' => 'عام على ملف العضو',
        'is_pinned' => 'تثبيت في الأعلى',
        'pinned_badge' => 'مثبتة',
        'author' => 'الكاتب',
    ],
    'editor' => [
        'font_family' => 'نوع الخط',
        'font_size' => 'حجم الخط (12–32px)',
        'toolbar' => 'أدوات تنسيق النص',
        'more_tools' => 'أدوات تنسيق إضافية',
        'placeholder' => 'اكتب النص المنسّق هنا…',
        'groups' => [
            'history' => 'التراجع والإعادة',
            'block' => 'نوع الفقرة',
            'marks' => 'تنسيق النص',
            'lists' => 'القوائم',
            'align' => 'المحاذاة',
            'insert' => 'إدراج',
            'font' => 'الخط والحجم',
            'color' => 'الألوان',
            'util' => 'أدوات مساعدة',
        ],
    ],
    'actions' => [
        'create' => 'إضافة ملاحظة منسّقة',
        'preview' => 'معاينة',
        'pin' => 'تثبيت',
        'unpin' => 'إلغاء التثبيت',
    ],
];
