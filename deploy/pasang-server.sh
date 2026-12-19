#!/usr/bin/env bash
#
# Memasang Zyngga Laundry di VPS Ubuntu 22.04/24.04 yang masih kosong.
# Jalankan sekali sebagai root:
#
#   curl -fsSLO https://raw.githubusercontent.com/<akun>/<repo>/main/deploy/pasang-server.sh
#   sudo bash pasang-server.sh
#
# Variabel yang bisa diatur (semua opsional):
#   REPO      URL git repositori (bawaan: repo GitHub proyek ini)
#   BRANCH    cabang git (bawaan: main)
#   DOMAIN    nama domain. Tanpa domain dipakai <ip>.sslip.io
#   LE_EMAIL  email untuk pemberitahuan Let's Encrypt
#   SUMBER    folder proyek di server ini; bila diisi, kode disalin dari
#             sana (rsync) alih-alih di-clone dari git
#
# Contoh: sudo DOMAIN=laundry.contoh.com LE_EMAIL=saya@contoh.com bash pasang-server.sh

set -euo pipefail

REPO="${REPO:-https://github.com/rtsyakki/Capstone_Young-Minds.git}"
BRANCH="${BRANCH:-main}"
APP_DIR=/var/www/zyngga
APP_USER=zyngga
DB_NAME=zyngga_laundry
DB_USER=zyngga
PHP=8.4
NODE_MAJOR=22

