# دليل المطوّر

مرجع لفهم المشروع وتشغيله وتطويره. للوصفات الجاهزة (إضافة نوع موقع، قسم، حقل…) انظر [EXTENDING.md](EXTENDING.md)، وللنشر [DEPLOYMENT.md](DEPLOYMENT.md).

## 1. الفلسفة
- **قالب لا منصة:** نسخة مستقلة لكل عميل، بلا تعدد مستأجرين وبلا حسابات زبائن. حساب واحد: المدير.
- **التخصيص ببيانات لا بكود:** نوع الموقع والأقسام والمظهر تُدار من اللوحة؛ المطوّر يوسّع عبر ملفات `app/Config/` وقوالب Twig.
- **أقل تعقيد ممكن:** تبعيتا PHP فقط (Twig و Eloquent)، بلا إطار كامل — Foundation Standard v2. كل طبقة صغيرة وقابلة للقراءة في جلسة واحدة.
- **الأمان افتراضي:** CSRF، استعلامات مُجهَّزة، تهريب تلقائي، فحص رفع الصور، حدود معدّل.

## 2. التشغيل المحلي
```bash
cp .env.example .env
docker compose up -d                  # app-001 + web-001(:8001) + mysql-001 + phpmyadmin-001(:9001) + redis-001 + node-001
# أو محلياً للأصول: npm install && npm run dev
```
بدون Docker (أسرع للتجارب):
```bash
composer install
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/dev.sqlite\n' > .env
php -S 127.0.0.1:8001 -t public public/index.php
```
أول زيارة تفتح شاشة الإعداد (نوع الموقع + حساب المدير). من الطرفية: `php bin/console install --type=shop --name="…" --user=admin --pass=…`.

`APP_DEBUG=true` يفعّل `strict_variables` في Twig (أي مفتاح ناقص يرمي خطأً) ويعطّل كاش القوالب، ويُظهر الأخطاء. **لا تستخدمه في الإنتاج.**

## 3. بنية المجلدات
```
public/            جذر الويب: index.php (مُدار) + assets/ (ناتج البناء) + fonts/ + uploads/
app/
  bootstrap.php    البيئة + Eloquent + دوال Twig الخاصة بالمشروع (money, json_ld, icon, ago …)
  routes.php       كل المسارات (Router من Foundation)
  helpers.php      money()   — والمشتركة في app/Core/helpers.php: e() env() url() asset() t() base_path()
  Core/            مُدار من Foundation: App, Router, Request, Response, View(Twig), Database(Eloquent),
                   Migrator, Cache(Redis/ملف), Session, Lang, Uploader, Logger, Console
  Controllers/     HTTP فقط: SiteController (عام), Admin/AuthController, Admin/AdminController
  Services/        منطق العمل: Settings, Section, Item, Inquiry, Auth, Install, Seo, Build, DemoSeeder
  Repositories/    الاستعلامات فقط (Eloquent): Settings, Section, Category, Item, Inquiry
  Models/          Item, Category, Section, Inquiry (Eloquent، بلا timestamps)
  Middleware/      RequireSetup, AdminOnly (جلسة + CSRF + إبطال الكاش)
  Config/          app.php (CSP) · commands.php · site-types.php · sections.php · settings.php
database/migrations/ NNNN_*.sql  (مخطط portable بين MySQL/SQLite، تُسجَّل في جدول migrations)
templates/         layouts/ pages/ sections/ partials/ admin/   (Twig، أسماء kebab-case)
src/               sass/ js/ i18n/  → تُبنى إلى public/assets (scripts/build.mjs من Foundation)
bin/console        migrate | migrate:status | migrate:baseline | install | types | build | seed-demo
tests/             php/*Test.php (composer test) · *.test.mjs (npm test) · e2e.sh
docker/            مُدار من Foundation: nginx/, php/, mysql/
```

