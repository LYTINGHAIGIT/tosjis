# Stage 1: Build Vue 3 + Vite SPA
FROM node:22-alpine AS frontend-build
WORKDIR /app/frontend

COPY frontend/package*.json ./
RUN npm ci

COPY frontend/ ./
RUN npm run build

# Stage 2: Laravel 13 + PHP 8.4 + Apache
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libsqlite3-dev \
    unzip \
    git \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j"$(nproc)" pdo_pgsql pdo_mysql pdo_sqlite gd zip bcmath opcache \
  && a2enmod rewrite headers \
  && rm -rf /var/lib/apt/lists/*

# Serve from Laravel's public/ directory and enable .htaccess rewrites
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" \
      /etc/apache2/sites-available/*.conf \
      /etc/apache2/apache2.conf \
      /etc/apache2/conf-available/*.conf \
  && sed -ri "s/AllowOverride None/AllowOverride All/g" /etc/apache2/apache2.conf \
  && printf "upload_max_filesize = 16M\npost_max_size = 32M\nmemory_limit = 256M\nmax_execution_time = 60\n" \
      > /usr/local/etc/php/conf.d/tosjis.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY backend/ ./
RUN php artisan package:discover --ansi || true

# Copy built Vue frontend into public/ (keep index.php as front controller; serve app.html via routes/web.php)
COPY --from=frontend-build /app/frontend/dist/ ./public/
RUN mv ./public/index.html ./public/app.html

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
  && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
