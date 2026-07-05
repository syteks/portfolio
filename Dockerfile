# -----------------------------------------------
# Stage 1: Build frontend assets with Vite
# -----------------------------------------------
FROM node:22-alpine as node_builder

WORKDIR /app

COPY package*.json vite.config.* postcss.config.js tailwind.config.js ./
COPY resources ./resources

RUN npm ci && npm run build


# -----------------------------------------------
# Stage 2: Laravel + PHP Extensions + Composer
# -----------------------------------------------
FROM php:8.4-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    curl \
    unzip \
    git \
    libzip-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    nginx \
    supervisor \
    gettext &&  \
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy Laravel app source code
COPY . .

# Copy built assets
COPY --from=node_builder /app/public /var/www/public

# Install Laravel dependencies
RUN composer install --no-dev --optimize-autoloader

# storage/ (compiled views, framework cache) and bootstrap/cache/ (config cache)
# must be writable by the php-fpm user. On Cloud Run this filesystem is in-memory
# and per-instance — fine for these ephemeral caches; all real state lives in
# Cloud SQL (logs go to stderr).
RUN chown -R www-data:www-data /var/www \
    && chmod -R ug+rwX /var/www/storage /var/www/bootstrap/cache

# Copy NGINX and Supervisor config
COPY docker/nginx/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Use default user
USER root

EXPOSE 8080

# Cache config + views at start (env is injected by Cloud Run at runtime, so this
# can't be done at build). Run DB migrations as a separate deploy step / Cloud Run
# Job, never here — instances start in parallel and would race.
CMD ["/bin/sh", "-c", "envsubst '${PORT},${DOMAIN_NAME}' < /etc/nginx/nginx.conf.template > /etc/nginx/sites-enabled/default && php artisan config:cache && php artisan view:cache && /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf"]
