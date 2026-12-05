<?php
require_once __DIR__ . '/functions.php';
$nom_boutique = get_setting('shop_name', SITE_NOM);
$cartCount = cart_count();
$customer = current_customer();

// Détection de la page courante pour le focus navbar
$page_courante = basename($_SERVER['PHP_SELF'] ?? '');
$is_accueil   = in_array($page_courante, ['index.php']);
$is_boutique  = in_array($page_courante, ['boutique.php', 'produit.php']);
$is_contact   = in_array($page_courante, ['contact.php']);
$is_panier    = in_array($page_courante, ['panier.php']);
$is_compte    = in_array($page_courante, ['dashboard.php', 'login.php', 'register.php']);
?>
<!DOCTYPE html>
<html lang="<?= e(zm_langue()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
$seoPage = $GLOBALS['seo'] ?? [];
$seoPage['path'] = $seoPage['path'] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
?>
<?= zm_seo_head($seoPage) ?>
<?= zm_json_ld_organization() ?>
<?= $GLOBALS['seo_json_ld'] ?? '' ?>

<!-- Les polices sont auto-hebergees (voir build-fonts.ps1) et NON plus
     servies par fonts.googleapis.com. Raison : le navigateur devait
     telecharger le CSS de Google, puis decouvrir les URL des .woff2, puis
     les telecharger. Le texte s'affichait donc une premiere fois en police
     de secours avant d'etre repeint : c'etait le clignotement visible.
     En local, le navigateur connait l'URL du .woff2 immediatement.
     Les <link rel="preload"> demarrent ces telechargements EN MEME TEMPS que
     la page, donc la police est en place avant le premier rendu.
     Seul le subset "latin" est precharge : le subset "latin-ext" ne sert
     qu'aux caracteres accentues et peut charger apres coup.
     Syne (400 texte courant, 700-800 titres et mises en avant) ;
     police variable : un seul fichier couvre toutes ses graisses. -->
<link rel="preload" href="/assets/fonts/Syne-var-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/fonts/fonts.css?v=5">

<!-- Connexion anticipée aux 2 CDN utilisés par TOUTES les pages (Bootstrap,
     Bootstrap Icons, AOS). Sans cela, le navigateur découvre l'hôte au
     moment de parser le <link>, ce qui allonge le premier rendu : on
     ouvre le canal réseau pendant qu'il télécharge encore les polices. -->
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="preconnect" href="https://unpkg.com" crossorigin>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/assets/css/style.css') ?>">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.jpeg">
<?php if (defined('GOOGLE_MAPS_API_KEY') && GOOGLE_MAPS_API_KEY !== 'REMPLACE_MOI'): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars(GOOGLE_MAPS_API_KEY, ENT_QUOTES) ?>&libraries=places&language=fr"></script>
<?php endif; ?>
</head>
<body>

<div class="glow-blob glow-blob-1"></div>
<div class="glow-blob glow-blob-2"></div>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top zm-navbar">
  <div class="container">
    <a href="<?= BASE_URL ?>/index.php" class="navbar-brand zm-brand">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique) ?>">
      <!-- Nom de marque : visible UNIQUEMENT sur mobile (≤ 768 px, voir
           style.css) — sur desktop le logo seul suffit déjà. -->
      <span class="zm-brand-name"><?= e($nom_boutique) ?></span>
    </a>
    <!-- Panier rapide en mobile : icône à gauche du burger, renvoie vers la page panier,
         badge = nombre d'articles (mis à jour par main.js → updateCartCount()). -->
    <a href="<?= BASE_URL ?>/panier.php" class="zm-cart-mobile d-lg-none text-decoration-none" aria-label="Panier">
      <i class="bi bi-bag"></i>
      <span class="badge zm-cart-badge-mobile<?= $cartCount > 0 ? '' : ' d-none' ?>" id="cart-count-mobile"><?= $cartCount ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#zmNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="zmNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link<?= $is_accueil ? ' active' : '' ?>"<?= $is_accueil ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/index.php"><?= t('nav.home') ?></a></li>
        <li class="nav-item"><a class="nav-link<?= $is_boutique ? ' active' : '' ?>"<?= $is_boutique ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/boutique.php"><?= t('nav.boutique') ?></a></li>
        <li class="nav-item"><a class="nav-link<?= $is_contact ? ' active' : '' ?>"<?= $is_contact ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/contact.php"><?= t('nav.contact') ?></a></li>
        <?php if ($customer): ?>
          <li class="nav-item"><a class="nav-link<?= $is_compte ? ' active' : '' ?>"<?= $is_compte ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/account/dashboard.php"><i class="bi bi-person"></i> <?= t('nav.mon_compte') ?></a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link<?= $is_compte ? ' active' : '' ?>"<?= $is_compte ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/account/login.php"><i class="bi bi-person"></i> <?= t('nav.se_connecter') ?></a></li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link zm-cart-link<?= $is_panier ? ' active' : '' ?>"<?= $is_panier ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/panier.php">
            <i class="bi bi-bag"></i> <?= t('nav.panier') ?>
            <span class="badge zm-cart-badge<?= $cartCount > 0 ? '' : ' d-none' ?>" id="cart-count"><?= $cartCount ?></span>
          </a>
        <!-- Sélecteur de langue -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="zmLangDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-globe"></i> <?= strtoupper(zm_langue()) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="zmLangDropdown">
            <li><a class="dropdown-item<?= zm_langue() === 'fr' ? ' fw-bold text-primary' : '' ?>" href="<?= e(zm_url_lang('fr')) ?>">Français</a></li>
            <li><a class="dropdown-item<?= zm_langue() === 'en' ? ' fw-bold text-primary' : '' ?>" href="<?= e(zm_url_lang('en')) ?>">English</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="zm-main<?= $page_courante === 'index.php' ? ' zm-home' : '' ?><?= isset($showPreorderBanner) && $showPreorderBanner ? ' zm-has-preorder' : '' ?>">