## 4. دورة الطلب
`public/index.php`:
1. تحميل `.env`، ضبط المنطقة الزمنية وترويسات الأمان (CSP…).
2. `Session::start()` (Redis إن وُجد).
3. `InstallService::ensureSchema()` — ينشئ الجداول ويطبّق الهجرات إن لزم (استعلام واحد لكل طلب).
4. إن لم يُنشأ المدير بعد → تحويل إلى `/admin/setup`.
5. تسجيل المسارات في `Router` ثم `dispatch()`.
6. المسار → (Middleware) → Controller → Service → Repository → `View::render()` (Twig) → `Response::send()`.
7. أي استثناء غير ممسوك: يُسجَّل في `storage/logs/app-YYYY-MM-DD.log` وتُعرض صفحة 500 (والتفاصيل فقط عند `APP_DEBUG=true`).

### الطبقات وقواعدها
| الطبقة | تفعل | لا تفعل |
|---|---|---|
| Controller | تقرأ `Request`، تستدعي Service/Repository، تعيد `Response` | SQL، منطق عمل |
| Service | التحقق، القواعد، رفع الملفات، التنسيق بين المستودعات | HTML، قراءة `$_POST` مباشرة (تأخذ `Request`) |
| Repository | SQL فقط، تُرجع مصفوفات | قواعد عمل |
| Template | عرض فقط | استعلامات، منطق ثقيل |

**الأخطاء المتوقعة** (إدخال المستخدم) تُرمى كـ `\RuntimeException` برسالة عربية جاهزة للعرض، ويلتقطها المتحكم ويعرضها بـ `back($to, $msg, 'danger')`. أي استثناء آخر = خطأ برمجي → 500 + سجل.

## 5. التوجيه (`public/index.php`)
```php
$router->get('/items/{id}', [$site, 'item']);                 // معاملات المسار تُمرَّر كنصوص
$router->post('/admin/items', [$adm, 'itemSave'], $guard);   // $guard = [new AdminOnly()]
```
- المعالج: `callable(Request $r, string ...$params): Response`.
- الـ Middleware: `callable(Request $r, callable $next): Response`.
- المسار الأكثر تحديدًا يُسجَّل **قبل** العام (`/admin/items/new` قبل `/admin/items/{id}`، وهو يُعالَج داخل نفس المعالج هنا).
- `APP_BASE_PATH` لتثبيت داخل مجلد فرعي؛ استعمل دائمًا `url()` و`asset()` في القوالب والتحويلات.

## 6. نموذج البيانات
| الجدول | الأعمدة الأساسية |
|---|---|
| `settings` | `k` (PK), `v` — إعدادات الموقع. المفاتيح التي تبدأ بـ `_` داخلية ولا تُعرض: `_admin_user`, `_admin_hash`, `_schema` |
| `sections` | `id, type, title, data(JSON), position, enabled` — أقسام الصفحة الرئيسية |
| `categories` | `id, name, position` |
| `items` | `id, category_id, title, description, price, image, link, featured, active, position, created_at` |
| `inquiries` | `id, kind(message/order/booking), item_id, name, phone, email, message, date_wanted, time_wanted, quantity, status(new/done/cancelled), ip_hash, created_at` |

- لا مفاتيح أجنبية (متوافق مع MySQL وSQLite)؛ الحذف المتسلسل يتم في المستودعات (`ItemRepository::delete`, `CategoryRepository::delete`).
- **الهجرات:** `app/Core/Migrator.php`. الجداول الأساسية `CREATE TABLE IF NOT EXISTS`، وأي تغيير لاحق يُضاف إلى `MIGRATIONS` (قائمة مرتّبة لا تُعدَّل، النسخة في `settings._schema`). التفاصيل في EXTENDING.md.
- الكتابة المتوافقة بين المحركين: استعمل `{INT}` و`{TXT}` في الهجرات، وتجنّب صيغ خاصة بمحرك واحد.

## 7. ملفات الإعداد (قلب القالب)
| الملف | يحدد |
|---|---|
| `app/Config/site-types.php` | أنواع المواقع: التسميات، نوع النموذج (`message/order/booking`)، إظهار الأسعار، نص الزر، الأقسام الابتدائية |
| `app/Config/sections.php` | أنواع أقسام الصفحة: الحقول (تُولَّد منها نماذج الإدارة)، القيم الافتراضية |
| `app/Config/settings.php` | مفاتيح الإعدادات المسموحة وقيمها الافتراضية |

