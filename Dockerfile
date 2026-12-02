FROM php:8.3-fpm-alpine

# PHP extensions required by Symfony, Doctrine (MySQL + SQLite tests) and Intl.
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev sqlite-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath intl pdo_mysql pdo_sqlite opcache \
    && apk add --no-cache icu-libs sqlite-libs su-exec unzip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

WORKDIR /var/www/html

# Dependencies first so source changes do not invalidate the composer layer.
# The first pass only fetches prod dependencies; the second pass installs the
# dev tools (fixtures + PHPUnit) needed by the demo and the test command.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .

RUN composer install --prefer-dist --no-progress \
    && mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var public assets \
    && rm -rf var/cache/* var/log/*

# Keep container environment variables visible to PHP-FPM workers.
COPY docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]
