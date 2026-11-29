#!/bin/sh
# Container entrypoint: validates runtime config, prepares Laravel, then starts
# php-fpm + nginx under supervisord. All configuration comes from the
# environment (set it in Northflank); no .env file is read from the image.
set -eu

APP_DIR=/var/www
NGINX_TEMPLATE=/etc/nginx/templates/app.conf.template
NGINX_CONF=/etc/nginx/conf.d/app.conf
SUPERVISOR_CONF=/etc/supervisor/supervisord.conf

cd "$APP_DIR"

require_env() {
    eval "value=\${$1:-}"
    if [ -z "$value" ]; then
        echo "entrypoint: required environment variable $1 is not set" >&2
        exit 1
    fi
}

# Fail fast with a clear message instead of serving 500 errors.
require_env APP_KEY
require_env DB_HOST
require_env DB_DATABASE
require_env DB_USERNAME

export PORT="${PORT:-8080}"

# Artisan runs as www-data so generated cache/log files stay writable by php-fpm.
artisan() {
    runuser -u www-data -- php artisan "$@"
}

envsubst '${PORT}' < "$NGINX_TEMPLATE" > "$NGINX_CONF"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

artisan package:discover --ansi
artisan config:cache

if [ ! -e public/storage ]; then
    artisan storage:link
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    artisan migrate --force
fi

exec /usr/bin/supervisord -c "$SUPERVISOR_CONF"
