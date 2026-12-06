<?php

declare(strict_types=1);

return [
    'title' => 'التشكيل',
    'subtitle' => ':team × :opponent · :date · :time · :competition',
    'no_competition' => 'مباراة ودية',
    'last_edited' => 'آخر تعديل بواسطة :name من :via · :ago',
    'via' => [
        'dashboard' => 'لوحة التحكم',
        'coach_app' => 'تطبيق المدرب',
    ],
    'statuses' => [
        'none' => 'لم يُحدد',
        'draft' => 'مسودة',
        'published' => 'منشور',
    ],
    'locked_banner' => 'بدأت المباراة أو تم إلغاؤها — التشكيل للعرض فقط ولا يمكن تعديله.',
    'empty_title' => 'لا توجد مباريات قادمة',
    'empty_description' => 'أضف مباراة في الجدول أولاً لتتمكن من إعداد التشكيل الأساسي والبدلاء.',
    'add_match_link' => 'إضافة مباراة في الجدول',
    'attack_direction' => 'اتجاه الهجوم',
    'bench_title' => 'البدلاء',
    'bench_empty' => 'لا يوجد لاعبون على دكة البدلاء.',
    'swap' => 'تبديل',
    'selected' => 'محدد',
    'unavailable_title' => 'غير متاحين',
    'unavailable_reasons' => [
        'injured' => 'مصاب',
        'suspended' => 'اشتراك موقوف',
        'frozen' => 'اشتراك مجمد',
    ],
    'clear_injury' => 'إنهاء الإصابة',
    'info_title' => 'صلاحيات التعديل والنشر',
    'info_body' => 'يمكن لمدرب الفريق تعديل التشكيل من تطبيق المدرب أو للإدارة تعديله من هنا. عند النشر يتم إشعار اللاعبين وأولياء الأمور.',
    'save_draft' => 'حفظ كمسودة',
    'publish' => 'نشر في التطبيق',
    'confirm_unpublish_title' => 'إخفاء التشكيل المنشور؟',
    'confirm_unpublish_body' => 'التشكيل منشور حالياً. الحفظ كمسودة سيخفيه عن اللاعبين وأولياء الأمور.',
    'draft_saved_toast' => 'تم حفظ التشكيل كمسودة.',
    'published_toast' => 'تم نشر التشكيل في التطبيق.',
    'errors' => [
        'locked' => 'لا يمكن تعديل التشكيل بعد انطلاق المباراة أو إلغائها.',
        'stale_version' => 'تم تعديل التشكيل بواسطة :name من :via، يرجى إعادة تحميل الصفحة.',
    ],
    'validation' => [
        'publish_requires_eleven' => 'يتطلب النشر تحديد 11 لاعباً أساسياً.',
        'duplicate_players' => 'لا يمكن تكرار نفس اللاعب في التشكيل أو البدلاء.',
        'ineligible_player' => 'أحد اللاعبين المختارين غير متاح أو لا ينتمي لهذا الفريق.',
    ],
];
