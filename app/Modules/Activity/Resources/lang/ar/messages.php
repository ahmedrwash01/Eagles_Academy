<?php

declare(strict_types=1);

return [
    'actions' => [
        'pos' => [
            'invoice_paid' => 'أتم دفع فاتورة نقطة البيع :number بقيمة :total ج.م',
            'invoice_returned' => 'أرجع فاتورة نقطة البيع :number بقيمة :total ج.م',
            'shift_closed' => 'أغلق وردية نقطة البيع #:id (الفرق: :difference ج.م)',
        ],
        'players' => [
            'activated' => 'فعّل حساب اللاعب :name',
            'rejected' => 'رفض طلب تسجيل اللاعب :name',
            'suspended' => 'أوقف حساب اللاعب :name',
            'reactivated' => 'أعاد تفعيل اللاعب :name',
        ],
        'billing' => [
            'payment_confirmed' => 'أكد دفعة يدوية بقيمة :amount ج.م للاعب :player',
            'subscription_frozen' => 'جمّد اشتراك اللاعب :player حتى :ends_on',
        ],
        'complaints' => [
            'replied' => 'ردّ على الشكوى :reference',
        ],
        'content' => [
            'news_published' => 'نشر خبر/إعلان #:id (:category)',
        ],
        'lineup' => [
            'published' => 'نشر تشكيلة المباراة #:id',
        ],
        'private_bookings' => [
            'confirmed' => 'أكد الحجز الخاص #:id',
        ],
        'trips' => [
            'cancelled' => 'ألغى الرحلة #:id',
        ],
        'access' => [
            'user_created' => 'أنشأ حساب مستخدم جديد: :name',
            'user_pages_changed' => 'عدّل صلاحيات المستخدم :name',
            'user_suspended' => 'أوقف حساب المستخدم :name',
            'user_reactivated' => 'أعاد تفعيل حساب المستخدم :name',
            'user_password_reset' => 'أعاد تعيين كلمة مرور المستخدم :name',
        ],
        'settings' => [
            'updated' => 'حدّث إعدادات النظام (:count بند)',
        ],
    ],
];
