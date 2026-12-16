FROM php:8.3-cli AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev libonig-dev libsqlite3-dev curl \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

FROM base AS app

COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts \
    && php artisan package:discover --ansi \
    && sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod +x docker/entrypoint.sh

EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up || exit 1
ENTRYPOINT ["docker/entrypoint.sh"]

FROM base AS test

RUN apt-get update && apt-get install -y --no-install-recommends $PHPIZE_DEPS \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && rm -rf /var/lib/apt/lists/*

COPY . .
RUN cp .env.example .env \
    && composer install --no-interaction --prefer-dist --optimize-autoloader --no-scripts \
    && php artisan package:discover --ansi
