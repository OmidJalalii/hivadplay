# Shared Windows runtime ownership checks. Dot-source from easy-run/stop.
function Enter-HivadLock([string]$Root) {
  $dir=Join-Path $Root '.runtime'
  New-Item -ItemType Directory -Force $dir | Out-Null
  try {return [System.IO.File]::Open((Join-Path $dir 'service.lock'),[System.IO.FileMode]::OpenOrCreate,[System.IO.FileAccess]::ReadWrite,[System.IO.FileShare]::None)}
  catch {throw 'Another HIVAD PLAY start/stop operation is running.'}
}
# Canonicalize absolute paths, including mixed separators and Console/../resources.
function Test-HivadPath([string]$Root,[string]$Candidate,[string[]]$RelativePaths) {
  if ($Candidate -notmatch '^[A-Za-z]:[\\/]') {return $false}
  try {
    $actual=[System.IO.Path]::GetFullPath($Candidate.Trim().Replace('/','\'))
    foreach ($relative in $RelativePaths) {
      $expected=[System.IO.Path]::GetFullPath((Join-Path $Root $relative))
      if ([string]::Equals($actual,$expected,[System.StringComparison]::OrdinalIgnoreCase)) {return $true}
    }
  } catch {return $false}
  return $false
}
# Relative artisan paths are only accepted after reading the real process directory.
$script:HivadDirectorySource=Join-Path $PSScriptRoot 'process-directory.cs'
function Get-HivadWorkingDirectory([int]$Id) {
  try {
    if (-not ('HivadProcessDirectory' -as [type])) {Add-Type -Path $script:HivadDirectorySource -ErrorAction Stop}
    return [HivadProcessDirectory]::Get($Id)
  } catch {return $null}
}
function Test-HivadCommand([string]$Root,[string]$CommandLine,[int]$ProcessId=0) {
  $php='(?i)^\s*(?:"[^"]*php(?:\.exe)?"|[^"]*?php(?:\.exe)?)\s+'
  $worker=$php+'(?:"(?<path>[^"]+)"|(?<path>[^"]+?))\s+(?:serve|reverb:start|queue:work|schedule:work|schedule:run)(?:\s|$)'
  $web=$php+'-S\s+(?:127\.0\.0\.1|localhost|0\.0\.0\.0|\[::1\]):\d+\s+(?:"(?<path>[^"]+)"|(?<path>[^"]+))\s*$'
  $allowed=$null;$candidate=$null
  if ($CommandLine -match $worker) {$candidate=$Matches['path'];$allowed=@('artisan')}
  elseif ($CommandLine -match $web) {$candidate=$Matches['path'];$allowed=@('vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php','server.php')}
  else {return $false}
  if ($candidate -match '^[A-Za-z]:[\\/]') {return (Test-HivadPath $Root $candidate $allowed)}
  if ($ProcessId -le 0 -or [System.IO.Path]::IsPathRooted($candidate) -or $candidate -match ':') {return $false}
  $cwd=Get-HivadWorkingDirectory $ProcessId
  if (!$cwd) {return $false}
  try {return (Test-HivadPath $Root ([System.IO.Path]::GetFullPath((Join-Path $cwd $candidate))) $allowed)}
  catch {return $false}
}
function Get-HivadOwned([string]$Root) {
  $owned=@{}
  $state=Join-Path $Root '.runtime\services.json'
  if (Test-Path $state) {
    try {
      $records=ConvertFrom-Json -InputObject (Get-Content $state -Raw)
      foreach ($s in $records) {
        $p=Get-Process -Id ([int]$s.pid) -ErrorAction SilentlyContinue
        if ($p -and $p.ProcessName -eq 'php' -and $p.StartTime.ToUniversalTime().Ticks.ToString() -eq [string]$s.start) {$owned[[int]$p.Id]=$p.StartTime.ToUniversalTime().Ticks.ToString()}
      }
    } catch {Write-Warning ('Invalid or inaccessible service state; using verified command lines only. '+$_.Exception.Message)}
  }
  # Absolute artisan path identifies new workers; the exact server.php path identifies orphaned Laravel web children.
  foreach ($c in @(Get-CimInstance Win32_Process -Filter "Name='php.exe'" -ErrorAction Stop)) {
    if (Test-HivadCommand $Root $c.CommandLine ([int]$c.ProcessId)) {
      $p=Get-Process -Id $c.ProcessId -ErrorAction SilentlyContinue
      if ($p -and $p.ProcessName -eq 'php') {$owned[[int]$p.Id]=$p.StartTime.ToUniversalTime().Ticks.ToString()}
    }
  }
  return $owned
}
function Stop-HivadOwned([string]$Root) {
  # Repeat the ownership scan to catch a child spawned during termination.
  $deadline=(Get-Date).AddSeconds(10)
  do {
    $owned=Get-HivadOwned $Root
    if (!$owned.Count) {break}
    foreach ($id in @($owned.Keys | Sort-Object { [long]$owned[$_] })) {
      $p=Get-Process -Id $id -ErrorAction SilentlyContinue
      if ($p -and $p.ProcessName -eq 'php' -and $p.StartTime.ToUniversalTime().Ticks.ToString() -eq $owned[$id]) {
        $savedPreference=$ErrorActionPreference
        try {
          $ErrorActionPreference='Continue'
          & taskkill.exe /PID $id /T /F 2>&1 | Out-Null
        } finally {$ErrorActionPreference=$savedPreference}
        $remaining=Get-Process -Id $id -ErrorAction SilentlyContinue
        if (!$remaining -or $remaining.StartTime.ToUniversalTime().Ticks.ToString() -ne $owned[$id]) {
          Write-Host "Stopped HIVAD PLAY process $id"
        }
      }
    }
    Start-Sleep -Milliseconds 200
  } while ((Get-Date) -lt $deadline)
  if ($owned.Count) {
    $remaining=Get-HivadOwned $Root
    if ($remaining.Count) {throw "Unable to stop verified HIVAD PLAY PID(s): $($remaining.Keys -join ', '). Run under the same Windows account/elevation as the existing services."}
  }
  $state=Join-Path $Root '.runtime\services.json'
  if (Test-Path $state) {Remove-Item $state -Force}
}
function Assert-HivadPortsFree {
  # A terminated listener can take a moment to disappear on Windows.
  $deadline=(Get-Date).AddSeconds(8)
  do {
    $pending=@(Get-NetTCPConnection -State Listen -LocalPort @(8010,8081) -ErrorAction SilentlyContinue)
    if (!$pending.Count) {return}
    Start-Sleep -Milliseconds 200
  } while ((Get-Date) -lt $deadline)
  foreach ($port in @(8010,8081)) {
    $listeners=@(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue)
    if ($listeners.Count) {
      $ids=($listeners | Select-Object -ExpandProperty OwningProcess -Unique) -join ', '
      foreach ($id in @($listeners | Select-Object -ExpandProperty OwningProcess -Unique)) {
        $detail=Get-CimInstance Win32_Process -Filter "ProcessId=$id" -ErrorAction SilentlyContinue
        if ($detail) {Write-Host "PID $id : $($detail.Name) | $($detail.CommandLine)" -ForegroundColor Yellow}
      }
      throw "Port $port is occupied by PID(s) $ids. Ownership could not be verified; no unrelated process was stopped."
    }
  }
}
