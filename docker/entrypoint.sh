#!/bin/sh
set -eu

PORT="${PORT:-10000}"

# Render (and similar PaaS providers) inject PORT. Make Apache listen there.
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."
    php spark migrate --all
    # Migrations run as root and may create log/cache files; keep the web
    # server user able to write to the runtime directories.
    chown -R www-data:www-data writable
fi

exec "$@"
