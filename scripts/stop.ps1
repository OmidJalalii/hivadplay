$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
. (Join-Path $PSScriptRoot 'service-control.ps1')
$lock=$null
try {
  $lock=Enter-HivadLock $root
  Stop-HivadOwned $root
  Assert-HivadPortsFree
  Write-Host 'HIVAD PLAY services stopped. MySQL and other projects were not stopped.'
} catch {Write-Host $_.Exception.Message -ForegroundColor Red;exit 1}
finally {if ($lock) {$lock.Dispose()}}
