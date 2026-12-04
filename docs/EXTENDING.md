# التوسعة والتطوير — وصفات جاهزة

كل وصفة تذكر الملفات التي تُعدَّل بالترتيب. بعد أي تغيير: شغّل `tests/e2e.sh` (انظر [DEVELOPER.md](DEVELOPER.md) §13) وأضف فحصًا لميزتك.

| أريد أن… | الوصفة |
|---|---|
| نوع موقع جديد (مطعم، عيادة…) | [1](#1-نوع-موقع-جديد) |
| قسم جديد للصفحة الرئيسية | [2](#2-قسم-جديد-للصفحة-الرئيسية) |
| حقل جديد في مخطط الأقسام | [3](#3-نوع-حقل-جديد-في-محرّر-الأقسام) |
| إعداد جديد للموقع | [4](#4-إعداد-جديد) |
| عمود جديد في العناصر (هجرة) | [5](#5-حقل-جديد-في-العناصر-مع-هجرة) |
| صفحة عامة جديدة | [6](#6-صفحة-عامة-جديدة) |
| شاشة جديدة في اللوحة | [7](#7-شاشة-إدارة-جديدة) |
| نوع طلب جديد | [8](#8-نوع-طلبنموذج-جديد) |
| إشعار عند ورود طلب (بريد/Webhook) | [9](#9-إشعار-عند-ورود-طلب) |
| تغيير التصميم أو اللغة | [10](#10-التصميم-واللغة) |
| تسليم القالب لعدة عملاء | [11](#11-سير-العمل-مع-عدة-عملاء) |

---

## 1. نوع موقع جديد
**الملف الوحيد:** `app/Config/site-types.php`
```php
'clinic' => [
    'label'   => 'عيادة',            // يظهر في شاشة الإعداد والإعدادات
    'item'    => 'خدمة', 'items' => 'الخدمات',
    'inquiry' => 'booking',          // message | order | booking
    'prices'  => true,               // إظهار الأسعار
    'cta'     => 'احجز موعدك',       // نص زر النموذج
    'sections'=> ['hero', 'about', 'items', 'hours', 'faq', 'contact'],  // الأقسام الابتدائية بالترتيب
],
```
لا شيء آخر مطلوب: يظهر تلقائيًا في شاشة الإعداد وصفحة الإعدادات ودليل المدير. الأقسام الابتدائية تُنشأ عند التثبيت فقط؛ تغيير النوع لاحقًا لا يلمس الأقسام الموجودة.

## 2. قسم جديد للصفحة الرئيسية
مثال: قسم فيديو.

**أ) المخطط — `app/Config/sections.php`:**
```php
'video' => [
    'label'  => 'فيديو',
    'fields' => [
        'url'     => ['url', 'رابط الفيديو (MP4)'],
        'caption' => ['textarea', 'وصف'],
        'poster'  => ['image', 'صورة الغلاف'],
    ],
    'defaults' => ['caption' => ''],
],
```
**ب) القالب — `templates/sections/video.twig`** (يستقبل `sec` و`d` وكل الحقول موجودة دائمًا):
```twig
{% if d.url %}
<section class="section"><div class="container text-center">
  <h2>{{ sec.title }}</h2>
  <video class="w-100 rounded" controls {% if d.poster %}poster="{{ url(d.poster) }}"{% endif %} src="{{ d.url }}"></video>
  <p class="text-secondary mt-2">{{ d.caption }}</p>
</div></section>
{% endif %}
```
**ج)** يظهر في قائمة «+ إضافة قسم» ونموذج تحريره يُولَّد تلقائيًا. (إن أردت وصفه في دليل المدير أضف سطرًا في خريطة الأوصاف داخل `templates/admin/help.twig`.)

> ملاحظة CSP: `frame-src` يسمح بـ Google Maps فقط. لتضمين YouTube/Vimeo أضف النطاق في ترويسة CSP داخل `public/index.php`.

**أنواع الحقول المتاحة** (`['kind', 'تسمية', extra]`):

| kind | الإدخال | القيمة المخزّنة | extra |
|---|---|---|---|
| `text` | سطر | string | — |
| `textarea` | نص طويل | string | — |
| `url` | رابط | string (يُقبل `http(s)`, `/`, `#`, `mailto:`, `tel:` فقط) | — |
| `image` | رفع صورة | مسار `uploads/…` | — |
| `images` | رفع عدة صور | مصفوفة مسارات | — |
| `select` | قائمة | مفتاح الخيار | `[key => label]` |
| `number` | رقم 1–60 | int | — |
| `lines` | سطر لكل عنصر، أعمدة بـ `|` | مصفوفة مصفوفات | أسماء الأعمدة `['العنوان','الوصف']` |

القوالب تقرأ `lines` كـ `for r in d.list` ثم `r[0] r[1] …`.

**قسم يحتاج بيانات من القاعدة** (مثل `items`): أضف جلبها في `SiteController::home()` داخل `Cache::remember('home', …)` كما يفعل نوع `items`.

## 3. نوع حقل جديد في محرّر الأقسام
مثال: `color`.
1. `SectionService::updateFromRequest()` — أضف `case 'color':` يتحقق من الصيغة ويحفظها.
2. `SectionService::hydrate()` — أضف القيمة الفارغة في `match`.
3. `templates/admin/section_edit.twig` — أضف فرع `elseif kind == 'color'` يرسم الإدخال بالاسم `f[{{ name }}]`.
4. استعمله في `app/Config/sections.php`.

## 4. إعداد جديد
مثال: `google_analytics_id`.
1. `app/Config/settings.php`: `'ga_id' => '',` (بدونه يُرفض المفتاح).
2. تحقق خاص إن لزم: أضف فرعًا في `match` داخل `SettingsService::save()`؛ الافتراضي يقصّ إلى 300 حرفًا فقط.
3. `templates/admin/settings.twig`: أضف حقل `s[ga_id]` (أو أضفه إلى مصفوفة حقول التواصل).
4. استعمله في القالب: `{{ s.ga_id }}`.
الحفظ يُبطل الكاش تلقائيًا.

> الإعدادات النصّية البسيطة تُحفظ كنصوص؛ للقيم البنيوية (قوائم) استعمل أقسامًا لا إعدادات.

## 5. حقل جديد في العناصر (مع هجرة)
مثال: `sku`.
1. **الهجرة** — `app/Core/Migrator.php`، أضف في **نهاية** `MIGRATIONS` (لا تعدّل ما سبق):
   ```php
   private const MIGRATIONS = [
       ['ALTER TABLE items ADD COLUMN sku VARCHAR(60) NULL'],
   ];
   ```
   تُطبَّق تلقائيًا عند أول طلب على كل تثبيت، مرة واحدة، وتُسجَّل في `settings._schema`. استعمل `{INT}` و`{TXT}` لأنواع متوافقة بين MySQL وSQLite. للتثبيتات الجديدة تُطبَّق فوق الجداول الأساسية بنفس الترتيب.
2. `ItemService::save()` — أضف `'sku' => $r->str('sku', 60),` إلى مصفوفة `$data` (المستودع يحفظ أي مفتاح تمرّره).
3. `templates/admin/item_form.twig` — حقل `name="sku"` بقيمة `item.sku ?? ''`.
4. `templates/pages/item.twig` — اعرضه.
تلميح: لا حاجة لتعديل `ItemRepository` لأن `save()` عام؛ أضف عمودًا إلى `list()` فقط إن احتجت البحث به.

## 6. صفحة عامة جديدة
مثال: `/about-us`.
1. `SiteController`:
   ```php
   public function about(Request $r): Response
   {
       return $this->render('pages/about', ['title' => 'من نحن']);
   }
   ```
2. `templates/pages/about.twig`:
   ```twig
   {% extends 'layouts/site.twig' %}
   {% block title %}من نحن | {{ s.name }}{% endblock %}
   {% block content %}<section class="section"><div class="container">…</div></section>{% endblock %}
   ```
3. المسار في `public/index.php`: `$router->get('/about-us', [$site, 'about']);`
4. رابط في `layouts/site.twig` (داخل `navbar-nav`).
للمحتوى الثقيل خزّنه بـ `Cache::remember()`؛ سيُبطل مع أي تعديل إداري.

## 7. شاشة إدارة جديدة
مثال: «الأخبار».
1. المستودع (SQL) + الخدمة (التحقق) — انسخ نمط `CategoryRepository`/`ItemService`.
2. دوال في `AdminController` (`page()` يلفّ العرض بتخطيط اللوحة): `news()`, `newsSave()`, `newsDelete()`.
3. المسارات **مع `$guard`**:
   ```php
   $router->get('/admin/news', [$adm, 'news'], $guard);
   $router->post('/admin/news', [$adm, 'newsSave'], $guard);
   ```
   `AdminOnly` يفحص الدخول وCSRF ويُبطل الكاش بعد كل POST.
4. القوالب: `templates/admin/news.twig` تمدّد `layouts/admin.twig` وتستعمل `{{ csrf_field() }}` في كل نموذج.
5. رابط في الشريط الجانبي `layouts/admin.twig`.
إن كبر `AdminController` فافصل متحكمًا جديدًا في `app/Controllers/Admin/` (يرث `BaseController`).

## 8. نوع طلب/نموذج جديد
مثال: `quote` (طلب عرض سعر).
1. `app/Config/site-types.php`: `'inquiry' => 'quote'`.
2. `templates/partials/inquiry_form.twig`: أضف فرع `elseif kind == 'quote'` بحقوله، ونص الزر.
3. `InquiryService::submit()`: تحقق من حقول النوع الجديد وخزّنها (أعمدة جديدة ← وصفة 5 على جدول `inquiries`).
4. تسمية الشاشة: خريطة `{'booking':…}` في `layouts/admin.twig` و`admin/help.twig`، ورسالة النجاح في `SiteController::inquire()`.

## 9. إشعار عند ورود طلب
أنسب مكان: نهاية `InquiryService::submit()` بعد `$this->repo->create(...)`.
```php
// بريد (يتطلب إعداد mail/SMTP في الاستضافة)
if ($to = (new SettingsService())->get('email')) {
    @mail($to, 'طلب جديد', "من: $name\nهاتف: $phone", 'Content-Type: text/plain; charset=UTF-8');
}
// Webhook (مثلاً n8n)
$ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 3, 'header' => 'Content-Type: application/json',
    'content' => json_encode(['name' => $name, 'phone' => $phone, 'kind' => $kind])]]);
@file_get_contents((string) env('WEBHOOK_URL'), false, $ctx);
```
احرص أن **لا يفشل الطلب** إن فشل الإشعار: سجّل الخطأ بـ `Logger::error()` ولا ترمِ استثناءً. وللأحمال الأكبر استعمل طابورًا (Redis list) ومعالجًا منفصلًا.

## 10. التصميم واللغة
- **الألوان والحواف والوضع:** من لوحة الإعدادات (لا كود).
- **تصميم أعمق:** `resources/sass/_theme.scss` (متغيرات وأزرار) و`_site.scss` (مكوّنات)، ثم `npm run build` وارفع الناتج. لتغيير متغيرات Bootstrap نفسها عرّفها قبل `@import "bootstrap"` في `app.scss`.
- **قالب قسم بديل:** عدّل `templates/sections/<type>.twig` مباشرة؛ أو أنشئ نوعًا جديدًا (وصفة 2) بدل كسر القديم.
- **لغة جديدة:** انسخ `languages/en.json` إلى `languages/{code}.json` وترجم القيم (`_meta.name`, `_meta.dir`) — لا تعديل كود. `Lang::available()` يكتشف الملف تلقائياً ويظهر في `/admin/settings`. نصوص الواجهة تمرّ عبر `{{ t('key') }}` في Twig؛ `SettingsService` لم يعد يحصر `lang` في قائمة ثابتة، بل يتحقق مقابل `Lang::available()`.

## 11. سير العمل مع عدة عملاء
القالب نسخة مستقلة لكل عميل:
1. اعمل **fork** أو انسخ المستودع باسم العميل.
2. ثبّته على استضافته (انظر [DEPLOYMENT.md](DEPLOYMENT.md))، واختر النوع وأنشئ حساب المدير، وسلّمه دليل `/admin/help`.
3. أي تخصيص خاص بالعميل ضعه في فرع العميل: `app/Config/*` والقوالب والـ SCSS.
4. لسحب تحسينات القالب الأم: أضفه كـ `upstream` ثم `git merge upstream/main`. الهجرات مرقّمة لذلك تُطبَّق تلقائيًا على قاعدة العميل عند أول طلب بعد التحديث.
5. لا تضع بيانات العميل (`.env`, `storage/`, `public/uploads/`) في Git؛ هي في `.gitignore`.
