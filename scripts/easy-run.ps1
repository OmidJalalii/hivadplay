param([switch]$Update)
$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
$runtime=Join-Path $root '.runtime'
New-Item -ItemType Directory -Force $runtime | Out-Null
function Find-Executable($Name,$Candidates) {
  $cmd=Get-Command $Name -ErrorAction SilentlyContinue
  if ($cmd) {return $cmd.Source}
  foreach ($candidate in $Candidates) {if (Test-Path $candidate) {return $candidate}}
  throw "$Name not found. Install the prerequisite and add it to PATH."
}
function Invoke-Checked($Exe,[string[]]$Arguments) {
  & $Exe @Arguments
  if ($LASTEXITCODE -ne 0) {throw "Command failed: $Exe $($Arguments -join ' ')"}
}
function Port-Open([int]$Port) {
  $client=New-Object Net.Sockets.TcpClient
  try {$task=$client.ConnectAsync('127.0.0.1',$Port);return ($task.Wait(800) -and $client.Connected)} catch {return $false} finally {$client.Dispose()}
}
$started=@()
$lock=$null
. (Join-Path $PSScriptRoot 'service-control.ps1')
try {
  $lock=Enter-HivadLock $root
  Stop-HivadOwned $root
  Assert-HivadPortsFree
  Write-Host 'HIVAD PLAY V2 / Review candidate' -ForegroundColor Yellow
  $pidFile=Join-Path $runtime 'services.json'
  $xampp=@($env:XAMPP_HOME,'F:\xampp','C:\xampp','D:\xampp','E:\xampp','G:\xampp') | Where-Object { $_ -and [System.IO.Directory]::Exists($_) } | Select-Object -Unique
  $php=$xampp | ForEach-Object {[System.IO.Path]::Combine($_,'php\php.exe')} | Where-Object {[System.IO.File]::Exists($_)} | Select-Object -First 1
  if (-not $php) {$php=Find-Executable 'php.exe' @()}
  Write-Host "Using PHP: $php"
  $env:Path="$(Split-Path -Parent $php);$env:Path"
  Invoke-Checked $php @('scripts/preflight.php')
  $composer=Find-Executable 'composer.bat' @("$env:ProgramData\ComposerSetup\bin\composer.bat")
  $npm=Find-Executable 'npm.cmd' @()
  $node=Find-Executable 'node.exe' @()
  $nodeVersion=(& $node --version).Trim().TrimStart('v')
  if ([int]($nodeVersion.Split('.')[0]) -lt 20) {throw 'Node.js 20 or newer is required.'}
  if (-not (Test-Path '.env')) {Copy-Item '.env.example' '.env'}
  foreach ($dir in @('bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','storage/app/private','storage/app/public')) {New-Item -ItemType Directory -Force $dir | Out-Null}
  if ($Update -or -not (Test-Path 'vendor/autoload.php')) {Invoke-Checked $composer @('install','--prefer-dist','--no-interaction')}
  if ($Update -or -not (Test-Path 'node_modules/.bin/vite.cmd')) {
    if (Test-Path 'package-lock.json') {Invoke-Checked $npm @('ci','--no-audit','--no-fund')}
    else {Invoke-Checked $npm @('install','--no-audit','--no-fund')}
  }
  Invoke-Checked $php @('artisan','config:clear')
  if ((Get-Content '.env' -Raw) -notmatch '(?m)^APP_KEY=\S+') {Invoke-Checked $php @('artisan','key:generate','--force')}
  & $php 'scripts/prepare-db.php'
  if ($LASTEXITCODE -eq 3) {
    $mysqlStart=$xampp | ForEach-Object {[System.IO.Path]::Combine($_,'mysql_start.bat')} | Where-Object {[System.IO.File]::Exists($_)} | Select-Object -First 1
    if ($mysqlStart -and -not (Port-Open 3306)) {
      Write-Host 'Starting local XAMPP MySQL...' -ForegroundColor Yellow
      Start-Process -FilePath $mysqlStart -WorkingDirectory (Split-Path $mysqlStart) | Out-Null
      Start-Sleep -Seconds 4
    }
    Invoke-Checked $php @('scripts/prepare-db.php')
  } elseif ($LASTEXITCODE -ne 0) {throw 'Demo database configuration was rejected.'}
  Invoke-Checked $php @('artisan','migrate','--force')
  Invoke-Checked $php @('artisan','db:seed','--class=Database\Seeders\DemoSeeder','--force')
  Invoke-Checked $npm @('run','build')
  if (Test-Path 'public/hot') {Remove-Item 'public/hot' -Force}
  Assert-HivadPortsFree
  $artisan='"'+(Join-Path $root 'artisan')+'"'
  $services=@(
    @{Name='web';Args=@($artisan,'serve','--host=127.0.0.1','--port=8010')},
    @{Name='reverb';Args=@($artisan,'reverb:start','--host=127.0.0.1','--port=8081')},
    @{Name='queue';Args=@($artisan,'queue:work','--sleep=2','--tries=1','--timeout=90')},
    @{Name='scheduler';Args=@($artisan,'schedule:work')}
  )
  foreach ($s in $services) {
    $proc=Start-Process -FilePath $php -ArgumentList $s.Args -WorkingDirectory $root -WindowStyle Hidden -RedirectStandardOutput (Join-Path $runtime ($s.Name+'.out.log')) -RedirectStandardError (Join-Path $runtime ($s.Name+'.err.log')) -PassThru
    $started += [PSCustomObject]@{name=$s.Name;pid=$proc.Id;start=$proc.StartTime.ToUniversalTime().Ticks.ToString()}
    @($started) | ConvertTo-Json -Depth 3 | Set-Content $pidFile -Encoding UTF8
  }
  $deadline=(Get-Date).AddSeconds(20)
  while ((Get-Date) -lt $deadline -and (-not (Port-Open 8010) -or -not (Port-Open 8081))) {Start-Sleep -Milliseconds 500}
  foreach ($s in $started) {if (-not (Get-Process -Id $s.pid -ErrorAction SilentlyContinue)) {throw "Service $($s.name) exited. See .runtime logs."}}
  if (-not (Port-Open 8010) -or -not (Port-Open 8081)) {throw 'Web or Reverb port is not listening. See .runtime logs.'}
  $health=Invoke-WebRequest -Uri 'http://127.0.0.1:8010/up' -UseBasicParsing -TimeoutSec 10
  if ($health.StatusCode -ne 200) {throw 'Health check failed.'}
  Write-Host 'Ready: http://127.0.0.1:8010' -ForegroundColor Green
  Write-Host 'Demo administrator: 09120000001 / OTP 12345'
  Start-Process 'http://127.0.0.1:8010'
} catch {
  Write-Host $_.Exception.Message -ForegroundColor Red
  if ($started.Count -gt 0) {try {Stop-HivadOwned $root} catch {Write-Warning $_.Exception.Message}}
  exit 1
} finally {if ($lock) {$lock.Dispose()}}
