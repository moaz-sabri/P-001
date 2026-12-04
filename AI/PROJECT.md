# P-001 — تعريف المشروع لأدوات الذكاء الاصطناعي

> هذا الملف (وما يليه RULES.md وWORKFLOW.md) يتّبع معيار `AI/` من Development Foundation.
> المحتوى هنا خاص ببنية هذا المشروع الفعلية — وليس نسخة عامة من قالب Foundation.
> **المشروع الآن مطابق بالكامل لمعايير Foundation الستة (naming/structure/docker/coding/security/testing).**

## ما هو هذا المشروع
"قالب موقع قابل للتخصيص" (Site Template) — نظام بناء مواقع هبوط (معرض أعمال / متجر بسيط /
مواعيد / موقع تعريفي). **حساب مدير واحد فقط، لا حسابات زبائن.** المدير يخصّص كل شيء من
لوحة `/admin` (الأقسام، الألوان، اللغة، الوضع الداكن، SEO).

## المكدّس التقني الفعلي
- PHP 8.2، بدون framework — micro-framework مخصّص في `app/Core/`
- Twig 3 للعرض (`templates/`)، Bootstrap 5.3 + Sass (`resources/sass/` → `public/css/`)
- قاعدة البيانات: **MySQL 8 (افتراضي) أو SQLite** عبر `DB_DRIVER` — نفس الكود يعمل للاثنين
  (`app/Core/Database.php`)
- Redis اختياري: كاش + جلسات + Rate-limiting لمحاولات الدخول (`app/Core/Cache.php`, `Session.php`)
- JS نقي ES6، بدون framework أمامي
- Docker للتطوير فقط؛ الإنتاج يعمل مباشرة على الخادم بدون Docker (راجع `docs/DEPLOYMENT.md`)
- خدمات Docker المحلية تتبع معيار Foundation `{service}-{project_id}`: `app-001`, `web-001`,
  `mysql-001`, `redis-001`, `phpmyadmin-001`, `node-001` (المعرّف `001`)

## الطبقات (مطابقة الآن لبنية Foundation القياسية)
```
app/Core/          Router, View(Twig), Database, Cache, Session, Uploader, Migrator, Lang, Logger, Env
app/Controllers/   SiteController (عام) + Admin/* (AdminController, AuthController)
app/Services/      منطق العمل: أقسام، عناصر، طلبات، مصادقة، إعدادات، SEO
app/Repositories/  وصول للبيانات عبر PDO Prepared Statements فقط، تُرجع app/Models/* DTOs
app/Models/        Item, Category, Section, Inquiry — DTOs خفيفة (راجع RULES.md #11)
app/Middleware/    AdminOnly (حماية + CSRF)
app/Config/         site-types.php, sections.php, settings.php  (كانت في config/ بجذر المشروع سابقاً)
database/migrations/ 0000_base_schema.sql (أساسي، يُطبَّق دوماً) + NNNN_*.sql مرقّمة (تُتابَع عبر settings._schema)
templates/         layouts/, pages/, sections/<type>.twig, partials/, admin/
languages/         ar.json, en.json — نصوص واجهة الموقع (أضف لغة = ملف JSON جديد فقط)
resources/         sass/ + js/ (مصدر) → يُبنى إلى public/css/, public/js/
storage/           cache/ (Twig + ملفات), db/ (SQLite إن استُخدم), logs/
docker/            nginx/default.conf, php/{Dockerfile,php.ini,entrypoint.sh}, mysql/ (فارغ حالياً)
tests/e2e.sh       اختبار دخان شامل (bash/curl) بدل PHPUnit — 67 فحصًا على تثبيت جديد
```

## الميزات المضافة حديثاً (ديسمبر 2026)
- **i18n**: `app/Core/Lang.php` يقرأ `languages/*.json` ديناميكياً، مربوط بدالة Twig `t()`
- **الوضع الداكن/الفاتح**: كان موجوداً مسبقاً (`data-bs-theme`, إعداد `theme` في الإعدادات)
- **PWA**: `public/sw.js` + مسار `/manifest.webmanifest` (ديناميكي من إعدادات الموقع) + زر تثبيت
- **إعادة هيكلة كاملة لمطابقة Foundation**: Docker بأسماء `{service}-{id}` ومجلدات متداخلة،
  `app/Config/` بدل `config/`، `database/migrations/*.sql` بدل مخطط مضمّن، `app/Models/*`
  (DTOs خفيفة بنمط ArrayAccess تحافظ على توافق `templates/` و`Services/` الحالية دون تعديلها)

## التوثيق الموجود
- `README.md` — نظرة عامة وتشغيل
- `docs/DEVELOPER.md` — للمطوّر: الفهم والتشغيل
- `docs/EXTENDING.md` — وصفات توسعة جاهزة
- `docs/DEPLOYMENT.md` — النشر والصيانة
- `docs/SEO.md` — إعدادات السيو
- `/admin/help` داخل اللوحة — دليل صاحب الموقع (غير تقني)
