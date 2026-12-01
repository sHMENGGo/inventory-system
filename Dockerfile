# syntax=docker/dockerfile:1.7

# ---------------------------------------------------------------------------
# 1. Build the Tailwind stylesheet
# ---------------------------------------------------------------------------
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY app/Views ./app/Views
COPY app/Helpers ./app/Helpers

RUN mkdir -p public/css \
    && npm run css:build


# ---------------------------------------------------------------------------
# 2. Install production PHP dependencies
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
# Runtime extensions are installed in the final image; ignore extension checks
# in this build-only stage to avoid coupling it to composer image PHP extensions.
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-req=ext-ctype \
    --ignore-platform-req=ext-intl \
    --ignore-platform-req=ext-mbstring


# ---------------------------------------------------------------------------
# 3. Runtime image: Apache + PHP 8.3
# ---------------------------------------------------------------------------
FROM php:8.3-apache AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        libicu-dev \
        libpq-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql pgsql \
    && a2enmod rewrite headers setenvif \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Application code (vendor and local secrets are excluded by .dockerignore).
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/css/app.css ./public/css/app.css

# Apache/ PHP configuration for a container PaaS such as Render.
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
    && mkdir -p \
        writable/cache \
        writable/logs \
        writable/session \
        writable/debugbar \
        writable/uploads \
    && chown -R www-data:www-data writable \
    && chmod -R ug+rwX writable

# Render provides PORT (10000 by default); the entrypoint rewrites Apache's
# listening port to match it.
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
