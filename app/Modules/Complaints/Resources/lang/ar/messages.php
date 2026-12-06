<?php

declare(strict_types=1);

return [
    'tabs' => [
        'complaints' => 'الشكاوى والاقتراحات',
    ],
    'types' => [
        'complaint' => 'شكوى',
        'suggestion' => 'اقتراح',
    ],
    'sources' => [
        'app' => 'التطبيق',
        'dashboard' => 'لوحة التحكم',
    ],
    'statuses' => [
        'new' => 'جديد',
        'in_progress' => 'قيد المتابعة',
        'resolved' => 'تم الحل',
        'all' => 'الكل',
    ],
    'actions' => [
        'log_complaint' => 'تسجيل شكوى / اقتراح',
        'manage_categories' => 'إدارة التصنيفات',
        'send_reply' => 'إرسال الرد',
        'update_status' => 'تحديث الحالة',
        'whatsapp' => 'واتساب ولي الأمر',
        'add_category' => 'إضافة تصنيف',
        'save' => 'حفظ',
        'archive' => 'أرشفة',
        'restore' => 'استعادة',
        'close' => 'إغلاق',
        'search' => 'بحث',
    ],
    'filters' => [
        'all_types' => 'كل الأنواع',
        'all_categories' => 'كل التصنيفات',
        'search_placeholder' => 'رقم المرجع، الموضوع، اسم أو هاتف ولي الأمر...',
    ],
    'fields' => [
        'type' => 'النوع',
        'category' => 'التصنيف',
        'guardian' => 'ولي الأمر (اختياري)',
        'guardian_search' => 'ابحث بالاسم أو رقم الهاتف...',
        'player' => 'اللاعب (اختياري)',
        'subject' => 'الموضوع',
        'body' => 'التفاصيل',
        'reply_body' => 'نص الرد',
        'reply_status' => 'تحديث الحالة بعد الرد',
        'name_ar' => 'الاسم بالعربية',
        'name_en' => 'الاسم بالإنجليزية',
        'sort_order' => 'الترتيب',
    ],
    'meta' => [
        'reference' => 'المرجع',
        'replies' => 'سجل الردود',
        'no_replies' => 'لا توجد ردود مسجلة بعد.',
        'select_prompt' => 'اختر شكوى أو اقتراحاً من القائمة لعرض التفاصيل والرد.',
        'empty' => 'لا توجد شكاوى أو اقتراحات مطابقة.',
        'archived' => 'مؤرشف',
        'no_guardian' => 'بدون ولي أمر مرتبط',
    ],
    'whatsapp_intro' => 'مرحباً، بخصوص رسالتكم رقم :reference في أكاديمية النسور:',
    'flash' => [
        'created' => 'تم تسجيل الشكوى بنجاح.',
        'replied' => 'تم إرسال الرد بنجاح.',
        'status_updated' => 'تم تحديث الحالة.',
        'category_saved' => 'تم حفظ التصنيف بنجاح.',
        'category_updated' => 'تم تحديث حالة التصنيف.',
    ],
];
