<?php

declare(strict_types=1);

return [
    'page_title' => 'الإشعارات',
    'page_subtitle' => 'إرسال الإشعارات ومتابعة سجل التسليم والقراءة والإشعارات التلقائية',
    'send_card' => 'إرسال إشعار',
    'automatic_card' => 'الإشعارات التلقائية',
    'more_automatic' => 'المزيد من الإشعارات التلقائية',
    'log_card' => 'سجل الإشعارات',
    'types' => [
        'general' => 'عام', 'payment' => 'دفع', 'training' => 'تدريب', 'attendance' => 'حضور',
        'rating' => 'تقييم', 'lineup' => 'تشكيل', 'account' => 'حساب', 'trip' => 'رحلة',
        'news' => 'خبر', 'complaint' => 'شكوى', 'schedule' => 'جدول', 'booking' => 'تدريب خاص',
    ],
    'statuses' => [
        'scheduled' => 'مجدول', 'queued' => 'في الانتظار', 'sending' => 'جارٍ الإرسال',
        'sent' => 'مرسل', 'cancelled' => 'ملغى', 'failed' => 'فشل',
    ],
    'audiences' => [
        'all' => 'الجميع', 'parents' => 'أولياء الأمور', 'players' => 'اللاعبون', 'coaches' => 'المدربون',
        'team' => 'فريق محدد', 'players_list' => 'لاعبون محددون', 'late_payers' => 'المتأخرون عن السداد',
    ],
    'audience_labels' => [
        'all' => 'الجميع - :count مستخدم',
        'parents' => 'أولياء الأمور - :count',
        'players' => 'اللاعبون - :count',
        'coaches' => 'المدربون - :count',
        'team' => 'لاعبو وأولياء أمور :team - :count مستخدم',
        'players_list' => 'لاعبون محددون - :count',
        'late_payers' => 'المتأخرون عن السداد - :count',
    ],
    'fields' => [
        'who_receives' => 'من يستقبل الإشعار؟',
        'will_reach' => 'سيصل إلى: :label',
        'team' => 'الفريق',
        'players' => 'اختر اللاعبين',
        'type' => 'نوع الإشعار (يحدد الأيقونة في التطبيق)',
        'title_ar' => 'العنوان (عربي)',
        'title_en' => 'العنوان (إنجليزي)',
        'body_ar' => 'نص الرسالة (عربي)',
        'body_en' => 'نص الرسالة (إنجليزي)',
        'send_now' => 'إرسال الآن',
        'scheduled' => 'مجدول',
        'scheduled_at' => 'تاريخ ووقت الإرسال',
        'search_placeholder' => 'ابحث بالعنوان...',
    ],
    'actions' => [
        'send' => 'إرسال الإشعار',
        'confirm_large' => 'سيصل هذا الإشعار إلى :count مستخدم. هل تريد المتابعة؟',
        'edit_text' => 'تعديل النص',
        'save_template' => 'حفظ النص',
        'reset_default' => 'استعادة الافتراضي',
        'cancel_scheduled' => 'إلغاء الجدولة',
        'retry_failed' => 'إعادة محاولة الفاشل',
        'back' => 'عودة',
        'filter' => 'تصفية',
    ],
    'log' => [
        'title' => 'الإشعار', 'audience' => 'الجمهور', 'by' => 'بواسطة', 'time' => 'الوقت',
        'read_rate' => 'نسبة القراءة', 'status' => 'الحالة', 'automatic' => 'تلقائي',
        'empty' => 'لا توجد إشعارات مسجلة.',
        'recipients' => 'المستلمون', 'delivered' => 'تم التسليم', 'read' => 'تمت القراءة',
        'failed' => 'فشل الإرسال', 'skipped' => 'تم التخطي',
    ],
    'errors' => [
        'unknown_placeholders' => 'متغيرات غير مسموح بها: :placeholders',
        'only_scheduled_cancellable' => 'يمكن إلغاء الإشعارات المجدولة فقط.',
    ],
    'flash' => [
        'sent' => 'تمت جدولة إرسال الإشعار بنجاح.',
        'cancelled' => 'تم إلغاء الإشعار المجدول.',
        'retried' => 'تمت إعادة محاولة الإرسال للفاشلين.',
        'rule_updated' => 'تم تحديث حالة الإشعار التلقائي.',
        'template_saved' => 'تم حفظ نص الإشعار.',
        'template_reset' => 'تمت استعادة النص الافتراضي.',
    ],
];
