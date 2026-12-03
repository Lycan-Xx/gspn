# GSPN container image (staging on Northflank; works on any Docker host).
# Three stages: PHP dependencies -> front-end build -> runtime with FrankenPHP.

# ---------------------------------------------------------------------------
# Base: PHP 8.4 + FrankenPHP web server + the extensions the app needs
# ---------------------------------------------------------------------------
FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql intl zip gd exif bcmath opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-gspn.ini

WORKDIR /app

# ---------------------------------------------------------------------------
# PHP dependencies. Set INSTALL_DEV=true (build argument) on staging so the
# demo-data seeder can use Faker; leave it false for anything production-like.
# ---------------------------------------------------------------------------
FROM base AS vendor

ARG INSTALL_DEV=false

COPY composer.json composer.lock ./
RUN if [ "$INSTALL_DEV" = "true" ]; then DEV_FLAG=""; else DEV_FLAG="--no-dev"; fi \
    && composer install $DEV_FLAG --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# ---------------------------------------------------------------------------
# Front-end assets (Tailwind, daisyUI, Filament theme). The Filament theme
# imports CSS from vendor/, so the PHP dependencies are copied in first.
# ---------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# Runtime
# ---------------------------------------------------------------------------
FROM base AS runtime

ARG INSTALL_DEV=false

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

# Autoloader + package discovery + Filament's published JS/CSS (public/js/filament etc.)
RUN if [ "$INSTALL_DEV" = "true" ]; then DEV_FLAG=""; else DEV_FLAG="--no-dev"; fi \
    && composer dump-autoload --optimize $DEV_FLAG --no-interaction \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
       storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/start.sh /usr/local/bin/start
# Guard against Windows line endings breaking the script
RUN sed -i 's/\r$//' /usr/local/bin/start && chmod +x /usr/local/bin/start

ENV PORT=8080
EXPOSE 8080

CMD ["start"]
