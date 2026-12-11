<#
  JobMatchAI launcher for Windows (Laragon). Started by Start-JobMatchAI.bat / Setup-JobMatchAI.bat.

  Every start it checks PHP 8.3 and its extensions, the Composer packages, .env, the database,
  e-mail (logs in to the mail server, sends nothing), the Gemini key (no chat request) and the
  Admin / Placement Officer accounts. When something is missing it asks, fixes it, then starts
  the site and opens the browser.

  -Setup  shows a menu to change the e-mail sender, the Gemini key and the staff accounts.

  Secrets are typed into hidden prompts and written only to this computer's .env file.
  A copy of the previous .env is kept as .env.backup.
#>
param(
    [switch]$Setup,
    [switch]$NoServe,
    [int]$Port = 8000,
    [string]$AppDir = ''
)

$ErrorActionPreference = 'Stop'
if (-not $AppDir) { $AppDir = Split-Path -Parent $PSScriptRoot }
Set-Location -LiteralPath $AppDir
$EnvFile = Join-Path $AppDir '.env'
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$script:EnvBackedUp = $false

function Say([string]$Text, [string]$Color = 'Gray') { Write-Host $Text -ForegroundColor $Color }
function Ok([string]$Text) { Say "  [OK]   $Text" 'Green' }
function Warn([string]$Text) { Say "  [!!]   $Text" 'Yellow' }
function Bad([string]$Text) { Say "  [X]    $Text" 'Red' }
function Section([string]$Text) { Say ''; Say "== $Text" 'Cyan' }

function Ask-YesNo([string]$Question) {
    $a = Read-Host "$Question [Y/N]"
    return ($a -match '^\s*(y|yes|o|oo)\s*$')
}

function Read-Secret([string]$Prompt) {
    # Hidden prompt in a normal console; plain read when input is piped (no console to hide it in).
    if ([Console]::IsInputRedirected) { return [Console]::ReadLine() }
    $s = Read-Host $Prompt -AsSecureString
    $b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
}

function Stop-Launcher([string]$Message) {
    Bad $Message
    Say ''
    Read-Host 'Pindutin ang Enter para isara' | Out-Null
    exit 1
}

function Invoke-Php {
    # Runs php with the given arguments; returns the output lines. $LASTEXITCODE is set.
    # 'Continue' here: in Windows PowerShell 5.1, stderr from a program would otherwise stop the script.
    $ErrorActionPreference = 'Continue'
    $out = & php @args 2>&1 | ForEach-Object { "$_" }
    return $out
}

function Invoke-Artisan {
    $ErrorActionPreference = 'Continue'
    $out = & php artisan @args 2>&1 | ForEach-Object { "$_" }
    return $out
}

function Get-EnvValue([string]$Key) {
    if (-not (Test-Path -LiteralPath $EnvFile)) { return $null }
    foreach ($line in [IO.File]::ReadAllLines($EnvFile)) {
        if ($line -match "^\s*$([regex]::Escape($Key))\s*=(.*)$") {
            return $Matches[1].Trim().Trim('"')
        }
    }
    return $null
}

function Set-EnvValues([System.Collections.Specialized.OrderedDictionary]$Values) {
    if (-not $script:EnvBackedUp) {
        Copy-Item -LiteralPath $EnvFile -Destination (Join-Path $AppDir '.env.backup') -Force
        $script:EnvBackedUp = $true
    }
    $lines = New-Object System.Collections.Generic.List[string]
    foreach ($l in [IO.File]::ReadAllLines($EnvFile)) { $lines.Add($l) }
    foreach ($key in $Values.Keys) {
        $newLine = "$key=$($Values[$key])"
        $pattern = "^\s*$([regex]::Escape($key))\s*="
        $first = -1
        for ($i = $lines.Count - 1; $i -ge 0; $i--) {
            if ($lines[$i] -match $pattern) { $first = $i; $lines.RemoveAt($i) }
        }
        if ($first -ge 0) { $lines.Insert($first, $newLine) } else { $lines.Add($newLine) }
    }
    [IO.File]::WriteAllLines($EnvFile, $lines.ToArray(), $Utf8NoBom)
    Invoke-Artisan config:clear | Out-Null
}

function Quote([string]$Value) { return '"' + ($Value -replace '"', '') + '"' }

# ---------------------------------------------------------------- PHP
function Use-LaragonPhp {
    $sep = [IO.Path]::PathSeparator
    if ($env:JOBMATCH_PHP_DIR) { $env:Path = $env:JOBMATCH_PHP_DIR + $sep + $env:Path; return }
    $root = 'C:\laragon\bin\php'
    if (-not (Test-Path -LiteralPath $root)) { return }
    $dirs = @(Get-ChildItem -LiteralPath $root -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -like 'php-8.3*' } | Sort-Object Name -Descending)
    if ($dirs.Count -gt 0) { $env:Path = $dirs[0].FullName + $sep + $env:Path }
}

