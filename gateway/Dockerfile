FROM composer:2 AS packages
WORKDIR /project/gateway
COPY packages/pims-common /project/packages/pims-common
COPY gateway/composer.json gateway/composer.lock ./
RUN --mount=type=cache,target=/tmp/cache COMPOSER_CACHE_DIR=/tmp/cache composer install --no-dev --no-plugins --no-scripts --no-interaction --no-progress --prefer-dist

FROM php:8.3-cli-alpine
WORKDIR /app
COPY gateway/ ./
COPY --from=packages /project/gateway/vendor ./vendor
RUN mkdir -p storage/logs storage/framework/views storage/framework/cache/data storage/framework/sessions bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 8000
CMD ["sh","-ec","export APP_KEY=$(php -r 'echo \"base64:\", base64_encode(random_bytes(32));') && exec php -S 0.0.0.0:8000 -t public"]
