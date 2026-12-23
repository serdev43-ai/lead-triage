FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress --ignore-platform-req=ext-*
COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.4-fpm-alpine
RUN apk add --no-cache libpq libzip \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS postgresql-dev libzip-dev \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl zip \
 && apk del .build
# The code inside an image never changes, so opcache does not have to check the files.
RUN printf 'opcache.validate_timestamps=0\nopcache.memory_consumption=128\nexpose_php=0\n' > /usr/local/etc/php/conf.d/app.ini
WORKDIR /app
COPY --from=vendor --chown=www-data:www-data /app /app
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint && mkdir -p /state && chown www-data:www-data /state
ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]
