# ------------------------------------------------------------------
# Docker image for the Pikada Market API (used by Render).
#
# A Dockerfile is a recipe: start from a base image, then run steps
# that add our code and settings. Render builds this image and runs it.
#
# Base: the official PHP 8.5 image with the Apache web server built in.
# Apache receives HTTP requests and hands them to PHP / Laravel.
# ------------------------------------------------------------------
FROM php:8.5-apache

# 1) System libraries + PHP extensions.
#    pdo_pgsql = PHP's PostgreSQL driver (the same one we installed locally).
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# 2) Apache settings:
#    - mod_rewrite: Laravel sends every URL through public/index.php.
#    - The web root is Laravel's public/ folder, not the whole project,
#      so files like .env can never be downloaded.
#    - Few worker processes: the free Render instance has only 512 MB RAM.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && printf '<IfModule mpm_prefork_module>\n  StartServers 2\n  MinSpareServers 2\n  MaxSpareServers 4\n  MaxRequestWorkers 10\n</IfModule>\n' \
        > /etc/apache2/conf-available/low-memory.conf \
    && a2enconf servername low-memory

# 3) Production PHP settings (php.ini-production ships with the image).
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-pikada.ini"

# 4) Composer (PHP's "pip"), copied from its official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 5) Install PHP dependencies first, then copy the code.
#    Docker caches each step, so dependencies are only re-installed when
#    composer.json / composer.lock change, which makes rebuilds faster.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

# 6) Start script: runs migrations, then starts Apache.
COPY docker/start.sh /usr/local/bin/start
RUN chmod +x /usr/local/bin/start
CMD ["start"]
