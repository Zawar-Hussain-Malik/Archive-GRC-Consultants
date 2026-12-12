. "$PSScriptRoot/runtime.ps1"
Push-Location $projectRoot
try {
    Invoke-ProjectPhp artisan queue:work database --queue=imports --tries=1 --timeout=75 --sleep=2 --max-time=3600
} finally { Pop-Location }
