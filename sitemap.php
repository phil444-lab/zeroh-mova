<?php
// ---------------------------------------------------------------------
// Sitemap XML dynamique — ZEROH MOVA
// Génère la liste des URLs publiques indexables (accueil, boutique,
// catégories, produits, pages statiques).
// ---------------------------------------------------------------------

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$siteUrl = rtrim((string) (defined('SITE_URL') ? SITE_URL : ''), '/');
if ($siteUrl === '') {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        ? 'https' : 'http';
    $siteUrl = $scheme . '://' . $host;
}

function sm_url(string $loc, string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.5'): string
{
    $out = '  <url>' . "\n";
    $out .= '    <loc>' . htmlspecialchars($loc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</loc>' . "\n";
    if ($lastmod !== null) {
        $out .= '    <lastmod>' . htmlspecialchars($lastmod, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</lastmod>' . "\n";
    }
    $out .= '    <changefreq>' . htmlspecialchars($changefreq) . '</changefreq>' . "\n";
    $out .= '    <priority>' . htmlspecialchars($priority) . '</priority>' . "\n";
    $out .= '  </url>' . "\n";
    return $out;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// --- Pages statiques ---
$statiques = [
    ['loc' => $siteUrl . '/index.php', 'changefreq' => 'daily', 'priority' => '1.0'],
    ['loc' => $siteUrl . '/boutique.php', 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['loc' => $siteUrl . '/contact.php', 'changefreq' => 'monthly', 'priority' => '0.3'],
    ['loc' => $siteUrl . '/mentions-legales.php', 'changefreq' => 'yearly', 'priority' => '0.1'],
    ['loc' => $siteUrl . '/conditions-generales.php', 'changefreq' => 'yearly', 'priority' => '0.1'],
    ['loc' => $siteUrl . '/confidentialite.php', 'changefreq' => 'yearly', 'priority' => '0.1'],
];
foreach ($statiques as $page) {
    echo sm_url($page['loc'], date('Y-m-d'), $page['changefreq'], $page['priority']);
}

// --- Catégories ---
try {
    $categories = get_categories();
    foreach ($categories as $cat) {
        echo sm_url(
            $siteUrl . '/boutique.php?categorie=' . urlencode($cat['slug']),
            date('Y-m-d'),
            'weekly',
            '0.7'
        );
    }
} catch (Throwable $e) {
    error_log('[SITEMAP] Erreur catégories : ' . $e->getMessage());
}

// --- Produits actifs ---
try {
    $products = get_products(false);
    foreach ($products as $p) {
        echo sm_url(
            $siteUrl . '/produit.php?slug=' . urlencode((string) $p['slug']),
            date('Y-m-d'),
            'weekly',
            '0.8'
        );
    }
} catch (Throwable $e) {
    error_log('[SITEMAP] Erreur produits : ' . $e->getMessage());
}

echo '</urlset>' . "\n";