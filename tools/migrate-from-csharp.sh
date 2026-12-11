#!/usr/bin/env bash
# JobMatchAI: move an existing C# (ASP.NET Core / EF Core, PostgreSQL) database to the Laravel application.
# Full procedure and rationale: docs/DATA-MIGRATION.md.
#
# Connection settings come from the standard PostgreSQL variables, never from the command line:
#   PGHOST, PGPORT, PGUSER, PGPASSWORD (or ~/.pgpass), PGSSLMODE
# Backups go to ./backups in the project folder unless BACKUP_DIR is set (it is git-ignored).
#
#   tools/migrate-from-csharp.sh backup   <database>                 custom-format dump + SHA-256 in ./backups
#   tools/migrate-from-csharp.sh rehearse <backup.dump> <scratch_db>  restore into a NEW database, migrate it, check it
#   tools/migrate-from-csharp.sh apply    <database>                 fresh backup, then migrate the real database
#   tools/migrate-from-csharp.sh rollback <backup.dump> <database>   put the database back exactly as in the backup
#
# The Laravel migrations only create tables that do not exist (sessions, cache, jobs, registration codes,
# privacy acknowledgements, assistant history). They never drop, rename or alter a C# table or column.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/backups}"
die() { echo "ERROR: $*" >&2; exit 1; }
need() { command -v "$1" >/dev/null 2>&1 || die "$1 not found (install the PostgreSQL client tools, same major version as the server)."; }
confirm() {
  local word="$1"; shift
  echo "$*"
  read -r -p "Type $word to continue: " answer
  [[ "$answer" == "$word" ]] || die "Cancelled; nothing was changed."
}
artisan() { DB_CONNECTION=pgsql DB_URL= DB_HOST="${PGHOST:-127.0.0.1}" DB_PORT="${PGPORT:-5432}" \
  DB_USERNAME="${PGUSER:-postgres}" DB_PASSWORD="${PGPASSWORD:-}" DB_DATABASE="$1" php "$APP_DIR/artisan" "${@:2}"; }
schema() { pg_dump --schema-only --no-owner --no-privileges "$1" | grep -vE '^\\(un)?restrict ' ; }
c_sharp_schema() {
  # Schema of the tables that existed before Laravel's migrations (the C# tables).
  local db="$1"; shift
  local args=()
  for t in $(psql -d "$db" -Atc "select tablename from pg_tables where schemaname='public' order by 1"); do
    case " $* " in *" $t "*) ;; *) continue ;; esac
    args+=(-t "public.\"$t\"")
  done
  pg_dump --schema-only --no-owner --no-privileges "${args[@]}" "$db" | grep -vE '^\\(un)?restrict '
}

verify_checksum() {
  local dump="$1"
  if [[ ! -f "$dump.sha256" ]]; then
    [[ "${ALLOW_UNVERIFIED_BACKUP:-}" == "1" ]] || die "No $dump.sha256 next to the backup. Use a backup made by this tool, or set ALLOW_UNVERIFIED_BACKUP=1 for one you have checked yourself."
    echo "Warning: checksum not verified (ALLOW_UNVERIFIED_BACKUP=1)."
  else
    (cd "$(dirname "$dump")" && sha256sum -c --quiet "$(basename "$dump").sha256") || die "Checksum mismatch: $dump"
  fi
  pg_restore --list "$dump" >/dev/null 2>&1 || die "Not a readable pg_dump custom-format backup: $dump"
}

backup() {
  local db="$1" ts file
  need pg_dump
  mkdir -p "$BACKUP_DIR"
  ts="$(date -u +%Y%m%dT%H%M%SZ)"
  file="$BACKUP_DIR/${db}-${ts}.dump"
  # Written under a temporary name and renamed only once it reads back, so a failed dump never looks like a backup.
  pg_dump --format=custom --no-owner --file="$file.partial" "$db" || { rm -f -- "$file.partial"; die "pg_dump failed; no backup was written."; }
  pg_restore --list "$file.partial" >/dev/null || { rm -f -- "$file.partial"; die "The backup could not be read back; nothing was kept."; }
  mv "$file.partial" "$file"
  (cd "$BACKUP_DIR" && sha256sum "$(basename "$file")" > "$(basename "$file").sha256")
  chmod 600 "$file" "$file.sha256"
  echo "Backup written: $file"
  echo "Checksum:       $(cut -d' ' -f1 "$file.sha256")"
  echo "Keep this file off the web server and out of Git (it contains personal data and password hashes)."
  LAST_BACKUP="$file"
}