# Salin kode tanpa berkas mesin pengembang (.env, vendor, build, log).
salin_dari_sumber() {
    rsync -a --delete \
        --exclude=.git --exclude=.env --exclude=/vendor --exclude=/node_modules \
        --exclude=/public/build --exclude=/public/hot --exclude=/storage \
        --exclude=/bootstrap/cache/*.php --exclude='*.sqlite' \
        "$1/" "$2/"
    mkdir -p "$2"/storage/{app/public,framework/{cache/data,sessions,views},logs}
    chown -R "$3:www-data" "$2"
}

langkah() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }

[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root (sudo)."; exit 1; }
. /etc/os-release
[[ "$ID" == ubuntu ]] || { echo "Skrip ini untuk Ubuntu."; exit 1; }

if [[ -z "${DOMAIN:-}" ]]; then
    IP=$(curl -4fsS https://api.ipify.org)
    DOMAIN="${IP//./-}.sslip.io"
fi
echo "Domain: $DOMAIN"

langkah "Paket sistem (Nginx, PHP $PHP, MySQL, certbot)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq software-properties-common curl git unzip xz-utils ufw rsync
# composer.lock butuh PHP >= 8.4.1; Ubuntu bawaan belum sampai sana.
add-apt-repository -y ppa:ondrej/php
apt-get update -q
apt-get install -yq nginx mysql-server certbot python3-certbot-nginx \
    php$PHP-fpm php$PHP-cli php$PHP-mysql php$PHP-mbstring php$PHP-xml \
    php$PHP-curl php$PHP-zip php$PHP-bcmath php$PHP-intl

if ! command -v composer >/dev/null; then
    langkah "Composer"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    EXPECTED=$(curl -fsSL https://composer.github.io/installer.sig)
    ACTUAL=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
    [[ "$EXPECTED" == "$ACTUAL" ]] || { echo "Checksum installer Composer tidak cocok."; exit 1; }
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
    rm /tmp/composer-setup.php
fi

if ! node -v 2>/dev/null | grep -q "^v$NODE_MAJOR"; then
    langkah "Node.js $NODE_MAJOR (hanya untuk build aset)"
    BASE="https://nodejs.org/dist/latest-v$NODE_MAJOR.x"
    FILE=$(curl -fsSL "$BASE/SHASUMS256.txt" | awk '/linux-x64.tar.xz$/ {print $2}')
    curl -fsSL "$BASE/$FILE" -o "/tmp/$FILE"
    (cd /tmp && curl -fsSL "$BASE/SHASUMS256.txt" | grep " $FILE\$" | sha256sum -c -)
    rm -rf /opt/node && mkdir -p /opt/node
    tar -xJf "/tmp/$FILE" -C /opt/node --strip-components=1
    ln -sf /opt/node/bin/{node,npm,npx} /usr/local/bin/
    rm "/tmp/$FILE"
fi

langkah "Pengguna sistem dan kode aplikasi"
id "$APP_USER" >/dev/null 2>&1 || useradd --system --create-home --shell /bin/bash --gid www-data "$APP_USER"
mkdir -p "$APP_DIR"
chown "$APP_USER:www-data" "$APP_DIR"
if [[ -n "${SUMBER:-}" ]]; then
    salin_dari_sumber "$SUMBER" "$APP_DIR" "$APP_USER"
elif [[ ! -d "$APP_DIR/.git" ]]; then
    sudo -u "$APP_USER" git clone --branch "$BRANCH" "$REPO" "$APP_DIR"
fi
cd "$APP_DIR"

if [[ ! -f .env ]]; then
    langkah "Basis data dan .env"
    DB_PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
    sed -e "s/__DOMAIN__/$DOMAIN/g" -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$DB_PASS/" \
        .env.production.example > .env
    chown "$APP_USER:www-data" .env
    chmod 640 .env
fi

langkah "Dependensi dan build"
sudo -u "$APP_USER" composer install --no-dev --optimize-autoloader --no-interaction
grep -q '^APP_KEY=$' .env && sudo -u "$APP_USER" php artisan key:generate --force
sudo -u "$APP_USER" npm ci --no-audit --no-fund
sudo -u "$APP_USER" npm run build
chown -R "$APP_USER:www-data" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

langkah "Migrasi dan data induk"
sudo -u "$APP_USER" php artisan migrate --force
# Di produksi DatabaseSeeder hanya menanam cabang, layanan, bahan dan rasio.
sudo -u "$APP_USER" php artisan db:seed --force
sudo -u "$APP_USER" php artisan optimize

langkah "PHP-FPM berjalan sebagai $APP_USER"
# Supaya berkas di storage/ yang dibuat web dan artisan punya pemilik sama.
POOL=/etc/php/$PHP/fpm/pool.d/www.conf
sed -i -e "s/^user = .*/user = $APP_USER/" -e "s/^group = .*/group = www-data/" "$POOL"
systemctl restart "php$PHP-fpm"

langkah "Nginx"
sed -e "s|__DOMAIN__|$DOMAIN|g" -e "s|__APP_DIR__|$APP_DIR|g" -e "s|__PHP__|$PHP|g" \
    deploy/nginx.conf > /etc/nginx/sites-available/zyngga
ln -sf /etc/nginx/sites-available/zyngga /etc/nginx/sites-enabled/zyngga
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

langkah "Firewall"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

langkah "HTTPS (Let's Encrypt)"
if [[ -n "${LE_EMAIL:-}" ]]; then
    certbot --nginx -d "$DOMAIN" --redirect --agree-tos --non-interactive -m "$LE_EMAIL"
else
    certbot --nginx -d "$DOMAIN" --redirect --agree-tos --non-interactive --register-unsafely-without-email
fi

langkah "Cadangan basis data harian (02.30, simpan 14 hari)"
install -m 750 deploy/cadangkan.sh /usr/local/bin/zyngga-cadangkan
echo "30 2 * * * root /usr/local/bin/zyngga-cadangkan" > /etc/cron.d/zyngga-cadangan

cat <<SELESAI

Selesai. Aplikasi: https://$DOMAIN

Langkah terakhir, buat akun pemilik:
  cd $APP_DIR && sudo -u $APP_USER php artisan zyngga:pemilik

Lalu masuk, buat akun koordinator/admin/keuangan di Pengaturan, dan catat
stok awal tiap bahan lewat Persediaan -> Stok Masuk.
SELESAI
