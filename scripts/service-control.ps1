# Shared Windows runtime ownership checks. Dot-source from easy-run/stop.
function Enter-HivadLock([string]$Root) {
  $dir=Join-Path $Root '.runtime'
  New-Item -ItemType Directory -Force $dir | Out-Null
  try {return [System.IO.File]::Open((Join-Path $dir 'service.lock'),[System.IO.FileMode]::OpenOrCreate,[System.IO.FileAccess]::ReadWrite,[System.IO.FileShare]::None)}
  catch {throw 'Another HIVAD PLAY start/stop operation is running.'}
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
  $artisan=[regex]::Escape((Join-Path $Root 'artisan'))
  $server=[regex]::Escape((Join-Path $Root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'))
  $localServer=[regex]::Escape((Join-Path $Root 'server.php'))
  $pattern='(?i)(?:^|\s)"?'+$artisan+'"?\s+(?:serve|reverb:start|queue:work|schedule:work)(?:\s|$)'
  $childPattern='(?i)(?:^|\s)"?(?:'+$server+'|'+$localServer+')"?\s*$'
  foreach ($c in @(Get-CimInstance Win32_Process -Filter "Name='php.exe'" -ErrorAction Stop)) {
    if ($c.CommandLine -match $pattern -or ($c.CommandLine -match '\s-S\s+127\.0\.0\.1:8010(?:\s|$)' -and $c.CommandLine -match $childPattern)) {
      $p=Get-Process -Id $c.ProcessId -ErrorAction SilentlyContinue
      if ($p -and $p.ProcessName -eq 'php') {$owned[[int]$p.Id]=$p.StartTime.ToUniversalTime().Ticks.ToString()}
    }
  }
  return $owned
}
function Stop-HivadOwned([string]$Root) {
  $owned=Get-HivadOwned $Root
  foreach ($id in @($owned.Keys)) {
    $p=Get-Process -Id $id -ErrorAction SilentlyContinue
    if ($p -and $p.ProcessName -eq 'php' -and $p.StartTime.ToUniversalTime().Ticks.ToString() -eq $owned[$id]) {
      & taskkill.exe /PID $id /T /F 2>&1 | Out-Null
      if (Get-Process -Id $id -ErrorAction SilentlyContinue) {throw "Unable to stop verified HIVAD PLAY process $id."}
      Write-Host "Stopped HIVAD PLAY process $id"
    }
  }
  $state=Join-Path $Root '.runtime\services.json'
  if (Test-Path $state) {Remove-Item $state -Force}
}
function Assert-HivadPortsFree {
  foreach ($port in @(8010,8081)) {
    $listeners=@(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue)
    if ($listeners.Count) {
      $ids=($listeners | Select-Object -ExpandProperty OwningProcess -Unique) -join ', '
      throw "Port $port is occupied by PID(s) $ids. Ownership could not be verified; no unrelated process was stopped. Inspect in Task Manager."
    }
  }
}
