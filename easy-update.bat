@echo off
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\easy-run.ps1" -Update %*
if errorlevel 1 pause
