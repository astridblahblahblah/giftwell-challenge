FROM php:8.4-fpm-alpine

ARG UID=1000
ARG GID=1000

RUN apk add --no-cache git icu-libs libzip sqlite-libs unzip shadow \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev sqlite-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath intl pcntl pdo_mysql pdo_sqlite zip \
    && apk del .build-deps \
    && if getent group "${GID}" >/dev/null; then usermod -g "${GID}" www-data; else groupmod -g "${GID}" www-data; fi \
    && usermod -u "${UID}" www-data

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY php.ini /usr/local/etc/php/conf.d/zz-giftwell.ini
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/backend

USER www-data

CMD ["php-fpm"]
