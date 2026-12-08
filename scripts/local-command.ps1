param([Parameter(Mandatory=$true)][ValidateSet('test','reset')]$Action)
$ErrorActionPreference='Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
$xampp=@($env:XAMPP_HOME,'F:\xampp','C:\xampp','D:\xampp','E:\xampp','G:\xampp') | Where-Object { $_ -and [System.IO.Directory]::Exists($_) } | Select-Object -Unique
$php=$xampp | ForEach-Object {[System.IO.Path]::Combine($_,'php\php.exe')} | Where-Object {[System.IO.File]::Exists($_)} | Select-Object -First 1
if (-not $php) {$php=(Get-Command php.exe -ErrorAction SilentlyContinue).Source}
if ($php) {$env:Path="$(Split-Path -Parent $php);$env:Path"; Write-Host "Using PHP: $php"}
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
