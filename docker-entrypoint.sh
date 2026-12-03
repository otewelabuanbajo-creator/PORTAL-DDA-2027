#!/bin/sh
set -eu

# Pastikan hanya mpm_prefork yang aktif (mencegah AH00534: More than one MPM loaded)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
if [ ! -e /etc/apache2/mods-enabled/mpm_prefork.load ]; then
    a2enmod mpm_prefork >/dev/null 2>&1 || true
fi

# Dukungan port dinamis dari Render/Railway ($PORT), default 80 untuk Docker/VPS
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
