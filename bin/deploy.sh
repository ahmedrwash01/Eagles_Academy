#!/usr/bin/env bash
# Usage: ./bin/deploy.sh [app_dir]
set -euo pipefail

APP_DIR="${1:-$(pwd)}"
cd "$APP_DIR"

cleanup() {
  php artisan up || true
}
trap cleanup EXIT

php artisan down --retry=60
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan app:health
php artisan up
trap - EXIT
echo "Deployment completed successfully."
