# start-local.ps1 — Lance ZEROH MOVA sans Docker (PHP serveur intégré)
# Usage : .\start-local.ps1

$ErrorActionPreference = "Stop"
$projectRoot = "D:\DEV\zeroh-mova"
Set-Location $projectRoot

Write-Host "=== ZEROH MOVA - demarrage local (sans Docker) ===" -ForegroundColor Cyan

# 1. Charger les variables depuis .env
$envFile = Join-Path $projectRoot ".env"
if (-not (Test-Path $envFile)) {
    Write-Host "ERREUR : fichier .env introuvable a $envFile" -ForegroundColor Red
    exit 1
}

Get-Content $envFile | Where-Object { $_ -match '^[A-Z_]+=' -and $_ -notmatch '^\s*#' } | ForEach-Object {
    $parts = $_ -split '=', 2
    $key = $parts[0].Trim()
    $value = $parts[1].Trim()
    [System.Environment]::SetEnvironmentVariable($key, $value, [System.EnvironmentVariableTarget]::Process)
    Write-Host "OK $key charge"
}

# 2. Verifier PHP
$phpVersion = php --version 2>$null | Select-Object -First 1
if (-not $phpVersion) {
    Write-Host "ERREUR : PHP introuvable dans le PATH. Installe PHP 8.2+ et ajoute-le au PATH." -ForegroundColor Red
    exit 1
}
Write-Host "OK $phpVersion"

# 3. Verifier config.php
$configFile = Join-Path $projectRoot "includes\config.php"
if (-not (Test-Path $configFile)) {
    Write-Host "ERREUR : includes/config.php introuvable. Copie includes/config.example.php vers includes/config.php" -ForegroundColor Red
    exit 1
}
Write-Host "OK includes/config.php present"

# 4. Lancer le serveur PHP integre
$port = 8000
$address = 'localhost:' + $port
Write-Host "" -ForegroundColor Cyan
Write-Host "Demarrage du serveur PHP sur http://$address" -ForegroundColor Green
Write-Host "Appuie sur Ctrl+C pour arreter." -ForegroundColor Gray
Write-Host ""

php -S $address -t $projectRoot