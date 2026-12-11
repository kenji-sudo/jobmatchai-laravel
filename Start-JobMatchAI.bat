@echo off
setlocal EnableExtensions
title JobMatchAI
rem Double-click to start JobMatchAI on this computer and open it in the browser.
rem Close this window (or press Ctrl+C) to stop the site.

cd /d "%~dp0"

rem Use Laragon's PHP 8.3 first, even when another PHP (for example XAMPP) is on PATH.
set "PHPDIR="
for /d %%D in ("C:\laragon\bin\php\php-8.3*") do set "PHPDIR=%%~fD"
if defined PHPDIR set "PATH=%PHPDIR%;%PATH%"

where php >nul 2>nul
if errorlevel 1 goto :nophp
php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
if errorlevel 1 goto :nophp

if not exist "vendor\autoload.php" goto :nosetup
if not exist ".env" goto :nosetup

rem Already running? Just open the browser.
curl.exe -s -f -o nul -m 3 http://127.0.0.1:8000/health >nul 2>nul
if not errorlevel 1 (
    echo JobMatchAI is already running. Opening http://127.0.0.1:8000 ...
    start "" "http://127.0.0.1:8000/"
    timeout /t 3 >nul
    exit /b 0
)

php artisan config:clear >nul 2>nul

echo.
echo  ==========================================
echo    JobMatchAI is starting...
echo    Open: http://127.0.0.1:8000
echo    Keep this window open while you use it.
echo    Close this window to stop JobMatchAI.
echo  ==========================================
echo.

rem Open the browser a few seconds after the server starts.
start "" /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 3; Start-Process 'http://127.0.0.1:8000/'"

php artisan serve --host=127.0.0.1 --port=8000
echo.
echo JobMatchAI stopped. If it stopped right away, port 8000 may be used by another program
echo (for example Laragon's Apache or XAMPP). Stop that program, then start this again.
pause
exit /b 0

:nophp
echo PHP 8.3 was not found. Install Laragon with PHP 8.3 in C:\laragon\bin\php, then try again.
pause
exit /b 1

:nosetup
echo This folder is not set up yet. In PowerShell, in this folder, run:
echo   powershell -ExecutionPolicy Bypass -File tools\setup-windows.ps1
pause
exit /b 1
