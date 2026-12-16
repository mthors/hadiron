FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    bash \
    curl \
    gettext \
    nginx \
    supervisor \
    icu-dev \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        gd \
        intl \
        zip \
        pcntl \
        bcmath \
        opcache

RUN pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend/ /var/www/html/

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && php artisan filament:assets \
    && mkdir -p /var/www/html/storage/app/private /run/nginx /var/log/supervisor \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

COPY infrastructure/docker/render/nginx.conf.template /etc/nginx/http.d/default.conf.template
COPY infrastructure/docker/render/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY infrastructure/docker/render/entrypoint.sh /usr/local/bin/render-entrypoint.sh

RUN chmod +x /usr/local/bin/render-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/render-entrypoint.sh"]
