<?php

declare(strict_types=1);

return [
    'subscription_due' => [
        'title' => 'تذكير بموعد الاشتراك',
        'description' => 'قبل الاستحقاق وفي يوم الاستحقاق — إلى ولي الأمر',
        'body_before' => 'اشتراك :player بقيمة :amount ج.م مستحق بتاريخ :date.',
        'body_today' => 'اشتراك :player بقيمة :amount ج.م مستحق اليوم (:date).',
        'body' => 'اشتراك :player بقيمة :amount ج.م مستحق بتاريخ :date.',
    ],
    'payment_late' => [
        'title' => 'تأخر سداد الاشتراك',
        'description' => 'تذكير دوري للمتأخرين أو يدوي من الاشتراكات — إلى ولي الأمر',
        'body' => 'يرجى سداد اشتراك :player المتأخر بقيمة :amount ج.م (استحقاق :date).',
    ],
    'training_reminder' => [
        'title' => 'تذكير بموعد التمرين',
        'description' => 'قبل الموعد — إلى الفريق أو اللاعب وولي الأمر',
        'body' => 'تذكير: تمرين :team يبدأ في :date.',
    ],
    'absence' => [
        'title' => 'تسجيل غياب',
        'description' => 'عند تسجيل غياب اللاعب — إلى ولي الأمر',
        'body_absent' => 'تم تسجيل غياب :player عن الحصة التدريبية.',
        'body_excused' => 'تم تسجيل غياب بعذر للاعب :player عن الحصة التدريبية.',
        'body' => 'تم تسجيل غياب :player عن الحصة التدريبية.',
    ],
    'rating' => [
        'title' => 'تقييم فني جديد',
        'description' => 'عند نشر التقييم الشهري — إلى اللاعب وولي الأمر',
        'body' => 'تم نشر التقييم الفني الجديد للاعب :player.',
    ],
    'lineup' => [
        'title' => 'إعلان التشكيل',
        'description' => 'عند نشر تشكيل المباراة — إلى لاعبي القائمة وأولياء الأمور',
        'body' => 'تم إعلان تشكيل :team لمباراة :opponent يوم :date.',
    ],
    'activation' => [
        'title' => 'تفعيل الحساب',
        'description' => 'عند تفعيل حساب اللاعب — إلى ولي الأمر',
        'body' => 'تم تفعيل حساب :player بنجاح في أكاديمية النسور.',
    ],
    'receipt' => [
        'title' => 'إيصال سداد',
        'description' => 'عند تأكيد السداد — إلى ولي الأمر',
        'body' => 'تم استلام دفعة بقيمة :amount ج.م بنجاح (مرجع: :reference).',
    ],
    'trip_open' => [
        'title' => 'فتح التسجيل في رحلة',
        'description' => 'عند فتح التسجيل لرحلة — إلى أولياء الأمور واللاعبين',
        'body' => 'فتح باب التسجيل في :trip بتاريخ :date بسعر :amount ج.م.',
    ],
    'complaint_reply' => [
        'title' => 'رد على الشكوى',
        'description' => 'عند الرد على شكوى أو اقتراح — إلى ولي الأمر',
        'body' => 'تم الرد على رسالتكم رقم :reference في أكاديمية النسور.',
    ],
    'player_rejected' => ['title' => 'طلب التسجيل', 'description' => 'عند رفض طلب تسجيل', 'body' => 'تعذر قبول طلب تسجيل :player حالياً.'],
    'player_suspended' => ['title' => 'إيقاف الحساب', 'description' => 'عند إيقاف حساب اللاعب', 'body' => 'تم إيقاف حساب :player مؤقتاً.'],
    'player_reactivated' => ['title' => 'إعادة تفعيل الحساب', 'description' => 'عند إعادة تفعيل الحساب', 'body' => 'تمت إعادة تفعيل حساب :player.'],
    'health_certificate_update' => ['title' => 'تحديث الشهادة الصحية', 'description' => 'طلب تحديث الشهادة الصحية', 'body' => 'يرجى تحديث الشهادة الصحية للاعب :player.'],
    'subscription_frozen' => ['title' => 'تجميد الاشتراك', 'description' => 'عند تجميد الاشتراك', 'body' => 'تم تجميد اشتراك :player حتى :date.'],
    'subscription_unfrozen' => ['title' => 'انتهاء تجميد الاشتراك', 'description' => 'عند انتهاء التجميد', 'body' => 'تمت إعادة تنشيط اشتراك :player.'],
    'schedule_changed' => [
        'title' => 'تعديل في الجدول',
        'description' => 'عند تعديل أو إلغاء حصة أو مباراة',
        'body_rescheduled' => 'تم تعديل موعد :team إلى :date.',
        'body_cancelled' => 'تم إلغاء موعد :team المقرر في :date.',
        'body' => 'تم تحديث موعد :team بتاريخ :date.',
    ],
    'booking_confirmed' => ['title' => 'تأكيد التدريب الخاص', 'description' => 'عند تأكيد الحجز', 'body' => 'تم تأكيد تدريب :player مع الكابتن :coach.'],
    'booking_coach_changed' => ['title' => 'تغيير مدرب التدريب الخاص', 'description' => 'عند تغيير المدرب', 'body' => 'تم تعيين الكابتن :coach لتدريب :player.'],
    'booking_cancelled' => ['title' => 'إلغاء التدريب الخاص', 'description' => 'عند إلغاء الحجز', 'body' => 'تم إلغاء حجز التدريب الخاص للاعب :player.'],
    'news_published' => ['title' => 'خبر جديد', 'description' => 'عند نشر خبر مع تفعيل الإشعار', 'body' => 'خبر جديد: :title'],
    'forum_event_published' => ['title' => 'فعالية ملتقى جديدة', 'description' => 'عند نشر فعالية ملتقى', 'body' => ':title بتاريخ :date'],
    'trip_cancelled' => ['title' => 'إلغاء الرحلة', 'description' => 'عند إلغاء رحلة', 'body' => 'تم إلغاء :trip.'],
    'attendance_overdue' => ['title' => 'تأخر تسجيل الحضور', 'description' => 'تنبيه للمدرب', 'body' => 'يرجى تسجيل حضور الحصة يا كابتن :coach.'],
    'rating_reminder' => ['title' => 'تذكير بالتقييم الشهري', 'description' => 'تذكير للمدرب', 'body' => 'يرجى استكمال تقييمات شهر :period يا كابتن :coach.'],
    'payment_expired' => ['title' => 'انتهاء مهلة الدفع', 'description' => 'عند انتهاء مهلة سداد دفعة معلقة — إلى ولي الأمر', 'body' => 'انتهت مهلة سداد الدفعة بقيمة :amount ج.م للاعب :player.'],
    'payment_proof_rejected' => ['title' => 'رفض إيصال الدفع', 'description' => 'عند رفض إيصال التحويل — إلى ولي الأمر', 'body' => 'تعذر قبول إيصال الدفع المرفق للاعب :player، يرجى إعادة الرفع.'],
    'proof_review_overdue' => ['title' => 'تأخر مراجعة الإيصالات', 'description' => 'تنبيه للإدارة عند تأخر مراجعة إيصالات الدفع', 'body' => 'يوجد :count إيصال دفع بانتظار المراجعة.'],
];
