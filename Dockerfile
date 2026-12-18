# The web image of the app.
#
#   docker build -t mabisa2.0-web .
#
FROM php:8.2-apache

# The extensions the app needs.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql curl mbstring gd \
    && a2enmod rewrite headers expires \
    && rm -rf /var/lib/apt/lists/*

# The Apache configuration of the app.
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# The code. The .env files, the local logs and the uploaded files stay out of
# the image (see .dockerignore).
COPY . /var/www/html

# The directories the app writes to. The named volumes of the compose files
# take over at runtime, and they keep the ownership of these directories.
RUN mkdir -p /var/www/html/app/uploads /var/log/mabisa \
    && chown -R www-data:www-data /var/www/html/app/uploads /var/log/mabisa \
    && chmod 0755 /var/log/mabisa

# The uploads and the log file of the installation.
VOLUME ["/var/www/html/app/uploads", "/var/log/mabisa"]

HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=5 \
    CMD curl -fsS http://localhost/app/Admin/login.php > /dev/null || exit 1

EXPOSE 80
