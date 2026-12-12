param([string]$CloudflaredPath = (Join-Path $env:USERPROFILE 'Downloads/cloudflared.exe'))
. "$PSScriptRoot/scripts/runtime.ps1"
$envFile = Join-Path $projectRoot '.env'
$metricsPort = 29876
if (-not (Test-Path $CloudflaredPath)) { throw 'Provide the installed cloudflared executable using -CloudflaredPath.' }
if (-not (Test-Path $envFile)) { throw 'Initialize the local site before creating a tunnel.' }
$originalUrl = ([IO.File]::ReadAllText($envFile) -split "\r?\n" | Where-Object { $_ -match '^APP_URL=' } | Select-Object -First 1)
$tunnelProcess = $null
$tunnelUrl = $null
Push-Location $projectRoot
try {
    $tunnelProcess = Start-Process -FilePath $CloudflaredPath -ArgumentList "tunnel --url http://127.0.0.1:8000 --metrics 127.0.0.1:$metricsPort" -WindowStyle Hidden -PassThru
    for ($attempt = 0; $attempt -lt 20; $attempt++) {
        if ($tunnelProcess.HasExited) { throw 'The tunnel exited before becoming ready.' }
        try {
            $response = Invoke-RestMethod "http://127.0.0.1:$metricsPort/quicktunnel" -TimeoutSec 2
            if ($response.hostname) { $tunnelUrl = "https://$($response.hostname)"; break }
        } catch { Start-Sleep -Milliseconds 500 }
    }
    if (-not $tunnelUrl) { throw 'The tunnel did not return a URL. Check the local server and metrics port.' }
    $content = [IO.File]::ReadAllText($envFile) -replace '(?m)^APP_URL=.*$', "APP_URL=$tunnelUrl"
    [IO.File]::WriteAllText($envFile, $content)
    Invoke-ProjectPhp artisan config:clear
    Write-Host "Development link: $tunnelUrl"
    Write-Host 'Press Ctrl+C to stop this tunnel.'
    while (-not $tunnelProcess.HasExited) { Start-Sleep -Seconds 1 }
} finally {
    if ($tunnelProcess -and -not $tunnelProcess.HasExited) { Stop-Process -Id $tunnelProcess.Id }
    if ($tunnelUrl) {
        $content = [IO.File]::ReadAllText($envFile)
        if ($content -match [regex]::Escape("APP_URL=$tunnelUrl")) {
            $content = $content -replace ('(?m)^APP_URL=' + [regex]::Escape($tunnelUrl) + '\r?$'), $originalUrl
            [IO.File]::WriteAllText($envFile, $content)
            Invoke-ProjectPhp artisan config:clear
        }
    }
    Pop-Location
}
