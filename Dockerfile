# GSPN staging image, self-contained (no docker/ folder needed).
# Build context: the repository root.

FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql intl zip gd exif bcmath opcache pcntl \
    && printf '%s\n' \
       'memory_limit = 128M' \
       'upload_max_filesize = 8M' \
       'post_max_size = 10M' \
       'max_execution_time = 60' \
       'expose_php = Off' \
       'opcache.enable = 1' \
       'opcache.memory_consumption = 64' \
       'opcache.max_accelerated_files = 20000' \
       'opcache.validate_timestamps = 0' \
       'date.timezone = Africa/Lagos' \
       > "$PHP_INI_DIR/conf.d/zz-gspn.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

FROM base AS vendor
ARG INSTALL_DEV=false
COPY composer.json composer.lock ./
RUN if [ "$INSTALL_DEV" = "true" ]; then DEV_FLAG=""; else DEV_FLAG="--no-dev"; fi \
    && composer install $DEV_FLAG --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM base AS runtime
ARG INSTALL_DEV=false
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN if [ "$INSTALL_DEV" = "true" ]; then DEV_FLAG=""; else DEV_FLAG="--no-dev"; fi \
    && composer dump-autoload --optimize $DEV_FLAG --no-interaction \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
       storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && printf '%s\n' \
       '#!/bin/sh' \
       'set -e' \
       'cd /app' \
       'php artisan optimize' \
       'php artisan filament:optimize' \
       'if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then' \
       '  php artisan migrate --force' \
       '  php artisan db:seed --force' \
       'fi' \
       'exec frankenphp php-server --root /app/public --listen "0.0.0.0:${PORT:-8080}"' \
       > /usr/local/bin/start \
    && chmod +x /usr/local/bin/start

ENV PORT=8080
EXPOSE 8080
CMD ["start"]