
FROM php:8.3-apache

# Install dependensi sistem
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install mysqli pdo pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan Apache rewrite
RUN a2enmod rewrite

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Direktori aplikasi
WORKDIR /var/www/html

# Salin seluruh project
COPY . /var/www/html

# Install dependensi PHP
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Atur hak akses
RUN chown -R www-data:www-data /var/www/html

# Port Apache
EXPOSE 80

# Jalankan Apache
CMD ["apache2-foreground"]
