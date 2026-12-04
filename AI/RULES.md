# قواعد العمل على P-001 (لأدوات الذكاء الاصطناعي والمطوّرين)

هذه القواعد تعكس ما هو **مُطبَّق فعلياً** في الكود — التزم بها بدل إعادة اختراع نمط جديد.

1. **Controller → Service → Repository** — Controller لا يستعلم DB مباشرة، Service لا يطبع HTML.
2. **`declare(strict_types=1)`** في كل ملف PHP جديد، بلا استثناء.
3. **Prepared Statements فقط** — عبر `App\Core\Database::all()/one()/run()/insert()/update()`
   أو `PDO::prepare()` مباشرة داخل Repository. لا تركيب SQL من متغيرات أبداً.
4. **الإعدادات القابلة للتعديل من اللوحة** (اسم الموقع، الألوان، اللغة، الوضع...) تُعدَّل حصراً
   عبر `SettingsService::save()` — فيه التحقق (validation) لكل مفتاح. لا تكتب مباشرة في
   `SettingsRepository` لتفادي تخطّي التحقق. **لا يوجد `app/Models/Setting`** — الإعدادات
   خريطة مفتاح/قيمة مسطّحة (`array<string,string>`) وليست مجموعة صفوف؛ هذا تصميم متعمّد وليس نقصاً.
5. **نصوص واجهة الموقع (ليست محتوى المدير)** تمرّ عبر `{{ t('key') }}` في Twig و
   `languages/ar.json` + `languages/en.json`. لا تكتب نصاً عربياً أو إنجليزياً ثابتاً في
   `templates/layouts/*.twig` أو `templates/partials/*.twig`. لإضافة لغة: ملف
   `languages/{code}.json` بنفس المفاتيح — لا تعديل كود مطلوب.
6. **`public/` فقط** قابل للوصول عبر الويب. لا ملف إعداد أو سر يوضع هناك.
7. **CSRF إلزامي** على كل POST/PUT/DELETE من لوحة التحكم — استخدم `csrf_field()` في النموذج
   و`Session::csrfValid($r)` في المعالج (نفس نمط `AuthMiddleware`/`AdminOnly`).
8. **كلمات المرور**: `password_hash()`/`password_verify()` فقط — ممنوع MD5/SHA1/تشفير مخصّص
   (مطبّق أصلاً في `AuthService`، لا تغيّره).
9. **رفع الملفات**: عبر `App\Core\Uploader::image()` فقط — يتحقق من MIME الحقيقي، يعيد الترميز
   بـ GD (يُزيل أي payload/EXIF)، ويولّد اسماً عشوائياً. لا `move_uploaded_file()` مباشر.
10. **لا PHPUnit إلزامي هنا** — الاختبار المعتمد هو `tests/e2e.sh` (فحوصات دخان شاملة عبر curl).
    أضف فحصاً جديداً فيه عند إضافة مسار أو سلوك مهم، بدل كتابة PHPUnit من الصفر.
11. **`app/Models/` موجودة الآن** (`Item`, `Category`, `Section`, `Inquiry`) — DTOs خفيفة
    تُبنى من صفوف DB عبر `Model::fromArray()`/`collect()`، تطبّق `ArrayAccess` فتبقى متوافقة مع
    كل كود `$item['key']` القديم في `Services/`/`Controllers/` وكل `item.key` في Twig دون أي
    تعديل. **عند إضافة Repository method جديدة تُرجع صفاً واحداً أو قائمة**: أرجع الـ Model
    المناسب (`Item::fromArray($row)` / `Item::collect($rows)`) وليس مصفوفة خام. لا تضف منطق
    أعمال داخل الـ Model نفسه — يبقى DTO بحت؛ المنطق في `Services/`. استثناء: الصفوف التجميعية
    (`InquiryRepository::countByStatus()`/`daily()`) ليست كيانات فتبقى مصفوفات عادية.
12. **`database/migrations/*.sql` موجودة الآن** بدل الاستعلامات المضمّنة في `Migrator.php`.
    `0000_base_schema.sql` يُطبَّق دوماً (idempotent عبر `IF NOT EXISTS`) وغير مُرقَّم/غير مُتابَع.
    أي migration جديدة = ملف `NNNN_description.sql` جديد يُضاف بعد الأحدث (لا تُعدّل أو تُرتّب
    ملفات موجودة) — استخدم الرموز البديلة `{ID} {TXT} {NOW} {ENGINE} {INT}` ليبقى الملف متوافقاً
    مع MySQL وSQLite معاً، ويتم تتبّعه تلقائياً عبر عدّاد `settings._schema`.
13. **Docker**: الخدمات تتبع معيار Foundation `{service}-{project_id}` — `app-001`, `web-001`,
    `mysql-001`, `redis-001`, `phpmyadmin-001`, `node-001` — والمجلد `docker/` مقسّم إلى
    `nginx/default.conf` و`php/{Dockerfile,php.ini,entrypoint.sh}`. أي خدمة جديدة تُضاف بنفس
    النمط (`{service}-001`)، وأي تعديل على `docker-compose.yml`/`docker/nginx/default.conf`
    يجب أن يبقي `fastcgi_pass` واسم خدمة PHP متطابقين.
