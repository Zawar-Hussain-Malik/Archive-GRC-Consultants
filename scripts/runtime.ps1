$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$phpCommand = Get-Command php -ErrorAction SilentlyContinue
$phpPath = if ($phpCommand) { $phpCommand.Source } elseif (Test-Path 'C:/xampp85/php/php.exe') { 'C:/xampp85/php/php.exe' } elseif (Test-Path 'C:/xampp/php/php.exe') { 'C:/xampp/php/php.exe' } else { throw 'PHP was not found. Add PHP 8.2+ to PATH.' }
$xamppRoot = Split-Path (Split-Path $phpPath -Parent) -Parent

function Invoke-ProjectPhp {
    param([Parameter(ValueFromRemainingArguments = $true)][string[]]$Arguments)
    & $phpPath @Arguments
    if ($LASTEXITCODE -ne 0) { throw "PHP command failed (exit $LASTEXITCODE)." }
}
