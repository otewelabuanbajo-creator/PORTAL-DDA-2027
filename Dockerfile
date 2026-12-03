FROM php:8.3-apache

# Pastikan hanya satu MPM (mpm_prefork untuk mod_php) yang aktif, lalu aktifkan headers & rewrite
RUN rm -f /etc/apache2/mods-enabled/mpm_*.load /etc/apache2/mods-enabled/mpm_*.conf \
    && a2enmod mpm_prefork headers rewrite

# Konfigurasi PHP ringan (tanpa database maupun upload disk lokal)
RUN { \
        echo "max_execution_time = 60"; \
        echo "memory_limit = 128M"; \
        echo "date.timezone = Asia/Jakarta"; \
        echo "expose_php = Off"; \
    } > /usr/local/etc/php/conf.d/portal-dda.ini

# Izinkan .htaccess di /var/www/html
RUN { \
        echo "ServerName localhost"; \
        echo "<Directory /var/www/html>"; \
        echo "    Options -Indexes +FollowSymLinks"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/portal-dda.conf \
    && a2enconf portal-dda \
    && apache2ctl -t

WORKDIR /var/www/html
COPY . /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
