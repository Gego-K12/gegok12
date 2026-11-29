# syntax=docker/dockerfile:1

FROM php:8.4-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    COMPOSER_MEMORY_LIMIT=-1 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=error \
    PORT=8080

# nginx + supervisor serve the app; gettext-base provides envsubst for the nginx template.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nginx \
        supervisor \
        gettext-base \
        git \
        unzip \
        curl \
        zip \
        libzip-dev \
        libonig-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring zip exif pcntl bcmath gd intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Dependencies are installed from the manifest first so this layer is cached
# until composer.json / composer.lock change.
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-autoloader --no-scripts

COPY . .

RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && rm -f /etc/nginx/sites-enabled/default \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh \
    && cp docker/entrypoint.sh /usr/local/bin/entrypoint \
    && mkdir -p /etc/nginx/templates \
    && cp docker/nginx/app.conf.template /etc/nginx/templates/app.conf.template \
    && cp docker/supervisor/supervisord.conf /etc/supervisor/supervisord.conf \
    && cp docker/php/custom.ini /usr/local/etc/php/conf.d/custom.ini \
    && cp docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint"]
