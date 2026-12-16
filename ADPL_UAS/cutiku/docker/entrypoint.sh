#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

php docker/sync-env.php

if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    php artisan key:generate --force --ansi
fi

php artisan package:discover --ansi || true
php artisan config:clear --ansi || true

php artisan migrate --force --ansi

if [ "${DEMO_SEED:-true}" = "true" ]; then
    if [ -n "$SEED_PASSWORD" ] || grep -q '^SEED_PASSWORD=.' .env 2>/dev/null; then
        php artisan db:seed --force --ansi
    else
        echo "SEED_PASSWORD belum diatur; seed demo dilewati." >&2
    fi
fi

exec php artisan serve --host=0.0.0.0 --port=8000
