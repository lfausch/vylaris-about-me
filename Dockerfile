FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc vite.config.js ./
RUN npm ci
COPY resources ./resources
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.3-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libicu-dev libzip-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd intl zip pdo_mysql opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
# Raise when a release needs a new image (extensions, PHP or entrypoint changes).
ENV VAM_RUNTIME=2
# The code is copied into the "code" volume on start, so that updates survive restarts.
WORKDIR /usr/src/app
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
 && php artisan package:discover --ansi \
 && rm -rf storage public/storage \
 && date +%s%N > .build-id
WORKDIR /var/www/html
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
