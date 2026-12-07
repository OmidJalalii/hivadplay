$ErrorActionPreference='Continue'
$root=Split-Path -Parent $PSScriptRoot
$pidFile=Join-Path $root '.runtime\services.json'
if (-not (Test-Path $pidFile)) {Write-Host 'No HIVAD PLAY services recorded.';exit 0}
$services=@(Get-Content $pidFile -Raw | ConvertFrom-Json)
foreach ($s in $services) {
  $proc=Get-Process -Id $s.pid -ErrorAction SilentlyContinue
  if ($proc -and $proc.StartTime.ToUniversalTime().Ticks.ToString() -eq $s.start -and $proc.ProcessName -match '^php') {
    & taskkill.exe /PID $s.pid /T /F | Out-Null
    Write-Host "Stopped $($s.name)"
  }
}
Remove-Item $pidFile -Force
Write-Host 'MySQL was not stopped, because other projects may use it.'
