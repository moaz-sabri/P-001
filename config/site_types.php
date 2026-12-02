<?php
declare(strict_types=1);

/**
 * Site types (presets). Pick one at setup; it only sets labels, behaviour and the starting landing sections.
 * Everything is editable later from the admin panel. Add a new type by adding one entry here.
 *
 * inquiry: message (contact only) | order (name, phone, quantity, notes) | booking (name, phone, date, time)
 */
return [
    'portfolio' => [
        'label' => 'معرض أعمال',
        'item' => 'عمل', 'items' => 'الأعمال', 'inquiry' => 'message', 'prices' => false,
        'cta' => 'اطلب مشروعك',
        'sections' => ['hero', 'about', 'items', 'features', 'testimonials', 'contact'],
    ],
    'shop' => [
        'label' => 'متجر بسيط',
        'item' => 'منتج', 'items' => 'المنتجات', 'inquiry' => 'order', 'prices' => true,
        'cta' => 'اطلب الآن',
        'sections' => ['hero', 'features', 'items', 'faq', 'contact'],
    ],
    'booking' => [
        'label' => 'مواعيد وحجوزات',
        'item' => 'خدمة', 'items' => 'الخدمات', 'inquiry' => 'booking', 'prices' => true,
        'cta' => 'احجز موعدًا',
        'sections' => ['hero', 'about', 'items', 'hours', 'faq', 'contact'],
    ],
    'business' => [
        'label' => 'موقع تعريفي',
        'item' => 'خدمة', 'items' => 'الخدمات', 'inquiry' => 'message', 'prices' => false,
        'cta' => 'تواصل معنا',
        'sections' => ['hero', 'about', 'stats', 'features', 'faq', 'contact'],
    ],
];
