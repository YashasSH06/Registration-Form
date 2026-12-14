FROM php:8.3-apache

# Set default port for local Docker runs; cloud platforms (Render/Railway/Cloud Run) inject PORT
ENV PORT=80

# Copy application source into Apache document root
COPY index.html submit.php /var/www/html/
COPY css/ /var/www/html/css/
COPY js/ /var/www/html/js/

# Enable mod_headers and bind Apache to the runtime PORT
RUN a2enmod headers \
    && sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g' /etc/apache2/sites-available/000-default.conf \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80
