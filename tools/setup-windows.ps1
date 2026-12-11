<#
  JobMatchAI (Laravel) - local setup on Windows with Laragon (or any PHP 8.3+ and Composer on PATH).

  Run from the project folder in PowerShell:
      powershell -ExecutionPolicy Bypass -File tools\setup-windows.ps1
  Options:
      -Database sqlite     (default) a local file, database\database.sqlite
      -Database pgsql      PostgreSQL; fill DB_* in .env first (Laragon: Menu > PostgreSQL)
      -SkipMigrate         do not run migrations (e.g. before restoring a C# backup)

  The script never creates demo accounts and never overwrites an existing .env or database.
  Create the first staff account yourself afterwards (the password is asked for, not typed on the command line):
      php artisan jobmatch:create-staff you@school.edu First Last --role=Admin
#>
param(
    [ValidateSet('sqlite', 'pgsql')] [string] $Database = 'sqlite',
    [switch] $SkipMigrate
)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

function Step($text) { Write-Host "`n== $text" -ForegroundColor Cyan }
function Fail($text) { Write-Host $text -ForegroundColor Red; exit 1 }

Step 'Checking PHP and Composer'
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Fail 'php was not found. In Laragon: Menu > PHP > Version > 8.3 (or newer), then Menu > Tools > Path > Add Laragon to Path, and open a new terminal.'
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { Fail 'composer was not found. Laragon includes it; add Laragon to Path (see above).' }
$phpVersion = (& php -r 'echo PHP_VERSION;')
if ([version]($phpVersion -replace '[^0-9.].*$', '') -lt [version]'8.3') { Fail "PHP $phpVersion found; JobMatchAI needs PHP 8.3 or newer." }
Write-Host "PHP $phpVersion"

$needed = @('sodium', 'zip', 'mbstring', 'fileinfo', 'openssl', 'curl', 'pdo_sqlite')
if ($Database -eq 'pgsql') { $needed += 'pdo_pgsql' }
$loaded = (& php -m) | ForEach-Object { $_.Trim().ToLower() }
$missing = $needed | Where-Object { $loaded -notcontains $_ }
if ($missing) {
    Fail ("Missing PHP extensions: " + ($missing -join ', ') + ". In Laragon: Menu > PHP > Extensions, tick them, then restart Laragon.`n" +
          "sodium is required: it verifies the Argon2id passwords of accounts migrated from the C# system.")
}

Step 'Installing PHP packages (composer install)'
& composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { Fail 'composer install failed.' }

Step 'Environment file'
if (Test-Path .env) {
    Write-Host '.env already exists; it was left unchanged.'
} else {
    Copy-Item .env.example .env
    if ($Database -eq 'pgsql') {
        (Get-Content .env) -replace '^DB_CONNECTION=sqlite$', 'DB_CONNECTION=pgsql' -replace '^# (DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=)', '$1' | Set-Content .env
        Write-Host 'Created .env for PostgreSQL. Fill DB_DATABASE, DB_USERNAME and DB_PASSWORD, then run this script again.' -ForegroundColor Yellow
        & php artisan key:generate --no-interaction
        exit 0
    }
    Write-Host 'Created .env from .env.example.'
}
if (-not ((Get-Content .env) -match '^APP_KEY=base64:')) { & php artisan key:generate --no-interaction }

if ($Database -eq 'sqlite') {
    if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null; Write-Host 'Created database\database.sqlite.' }
}

if (-not $SkipMigrate) {
    Step 'Database tables (php artisan migrate)'
    if ($Database -eq 'pgsql') {
        Write-Host 'The migrations only create missing tables; they never drop or change C# tables.'
        Write-Host 'If this database holds real data, back it up first (docs\DATA-MIGRATION.md).' -ForegroundColor Yellow
        $answer = Read-Host 'Type MIGRATE to continue'
        if ($answer -ne 'MIGRATE') { Write-Host 'Skipped.'; exit 0 }
    }
    & php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) { Fail 'Migration failed. Nothing was dropped; check the DB_* settings in .env.' }
    & php artisan jobmatch:migration-check
}

& php artisan storage:link 2>$null | Out-Null

Step 'Done'
Write-Host 'Start the site:   php artisan serve      then open http://127.0.0.1:8000'
Write-Host '(Laragon users can instead point a virtual host at the public\ folder.)'
Write-Host 'First staff account:   php artisan jobmatch:create-staff you@school.edu First Last --role=Admin'
Write-Host 'Jay-Jay assistant: put GEMINI_API_KEY in .env (server only; never commit it).'
