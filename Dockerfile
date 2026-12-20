# syntax=docker/dockerfile:1

############################
# 1) PHP dependencies
############################
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

############################
# 2) Frontend assets
############################
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js tsconfig.json components.json ./
COPY resources ./resources
COPY public ./public
RUN npm run build

############################
# 3) Runtime: PHP-FPM + Nginx (serversideup/php)
############################
FROM serversideup/php:8.4-fpm-nginx AS runtime

ENV PHP_OPCACHE_ENABLE=1 \
    SSL_MODE=off \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/database/data/database.sqlite

WORKDIR /var/www/html

COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
COPY --chmod=755 docker/entrypoint.d/ /etc/entrypoint.d/
COPY --chmod=644 docker/nginx/conf.d/ /etc/nginx/conf.d/
COPY --chmod=644 docker/nginx/server-opts.d/daily-read-log.conf /etc/nginx/server-opts.d/daily-read-log.conf

USER root
RUN mkdir -p database/data storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && rm -f database/data/*.sqlite* public/hot \
    && chown -R www-data:www-data database/data storage bootstrap/cache
USER www-data

RUN php artisan package:discover --ansi

VOLUME ["/var/www/html/database/data"]
EXPOSE 8080
