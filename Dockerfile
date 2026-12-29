FROM php:8.2-apache

# Enable Apache mod_rewrite and set ServerName
RUN a2enmod rewrite \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Configure recommended PHP settings for production & resume uploads
RUN { \
      echo "display_errors = Off"; \
      echo "log_errors = On"; \
      echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT"; \
      echo "upload_max_filesize = 20M"; \
      echo "post_max_size = 25M"; \
      echo "memory_limit = 256M"; \
    } > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Copy project files
COPY . /var/www/html/

# Copy and prepare entrypoint (strip any Windows CRLF line endings)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Ensure writable upload directories exist
RUN mkdir -p /var/www/html/admin/assets/img /var/www/html/admin/assets/resume /var/www/html/admin/assets/uploads \
    && chown -R www-data:www-data /var/www/html/admin/assets \
    && chmod -R 775 /var/www/html/admin/assets

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
