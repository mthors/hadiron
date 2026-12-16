#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-10000}"

envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

mkdir -p /var/www/html/storage/app/private /run/nginx
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

php artisan migrate --force --no-interaction

if [[ "${HADIRON_DEMO_MODE:-false}" == "true" ]] && [[ -f /var/www/html/database/seeders/DemoSeeder.php ]]; then
    php artisan db:seed --class=DemoSeeder --force --no-interaction
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
