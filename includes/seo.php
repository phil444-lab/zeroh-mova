<?php
// ---------------------------------------------------------------------
// SEO : balises méta, canonical, Open Graph, Twitter, JSON-LD
// ---------------------------------------------------------------------

/** Construit l'URL absolue canonique d'une page publique. */
function zm_seo_canonical(string $path): string
{
    $siteUrl = rtrim((string) (defined('SITE_URL') ? SITE_URL : ''), '/');
    if ($siteUrl === '') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            ? 'https' : 'http';
        $siteUrl = $scheme . '://' . $host;
    }
    return $siteUrl . '/' . ltrim($path, '/');
}

/** Retourne la méta description par défaut (page d'accueil / fallback). */
function zm_seo_default_description(): string
{
    $nom = e(get_setting('shop_name', SITE_NOM));
    return "$nom — Vêtements et accessoires de mouvement, conçus pour avancer sans excuse. Livraison rapide, paiement sécurisé.";
}

/** Génère toutes les balises SEO du <head> : title, description, canonical, robots, OG, Twitter. */
function zm_seo_head(array $seo = []): string
{
    $title = $seo['title'] ?? (isset($GLOBALS['titre_page']) ? $GLOBALS['titre_page'] : (get_setting('shop_name', SITE_NOM) . ' — ' . SITE_NOM));
    $description = $seo['description'] ?? zm_seo_default_description();
    $path = $seo['path'] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    $canonical = $seo['canonical'] ?? zm_seo_canonical($path);
    $robots = $seo['robots'] ?? 'index, follow';
    $image = $seo['image'] ?? (BASE_URL . '/assets/images/logo.jpeg');
    $siteName = e(get_setting('shop_name', SITE_NOM));

    if ($image !== '' && !preg_match('#^https?://#i', $image)) {
        $base = rtrim((string) BASE_URL, '/');
        $image = $base !== '' ? $base . '/' . ltrim($image, '/') : '/' . ltrim($image, '/');
    }

    $out = '';
    $out .= '<title>' . e($title) . '</title>' . "\n";
    $out .= '<meta name="description" content="' . e($description) . '">' . "\n";
    $out .= '<meta name="robots" content="' . e($robots) . '">' . "\n";
    $out .= '<link rel="canonical" href="' . e($canonical) . '">' . "\n";

    $out .= '<meta property="og:title" content="' . e($title) . '">' . "\n";
    $out .= '<meta property="og:description" content="' . e($description) . '">' . "\n";
    $out .= '<meta property="og:url" content="' . e($canonical) . '">' . "\n";
    $out .= '<meta property="og:type" content="website">' . "\n";
    $out .= '<meta property="og:site_name" content="' . $siteName . '">' . "\n";
    $out .= '<meta property="og:image" content="' . e($image) . '">' . "\n";
    $out .= '<meta property="og:image:width" content="1200">' . "\n";
    $out .= '<meta property="og:image:height" content="630">' . "\n";
    $out .= '<meta property="og:locale" content="fr_FR">' . "\n";

    $out .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $out .= '<meta name="twitter:title" content="' . e($title) . '">' . "\n";
    $out .= '<meta name="twitter:description" content="' . e($description) . '">' . "\n";
    $out .= '<meta name="twitter:image" content="' . e($image) . '">' . "\n";

    return $out;
}

/** Données structurées JSON-LD : Organisation (boutique). */
function zm_json_ld_organization(): string
{
    $nom = e(get_setting('shop_name', SITE_NOM));
    $url = rtrim((string) (defined('SITE_URL') ? SITE_URL : ''), '/');
    $logo = (BASE_URL . '/assets/images/logo.jpeg');
    if (!preg_match('#^https?://#i', $logo)) {
        $base = rtrim((string) BASE_URL, '/');
        $logo = $base !== '' ? $base . '/' . ltrim($logo, '/') : '/' . ltrim($logo, '/');
    }

    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $nom,
        'url' => $url,
        'logo' => $logo,
        'sameAs' => [
            'https://www.instagram.com/zeroh_mova/',
        ],
        'address' => [
            '@type' => 'PostalAddress',
            'addressCountry' => 'BJ',
        ],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => '+229 00 00 00 00',
            'contactType' => 'customer service',
            'availableLanguage' => 'fr',
        ],
    ];
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}

/** Données structurées JSON-LD : Product (fiche produit). */
function zm_json_ld_product(array $product, array $images = []): string
{
    $firstImage = '';
    if (!empty($images)) {
        $firstImage = $images[0]['path'] ?? '';
    }
    if ($firstImage === '' && !empty($product['image'])) {
        $firstImage = $product['image'];
    }
    if ($firstImage !== '' && !preg_match('#^https?://#i', $firstImage)) {
        $base = rtrim((string) BASE_URL, '/');
        $firstImage = $base !== '' ? $base . '/' . ltrim($firstImage, '/') : '/' . ltrim($firstImage, '/');
    }

    $url = zm_seo_canonical('produit.php?slug=' . urlencode((string) ($product['slug'] ?? '')));

    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => e($product['name'] ?? ''),
        'description' => e($product['description'] ?? ''),
        'image' => $firstImage,
        'url' => $url,
        'brand' => [
            '@type' => 'Brand',
            'name' => e(get_setting('shop_name', SITE_NOM)),
        ],
        'offers' => [
            '@type' => 'Offer',
            'price' => (string) number_format((float) ($product['price'] ?? 0), 2, '.', ''),
            'priceCurrency' => DEVISE === '€' ? 'EUR' : 'XOF',
            'availability' => 'https://schema.org/InStock',
            'url' => $url,
        ],
    ];
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}

/** Données structurées JSON-LD : BreadcrumbList (fil d'Ariane). */
function zm_json_ld_breadcrumb(array $items): string
{
    $list = [];
    $position = 1;
    foreach ($items as $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => e($item['name'] ?? ''),
            'item' => $item['url'] ?? '',
        ];
    }
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}