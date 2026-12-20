#!/bin/sh
# Runs on every container start (serversideup/php entrypoint hook).
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "[daily-read] ERROR: APP_KEY is not set. Generate one with: php -r \"echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;\"" >&2
    exit 1
fi

DB_FILE="${DB_DATABASE:-/var/www/html/database/data/database.sqlite}"
mkdir -p "$(dirname "$DB_FILE")"
[ -f "$DB_FILE" ] || { echo "[daily-read] creating SQLite database at $DB_FILE"; touch "$DB_FILE"; }

php artisan migrate --force --no-interaction
php artisan owner:sync --no-interaction
php artisan optimize --no-interaction

echo "[daily-read] ready"
