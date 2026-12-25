FROM composer:2 AS auth-source
WORKDIR /src
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/cache COMPOSER_CACHE_DIR=/tmp/cache composer install --no-dev --no-plugins --no-interaction --no-progress --no-scripts --prefer-dist

FROM php:8.3-cli-alpine
WORKDIR /app
COPY . ./
COPY --from=auth-source /src/vendor ./vendor
RUN mkdir -p storage/logs storage/framework/views /data && chown -R www-data:www-data storage /data
EXPOSE 8000
USER www-data
CMD ["sh","-ec","touch /data/auth.sqlite && export JWT_SECRET=$(php -r 'echo bin2hex(random_bytes(32));') && php artisan migrate --seed --force && exec php -S 0.0.0.0:8000 -t public public/index.php"]
