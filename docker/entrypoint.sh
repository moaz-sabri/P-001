#!/bin/sh
set -e
cd /var/www/html
[ -f .env ] || cp .env.example .env
[ -d vendor/twig ] || composer install --no-interaction --prefer-dist
mkdir -p storage/cache storage/logs storage/db public/uploads
chown -R www-data:www-data storage public/uploads 2>/dev/null || true
exec "$@"