function Test-Php {
    Section 'PHP'
    Use-LaragonPhp
    if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
        Stop-Launcher 'Walang PHP. I-install ang Laragon na may PHP 8.3 (C:\laragon\bin\php\php-8.3...).'
    }
    $ver = (Invoke-Php -r 'echo PHP_VERSION;' | Select-Object -Last 1)
    $clean = ($ver -replace '[^0-9.].*$', '')
    if ([version]$clean -lt [version]'8.3.0') {
        Stop-Launcher "PHP $ver ang nahanap; kailangan ang 8.3 o mas bago. Ilagay ang PHP 8.3 sa C:\laragon\bin\php."
    }
    Ok "PHP $ver"

    $need = @('sodium', 'zip', 'mbstring', 'fileinfo', 'openssl', 'curl', 'pdo_sqlite')
    if ((Get-EnvValue 'DB_CONNECTION') -eq 'pgsql') { $need += 'pdo_pgsql' }
    $have = @(Invoke-Php -m | ForEach-Object { $_.Trim().ToLower() })
    $missing = @($need | Where-Object { $have -notcontains $_ })
    if ($missing.Count -eq 0) { Ok 'Kumpleto ang PHP extensions'; return }

    Warn ('Kulang na PHP extensions: ' + ($missing -join ', '))
    $ini = (Invoke-Php -r 'echo php_ini_loaded_file();' | Select-Object -Last 1)
    if (-not $ini -or -not (Test-Path -LiteralPath $ini)) {
        Stop-Launcher 'Walang php.ini na naka-load. Sa Laragon: Menu > PHP > php.ini, saka i-enable ang mga extension na nasa itaas.'
    }
    if (-not (Ask-YesNo "I-enable ko ba sila sa $ini ?")) { Stop-Launcher 'Kailangan ang mga extension na iyan para gumana ang JobMatchAI.' }
    Copy-Item -LiteralPath $ini -Destination "$ini.jobmatch-backup" -Force
    $text = [IO.File]::ReadAllText($ini)
    foreach ($ext in $missing) {
        $rx = "(?m)^\s*;\s*extension\s*=\s*(php_)?$ext(\.dll)?\s*$"
        if ($text -match $rx) { $text = [regex]::Replace($text, $rx, "extension=$ext") }
        else { $text = $text.TrimEnd() + "`r`nextension=$ext`r`n" }
    }
    [IO.File]::WriteAllText($ini, $text, $Utf8NoBom)
    $have = @(Invoke-Php -m | ForEach-Object { $_.Trim().ToLower() })
    $still = @($need | Where-Object { $have -notcontains $_ })
    if ($still.Count -gt 0) {
        Stop-Launcher ('Hindi pa rin ma-load: ' + ($still -join ', ') + ". Tingnan ang extension_dir sa $ini (backup: $ini.jobmatch-backup).")
    }
    Ok 'Na-enable ang mga extension'
}

# ---------------------------------------------------------------- packages, .env, database
function Test-Project {
    Section 'Project files'
    if (-not (Test-Path -LiteralPath (Join-Path $AppDir 'artisan'))) { Stop-Launcher "Walang artisan sa $AppDir. Ilagay ang launcher sa JobMatchAI-Laravel folder." }

    if (-not (Test-Path -LiteralPath ([IO.Path]::Combine($AppDir, 'vendor', 'autoload.php')))) {
        Warn 'Wala pang vendor (Composer packages). Ini-install...'
        $phar = 'C:\laragon\bin\composer\composer.phar'
        if (Get-Command composer -ErrorAction SilentlyContinue) { & composer install --no-interaction }
        elseif (Test-Path -LiteralPath $phar) { & php $phar install --no-interaction }
        else { Stop-Launcher 'Walang Composer. I-install ang Composer (o gamitin ang Laragon Terminal), saka buksan ulit.' }
        if ($LASTEXITCODE -ne 0) { Stop-Launcher 'Pumalya ang composer install. Tingnan ang error sa itaas at ang internet connection.' }
    }
    Ok 'Composer packages'

    if (-not (Test-Path -LiteralPath $EnvFile)) {
        Copy-Item -LiteralPath (Join-Path $AppDir '.env.example') -Destination $EnvFile
        Ok 'Ginawa ang .env mula sa .env.example'
    }
    if (-not (Get-EnvValue 'APP_KEY')) { Invoke-Artisan key:generate --force | Out-Null; Ok 'Ginawa ang APP_KEY' }

    $conn = Get-EnvValue 'DB_CONNECTION'
    if (-not $conn -or $conn -eq 'sqlite') {
        $db = Get-EnvValue 'DB_DATABASE'
        if (-not $db) { $db = [IO.Path]::Combine($AppDir, 'database', 'database.sqlite') }
        if (-not [IO.Path]::IsPathRooted($db)) { $db = Join-Path $AppDir $db }
        if (-not (Test-Path -LiteralPath $db)) { New-Item -ItemType File -Path $db -Force | Out-Null; Ok "Ginawa ang database file $db" }
    }
}

