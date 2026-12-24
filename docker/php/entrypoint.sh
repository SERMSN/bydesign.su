#!/bin/sh
set -eu

cd /var/www/html

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_DEBUG:-false}" = "true" ]; then
    echo "[bydesign] WARNING: APP_DEBUG=true in production." >&2
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_SEED:-false}" = "true" ]; then
    echo "[bydesign] WARNING: APP_SEED=true in production; demo data will be seeded." >&2
fi

php bin/wait-for-db.php
php bin/migrate.php

if [ "${APP_SEED:-false}" = "true" ]; then
    php bin/seed.php
fi

exec "$@"
