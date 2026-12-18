param([switch]$Update,[switch]$OnlineDependencies,[switch]$ForceBuild,[switch]$Workshop,[switch]$ResetRoadWorkshop,[switch]$ClearWorkshopRuns)
$ErrorActionPreference='Stop'
if ($ResetRoadWorkshop -and $ClearWorkshopRuns) {throw 'Use only one workshop cleanup option.'}
if ($ResetRoadWorkshop -or $ClearWorkshopRuns) {$Workshop=$true}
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
  Write-Host 'Checking previous HIVAD PLAY services...' -ForegroundColor Yellow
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
  $node=Find-Executable 'node.exe' @()
  $nodeVersion=(& $node --version).Trim().TrimStart('v')
  if ([int]($nodeVersion.Split('.')[0]) -lt 20) {throw 'Node.js 20 or newer is required.'}
  if (-not (Test-Path '.env')) {Copy-Item '.env.example' '.env'}
  if ($Workshop) {
    $env:DB_DATABASE='hivadplay_v2_workshop'
    $env:HIVAD_BLANK_WORKSHOP='true'
    $env:LARAVEL_STORAGE_PATH=Join-Path $runtime 'workshop-storage'
    foreach ($dir in @('framework/cache/data','framework/sessions','framework/views','logs','app/private','app/public')) {
      New-Item -ItemType Directory -Force (Join-Path $env:LARAVEL_STORAGE_PATH $dir) | Out-Null
    }
  }
  foreach ($dir in @('bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','storage/app/private','storage/app/public')) {New-Item -ItemType Directory -Force $dir | Out-Null}
  # Trust exactly this project for git subprocesses in this launcher only, not every repository.
  $gitCount=0
  if ($env:GIT_CONFIG_COUNT -match '^\d+$') {$gitCount=[int]$env:GIT_CONFIG_COUNT}
  Set-Item "env:GIT_CONFIG_KEY_$gitCount" 'safe.directory'
  Set-Item "env:GIT_CONFIG_VALUE_$gitCount" ($root.Replace('\','/'))
  $env:GIT_CONFIG_COUNT=($gitCount+1).ToString()
  # Existing local lock files are normally generated during the first installation.
  # The installed package lists must match; a successful Composer validate is cached
  # against composer.json + composer.lock so an edited manifest is never silently ignored.
  $composerStamp=Join-Path $runtime 'composer.sha256'
  function ComposerFingerprint {
    if (!(Test-Path 'composer.lock')) {return ''}
    return ((Get-FileHash 'composer.json' -Algorithm SHA256).Hash+':'+(Get-FileHash 'composer.lock' -Algorithm SHA256).Hash)
  }
  $composerReady=$false
  $composerFingerprint=ComposerFingerprint
  if ((Test-Path 'vendor/autoload.php') -and (Test-Path 'vendor/composer/installed.json')) {
    if ($composerFingerprint) {
      & $php 'scripts/check-composer.php'
      $composerReady=($LASTEXITCODE -eq 0)
    } elseif (!$OnlineDependencies) {
      & $php 'scripts/check-composer.php' '--allow-installed'
      $composerReady=($LASTEXITCODE -eq 0)
      if ($composerReady) {
        Write-Host 'No composer.lock; using verified local vendor (skipping Composer).' -ForegroundColor Green
        ((Get-FileHash 'composer.json' -Algorithm SHA256).Hash+':installed') | Set-Content $composerStamp -Encoding ASCII
      }
    }
  }
  $validated=$composerFingerprint -and (Test-Path $composerStamp) -and ((Get-Content $composerStamp -Raw).Trim() -eq $composerFingerprint)
  if (!$composerReady -or ($composerFingerprint -and !$validated)) {
    $composer=Find-Executable 'composer.bat' @("$env:ProgramData\ComposerSetup\bin\composer.bat")
    # Validation is always offline. Dependency downloads are opt-in, never attempted on normal restarts.
    $env:COMPOSER_DISABLE_NETWORK='1'
    $env:COMPOSER_NO_INTERACTION='1'
    if ($composerReady) {
      & $composer 'validate' '--no-check-publish' '--no-check-all' '--no-interaction'
      $validated=($LASTEXITCODE -eq 0)
    }
    if (!$composerReady -or !$validated) {
      Write-Host 'Composer dependencies changed or missing.' -ForegroundColor Yellow
      if ($OnlineDependencies) {Remove-Item Env:COMPOSER_DISABLE_NETWORK -ErrorAction SilentlyContinue; $env:COMPOSER_IPRESOLVE='4';$env:COMPOSER_MAX_PARALLEL_HTTP='1'}
      try {
        Invoke-Checked $composer @('install','--prefer-dist','--no-interaction','--no-progress')
        $env:COMPOSER_DISABLE_NETWORK='1'
        Invoke-Checked $composer @('validate','--no-check-publish','--no-check-all','--no-interaction')
        Invoke-Checked $php @('scripts/check-composer.php')
      } catch {
        throw "Composer dependencies are not ready. For a required download, run easy-update.bat -OnlineDependencies with working internet. If the manifest and lock disagree, update the lock intentionally first. $($_.Exception.Message)"
      }
      $composerFingerprint=ComposerFingerprint
    }
    $composerFingerprint | Set-Content $composerStamp -Encoding ASCII
  }
  Write-Host 'Composer dependencies ready (no reinstall required).' -ForegroundColor Green
  $npmMode=if ($OnlineDependencies) {'npm'} else {'npm-local'}
  & $node 'scripts/local-state.mjs' $npmMode
  $npmChanged=($LASTEXITCODE -ne 0)
  if ($npmChanged) {
    Write-Host 'Node dependencies changed or missing.' -ForegroundColor Yellow
    $npm=Find-Executable 'npm.cmd' @()
    $npmArgs=@('install','--no-audit','--no-fund','--ignore-scripts=false')
    if ($OnlineDependencies) {$npmArgs+=@('--prefer-offline','--fetch-retries=0','--fetch-timeout=15000')}
    else {$npmArgs+=@('--offline')}
    try {Invoke-Checked $npm $npmArgs;Invoke-Checked $node @('scripts/local-state.mjs','npm')}
    catch {throw "Node dependencies are not ready. For a required download, run easy-update.bat -OnlineDependencies with working internet. $($_.Exception.Message)"}
  } else {Write-Host 'Node dependencies ready (skipping npm install).' -ForegroundColor Green}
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
  $databaseMode=if ($Workshop) {'workshop'} else {'demo'}
  Write-Host "Applying pending migrations to the local $databaseMode database..." -ForegroundColor Yellow
  try {Invoke-Checked $php @('artisan','migrate','--force')}
  catch {throw "Local $databaseMode migration failed. Resolve the error above and rerun the same launcher. $($_.Exception.Message)"}
  if ($ResetRoadWorkshop) {
    Invoke-Checked $php @('artisan','hivad:reset-road-workshop','--confirm-reset')
  } elseif ($ClearWorkshopRuns) {
    Invoke-Checked $php @('artisan','hivad:clear-workshop-runs','--confirm-clear')
  } else {
    Invoke-Checked $php @('artisan','db:seed','--class=Database\Seeders\DemoSeeder','--force')
  }
  $needsBuild=$ForceBuild -or $npmChanged
  if (!$needsBuild) {
    & $node 'scripts/local-state.mjs' 'build'
    $needsBuild=($LASTEXITCODE -ne 0)
  }
  if ($needsBuild) {
    $npm=Find-Executable 'npm.cmd' @()
    Write-Host 'Frontend changed; building...' -ForegroundColor Yellow
    # Invalidate the stamp before a build; a failed/interrupted build cannot be reused.
    Remove-Item (Join-Path $runtime 'frontend.sha256') -Force -ErrorAction SilentlyContinue
    Invoke-Checked $npm @('run','build')
    Invoke-Checked $node @('scripts/local-state.mjs','record-build')
  } else {Write-Host 'Frontend unchanged (skipping build).' -ForegroundColor Green}
  if (Test-Path 'public/hot') {Remove-Item 'public/hot' -Force}
  Assert-HivadPortsFree
  $artisan='"'+(Join-Path $root 'artisan')+'"'
  $services=@(
    @{Name='web';Args=@($artisan,'serve','--host=127.0.0.1','--port=8010','--no-reload')},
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
  if ($ResetRoadWorkshop) {Write-Host 'Workshop: Season 1 and Teh-e Jadeh are ready.'}
  elseif ($ClearWorkshopRuns) {Write-Host 'Workshop: all test runs cleared. Create a fresh run from the source game.'}
  elseif ($Workshop) {Write-Host 'Workshop: existing workshop games are preserved.'}
  Write-Host 'Demo administrator: 09120000001 / OTP 12345'
  Start-Process 'http://127.0.0.1:8010'
} catch {
  Write-Host $_.Exception.Message -ForegroundColor Red
  if ($started.Count -gt 0) {try {Stop-HivadOwned $root} catch {Write-Warning $_.Exception.Message}}
  exit 1
} finally {if ($lock) {$lock.Dispose()}}