`SectionService::hydrate()` يضمن وجود كل حقل معرَّف في المخطط دائمًا (فارغ/`[]`)، فلا تحتاج القوالب إلى فحص وجود المفاتيح.

## 8. القوالب (Twig)
- المتغيرات العامة تُحقن في كل عرض عبر `View::render()`: `s` (الإعدادات)، `type` (نوع الموقع الحالي)، `flash`، `csrf`.
- الدوال المتاحة: `url() asset() money() csrf_field() hex_rgb() lines_text() digits() today() year()`، ومرشّح `nl2br` المدمج.
- **التهريب تلقائي** (`autoescape: html`). لا تستعمل `|raw` إلا لمخرجات موثوقة تمامًا (مثل `csrf_field()` الذي يهرّب بنفسه).
- كل نموذج POST يحتاج `{{ csrf_field() }}`.
- الأقسام: `templates/sections/<type>.twig` وتستقبل `sec` (الصف) و`d` (بياناته).
- التخطيطات: `layouts/site.twig` (العام)، `layouts/admin.twig`، `layouts/bare.twig` (الدخول والإعداد).

## 9. الواجهة الأمامية
- **Sass + Bootstrap 5.3** في `src/sass/`: `_bootstrap.scss` يستورد الأجزاء المستعملة فقط، `_theme.scss` متغيرات وأزرار، `_site.scss` مكوّنات العام، `_admin-ui.scss` للوحة.
- **المظهر وقت التشغيل:** `layouts/site.twig` يحقن `--bs-primary` و`--accent` و`--site-radius` من الإعدادات. استعمل هذه المتغيرات لا ألوانًا ثابتة.
- **RTL:** يُولَّد `app.rtl.css` من `app.css` عبر rtlcss؛ يُحمَّل تلقائيًا عند `lang=ar`. استعمل خصائص منطقية (`margin-inline-start`) في SCSS الخاص بك.
- **JS:** `src/js/main.js` (ES6) يُجمَّع بـ esbuild إلى `public/assets/app.js` ويتضمن Collapse من Bootstrap فقط. CSP يمنع السكربتات المضمّنة (`script-src 'self'`) — لا تكتب `<script>` داخل القوالب.
- الأوامر: `npm run build` · `npm run dev` (مراقبة). **ملفات البناء لا تُرفع إلى المستودع** (`public/assets/` في .gitignore) ليعمل الإنتاج دون Node؛ CI يتحقق أنها محدّثة (`git diff --exit-code`).

## 10. الكاش وRedis
`app/Core/Cache.php`:
```php
$data = Cache::remember('home', 600, fn () => /* استعلام ثقيل */);
Cache::flush();                       // يُبطل كل المفاتيح (ترقيم نسخة)
Cache::hit('login:1.2.3.4', 900);     // عدّاد نافذة ثابتة (Redis فقط، وإلا null)
```
- بدون `REDIS_HOST` يعمل كاش ملفات في `storage/cache` والجلسات الافتراضية لـ PHP.
- `AdminOnly` يستدعي `Cache::flush()` بعد **أي** POST من المدير، فلا تحتاج لإبطال يدوي في الخدمات الجديدة.
- القيم المخزّنة تُسلسَل (`allowed_classes=false`) — خزّن مصفوفات وأنواعًا بسيطة فقط.
- مفاتيح Redis مسبوقة بـ `REDIS_PREFIX` (الجلسات: `<prefix>sess:`).

