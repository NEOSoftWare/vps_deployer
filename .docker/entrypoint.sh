#!/usr/bin/env bash
set -e

cd /app

echo "[entrypoint] Подготовка локального окружения..."

# .env
if [ ! -f .env ]; then
    echo "[entrypoint] .env не найден — копирую из .env.example"
    cp .env.example .env
fi

# composer-зависимости (с dev) — ставятся в том vendor при первом старте
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] composer install..."
    composer install --no-interaction --prefer-dist
fi

# npm-зависимости — в том node_modules
if [ ! -d node_modules ] || [ -z "$(ls -A node_modules 2>/dev/null)" ]; then
    echo "[entrypoint] npm install..."
    npm install
fi

# APP_KEY
if ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] Генерирую APP_KEY..."
    php artisan key:generate --force
fi

# sqlite БД
mkdir -p storage/db
if [ ! -f storage/db/database.sqlite ]; then
    echo "[entrypoint] Создаю sqlite-базу..."
    touch storage/db/database.sqlite
fi

# Права: storage/cache и тома зависимостей пишет/читает www-data
chown -R www-data:www-data \
    storage bootstrap/cache \
    vendor node_modules public/build 2>/dev/null || true

echo "[entrypoint] Миграции..."
php artisan migrate --force || true

echo "[entrypoint] Старт: $*"
exec "$@"
