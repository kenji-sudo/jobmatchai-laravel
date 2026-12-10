# Deploy the Laravel system to Azure App Service

The Laravel version runs as a container on **Azure App Service (Linux)**. The image is built inside Azure by
**Azure Container Registry** (`az acr build`), so you don't need Docker on your laptop.

- PHP 8.3 + Apache, port 8080 (`Dockerfile`, `docker/`)
- SQLite database and uploaded resumes live in `/home/jobmatch`, App Service's persistent storage, which survives restarts and redeploys
- On every start the container runs migrations, seeds the skills ontology (idempotent), caches config/routes/views,
  and creates the first Career Center admin from `ADMIN_*` settings (only if that account is missing)

> **Cost.** App Service plan **B1** is about USD 13 a month, plus Container Registry Basic at about USD 5 a month.
> Keep it on **one instance**: SQLite must not be shared by several instances.

## 1. Deploy (about 10 minutes)

In **Azure Cloud Shell** (Bash), upload `jobmatchai-laravel.zip`, then run:

```bash
unzip -q jobmatchai-laravel.zip -d jobmatchai-laravel && cd jobmatchai-laravel
bash deploy/azure/deploy-appservice.sh
```

It prints the address, e.g. `https://jobmatch-laravel-wcc1234.azurewebsites.net`. The resource names are saved in
`deploy/azure/.deploy-state`, so running the same command again deploys a new version to the same app.

## 2. Settings (portal: App Service → *Settings → Environment variables*)

The script already set `APP_KEY`, `APP_URL`, `WEBSITES_PORT=8080`, `WEBSITES_ENABLE_APP_SERVICE_STORAGE=true` and `DATA_DIR=/home/jobmatch`.
**Do not change `APP_KEY` later**: it encrypts sessions.

## 3. Email (required for registration verification)

```bash
source deploy/azure/.deploy-state
az webapp config appsettings set -g $RG -n $APP -o none --settings \
  MAIL_MAILER=smtp MAIL_HOST=smtp.gmail.com MAIL_PORT=587 MAIL_SCHEME=null \
  MAIL_USERNAME=you@gmail.com MAIL_PASSWORD='your-16-letter-app-password' \
  MAIL_FROM_ADDRESS=you@gmail.com MAIL_FROM_NAME="WCC JobMatch"
```

## 4. First Career Center (admin) account

```bash
az webapp config appsettings set -g $RG -n $APP -o none --settings \
  ADMIN_EMAIL=careercenter@wcc.edu.ph ADMIN_NAME="Career Center" ADMIN_PASSWORD='AtLeast12CharsWith1Number'
az webapp restart -g $RG -n $APP
# after you have signed in once, remove the password setting:
az webapp config appsettings delete -g $RG -n $APP --setting-names ADMIN_PASSWORD
```

The admin signs in at `/login` and is taken to the Career Center (`/admin`) to add partner companies and encode vacancies.

## 5. Optional AI services

| Setting | Default | Use |
|---|---|---|
| `PII_DRIVER` | `regex` | `presidio` with `PRESIDIO_ANALYZER_URL` / `PRESIDIO_ANONYMIZER_URL` if you host Presidio |
| `EMBEDDING_DRIVER` | `local` | `http` with `EMBEDDING_URL` for an all-MiniLM-L6-v2 service |

## Logs, backup, restart

```bash
az webapp log config -g $RG -n $APP --docker-container-logging filesystem
az webapp log tail -g $RG -n $APP
az webapp restart -g $RG -n $APP
```

Back up the database by downloading `/home/jobmatch/database.sqlite` with the portal's *Advanced Tools (Kudu) → Debug console*, or turn on App Service *Backups* (Standard tier and above).

## Alternative: Laravel Cloud

If you prefer Laravel's own hosting (cloud.laravel.com): push this folder to a GitHub repository, create an application from it, and add a database
(or keep SQLite with a persistent volume). Set the same `MAIL_*` and `ADMIN_*` variables. Use
`php artisan migrate --force && php artisan db:seed --force && php artisan jobmatch:ensure-admin` as the deploy command.

## What was tested

The container started in a sandbox with the same entrypoint and configuration, and these all worked:
migrations, skills seeding, admin bootstrap and sign-in, HTTPS URLs behind a proxy, and data kept across restarts.
`php artisan test`: 23 tests, 207 assertions. One step could not be built in the sandbox: installing the `zip` PHP extension, because Debian mirrors are blocked there.
That step runs normally on Azure. The Azure resources were not created from the sandbox, because Azure's management endpoints are not reachable there.

---

# Quick free alternative: Render (no credit card)

1. Put this folder in a GitHub repository (GitHub Desktop: *File → Add local repository*, then *Publish repository*).
2. On render.com: **New → Blueprint**, then pick the repository. `render.yaml` sets everything up (Docker, free plan, Singapore).
3. After the first deploy, set `APP_URL` to the `https://<name>.onrender.com` address and redeploy.

The free plan has no persistent disk: data resets on every restart or redeploy, and the site sleeps after 15 idle minutes.
With `SEED_DEMO=true` the demo accounts come back on every start (`admin@`, `employer@`, `seeker@jobmatch.test`, password `Password123`).
**Turn `SEED_DEMO` off (`false`) after the defense**: anyone who knows that password can sign in.
