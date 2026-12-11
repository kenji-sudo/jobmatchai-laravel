@echo off
rem Double-click to check JobMatchAI (PHP, database, e-mail, Gemini, staff accounts), fix what is missing,
rem then start the site and open the browser. Close the window to stop JobMatchAI.
cd /d "%~dp0"
title JobMatchAI
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0tools\start-jobmatchai.ps1" %*
if errorlevel 1 pause
