# Use official PHP image with Apache
FROM php:8.3.7-apache

# Set Apache Document Root to Laravel's public folder
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# Update and install necessary dependencies
RUN apt-get update \
    && apt-get install -y \
        libfreetype6-dev \
        libjpeg-dev \
        libpng-dev \
        libpq-dev \
        libgmp-dev \
        libzip-dev \
        curl \
        zip \
        git \
        unzip \
        cron \
        wget \
    && docker-php-ext-configure gd --with-freetype=/usr/include/ --with-jpeg=/usr/include/ \
    && docker-php-ext-install -j$(nproc) gd \
    && docker-php-ext-install mysqli exif pcntl bcmath \
    && docker-php-ext-install gmp \
    && docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
    && docker-php-ext-install pgsql pdo_pgsql \
    && docker-php-ext-install calendar \
    && docker-php-ext-configure calendar \
    && docker-php-ext-install zip \
    && a2enmod rewrite

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Configure PHP settings (upload max file size, memory limit, max execution time)
RUN echo 'upload_max_filesize = 500M' > $PHP_INI_DIR/conf.d/post.ini \
    && echo 'post_max_size = 500M' >> $PHP_INI_DIR/conf.d/post.ini \
    && echo 'memory_limit = 512M' > $PHP_INI_DIR/conf.d/memory.ini \
    && echo 'max_execution_time = 40' > $PHP_INI_DIR/conf.d/execution.ini

# Set timezone to Ljubljana
RUN echo 'Europe/Ljubljana' > /etc/timezone && dpkg-reconfigure -f noninteractive tzdata

# Modify Apache logs to forward original IP addresses
RUN sed -i 's/LogFormat "%h %l %u/LogFormat "%h %{X-Forwarded-For}i %l %u/g' /etc/apache2/apache2.conf

# Change document root to Laravel's public directory
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy the Laravel project files into the container
COPY ./project /var/www/html/

# Set the working directory to the Laravel project
WORKDIR /var/www/html/

# Install Laravel dependencies via Composer and install Web3 PHP package
RUN composer install && composer require  web3p/web3.php

# Configure entry point script
RUN echo '#!/bin/bash\n\
env=`printenv C_IDP_USE`\n\
rm -f /run/apache2/apache2.pid\n\
cron \n\
apache2-foreground' > /root/dockerEntryPoint

# Change ownership and permissions for the project folder and entry point script
RUN chown -fR www-data:www-data /var/www && \
    chmod 777 /root/dockerEntryPoint

# Expose HTTP and HTTPS ports
EXPOSE 80 443

# Define the container entry point
CMD ["/root/dockerEntryPoint"]
