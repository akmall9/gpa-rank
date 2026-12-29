#!/bin/sh
set -e

cd /var/www

if [ ! -f .env ]; then
    cp .env.example .env
fi

db_connection="${DB_CONNECTION:-$(grep -E '^DB_CONNECTION=' .env | tail -n 1 | cut -d= -f2- | tr -d '\r')}"
if [ "${db_connection:-sqlite}" = "sqlite" ]; then
    db_path="${DB_DATABASE:-database/database.sqlite}"
    if [ "$db_path" != ":memory:" ]; then
        mkdir -p "$(dirname "$db_path")"
        if [ ! -f "$db_path" ]; then
            : > "$db_path"
        fi
    fi
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

php artisan migrate --seed --force --no-interaction

if [ ! -d node_modules ]; then
    npm ci --no-audit --no-fund
fi

if [ "${BUILD_ASSETS:-1}" = "1" ]; then
    npm run build
fi

exec "$@"
