$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
Set-Location -LiteralPath $projectRoot
$mysqlBase = 'C:\xampp\mysql'
$mysqlExe = Join-Path $mysqlBase 'bin\mysqld.exe'
$databasePort = 3307
$webPort = 8012
$databaseRoot = (Resolve-Path -LiteralPath (Join-Path $projectRoot 'storage\app\mysql')).Path.Replace('\','/')

function Test-LocalPort([int] $Port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try { $client.Connect('127.0.0.1', $Port); return $true }
    catch { return $false }
    finally { $client.Dispose() }
}

if (-not (Test-LocalPort $databasePort)) {
    if (-not (Test-Path -LiteralPath $mysqlExe)) { throw "Missing MariaDB executable: $mysqlExe" }
    $mysqlArguments = @('--no-defaults', ('--basedir="' + $mysqlBase.Replace('\','/') + '"'), ('--datadir="' + $databaseRoot + '"'), '--port=3307', '--bind-address=127.0.0.1', '--pid-file=foodfastv2.pid', '--log-error=foodfastv2.err')
    Start-Process -FilePath $mysqlExe -ArgumentList $mysqlArguments -WindowStyle Hidden | Out-Null
    $attempt = 0
    while (-not (Test-LocalPort $databasePort)) {
        Start-Sleep -Milliseconds 300
        $attempt++
        if ($attempt -gt 50) { throw 'The V2 database did not start. Inspect storage/app/mysql/foodfastv2.err.' }
    }
}

$actualData = & (Join-Path $mysqlBase 'bin\mysql.exe') --host=127.0.0.1 --port=3307 --user=root --batch --raw --skip-column-names --execute='SELECT @@datadir'
if ($LASTEXITCODE -ne 0 -or $actualData.TrimEnd('/','\').Replace('\','/') -ne $databaseRoot.TrimEnd('/')) {
    throw 'Port 3307 is not using this project database directory. No server configuration was changed.'
}

if (-not (Test-LocalPort $webPort)) {
    $phpExe = (& php -r 'echo PHP_BINARY;').Trim()
    Start-Process -FilePath $phpExe -ArgumentList @('artisan','serve','--host=127.0.0.1','--port=8012','--no-reload') -WorkingDirectory $projectRoot -RedirectStandardOutput (Join-Path $projectRoot 'storage\logs\server.log') -RedirectStandardError (Join-Path $projectRoot 'storage\logs\server-error.log') -WindowStyle Hidden | Out-Null
}
Write-Host 'FoodFast V2: http://127.0.0.1:8012'
Write-Host 'Management: http://127.0.0.1:8012/quan-tri'
Write-Host 'Original FootFast files and database are not used for writes.'
