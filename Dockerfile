# Newsforge in one container: nginx, PHP-FPM, Horizon, Reverb and the scheduler.
# PostgreSQL and Redis run beside it (docker-compose.yml).
FROM php:8.5-fpm-bookworm AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath exif gd gmp intl pcntl pdo_pgsql zip
WORKDIR /app

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/*
COPY . .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=vendor /app ./
# Built into the browser files; the key is public (the secret never is).
ARG VITE_REVERB_APP_KEY VITE_REVERB_HOST
ENV VITE_REVERB_APP_KEY=$VITE_REVERB_APP_KEY VITE_REVERB_HOST=$VITE_REVERB_HOST VITE_REVERB_PORT=443 VITE_REVERB_SCHEME=https
RUN npm run build

FROM base
RUN apt-get update && apt-get install -y --no-install-recommends nginx supervisor curl && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-newsforge.ini
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zz-newsforge.conf
COPY docker/nginx.conf /etc/nginx/conf.d/newsforge.conf
COPY docker/supervisord.conf /etc/supervisor/newsforge.conf
COPY docker/entrypoint.sh /usr/local/bin/newsforge-start
RUN chmod +x /usr/local/bin/newsforge-start && cp -a storage /opt/storage-skeleton && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
CMD ["newsforge-start"]