rehearse() {
  local dump="$1" scratch="$2" before after tables
  need pg_restore; need psql; need createdb
  [[ -f "$dump" ]] || die "Backup not found: $dump"
  verify_checksum "$dump"
  if psql -d postgres -Atc "select 1 from pg_database where datname='$scratch'" | grep -q 1; then
    die "Database $scratch already exists. The rehearsal needs a NEW database so nothing real is touched."
  fi
  createdb "$scratch"
  pg_restore --no-owner --exit-on-error --dbname="$scratch" "$dump"
  echo "== Before migrating ($scratch)"
  artisan "$scratch" jobmatch:migration-check || true
  tables="$(psql -d "$scratch" -Atc "select tablename from pg_tables where schemaname='public'" | tr '\n' ' ')"
  before="$(mktemp)"; after="$(mktemp)"
  c_sharp_schema "$scratch" $tables > "$before"
  local rows_before; rows_before="$(row_counts "$scratch" $tables)"
  artisan "$scratch" migrate --force --no-interaction
  c_sharp_schema "$scratch" $tables > "$after"
  echo "== After migrating ($scratch)"
  artisan "$scratch" jobmatch:migration-check
  if diff -u "$before" "$after"; then echo "C# tables: schema unchanged."; else die "The migration changed a C# table (diff above). Do not apply; report this."; fi
  if [[ "$rows_before" == "$(row_counts "$scratch" $tables)" ]]; then echo "C# tables: row counts unchanged."; else die "Row counts changed in C# tables."; fi
  echo "New tables: $(psql -d "$scratch" -Atc "select string_agg(tablename, ', ' order by tablename) from pg_tables where schemaname='public' and tablename not in ($(printf "'%s'," $tables | sed 's/,$//'))")"
  echo "Rehearsal passed. Point a test copy of the app at $scratch and sign in with a known account before applying."
}

row_counts() {
  local db="$1"; shift
  for t in "$@"; do printf '%s=%s ' "$t" "$(psql -d "$db" -Atc "select count(*) from public.\"$t\"")"; done
}

apply() {
  local db="$1"
  confirm APPLY "This migrates the database '$db' on ${PGHOST:-localhost}. A fresh backup is taken first.
Have you run 'rehearse' on a copy and signed in to the test copy successfully?"
  backup "$db"
  artisan "$db" migrate --force --no-interaction
  artisan "$db" jobmatch:migration-check
  echo "Applied. If anything is wrong:  tools/migrate-from-csharp.sh rollback $LAST_BACKUP $db"
}

rollback() {
  local dump="$1" db="$2"
  need pg_restore
  [[ -f "$dump" ]] || die "Backup not found: $dump"
  verify_checksum "$dump"
  confirm ROLLBACK "This replaces EVERYTHING in '$db' on ${PGHOST:-localhost} with the contents of $dump.
Records created after that backup will be lost. Stop the web application first."
  # Drop and recreate the public schema, then restore: leaves no Laravel-only table behind.
  psql -v ON_ERROR_STOP=1 -d "$db" -c 'DROP SCHEMA public CASCADE; CREATE SCHEMA public;'
  pg_restore --no-owner --exit-on-error --dbname="$db" "$dump"
  echo "Restored $db from $dump."
}

case "${1:-}" in
  backup)   [[ $# -eq 2 ]] || die "usage: $0 backup <database>"; backup "$2" ;;
  rehearse) [[ $# -eq 3 ]] || die "usage: $0 rehearse <backup.dump> <new_scratch_database>"; rehearse "$2" "$3" ;;
  apply)    [[ $# -eq 2 ]] || die "usage: $0 apply <database>"; apply "$2" ;;
  rollback) [[ $# -eq 3 ]] || die "usage: $0 rollback <backup.dump> <database>"; rollback "$2" "$3" ;;
  *) sed -n '2,15p' "$0"; exit 1 ;;
esac
