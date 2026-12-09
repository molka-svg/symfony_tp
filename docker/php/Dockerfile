FROM php:8.4-apache

# Outils et extensions PHP nécessaires à Symfony et Doctrine
RUN apt-get update && apt-get install -y git unzip libicu-dev libzip-dev \
    && docker-php-ext-install pdo_mysql intl zip opcache \
    && a2enmod rewrite

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configuration Apache (pointe vers /public)
COPY vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
