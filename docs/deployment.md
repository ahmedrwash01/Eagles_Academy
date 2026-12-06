# Deployment Guide (Ubuntu / Nginx / PHP-FPM / CloudPanel)

## Server Requirements
- Ubuntu 22.04+ LTS, Nginx, PHP 8.3 FPM (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`), MySQL 8.0, Redis (optional) or database cache/queue, Supervisor, Node.js 20+ (build step or CI artifact).

## Production Environment Variables
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://admin.eagles-academy.example
APP_TIMEZONE=Africa/Cairo
APP_HEALTH_TOKEN=<random-32-char-token>
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=eagles_academy
DB_USERNAME=eagles_app
DB_PASSWORD=<strong-password>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
NOTIFICATIONS_PUSH_DRIVER=fcm
FIREBASE_CREDENTIALS=/etc/eagles-academy/firebase-service-account.json
FIREBASE_PROJECT_ID=<firebase-project-id>
SEED_OWNER_PASSWORD=<one-time-initial-password>
```

## PHP & Nginx Settings (CloudPanel)
- **PHP-FPM**: `upload_max_filesize=8M`, `post_max_size=12M` (fits 5 MB uploads), `memory_limit=512M` (for Excel exports), `opcache.enable=1`.
- **Nginx**: Document root `public/`, `client_max_body_size 12m;`, gzip/brotli enabled, immutable long cache on `/build/assets/*`, and block PHP execution in `storage/`:
```nginx
location ~ ^/storage/.*\.php$ { return 403; }
```

## First Deployment
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan storage:link
php artisan optimize
```
Permissions: `chown -R www-data:www-data storage bootstrap/cache`.

## Supervisor (Queue Worker) & Scheduler Cron
```ini
[program:eagles-worker]
command=php /home/eagles/htdocs/current/artisan queue:work --sleep=3 --tries=3 --backoff=10,60,300
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/home/eagles/logs/worker.log
```
Cron (`crontab -e -u www-data`):
```cron
* * * * * cd /home/eagles/htdocs/current && php artisan schedule:run >> /dev/null 2>&1
```

## Updates, Rollback, Health & Backups
- **Deploy**: Run `bin/deploy.sh /home/eagles/htdocs/current`.
- **Backup**: Run `bin/backup.sh /home/eagles/htdocs/current /var/backups/eagles` via daily cron.
- **Health**: `php artisan app:health` or `GET /health` with header `X-Health-Token: $APP_HEALTH_TOKEN`.
- **Restore Drill**:
  1. Restore SQL dump into staging DB: `mysql eagles_staging < backup.sql`.
  2. Extract `private-storage.tar.gz` into `storage/app/private`.
  3. Run `php artisan migrate --force && php artisan app:health` and verify login + health certificate streaming.
- **Staging Demo**: Only on `APP_ENV=staging`, run `php artisan db:seed --class=DemoDataSeeder` (blocked in production).
- **Hardening Checklist**: HTTPS only, `SESSION_SECURE_COOKIE=true`, UFW firewall (22/80/443), SSH key-only auth, least-privilege MySQL user, off-site encrypted backups.
