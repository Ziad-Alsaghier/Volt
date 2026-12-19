<?php

declare(strict_types=1);

return [
    'subscription_created' => 'تم تفعيل اشتراك جديد للعضو :code',
    'subscription_cancelled' => 'تم إلغاء اشتراك العضو :code',
    'subscription_expiring' => 'اشتراك :code ينتهي خلال :days أيام',
    'total_amount' => 'الإجمالي: :amount',
    'payment_recorded' => 'تم تحصيل دفعة جديدة — إيصال :receipt',
    'payment_refunded' => 'تم استرداد دفعة — إيصال :receipt',
    'freeze_requested' => 'طلب تجميد جديد بانتظار المراجعة (:days أيام)',
    'freeze_approved' => 'تم اعتماد تجميد اشتراك (:days أيام)',
    'freeze_activated' => 'بدأ سريان تجميد اشتراك (:days أيام)',
    'freeze_rejected' => 'تم رفض طلب تجميد (:days أيام)',
    'freeze_unfrozen' => 'تم فك تجميد اشتراك وإعادة التفعيل (:days أيام)',
    'checkin_override' => 'تنبيه: تم تسجيل دخول بتجاوز صلاحية المدير',
    'capacity_high' => 'تحذير السعة: وصل إشغال الفرع إلى :percent%',
    'invitation_redeemed' => 'تم استخدام دعوة ضيف (:code)',
    'lead_converted' => 'تم تحويل العميل :lead إلى العضو :member',
    'addon_purchased' => 'تم تفعيل إضافة جديدة للعضو (:code)',
    'addon_renewed' => 'تم تجديد إضافة العضو (:code)',
    'addon_deducted' => 'تم خصم حصة من الإضافة :code (المتبقي: :remaining)',
    'addon_low_balance' => 'تنبيه رصيد منخفض: متبقي :remaining حصة في الإضافة :code',
    'addon_reversed' => 'تم التراجع عن خصم حصة وإعادة الرصيد (:code)',
    'addon_cancelled' => 'تم إلغاء إضافة العضو (:code)',
    'subscription_status_changed' => 'تغيّرت حالة اشتراك :code من :from إلى :to',
    'subscription_extended' => 'تم تمديد اشتراك :code بمقدار :days يوماً',
    'cash_register_closed' => 'تم إغلاق وردية الصندوق',
    'cash_variance' => 'فرق الجرد: :amount',
    'invoice_paid' => 'تم سداد الفاتورة رقم :no',
    'offer_approved' => 'تم اعتماد عرض السعر رقم :no',
];
