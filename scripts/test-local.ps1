param([switch]$MySql)
. "$PSScriptRoot/runtime.ps1"
Push-Location $projectRoot
try {
    $configuration = if ($MySql) { 'phpunit.mysql.xml' } else { 'phpunit.xml' }
    Invoke-ProjectPhp vendor/phpunit/phpunit/phpunit --configuration $configuration
} finally { Pop-Location }
