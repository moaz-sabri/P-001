<!-- Managed by Foundation — identical in every full-stack project. -->
# النشر — Site Template

## Docker (التطوير)
```bash
cp .env.example .env
docker compose up -d       # http://127.0.0.1:8001 · phpMyAdmin http://127.0.0.1:9001
docker compose logs -f app-001
docker compose exec app-001 composer test
docker compose down        # docker compose down -v يحذف القاعدة
```
الخدمات: `app-001` (PHP-FPM، يشغّل `composer install` ويبني قاعدة فارغة من `database/schema.sql` عند البدء)، `web-001` (nginx)، `mysql-001`، `phpmyadmin-001`، `node-001` (بناء ومراقبة الأصول).

## استضافة PHP (الإنتاج)
```bash
composer install --no-dev -o     # أو داخل حاوية app-001
npm ci && npm run package        # ← release/site-template-<الوقت>.zip
```
ارفع الزيب وفكّه، ثم اتبع `DEPLOY.txt` الموجود داخله (فيه أيضاً `deploy/nginx.conf`).

**HTTPS** إلزامي للكوكيز الآمنة والتثبيت والعمل دون إنترنت.
