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
  foreach ($i in @(10001,10002,10003,10004,10005,10006,10007,10008,10009,10010)) {
    $script:fakeProcesses[$i]=[pscustomobject]@{Id=$i;ProcessName='php';StartTime=$now}
  }
  $artisan=Join-Path $root 'artisan'
  $server=Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
  $mixed=$root+'\vendor\laravel\framework\src\Illuminate\Foundation\Console/../resources/server.php'
  $foreignMixed=$root+'-other\vendor\laravel\framework\src\Illuminate\Foundation\Console/../resources/server.php'
  $other=Join-Path ($root+'-other') 'artisan'
  $script:fakeCim=@(
    [pscustomobject]@{ProcessId=10001;CommandLine=('php.exe "'+$artisan+'" reverb:start --port=8081')},
    [pscustomobject]@{ProcessId=10002;CommandLine=('php.exe "'+$other+'" serve --port=8010')},
    [pscustomobject]@{ProcessId=10003;CommandLine=('php.exe -S 127.0.0.1:8010 "'+$server+'"')},
    [pscustomobject]@{ProcessId=10004;CommandLine='php.exe artisan queue:work'},
    [pscustomobject]@{ProcessId=10005;CommandLine='php.exe artisan reverb:start'},
    [pscustomobject]@{ProcessId=10006;CommandLine=('F:\xampp\php\php.exe  -S 127.0.0.1:8010 '+$mixed)},
    [pscustomobject]@{ProcessId=10007;CommandLine=('php.exe -S 127.0.0.1:8010 "'+$foreignMixed+'"')},
    [pscustomobject]@{ProcessId=10008;CommandLine=('php.exe -S 127.0.0.1:8010 "'+$mixed+'"')},
    [pscustomobject]@{ProcessId=10009;CommandLine=('php.exe "'+$root+'\scripts\..\artisan" reverb:start --port=8081')},
    [pscustomobject]@{ProcessId=10010;CommandLine=('php.exe "'+$root+'\..\'+(Split-Path ($root+'-other') -Leaf)+'\artisan" reverb:start --port=8081')}
  )
  function Get-Process {[CmdletBinding()]param([int]$Id) $script:fakeProcesses[$Id]}
  function Get-CimInstance {[CmdletBinding()]param($ClassName,$Filter) $script:fakeCim}
  @(
    @{pid=10004;start=$now.Ticks.ToString()},
    @{pid=10005;start=$now.AddDays(-1).Ticks.ToString()}
  )|ConvertTo-Json|Set-Content (Join-Path $runtime 'services.json')
  $owned=Get-HivadOwned $root
  foreach ($i in @(10001,10003,10004,10006,10008,10009)) {if(!$owned.ContainsKey($i)){throw "Expected own PID $i"}}
  foreach ($i in @(10002,10005,10007,10010)) {if($owned.ContainsKey($i)){throw "Unsafe match PID $i"}}
  $lock=Enter-HivadLock $root
  try {
    $rejected=$false
    try {$otherLock=Enter-HivadLock $root;$otherLock.Dispose()}catch{$rejected=$true}
    if(!$rejected){throw 'Concurrent start lock was not enforced.'}
  }finally{$lock.Dispose()}
  Write-Host 'PASS: syntax, ownership, foreign process, stale PID, mixed Laravel router paths and concurrent lock.'
}finally{Remove-Item $root -Recurse -Force}
