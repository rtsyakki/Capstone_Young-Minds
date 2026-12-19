#!/usr/bin/env bash
#
# Cadangan basis data Zyngga Laundry. Dipasang ke
# /usr/local/bin/zyngga-cadangkan dan dijalankan cron tiap malam.
# Memulihkan:  gunzip -c <berkas>.sql.gz | mysql zyngga_laundry

set -euo pipefail

DB_NAME=zyngga_laundry
TUJUAN=/var/backups/zyngga
SIMPAN_HARI=14

mkdir -p "$TUJUAN"
chmod 700 "$TUJUAN"

BERKAS="$TUJUAN/$DB_NAME-$(date +%Y%m%d-%H%M%S).sql.gz"
mysqldump --single-transaction --routines --no-tablespaces "$DB_NAME" | gzip > "$BERKAS"
chmod 600 "$BERKAS"

find "$TUJUAN" -name "$DB_NAME-*.sql.gz" -mtime +"$SIMPAN_HARI" -delete
echo "Cadangan: $BERKAS"
