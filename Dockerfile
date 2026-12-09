# ---------------------------------------------------------------------------
# Etapa 1: compilar el frontend (Vue 3 + Element Plus) con Vite
# ---------------------------------------------------------------------------
FROM node:24-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources

# laravel-vite-plugin escribe el manifiesto en public/build
RUN mkdir -p public/build && npm run build

# ---------------------------------------------------------------------------
# Etapa 2: aplicación Laravel + SPA compilada
# ---------------------------------------------------------------------------
FROM php:8.4-fpm AS runtime

# Composer oficial y unzip (necesario para extraer los paquetes --prefer-dist)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update -qq \
    && apt-get install -y -qq --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . .
COPY --from=frontend /app/public/build ./public/build

# Clave temporal solo para los scripts post-instalación de Composer.
# En ejecución se sobrescribe con la variable de entorno del contenedor.
ARG APP_KEY=base64:fFMJNsX4lQ+61qJwGPCR5w1DcGNmAhTS84w1MUK99ec=
ENV APP_KEY=${APP_KEY}

RUN composer install --no-dev --no-interaction --prefer-dist \
        --optimize-autoloader --no-progress \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /var/lib/granja \
    && touch /var/lib/granja/database.sqlite \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