## 11. الأمان
| الخطر | المعالجة | المكان |
|---|---|---|
| CSRF | رمز لكل جلسة، يُفحص في كل POST (`AdminOnly` + `SiteController::inquire` + الدخول/الإعداد) | `Session::csrfValid` |
| حقن SQL | استعلامات مُجهَّزة فقط | `Database` |
| XSS | تهريب Twig تلقائي + CSP + تعقيم الروابط (`http(s)/mailto/tel/#//`) | القوالب، `SectionService::safeUrl`, `SettingsService::save` |
| رفع الملفات | `is_uploaded_file`، MIME حقيقي، حدّ الأبعاد، إعادة ترميز WebP (يزيل أي حمولة)، اسم عشوائي، منع تنفيذ PHP في `uploads/` | `Uploader`, `.htaccess`, `nginx.conf` |
| تخمين كلمة المرور | قفل جلسة بعد 5 محاولات + حدّ لكل IP (Redis) + تأخير | `AuthService::attempt` |
| إغراق النماذج | honeypot + 5 طلبات/ساعة لكل IP (مُجزَّأ ومملّح بـ `APP_KEY`) | `InquiryService` |
| تثبيت الجلسة | `session_regenerate_id` عند الدخول، كوكي `HttpOnly + SameSite=Lax (+Secure عند HTTPS)` | `AuthService`, `Session` |
| تعديل مفاتيح داخلية | `SettingsService::save` يقبل المفاتيح المعرّفة في `app/Config/settings.php` فقط، والتي تبدأ بـ `_` لا تُقبل | `SettingsService` |

**قواعد عند الإضافة:** لا تثق بأي مدخل (حتى من المدير)؛ تحقق في Service؛ أي رابط يُخزَّن يُفحص مخططه؛ أي POST جديد ضمن `$guard` أو يفحص CSRF يدويًا.

## 12. السجلات والأخطاء
`Logger::error()` يكتب في `storage/logs/app-YYYY-MM-DD.log`. لا توجد أخطاء صامتة عن قصد: كل فشل غير متوقع إما يُرمى (→ 500 + سجل) أو يُسجَّل ثم يُتابع بسلوك بديل موثّق (مثل سقوط Redis إلى كاش الملفات).

## 13. الاختبار
```bash
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/test.sqlite\n' > .env   # يكتب فوق .env
php -S 127.0.0.1:8001 -t public public/index.php &
tests/e2e.sh http://127.0.0.1:8001
```
- يعمل على **قاعدة فارغة** (يختبر الإعداد الأول)، وينتهي بتغيير كلمة المرور؛ أعد إنشاء القاعدة (`rm storage/db/test.sqlite`) قبل كل تشغيل.
- شغّله بـ `APP_DEBUG=true` (صارم) وبـ `false` (كاش القوالب)، ومع Redis ومن دونه.
- أضف فحصًا لكل ميزة: الدالتان `ok "وصف" $(has "$html" "نص")` و`$(hasnt …)` و`$(code …)`.
- في CI (`.github/workflows/ci.yml`): فحص صيغة PHP، بناء الأصول والتأكد من تطابقها، ثم e2e على PHP 8.2 و8.3.

## 14. أسلوب الكود
- `declare(strict_types=1);` في كل ملف، PSR-12، PSR-4 (`App\` ↔ `app/`).
- Services/Repositories بلا حالة؛ التبعيات عبر الباني بقيم افتراضية (`new Repo()`).
- أسماء الجداول والأعمدة بأحرف صغيرة؛ تجنّب كلمات محجوزة في أي من المحركين.
- الرسائل الموجّهة للمستخدم بالعربية؛ الأسماء البرمجية والتعليقات بالإنجليزية أو العربية الواضحة.

## 15. استكشاف الأخطاء
| العَرَض | السبب والحل |
|---|---|
| `Twig غير مثبّت` | شغّل `composer install` |
| صفحة 500 بلا تفاصيل | افتح `storage/logs/app-*.log` أو فعّل `APP_DEBUG=true` محليًا |
| `Key "x" … does not exist` (debug) | حقل ناقص في بيانات القالب؛ أضفه للمخطط أو استعمل `x ?? ''` |
| الصور لا تُرفع | صلاحيات `public/uploads`، أو `gd` بلا WebP، أو الملف >6MB / >8000px |
| تعديلات لا تظهر | الكاش: تعديلات المدير تُبطله تلقائيًا؛ إن عدّلت DB يدويًا استدعِ `Cache::flush()` أو امسح `storage/cache` ومفاتيح Redis |
| `docker compose up` يفشل عند MySQL | انتظر اختبار الصحة (healthcheck) أو افحص `docker compose logs db` |
| الدخول يعمل ثم يعود لصفحة الدخول | الكوكي `Secure` خلف وكيل HTTPS غير مضبوط؛ مرّر `HTTPS`/`X-Forwarded-Proto` لـ PHP |
