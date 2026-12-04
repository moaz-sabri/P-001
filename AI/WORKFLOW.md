# سير العمل على P-001

## التشغيل محلياً
```bash
cp .env.example .env
docker compose up -d --build     # app-001 + web-001(nginx) + mysql-001 + redis-001
# افتح http://localhost:8080
```

## الاختبار (بدل PHPUnit)
```bash
bash tests/e2e.sh                 # 67 فحصاً على تثبيت جديد — شغّله بعد أي تعديل مهم
```
**لا تُعلن أي تعديل "جاهزاً" قبل تشغيل هذا الملف أو فحص مكافئ له.**

## إضافة لغة جديدة
1. انسخ `languages/en.json` إلى `languages/{code}.json` وترجم القيم (`_meta.name`, `_meta.dir`).
2. لا تعديل كود — `Lang::available()` يكتشف الملف تلقائياً، ويظهر في `/admin/settings`.

## إضافة نوع قسم جديد للصفحة الرئيسية (Section Type)
1. عرّف النوع في `app/Config/sections.php`.
2. أنشئ `templates/sections/<type>.twig`.
3. إن احتاج منطقاً خاصاً، أضفه في `App\Services\SectionService`.
4. نموذج التحرير في اللوحة يُولَّد تلقائياً من المخطط — لا حاجة لكود إضافي عادةً.

## إضافة مسار/ميزة في لوحة التحكم
1. Controller جديد أو method في `app/Controllers/Admin/AdminController.php`.
2. منطق العمل في `app/Services/`، الاستعلامات في `app/Repositories/` (تُرجع `app/Models/*`).
3. المسار في `public/index.php` مع `$guard` (`AdminOnly`) إن كان يتطلب تسجيل دخول.
4. أي نموذج POST يحتاج `csrf_field()` + `Session::csrfValid($r)`.
5. أي نص واجهة جديد → `t('...')` + المفتاح في كلا ملفي `languages/*.json`.

## إضافة عمود/جدول جديد لقاعدة البيانات
1. أضف ملف `database/migrations/NNNN_description.sql` جديد (الرقم التالي بعد الأحدث) — لا تُعدّل
   ملفات migrations موجودة.
2. استخدم الرموز البديلة `{ID} {TXT} {NOW} {ENGINE} {INT}` بدل أنواع أعمدة خاصة بمحرّك واحد،
   ليبقى الملف يعمل على MySQL وSQLite معاً (`Migrator::run()` يستبدلها تلقائياً).
3. إن أضفت عموداً لجدول له Model (`app/Models/*`) فلا تعديل مطلوب هناك — الـ DTO يعكس أي عمود
   جديد تلقائياً عبر `fromArray()`.

## النشر
راجع `docs/DEPLOYMENT.md` — الإنتاج بدون Docker، على خادم عادي بـ PHP-FPM + Nginx/Apache.

## قبل أي Commit
- `declare(strict_types=1)` موجود في كل ملف جديد
- لا نص عربي/إنجليزي ثابت في templates/layouts أو partials (استخدم `t()`)
- `tests/e2e.sh` يمر بدون فشل جديد
