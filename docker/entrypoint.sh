#!/usr/bin/env bash
# Prepares persistent storage, caches config and (optionally) runs migrations, then starts Apache.
# It never seeds demo accounts. See docs/DEPLOYMENT.md and docs/DATA-MIGRATION.md.
set -euo pipefail
cd /var/www/html

# Uploaded files and logs live under DATA_DIR (a Docker volume or a host disk) so they survive restarts.
mkdir -p "$DATA_DIR"/storage/app/private "$DATA_DIR"/storage/app/public "$DATA_DIR"/storage/framework/{cache/data,sessions,views} "$DATA_DIR"/storage/logs
# APP_KEY: use the configured one, else a key kept in DATA_DIR (generated once).
if [[ -z "${APP_KEY:-}" ]]; then
  [[ -s "$DATA_DIR/.app_key" ]] || (umask 077; echo "base64:$(head -c 32 /dev/urandom | base64)" > "$DATA_DIR/.app_key")
  export APP_KEY="$(cat "$DATA_DIR/.app_key")"
fi
if [[ "${DB_CONNECTION:-sqlite}" == "sqlite" ]]; then
  export DB_DATABASE="${DB_DATABASE:-$DATA_DIR/database.sqlite}"
  [[ -f "$DB_DATABASE" ]] || touch "$DB_DATABASE"
  # A new SQLite file is only this app's own data, so migrating it on start is safe.
  RUN_MIGRATIONS="${RUN_MIGRATIONS:-true}"
else
  # PostgreSQL may hold the migrated C# production data: migrate only when the operator says so,
  # after the backup and the rehearsal in docs/DATA-MIGRATION.md.
  RUN_MIGRATIONS="${RUN_MIGRATIONS:-false}"
fi
if [[ ! -L storage ]]; then rm -rf storage; ln -s "$DATA_DIR/storage" storage; fi
chown -R www-data:www-data "$DATA_DIR" bootstrap/cache

run() { su -s /bin/bash www-data -c "$*"; }
if [[ "$RUN_MIGRATIONS" == "true" ]]; then
  # The migrations only create missing tables; they never drop or alter existing C# tables.
  run "php artisan migrate --force --no-interaction"
fi
# First administrator from ADMIN_EMAIL / ADMIN_PASSWORD, only if that account does not exist.
run "php artisan jobmatch:ensure-admin" || true
run "php artisan storage:link --force" >/dev/null 2>&1 || true
run "php artisan config:cache && php artisan route:cache && php artisan view:cache"

exec "$@"
