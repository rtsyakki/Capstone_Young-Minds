#!/usr/bin/env bash
#
# Memasang versi terbaru dari git di server. Jalankan sebagai root:
#
#   sudo bash /var/www/zyngga/deploy/perbarui.sh
#
# Bila kode disalin dari folder di server ini (bukan git), beri SUMBER:
#
#   sudo SUMBER=/home/tasya/Capstone_Young-Minds bash /var/www/zyngga/deploy/perbarui.sh

set -euo pipefail

APP_DIR=/var/www/zyngga
APP_USER=zyngga
PHP=8.4

[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root (sudo)."; exit 1; }
cd "$APP_DIR"

as_app() { sudo -u "$APP_USER" "$@"; }

/usr/local/bin/zyngga-cadangkan

if [[ -n "${SUMBER:-}" ]]; then
    rsync -a --delete \
        --exclude=.git --exclude=.env --exclude=/vendor --exclude=/node_modules \
        --exclude=/public/build --exclude=/public/hot --exclude=/storage \
        --exclude=/bootstrap/cache/*.php --exclude='*.sqlite' \
        "$SUMBER/" "$APP_DIR/"
    chown -R "$APP_USER:www-data" "$APP_DIR"
else
    as_app git pull --ff-only
fi
as_app composer install --no-dev --optimize-autoloader --no-interaction
as_app npm ci --no-audit --no-fund
as_app npm run build

as_app php artisan down --retry=30
trap 'as_app php artisan up' EXIT
as_app php artisan migrate --force
as_app php artisan optimize

systemctl reload "php$PHP-fpm"
echo "Versi baru terpasang."
