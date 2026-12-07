#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Wire Render platform URLs to Laravel variables
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
  export APP_URL="${RENDER_EXTERNAL_URL}"
fi

if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
  export DB_URL="${DATABASE_URL}"
fi

# Ensure APP_KEY is a valid 32-byte base64 key even when Render generates a plain random string
export APP_KEY="$(php -r '
  $k = getenv("APP_KEY") ?: "";
  if (str_starts_with($k, "base64:") && strlen(base64_decode(substr($k, 7), true) ?: "") === 32) {
      echo $k;
  } else {
      $seed = $k !== "" ? $k : "tosjis-fallback-key";
      echo "base64:" . base64_encode(hash("sha256", $seed, true));
  }
')"

mkdir -p \
  storage/app/public/vehicles \
  storage/app/public/checkouts \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

rm -rf public/storage
php artisan storage:link --force || true

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache

exec apache2-foreground
