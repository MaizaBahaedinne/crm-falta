FROM php:8.5-fpm-alpine

# Dépendances système et extensions PHP requises par Laravel 12
RUN apk add --no-cache \
        git unzip icu-dev libzip-dev oniguruma-dev \
        libpng-dev libjpeg-turbo-dev freetype-dev \
        linux-headers $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql bcmath intl zip gd opcache pcntl exif \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-falta.ini

WORKDIR /var/www/html

RUN addgroup -g 1000 falta && adduser -G falta -u 1000 -D falta
USER falta
