param([switch]$Setup, [int]$Port = 8000)
. "$PSScriptRoot/runtime.ps1"
Push-Location $projectRoot
try {
    if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
    $taskSocket = [Net.Sockets.TcpClient]::new()
    try { $taskSocket.Connect('127.0.0.1', 3306) } catch {
        $mysqlPath = Join-Path $xamppRoot 'mysql/bin/mysqld.exe'
        $mysqlConfig = Join-Path $xamppRoot 'mysql/bin/my.ini'
        if (-not (Test-Path $mysqlPath)) { throw 'Start the local MySQL server on port 3306 first.' }
        Start-Process -FilePath $mysqlPath -ArgumentList "--defaults-file=$mysqlConfig" -WindowStyle Hidden
        $taskReady = $false
        for ($attempt = 0; $attempt -lt 20; $attempt++) {
            $taskProbe = [Net.Sockets.TcpClient]::new()
            try { $taskProbe.Connect('127.0.0.1', 3306); $taskReady = $true; break } catch { Start-Sleep -Milliseconds 500 } finally { $taskProbe.Dispose() }
        }
        if (-not $taskReady) { throw 'MySQL did not start. Check the XAMPP MySQL error log.' }
    } finally { $taskSocket.Dispose() }
    if ($Setup) {
        if ([IO.File]::ReadAllText((Join-Path $projectRoot '.env')) -match '(?m)^APP_KEY=\s*$') {
            Invoke-ProjectPhp artisan key:generate --no-interaction
        }
        Invoke-ProjectPhp scripts/provision-local.php
        Invoke-ProjectPhp artisan migrate --no-interaction
        Invoke-ProjectPhp artisan db:seed --no-interaction
    }
    Invoke-ProjectPhp artisan serve --host=127.0.0.1 "--port=$Port"
} finally { Pop-Location }
