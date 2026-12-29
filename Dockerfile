FROM php:8.2-apache

# Set ServerName and secure directory options for Apache
RUN printf "ServerName localhost\n<Directory /var/www/html>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n" > /etc/apache2/conf-available/portal.conf \
    && a2enconf portal

# Allow up to 5 MB uploads so PHP handles the 2 MB form check cleanly
RUN printf "upload_max_filesize = 5M\npost_max_size = 6M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Copy the StudentRegistration portal directly into Apache's web root
COPY StudentRegistration/ /var/www/html/

# Create writable uploads directory for optional profile photos
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html

EXPOSE 10000

# Bind Apache dynamically to Render's PORT environment variable (defaults to 10000)
CMD ["sh", "-c", "PORT=${PORT:-10000}; sed -ri \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
