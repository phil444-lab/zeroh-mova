<?php
require_once __DIR__ . '/functions.php';
$nom_boutique = get_setting('shop_name', SITE_NOM);
$cartCount = cart_count();
$customer = current_customer();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page ?? $nom_boutique) ?></title>
<meta name="description" content="ZEROH MOVA — zéro excuse, zéro doute, juste du mouvement vers l'avant.">
<script>
(function () {
  try {
    var saved = localStorage.getItem('zm-theme');
    document.documentElement.setAttribute('data-theme', saved === 'light' ? 'light' : 'dark');
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'dark');
  }
})();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.jpeg">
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
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Accueil</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/boutique.php">Boutique</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/suivi.php">Suivi de commande</a></li>
        <?php if ($customer): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/account/dashboard.php">Mon compte</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/account/login.php">Se connecter</a></li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link zm-cart-link" href="<?= BASE_URL ?>/panier.php">
            <i class="bi bi-bag"></i> Panier
            <span class="badge zm-cart-badge<?= $cartCount > 0 ? '' : ' d-none' ?>" id="cart-count"><?= $cartCount ?></span>
          </a>
        </li>
        <li class="nav-item ms-lg-2">
          <button type="button" class="theme-toggle" aria-label="Changer de thème"><i class="bi bi-sun-fill"></i></button>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="zm-main">
