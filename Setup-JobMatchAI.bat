@echo off
rem Setup menu: change the Gmail sender or Gemini key, list/create staff accounts, reset a staff password.
cd /d "%~dp0"
title JobMatchAI setup
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0tools\start-jobmatchai.ps1" -Setup
if errorlevel 1 pause
