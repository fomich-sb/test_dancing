#!/bin/sh
set -e

cd /var/www/html

if [ "${SKIP_COMPOSER:-0}" != "1" ] && [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env; then
  php artisan key:generate --force
fi

php artisan config:clear --no-interaction >/dev/null

if [ "${SKIP_MIGRATE:-0}" != "1" ]; then
  php artisan migrate --force --no-interaction
fi

exec "$@"
