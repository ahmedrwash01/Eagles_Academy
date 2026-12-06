<?php

declare(strict_types=1);

return [
    'teams' => [
        'create_title' => 'إنشاء فريق جديد',
        'edit_title' => 'تعديل فريق :name',
        'created' => 'تم إنشاء الفريق :name بنجاح.',
        'updated' => 'تم تحديث بيانات الفريق :name.',
        'deleted' => 'تم حذف الفريق بنجاح.',
        'age_single' => '{1} سنة واحدة|{2} سنتان|[3,10] :count سنوات|[11,*] :count سنة',
        'age_range' => '[1,10] :min–:max سنوات|[11,*] :min–:max سنة',
        'columns' => [
            'team' => 'الفريق',
            'ages' => 'الأعمار',
            'coach' => 'المدرب',
            'players' => 'اللاعبون',
            'training_days' => 'أيام التدريب',
            'pitch' => 'الملعب',
            'competitions' => 'البطولات',
            'actions' => 'الإجراءات',
        ],
        'fields' => [
            'details_section' => 'بيانات الفريق',
            'name_ar' => 'اسم الفريق (عربي)',
            'name_en' => 'اسم الفريق (إنجليزي)',
            'name_hint' => 'يمكن ترك الاسمين فارغين عند إدخال سنة الميلاد ليتم التوليد تلقائياً.',
            'coach' => 'المدرب المسؤول',
            'no_coach' => 'بدون مدرب',
            'birth_year' => 'سنة الميلاد (اختياري)',
            'age_min' => 'الحد الأدنى للعمر',
            'age_max' => 'الحد الأقصى للعمر',
            'default_pitch' => 'الملعب الافتراضي',
            'no_pitch' => 'بدون ملعب محدد',
            'competitions' => 'البطولات المشارك بها',
            'new_competition' => '+ بطولة جديدة',
        ],
        'danger_zone' => 'منطقة الخطر',
        'danger_description' => 'يمكن حذف الفريق فقط في حال عدم وجود لاعبين أو حصص أو مباريات قادمة.',
        'delete_title' => 'حذف الفريق',
        'delete_confirm' => 'هل أنت متأكد من حذف هذا الفريق؟',
        'delete_button' => 'حذف الفريق',
        'edit_link' => 'تعديل',
    ],
    'competitions' => [
        'modal_title' => 'إضافة بطولة جديدة',
        'name_ar' => 'اسم البطولة (عربي)',
        'name_en' => 'اسم البطولة (إنجليزي)',
        'save' => 'إضافة البطولة',
        'created' => 'تمت إضافة البطولة.',
    ],
    'errors' => [
        'team_has_players' => 'لا يمكن حذف الفريق لوجود لاعبين مسجلين به.',
        'team_has_future_sessions' => 'لا يمكن حذف الفريق لوجود حصص تدريبية قادمة.',
        'team_has_future_fixtures' => 'لا يمكن حذف الفريق لوجود مباريات قادمة.',
    ],
    'validation' => [
        'name_or_birth_year_required' => 'يجب إدخال اسم الفريق أو سنة الميلاد على الأقل.',
    ],
];
