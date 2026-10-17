# ---------------------------------------------------------------------------
# Build des polices auto-hebergees (correction du FOUT)
# ---------------------------------------------------------------------------
# Usage :
#   powershell -ExecutionPolicy Bypass -File .\build-fonts.ps1
#   powershell -ExecutionPolicy Bypass -File .\build-fonts.ps1 -Profil admin
#
# Pourquoi auto-heberger ?
#   En passant par fonts.googleapis.com, le navigateur fait 3 allers-retours
#   sequentiels : (1) le CSS de Google, (2) seulement APRES il decouvre les
#   URL des .woff2, (3) les .woff2 eux-memes. Le texte est donc peint une
#   premiere fois en police de secours, puis repeint quand la vraie police
#   arrive : c'est le FOUT (Flash Of Unstyled Text) que l'on voit.
#   En local, le navigateur ne connait l'URL du .woff2 qu'apres le CSS, mais
#   le <link rel="preload"> du HTML demarre ce telechargement en meme temps
#   que le reste : plus de deuxieme aller-retour, plus de remplacement visible.
#
# Chaque profil a son propre CSS car les polices ne sont pas les memes :
#   - site  : Roboto (texte, graisse 400) + Oswald (titres home, gras 700)
#   - admin : Inter (texte + graphiques) + Bebas Neue (chiffres KPI)
# A relancer seulement pour mettre a jour une police.
# ---------------------------------------------------------------------------

param(
    [ValidateSet('site', 'admin')]
    [string]$Profil = 'site'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path

$profils = @{
    site = @{
        dir    = 'assets\fonts'
        css    = 'fonts.css'
        # Site public : Roboto (texte courant, 400 = normal) + Oswald
        # (elements de mise en avant de la home, 700 = gras). Oswald est
        # variable : un seul .woff2 couvre toute la plage 200..700.
        api    = 'https://fonts.googleapis.com/css2?family=Oswald:wght@200..700&family=Roboto:wght@400&display=swap'
        poids  = @('400', '700')
    }
    admin = @{
        dir    = 'assets\fonts'
        css    = 'fonts-admin.css'
        api    = 'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700;800;900&display=swap'
        poids  = @('400', '500', '600', '700', '800', '900')
    }
}
$p = $profils[$Profil]
$outDir = Join-Path $root $p.dir
New-Item -ItemType Directory -Force -Path $outDir | Out-Null

$ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36'

Write-Host "=== Profil $Profil ==="
Write-Host '1/3 Recuperation du CSS Google Fonts...'
$css = (Invoke-WebRequest -Uri $p.api -UserAgent $ua -TimeoutSec 30).Content

# Decoupage en blocs, chacun precede de son commentaire de subset (/* latin */)
$blocks = [regex]::Matches($css, '/\*\s*([a-z\-]+)\s*\*/\s*(@font-face\s*\{[^}]*\})')
Write-Host ("    {0} blocs trouves" -f $blocks.Count)

# Uniquement latin + latin-ext : les autres subsets (cyrillic, greek,
# vietnamien...) ne servent jamais sur ce site et doubleraient le poids.
$wanted = @('latin', 'latin-ext')

$out = New-Object System.Collections.Generic.List[string]
$out.Add("/* ZEROH MOVA - Polices auto-hebergees, profil $Profil.")
$out.Add(' * Genere par build-fonts.ps1 : ne pas editer a la main.')
$out.Add(' *')
$out.Add(' * font-display: swap = si la police met vraiment trop de temps, on')
$out.Add(' * affiche du texte lisible plutot qu''un page blanche. Le preload')
$out.Add(' * dans le HTML fait en sorte que ce cas reste rare.')
$out.Add(' */')
$out.Add('')

$kept = 0
$vus = @{}
$preload = New-Object System.Collections.Generic.List[string]
foreach ($b in $blocks) {
    $subset = $b.Groups[1].Value
    if ($wanted -notcontains $subset) { continue }

    $face = $b.Groups[2].Value
    $family = [regex]::Match($face, "font-family:\s*'([^']+)'").Groups[1].Value
    $url = [regex]::Match($face, 'url\((https://[^)]+)\)').Groups[1].Value
    $range = [regex]::Match($face, 'unicode-range:\s*([^;]+);').Groups[1].Value
    if (-not $url) { continue }

    # Inter est une police variable : Google renvoie un seul fichier par
    # subset couvrant toutes les graisses demandees. On declare donc une plage
    # (100 900) plutot qu'une graisse unique ; `var` seul serait invalide.
    # $graisse est ce qui est ecrit dans le CSS, $tagFile la part du nom de
    # fichier : ils different, d'ou deux variables.
    $tagFile = [regex]::Match($face, 'font-weight:\s*(\d+)').Groups[1].Value
    if ($family -eq 'Inter') {
        $graisse = '100 900'
        $tagFile = 'var'
    } elseif ($family -eq 'Oswald') {
        # Oswald est variable : Google renvoie `font-weight: 200 700` et le
        # meme fichier .woff2 pour toute la plage de graisses demandee.
        $graisse = '200 700'
        $tagFile = 'var'
    } else {
        $graisse = $tagFile
    }

    $slug = ($family -replace '\s+', '') + '-' + $tagFile + '-' + $subset + '.woff2'

    # Inter est variable : Google renvoie le meme fichier pour chaque graisse
    # demandee. Sans cette deduplication, le CSS contient 6 fois le meme
    # @font-face (bruit inutile) et la liste de preload 6 fois la meme URL.
    $cle = "$slug|$graisse"
    if ($vus.ContainsKey($cle)) { continue }
    $vus[$cle] = $true

    $dest = Join-Path $outDir $slug

    if (-not (Test-Path $dest)) {
        Write-Host ("    telechargement {0}" -f $slug)
        Invoke-WebRequest -Uri $url -OutFile $dest -UserAgent $ua -TimeoutSec 30
    }

    $out.Add("/* $family $graisse - $subset */")
    $out.Add('@font-face {')
    $out.Add("  font-family: '$family';")
    $out.Add('  font-style: normal;')
    $out.Add("  font-weight: $graisse;")
    $out.Add('  font-display: swap;')
    $out.Add("  src: url('$slug') format('woff2');")
    if ($range) { $out.Add("  unicode-range: $range;") }
    $out.Add('}')
    $out.Add('')
    $preload.Add($slug)
    $kept++
}

Write-Host ("2/3 Ecriture de {0}\{1}..." -f $p.dir, $p.css)
# UTF8 sans BOM : un BOM ferait echouer le parseur CSS de certains navigateurs.
$enc = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText((Join-Path $outDir $p.css), ($out -join "`n"), $enc)

Write-Host ("    {0} @font-face ecrits" -f $kept)

# Liste des fichiers a preloader : uniquement le subset "latin" (le subset
# latin-ext ne sert qu'aux caracteres accentues, il peut charger plus tard).
$latin = $preload | Where-Object { $_ -like '*-latin.woff2' }
Write-Host '3/3 A preloader dans le HTML (subset latin uniquement) :'
foreach ($f in $latin) { Write-Host "    $f" }

$total = (Get-ChildItem $outDir -Filter *.woff2 | Measure-Object -Property Length -Sum)
Write-Host ("Total woff2 sur disque : {0} Ko" -f [math]::Round($total.Sum / 1KB, 1))
Write-Host 'Termine.'