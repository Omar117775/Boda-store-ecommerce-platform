<?php

return [
    'title' => 'سلة التسوق',
    'drawer_title' => 'السلة',
    'empty_title' => 'سلتك فارغة',
    'empty_text' => 'لا شيء هنا بعد. المجموعات مكان جيد للبداية.',

    'summary' => [
        'title' => 'ملخص الطلب',
        'subtotal' => 'المجموع الفرعي',
        'discount' => 'الخصم',
        'shipping' => 'الشحن',
        'shipping_at_checkout' => 'يُحتسب عند إتمام الطلب',
        'total' => 'الإجمالي',
        'items' => ':count منتجات',
        'items_one' => 'منتج واحد',
        'free_shipping_progress' => 'أضف :amount للحصول على شحن عادي مجاني',
        'free_shipping_reached' => 'حصلت على الشحن العادي مجانًا',
    ],

    'coupon' => [
        'label' => 'كود الخصم',
        'placeholder' => 'أدخل الكود',
        'applied' => 'تم تطبيق الكود :code',
        'remove' => 'إزالة الكود',
    ],

    'errors' => [
        'unavailable' => 'هذا المنتج لم يعد متاحًا.',
        'select_options' => 'من فضلك اختر الخيارات أولًا.',
        'invalid_variant' => 'هذا الخيار غير متاح.',
        'out_of_stock' => 'هذا المنتج غير متوفر حاليًا.',
        'stock_limited' => 'المتاح :count فقط — تم تعديل الكمية.',
        'insufficient_stock' => 'الكمية غير كافية من :name.',
        'max_quantity' => 'وصلت إلى الحد الأقصى للكمية.',
    ],

    'notices' => [
        'removed' => ':name لم يعد متاحًا وتمت إزالته من سلتك.',
        'removed_out_of_stock' => 'نفد :name وتمت إزالته من سلتك.',
        'quantity_reduced' => 'خفّضنا كمية :name إلى :count، فهذا كل المتاح لدينا.',
        'added' => 'تمت الإضافة إلى سلتك.',
        'updated' => 'تم تحديث السلة.',
        'item_removed' => 'تمت إزالة المنتج.',
        'cleared' => 'تم إفراغ السلة.',
    ],
];
