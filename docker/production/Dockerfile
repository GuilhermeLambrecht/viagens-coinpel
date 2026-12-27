FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources resources
# As cores do status da viagem ficam em app/Enums, e o Tailwind só gera as classes que encontra.
COPY app app
RUN npm run build && grep -q bg-success public/build/assets/*.css

FROM dunglas/frankenphp:1-php8.4-alpine
RUN install-php-extensions opcache pdo_pgsql
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY --from=assets /app/public/build public/build
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

# O sistema não roda como root. Ele só grava nestas pastas.
RUN chown -R www-data:www-data storage bootstrap/cache /config /data
USER www-data

ENV SERVER_NAME=:8080
CMD ["sh", "docker/production/start.sh"]
