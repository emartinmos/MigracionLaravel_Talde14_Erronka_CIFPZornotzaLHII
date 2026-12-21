#!/bin/bash
set -e

mkdir -p \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /var/www/shared/partekatutako_datuak/sinadurak \
    /var/www/shared/artikulu_irudiak \
    /var/www/shared/logs

if [ -f /var/www/html/composer.json ] && [ ! -f /var/www/html/vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

chmod -R 777 \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache \
    /var/www/shared/partekatutako_datuak \
    /var/www/shared/artikulu_irudiak \
    /var/www/shared/logs 2>/dev/null || true

exec "$@"
