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
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.jpeg">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <a href="<?= BASE_URL ?>/index.php" class="logo">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique) ?>">
      <span><?= e($nom_boutique) ?></span>
    </a>
    <button class="nav-toggle" id="navToggle" aria-label="Menu">☰</button>
    <nav class="main-nav" id="mainNav">
      <a href="<?= BASE_URL ?>/index.php">Accueil</a>
      <a href="<?= BASE_URL ?>/boutique.php">Boutique</a>
      <a href="<?= BASE_URL ?>/suivi.php">Suivi de commande</a>
      <?php if ($customer): ?>
        <a href="<?= BASE_URL ?>/account/dashboard.php">Mon compte</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/account/login.php">Se connecter</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/panier.php" class="cart-link">
        Panier
        <span class="cart-count<?= $cartCount > 0 ? '' : ' hidden' ?>" id="cart-count"><?= $cartCount ?></span>
      </a>
    </nav>
  </div>
</header>

<main>
