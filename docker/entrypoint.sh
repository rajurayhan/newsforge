#!/bin/sh
set -e
cd /app
# A new volume is empty: give it the folders Laravel expects, never overwriting.
cp -an /opt/storage-skeleton/. storage/ 2>/dev/null || true
mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache
as_web() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }

ln -sfn /app/storage/app/public public/storage
as_web php artisan package:discover --ansi
as_web php artisan config:cache
as_web php artisan view:cache

if [ -f storage/app/installed ]; then
    # A new release on an installed site: migrations and permissions, nothing else.
    as_web php artisan newsforge:install --force
else
    echo "Newsforge is not installed yet. Open /install; the setup token:"
    as_web php artisan newsforge:install-token
fi

exec supervisord -c /etc/supervisor/newsforge.conf
