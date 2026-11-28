# =====================================================================
# Docker MySQL  ->  TiDB Cloud  (tout-en-un)
# Usage : .\migrate-to-tidb.ps1
# =====================================================================

# --- À ADAPTER SI BESOIN ---------------------------------------------
$DbService  = "mysql"                                        # nom du service dans docker-compose.yml
$TidbHost   = "gateway01.eu-central-1.prod.aws.tidbcloud.com"
$TidbPort   = 4000
$TidbUser   = "kQXn1XCWqp7g3Yg.root"
$TidbDb     = "zerohmova"
$CaFile     = "certs/tidb-ca.pem"
$DumpFile   = "sauvegarde-docker.sql"
# ---------------------------------------------------------------------

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

function Check($step) {
    if ($LASTEXITCODE -ne 0) {
        Write-Host "ECHEC : $step (code $LASTEXITCODE)" -ForegroundColor Red
        exit 1
    }
}

if (-not (Test-Path $CaFile)) {
    Write-Host "Certificat introuvable : $CaFile" -ForegroundColor Red
    exit 1
}

# Mot de passe saisi une seule fois, jamais affiché ni écrit dans une commande
$secure = Read-Host "Mot de passe TiDB" -AsSecureString
$env:MYSQL_PWD = [Runtime.InteropServices.Marshal]::PtrToStringAuto(
    [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))

# Fichier de credentials temporaire pour transmettre le mot de passe de façon fiable
# (évite les problèmes d'encodage avec MYSQL_PWD via PowerShell -> Docker)
$credFile = Join-Path $PSScriptRoot "tidb-credentials.cnf"
if (Test-Path $credFile) { Remove-Item $credFile -Force }
[IO.File]::WriteAllText($credFile, "[client]`npassword=$env:MYSQL_PWD", (New-Object Text.UTF8Encoding($false)))

# MySQL ignore les fichiers de config world-writable ; les bind-mounts Windows
# sont world-writable par défaut, donc on force read-only sur l'hôte.
(Get-Item $credFile).IsReadOnly = $true

$mysqlBase = "mysql --defaults-extra-file=/work/tidb-credentials.cnf --host=$TidbHost --port=$TidbPort --user=$TidbUser --ssl-ca=/work/$CaFile --default-character-set=utf8mb4"

try {
    # ---------- 1. Export depuis Docker ----------
    Write-Host "`n[1/4] Export de la base Docker..." -ForegroundColor Cyan
    docker compose exec -T $DbService sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysqldump -uroot --no-tablespaces --single-transaction --default-character-set=utf8mb4 $MYSQL_DATABASE > /tmp/dump.sql'
    Check "mysqldump"
    docker compose cp "${DbService}:/tmp/dump.sql" "./$DumpFile"
    Check "docker compose cp"
    docker compose exec -T $DbService rm -f /tmp/dump.sql | Out-Null

    # Compatibilité TiDB : collation + écriture UTF-8 sans BOM
    $path = Join-Path $PSScriptRoot $DumpFile
    $sql  = [IO.File]::ReadAllText($path)
    $sql  = $sql -replace 'utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci'
    [IO.File]::WriteAllText($path, $sql, (New-Object Text.UTF8Encoding($false)))
    Write-Host "Dump prêt : $DumpFile ($([math]::Round((Get-Item $path).Length/1KB)) Ko)"

    # ---------- 2. Création de la base sur TiDB ----------
    Write-Host "`n[2/4] Création de la base '$TidbDb' sur TiDB..." -ForegroundColor Cyan
    docker run --rm -e MYSQL_PWD -v "${PWD}:/work" mysql:8 sh -c "$mysqlBase -e 'CREATE DATABASE IF NOT EXISTS $TidbDb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'"
    Check "création de la base"

    # ---------- 3. Import ----------
    Write-Host "`n[3/4] Import du dump dans TiDB (peut prendre un moment)..." -ForegroundColor Cyan
    docker run --rm -i -e MYSQL_PWD -v "${PWD}:/work" mysql:8 sh -c "$mysqlBase $TidbDb < /work/$DumpFile"
    Check "import"

    # ---------- 4. Vérification ----------
    Write-Host "`n[4/4] Vérification..." -ForegroundColor Cyan
    docker run --rm -e MYSQL_PWD -v "${PWD}:/work" mysql:8 sh -c "$mysqlBase -t $TidbDb -e 'SHOW TABLES; SELECT COUNT(*) AS nb_images FROM product_images; SELECT id, path FROM product_images LIMIT 5;'"
    Check "vérification"

    Write-Host "`nTerminé. Pense à mettre à jour ton .env (voir ci-dessous)." -ForegroundColor Green
}
finally {
    Remove-Item $credFile -ErrorAction SilentlyContinue
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}