FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
RUN printf 'upload_max_filesize=5M\npost_max_size=20M\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/ludeno.ini \
    && printf '<Directory /var/www/html>\nAllowOverride All\nOptions -Indexes\n</Directory>\n' > /etc/apache2/conf-available/ludeno.conf \
    && a2enconf ludeno && a2enmod rewrite
COPY . /var/www/html/
WORKDIR /var/www/html
RUN chown -R www-data:www-data /var/www/html/assets/uploads
EXPOSE 80
CMD ["sh", "-c", "php scripts/init.php && exec apache2-foreground"]
