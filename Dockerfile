# syntax=docker/dockerfile:1

FROM php:8-apache

# Instalar extensión MySQL para PHP
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copy your website files
COPY ./src /var/www/html

# Copy Apache VirtualHost configuration
COPY ./novacm-zone.conf /etc/apache2/sites-available/
RUN a2ensite novacm-zone.conf && a2dissite 000-default

# Enable mod_rewrite for clean URLs
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Expose port 80
EXPOSE 80

USER www-data
