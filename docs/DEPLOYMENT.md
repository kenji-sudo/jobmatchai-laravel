# Deploying JobMatchAI (Laravel)

Requirements:
- PHP 8.3 or newer, with the extensions `sodium` (needed for the C#-compatible password hashes), `zip`, `mbstring`, `fileinfo`, `openssl`, `curl`, and `pdo_pgsql` or `pdo_sqlite`.
- Composer 2.
- PostgreSQL 16 for production. SQLite is for local work and small private demos.

The application does not need the original .NET backend, Node.js at runtime, or any hard-coded localhost service.

Secrets go **only** in the host's environment settings or in a local `.env` that is never committed:
- `APP_KEY`
- `DB_PASSWORD` / `DB_URL`
- `MAIL_PASSWORD`
- `GEMINI_API_KEY`
- `ADMIN_PASSWORD`

`.env` is git-ignored, and `.dockerignore` keeps it out of images.

## Settings

| Variable | Required | Notes |
|---|---|---|
| `APP_KEY` | yes | `php artisan key:generate --show`. The Docker image generates one and keeps it in `DATA_DIR` when it is not set. Changing it makes uploaded private files unreadable. |
| `APP_URL` | yes | The public https address. Used in password-reset links. |
| `APP_ENV` / `APP_DEBUG` | yes | `production` / `false` |
| `DB_CONNECTION` + `DB_URL` (or `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) | yes | `pgsql` for production. Add `?sslmode=require` for managed databases. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | yes, for real users | Registration codes and password resets are e-mailed. Outside local/testing, the `log` mailer is refused unless `JOBMATCH_ALLOW_LOG_MAIL=true` (private demos only). |
| `GEMINI_API_KEY`, `GEMINI_MODEL` | optional | Jay-Jay and the staff screening checklist. Without a key, both show "setup needed"; nothing is faked. |
| `JOBMATCH_EXTERNAL_JOBS` | optional | Remotive remote listings (default on) |
| `JOBMATCH_SAMPLE_DATA_PAGE` | optional | Staff page that **removes** C# sample records. Default off. |
| `JOBMATCH_DEMO_BANNER` | optional | Defense-preview banner. Keep off for real users. |
| `RUN_MIGRATIONS` | Docker only | Default `true` for SQLite and `false` for PostgreSQL (see `DATA-MIGRATION.md`) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `ADMIN_FIRST_NAME`, `ADMIN_LAST_NAME` | Docker only, once | Creates the first Admin when that e-mail has no account. It never changes an existing account. Remove `ADMIN_PASSWORD` after the first start. |

Staff accounts are never created by registration. On a server with a console, use this instead of `ADMIN_*` (the password is prompted for, not typed on the command line):

```bash
php artisan jobmatch:create-staff officer@school.edu First Last --role=PlacementOfficer
```

## Option A: Docker (any host)

```bash
docker build -t jobmatchai-laravel .
```

```bash
docker run -d --name jobmatchai -p 8080:8080 -v jobmatch-data:/var/data --env-file production.env jobmatchai-laravel
```

`production.env` holds the settings above and stays on the server. Uploaded files and logs live in the `/var/data` volume. Health check: `GET /up`.

With PostgreSQL, run the migrations once, deliberately, after the backup in `DATA-MIGRATION.md`:

```bash
docker exec -it jobmatchai php artisan migrate --force
```

Alternatively, start once with `RUN_MIGRATIONS=true`.

## Option B: Render (current live demo)

`render.yaml` is a Blueprint for the free web service. The current demo runs from the `main` branch at https://jobmatchai-laravel.onrender.com.

- The free plan has **no persistent disk**: with SQLite, every redeploy or restart starts with an empty database and no uploads. That is acceptable for a demo, not for real users.
- For real users, attach PostgreSQL by setting `DB_CONNECTION=pgsql` and `DB_URL` to the database's *internal* URL. Free Render PostgreSQL databases expire after 30 days, so use a paid or school-managed database.
- Set `APP_URL`, `MAIL_*`, `GEMINI_API_KEY` and, once, `ADMIN_EMAIL`/`ADMIN_PASSWORD` in the service's Environment tab.
- Earlier builds used `SEED_DEMO`. This version ignores it and never creates demo accounts.

## Option C: Windows with Laragon (local or a school PC)

1. In Laragon, choose PHP 8.3 or newer (Menu → PHP → Version). Enable `sodium`, `zip`, `fileinfo` and, for PostgreSQL, `pdo_pgsql` (Menu → PHP → Extensions).
2. Open a terminal in the project folder and run:
   ```powershell
   powershell -ExecutionPolicy Bypass -File tools\setup-windows.ps1
   ```
   Use `-Database pgsql` for PostgreSQL. The script:
   - checks PHP and its extensions;
   - runs `composer install`;
   - creates `.env` only if it is missing;
   - creates `database\database.sqlite` for SQLite;
   - runs the migrations (PostgreSQL asks you to type `MIGRATE` first);
   - prints the next steps.

   It never creates demo accounts.
3. Run `php artisan jobmatch:create-staff you@school.edu First Last --role=Admin`.
4. Start the site with `php artisan serve` (http://127.0.0.1:8000), or point a Laragon virtual host at `public\`.

**Launcher (easiest).** Double-click `Start-JobMatchAI.bat` in the project folder. Each time it:
- uses Laragon's PHP 8.3 even if another PHP (for example XAMPP) is first on PATH, and offers to enable missing extensions in php.ini (a backup is kept);
- creates `.env`, the app key and the SQLite file when missing, and applies database updates (PostgreSQL only after you type `MIGRATE`);
- logs in to the mail server without sending anything, and checks the Gemini key without a chat request; when either is missing or rejected it offers to set it up (Gmail App Password and Gemini key are typed into hidden prompts and written only to `.env`; the previous file is kept as `.env.backup`);
- offers to create the Admin and Placement Officer accounts when none is active;
- starts the site on port 8000 (or the next free port), opens the browser, and reuses a copy that is already running.

`Setup-JobMatchAI.bat` opens a menu to change the Gmail sender or Gemini key, list or create staff accounts, reset a staff password (`jobmatch:reset-staff-password`), show the last code in test mode, or run the full check (`jobmatch:doctor`).

## Option D: Plain Linux server (Nginx or Apache + PHP-FPM)

```bash
composer install --no-dev --optimize-autoloader
```

```bash
cp .env.example .env
```

Fill in `.env`, then:

```bash
php artisan key:generate
```

```bash
php artisan migrate --force
```

```bash
php artisan storage:link
```

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Point the web root at `public/`. `storage/` and `bootstrap/cache/` must be writable by the web user. Serve over HTTPS.

## After deploying

- `php artisan jobmatch:migration-check` (read-only) shows record counts and the number of active administrators.
- Sign in as the administrator and open the staff pages.
- Register a test address of your own to confirm that the code e-mail arrives.
- If `GEMINI_API_KEY` is set, send Jay-Jay one message to confirm the key works.
- Delete the test account afterwards.
