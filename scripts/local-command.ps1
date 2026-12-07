param([Parameter(Mandatory=$true)][ValidateSet('test','reset')]$Action)
$ErrorActionPreference='Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
$php=(Get-Command php.exe -ErrorAction SilentlyContinue).Source
if (-not $php) {
  $php=@('C:\xampp\php\php.exe','D:\xampp\php\php.exe','E:\xampp\php\php.exe','F:\xampp\php\php.exe','G:\xampp\php\php.exe')|Where-Object {Test-Path $_}|Select-Object -First 1
}
if (-not $php) {throw 'PHP not found.'}
if (-not (Test-Path 'vendor/autoload.php')) {throw 'Run easy-run.bat first.'}
& $php artisan config:clear
if ($LASTEXITCODE -ne 0) {exit $LASTEXITCODE}
if ($Action -eq 'test') {
  & $php scripts/prepare-db.php --test
  if ($LASTEXITCODE -ne 0) {exit $LASTEXITCODE}
  & $php artisan test
} else {
  if (Test-Path '.runtime/services.json') {throw 'Run stop.bat before resetting the demo database.'}
  & $php artisan hivad:reset-demo
}
exit $LASTEXITCODE