function Get-Doctor {
    $lines = Invoke-Artisan jobmatch:doctor --json
    $json = $lines | Where-Object { $_ -like '{"checks"*' } | Select-Object -Last 1
    if (-not $json) { Stop-Launcher ("Hindi mabasa ang system check:`n" + ($lines -join "`n")) }
    $map = @{}
    foreach ($c in ($json | ConvertFrom-Json).checks) { $map[$c.id] = $c }
    return $map
}

function Test-Database($doc) {
    Section 'Database'
    if (-not $doc['database'].ok) { Stop-Launcher $doc['database'].message }
    Ok $doc['database'].message
    if ($doc['migrations'].ok) { Ok $doc['migrations'].message }
    else {
        Warn $doc['migrations'].message
        $conn = Get-EnvValue 'DB_CONNECTION'
        if ($conn -and $conn -ne 'sqlite') {
            Say '  PostgreSQL ito. Mag-backup muna (tools/migrate-from-csharp.sh backup) bago mag-update.' 'Yellow'
            $a = Read-Host '  I-type ang MIGRATE para ituloy, o Enter para laktawan'
            if ($a -ne 'MIGRATE') { Warn 'Nilaktawan ang database update.'; return }
        }
        $out = Invoke-Artisan migrate --force
        if ($LASTEXITCODE -ne 0) { Stop-Launcher ("Pumalya ang database update:`n" + ($out -join "`n")) }
        Ok 'Na-update ang database'
    }
    if (-not $doc['storage'].ok) { Warn $doc['storage'].message }
    if (-not $doc['storage_link'].ok) { Invoke-Artisan storage:link | Out-Null; Ok 'Ginawa ang public/storage link' }
}

