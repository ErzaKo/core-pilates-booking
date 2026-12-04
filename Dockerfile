# Production image for Railway.
# Local development uses Laravel Sail (compose.yaml) instead.

# --- 1. Build the CSS/JS (Vite + Tailwind) ---------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# --- 2. The app: PHP 8.5 + Nginx ------------------------------------------
FROM serversideup/php:8.5-fpm-nginx

# On every start: run migrations and cache config/routes/views.
ENV AUTORUN_ENABLED=true \
    PHP_OPCACHE_ENABLE=1 \
    SSL_MODE=off

WORKDIR /var/www/html

# Dependencies first, so they're cached between deploys when only code changes.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Nginx in this image listens on 8080 (Railway's PORT is set to 8080).
EXPOSE 8080
