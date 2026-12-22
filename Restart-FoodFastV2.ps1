$ErrorActionPreference='Stop'
Set-Location -LiteralPath $PSScriptRoot
$projectPath=(Resolve-Path -LiteralPath $PSScriptRoot).Path.TrimEnd('\').ToLowerInvariant()
$listeners=Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 8012 -State Listen -ErrorAction SilentlyContinue
foreach($listener in $listeners){
 $worker=Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)"
 $command=([string]$worker.CommandLine).Replace('/','\').ToLowerInvariant()
 $parent=Get-CimInstance Win32_Process -Filter "ProcessId=$($worker.ParentProcessId)"
 $wrapper=$null
 if($parent.Name -eq 'cmd.exe' -and ([string]$parent.CommandLine).Replace('/','\').ToLowerInvariant().Contains($projectPath+'\vendor\') -and $parent.CommandLine -match '127\.0\.0\.1:8012'){
  $wrapper=$parent
  $parent=Get-CimInstance Win32_Process -Filter "ProcessId=$($parent.ParentProcessId)"
 }
 if($worker.Name -ne 'php.exe' -or !$command.Contains($projectPath+'\vendor\') -or $command -notmatch '127\.0\.0\.1:8012' -or $parent.CommandLine -notmatch 'artisan serve.*--port=8012'){
  throw 'Port 8012 does not match the verified FoodFastV2 local PHP server. No process stopped.'
 }
 Stop-Process -Id $parent.ProcessId,$worker.ProcessId
 if($wrapper -and (Get-Process -Id $wrapper.ProcessId -ErrorAction SilentlyContinue)){Stop-Process -Id $wrapper.ProcessId -ErrorAction SilentlyContinue}
}
& (Join-Path $PSScriptRoot 'Start-FoodFastV2.ps1')
