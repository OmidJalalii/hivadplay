@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
title Hivad Play - Easy Run

if not exist artisan (
    echo [ERROR] Put easy-run.bat next to the artisan file.
    goto :fail
)
where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP was not found. Add PHP to Windows PATH and try again.
    goto :fail
)
php -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);"
if errorlevel 1 (
    echo [ERROR] PHP 8.2 or newer is required.
    goto :fail
)
where composer >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Composer was not found. Install Composer for Windows first.
    goto :fail
)
where powershell.exe >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Windows PowerShell was not found.
    goto :fail
)

echo [1/5] Preparing Laravel folders and configuration...
for %%D in (bootstrap\cache storage\app\public storage\app\private storage\framework\cache\data storage\framework\sessions storage\framework\views storage\logs) do (
    if not exist "%%D\" mkdir "%%D"
    if not exist "%%D\" goto :fail
)
if not exist .env (
    copy /y .env.example .env >nul
    if errorlevel 1 goto :fail
    echo [INFO] Created .env. The default database is MySQL hivad_play on 127.0.0.1:3306.
)

echo [2/5] Installing PHP dependencies...
call composer install --no-interaction --prefer-dist
if errorlevel 1 goto :fail
php artisan config:clear
if errorlevel 1 goto :fail
powershell.exe -NoProfile -NonInteractive -Command "if (-not (Select-String -LiteralPath '.env' -Pattern '^\s*APP_KEY\s*=\s*[^#\s]' -Quiet)) { exit 10 }"
if errorlevel 11 goto :fail
if errorlevel 10 (
    php artisan key:generate --force --no-interaction
    if errorlevel 1 goto :fail
) else if errorlevel 1 goto :fail

echo [3/5] Applying pending migrations...
php artisan migrate
if errorlevel 1 (
    echo [ERROR] Check that MySQL is running and DB settings in .env are correct.
    goto :fail
)

echo [4/5] Preparing public media and clearing caches...
php artisan optimize:clear
if errorlevel 1 goto :fail
if not exist "public\storage\" (
    php artisan storage:link
    if not exist "public\storage\" echo [WARN] Media link unavailable. Enable Windows Developer Mode or run as administrator and retry.
)

set "HIVAD_PORT=8000"
powershell.exe -NoProfile -NonInteractive -Command "$l=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,[int]$env:HIVAD_PORT); try { $l.Start() } catch { exit 1 } finally { $l.Stop() }"
if errorlevel 1 (
    echo [ERROR] Port %HIVAD_PORT% is busy. Stop the other server and run this file again.
    goto :fail
)
set "APP_URL=http://127.0.0.1:%HIVAD_PORT%"
echo [5/5] Starting Hivad Play at %APP_URL%/fa/dashboard
echo Sign in with your existing account. On a new database, use Register to create an account.
echo Keep this window open. Press Ctrl+C to stop the local server.
start "" /min powershell.exe -NoProfile -NonInteractive -Command "$url=$env:APP_URL+'/fa/dashboard'; for ($i=0; $i -lt 30; $i++) { try { $r=Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 2 -ErrorAction Stop; if ($r.StatusCode -eq 200) { Start-Process $url; exit } } catch {} ; Start-Sleep -Seconds 1 }"
php artisan serve --host=127.0.0.1 --port=%HIVAD_PORT% --tries=1
if errorlevel 1 goto :fail
exit /b 0

:fail
echo.
echo Hivad Play could not complete setup. Review the message above.
pause
exit /b 1
