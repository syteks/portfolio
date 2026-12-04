# -----------------------------------------------
# Stage 1: Build frontend assets with Vite
# -----------------------------------------------
FROM node:26.13.1-alpine3.24 AS node_builder

WORKDIR /app

# Node 26.13.1's bundled npm 11.20.0 has CVEs in its internal deps; 12.2.3 fixes most
RUN npm install -g npm@12.2.3 --no-audit --no-fund

COPY package*.json vite.config.* vite.album.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources

RUN npm ci && npm run build


# -----------------------------------------------
# Stage 2: Laravel + PHP Extensions + Composer
# -----------------------------------------------
FROM php:8.5.13-fpm-trixie

# NGINX comes from the official nginx.org "mainline" repository (the newest nginx
# releases, which nginx recommends for general use) rather than Debian's own package:
# Debian ships the older 1.26 branch, whose backported security fixes can lag behind
# nginx releases (e.g. the 2026-11-18 advisories fixed in 1.31.9).
ARG NGINX_VERSION=1.31.9
ARG NGINX_PKG_RELEASE=1~trixie
# Allowed nginx.org package signing keys, see https://nginx.org/en/linux_packages.html
ARG NGINX_GPGKEYS="573BFD6B3D8FBC641079A6ABABF5BD827BD9BF62 8540A6F18833A80E9C1653A42FD21310B49F6B46 9E9BE90EACBCDE69FE9B204CBCDCD8A38D88A2B3"
RUN set -eu; \
    apt-get update; \
    apt-get install -y --no-install-recommends gpg; \
    curl -fsSL https://nginx.org/keys/nginx_signing.key \
        | gpg --batch --yes --dearmor -o /usr/share/keyrings/nginx-archive-keyring.gpg; \
    fingerprints="$(gpg --batch --show-keys --with-colons /usr/share/keyrings/nginx-archive-keyring.gpg \
        | awk -F: '$1 == "pub" { getline; print $10 }')"; \
    [ -n "$fingerprints" ]; \
    for fpr in $fingerprints; do \
        case " $NGINX_GPGKEYS " in \
            *" $fpr "*) ;; \
            *) echo >&2 "Unexpected key in nginx_signing.key: $fpr"; exit 1 ;; \
        esac; \
    done; \
    echo "deb [signed-by=/usr/share/keyrings/nginx-archive-keyring.gpg] https://nginx.org/packages/mainline/debian trixie nginx" \
        > /etc/apt/sources.list.d/nginx.list; \
    apt-get purge -y --auto-remove gpg; \
    rm -rf /root/.gnupg /var/lib/apt/lists/*

# Install system dependencies (upgrading first pulls in Debian security fixes
# published after the base image was built)
RUN apt-get update && apt-get upgrade -y && apt-get install -y \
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
    libwebp-dev \
    nginx=${NGINX_VERSION}-${NGINX_PKG_RELEASE} \
    supervisor \
    gettext &&  \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && \
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Use the production PHP configuration (no error output to visitors, no version header)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    sed -i "s/^expose_php = On/expose_php = Off/" "$PHP_INI_DIR/php.ini" && \
    printf 'upload_max_filesize = 20M\npost_max_size = 24M\n' > "$PHP_INI_DIR/conf.d/uploads.ini"

# Install Composer
COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy Laravel app source code
COPY . .

# Copy built assets
COPY --from=node_builder /app/public /var/www/public
COPY --from=node_builder /app/resources/album/dist /var/www/resources/album/dist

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

CMD ["/bin/sh", "-c", "envsubst '${PORT},${DOMAIN_NAME}' < /etc/nginx/nginx.conf.template > /etc/nginx/conf.d/default.conf && php artisan config:cache && exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf"]
