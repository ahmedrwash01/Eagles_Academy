#!/usr/bin/env bash
# Usage: ./bin/backup.sh <app_dir> <backup_dir>
set -euo pipefail

if [ "$#" -lt 2 ]; then
  echo "Usage: $0 <app_dir> <backup_dir>" >&2
  exit 1
fi

APP_DIR="$1"
BACKUP_DIR="$2"
STAMP="$(date +%Y%m%d-%H%M%S)"
TARGET="$BACKUP_DIR/$STAMP"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"

mkdir -p "$TARGET"

if [ -f "$APP_DIR/.env" ]; then
  cp "$APP_DIR/.env" "$TARGET/env.bak"
  chmod 600 "$TARGET/env.bak"
  # shellcheck disable=SC1091
  set -a && source "$APP_DIR/.env" && set +a
fi

mysqldump --single-transaction --routines --triggers \
  -h "${DB_HOST:-127.0.0.1}" -u "${DB_USERNAME:-root}" -p"${DB_PASSWORD:-}" \
  "${DB_DATABASE:-eagles_academy}" | gzip > "$TARGET/database.sql.gz"

if [ -d "$APP_DIR/storage/app/private" ]; then
  tar -czf "$TARGET/private-storage.tar.gz" -C "$APP_DIR/storage/app" private
fi

find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime +"$RETENTION_DAYS" -exec rm -rf {} +

if [ -n "${OFFSITE_SYNC_CMD:-}" ]; then
  eval "$OFFSITE_SYNC_CMD \"$TARGET\""
fi

echo "Backup created at $TARGET"
