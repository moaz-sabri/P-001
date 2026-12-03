# محركات البحث (SEO) والنتائج المعزّزة

## ما الذي يضيفه القالب تلقائيًا
- `canonical` و`robots` و Open Graph وTwitter Card لكل صفحة.
- بيانات schema.org بصيغة JSON-LD:
  - **الرئيسية:** `LocalBusiness`/`Organization` (الشركة) + `WebSite` (بحث الموقع) + `ItemList` + `FAQPage` من قسم الأسئلة الشائعة.
  - **قائمة العناصر:** `BreadcrumbList` + `ItemList`.
  - **صفحة العنصر:** `Product` (متجر) أو `Service` (حجوزات/تعريفي) أو `CreativeWork` (معرض أعمال) مع الصور والعلامة التجارية وSKU والمواصفات (`additionalProperty`) و`Offer` (السعر والعملة والتوفر) والشركة البائعة.
- `/sitemap.xml` (مع صور المنتجات) و`/robots.txt` (يمنع `/admin` والبحث الداخلي).
- صفحات الإدارة والـ 404 ونتائج `?q=` تحمل `noindex`.

## الإعداد
1. في `.env`: `APP_URL=https://دومينك` (بدون `/` في النهاية).
2. لوحة التحكم ← الإعدادات ← «محركات البحث»: الاسم الرسمي، المدينة، رمز الدولة (`SA`)، رمز العملة (`SAR`).
3. لكل منتج: العلامة التجارية، SKU، التوفر، المواصفات (سطر لكل مواصفة: `الاسم | القيمة`)، وصورة (يفضّل 1200×900 فأكثر).
4. أرسل `https://دومينك/sitemap.xml` في Google Search Console.

## الاختبار
```bash
php bin/console seed-demo      # شركة ومنتجات وهمية كاملة (admin / demo12345)
```
ثم افحص صفحة منتج في [Rich Results Test](https://search.google.com/test/rich-results) و[Schema Validator](https://validator.schema.org/).

## ملاحظات
- لا تضف تقييمات (`aggregateRating`) أو مراجعات غير حقيقية: تخالف سياسات Google.
- ظهور السعر والصورة والتوفر في النتائج قرار Google ولا يُضمن؛ المطلوب بيانات صحيحة تطابق ما يراه الزائر.
- `FAQPage` صالح تقنيًا، لكن Google يعرضه كنتيجة معزّزة لمواقع محدودة فقط.
