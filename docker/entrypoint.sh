#!/usr/bin/env bash
# Prepares persistent storage, caches config and runs migrations, then starts Apache.
set -euo pipefail
cd /var/www/html

# Everything that must survive a restart lives under DATA_DIR (an Azure Files share or a Docker volume).
mkdir -p "$DATA_DIR"/storage/app/private "$DATA_DIR"/storage/app/public "$DATA_DIR"/storage/framework/{cache/data,sessions,views} "$DATA_DIR"/storage/logs
export DB_DATABASE="${DB_DATABASE:-$DATA_DIR/database.sqlite}"
# APP_KEY: use the configured one, else a key kept in DATA_DIR (generated once).
if [[ -z "${APP_KEY:-}" ]]; then
  [[ -s "$DATA_DIR/.app_key" ]] || (umask 077; echo "base64:$(head -c 32 /dev/urandom | base64)" > "$DATA_DIR/.app_key")
  export APP_KEY="$(cat "$DATA_DIR/.app_key")"
fi
[[ -f "$DB_DATABASE" ]] || touch "$DB_DATABASE"
if [[ ! -L storage ]]; then rm -rf storage; ln -s "$DATA_DIR/storage" storage; fi
chown -R www-data:www-data "$DATA_DIR" bootstrap/cache

run() { su -s /bin/bash www-data -c "$*"; }
run "php artisan migrate --force --no-interaction"
# Skills ontology is needed for matching; the seeder is idempotent.
run "php artisan db:seed --force --no-interaction"
# Demo/defense mode: load the demo accounts (idempotent). Never enable for real users.
if [[ "${SEED_DEMO:-false}" == "true" ]]; then run "php artisan db:seed --class=DemoSeeder --force --no-interaction"; fi
# First administrator from ADMIN_EMAIL / ADMIN_NAME / ADMIN_PASSWORD (only if that account is missing).
su -s /bin/bash www-data -c "php artisan jobmatch:ensure-admin" || true
run "php artisan storage:link --force" >/dev/null 2>&1 || true
run "php artisan config:cache && php artisan route:cache && php artisan view:cache"

exec "$@"
