# Architecture — Site Template (P-001)

`full-stack` حسب Foundation Standard v2: PHP 8.2 Native + Twig + Eloquent، MySQL 8 أو SQLite.

## دورة الطلب
```
public/index.php → app/bootstrap.php → App::run(app/routes.php)
  → InstallService::ensureSchema()      (الهجرات المعلّقة، مرة لكل طلب: استعلامان خفيفان)
  → Router → RequireSetup → [AdminOnly] → Controller → Service → Repository → Model (Eloquent)
  → Response (+ ترويسات الأمان و CSP من app/Config/app.php)
```
- **Controller**: يقرأ الطلب، يستدعي Service، يعيد `Response::view()` أو `redirect()`.
- **Service**: التحقق ومنطق العمل (`SectionService` يفك `data` JSON ويكمل الحقول من المخطط).
- **Repository**: الوحيد الذي يستعلم — Eloquent query builder. لا SQL في الخدمات.
- **الكاش**: `Cache::remember()` (JSON) مع إبطال شامل بعد أي POST من المدير (`AdminOnly`).

## البيانات
| الجدول | المحتوى |
|---|---|
| `settings` | `k`/`v` — إعدادات الموقع؛ المفاتيح التي تبدأ بـ `_` داخلية (`_admin_hash`) |
| `sections` | أقسام الصفحة: `type`, `title`, `data` (JSON), `position`, `enabled` |
| `categories` / `items` | الكتالوج (`items.category_id` اختياري) |
| `inquiries` | رسائل / طلبات / حجوزات الزوار |
| `migrations` | الهجرات المطبّقة (Foundation Migrator) |

## الواجهة
- Twig في `templates/` مع دوال المشروع في `app/bootstrap.php`.
- `src/js/main.js` (Bootstrap Collapse + وحدات Foundation: theme, pwa) و`src/sass/{app,admin}.scss` → `public/assets/`.
- الـ Service Worker من Foundation لا يلمس `/admin` و`/inquire` (`build.swBypass`).
- الترجمة: `src/i18n/{ar,en}.json` لواجهة الموقع (`t()` في Twig و`Lang::t()` في PHP).
