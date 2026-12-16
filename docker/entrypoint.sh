#!/bin/sh
set -eu

mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
    ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage

    if [ "${APP_ENV:-production}" = "production" ] && [ "${1:-}" = "php-fpm" ]; then
        su -s /bin/sh www-data -c "php /var/www/html/artisan optimize"
    fi
else
    if [ "${APP_ENV:-production}" = "production" ] && [ "${1:-}" = "php" ]; then
        php /var/www/html/artisan config:cache
    fi
fi

exec "$@"
