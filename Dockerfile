# -----------------------------------------------
# Stage 1: Build frontend assets with Vite
# -----------------------------------------------
FROM node:24.22.1-alpine3.24 AS node_builder

WORKDIR /app

COPY package*.json vite.config.* postcss.config.js tailwind.config.js ./
COPY resources ./resources

RUN npm ci && npm run build


# -----------------------------------------------
# Stage 2: Laravel + PHP Extensions + Composer
# -----------------------------------------------
FROM php:8.5.12-fpm-trixie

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

# Use the production PHP configuration (no error output to visitors, no version header)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    sed -i "s/^expose_php = On/expose_php = Off/" "$PHP_INI_DIR/php.ini"

# Install Composer
COPY --from=composer:2.9.2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy Laravel app source code
COPY . .

# Copy built assets
COPY --from=node_builder /app/public /var/www/public

# Install Laravel dependencies
RUN composer install --no-dev --optimize-autoloader

# Set permissions
RUN chown -R www-data:www-data /var/www && chmod -R 755 /var/www/storage

# Copy NGINX and Supervisor config
COPY docker/nginx/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Use default user
USER root

EXPOSE 8080

CMD ["/bin/sh", "-c", "envsubst '${PORT},${DOMAIN_NAME}' < /etc/nginx/nginx.conf.template > /etc/nginx/sites-enabled/default && exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf"]
