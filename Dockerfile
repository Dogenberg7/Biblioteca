FROM php:8.2-apache

# Installa le dipendenze necessarie per PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev && \
    docker-php-ext-install pgsql pdo_pgsql && \
    docker-php-ext-enable pgsql pdo_pgsql

# Copia i file dell'applicazione
COPY ./webapp /var/www/html

# Configura Apache (opzionale)
RUN a2enmod rewrite
