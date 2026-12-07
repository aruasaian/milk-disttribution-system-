FROM php:8.2-apache

# PHP extensions needed by the app (PDO PostgreSQL + cURL for optional Google Sheets webhook export)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql curl \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache rewrite (handy for future use)
RUN a2enmod rewrite

WORKDIR /var/www/html

# Apache serves /var/www/html (project is mounted/copied here)
EXPOSE 80

