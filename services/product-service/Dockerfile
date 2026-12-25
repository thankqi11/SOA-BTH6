FROM composer:2 AS packages
WORKDIR /project/services/product-service
COPY packages/pims-common /project/packages/pims-common
COPY services/product-service/composer.json services/product-service/composer.lock ./
RUN --mount=type=cache,target=/tmp/cache COMPOSER_CACHE_DIR=/tmp/cache composer install --no-dev --no-plugins --no-scripts --no-interaction --no-progress --prefer-dist --ignore-platform-req=ext-pdo_mysql

FROM php:8.3-cli-alpine
RUN docker-php-ext-install pdo_mysql
WORKDIR /app
COPY services/product-service/ ./
COPY --from=packages /project/services/product-service/vendor ./vendor
RUN mkdir -p storage/logs storage/framework/views storage/framework/cache/data storage/framework/sessions bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 8000
CMD ["sh","-ec","php artisan migrate --force && exec php -S 0.0.0.0:8000 -t public public/index.php"]
