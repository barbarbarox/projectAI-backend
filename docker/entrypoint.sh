#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p /var/run/php
chmod 0755 /var/run/php
if [ "${1:-}" = "php-fpm" ]; then
    rm -f /var/run/php/php-fpm.sock
fi

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

touch storage/logs/laravel.log

if [ -L public/storage ] || [ ! -e public/storage ]; then
    ln -sfn ../storage/app/public public/storage
fi

if [ ! -f vendor/autoload.php ]; then
    su -s /bin/bash www-data -c "composer install --no-interaction --prefer-dist --optimize-autoloader"
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"

