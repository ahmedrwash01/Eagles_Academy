<?php

declare(strict_types=1);

return [
    'title' => 'المخزون',
    'new_item' => '+ صنف جديد',
    'edit_item' => 'تعديل صنف',
    'add_qty' => 'إضافة كمية',
    'price_note' => 'يتم تعديل أسعار الاشتراكات وباقات التدريب الخاص من صفحة الاشتراكات والتفعيل.',
    'categories' => ['clothing' => 'ملابس', 'equipment' => 'أدوات'],
    'alerts' => [
        'size_sold_out' => 'نفد مقاس :size - اطلب كمية',
        'size_low' => 'كمية منخفضة لمقاس :size',
        'sold_out' => 'نفدت الكمية - اطلب كمية',
        'low' => 'كمية منخفضة',
    ],
    'table' => ['item' => 'الصنف', 'price' => 'السعر', 'total' => 'الإجمالي', 'alerts' => 'التنبيهات', 'actions' => 'إجراءات', 'edit' => 'تعديل'],
    'form' => [
        'name_ar' => 'الاسم بالعربية',
        'name_en' => 'الاسم بالإنجليزية',
        'category' => 'التصنيف',
        'price' => 'السعر (ج.م)',
        'has_sizes' => 'له مقاسات',
        'kit_item' => 'ربط بطقم اللاعب (اختياري)',
        'no_kit' => 'بدون ربط',
        'threshold' => 'حد التنبيه لانخفاض المخزون',
        'is_active' => 'نشط للبيع',
        'initial_qty' => 'الكمية الافتتاحية',
        'size_qty' => 'كمية مقاس :size',
        'product' => 'الصنف',
        'size' => 'المقاس (إن وجد)',
        'quantity' => 'الكمية المضافة',
        'save' => 'حفظ الصنف',
        'back' => 'العودة للوردية والمخزون',
    ],
    'flash' => ['product_created' => 'تم إضافة الصنف.', 'product_updated' => 'تم تحديث الصنف.', 'stock_added' => 'تمت إضافة الكمية للمخزون.'],
    'errors' => [
        'insufficient' => 'المخزون غير كافٍ للصنف :name.',
        'insufficient_sized' => 'المخزون غير كافٍ للصنف :name (مقاس :size).',
        'size_required' => 'يجب تحديد مقاس اللاعب قبل تسليم :name.',
    ],
];
