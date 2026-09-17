<?php
require_once __DIR__ . '/functions.php';
$nom_boutique = get_setting('shop_name', SITE_NOM);
$cartCount = cart_count();
$customer = current_customer();

// Catégories pour le sous-menu « Boutique » (tolérant si la table n'existe pas encore)
try { $nav_categories = get_categories(); } catch (Throwable $e) { $nav_categories = []; }
$nav_cat_slug = trim((string) ($_GET['categorie'] ?? ''));

// Détection de la page courante pour le focus navbar
$page_courante = basename($_SERVER['PHP_SELF'] ?? '');
$is_accueil   = in_array($page_courante, ['index.php']);
$is_boutique  = in_array($page_courante, ['boutique.php', 'produit.php']);
$is_suivi     = in_array($page_courante, ['suivi.php']);
$is_panier    = in_array($page_courante, ['panier.php']);
$is_compte    = in_array($page_courante, ['dashboard.php', 'login.php', 'register.php']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page ?? $nom_boutique) ?></title>
<meta name="description" content="ZEROH MOVA — zéro excuse, zéro doute, juste du mouvement vers l'avant.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Gravitas+One&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=29">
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
    <a href="<?= BASE_URL ?>/index.php" class="navbar-brand zm-brand d-flex align-items-center gap-2">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique) ?>">
      <span><?= e($nom_boutique) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#zmNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="zmNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link<?= $is_accueil ? ' active' : '' ?>"<?= $is_accueil ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/index.php">Accueil</a></li>
        <li class="nav-item zm-nav-boutique">
          <a class="nav-link<?= $is_boutique ? ' active' : '' ?>"<?= $is_boutique ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/boutique.php" aria-haspopup="true">Boutique</a>
          <?php if ($nav_categories): ?>
            <ul class="zm-cat-menu" role="menu">
              <li>
                <a class="zm-cat-menu-link<?= $nav_cat_slug === '' ? ' active' : '' ?>" href="<?= BASE_URL ?>/boutique.php" role="menuitem">Tous les produits</a>
              </li>
              <?php foreach ($nav_categories as $cat): ?>
                <li>
                  <a class="zm-cat-menu-link<?= $nav_cat_slug === $cat['slug'] ? ' active' : '' ?>" href="<?= BASE_URL ?>/boutique.php?categorie=<?= urlencode($cat['slug']) ?>" role="menuitem">
                    <span><?= e($cat['name']) ?></span>
                    <span class="zm-cat-menu-count"><?= (int) $cat['product_count'] ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </li>
        <li class="nav-item"><a class="nav-link<?= $is_suivi ? ' active' : '' ?>"<?= $is_suivi ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/suivi.php">Suivi de commande</a></li>
        <?php if ($customer): ?>
          <li class="nav-item"><a class="nav-link<?= $is_compte ? ' active' : '' ?>"<?= $is_compte ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/account/dashboard.php"><i class="bi bi-person"></i> Mon compte</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link<?= $is_compte ? ' active' : '' ?>"<?= $is_compte ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/account/login.php"><i class="bi bi-person"></i> Se connecter</a></li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link zm-cart-link<?= $is_panier ? ' active' : '' ?>"<?= $is_panier ? ' aria-current="page"' : '' ?> href="<?= BASE_URL ?>/panier.php">
            <i class="bi bi-bag"></i> Panier
            <span class="badge zm-cart-badge<?= $cartCount > 0 ? '' : ' d-none' ?>" id="cart-count"><?= $cartCount ?></span>
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="zm-main<?= $page_courante === 'index.php' ? ' zm-home' : '' ?>">
