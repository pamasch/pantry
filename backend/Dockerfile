# Dev-oriented image: runs Symfony's built-in PHP server, not php-fpm +
# nginx. That split is what a real deployment would use (see
# docs/adr/0004-docker-compose-dev-setup.md for the trade-off); this image
# is for `docker compose up` on a laptop, not for production.
#
# Alpine base, and the compiler toolchain needed to build the PHP
# extensions is removed again in the same layer, so it never ships.
FROM php:8.6-cli-alpine

RUN apk add --no-cache icu-libs unzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath intl opcache \
    && apk del .build-deps \
    && rm -rf /tmp/* /usr/src/php*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-progress --prefer-dist \
    && composer clear-cache

COPY . .
RUN composer dump-autoload --optimize

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["entrypoint.sh"]
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
