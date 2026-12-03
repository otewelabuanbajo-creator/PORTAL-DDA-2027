FROM php:8.3-apache

# Install dependensi PostgreSQL (pdo_pgsql & pgsql)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan modul Apache yang diperlukan untuk keamanan & .htaccess
RUN a2enmod headers rewrite

# Konfigurasi PHP (batas upload 32M/64M sesuai dokumentasi & timezone)
RUN { \
        echo "upload_max_filesize = 32M"; \
        echo "post_max_size = 64M"; \
        echo "max_execution_time = 120"; \
        echo "memory_limit = 256M"; \
        echo "date.timezone = Asia/Jakarta"; \
        echo "expose_php = Off"; \
    } > /usr/local/etc/php/conf.d/portal-dda.ini

# Izinkan .htaccess di /var/www/html (termasuk proteksi uploads/.htaccess)
RUN { \
        echo "<Directory /var/www/html>"; \
        echo "    Options -Indexes +FollowSymLinks"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/portal-dda.conf \
    && a2enconf portal-dda

WORKDIR /var/www/html
COPY . /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/assets/img

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
