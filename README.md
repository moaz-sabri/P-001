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
| المطوّر: الفهم والتشغيل | [`docs/DEVELOPER.md`](docs/DEVELOPER.md) |
| المطوّر: التوسعة (وصفات جاهزة) | [`docs/EXTENDING.md`](docs/EXTENDING.md) |
| النشر والصيانة | [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) |
| المساهمة | [`CONTRIBUTING.md`](CONTRIBUTING.md) |

## التقنيات
PHP 8.2 · **Twig 3** (القوالب) · **MySQL 8** · **Redis** (كاش + جلسات + حدود المحاولات) · **Sass + Bootstrap 5.3** (RTL تلقائي عبر rtlcss) · JS نقي (ES6) · Docker للتطوير فقط.

## التشغيل المحلي (Docker)
```bash
cp .env.example .env                       # عدّل APP_KEY
docker compose run --rm node               # بناء CSS/JS (مبنية مسبقًا في المستودع، هذه الخطوة عند تعديل resources/)
docker compose up -d --build               # app + nginx + MySQL 8 + Redis (composer install تلقائيًا)
# افتح http://localhost:8080  → شاشة الإعداد الأولى (اختيار النوع + حساب المدير)
```
أثناء تعديل التصميم: `npm install && npm run watch` (يُنتج `public/css/*.css` و`public/js/app.js`).

## الإنتاج (مباشرة على الخادم، بدون Docker)
المتطلبات: PHP ‎8.2+‎ (`pdo_mysql`, `gd` مع WebP, `mbstring`، و`redis` اختياري)، MySQL 8، Composer.
1. ارفع المشروع واجعل جذر الموقع على `public/`.
2. `composer install --no-dev -o` (أو ارفع مجلد `vendor/` جاهزًا).
3. `cp .env.example .env` وعدّل القاعدة و`APP_KEY` و`APP_DEBUG=false`. اترك `REDIS_HOST` فارغًا إن لم يتوفر Redis (يعمل بكاش ملفات).
4. اجعل `storage/` و`public/uploads/` قابلين للكتابة.
5. افتح الموقع: تظهر شاشة الإعداد وتُنشأ الجداول تلقائيًا (أو `php bin/console install --type=shop --name="متجري" --user=admin --pass=...`).
6. nginx: `docker/nginx/default.conf`. Apache: `public/.htaccess`.

لا يحتاج الإنتاج إلى Node: ملفات CSS/JS المبنية داخل المستودع.

## البنية
```
app/Core          Router, View(Twig), Database, Cache(Redis), Session, Uploader, Migrator
app/Controllers   SiteController (عام) + Admin/*
app/Services      منطق العمل (أقسام، عناصر، طلبات، مصادقة)
app/Repositories  الوصول للبيانات (PDO)، تُرجع app/Models/*
app/Middleware    AdminOnly (حماية + CSRF + إبطال الكاش بعد أي تعديل)
app/Config/     site-types.php / sections.php / settings.php
app/Models        Item, Category, Section, Inquiry (DTOs خفيفة)
database/migrations/  0000_base_schema.sql + NNNN_*.sql
templates/        layouts, pages, sections/<type>.twig, partials, admin/
resources/        sass/ + js/  →  public/css, public/js
tests/e2e.sh      اختبار شامل (67 فحصًا) على تثبيت جديد
```
Controller → Service → Repository، PSR-4، `strict_types`.

## الكاش وRedis
`Cache::remember()` مع ترقيم نسخة: أي تعديل من المدير (POST) يستدعي `Cache::flush()` فتُبطل كل المفاتيح فورًا. تُخزَّن في Redis: الإعدادات، الصفحة الرئيسية، قوائم العناصر، الجلسات، وعدّادات منع التخمين (دخول المدير) وإغراق النماذج.

## التوسعة
- **نوع موقع جديد**: أضف عنصرًا في `app/Config/site-types.php`.
- **قسم جديد**: أضف مخططه في `app/Config/sections.php` + ملف `templates/sections/<type>.twig`.
- **تغيير التصميم**: `resources/sass/` (`_theme.scss` للمتغيرات، `_site.scss` للمكوّنات) ثم `npm run build`.

## الاختبار
```bash
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/test.sqlite\n' > .env
php -S 127.0.0.1:8080 -t public public/index.php &
tests/e2e.sh http://127.0.0.1:8080      # يعمل على قاعدة فارغة، ويغطي: الإعداد، الدخول، CSRF، رفع الصور، XSS، الحجز، الأقسام، الإعدادات، الكاش
```
يعمل مع Redis ومن دونه. في CI: `.github/workflows/ci.yml`.

## الأمان
كلمات مرور `password_hash`، CSRF لكل POST، استعلامات مُجهَّزة، تهريب كل المخرجات، رفع صور بفحص MIME وإعادة ترميز WebP، منع تنفيذ PHP في `uploads/`، تحديد محاولات الدخول وطلبات الزوار، حقل مصيدة (honeypot)، ترويسات CSP.

الترخيص: MIT (انظر `LICENSE`).