# ---------------------------------------------------------------- e-mail
function Set-Mail {
    Say ''
    Say '  Gmail sender setup. Kailangan mo ng Gmail App Password (hindi ang normal na Gmail password):' 'White'
    Say '    1) myaccount.google.com/security  ->  i-on ang 2-Step Verification' 'White'
    Say '    2) myaccount.google.com/apppasswords  ->  App name: JobMatchAI  ->  Create  ->  kopyahin ang 16 letters' 'White'
    if (Ask-YesNo '  Buksan ko ba ang App passwords page sa browser?') {
        try { Start-Process 'https://myaccount.google.com/apppasswords' } catch { }
    }
    while ($true) {
        $current = Get-EnvValue 'MAIL_USERNAME'
        $hint = ''
        if ($current -and $current -ne 'null') { $hint = " (Enter = $current)" }
        $addr = (Read-Host "  Gmail address na magpapadala ng code$hint").Trim()
        if (-not $addr -and $hint) { $addr = $current }
        if ($addr -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$') { Warn 'Hindi valid na email address.'; continue }
        $pw = (Read-Secret '  Gmail App Password (16 letters; hindi lalabas habang nagta-type)') -replace '\s', ''
        if ($pw.Length -lt 8) { Warn 'Masyadong maikli. Kopyahin ang buong 16 letters.'; continue }
        $v = New-Object System.Collections.Specialized.OrderedDictionary
        $v['MAIL_MAILER'] = 'smtp'; $v['MAIL_SCHEME'] = 'smtps'; $v['MAIL_HOST'] = 'smtp.gmail.com'; $v['MAIL_PORT'] = '465'
        $v['MAIL_USERNAME'] = $addr; $v['MAIL_PASSWORD'] = (Quote $pw); $v['MAIL_FROM_ADDRESS'] = $addr; $v['MAIL_FROM_NAME'] = '"JobMatchAI"'
        Set-EnvValues $v
        $pw = $null
        $out = Invoke-Artisan jobmatch:mail-test $addr
        $out | ForEach-Object { Say "    $_" }
        if ($LASTEXITCODE -eq 0) { Ok "Gumagana ang email. May test email sa $addr (tingnan din ang Spam)."; return $true }
        if (-not (Ask-YesNo '  Hindi gumana. Subukan ulit?')) { return $false }
    }
}

function Test-Mail($doc, [bool]$Force) {
    Section 'Email (verification codes)'
    if ($doc['mail'].ok -and -not $Force) {
        $out = Invoke-Artisan jobmatch:mail-test --connect
        if ($LASTEXITCODE -eq 0) { Ok ($doc['mail'].message + ' Login OK.'); return }
        Bad 'Hindi maka-login sa mail server:'
        $out | ForEach-Object { Say "    $_" }
        $net = ($out -join ' ') -match 'Connection could not be established|getaddrinfo|timed out'
        if ($net) { Warn 'Mukhang walang internet o hinaharang ng firewall/antivirus. Ituloy ang pagbukas; subukan ulit mamaya.'; return }
    } elseif (-not $doc['mail'].ok) {
        Warn $doc['mail'].message
    }
    if (Ask-YesNo '  I-setup ang Gmail sender ngayon?') { [void](Set-Mail) }
    else { Warn 'Walang email: gamitin ang  php artisan jobmatch:last-code  para makita ang code (test mode lang).' }
}

# ---------------------------------------------------------------- Gemini
function Set-Gemini {
    Say ''
    Say '  Gemini API key para kay Jay-Jay: aistudio.google.com/apikey  ->  Create API key  ->  kopyahin' 'White'
    if (Ask-YesNo '  Buksan ko ba ang Google AI Studio sa browser?') {
        try { Start-Process 'https://aistudio.google.com/apikey' } catch { }
    }
    while ($true) {
        $key = (Read-Secret '  Gemini API key (hindi lalabas habang nagta-type)').Trim()
        if ($key -notmatch '^[A-Za-z0-9_\-]{20,}$') { Warn 'Mukhang mali ang key (dapat letters/numbers, karaniwang nagsisimula sa AIza).'; if (-not (Ask-YesNo '  Ulitin?')) { return $false }; continue }
        $v = New-Object System.Collections.Specialized.OrderedDictionary
        $v['GEMINI_API_KEY'] = $key
        if (-not (Get-EnvValue 'GEMINI_MODEL')) { $v['GEMINI_MODEL'] = 'gemini-2.5-flash' }
        Set-EnvValues $v
        $key = $null
        $out = Invoke-Artisan jobmatch:gemini-test
        $out | ForEach-Object { Say "    $_" }
        if ($LASTEXITCODE -eq 0) { Ok 'Gumagana si Jay-Jay (Gemini).'; return $true }
        if (-not (Ask-YesNo '  Hindi gumana. Subukan ulit?')) { return $false }
    }
}

function Test-Gemini($doc, [bool]$Force) {
    Section 'Jay-Jay assistant (Gemini)'
    if ($doc['gemini'].ok -and -not $Force) {
        $out = Invoke-Artisan jobmatch:gemini-test --quick
        if ($LASTEXITCODE -eq 0) { Ok ($doc['gemini'].message + ' Key accepted.'); return }
        Bad 'May problema sa Gemini:'
        $out | ForEach-Object { Say "    $_" }
        if (($out -join ' ') -match 'Could not reach|quota') { Warn 'Ituloy ang pagbukas; subukan ulit mamaya.'; return }
    } elseif (-not $doc['gemini'].ok) {
        Warn $doc['gemini'].message
    }
    if (Ask-YesNo '  I-setup ang Gemini key ngayon?') { [void](Set-Gemini) }
    else { Warn 'Walang Gemini: hindi makakasagot si Jay-Jay, pero gagana ang ibang bahagi ng system.' }
}

# ---------------------------------------------------------------- staff accounts
function New-Staff([string]$Role) {
    $email = (Read-Host "  Email ng $Role (hal. admin@jobmatchai.test)").Trim()
    $first = (Read-Host '  First name').Trim()
    $last = (Read-Host '  Last name').Trim()
    if (-not $email -or -not $first -or -not $last) { Warn 'Kulang ang detalye; nilaktawan.'; return }
    & php artisan jobmatch:create-staff $email $first $last "--role=$Role"
}

function Show-Staff {
    $code = 'App\Models\User::whereIn(''role'',[''Admin'',''PlacementOfficer''])->orderBy(''role'')->get([''email'',''role'',''is_active''])->each(fn($u)=>print(''    ''.str_pad($u->role,18).$u->email.($u->is_active?'''':''  (deactivated)'').PHP_EOL));'
    & php artisan tinker --execute=$code
}

function Test-Staff($doc) {
    Section 'Admin at Placement accounts'
    foreach ($pair in @(@('admin', 'Admin'), @('placement', 'PlacementOfficer'))) {
        $c = $doc[$pair[0]]
        if ($c.ok) { Ok $c.message; continue }
        Warn $c.message
        if (Ask-YesNo "  Gumawa ng $($pair[1]) account ngayon?") { New-Staff $pair[1] }
    }
}

function Show-SetupMenu {
    while ($true) {
        Section 'Setup menu'
        Say '  1) Palitan / i-setup ang Gmail sender (verification codes)'
        Say '  2) Palitan / i-setup ang Gemini key (Jay-Jay)'
        Say '  3) Ipakita ang Admin at Placement accounts'
        Say '  4) Gumawa ng Admin o Placement account'
        Say '  5) Palitan ang password ng Admin o Placement'
        Say '  6) Ipakita ang huling verification code (test mode lang)'
        Say '  7) Buong system check'
        Say '  0) Tapos na - buksan ang JobMatchAI'
        switch ((Read-Host '  Piliin').Trim()) {
            '1' { [void](Set-Mail) }
            '2' { [void](Set-Gemini) }
            '3' { Show-Staff }
            '4' { $r = 'Admin'; if ((Read-Host '  A = Admin, P = Placement').Trim() -match '^[pP]') { $r = 'PlacementOfficer' }; New-Staff $r }
            '5' { Show-Staff; $e = (Read-Host '  Email ng account').Trim(); if ($e) { & php artisan jobmatch:reset-staff-password $e } }
            '6' { & php artisan jobmatch:last-code }
            '7' { & php artisan jobmatch:doctor; & php artisan jobmatch:mail-test --connect; & php artisan jobmatch:gemini-test --quick }
            '0' { return }
            default { Warn 'Pumili ng 0 hanggang 7.' }
        }
    }
}

# ---------------------------------------------------------------- server
function Test-JobMatchRunning([int]$P) {
    try {
        $r = Invoke-WebRequest -Uri "http://127.0.0.1:$P/health" -UseBasicParsing -TimeoutSec 3
        return ($r.StatusCode -eq 200 -and $r.Content -match 'JobMatch')
    } catch { return $false }
}

function Test-PortFree([int]$P) {
    $l = $null
    try { $l = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Parse('127.0.0.1'), $P); $l.Start(); return $true }
    catch { return $false }
    finally { if ($l) { $l.Stop() } }
}

function Start-Site {
    Section 'Starting JobMatchAI'
    if (Test-JobMatchRunning $Port) {
        Ok "Bukas na ang JobMatchAI sa http://127.0.0.1:$Port - binubuksan ang browser."
        if (-not $NoServe) { try { Start-Process "http://127.0.0.1:$Port/" } catch { Warn "Buksan ang http://127.0.0.1:$Port/ sa browser." } }
        Start-Sleep -Seconds 2
        exit 0
    }
    $p = $Port
    while (-not (Test-PortFree $p)) {
        Warn "May ibang program sa port $p."
        $p++
        if ($p -gt $Port + 10) { Stop-Launcher 'Walang bakanteng port (8000-8010). Isara ang Laragon Apache/XAMPP, saka ulitin.' }
    }
    Invoke-Artisan config:clear | Out-Null
    $url = "http://127.0.0.1:$p/"
    Say ''
    Say '  ==================================================' 'Green'
    Say "    JobMatchAI: $url" 'Green'
    Say '    Huwag isara ang window na ito habang ginagamit.' 'Green'
    Say '    Isara ang window (o Ctrl+C) para i-stop.' 'Green'
    Say '  ==================================================' 'Green'
    Say ''
    if ($NoServe) { return }
    $server = Start-Process -FilePath 'php' -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$p") -NoNewWindow -PassThru
    for ($i = 0; $i -lt 30 -and -not $server.HasExited; $i++) {
        Start-Sleep -Milliseconds 500
        if (Test-JobMatchRunning $p) { try { Start-Process $url } catch { Warn "Buksan ang $url sa browser." }; break }
    }
    $server.WaitForExit()
    Warn 'Huminto ang JobMatchAI.'
    Read-Host 'Pindutin ang Enter para isara' | Out-Null
}

# ---------------------------------------------------------------- main
try { $Host.UI.RawUI.WindowTitle = 'JobMatchAI' } catch { }
Say 'JobMatchAI launcher' 'Cyan'
Test-Php
Test-Project
$doc = Get-Doctor
Test-Database $doc
$doc = Get-Doctor
if ($Setup) {
    Show-SetupMenu
} else {
    Test-Mail $doc $false
    Test-Gemini $doc $false
    Test-Staff $doc
}
Start-Site
