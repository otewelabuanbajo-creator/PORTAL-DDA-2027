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

# Pastikan struktur & proteksi folder upload tetap tersedia meskipun persistent volume baru dipasang
UPLOAD_DIR="${UPLOAD_ROOT:-/var/www/html/uploads}"
mkdir -p "${UPLOAD_DIR}/data_dda_2026" "${UPLOAD_DIR}/surat_pengantar"

if [ ! -f "${UPLOAD_DIR}/.htaccess" ]; then
    cat > "${UPLOAD_DIR}/.htaccess" <<'EOF'
# Blokir seluruh akses HTTP langsung ke folder uploads
Options -Indexes
Require all denied

<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>
EOF
fi

if [ ! -f "${UPLOAD_DIR}/index.php" ]; then
    printf "<?php\nhttp_response_code(403);\nexit('Akses ditolak.');\n" > "${UPLOAD_DIR}/index.php"
fi

for sub in data_dda_2026 surat_pengantar; do
    if [ ! -f "${UPLOAD_DIR}/${sub}/.htaccess" ]; then
        printf "Options -Indexes\nRequire all denied\n" > "${UPLOAD_DIR}/${sub}/.htaccess"
    fi
done

chown -R www-data:www-data "${UPLOAD_DIR}" /var/www/html/assets/img

exec apache2-foreground
