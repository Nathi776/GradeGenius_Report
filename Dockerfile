# Stage 1: build the Vite and Tailwind assets.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# Stage 2: PHP 8.4 application served by FrankenPHP.
FROM dunglas/frankenphp:1-php8.4-bookworm
RUN install-php-extensions intl zip pdo_pgsql opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader

COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

# The packaged binary carries a file capability (bind to low ports) that Render's containers refuse to run.
# A plain copy drops it; we listen on a high port, so it is not needed.
RUN cp /usr/local/bin/frankenphp /usr/local/bin/frankenphp-run && chmod 755 /usr/local/bin/frankenphp-run

COPY Caddyfile /etc/caddy/Caddyfile
COPY docker/start.sh /usr/local/bin/start-app
RUN chmod +x /usr/local/bin/start-app

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
CMD ["start-app"]
