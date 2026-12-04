# النشر والتشغيل

## المتطلبات
- PHP ‎8.2+‎ مع: `pdo_mysql`، `gd` (مع WebP وJPEG)، `mbstring`، `fileinfo`؛ و`redis` و`exif` اختياريان.
- MySQL 8 (أو MariaDB 10.6+ على الأرجح؛ المُختبَر MySQL 8 وSQLite).
- Composer (على الخادم أو على جهازك ثم رفع `vendor/`).
- **لا يحتاج Node** في الإنتاج: ملفات CSS/JS مبنية في المستودع.

## 1) استضافة مشتركة / خادم مباشر (بدون Docker)
```bash
git clone <repo> site && cd site
composer install --no-dev -o
cp .env.example .env && nano .env     # قاعدة البيانات، APP_KEY، APP_DEBUG=false
mkdir -p storage/cache storage/logs storage/db public/uploads
chmod -R u+rwX,g+rwX storage public/uploads        # أو chown لمستخدم الخادم
```
- أنشئ قاعدة MySQL ومستخدمًا (`utf8mb4`) وضع بياناتها في `.env`.
- **اجعل جذر الموقع (Document Root) على `public/`**. لا تجعله جذر المشروع أبدًا: وإلا ظهر `.env` للعامة.
- افتح الموقع: شاشة الإعداد تنشئ الجداول وتطلب نوع الموقع وحساب المدير. أو من الطرفية: `php bin/console install --type=shop --name="…" --user=admin --pass='…'`.

### nginx
استعمل `docker/nginx/default.conf` كمرجع (غيّر `fastcgi_pass` إلى مقبس PHP-FPM لديك، و`root`). النقاط الحرجة: `try_files $uri /index.php?$query_string`، منع تنفيذ `.php` خارج `index.php`، ومنع الملفات المخفية.

### Apache
`public/.htaccess` جاهز (يتطلب `mod_rewrite` و`AllowOverride All`).

### مجلد فرعي
إن ثبّتّه تحت مسار مثل `/shop` اضبط `APP_BASE_PATH=/shop` في `.env`.

## 2) Docker (للتطوير)
```bash
cp .env.example .env
docker compose up -d                # http://127.0.0.1:8001 · phpMyAdmin http://127.0.0.1:9001
docker compose logs -f app-001
```
الخدمات (Foundation): `app-001` (php-fpm + composer + migrate)، `web-001` (nginx)، `mysql-001` (MySQL 8 مع healthcheck)، `phpmyadmin-001`، `redis-001`، و`node-001` (بناء ومراقبة الأصول). البيانات في volume باسم `p001-mysql-data`؛ `docker compose down -v` يحذفها.

### الترقية من نسخة ما قبل Foundation v2
الهجرات صارت تُسجَّل في جدول `migrations`. أول طلب على قاعدة قديمة يقرأ `settings._schema` ويعلّم الملفات المطبّقة سابقاً تلقائياً، فلا يُعاد تنفيذ أي `ALTER TABLE`. غيّر `DB_PASS` إلى `DB_PASSWORD` في `.env`.

## 3) HTTPS والبروكسي
- فعّل HTTPS دائمًا (الكوكي يصبح `Secure` تلقائيًا إذا رأى PHP أن الطلب HTTPS). خلف بروكسي/Cloudflare مرّر `fastcgi_param HTTPS on;` عندما يكون `X-Forwarded-Proto: https`.
- اعتمد حدّ رفع `upload_max_filesize=8M` و`post_max_size=10M` (في `docker/php/php.ini`) وفي nginx `client_max_body_size 8m`.

## 4) Redis (اختياري لكن موصى به)
```
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=
REDIS_PREFIX=mysite:        # مميّز لكل موقع إذا تشاركوا نفس الخادم
```
يفعّل: الكاش، الجلسات المشتركة، وحدّ المحاولات لكل IP. إن سقط Redis يعود التطبيق لكاش الملفات ويسجّل الخطأ.

## 5) الصيانة
| المهمة | كيف |
|---|---|
| **نسخ احتياطي** | `mysqldump site > backup.sql` + نسخ `public/uploads/` (يوميًا). `.env` يُحفظ منفصلًا |
| **تحديث القالب** | `git pull && composer install --no-dev -o` — الهجرات تُطبَّق تلقائيًا. افحص الموقع بعدها |
| **تفريغ الكاش** | أي حفظ من اللوحة يفرغه؛ يدويًا: احذف `storage/cache/*` و`redis-cli --scan --pattern 'prefix:*'` |
| **السجلات** | `storage/logs/app-YYYY-MM-DD.log` — دوّرها بـ logrotate |
| **إعادة تعيين كلمة مرور المدير** | في MySQL: `UPDATE settings SET v='<hash>' WHERE k='_admin_hash'` حيث الـ hash من `php -r 'echo password_hash("NEW-PASS", PASSWORD_DEFAULT);'` |
| **تغيير مفتاح التطبيق** | `APP_KEY` يُملّح تجزئة IP فقط؛ تغييره آمن (يصفّر حدود المعدّل) |

## 6) قائمة فحص قبل التسليم
- [ ] `APP_DEBUG=false` و`APP_KEY` عشوائي طويل
- [ ] Document Root = `public/`، و`https://site/.env` يعيد 404/403
- [ ] `storage/` و`public/uploads/` قابلان للكتابة، وملفات PHP داخل `uploads/` لا تُنفَّذ
- [ ] HTTPS يعمل، والكوكي `Secure`
- [ ] كلمة مرور المدير قوية، ونسخة احتياطية مجدولة
- [ ] جرّب: إرسال طلب كزائر، ثم رؤيته في اللوحة، ورفع صورة
- [ ] سلّم العميل رابط `/admin/help`
