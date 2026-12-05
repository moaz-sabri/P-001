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
الخدمات: `app-001` (PHP-FPM، يشغّل `composer install` و`migrate` عند البدء)، `web-001` (nginx)، `mysql-001`، `phpmyadmin-001`، `node-001` (بناء ومراقبة الأصول).

## خادم PHP (الإنتاج)
المتطلبات: PHP 8.2+ (`pdo_mysql`, `mbstring`, `gd`)، MySQL 8، Composer.
1. `npm ci && npm run build` (الأصول في `public/assets/`).
2. ارفع المشروع، واجعل جذر الموقع `public/`.
3. `composer install --no-dev -o`
4. `cp .env.example .env` وعدّل القاعدة و`APP_KEY` و`APP_DEBUG=false`.
5. `php bin/console migrate`
6. `storage/` و`public/uploads/` قابلان للكتابة.
7. nginx: `docker/nginx/default.conf` (غيّر `fastcgi_pass`).

**HTTPS** إلزامي للكوكيز الآمنة والتثبيت والعمل دون إنترنت.
