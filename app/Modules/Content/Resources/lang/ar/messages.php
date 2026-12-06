<?php

declare(strict_types=1);

return [
    'page_title' => 'المحتوى والشكاوى',
    'page_subtitle' => 'إدارة أخبار الأكاديمية والشكاوى والاقتراحات',
    'open_academy_pages' => 'صفحات الأكاديمية',
    'tabs' => [
        'news' => 'الأخبار',
    ],
    'categories' => [
        'training' => 'التدريب',
        'matches' => 'المباريات',
        'trips' => 'الرحلات',
        'academy' => 'الأكاديمية',
        'events' => 'الفعاليات',
    ],
    'statuses' => [
        'all' => 'الكل',
        'published' => 'منشور',
        'scheduled' => 'مجدول',
        'draft' => 'مسودة',
    ],
    'actions' => [
        'new_post' => 'خبر جديد',
        'edit' => 'تعديل',
        'save' => 'حفظ الخبر',
        'publish_now' => 'نشر الآن',
        'unpublish' => 'إلغاء النشر',
        'delete' => 'حذف',
        'cancel' => 'إلغاء',
        'confirm_delete' => 'تأكيد الحذف',
        'remove_image' => 'حذف الصورة',
    ],
    'filters' => [
        'all_categories' => 'كل التصنيفات',
        'search_placeholder' => 'ابحث بعنوان الخبر...',
        'search' => 'بحث',
        'reset' => 'إعادة ضبط',
    ],
    'fields' => [
        'title_ar' => 'العنوان (عربي)',
        'title_en' => 'العنوان (إنجليزي - اختياري)',
        'body_ar' => 'المحتوى (عربي)',
        'body_en' => 'المحتوى (إنجليزي - اختياري)',
        'category' => 'التصنيف',
        'status' => 'الحالة',
        'published_at' => 'تاريخ ووقت النشر',
        'image' => 'صورة الغلاف (JPG, PNG, WEBP حتى 3 ميجابايت)',
        'notify_on_publish' => 'إرسال إشعار لأولياء الأمور عند النشر',
        'en_hint' => 'في حال إدخال الترجمة الإنجليزية يجب إدخال العنوان والمحتوى معاً.',
    ],
    'meta' => [
        'views' => ':count مشاهدة',
        'notified' => 'تم الإشعار',
        'delete_confirm' => 'هل أنت متأكد من حذف الخبر ":title"؟',
        'empty' => 'لا توجد أخبار مطابقة للبحث الحالي.',
    ],
    'flash' => [
        'news_saved' => 'تم حفظ الخبر بنجاح.',
        'news_unpublished' => 'تم تحويل الخبر إلى مسودة.',
        'news_deleted' => 'تم حذف الخبر بنجاح.',
    ],
];
