#!/bin/sh
# Container start-up: cache config for speed, bring the database up to date,
# make sure lookup data and the first super admin exist, then serve.
set -e

cd /app

php artisan optimize
php artisan filament:optimize

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
    # Idempotent: LGAs, sectors, contribution types, and the super admin from GSPN_SUPER_ADMIN_*
    php artisan db:seed --force
    # Idempotent: opt in current members, create missing contacts and sync new ones to Resend
    php artisan newsletter:backfill
fi

exec frankenphp php-server --root /app/public --listen "0.0.0.0:${PORT:-8080}"
