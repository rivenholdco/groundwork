# Production image for Render. Three stages keep the final image small:
# PHP dependencies → front-end build (needs vendor/ for Flux CSS) → runtime.

FROM serversideup/php:8.5-cli AS vendor
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

FROM node:24-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=vendor /var/www/html/vendor ./vendor
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM serversideup/php:8.5-fpm-nginx
USER root
RUN install-php-extensions intl
USER www-data

ENV PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=true \
    SSL_MODE=off

COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor /var/www/html/vendor
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative
