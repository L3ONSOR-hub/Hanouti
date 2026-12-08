# Image PHP 8.3 + Apache pour Hanouti (utilisée par docker-compose.yml)
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads /var/www/html/factures \
 && chown -R www-data:www-data /var/www/html/uploads /var/www/html/factures /var/www/html
