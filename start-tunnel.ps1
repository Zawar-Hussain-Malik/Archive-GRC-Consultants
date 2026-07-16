# ─────────────────────────────────────────────────────────────
# start-tunnel.ps1  –  Start Cloudflare Tunnel + Auto-patch .env
# ─────────────────────────────────────────────────────────────

$cloudflaredPath = "C:\Users\Zawar Hussain\Downloads\cloudflared.exe"
$laravelPath     = "D:\Archive GRC Consultants\Archive-laravel"
$envFile         = "$laravelPath\.env"
$metricsPort     = 29876   # fixed metrics port so we can always query it

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Laravel + Cloudflare Tunnel Starter   " -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# ── 1. Kill any old cloudflared instances
$old = Get-Process -Name "cloudflared" -ErrorAction SilentlyContinue
if ($old) {
    Write-Host "[1/5] Stopping old cloudflared (PID $($old.Id))..." -ForegroundColor Yellow
    $old | Stop-Process -Force
    Start-Sleep -Seconds 1
}

# ── 2. Start cloudflared in the background, metrics on fixed port
Write-Host "[2/5] Starting Cloudflare Tunnel..." -ForegroundColor Yellow
$cfArgs = "tunnel --url http://127.0.0.1:8000 --metrics localhost:$metricsPort"
Start-Process -FilePath $cloudflaredPath `
              -ArgumentList $cfArgs `
              -WindowStyle Minimized

# ── 3. Wait for tunnel URL (poll metrics API up to 30s)
Write-Host "[3/5] Waiting for tunnel URL..." -ForegroundColor Yellow
$tunnelUrl = $null
for ($i = 0; $i -lt 15; $i++) {
    Start-Sleep -Seconds 2
    try {
        $resp = Invoke-RestMethod "http://localhost:$metricsPort/quicktunnel" -ErrorAction Stop -TimeoutSec 2
        if ($resp.hostname) {
            $tunnelUrl = "https://$($resp.hostname)"
            break
        }
    } catch {}
    Write-Host "   ...waiting ($([int](($i+1)*2))s)" -ForegroundColor DarkGray
}

if (-not $tunnelUrl) {
    Write-Host "[ERROR] Could not detect tunnel URL after 30s. Is cloudflared running?" -ForegroundColor Red
    exit 1
}

Write-Host "   Tunnel URL: $tunnelUrl" -ForegroundColor Green

# ── 4. Patch .env
Write-Host "[4/5] Patching .env APP_URL..." -ForegroundColor Yellow
$envContent = Get-Content $envFile -Raw
$envContent = $envContent -replace 'APP_URL=.*', "APP_URL=$tunnelUrl"
Set-Content -Path $envFile -Value $envContent -NoNewline
Write-Host "   APP_URL set to $tunnelUrl" -ForegroundColor Green

# ── 5. Clear Laravel caches
Write-Host "[5/5] Clearing Laravel caches..." -ForegroundColor Yellow
Set-Location $laravelPath
php artisan config:clear | Out-Null
php artisan cache:clear  | Out-Null
Write-Host "   Caches cleared." -ForegroundColor Green

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  ALL DONE! Your live link:" -ForegroundColor Cyan
Write-Host ""
Write-Host "  $tunnelUrl" -ForegroundColor Green -BackgroundColor Black
Write-Host ""
Write-Host "  Keep this window OPEN to keep tunnel alive." -ForegroundColor Yellow
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Keep the script alive (so cloudflared stays alive in the background)
Write-Host "Press Ctrl+C to stop the tunnel." -ForegroundColor DarkGray
while ($true) {
    Start-Sleep -Seconds 30
    $cf = Get-Process -Name "cloudflared" -ErrorAction SilentlyContinue
    if (-not $cf) {
        Write-Host "[WARNING] Cloudflared died! Restart this script." -ForegroundColor Red
        break
    }
}
