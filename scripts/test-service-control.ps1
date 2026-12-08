# Safe isolated tests: simulated process table, no actual process termination.
$ErrorActionPreference='Stop'
. (Join-Path $PSScriptRoot 'service-control.ps1')
$root=Join-Path ([System.IO.Path]::GetTempPath()) ('Hivad test '+[guid]::NewGuid().ToString())
$runtime=Join-Path $root '.runtime'
New-Item -ItemType Directory -Force $runtime | Out-Null
try {
  foreach ($name in @('easy-run.ps1','stop.ps1','service-control.ps1','local-command.ps1')) {
    $tokens=$null;$errors=$null
    [void][System.Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot $name),[ref]$tokens,[ref]$errors)
    if ($errors.Count) {throw "PowerShell syntax error in $name : $($errors -join '; ')"}
  }
  $now=[datetime]::UtcNow
  $script:fakeProcesses=@{}
  foreach ($i in @(10001,10002,10003,10004,10005)) {
    $script:fakeProcesses[$i]=[pscustomobject]@{Id=$i;ProcessName='php';StartTime=$now}
  }
  $artisan=Join-Path $root 'artisan'
  $server=Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
  $other=Join-Path ($root+'-other') 'artisan'
  $script:fakeCim=@(
    [pscustomobject]@{ProcessId=10001;CommandLine=('php.exe "'+$artisan+'" reverb:start --port=8081')},
    [pscustomobject]@{ProcessId=10002;CommandLine=('php.exe "'+$other+'" serve --port=8010')},
    [pscustomobject]@{ProcessId=10003;CommandLine=('php.exe -S 127.0.0.1:8010 "'+$server+'"')},
    [pscustomobject]@{ProcessId=10004;CommandLine='php.exe artisan queue:work'},
    [pscustomobject]@{ProcessId=10005;CommandLine='php.exe artisan reverb:start'}
  )
  function Get-Process {[CmdletBinding()]param([int]$Id) $script:fakeProcesses[$Id]}
  function Get-CimInstance {[CmdletBinding()]param($ClassName,$Filter) $script:fakeCim}
  @(
    @{pid=10004;start=$now.Ticks.ToString()},
    @{pid=10005;start=$now.AddDays(-1).Ticks.ToString()}
  )|ConvertTo-Json|Set-Content (Join-Path $runtime 'services.json')
  $owned=Get-HivadOwned $root
  foreach ($i in @(10001,10003,10004)) {if(!$owned.ContainsKey($i)){throw "Expected own PID $i"}}
  foreach ($i in @(10002,10005)) {if($owned.ContainsKey($i)){throw "Unsafe match PID $i"}}
  $lock=Enter-HivadLock $root
  try {
    $rejected=$false
    try {$otherLock=Enter-HivadLock $root;$otherLock.Dispose()}catch{$rejected=$true}
    if(!$rejected){throw 'Concurrent start lock was not enforced.'}
  }finally{$lock.Dispose()}
  Write-Host 'PASS: syntax, ownership, foreign process, stale PID and concurrent lock.'
}finally{Remove-Item $root -Recurse -Force}
