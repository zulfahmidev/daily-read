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

# Back up the database before applying new migrations (keeps the 3 newest backups).
if [ -s "$DB_FILE" ] && php artisan migrate:status --pending --no-interaction 2>/dev/null | grep -q "Pending"; then
    STAMP="$(date +%Y%m%d-%H%M%S)"
    BACKUP_DIR="$(dirname "$DB_FILE")/backups"
    mkdir -p "$BACKUP_DIR"
    for suffix in "" "-wal" "-shm"; do
        [ -f "$DB_FILE$suffix" ] && cp "$DB_FILE$suffix" "$BACKUP_DIR/database-$STAMP.sqlite$suffix"
    done
    echo "[daily-read] backed up database to $BACKUP_DIR/database-$STAMP.sqlite"
    ls -1t "$BACKUP_DIR"/database-*.sqlite 2>/dev/null | tail -n +4 | while read -r old; do rm -f "$old" "$old-wal" "$old-shm"; done
fi

php artisan migrate --force --no-interaction
php artisan owner:sync --no-interaction
php artisan optimize --no-interaction

echo "[daily-read] ready"
