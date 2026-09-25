FROM docker.io/library/composer:2 AS composer

FROM php:8.3-apache-bookworm AS php_base

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APP_SECRET=build-only-secret \
    DATABASE_URL="mysql://beatmatcher:beatmatcher@database:3306/beatmatcher?serverVersion=11.8.6-MariaDB&charset=utf8mb4" \
    MESSENGER_TRANSPORT_DSN="doctrine://default?auto_setup=0" \
    MAILER_DSN="null://null" \
    MONGODB_URI="mongodb://beatmatcher:beatmatcher@mongodb:27017/beatmatcher?authSource=admin" \
    MONGODB_DB=beatmatcher

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        git \
        libicu-dev \
        libssl-dev \
        libzip-dev \
        unzip \
        $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" intl opcache pdo_mysql zip \
    && pecl install mongodb-2.5.2 \
    && docker-php-ext-enable mongodb \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/beatmatcher-entrypoint

RUN chmod +x /usr/local/bin/beatmatcher-entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["beatmatcher-entrypoint"]
CMD ["apache2-foreground"]

FROM php_base AS app_prod

ENV APP_ENV=prod APP_DEBUG=0 DEFAULT_URI=http://localhost

COPY composer.json composer.lock symfony.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

COPY . .

RUN touch .env \
    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && php bin/console cache:clear \
    && php bin/console importmap:install \
    && php bin/console asset-map:compile \
    && chown -R www-data:www-data var public/assets

FROM php_base AS app_dev

ENV APP_ENV=dev APP_DEBUG=1 DEFAULT_URI=http://localhost

COPY composer.json composer.lock symfony.lock ./
RUN composer install \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

COPY . .

RUN touch .env \
    && composer dump-autoload --no-scripts \
    && php bin/console cache:clear \
    && php bin/console importmap:install \
    && chown -R www-data:www-data var assets/vendor
