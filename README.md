# قالب موقع قابل للتخصيص (Site Template)

قالب مفتوح المصدر لمواقع روتينية: **معرض أعمال · متجر بسيط · مواعيد وحجوزات · موقع تعريفي**.
صفحة هبوط بتصميم افتراضي جاهز، يخصّصها المدير بالكامل من لوحة التحكم. **لا حسابات للزبائن** — حساب واحد فقط: المدير.

## الفكرة
- **نوع الموقع** (`app/Config/site-types.php`) يحدد التسميات ونموذج التواصل (رسالة / طلب / حجز) والأقسام الابتدائية.
- **أقسام الصفحة** (`app/Config/sections.php`): hero, about, stats, features, items, gallery, testimonials, faq, hours, cta, contact — تُضاف وتُرتَّب وتُخفى من اللوحة، ونماذج تحريرها تُولَّد من المخطط تلقائيًا.
- **المظهر**: ألوان، وضع فاتح/داكن، استدارة، شعار، RTL/LTR من الإعدادات.
- الزائر يرسل طلبًا/حجزًا/رسالة دون تسجيل، والمدير يراها في اللوحة.

## الوثائق
| لمن | الملف |
|---|---|
| **صاحب الموقع (العميل)** | داخل اللوحة: **`/admin/help` — دليل الاستخدام** |
| المطوّر: الفهم والتشغيل | [`docs/DEVELOPMENT.md`](docs/DEVELOPMENT.md) · [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) |
| المطوّر: التوسعة (وصفات جاهزة) | [`docs/EXTENDING.md`](docs/EXTENDING.md) |
| النشر والصيانة | [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) |
| المساهمة | [`CONTRIBUTING.md`](CONTRIBUTING.md) |

## التقنيات
PHP 8.2 Native · **Twig 3** · **Eloquent** (illuminate/database) · **MySQL 8** (أو SQLite) · **Redis** اختياري (كاش + جلسات + حدود المحاولات) · **Sass + Bootstrap 5.3** (RTL تلقائي) · JS (ES modules، esbuild) · Docker للتطوير — كلها حسب Foundation Standard v2.

## التشغيل المحلي (Docker)
```bash
cp .env.example .env                       # عدّل APP_KEY
docker compose up -d                       # app-001 + web-001 + mysql-001 + phpmyadmin-001 + redis-001 + node-001
# الموقع:      http://127.0.0.1:8001  → شاشة الإعداد الأولى (اختيار النوع + حساب المدير)
# phpMyAdmin:  http://127.0.0.1:9001
```
`node-001` يبني CSS/JS ويراقب `src/` (أو محلياً: `npm install && npm run dev`). `composer install` والهجرات تُنفَّذ تلقائياً عند تشغيل `app-001`.

## الإنتاج (مباشرة على الخادم، بدون Docker)
المتطلبات: PHP ‎8.2+‎ (`pdo_mysql`, `gd` مع WebP, `mbstring`، و`redis` اختياري)، MySQL 8، Composer.
1. ارفع المشروع واجعل جذر الموقع على `public/`.
2. `composer install --no-dev -o` (أو ارفع مجلد `vendor/` جاهزًا).
3. `cp .env.example .env` وعدّل القاعدة و`APP_KEY` و`APP_DEBUG=false`. اترك `REDIS_HOST` فارغًا إن لم يتوفر Redis (يعمل بكاش ملفات).
4. اجعل `storage/` و`public/uploads/` قابلين للكتابة.
5. افتح الموقع: تظهر شاشة الإعداد وتُنشأ الجداول تلقائيًا (أو `php bin/console install --type=shop --name="متجري" --user=admin --pass=...`).
6. nginx: `docker/nginx/default.conf`. Apache: `public/.htaccess`.

الإنتاج لا يحتاج Node على الخادم: شغّل `npm run build` قبل الرفع (أو استعمل `php bin/console build` الذي يجهّز zip كاملاً).

## البنية
```
app/Core          مُدار من Foundation: App, Router, Request, Response, View(Twig), Database(Eloquent),
                  Migrator, Cache(Redis/ملفات), Session, Lang, Uploader, Logger, Console
app/bootstrap.php تحميل البيئة + دوال Twig الخاصة بالمشروع
app/routes.php    كل المسارات
app/Controllers   SiteController (عام) + Admin/*
app/Services      منطق العمل (أقسام، عناصر، طلبات، مصادقة، تثبيت)
app/Repositories  الاستعلامات (Eloquent)، تُرجع app/Models/*
app/Models        Item, Category, Section, Inquiry (Eloquent)
app/Middleware    RequireSetup، AdminOnly (حماية + CSRF + إبطال الكاش بعد أي تعديل)
app/Config/       app.php (CSP) · commands.php · site-types.php · sections.php · settings.php
database/migrations/  NNNN_*.sql (portable بين MySQL/SQLite) · database/seeds/demo/ صور العرض التجريبي
templates/        layouts, pages, sections/<type>.twig, partials, admin/
src/              sass/ + js/ + i18n/ (ar.json, en.json) → يُبنى إلى public/assets/
tests/            php/ (composer test) · i18n.test.mjs (npm test) · e2e.sh (67 فحصًا على تثبيت جديد)
```
Controller → Service → Repository، PSR-4، `strict_types`.

## الكاش وRedis
`Cache::remember()` مع ترقيم نسخة: أي تعديل من المدير (POST) يستدعي `Cache::flush()` فتُبطل كل المفاتيح فورًا. تُخزَّن في Redis: الإعدادات، الصفحة الرئيسية، قوائم العناصر، الجلسات، وعدّادات منع التخمين (دخول المدير) وإغراق النماذج.

## التوسعة
- **نوع موقع جديد**: أضف عنصرًا في `app/Config/site-types.php`.
- **قسم جديد**: أضف مخططه في `app/Config/sections.php` + ملف `templates/sections/<type>.twig`.
- **تغيير التصميم**: `src/sass/` (`_theme.scss` للمتغيرات، `_site.scss` للمكوّنات) ثم `npm run build` (أو `npm run dev` للمراقبة).

## الاختبار
```bash
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/test.sqlite\n' > .env
php -S 127.0.0.1:8001 -t public public/index.php &
tests/e2e.sh http://127.0.0.1:8001      # يعمل على قاعدة فارغة، ويغطي: الإعداد، الدخول، CSRF، رفع الصور، XSS، الحجز، الأقسام، الإعدادات، الكاش
```
يعمل مع Redis ومن دونه. اختبارات الوحدات: `composer test` (PHP على SQLite في الذاكرة) و`npm test`. في CI: `.github/workflows/ci.yml`.

## الأمان
كلمات مرور `password_hash`، CSRF لكل POST، استعلامات مُجهَّزة، تهريب كل المخرجات، رفع صور بفحص MIME وإعادة ترميز WebP، منع تنفيذ PHP في `uploads/`، تحديد محاولات الدخول وطلبات الزوار، حقل مصيدة (honeypot)، ترويسات CSP.

الترخيص: MIT (انظر `LICENSE`).
