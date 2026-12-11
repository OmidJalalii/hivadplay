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
  # Native read-only directory inspection against a process started by this test.
  $probe=Start-Process -FilePath "$env:SystemRoot\System32\cmd.exe" -ArgumentList '/d /c ping -n 20 127.0.0.1 >nul' -WorkingDirectory $root -WindowStyle Hidden -PassThru
  try {
    Start-Sleep -Milliseconds 300
    $actual=Get-HivadWorkingDirectory $probe.Id
    if (!$actual -or [System.IO.Path]::GetFullPath($actual).TrimEnd('\') -ne [System.IO.Path]::GetFullPath($root).TrimEnd('\')) {throw "Native process working directory check failed: $actual"}
  } finally {
    & taskkill.exe /PID $probe.Id /T /F 2>&1 | Out-Null
  }
  $now=[datetime]::UtcNow
  $script:fakeProcesses=@{}
  foreach ($i in @(10001,10002,10003,10004,10005,10006,10007,10008,10009,10010,10011,10012,10013,10014,10015,10016)) {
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
    [pscustomobject]@{ProcessId=10010;CommandLine=('php.exe "'+$root+'\..\'+(Split-Path ($root+'-other') -Leaf)+'\artisan" reverb:start --port=8081')},
    [pscustomobject]@{ProcessId=10011;CommandLine='php.exe artisan reverb:start --port=8081'},
    [pscustomobject]@{ProcessId=10012;CommandLine='php.exe artisan reverb:start --port=8081'},
    [pscustomobject]@{ProcessId=10013;CommandLine='php.exe artisan reverb:start --port=8081'},
    [pscustomobject]@{ProcessId=10014;CommandLine='php.exe -S 127.0.0.1:8010 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'},
    [pscustomobject]@{ProcessId=10015;CommandLine='php.exe artisan schedule:run'},
    [pscustomobject]@{ProcessId=10016;CommandLine='php.exe artisan migrate:fresh'}
  )
  function Get-HivadWorkingDirectory([int]$Id) {
    switch ($Id) {
      10011 {return $root}
      10012 {return ($root+'-other')}
      10014 {return (Join-Path $root 'public')}
      10015 {return $root}
      10016 {return $root}
      default {return $null}
    }
  }
  function Get-Process {[CmdletBinding()]param([int]$Id) $script:fakeProcesses[$Id]}
  function Get-CimInstance {[CmdletBinding()]param($ClassName,$Filter) $script:fakeCim}
  @(
    @{pid=10004;start=$now.Ticks.ToString()},
    @{pid=10005;start=$now.AddDays(-1).Ticks.ToString()}
  )|ConvertTo-Json|Set-Content (Join-Path $runtime 'services.json')
  $owned=Get-HivadOwned $root
  foreach ($i in @(10001,10003,10004,10006,10008,10009,10011,10014,10015)) {if(!$owned.ContainsKey($i)){throw "Expected own PID $i"}}
  foreach ($i in @(10002,10005,10007,10010,10012,10013,10016)) {if($owned.ContainsKey($i)){throw "Unsafe match PID $i"}}
  $lock=Enter-HivadLock $root
  try {
    $rejected=$false
    try {$otherLock=Enter-HivadLock $root;$otherLock.Dispose()}catch{$rejected=$true}
    if(!$rejected){throw 'Concurrent start lock was not enforced.'}
  }finally{$lock.Dispose()}
  Write-Host 'PASS: syntax, ownership, foreign process, stale PID, mixed Laravel router paths and concurrent lock.'
}finally{Remove-Item $root -Recurse -Force}
