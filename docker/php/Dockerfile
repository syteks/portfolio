# Set the base image for subsequent instructions
FROM php:8.5.13-fpm-trixie

# Align the container's www-data user with the host user so that bind-mounted
# files (./:/var/www) are writable without a UID/GID mismatch.
ARG UID=1000
ARG GID=1000
RUN usermod -u ${UID} www-data && groupmod -g ${GID} www-data

# Install dependencies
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
    libpng-dev && \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && \
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

RUN printf 'upload_max_filesize = 20M\npost_max_size = 24M\n' > "$PHP_INI_DIR/conf.d/uploads.ini"

# Install Composer
# Copy Composer from its official image, ensuring you have the latest version.
COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

# Set working directory inside the container
WORKDIR /var/www

# Remove default server definition if it exists (common for some base images)
RUN rm -rf /var/www/html

# Mark the bind-mounted repo as a safe git directory to avoid the
# "detected dubious ownership" warning when running git/composer inside.
RUN git config --system --add safe.directory /var/www

# Copy existing application directory contents into the container
# This is the primary COPY command, setting appropriate permissions for www-data.
COPY --chown=www-data:www-data . /var/www

# Change current user to www-data for running application commands
USER www-data

# Expose port 9000 for PHP-FPM communication
EXPOSE 9000

# Start php-fpm server when the container runs
CMD ["php-fpm"]
